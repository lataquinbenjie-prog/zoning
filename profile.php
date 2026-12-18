<?php
session_start();
require_once __DIR__ . '/conn.php';
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$errors = [];
$success = '';
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$sessionUsername = (string)($_SESSION['user'] ?? '');

// Load current user
$user = null;
try {
    if ($userId > 0) {
        $stmt = $conn->prepare("SELECT id, full_name, username, password, role FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    if (!$user && $sessionUsername !== '') {
        $stmt = $conn->prepare("SELECT id, full_name, username, password, role FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$sessionUsername]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($user) $userId = (int)$user['id'];
    }
} catch (Exception $e) {
    $errors[] = 'Unable to load profile. Please check the database setup.';
}

// Fallback for default admin session (no DB row)
if (!$user) {
    $user = [
        'id' => 0,
        'full_name' => $_SESSION['full_name'] ?? $sessionUsername,
        'username' => $sessionUsername,
        'password' => '',
        'role' => $_SESSION['role'] ?? 'user',
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $usernameIn = trim($_POST['username'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($fullName === '') $errors[] = 'Full name is required.';
    if ($usernameIn === '') $errors[] = 'Username is required.';
    if (strlen($usernameIn) < 4) $errors[] = 'Username must be at least 4 characters.';

    $wantsPasswordChange = ($currentPassword !== '' || $newPassword !== '' || $confirmPassword !== '');
    if ($wantsPasswordChange) {
        if ($currentPassword === '') $errors[] = 'Current password is required to change password.';
        if (strlen($newPassword) < 6) $errors[] = 'New password must be at least 6 characters.';
        if (!preg_match('/[A-Z]/', $newPassword) || !preg_match('/[a-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword) || !preg_match('/[^A-Za-z0-9]/', $newPassword)) {
            $errors[] = 'New password must include an uppercase letter, lowercase letter, number, and special character.';
        }
        if ($newPassword !== $confirmPassword) $errors[] = 'New password and confirm password do not match.';
    }

    if (empty($errors)) {
        try {
            // Default admin session without DB record cannot be updated in DB
            if (empty($user['id'])) {
                $errors[] = 'This account cannot be updated from the database profile page.';
            } else {
                // Username uniqueness check
                $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1");
                $stmt->execute([$usernameIn, (int)$user['id']]);
                if ($stmt->fetchColumn()) {
                    $errors[] = 'Username is already taken.';
                } else {
                    if ($wantsPasswordChange) {
                        $storedPassword = (string)($user['password'] ?? '');
                        if ($storedPassword === '' || !password_verify($currentPassword, $storedPassword)) {
                            $errors[] = 'Current password is incorrect.';
                        }
                    }

                    if (empty($errors)) {
                        if ($wantsPasswordChange) {
                            $stmt = $conn->prepare("UPDATE users SET full_name = ?, username = ?, password = ? WHERE id = ?");
                            $stmt->execute([$fullName, $usernameIn, password_hash($newPassword, PASSWORD_DEFAULT), (int)$user['id']]);
                        } else {
                            $stmt = $conn->prepare("UPDATE users SET full_name = ?, username = ? WHERE id = ?");
                            $stmt->execute([$fullName, $usernameIn, (int)$user['id']]);
                        }

                        // Refresh session
                        $_SESSION['user'] = $usernameIn;
                        $_SESSION['full_name'] = $fullName;

                        // Reload user
                        $stmt = $conn->prepare("SELECT id, full_name, username, password, role FROM users WHERE id = ? LIMIT 1");
                        $stmt->execute([(int)$user['id']]);
                        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: $user;

                        $success = 'Profile updated successfully.';
                    }
                }
            }
        } catch (Exception $e) {
            $errors[] = 'Unable to update profile. Please check the database setup.';
        }
    }

    // Keep entered values on error
    if (!empty($errors)) {
        $user['full_name'] = $fullName;
        $user['username'] = $usernameIn;
    }
}

$username = $_SESSION['full_name'] ?? $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Zoning Clearance System</title>
    <link rel="stylesheet" href="style.css?v=32">
    <style>
        .profile-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .profile-form-grid .field { display: flex; flex-direction: column; gap: 7px; }
        .profile-form-grid .field.full { grid-column: 1 / -1; }
        .profile-form-grid label { font-size: 15px; font-weight: 600; color: #26352c; }
        .profile-form-grid input { width: 100%; padding: 11px 12px; border: 1px solid #ccc; border-radius: 5px; outline: none; font-size: 15px; font-family: inherit; }
        .profile-form-grid input:focus { border-color: #087a3e; box-shadow: 0 0 0 2px #e8f5ec; }
        .profile-subheading { grid-column: 1 / -1; font-size: 18px; font-weight: 600; border-bottom: 1px solid #e5e7eb; padding-bottom: 12px; margin-top: 12px; color: #26352c; }
        @media (max-width: 600px) {
            .profile-form-grid { grid-template-columns: 1fr; }
            .profile-form-grid .field.full, .profile-subheading { grid-column: auto; }
        }
    </style>
</head>
<body>
<div class="dashboard">
    <aside class="sidebar">
        <div class="brand"><img src="FB_IMG_1642759215171.jpg" alt="Logo" class="brand-logo"><h2>Zoning Clearance System</h2></div>
        <nav class="sidebar-nav">
            <a href="index.php" class="nav-link"><span>&#9638;</span> Dashboard</a>
            <a href="clearances.php" class="nav-link"><span>&#9636;</span> Clearances</a>
            <a href="clearance_form.php" class="nav-link"><span>&#43;</span> New Application</a>
            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            <a href="report.php" class="nav-link"><span>&#128202;</span> Reports</a>
            <a href="register_user.php" class="nav-link"><span>&#9817;</span> Users</a>
            <?php endif; ?>
            <a href="profile.php" class="nav-link active"><span>&#128100;</span> My Profile</a>
        </nav>
        <div class="sidebar-footer">Zoning Clearance Management System<br><small>Municipal Government</small></div>
    </aside>
    <div class="sidebar-overlay" onclick="document.querySelector('.sidebar').classList.remove('show')"></div>
    <main class="main-content">
        <header class="topbar">
            <button type="button" class="menu-toggle" aria-label="Toggle menu" onclick="document.querySelector('.sidebar').classList.toggle('show')">&#9776;</button>
            <div class="topbar-right">
                <div class="user-info"><div class="user-avatar">&#9817;</div><span>Welcome, <strong><?php echo h($username); ?></strong></span></div>
                <a href="logout.php" class="logout">Logout &#8599;</a>
            </div>
        </header>
        <section class="content">
            <div class="page-heading"><h1>My Profile</h1><p>Update your account information</p></div>

            <div class="panel pad-lg">
                <h2 class="page-title">Profile Information</h2>
                <p class="meta" style="margin-bottom:16px;">Manage your name, username, and password.</p>

                <?php if (!empty($errors)): ?>
                    <div class="errors"><strong>Please fix the following:</strong><ul><?php foreach ($errors as $e): ?><li><?php echo h($e); ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <?php if ($success): ?><div class="notice"><?php echo h($success); ?></div><?php endif; ?>

                <form method="post" action="profile.php">
                    <div class="profile-form-grid">
                        <div class="field">
                            <label for="full_name">Full Name</label>
                            <input type="text" id="full_name" name="full_name" value="<?php echo h($user['full_name'] ?? ''); ?>" required>
                        </div>
                        <div class="field">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" value="<?php echo h($user['username'] ?? ''); ?>" required>
                        </div>

                        <div class="profile-subheading">Account Security</div>

                        <div class="field full">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" placeholder="Enter current password (required only when changing password)">
                        </div>
                        <div class="field">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" placeholder="Enter new password">
                            <small class="meta">Use uppercase, lowercase, number, and special character.</small>
                        </div>
                        <div class="field">
                            <label for="confirm_password">Confirm Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password">
                        </div>
                    </div>

                    <div class="actions-row">
                        <button type="submit" class="btn">Save Changes</button>
                        <a class="btn btn-secondary" href="index.php">Cancel</a>
                    </div>
                </form>
            </div>
        </section>
    </main>
</div>
</body>
</html>
