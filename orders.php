<?php
// 1. Database and authentication
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$u = $_SESSION['user'];

// 2. Fetch orders based on user role
if ($u['role'] === 'buyer') {

    // Buyer's orders
    $q = $pdo->prepare("
        SELECT
            o.*,
            (
                SELECT COUNT(*)
                FROM order_items i
                WHERE i.order_id = o.id
            ) AS item_count
        FROM orders o
        WHERE o.buyer_id = ?
        ORDER BY o.created_at DESC
    ");

    $q->execute([$u['id']]);
    $orders = $q->fetchAll();

} elseif ($u['role'] === 'farmer') {

    // Orders containing the farmer's products
    $q = $pdo->prepare("
        SELECT DISTINCT
            o.*,
            b.full_name AS buyer_name
        FROM orders o
        JOIN order_items i ON i.order_id = o.id
        JOIN users b ON b.id = o.buyer_id
        WHERE i.farmer_id = ?
        ORDER BY o.created_at DESC
    ");

    $q->execute([$u['id']]);
    $orders = $q->fetchAll();

} else {

    // Admin: all orders
    $orders = $pdo->query("
        SELECT
            o.*,
            u.full_name AS buyer_name
        FROM orders o
        JOIN users u ON u.id = o.buyer_id
        ORDER BY o.created_at DESC
    ")->fetchAll();
}

// 3. Admin order status update
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    $u['role'] === 'admin'
) {
    $id = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';

    $allowedStatuses = [
        'Pending',
        'Processing',
        'Shipped',
        'Delivered',
        'Cancelled'
    ];

    if (in_array($status, $allowedStatuses, true)) {

        $q = $pdo->prepare("
            UPDATE orders
            SET status = ?
            WHERE id = ?
        ");

        $q->execute([$status, $id]);
    }

    header('Location: orders.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Orders | FarmLink</title>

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
                <span class="eyebrow">ORDER MANAGEMENT</span>

                <h1>
                    <?= $u['role'] === 'farmer'
                        ? 'Orders Received'
                        : 'My Orders'
                    ?>
                </h1>

                <p class="muted">
                    Review order status and transaction details.
                </p>
            </div>
        </div>

        <!-- Order Success Message -->
        <?php if (isset($_GET['placed'])): ?>
            <div class="alert success">
                Order <?= h($_GET['placed']) ?> placed successfully!
            </div>
        <?php endif; ?>

        <!-- Orders Table -->
        <section class="panel">

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Date</th>

                            <?php if ($u['role'] !== 'buyer'): ?>
                                <th>Buyer</th>
                            <?php endif; ?>

                            <th>Total</th>
                            <th>Status</th>
                            <th>Details</th>

                            <?php if ($u['role'] === 'admin'): ?>
                                <th>Update Status</th>
                            <?php endif; ?>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($orders as $o): ?>
                            <tr>

                                <!-- Order Number -->
                                <td>
                                    <b><?= h($o['order_code']) ?></b>
                                </td>

                                <!-- Order Date -->
                                <td>
                                    <?= date(
                                        'M d, Y',
                                        strtotime($o['created_at'])
                                    ) ?>
                                </td>

                                <!-- Buyer Name -->
                                <?php if ($u['role'] !== 'buyer'): ?>
                                    <td>
                                        <?= h($o['buyer_name']) ?>
                                    </td>
                                <?php endif; ?>

                                <!-- Total Amount -->
                                <td>
                                    <?= money($o['total_amount']) ?>
                                </td>

                                <!-- Order Status -->
                                <td>
                                    <span class="status <?= status_class($o['status']) ?>">
                                        <?= h($o['status']) ?>
                                    </span>
                                </td>

                                <!-- View Order Details -->
                                <td>
                                    <a
                                        class="btn btn-soft small-btn"
                                        href="order_view.php?id=<?= $o['id'] ?>"
                                    >
                                        View
                                    </a>
                                </td>

                                <!-- Admin Status Update -->
                                <?php if ($u['role'] === 'admin'): ?>
                                    <td>
                                        <form method="post" class="inline-form">

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= $o['id'] ?>"
                                            >

                                            <select name="status">

                                                <?php foreach (
                                                    [
                                                        'Pending',
                                                        'Processing',
                                                        'Shipped',
                                                        'Delivered',
                                                        'Cancelled'
                                                    ] as $s
                                                ): ?>

                                                    <option
                                                        <?= $o['status'] === $s
                                                            ? 'selected'
                                                            : ''
                                                        ?>
                                                    >
                                                        <?= $s ?>
                                                    </option>

                                                <?php endforeach; ?>

                                            </select>

                                            <button class="btn btn-soft small-btn">
                                                Save
                                            </button>

                                        </form>
                                    </td>
                                <?php endif; ?>

                            </tr>
                        <?php endforeach; ?>

                        <!-- Empty Orders Message -->
                        <?php if (!$orders): ?>
                            <tr>
                                <td colspan="7" class="empty">
                                    No orders found.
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
