<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get submitted form data
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass = $_POST['password'] ?? '';


    // Find user by email
    $sql = "
        SELECT
            id,
            full_name,
            email,
            password,
            role,
            phone,
            address
        FROM users
        WHERE email = ?
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);

    $u = $stmt->fetch();


    // Verify password
    if ($u && password_verify($pass, $u['password'])) {

        // Remove password from session data
        unset($u['password']);

        // Store user information
        $_SESSION['user'] = $u;

        // Redirect to dashboard
        header('Location: dashboard.php');
        exit();

    } else {

        // Display login error
        $error = 'Incorrect email address or password.';

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Login | FarmLink</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body class="auth-page login-bg">

    <a class="back-link" href="index.php">

        ← Back to home

    </a>

    <main class="auth-card login-card">


        <!-- LOGO -->

        <a class="brand centered" href="index.php">

            🌿 Farm<span>Link</span>

        </a>


        <!-- LOGIN HEADING -->

        <h1>
            Welcome back!
        </h1>


        <p class="muted center">
            Log in to your FarmLink account
        </p>

        <?php if ($error): ?>

            <div class="alert error">

                <?= h($error) ?>

            </div>

        <?php endif; ?>

        <form method="post" class="form-stack">


            <!-- EMAIL ADDRESS -->

            <label>

                Email address

                <input
                    type="email"
                    name="email"
                    required
                    placeholder="Email address"
                    autocomplete="email"
                >

            </label>


            <!-- PASSWORD -->

            <label>

                Password

                <input
                    type="password"
                    name="password"
                    required
                    placeholder="Password"
                    autocomplete="current-password"
                >

            </label>


            <!-- LOGIN BUTTON -->

            <button
                type="submit"
                class="btn btn-primary full"
            >

                Login

            </button>

        </form>

        <p class="center muted">

            Don't have an account?

            <a href="register.php">
                Register
            </a>

        </p>

    </main>


</body>

</html>
