<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_role('farmer');

$u = $_SESSION['user'];

$msg = '';
$err = '';
$edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $act = $_POST['action'] ?? '';

    $id = (int) ($_POST['id'] ?? 0);

    if ($act === 'delete') {

        $sql = "
            DELETE FROM products
            WHERE id = ?
            AND farmer_id = ?
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $id,
            $u['id']
        ]);

        $msg = 'Product deleted.';

    } else {

        $name = 'Saba Banana';

        $category = 'Saba Banana';

        $qty = filter_var(
            $_POST['quantity'] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        $price = filter_var(
            $_POST['price'] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        $unit = $_POST['unit'] ?? 'kg';

        $desc = trim($_POST['description'] ?? '');

        $validUnits = [
            'kg',
            'bundle',
            'piece',
            'sack',
            'dozen'
        ];


        if (
            $qty === false ||
            $qty < 0 ||
            $price === false ||
            $price < 0 ||
            !in_array($unit, $validUnits, true)
        ) {

            $err = 'Please provide valid product information.';

        }

        elseif ($act === 'add') {

            $sql = "
                INSERT INTO products (
                    farmer_id,
                    produce_name,
                    category,
                    quantity,
                    unit,
                    price,
                    description
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $u['id'],
                $name,
                $category,
                $qty,
                $unit,
                $price,
                $desc
            ]);

            $msg = 'Product added successfully.';

        }

        elseif ($act === 'update') {

            $sql = "
                UPDATE products
                SET
                    produce_name = ?,
                    category = ?,
                    quantity = ?,
                    unit = ?,
                    price = ?,
                    description = ?
                WHERE id = ?
                AND farmer_id = ?
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $name,
                $category,
                $qty,
                $unit,
                $price,
                $desc,
                $id,
                $u['id']
            ]);

            $msg = 'Product updated successfully.';

        }

    }

}

if (isset($_GET['edit'])) {

    $sql = "
        SELECT *
        FROM products
        WHERE id = ?
        AND farmer_id = ?
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        (int) $_GET['edit'],
        $u['id']
    ]);

    $edit = $stmt->fetch();

}

$sql = "
    SELECT *
    FROM products
    WHERE farmer_id = ?
    ORDER BY created_at DESC
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    $u['id']
]);

$products = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>My Products | FarmLink</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body class="app-body">

<div class="app-layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>


    <main class="app-main">

        <div class="page-top">

            <div>

                <span class="eyebrow">
                    FARMER MANAGEMENT
                </span>


                <h1>
                    My Products
                </h1>


                <p class="muted">
                    Manage your produce listings and available stock.
                </p>

            </div>

        </div>

        <?php if ($msg): ?>

            <div class="alert success">

                <?= h($msg) ?>

            </div>

        <?php endif; ?>


        <?php if ($err): ?>

            <div class="alert error">

                <?= h($err) ?>

            </div>

        <?php endif; ?>

        <section class="panel">


            <h2>

                <?= $edit
                    ? 'Edit Saba Banana Batch'
                    : 'Add Saba Banana Batch'
                ?>

            </h2>


            <form method="post" class="product-form">


                <!-- FORM ACTION -->

                <input
                    type="hidden"
                    name="action"
                    value="<?= $edit ? 'update' : 'add' ?>"
                >


                <!-- PRODUCT ID -->

                <input
                    type="hidden"
                    name="id"
                    value="<?= h($edit['id'] ?? '') ?>"
                >


                <!-- PRODUCT NAME -->

                <label>

                    Product

                    <input
                        type="text"
                        value="Saba Banana"
                        disabled
                    >

                    <small class="muted">
                        FarmLink is a Saba banana-only marketplace.
                    </small>

                </label>


                <!-- HIDDEN PRODUCT INFORMATION -->

                <input
                    type="hidden"
                    name="produce_name"
                    value="Saba Banana"
                >

                <input
                    type="hidden"
                    name="category"
                    value="Saba Banana"
                >


                <!-- PRODUCT PRICE -->

                <label>

                    Price (₱)

                    <input
                        type="number"
                        name="price"
                        min="0"
                        step=".01"
                        required
                        value="<?= h($edit['price'] ?? '') ?>"
                    >

                </label>


                <!-- STOCK QUANTITY -->

                <label>

                    Stock quantity

                    <input
                        type="number"
                        name="quantity"
                        min="0"
                        step=".01"
                        required
                        value="<?= h($edit['quantity'] ?? '') ?>"
                    >

                </label>


                <!-- UNIT -->

                <label>

                    Unit

                    <select name="unit">

                        <?php foreach (
                            ['kg', 'bundle', 'piece', 'sack', 'dozen']
                            as $unit
                        ): ?>

                            <option
                                value="<?= h($unit) ?>"
                                <?= ($edit['unit'] ?? 'kg') === $unit
                                    ? 'selected'
                                    : ''
                                ?>
                            >

                                <?= h($unit) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </label>


                <!-- DESCRIPTION -->

                <label class="wide">

                    Description

                    <textarea name="description"><?= h(
                        $edit['description'] ?? ''
                    ) ?></textarea>

                </label>


                <!-- FORM BUTTONS -->

                <div class="wide form-actions">


                    <button
                        type="submit"
                        class="btn btn-primary"
                    >

                        <?= $edit
                            ? 'Save Changes'
                            : 'Add Product'
                        ?>

                    </button>


                    <?php if ($edit): ?>

                        <a
                            class="btn btn-outline"
                            href="my_products.php"
                        >

                            Cancel

                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </section>

        <section class="panel">


            <!-- TABLE HEADER -->

            <div class="panel-title">

                <h2>
                    Product Inventory
                </h2>


                <span class="muted">

                    <?= count($products) ?> products

                </span>

            </div>


            <!-- PRODUCT TABLE -->

            <div class="table-wrap">

                <table>


                    <!-- TABLE HEAD -->

                    <thead>

                        <tr>

                            <th>Product</th>

                            <th>Price</th>

                            <th>Stock</th>

                            <th>Status</th>

                            <th>Date Added</th>

                            <th>Actions</th>

                        </tr>

                    </thead>


                    <!-- TABLE BODY -->

                    <tbody>

                        <?php foreach ($products as $p): ?>

                            <?php

                            // Determine stock status

                            $st = (float) $p['quantity'] <= 0
                                ? 'Out of Stock'
                                : (
                                    (float) $p['quantity'] <= 5
                                        ? 'Low Stock'
                                        : 'Active'
                                );

                            ?>

                            <tr>


                                <!-- PRODUCT NAME -->

                                <td>

                                    <b>
                                        <?= h($p['produce_name']) ?>
                                    </b>

                                </td>


                                <!-- PRODUCT PRICE -->

                                <td>

                                    <?= money($p['price']) ?>

                                    / <?= h($p['unit']) ?>

                                </td>


                                <!-- AVAILABLE STOCK -->

                                <td>

                                    <?= h($p['quantity']) ?>

                                    <?= h($p['unit']) ?>

                                </td>


                                <!-- STOCK STATUS -->

                                <td>

                                    <span class="status <?= status_class($st) ?>">

                                        <?= h($st) ?>

                                    </span>

                                </td>


                                <!-- DATE ADDED -->

                                <td>

                                    <?= date(
                                        'M d, Y',
                                        strtotime($p['created_at'])
                                    ) ?>

                                </td>


                                <!-- PRODUCT ACTIONS -->

                                <td class="actions-cell">


                                    <!-- EDIT BUTTON -->

                                    <a
                                        class="btn btn-soft small-btn"
                                        href="?edit=<?= (int) $p['id'] ?>"
                                    >

                                        Edit

                                    </a>


                                    <!-- DELETE FORM -->

                                    <form
                                        method="post"
                                        onsubmit="return confirm('Delete this product?')"
                                    >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >


                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $p['id'] ?>"
                                        >


                                        <button
                                            type="submit"
                                            class="btn btn-danger small-btn"
                                        >

                                            Delete

                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>


                        <!-- EMPTY INVENTORY MESSAGE -->

                        <?php if (!$products): ?>

                            <tr>

                                <td colspan="6" class="empty">

                                    You have not added any products.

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
