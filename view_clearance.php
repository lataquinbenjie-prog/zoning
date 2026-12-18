<?php
session_start();
require_once __DIR__ . '/conn.php';
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$typeParam = trim($_GET['type'] ?? '');
$record = null;
$recordTable = '';
if ($id > 0) {
    try { [$record, $recordTable] = fetch_clearance_by_id($conn, $id, $typeParam); } catch (Exception $e) { $record = null; $recordTable = ''; }
}
if (!$record) { header('Location: clearances.php'); exit; }
$saved = isset($_GET['saved']);
$username = $_SESSION['full_name'] ?? $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Clearance - Zoning Clearance System</title>
    <link rel="stylesheet" href="style.css?v=32">
</head>
<body>
<div class="dashboard">
    <aside class="sidebar">
        <div class="brand"><img src="FB_IMG_1642759215171.jpg" alt="Logo" class="brand-logo"><h2>Zoning Clearance System</h2></div>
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
                <div class="user-info"><div class="user-avatar">&#9817;</div><span>Welcome, <strong><?php echo h($username); ?></strong></span></div>
                <a href="logout.php" class="logout">Logout &#8599;</a>
            </div>
        </header>
        <section class="content">
            <div class="page-heading page-heading-row">
                <div>
                    <h1>View Clearance</h1>
                    <p>Application details</p>
                </div>
                <div class="actions-row" style="margin-top:0;">
                    <a class="btn" href="clearance_form.php?id=<?php echo urlencode((string)$record['id']); ?>&type=<?php echo urlencode((string)($record['clearance_type'] ?? '')); ?>">Edit</a>
                    <?php $isAdmin = (($_SESSION['role'] ?? '') === 'admin'); ?>
                    <?php if ($isAdmin || (int)($record['print_released'] ?? 0) === 1): ?>
                        <a class="btn" href="print_clearance.php?id=<?php echo urlencode((string)$record['id']); ?>&type=<?php echo urlencode((string)($record['clearance_type'] ?? '')); ?>" target="_blank">Print</a>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary" disabled title="Admin release required before printing">Print (Admin Release Required)</button>
                    <?php endif; ?>
                    <a class="btn btn-danger" href="delete_clearance.php?id=<?php echo urlencode((string)$record['id']); ?>&type=<?php echo urlencode((string)($record['clearance_type'] ?? '')); ?>" onclick="return confirm('Delete this clearance application?');">Delete</a>
                    <a class="btn btn-secondary" href="clearances.php">Back to List</a>
                </div>
            </div>
            <div class="panel pad-lg">
                <?php if ($saved): ?><div class="notice">Clearance application saved successfully.</div><?php endif; ?>
                <div class="detail-header">
                    <div>
                        <h2>Zoning Clearance</h2>
                        <div class="meta">Control No.: <?php echo h($record['control_no'] ?? ''); ?></div>
                    </div>
                    <span class="badge <?php echo h($record['status'] ?? 'Pending'); ?>"><?php echo h($record['status'] ?? 'Pending'); ?></span>
                </div>
                <div class="detail-grid">
                    <div class="field"><div class="label">Date Filed</div><div class="value"><?php echo h($record['date_filed'] ?? ''); ?></div></div>
                    <div class="field"><div class="label">Control No.</div><div class="value"><?php echo h($record['control_no'] ?? ''); ?></div></div>
                    <div class="field"><div class="label">Clearance Type</div><div class="value"><?php echo h($record['clearance_type'] ?? '-'); ?></div></div>
                    <div class="field"><div class="label"><?php echo (($record['clearance_type'] ?? '') === 'Business Zoning Clearance') ? 'Business Name' : 'Applicant Name'; ?></div><div class="value"><?php echo h((($record['clearance_type'] ?? '') === 'Business Zoning Clearance') ? (trim((string)($record['project_type'] ?? '')) !== '' ? $record['project_type'] : ($record['applicant_name'] ?? '')) : ($record['applicant_name'] ?? '')); ?></div></div>
                    <div class="field"><div class="label"><?php echo (($record['clearance_type'] ?? '') === 'Business Zoning Clearance') ? 'Owner Name' : 'Name of Corporation'; ?></div><div class="value"><?php echo h($record['owner_name'] ?? '-'); ?></div></div>
                    <div class="field full"><div class="label">Applicant Address</div><div class="value"><?php echo h($record['address'] ?? '-'); ?></div></div>
                    <div class="divider"></div>
                    <div class="field"><div class="label">Project Location (Barangay)</div><div class="value"><?php echo h($record['location'] ?? ''); ?></div></div>
                    <div class="field"><div class="label">Project Type / Use</div><div class="value"><?php echo h($record['project_type'] ?? ''); ?></div></div>
                    <div class="field"><div class="label">Lot No.</div><div class="value"><?php echo h($record['lot_no'] ?? '-'); ?></div></div>
                    <?php if (($record['clearance_type'] ?? '') === 'Business Zoning Clearance'): ?>
                    <div class="field"><div class="label">Distance Requirement</div><div class="value"><?php echo h($record['distance'] ?? 'WITHIN 100 METERS'); ?></div></div>
                    <?php endif; ?>
                    <div class="field"><div class="label">Right Over Land (TCT / OCT No.)</div><div class="value"><?php echo h($record['tct_no'] ?? '-'); ?></div></div>
                    <div class="field"><div class="label">Land Use / Zone Classification</div><div class="value"><?php echo h($record['land_use'] ?? '-'); ?></div></div>
                    <div class="field"><div class="label">Floor Area (sq.m.)</div><div class="value"><?php echo h($record['floor_area'] ?? '-'); ?></div></div>
                    <div class="divider"></div>
                    <div class="field"><div class="label">O.R. No.</div><div class="value"><?php echo h($record['or_no'] ?? '-'); ?></div></div>
                    <div class="field"><div class="label">Amount Paid</div><div class="value"><?php echo h($record['amount_paid'] ?? '-'); ?></div></div>
                    <div class="field"><div class="label">Issued at</div><div class="value"><?php echo h($record['issued_at'] ?? '-'); ?></div></div>
                    <div class="field full"><div class="label">Remarks / Conditions</div><div class="value"><?php echo nl2br(h($record['remarks'] ?? '-')); ?></div></div>
                </div>
            </div>
        </section>
    </main>
</div>
</body>
</html>
