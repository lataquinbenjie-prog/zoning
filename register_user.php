<?php
session_start();
require_once __DIR__ . '/conn.php';
if (!isset($_SESSION["user"])) { header("Location: login.php"); exit; }
if (($_SESSION["role"] ?? "") !== "admin") { header("Location: index.php"); exit; }
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$errors = [];
$success = "";
$editingId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editUser = null;

if ($editingId > 0) {
    try {
        $stmt = $conn->prepare("SELECT id, full_name, username, role FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$editingId]);
        $editUser = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if (!$editUser) {
            $errors[] = "User not found.";
            $editingId = 0;
        }
    } catch (Exception $e) {
        $errors[] = "Unable to load user information.";
        $editingId = 0;
        $editUser = null;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $userId = (int)($_POST["user_id"] ?? 0);
    $full_name = trim($_POST["full_name"] ?? "");
    $username_in = trim($_POST["username"] ?? "");
    $role = trim($_POST["role"] ?? "user");
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";

    if ($full_name === "") $errors[] = "Full name is required.";
    if ($username_in === "") $errors[] = "Username is required.";
    if (strlen($username_in) < 4) $errors[] = "Username must be at least 4 characters.";
    if (!in_array($role, ["admin", "user"], true)) $role = "user";

    $passwordChecks = function($pw) {
        return strlen($pw) >= 6
            && preg_match('/[A-Z]/', $pw)
            && preg_match('/[a-z]/', $pw)
            && preg_match('/[0-9]/', $pw)
            && preg_match('/[^A-Za-z0-9]/', $pw);
    };

    $isEdit = $userId > 0;
    if ($isEdit) {
        if ($password !== "" || $confirm !== "") {
            if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
            if (!$passwordChecks($password)) $errors[] = "Password must include an uppercase letter, lowercase letter, number, and special character.";
            if ($password !== $confirm) $errors[] = "Passwords do not match.";
        }
    } else {
        if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
        if (!$passwordChecks($password)) $errors[] = "Password must include an uppercase letter, lowercase letter, number, and special character.";
        if ($password !== $confirm) $errors[] = "Passwords do not match.";
    }

    if (empty($errors)) {
        try {
            if ($isEdit) {
                $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1");
                $stmt->execute([$username_in, $userId]);
                $existing = $stmt->fetchColumn();
                if ($existing || (strcasecmp($username_in, "admin") === 0 && strcasecmp((string)($editUser['username'] ?? ''), 'admin') !== 0)) {
                    $errors[] = "Username is already taken.";
                } else {
                    if ($password !== "") {
                        $stmt = $conn->prepare("UPDATE users SET full_name = ?, username = ?, role = ?, password = ? WHERE id = ?");
                        $stmt->execute([$full_name, $username_in, $role, password_hash($password, PASSWORD_DEFAULT), $userId]);
                    } else {
                        $stmt = $conn->prepare("UPDATE users SET full_name = ?, username = ?, role = ? WHERE id = ?");
                        $stmt->execute([$full_name, $username_in, $role, $userId]);
                    }
                    $success = "User information updated successfully.";

                    // Refresh edit user data
                    $stmt = $conn->prepare("SELECT id, full_name, username, role FROM users WHERE id = ? LIMIT 1");
                    $stmt->execute([$userId]);
                    $editUser = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
                    $editingId = $editUser ? (int)$editUser['id'] : 0;

                    // If the logged-in user edited their own account, refresh session display name.
                    if (isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $userId) {
                        $_SESSION['full_name'] = $full_name;
                        $_SESSION['user'] = $username_in;
                    } elseif (($_SESSION['user'] ?? '') === ($editUser['username'] ?? $username_in)) {
                        $_SESSION['full_name'] = $full_name;
                    }
                }
            } else {
                $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
                $stmt->execute([$username_in]);
                if ($stmt->fetchColumn() || strcasecmp($username_in, "admin") === 0) {
                    $errors[] = "Username is already taken.";
                } else {
                    $stmt = $conn->prepare("INSERT INTO users (full_name, username, password, role, created_at, created_by) VALUES (?, ?, ?, ?, NOW(), ?)");
                    $stmt->execute([$full_name, $username_in, password_hash($password, PASSWORD_DEFAULT), $role, $_SESSION["user"]]);
                    $success = "User account created successfully.";
                    $_POST = [];
                }
            }
        } catch (Exception $e) {
            $errors[] = $isEdit ? "Unable to update user. Please check the database setup." : "Unable to create user. Please check the database setup.";
        }
    }

    // If update failed, keep form values and editing context
    if (!empty($errors) && $userId > 0) {
        $editingId = $userId;
        if (!$editUser) {
            $editUser = ['id' => $userId, 'full_name' => $full_name, 'username' => $username_in, 'role' => $role];
        }
    }
}

$users = [];
try { $users = $conn->query("SELECT id, full_name, username, role, created_at FROM users ORDER BY created_at DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC); } catch (Exception $e) { $users = []; }
$username = $_SESSION['full_name'] ?? $_SESSION['user'];

$formValues = [
    'full_name' => $_POST['full_name'] ?? ($editUser['full_name'] ?? ''),
    'username' => $_POST['username'] ?? ($editUser['username'] ?? ''),
    'role' => $_POST['role'] ?? ($editUser['role'] ?? 'user'),
];
$isEditing = $editingId > 0 && $editUser;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Zoning Clearance System</title>
    <link rel="stylesheet" href="style.css?v=32">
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
            <a href="register_user.php" class="nav-link active"><span>&#9817;</span> Users</a>
            <?php endif; ?>
            <a href="profile.php" class="nav-link"><span>&#128100;</span> My Profile</a>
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
            <div class="page-heading"><h1>Manage Users</h1><p>Add and manage system accounts</p></div>
            <div class="panel pad-lg">
                <h2 class="page-title"><?php echo $isEditing ? 'Edit User' : 'Add User'; ?></h2>
                <p class="meta" style="margin-bottom:16px;"><?php echo $isEditing ? 'Update the selected user account information.' : 'Add a new user account for the system.'; ?></p>
                <?php if (!empty($errors)): ?>
                    <div class="errors"><strong>Please fix the following:</strong><ul><?php foreach ($errors as $e): ?><li><?php echo h($e); ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <?php if ($success): ?><div class="notice"><?php echo h($success); ?></div><?php endif; ?>
                <form method="post" action="register_user.php<?php echo $isEditing ? '?edit=' . urlencode((string)$editingId) : ''; ?>">
                    <?php if ($isEditing): ?>
                        <input type="hidden" name="user_id" value="<?php echo (int)$editingId; ?>">
                    <?php endif; ?>
                    <div class="form-grid">
                        <div class="field"><label for="full_name">Full Name <span class="req">*</span></label><input type="text" id="full_name" name="full_name" value="<?php echo h($formValues['full_name']); ?>" required></div>
                        <div class="field"><label for="username">Username <span class="req">*</span></label><input type="text" id="username" name="username" value="<?php echo h($formValues['username']); ?>" required></div>
                        <div class="field"><label for="role">Role</label><select id="role" name="role"><option value="user" <?php echo (($formValues["role"] ?? "") === "user") ? "selected" : ""; ?>>User</option><option value="admin" <?php echo (($formValues["role"] ?? "") === "admin") ? "selected" : ""; ?>>Admin</option></select></div>
                        <div class="field"></div>
                        <div class="field"><label for="password">Password <?php if (!$isEditing): ?><span class="req">*</span><?php endif; ?></label><input type="password" id="password" name="password" <?php echo $isEditing ? '' : 'required'; ?>><small class="meta"><?php echo $isEditing ? 'Leave blank to keep the current password. ' : ''; ?>Use uppercase, lowercase, number, and special character.</small></div>
                        <div class="field"><label for="confirm_password">Confirm Password <?php if (!$isEditing): ?><span class="req">*</span><?php endif; ?></label><input type="password" id="confirm_password" name="confirm_password" <?php echo $isEditing ? '' : 'required'; ?>></div>
                    </div>
                    <div class="actions-row">
                        <button type="submit" class="btn"><?php echo $isEditing ? 'Update User' : 'Add User'; ?></button>
                        <?php if ($isEditing): ?>
                            <a class="btn btn-secondary" href="register_user.php">Cancel Edit</a>
                        <?php else: ?>
                            <a class="btn btn-secondary" href="index.php">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            <div class="panel">
                <h2>User Accounts</h2>
                <?php if (empty($users)): ?>
                    <div class="empty">No user accounts yet. (Default admin login still works.)</div>
                <?php else: ?>
                <div class="table-wrapper">
                <table>
                    <thead><tr><th>Full Name</th><th>Username</th><th>Role</th><th>Created</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?php echo h($u["full_name"] ?? ""); ?></td>
                            <td><?php echo h($u["username"] ?? ""); ?></td>
                            <td><?php echo h(ucfirst($u["role"] ?? "user")); ?></td>
                            <td><?php echo h($u["created_at"] ?? ""); ?></td>
                            <td><a class="btn btn-sm" href="register_user.php?edit=<?php echo urlencode((string)($u['id'] ?? '')); ?>">Edit</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>
</body>
</html>
