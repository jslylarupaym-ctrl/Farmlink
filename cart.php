
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role('buyer');

$u = $_SESSION['user'];

// Initialize shopping cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['product_id'] ?? 0);

    // Add product to cart
    if ($action === 'add' && $id > 0) {

        $qty = max(1, (int) ($_POST['quantity'] ?? 1));

        $stmt = $pdo->prepare(
            "SELECT id, quantity
             FROM products
             WHERE id = ? AND quantity > 0"
        );

        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if ($product) {
            $currentQty = $_SESSION['cart'][$id] ?? 0;

            $_SESSION['cart'][$id] = min(
                (int) $product['quantity'],
                $currentQty + $qty
            );
        }
    }

    // Remove product from cart
    elseif ($action === 'remove' && $id > 0) {
        unset($_SESSION['cart'][$id]);
    }

    // Update product quantities
    elseif ($action === 'update') {

        foreach ($_POST['qty'] ?? [] as $pid => $qty) {

            $pid = (int) $pid;
            $qty = max(1, (int) $qty);

            if ($pid <= 0) {
                continue;
            }

            $stmt = $pdo->prepare(
                "SELECT quantity
                 FROM products
                 WHERE id = ?"
            );

            $stmt->execute([$pid]);
            $stock = $stmt->fetchColumn();

            if ($stock !== false && (int) $stock > 0) {
                $_SESSION['cart'][$pid] = min(
                    $qty,
                    (int) $stock
                );
            } else {
                unset($_SESSION['cart'][$pid]);
            }
        }
    }

    // Redirect after POST
    header('Location: cart.php');
    exit;
}

// Get cart products
$items = [];
$subtotal = 0;

if (!empty($_SESSION['cart'])) {

    $ids = array_keys($_SESSION['cart']);

    $placeholders = implode(
        ',',
        array_fill(0, count($ids), '?')
    );

    $stmt = $pdo->prepare(
        "SELECT p.*, u.full_name AS farmer_name
         FROM products p
         JOIN users u ON u.id = p.farmer_id
         WHERE p.id IN ($placeholders)"
    );

    $stmt->execute($ids);
    $items = $stmt->fetchAll();

    foreach ($items as $item) {

        $qty = (int) $_SESSION['cart'][$item['id']];

        $subtotal += (float) $item['price'] * $qty;
    }
}

$deliveryFee = 40;
$grandTotal = $subtotal + $deliveryFee;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Cart | FarmLink</title>

    <link rel="stylesheet" href="assets/style.css">
</head>

<body class="app-body">

<div class="app-layout">

    <?php include 'includes/sidebar.php'; ?>

    <main class="app-main">

        <div class="page-top">
            <div>
                <span class="eyebrow">YOUR PURCHASE</span>

                <h1>Shopping Cart</h1>

                <p class="muted">
                    Review your selected farm products.
                </p>
            </div>
        </div>

        <section class="panel">

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Farmer</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Total</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($items as $item): ?>

                            <?php
                            $qty = (int) $_SESSION['cart'][$item['id']];
                            $itemTotal = (float) $item['price'] * $qty;
                            ?>

                            <tr>

                                <td>
                                    <b>
                                        <?= h($item['produce_name']) ?>
                                    </b>
                                </td>

                                <td>
                                    <?= h($item['farmer_name']) ?>
                                </td>

                                <td>
                                    <?= money($item['price']) ?>
                                </td>

                                <td>

                                    <form method="post" class="inline-form">

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="update"
                                        >

                                        <input
                                            type="number"
                                            min="1"
                                            max="<?= (int) $item['quantity'] ?>"
                                            name="qty[<?= (int) $item['id'] ?>]"
                                            value="<?= $qty ?>"
                                            class="qty-input"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-soft small-btn"
                                        >
                                            Update
                                        </button>

                                    </form>

                                </td>

                                <td>
                                    <?= money($itemTotal) ?>
                                </td>

                                <td>

                                    <form method="post">

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="remove"
                                        >

                                        <input
                                            type="hidden"
                                            name="product_id"
                                            value="<?= (int) $item['id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-danger small-btn"
                                        >
                                            Remove
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <?php if (empty($items)): ?>

                            <tr>
                                <td colspan="6" class="empty">

                                    Your cart is empty.

                                    <a href="products.php">
                                        Browse products
                                    </a>.

                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <?php if (!empty($items)): ?>

                <div class="cart-total">

                    <p>
                        Subtotal
                        <b><?= money($subtotal) ?></b>
                    </p>

                    <p>
                        Delivery fee
                        <b><?= money($deliveryFee) ?></b>
                    </p>

                    <h2>
                        Total
                        <strong><?= money($grandTotal) ?></strong>
                    </h2>

                    <a
                        class="btn btn-primary"
                        href="checkout.php"
                    >
                        Proceed to Checkout
                    </a>

                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
