
<?php
// 1. Database and authentication
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$u = $_SESSION['user'];

$msg = '';
$err = '';

// 2. Handle reservation actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // 3. Buyer: Create a reservation
    if ($action === 'reserve' && $u['role'] === 'buyer') {

        $pid = (int) ($_POST['product_id'] ?? 0);
        $qty = max(0, (float) ($_POST['quantity'] ?? 0));

        // Check product availability
        $q = $pdo->prepare("
            SELECT *
            FROM products
            WHERE id = ?
              AND quantity >= ?
              AND produce_name = 'Saba Banana'
        ");

        $q->execute([$pid, $qty]);
        $p = $q->fetch();

        if (!$p || $qty <= 0) {

            $err = 'Invalid quantity or Saba banana batch is unavailable.';

        } else {

            // Generate reservation code
            $code = 'RSV-' . date('ymd') . '-' .
                    strtoupper(bin2hex(random_bytes(2)));

            // Insert reservation
            $q = $pdo->prepare("
                INSERT INTO reservations (
                    reservation_code,
                    buyer_id,
                    farmer_id,
                    product_id,
                    quantity
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            $q->execute([
                $code,
                $u['id'],
                $p['farmer_id'],
                $pid,
                $qty
            ]);

            // Notify farmer
            $pdo->prepare("
                INSERT INTO notifications (
                    user_id,
                    title,
                    message,
                    related_type,
                    related_id
                )
                VALUES (?, ?, ?, ?, ?)
            ")->execute([
                $p['farmer_id'],
                'New Saba reservation',
                $u['full_name'] . ' reserved ' .
                $qty . ' ' . $p['unit'] .
                ' of your Saba bananas.',
                'reservation',
                $pdo->lastInsertId()
            ]);

            $msg = 'Reservation submitted. The farmer has been notified.';
        }

    }

    // 4. Farmer/Admin: Approve or reject reservation
    elseif (
        $action === 'status' &&
        in_array($u['role'], ['farmer', 'admin'], true)
    ) {

        $id = (int) ($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';

        // Validate reservation status
        if (!in_array($status, ['Approved', 'Rejected'], true)) {

            $err = 'Invalid reservation status.';

        } else {

            // Fetch reservation
            $sql = "
                SELECT *
                FROM reservations
                WHERE id = ?
            ";

            if ($u['role'] === 'farmer') {
                $sql .= " AND farmer_id = ?";
            }

            $q = $pdo->prepare($sql);

            $q->execute(
                $u['role'] === 'farmer'
                    ? [$id, $u['id']]
                    : [$id]
            );

            $r = $q->fetch();

            if ($r) {

                // Update reservation status
                $pdo->prepare("
                    UPDATE reservations
                    SET status = ?
                    WHERE id = ?
                ")->execute([
                    $status,
                    $id
                ]);

                // Notify buyer
                $pdo->prepare("
                    INSERT INTO notifications (
                        user_id,
                        title,
                        message,
                        related_type,
                        related_id
                    )
                    VALUES (?, ?, ?, ?, ?)
                ")->execute([
                    $r['buyer_id'],
                    'Reservation ' . $status,
                    'Your Saba banana reservation ' .
                    $r['reservation_code'] .
                    ' was ' . $status . '.',
                    'reservation',
                    $id
                ]);

                $msg = 'Reservation updated.';
            }
        }
    }
}

// 5. Fetch reservations based on user role

if ($u['role'] === 'farmer') {

    // Farmer: View buyer reservations
    $q = $pdo->prepare("
        SELECT
            r.*,
            p.produce_name,
            p.unit,
            b.full_name AS buyer_name
        FROM reservations r
        JOIN products p ON p.id = r.product_id
        JOIN users b ON b.id = r.buyer_id
        WHERE r.farmer_id = ?
        ORDER BY r.created_at DESC
    ");

    $q->execute([$u['id']]);

} elseif ($u['role'] === 'buyer') {

    // Buyer: View personal reservations
    $q = $pdo->prepare("
        SELECT
            r.*,
            p.produce_name,
            p.unit,
            f.full_name AS farmer_name
        FROM reservations r
        JOIN products p ON p.id = r.product_id
        JOIN users f ON f.id = r.farmer_id
        WHERE r.buyer_id = ?
        ORDER BY r.created_at DESC
    ");

    $q->execute([$u['id']]);

} else {

    // Admin: View all reservations
    $q = $pdo->query("
        SELECT
            r.*,
            p.produce_name,
            p.unit,
            b.full_name AS buyer_name
        FROM reservations r
        JOIN products p ON p.id = r.product_id
        JOIN users b ON b.id = r.buyer_id
        ORDER BY r.created_at DESC
    ");
}

$rows = $q->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Reservations | FarmLink</title>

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
                <span class="eyebrow">RESERVATION MANAGEMENT</span>

                <h1>
                    <?= $u['role'] === 'farmer'
                        ? 'Buyer Reservations'
                        : 'My Reservations'
                    ?>
                </h1>

                <p class="muted">
                    Reserve Saba banana batches before placing an order.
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

        <!-- Reservations Table -->
        <section class="panel">

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>Reservation Code</th>

                            <?php if ($u['role'] !== 'buyer'): ?>
                                <th>Buyer</th>
                            <?php else: ?>
                                <th>Farmer</th>
                            <?php endif; ?>

                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Date</th>
                            <th>Status</th>

                            <?php if (in_array($u['role'], ['farmer', 'admin'], true)): ?>
                                <th>Action</th>
                            <?php endif; ?>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($rows as $r): ?>
                            <tr>

                                <!-- Reservation Code -->
                                <td>
                                    <b><?= h($r['reservation_code']) ?></b>
                                </td>

                                <!-- Buyer or Farmer -->
                                <td>
                                    <?= h(
                                        $r['buyer_name'] ??
                                        $r['farmer_name'] ??
                                        ''
                                    ) ?>
                                </td>

                                <!-- Product -->
                                <td>
                                    <?= h($r['produce_name']) ?>
                                </td>

                                <!-- Quantity -->
                                <td>
                                    <?= h($r['quantity']) ?>
                                    <?= h($r['unit']) ?>
                                </td>

                                <!-- Reservation Date -->
                                <td>
                                    <?= date(
                                        'M d, Y',
                                        strtotime($r['created_at'])
                                    ) ?>
                                </td>

                                <!-- Reservation Status -->
                                <td>
                                    <span class="status <?= status_class($r['status']) ?>">
                                        <?= h($r['status']) ?>
                                    </span>
                                </td>

                                <!-- Farmer/Admin Actions -->
                                <?php if (in_array($u['role'], ['farmer', 'admin'], true)): ?>
                                    <td>

                                        <?php if ($r['status'] === 'Pending'): ?>

                                            <form method="post" class="inline-form">

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="status"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= $r['id'] ?>"
                                                >

                                                <button
                                                    class="btn btn-primary small-btn"
                                                    name="status"
                                                    value="Approved"
                                                >
                                                    Approve
                                                </button>

                                                <button
                                                    class="btn btn-danger small-btn"
                                                    name="status"
                                                    value="Rejected"
                                                >
                                                    Reject
                                                </button>

                                            </form>

                                        <?php else: ?>

                                            —

                                        <?php endif; ?>

                                    </td>
                                <?php endif; ?>

                            </tr>
                        <?php endforeach; ?>

                        <!-- Empty Reservations Message -->
                        <?php if (!$rows): ?>
                            <tr>
                                <td colspan="7" class="empty">
                                    No reservations found.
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
