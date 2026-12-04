<?php
// 1. Database and authentication
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';

// 2. Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get form inputs
    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $role = $_POST['role'] ?? 'buyer';

    $pass = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // 3. Validate registration information
    if (
        !$name ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !$address ||
        !in_array($role, ['farmer', 'buyer'], true) ||
        strlen($pass) < 8 ||
        $pass !== $confirm
    ) {
        $error = 'Please complete all fields. Use a valid email and matching password with at least 8 characters.';

    } else {

        try {

            // 4. Insert new user into database
            $q = $pdo->prepare("
                INSERT INTO users (
                    full_name,
                    email,
                    password,
                    role,
                    phone,
                    address
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $q->execute([
                $name,
                $email,
                password_hash($pass, PASSWORD_DEFAULT),
                $role,
                $phone,
                $address
            ]);

            // 5. Create user session
            $_SESSION['user'] = [
                'id' => (int) $pdo->lastInsertId(),
                'full_name' => $name,
                'email' => $email,
                'role' => $role,
                'phone' => $phone,
                'address' => $address
            ];

            // 6. Redirect to dashboard
            header('Location: dashboard.php');
            exit;

        } catch (PDOException $e) {

            // Handle duplicate email or database error
            if ($e->getCode() === '23000') {
                $error = 'That email address is already registered.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Register | FarmLink</title>

    <link rel="stylesheet" href="assets/style.css">
</head>

<body class="auth-page">

    <!-- Back to Home -->
    <a class="back-link" href="index.php">
        ← Back to home
    </a>

    <!-- Registration Card -->
    <main class="auth-card">

        <!-- Brand -->
        <a class="brand centered" href="index.php">
            🌿 Farm<span>Link</span>
        </a>

        <h1>Create your account</h1>

        <p class="muted center">
            Join our local farming community
        </p>

        <!-- Error Message -->
        <?php if ($error): ?>
            <div class="alert error">
                <?= h($error) ?>
            </div>
        <?php endif; ?>

        <!-- Registration Form -->
        <form method="post" class="form-stack">

            <!-- Account Type -->
            <label>
                Account type

                <select name="role">
                    <option value="farmer">Farmer</option>
                    <option value="buyer" selected>Buyer</option>
                </select>
            </label>

            <!-- Full Name -->
            <label>
                Full name

                <input
                    type="text"
                    name="full_name"
                    required
                    placeholder="Your full name"
                >
            </label>

            <!-- Email Address -->
            <label>
                Email address

                <input
                    type="email"
                    name="email"
                    required
                    placeholder="you@example.com"
                >
            </label>

            <!-- Phone Number -->
            <label>
                Phone number

                <input
                    type="text"
                    name="phone"
                    placeholder="09XXXXXXXXX"
                >
            </label>

            <!-- Address -->
            <label>
                Address / Municipality

                <input
                    type="text"
                    name="address"
                    required
                    placeholder="City or municipality"
                >
            </label>

            <!-- Password -->
            <label>
                Password

                <input
                    type="password"
                    name="password"
                    minlength="8"
                    required
                >
            </label>

            <!-- Confirm Password -->
            <label>
                Confirm password

                <input
                    type="password"
                    name="confirm_password"
                    minlength="8"
                    required
                >
            </label>

            <!-- Submit Button -->
            <button class="btn btn-primary full">
                Register
            </button>

        </form>

        <!-- Login Link -->
        <p class="center muted">
            Already have an account?
            <a href="login.php">Login</a>
        </p>

    </main>

</body>
</html>
