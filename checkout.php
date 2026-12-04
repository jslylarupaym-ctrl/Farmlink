
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role('buyer');

$u = $_SESSION['user'];
$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    header('Location: cart.php');
    exit;
}

// Get cart product IDs
$ids = array_keys($cart);

$placeholders = implode(
    ',',
    array_fill(0, count($ids), '?')
);

// Get cart products
$stmt = $pdo->prepare(
    "SELECT *
     FROM products
     WHERE id IN ($placeholders)"
);

$stmt->execute($ids);
$items = $stmt->fetchAll();

// Calculate subtotal
$subtotal = 0;

foreach ($items as $product) {
    $qty = (int) $cart[$product['id']];

    $subtotal += (float) $product['price'] * $qty;
}

$fee = 40;
$error = '';

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $address = trim($_POST['delivery_address'] ?? '');

    if (empty($address)) {

        $error = 'Please enter a delivery address.';

    } else {

        try {

            $pdo->beginTransaction();

            // Generate order code
            $code = 'ORD-' . date('ymd') . '-' .
                strtoupper(bin2hex(random_bytes(2)));

            // Insert order
            $stmt = $pdo->prepare(
                "INSERT INTO orders
                (order_code, buyer_id, total_amount, delivery_address)
                VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $code,
                $u['id'],
                $subtotal + $fee,
                $address
            ]);

            $oid = (int) $pdo->lastInsertId();

            // Process each product
            foreach ($items as $product) {

                $pid = (int) $product['id'];
                $qty = (int) $cart[$pid];

                // Lock product stock
                $lock = $pdo->prepare(
                    "SELECT quantity
                     FROM products
                     WHERE id = ?
                     FOR UPDATE"
                );

                $lock->execute([$pid]);
                $stock = $lock->fetchColumn();

                // Check stock availability
                if ($stock === false || (int) $stock < $qty) {
                    throw new Exception(
                        'Insufficient stock for ' .
                        $product['produce_name']
                    );
                }

                // Deduct product stock
                $update = $pdo->prepare(
                    "UPDATE products
                     SET quantity = quantity - ?
                     WHERE id = ?"
                );

                $update->execute([
                    $qty,
                    $pid
                ]);

                // Insert order item
                $lineTotal = (float) $product['price'] * $qty;

                $line = $pdo->prepare(
                    "INSERT INTO order_items
                    (
                        order_id,
                        product_id,
                        farmer_id,
                        product_name,
                        quantity,
                        unit,
                        unit_price,
                        line_total
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $line->execute([
                    $oid,
                    $pid,
                    $product['farmer_id'],
                    $product['produce_name'],
                    $qty,
                    $product['unit'],
                    $product['price'],
                    $lineTotal
                ]);
            }

            // Complete order transaction
            $pdo->commit();

            // Clear shopping cart
            unset($_SESSION['cart']);

            // Redirect to order confirmation
            header('Location: orders.php?placed=' . urlencode($code));
            exit;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>Checkout | FarmLink</title>

    <link rel="stylesheet" href="assets/style.css">
</head>

<body class="app-body">

<div class="app-layout">

    <?php include 'includes/sidebar.php'; ?>

    <main class="app-main">

        <div class="page-top">
            <div>

                <span class="eyebrow">
                    ORDER CONFIRMATION
                </span>

                <h1>Checkout</h1>

                <p class="muted">
                    Confirm your delivery details.
                </p>

            </div>
        </div>

        <section class="panel checkout-panel">

            <!-- Order Summary -->
            <div>

                <h2>Order Summary</h2>

                <?php foreach ($items as $product): ?>

                    <?php
                    $qty = (int) $cart[$product['id']];
                    $lineTotal = (float) $product['price'] * $qty;
                    ?>

                    <div class="summary-row">

                        <span>
                            <?= h($product['produce_name']) ?>
                            ×
                            <?= $qty ?>
                        </span>

                        <b>
                            <?= money($lineTotal) ?>
                        </b>

                    </div>

                <?php endforeach; ?>

                <div class="summary-row">

                    <span>Delivery fee</span>

                    <b>
                        <?= money($fee) ?>
                    </b>

                </div>

                <div class="summary-row grand">

                    <span>Total</span>

                    <b>
                        <?= money($subtotal + $fee) ?>
                    </b>

                </div>

            </div>

            <!-- Delivery Information -->
            <form method="post" class="form-stack">

                <h2>Delivery Information</h2>

                <?php if (!empty($error)): ?>

                    <div class="alert error">
                        <?= h($error) ?>
                    </div>

                <?php endif; ?>

                <label>

                    Delivery address

                    <textarea
                        name="delivery_address"
                        required
                    ><?= h($u['address'] ?? '') ?></textarea>

                </label>

                <button
                    type="submit"
                    class="btn btn-primary full"
                >
                    Place Order
                </button>

                <a
                    href="cart.php"
                    class="btn btn-outline full"
                >
                    Back to Cart
                </a>

            </form>

        </section>

    </main>

</div>

</body>
</html>
