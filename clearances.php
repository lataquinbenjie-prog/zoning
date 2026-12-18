<?php
session_start();
require_once __DIR__ . '/conn.php';
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$isAdmin = (($_SESSION['role'] ?? '') === 'admin');
$q = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$allowedStatuses = ['Pending', 'Approved', 'Denied'];
if (!in_array($statusFilter, $allowedStatuses, true)) $statusFilter = '';

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $targetId = (int)($_POST['id'] ?? 0);
    $targetType = trim($_POST['type'] ?? '');
    $table = '';
    if ($targetType === 'Business Zoning Clearance') $table = 'business_clearances';
    if ($targetType === 'Locational Clearance') $table = 'locational_clearances';

    if ($targetId > 0 && $table !== '') {
        try {
            if ($action === 'approve') {
                $stmt = $conn->prepare("UPDATE {$table} SET status = 'Approved' WHERE id = ?");
                $stmt->execute([$targetId]);
            } elseif ($action === 'release_print') {
                // Admin approval to release/print (separate from clearance approval status)
                $stmt = $conn->prepare("UPDATE {$table} SET print_released = 1 WHERE id = ?");
                $stmt->execute([$targetId]);
            }
        } catch (Exception $e) {
            // ignore and reload
        }
    }

    $redirect = 'clearances.php';
    $params = array_filter(['q' => $q, 'status' => $statusFilter], fn($v) => $v !== '');
    if (!empty($params)) $redirect .= '?' . http_build_query($params);
    header('Location: ' . $redirect);
    exit;
}

$where = " WHERE 1=1";
$params = [];
if ($statusFilter !== '') { $where .= " AND status = ?"; $params[] = $statusFilter; }
if ($q !== '') {
    $where .= " AND (control_no LIKE ? OR clearance_type LIKE ? OR applicant_name LIKE ? OR project_type LIKE ? OR location LIKE ? OR created_by LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like, $like);
}
$sql = "SELECT id, control_no, clearance_type, applicant_name, project_type, location, status, date_filed, created_by, print_released FROM business_clearances{$where}
        UNION ALL
        SELECT id, control_no, clearance_type, applicant_name, project_type, location, status, date_filed, created_by, print_released FROM locational_clearances{$where}
        ORDER BY date_filed DESC, id DESC";
$filtered = []; $dbError = '';
try {
    $stmt = $conn->prepare($sql);
    $stmt->execute(array_merge($params, $params));
    $filtered = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $dbError = 'Unable to load clearances. Please check the database setup.';
}

// Resolve stored creators to user full names (handles older records that stored a username).
$fullNamesByUsername = [];
try {
    $userRows = $conn->query("SELECT full_name, username FROM users ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($userRows as $u) {
        $fullName = trim((string)($u['full_name'] ?? ''));
        $userName = trim((string)($u['username'] ?? ''));
        if ($fullName !== '' && $userName !== '') $fullNamesByUsername[$userName] = $fullName;
    }
} catch (Exception $e) {
}
$singleUserName = count($fullNamesByUsername) === 1 ? array_values($fullNamesByUsername)[0] : '';
$displayCreator = function ($value) use ($fullNamesByUsername, $singleUserName) {
    $value = trim((string)$value);
    if ($value === '') return $singleUserName !== '' ? $singleUserName : '-';
    return $fullNamesByUsername[$value] ?? $value;
};
$username = $_SESSION['full_name'] ?? $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clearances - Zoning Clearance System</title>
    <link rel="stylesheet" href="style.css?v=32">
</head>
<body>
<div class="dashboard">
    <aside class="sidebar">
        <div class="brand">
            <img src="FB_IMG_1642759215171.jpg" alt="Logo" class="brand-logo">
            <h2>Zoning Clearance System</h2>
        </div>
        <nav class="sidebar-nav">
            <a href="index.php" class="nav-link"><span>&#9638;</span> Dashboard</a>
            <a href="clearances.php" class="nav-link active"><span>&#9636;</span> Clearances</a>
            <a href="clearance_form.php" class="nav-link"><span>&#43;</span> New Application</a>
            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            <a href="report.php" class="nav-link"><span>&#128202;</span> Reports</a>
            <a href="register_user.php" class="nav-link"><span>&#9817;</span> Users</a>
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
                <div class="user-info">
                    <div class="user-avatar">&#9817;</div>
                    <span>Welcome, <strong><?php echo h($username); ?></strong></span>
                </div>
                <a href="logout.php" class="logout">Logout &#8599;</a>
            </div>
        </header>

        <section class="content">
            <div class="page-heading">
                <h1>Clearances</h1>
                <p>Manage applications</p>
            </div>

            <div class="panel">
                <div class="panel-header">
                    <h2>Clearance Applications</h2>
                    <a class="btn" href="clearance_form.php">+ New Application</a>
                </div>
                <form class="filters" method="get" action="clearances.php">
                    <div class="filter-field filter-search">
                        <label for="q">Search</label>
                        <input type="text" id="q" name="q" placeholder="Control no., type, applicant, project, location, creator..." value="<?php echo h($q); ?>">
                    </div>
                    <div class="filter-field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="">All Statuses</option>
                            <option value="Pending" <?php echo $statusFilter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="Approved" <?php echo $statusFilter === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="Denied" <?php echo $statusFilter === 'Denied' ? 'selected' : ''; ?>>Denied</option>
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn">Filter</button>
                        <a class="btn btn-secondary" href="clearances.php">Reset</a>
                    </div>
                </form>
                <?php if ($dbError !== ''): ?>
                    <div class="errors"><?php echo h($dbError); ?></div>
                <?php elseif (empty($filtered)): ?>
                    <div class="empty">No clearance applications found.</div>
                <?php else: ?>
                <div class="table-wrapper">
                <table class="clearances-table">
                    <thead>
                        <tr>
                            <th>Control No.</th>
                            <th>Date Filed</th>
                            <th>Clearance Type</th>
                            <th>Created By</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($filtered as $c): ?>
                        <tr>
                            <td><?php echo h($c['control_no'] ?? ''); ?></td>
                            <td><?php echo h($c['date_filed'] ?? ''); ?></td>
                            <td><?php echo h($c['clearance_type'] ?? '-'); ?></td>
                            <td><?php echo h($displayCreator($c['created_by'] ?? '')); ?></td>
                            <td>
                                <span class="badge <?php echo h($c['status'] ?? 'Pending'); ?>"><?php echo h($c['status'] ?? 'Pending'); ?></span>
                                <?php if ((int)($c['print_released'] ?? 0) === 1): ?>
                                    <div class="meta" style="margin-top:4px; color:#087a3e; font-weight:600;">Released for Print</div>
                                <?php elseif (($c['status'] ?? '') === 'Approved'): ?>
                                    <div class="meta" style="margin-top:4px; color:#b45309; font-weight:600;">Awaiting Admin Release</div>
                                <?php endif; ?>
                            </td>
                            <td class="actions-cell">
                                <div class="action-buttons">
                                    <a class="btn btn-sm" href="view_clearance.php?id=<?php echo urlencode((string)($c['id'] ?? '')); ?>&type=<?php echo urlencode((string)($c['clearance_type'] ?? '')); ?>">View</a>
                                    <?php if ($isAdmin && (($c['status'] ?? 'Pending') !== 'Approved')): ?>
                                        <form method="post" action="clearances.php<?php echo ($q !== '' || $statusFilter !== '') ? '?' . h(http_build_query(array_filter(['q'=>$q,'status'=>$statusFilter]))) : ''; ?>" style="display:inline;">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="id" value="<?php echo (int)($c['id'] ?? 0); ?>">
                                            <input type="hidden" name="type" value="<?php echo h($c['clearance_type'] ?? ''); ?>">
                                            <button type="submit" class="btn btn-sm">Approve</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($isAdmin && (($c['status'] ?? '') === 'Approved') && (int)($c['print_released'] ?? 0) !== 1): ?>
                                        <form method="post" action="clearances.php<?php echo ($q !== '' || $statusFilter !== '') ? '?' . h(http_build_query(array_filter(['q'=>$q,'status'=>$statusFilter]))) : ''; ?>" style="display:inline;">
                                            <input type="hidden" name="action" value="release_print">
                                            <input type="hidden" name="id" value="<?php echo (int)($c['id'] ?? 0); ?>">
                                            <input type="hidden" name="type" value="<?php echo h($c['clearance_type'] ?? ''); ?>">
                                            <button type="submit" class="btn btn-sm">Release for Print</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <div class="note">Showing <?php echo count($filtered); ?> record(s).</div>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>
</body>
</html>
