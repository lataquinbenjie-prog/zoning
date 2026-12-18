<?php
session_start();
require_once __DIR__ . '/conn.php';
if (isset($_SESSION["user"])) { header("Location: index.php"); exit; }
$errors = [];
$success = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = trim($_POST["full_name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";
    if ($full_name === "") $errors[] = "Full name is required.";
    if ($username === "") $errors[] = "Username is required.";
    if (strlen($username) < 4) $errors[] = "Username must be at least 4 characters.";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
    if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = "Password must include an uppercase letter, lowercase letter, number, and special character.";
    }
    if ($password !== $confirm) $errors[] = "Passwords do not match.";
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$username]);
            $exists = $stmt->fetchColumn();
            if ($exists || strcasecmp($username, "admin") === 0) {
                $errors[] = "Username is already taken.";
            } else {
                $stmt = $conn->prepare("INSERT INTO users (full_name, username, password, role, created_at) VALUES (?, ?, ?, 'user', NOW())");
                $stmt->execute([$full_name, $username, password_hash($password, PASSWORD_DEFAULT)]);
                $success = "Account created successfully. You can now log in.";
                $_POST = [];
            }
        } catch (Exception $e) { $errors[] = "Unable to create account. Please check the database setup."; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Account - Zoning Clearance System</title>
    <link rel="stylesheet" href="style.css?v=32">
</head>
<body class="login-page">
    <div class="login-card">
        <h1>Create Account</h1>
        <p class="sub">Register to access the Zoning Clearance System</p>
        <?php if (!empty($errors)): ?>
            <div class="error"><ul style="margin:0 0 0 18px; padding:0;"><?php foreach ($errors as $e): ?><li><?php echo htmlspecialchars($e); ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <?php if ($success): ?><div class="notice"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
        <form method="post" action="register.php">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($_POST["full_name"] ?? ""); ?>" required>
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($_POST["username"] ?? ""); ?>" required>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
            <p class="hint" style="margin-top:-8px; margin-bottom:12px; text-align:left;">Use uppercase, lowercase, number, and special character.</p>
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
            <button type="submit">Register</button>
        </form>
        <p class="hint">Already have an account? <a href="login.php">Login</a></p>
    </div>
</body>
</html>
