<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

function product_emoji($category)
{
    $emojis = [
        'Vegetables'       => '🥬',
        'Fruits'           => '🍌',
        'Meat & Poultry'   => '🐓',
        'Eggs'             => '🥚',
        'Root Crops'       => '🥕',
        'Processed Foods'  => '🥫'
    ];

    return $emojis[$category] ?? '🌾';
}

$sql = "
    SELECT
        p.*,
        u.full_name AS farmer_name
    FROM products p
    JOIN users u ON u.id = p.farmer_id
    WHERE p.quantity > 0
    ORDER BY p.created_at DESC
    LIMIT 4
";

$stmt = $pdo->query($sql);

$featured = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>FarmLink | Fresh from Farmers</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body>

    <header class="site-header">

        <a class="brand" href="index.php">

            <span class="brand-mark">🌿</span>

            Farm<span>Link</span>

        </a>


        <nav>

            <a href="index.php">Home</a>

            <a href="products.php">Products</a>

            <a href="#about">About</a>

            <a href="#contact">Contact</a>

        </nav>


        <div class="header-actions">

            <a class="btn btn-outline" href="login.php">
                Login
            </a>

            <a class="btn btn-primary" href="register.php">
                Register
            </a>

        </div>

    </header>

    <section class="hero">

        <div class="hero-content">

            <span class="eyebrow light">
                LOCAL PRODUCE • DIRECT CONNECTIONS
            </span>


            <h1>
                Support Local Farmers
                <br>
                Buy Fresh, Buy Direct.
            </h1>


            <p>
                A web-based marketplace that connects local farmers
                with consumers. Fresh produce, fair prices, and
                stronger communities.
            </p>


            <a class="btn btn-primary btn-large" href="products.php">

                Shop Now

                <span>→</span>

            </a>

        </div>


        <div class="hero-shade"></div>

    </section>

    <section class="benefits wrap">

        <div>

            <b>🌱</b>

            <strong>
                Fresh & Quality Products
            </strong>

        </div>


        <div>

            <b>🚚</b>

            <strong>
                Direct from Farmers
                <br>
                No Middlemen
            </strong>

        </div>


        <div>

            <b>👥</b>

            <strong>
                Support Local Communities
            </strong>

        </div>

    </section>

    <section class="section wrap" id="about">


        <!-- SECTION HEADING -->

        <div class="section-heading">

            <span class="eyebrow">
                FARMLINK MARKETPLACE
            </span>


            <h2>
                Fresh produce, closer to home.
            </h2>


            <p>
                Discover products listed by local farmers.
            </p>

        </div>


        <!-- FEATURED PRODUCT GRID -->

        <div class="product-grid">

            <?php foreach ($featured as $p): ?>

                <article class="product-card">


                    <!-- PRODUCT IMAGE / EMOJI -->

                    <div class="product-photo">

                        <?= h(product_emoji($p['category'])) ?>

                    </div>


                    <!-- PRODUCT INFORMATION -->

                    <div class="product-info">

                        <h3>
                            <?= h($p['produce_name']) ?>
                        </h3>


                        <p>
                            <?= money($p['price']) ?>
                            / <?= h($p['unit']) ?>
                        </p>


                        <small>
                            Farmer:
                            <?= h($p['farmer_name']) ?>
                        </small>

                    </div>

                </article>

            <?php endforeach; ?>


            <!-- EMPTY PRODUCT MESSAGE -->

            <?php if (empty($featured)): ?>

                <p class="empty">
                    No featured products available yet.
                </p>

            <?php endif; ?>

        </div>


        <!-- BROWSE ALL PRODUCTS -->

        <div class="center">

            <a class="btn btn-primary" href="products.php">

                Browse all products

            </a>

        </div>

    </section>

    <footer class="footer" id="contact">


        <a class="brand" href="index.php">

            🌿Farm<span>Link</span>

        </a>


        <span>
            Local Farmers • Fresh Products • Stronger Communities
        </span>


        <span>
            © 2026 FarmLink
        </span>

    </footer>


</body>

</html>
