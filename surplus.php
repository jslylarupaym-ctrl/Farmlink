
<?php
// 1. Database and authentication
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$u = $_SESSION['user'];

$msg = '';
$err = '';

// 2. Handle surplus listing submission
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    $u['role'] === 'farmer'
) {

    // Get form inputs
    $qty = (float) ($_POST['quantity'] ?? 0);
    $price = (float) ($_POST['discounted_price'] ?? 0);
    $desc = trim($_POST['description'] ?? '');
    $pid = (int) ($_POST['product_id'] ?? 0);

    // 3. Verify farmer's Saba Banana batch
    $q = $pdo->prepare("
        SELECT id, unit
        FROM products
        WHERE id = ?
          AND farmer_id = ?
          AND produce_name = 'Saba Banana'
    ");

    $q->execute([$pid, $u['id']]);
    $p = $q->fetch();

    // 4. Validate surplus information
    if (!$p || $qty <= 0 || $price < 0) {

        $err = 'Choose your Saba batch and enter a valid quantity and price.';

    } else {

        // 5. Insert surplus listing
        $pdo->prepare("
            INSERT INTO surplus_listings (
                farmer_id,
                product_id,
                quantity,
                unit,
                discounted_price,
                description
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ")->execute([
            $u['id'],
            $pid,
            $qty,
            $p['unit'],
            $price,
            $desc
        ]);

        $sid = $pdo->lastInsertId();

        // 6. Get all registered buyers
        $buyers = $pdo->query("
            SELECT id
            FROM users
            WHERE role = 'buyer'
        ")->fetchAll(PDO::FETCH_COLUMN);

        // 7. Notify buyers about the new surplus listing
        $ins = $pdo->prepare("
            INSERT INTO notifications (
                user_id,
                title,
                message,
                related_type,
                related_id
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        foreach ($buyers as $bid) {

            $ins->execute([
                $bid,
                'New surplus Saba bananas',
                'A farmer posted surplus Saba bananas at ₱' .
                number_format($price, 2) .
                ' per ' . $p['unit'] . '.',
                'surplus',
                $sid
            ]);
        }

        $msg = 'Surplus listing posted and interested buyers have been notified.';
    }
}

// 8. Fetch products and surplus listings based on user role

if ($u['role'] === 'farmer') {

    // Farmer: Get available Saba Banana batches
    $q = $pdo->prepare("
        SELECT *
        FROM products
        WHERE farmer_id = ?
          AND produce_name = 'Saba Banana'
          AND quantity > 0
        ORDER BY created_at DESC
    ");

    $q->execute([$u['id']]);
    $myProducts = $q->fetchAll();

    // Farmer: Get personal surplus listings
    $q = $pdo->prepare("
        SELECT
            s.*,
            p.produce_name
        FROM surplus_listings s
        LEFT JOIN products p ON p.id = s.product_id
        WHERE s.farmer_id = ?
        ORDER BY s.created_at DESC
    ");

    $q->execute([$u['id']]);
    $rows = $q->fetchAll();

} else {

    // Buyer/Admin: Get active surplus listings
    $myProducts = [];

    $rows = $pdo->query("
        SELECT
            s.*,
            p.produce_name,
            u.full_name AS farmer_name,
            u.address
        FROM surplus_listings s
        LEFT JOIN products p ON p.id = s.product_id
        JOIN users u ON u.id = s.farmer_id
        WHERE s.status = 'Active'
        ORDER BY s.created_at DESC
    ")->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Surplus Saba | FarmLink</title>

    <link rel="stylesheet" href="assets/style.css">
</head>

<body class="app-body">

<div class="app-layout">

    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="app-main">

        <!-- Page Header -->
        <div class="page-top">
            <div>
                <span class="eyebrow">SURPLUS RECOVERY</span>

                <h1>Surplus Saba Bananas</h1>

                <p class="muted">
                    Farmers can post excess or unsold batches;
                    buyers receive notifications.
                </p>
            </div>
        </div>

        <!-- Success Message -->
        <?php if ($msg): ?>
            <div class="alert success">
                <?= h($msg) ?>
            </div>
        <?php endif; ?>

        <!-- Error Message -->
        <?php if ($err): ?>
            <div class="alert error">
                <?= h($err) ?>
            </div>
        <?php endif; ?>

        <!-- Farmer: Post Surplus Batch -->
        <?php if ($u['role'] === 'farmer'): ?>

            <section class="panel">

                <h2>Post Surplus Batch</h2>

                <form method="post" class="product-form">

                    <!-- Select Saba Banana Batch -->
                    <label class="wide">
                        Saba Banana Batch

                        <select name="product_id" required>

                            <option value="">
                                Select batch
                            </option>

                            <?php foreach ($myProducts as $p): ?>
                                <option value="<?= $p['id'] ?>">
                                    Saba Banana ·
                                    <?= h($p['quantity']) ?>
                                    <?= h($p['unit']) ?>
                                    available
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </label>

                    <!-- Surplus Quantity -->
                    <label>
                        Surplus Quantity

                        <input
                            type="number"
                            name="quantity"
                            min="0.01"
                            step="0.01"
                            required
                        >
                    </label>

                    <!-- Discounted Price -->
                    <label>
                        Discounted Price (₱ / unit)

                        <input
                            type="number"
                            name="discounted_price"
                            min="0"
                            step="0.01"
                            required
                        >
                    </label>

                    <!-- Description -->
                    <label class="wide">
                        Details

                        <textarea
                            name="description"
                            placeholder="Describe the surplus batch and pickup details"
                        ></textarea>
                    </label>

                    <!-- Submit Button -->
                    <div class="wide">
                        <button class="btn btn-primary">
                            Post Surplus & Notify Buyers
                        </button>
                    </div>

                </form>

            </section>

        <?php endif; ?>

        <!-- Surplus Listings -->
        <section class="panel">

            <div class="panel-title">

                <h2>
                    <?= $u['role'] === 'farmer'
                        ? 'My Surplus Posts'
                        : 'Available Surplus Offers'
                    ?>
                </h2>

            </div>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>Produce</th>

                            <?php if ($u['role'] !== 'farmer'): ?>
                                <th>Farmer</th>
                            <?php endif; ?>

                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Details</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($rows as $r): ?>
                            <tr>

                                <!-- Produce Name -->
                                <td>
                                    <?= h($r['produce_name'] ?? 'Saba Banana') ?>
                                </td>

                                <!-- Farmer Name -->
                                <?php if ($u['role'] !== 'farmer'): ?>
                                    <td>
                                        <?= h($r['farmer_name']) ?>
                                    </td>
                                <?php endif; ?>

                                <!-- Quantity -->
                                <td>
                                    <?= h($r['quantity']) ?>
                                    <?= h($r['unit']) ?>
                                </td>

                                <!-- Discounted Price -->
                                <td>
                                    <?= money($r['discounted_price']) ?>
                                    / <?= h($r['unit']) ?>
                                </td>

                                <!-- Description -->
                                <td>
                                    <?= h($r['description']) ?>
                                </td>

                                <!-- Listing Status -->
                                <td>
                                    <span class="status">
                                        <?= h($r['status']) ?>
                                    </span>
                                </td>

                                <!-- Date Posted -->
                                <td>
                                    <?= date(
                                        'M d, Y',
                                        strtotime($r['created_at'])
                                    ) ?>
                                </td>

                            </tr>
                        <?php endforeach; ?>

                        <!-- Empty Listings Message -->
                        <?php if (!$rows): ?>
                            <tr>
                                <td colspan="7" class="empty">
                                    No surplus posts available.
                                </td>
                            </tr>
                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>
