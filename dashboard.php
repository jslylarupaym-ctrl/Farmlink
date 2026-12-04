<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$u = $_SESSION['user'];
$role = $u['role'];

function countQuery($pdo, $sql, $args = [])
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);

    return (int) $stmt->fetchColumn();
}

if ($role === 'farmer') {

    $stats = [
        'stock' => 0,
        'reservations' => 0,
        'surplus' => 0,
        'completed' => 0
    ];

    // Total stock
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(quantity), 0)
        FROM products
        WHERE farmer_id = ?
    ");

    $stmt->execute([$u['id']]);
    $stats['stock'] = $stmt->fetchColumn();


    // Pending reservations
    $stats['reservations'] = countQuery(
        $pdo,
        "SELECT COUNT(*) FROM reservations
         WHERE farmer_id = ? AND status = 'Pending'",
        [$u['id']]
    );


    // Active surplus listings
    $stats['surplus'] = countQuery(
        $pdo,
        "SELECT COUNT(*) FROM surplus_listings
         WHERE farmer_id = ? AND status = 'Active'",
        [$u['id']]
    );


    // Completed orders
    $stats['completed'] = countQuery(
        $pdo,
        "SELECT COUNT(DISTINCT o.id)
         FROM orders o
         JOIN order_items i ON i.order_id = o.id
         WHERE i.farmer_id = ?
         AND o.status = 'Delivered'",
        [$u['id']]
    );


    // Recent reservations
    $stmt = $pdo->prepare("
        SELECT
            r.*,
            p.produce_name,
            b.full_name AS buyer_name
        FROM reservations r
        JOIN products p ON p.id = r.product_id
        JOIN users b ON b.id = r.buyer_id
        WHERE r.farmer_id = ?
        ORDER BY r.created_at DESC
        LIMIT 8
    ");

    $stmt->execute([$u['id']]);
    $reservations = $stmt->fetchAll();


    // Farmer products
    $stmt = $pdo->prepare("
        SELECT *
        FROM products
        WHERE farmer_id = ?
        ORDER BY created_at DESC
        LIMIT 6
    ");

    $stmt->execute([$u['id']]);
    $products = $stmt->fetchAll();


    // Farmer surplus listings
    $stmt = $pdo->prepare("
        SELECT
            s.*,
            p.produce_name
        FROM surplus_listings s
        LEFT JOIN products p ON p.id = s.product_id
        WHERE s.farmer_id = ?
        ORDER BY s.created_at DESC
        LIMIT 5
    ");

    $stmt->execute([$u['id']]);
    $surplus = $stmt->fetchAll();


    // Banana maturity scans
    $stmt = $pdo->prepare("
        SELECT
            ms.*,
            md.banana_number,
            md.estimated_stage,
            md.confidence,
            md.farmer_corrected_stage
        FROM maturity_scans ms
        LEFT JOIN maturity_detections md
            ON md.scan_id = ms.id
        WHERE ms.farmer_id = ?
        ORDER BY ms.created_at DESC, md.banana_number
        LIMIT 10
    ");

    $stmt->execute([$u['id']]);
    $scans = $stmt->fetchAll();

} elseif ($role === 'admin') {

    $stats = [
        'stock' => countQuery(
            $pdo,
            "SELECT COUNT(*) FROM products WHERE quantity > 0"
        ),

        'reservations' => countQuery(
            $pdo,
            "SELECT COUNT(*) FROM reservations
             WHERE status = 'Pending'"
        ),

        'surplus' => countQuery(
            $pdo,
            "SELECT COUNT(*) FROM surplus_listings
             WHERE status = 'Active'"
        ),

        'completed' => countQuery(
            $pdo,
            "SELECT COUNT(*) FROM orders
             WHERE status = 'Delivered'"
        )
    ];


    // Recent reservations
    $reservations = $pdo->query("
        SELECT
            r.*,
            p.produce_name,
            b.full_name AS buyer_name
        FROM reservations r
        JOIN products p ON p.id = r.product_id
        JOIN users b ON b.id = r.buyer_id
        ORDER BY r.created_at DESC
        LIMIT 8
    ")->fetchAll();


    // Recent products
    $products = $pdo->query("
        SELECT
            p.*,
            u.full_name AS farmer_name
        FROM products p
        JOIN users u ON u.id = p.farmer_id
        ORDER BY p.created_at DESC
        LIMIT 6
    ")->fetchAll();


    // Surplus listings
    $surplus = $pdo->query("
        SELECT
            s.*,
            p.produce_name
        FROM surplus_listings s
        LEFT JOIN products p ON p.id = s.product_id
        ORDER BY s.created_at DESC
        LIMIT 5
    ")->fetchAll();


    // Banana maturity scans
    $scans = $pdo->query("
        SELECT
            ms.*,
            md.banana_number,
            md.estimated_stage,
            md.confidence,
            md.farmer_corrected_stage
        FROM maturity_scans ms
        LEFT JOIN maturity_detections md
            ON md.scan_id = ms.id
        ORDER BY ms.created_at DESC
        LIMIT 10
    ")->fetchAll();

} else {

    $stats = [
        'stock' => countQuery(
            $pdo,
            "SELECT COUNT(*) FROM products WHERE quantity > 0"
        ),

        'reservations' => countQuery(
            $pdo,
            "SELECT COUNT(*) FROM reservations
             WHERE buyer_id = ?",
            [$u['id']]
        ),

        'surplus' => countQuery(
            $pdo,
            "SELECT COUNT(*) FROM surplus_listings
             WHERE status = 'Active'"
        ),

        'completed' => countQuery(
            $pdo,
            "SELECT COUNT(*) FROM orders
             WHERE buyer_id = ?
             AND status = 'Delivered'",
            [$u['id']]
        )
    ];


    // Buyer reservations
    $reservations = [];


    // Available products
    $products = $pdo->query("
        SELECT
            p.*,
            u.full_name AS farmer_name
        FROM products p
        JOIN users u ON u.id = p.farmer_id
        WHERE p.quantity > 0
        ORDER BY p.created_at DESC
        LIMIT 6
    ")->fetchAll();


    // Available surplus listings
    $surplus = $pdo->query("
        SELECT
            s.*,
            p.produce_name,
            u.full_name AS farmer_name
        FROM surplus_listings s
        LEFT JOIN products p ON p.id = s.product_id
        JOIN users u ON u.id = s.farmer_id
        WHERE s.status = 'Active'
        ORDER BY s.created_at DESC
        LIMIT 5
    ")->fetchAll();


    $scans = [];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Dashboard | FarmLink Saba</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body class="app-body">

<div class="app-layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="app-main">

        <div class="page-top">

            <div>

                <span class="eyebrow">
                    SABA BANANA MARKETPLACE
                </span>

                <h1>
                    Welcome, <?= h($u['full_name']) ?>!
                </h1>

                <p class="muted">

                    <?= $role === 'farmer'
                        ? 'Monitor your Saba banana stock, reservations, surplus posts, and maturity reviews.'
                        : ($role === 'admin'
                            ? 'Monitor FarmLink Saba marketplace activity.'
                            : 'Browse Saba bananas directly from local farmers.')
                    ?>

                </p>

            </div>

            <span class="role-badge">
                <?= h(ucfirst($role)) ?>
            </span>

        </div>

        <div class="stat-grid">

            <article class="stat-card">

                <span class="stat-icon blue">🍌</span>

                <div>

                    <small>
                        <?= $role === 'buyer'
                            ? 'Available Saba Listings'
                            : 'Available Saba Stock'
                        ?>
                    </small>

                    <strong>
                        <?= $role === 'buyer'
                            ? $stats['stock']
                            : number_format((float) $stats['stock'], 2)
                        ?>
                    </strong>

                </div>

            </article>


            <article class="stat-card">

                <span class="stat-icon orange">🗓️</span>

                <div>

                    <small>
                        <?= $role === 'farmer'
                            ? 'Pending Reservations'
                            : 'My Reservations'
                        ?>
                    </small>

                    <strong>
                        <?= number_format($stats['reservations']) ?>
                    </strong>

                </div>

            </article>


            <article class="stat-card">

                <span class="stat-icon green">♻️</span>

                <div>

                    <small>Active Surplus Listings</small>

                    <strong>
                        <?= number_format($stats['surplus']) ?>
                    </strong>

                </div>

            </article>


            <article class="stat-card">

                <span class="stat-icon blue">✓</span>

                <div>

                    <small>Completed Orders</small>

                    <strong>
                        <?= number_format($stats['completed']) ?>
                    </strong>

                </div>

            </article>

        </div>

        <?php if ($role === 'farmer' || $role === 'admin'): ?>

            <section class="panel">

                <div class="panel-title">

                    <div>

                        <h2>Upcoming / Recent Reservations</h2>

                        <p class="muted">
                            Review buyer requests for your Saba banana batches.
                        </p>

                    </div>

                    <a class="text-link" href="reservations.php">
                        Manage reservations →
                    </a>

                </div>


                <div class="table-wrap">

                    <table>

                        <thead>

                            <tr>
                                <th>Reservation ID</th>
                                <th>Buyer</th>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Requested</th>
                                <th>Status</th>
                            </tr>

                        </thead>


                        <tbody>

                            <?php foreach ($reservations as $r): ?>

                                <tr>

                                    <td>
                                        <b>
                                            <?= h($r['reservation_code']) ?>
                                        </b>
                                    </td>

                                    <td>
                                        <?= h($r['buyer_name']) ?>
                                    </td>

                                    <td>
                                        <?= h($r['produce_name']) ?>
                                    </td>

                                    <td>
                                        <?= h($r['quantity']) ?>
                                    </td>

                                    <td>
                                        <?= date('M d, Y', strtotime($r['created_at'])) ?>
                                    </td>

                                    <td>

                                        <span class="status <?= status_class($r['status']) ?>">
                                            <?= h($r['status']) ?>
                                        </span>

                                    </td>

                                </tr>

                            <?php endforeach; ?>


                            <?php if (!$reservations): ?>

                                <tr>
                                    <td colspan="6" class="empty">
                                        No reservations yet.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        <?php endif; ?>

        <section class="panel">

            <div class="panel-title">

                <div>

                    <h2>
                        <?= $role === 'farmer'
                            ? 'My Saba Banana Inventory'
                            : 'Available Saba Bananas'
                        ?>
                    </h2>

                    <p class="muted">
                        All listings are specifically for Saba bananas.
                    </p>

                </div>

                <a class="text-link"
                   href="<?= $role === 'farmer'
                       ? 'my_products.php'
                       : 'products.php'
                   ?>">

                    View all →

                </a>

            </div>


            <div class="table-wrap">

                <table>

                    <thead>

                        <tr>

                            <th>Product</th>

                            <?php if ($role !== 'farmer'): ?>
                                <th>Farmer</th>
                            <?php endif; ?>

                            <th>Price</th>
                            <th>Available Stock</th>
                            <th>Status</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($products as $p): ?>

                            <tr>

                                <td>
                                    <b><?= h($p['produce_name']) ?></b>
                                </td>

                                <?php if ($role !== 'farmer'): ?>

                                    <td>
                                        <?= h($p['farmer_name']) ?>
                                    </td>

                                <?php endif; ?>

                                <td>
                                    <?= money($p['price']) ?>
                                    / <?= h($p['unit']) ?>
                                </td>

                                <td>
                                    <?= h($p['quantity']) ?>
                                    <?= h($p['unit']) ?>
                                </td>

                                <td>

                                    <span class="status <?= (
                                        (float) $p['quantity'] <= 0
                                            ? 'out-of-stock'
                                            : ((float) $p['quantity'] <= 5
                                                ? 'low-stock'
                                                : '')
                                    ) ?>">

                                        <?= (
                                            (float) $p['quantity'] <= 0
                                                ? 'Out of Stock'
                                                : ((float) $p['quantity'] <= 5
                                                    ? 'Low Stock'
                                                    : 'Active')
                                        ) ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <?php if (!$products): ?>

                            <tr>
                                <td colspan="5" class="empty">
                                    No Saba banana listings found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <section class="panel">

            <div class="panel-title">

                <div>

                    <h2>Surplus / Unsold Saba Bananas</h2>

                    <p class="muted">
                        Discounted excess batches shared with interested buyers.
                    </p>

                </div>

                <a class="text-link" href="surplus.php">
                    Open surplus board →
                </a>

            </div>


            <div class="table-wrap">

                <table>

                    <thead>

                        <tr>

                            <th>Batch</th>

                            <?php if ($role !== 'farmer'): ?>
                                <th>Farmer</th>
                            <?php endif; ?>

                            <th>Quantity</th>
                            <th>Discounted Price</th>
                            <th>Status</th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($surplus as $s): ?>

                            <tr>

                                <td>
                                    <?= h($s['produce_name'] ?? 'Saba Banana') ?>
                                </td>

                                <?php if ($role !== 'farmer'): ?>

                                    <td>
                                        <?= h($s['farmer_name'] ?? '') ?>
                                    </td>

                                <?php endif; ?>

                                <td>
                                    <?= h($s['quantity']) ?>
                                    <?= h($s['unit']) ?>
                                </td>

                                <td>
                                    <?= money($s['discounted_price']) ?>
                                    / <?= h($s['unit']) ?>
                                </td>

                                <td>

                                    <span class="status">
                                        <?= h($s['status']) ?>
                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <?php if (!$surplus): ?>

                            <tr>
                                <td colspan="5" class="empty">
                                    No surplus batches posted yet.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <?php if ($role === 'farmer' || $role === 'admin'): ?>

            <section class="panel">

                <div class="panel-title">

                    <div>

                        <h2>Saba Banana Maturity Estimates</h2>

                        <p class="muted">
                            Review estimates and correct maturity stages when needed.
                        </p>

                    </div>

                    <a class="btn btn-primary small-btn" href="maturity.php">
                        Upload Photo / Review
                    </a>

                </div>


                <div class="table-wrap">

                    <table>

                        <thead>

                            <tr>
                                <th>Scan Date</th>
                                <th>Image Quality</th>
                                <th>Banana No.</th>
                                <th>Estimated Stage</th>
                                <th>Confidence</th>
                                <th>Farmer Correction</th>
                            </tr>

                        </thead>


                        <tbody>

                            <?php foreach ($scans as $s): ?>

                                <tr>

                                    <td>
                                        <?= date('M d, Y', strtotime($s['created_at'])) ?>
                                    </td>

                                    <td>
                                        <?= h($s['image_quality']) ?>
                                    </td>

                                    <td>
                                        <?= $s['banana_number']
                                            ? ('#' . h($s['banana_number']))
                                            : '—'
                                        ?>
                                    </td>

                                    <td>
                                        <?= h($s['estimated_stage'] ?? 'Awaiting model') ?>
                                    </td>

                                    <td>
                                        <?= $s['confidence'] !== null
                                            ? number_format((float) $s['confidence'], 1) . '%'
                                            : '—'
                                        ?>
                                    </td>

                                    <td>
                                        <?= h($s['farmer_corrected_stage'] ?? 'Not reviewed') ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>


                            <?php if (!$scans): ?>

                                <tr>
                                    <td colspan="6" class="empty">
                                        No maturity scans uploaded.
                                        CNN model results will appear here after model integration.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>


                <p class="muted note">

                    Maturity results are advisory estimates based only on visible
                    banana surfaces. They do not assess hidden defects, taste,
                    or internal quality.

                </p>

            </section>

        <?php endif; ?>

        <footer class="app-footer">

            © 2026 FarmLink · Saba Banana Marketplace

        </footer>

    </main>

</div>

</body>
</html>
