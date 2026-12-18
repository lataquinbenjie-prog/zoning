<?php
session_start();
require_once __DIR__ . '/conn.php';
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$total = 0; $approved = 0; $pending = 0; $denied = 0; $recent = []; $dbError = '';
$isAdmin = (($_SESSION['role'] ?? '') === 'admin');
$businessCount = 0; $locationalCount = 0;
$businessMonthAmount = 0.0; $locationalMonthAmount = 0.0;
$monthLabel = date('F Y');
try {
    $businessCount = (int)$conn->query("SELECT COUNT(*) FROM business_clearances")->fetchColumn();
    $locationalCount = (int)$conn->query("SELECT COUNT(*) FROM locational_clearances")->fetchColumn();
    $total = $businessCount + $locationalCount;
    $approved = (int)$conn->query("SELECT COUNT(*) FROM business_clearances WHERE status = 'Approved'")->fetchColumn() + (int)$conn->query("SELECT COUNT(*) FROM locational_clearances WHERE status = 'Approved'")->fetchColumn();
    $pending = (int)$conn->query("SELECT COUNT(*) FROM business_clearances WHERE status = 'Pending'")->fetchColumn() + (int)$conn->query("SELECT COUNT(*) FROM locational_clearances WHERE status = 'Pending'")->fetchColumn();
    $denied = (int)$conn->query("SELECT COUNT(*) FROM business_clearances WHERE status = 'Denied'")->fetchColumn() + (int)$conn->query("SELECT COUNT(*) FROM locational_clearances WHERE status = 'Denied'")->fetchColumn();
    if ($isAdmin) {
        $businessMonthAmount = (float)$conn->query("SELECT COALESCE(SUM(amount_paid),0) FROM business_clearances WHERE MONTH(date_filed)=MONTH(CURRENT_DATE()) AND YEAR(date_filed)=YEAR(CURRENT_DATE())")->fetchColumn();
        $locationalMonthAmount = (float)$conn->query("SELECT COALESCE(SUM(amount_paid),0) FROM locational_clearances WHERE MONTH(date_filed)=MONTH(CURRENT_DATE()) AND YEAR(date_filed)=YEAR(CURRENT_DATE())")->fetchColumn();
    }
    $recent = $conn->query("SELECT id, control_no, clearance_type, applicant_name, project_type, status, date_filed FROM business_clearances
        UNION ALL
        SELECT id, control_no, clearance_type, applicant_name, project_type, status, date_filed FROM locational_clearances
        ORDER BY date_filed DESC, id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $dbError = 'Unable to load clearance data. Please check the database setup.';
}
$businessPct = $total > 0 ? ($businessCount / $total) * 100 : 0;
$locationalPct = $total > 0 ? ($locationalCount / $total) * 100 : 0;
$username = $_SESSION['full_name'] ?? $_SESSION['user'];
$current = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Zoning Clearance System</title>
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
            <a href="index.php" class="nav-link active"><span>&#9638;</span> Dashboard</a>
            <a href="clearances.php" class="nav-link"><span>&#9636;</span> Clearances</a>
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
            <div class="page-heading page-heading-row">
                <div>
                    <h1>Dashboard</h1>
                    <p>Overview</p>
                </div>
                <a class="btn" href="clearance_form.php">+ New Clearance</a>
            </div>

            <?php if ($dbError !== ''): ?>
                <div class="errors"><?php echo h($dbError); ?></div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">&#9636;</div>
                    <div><p>Total Applications</p><h2><?php echo $total; ?></h2></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">&#10003;</div>
                    <div><p>Approved</p><h2><?php echo $approved; ?></h2></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">&#9673;</div>
                    <div><p>Pending</p><h2><?php echo $pending; ?></h2></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">&#10005;</div>
                    <div><p>Denied</p><h2><?php echo $denied; ?></h2></div>
                </div>
            </div>

            <?php if ($isAdmin): ?>
            <section class="table-card" style="margin-bottom:20px;">
                <div class="table-heading">
                    <h2>Monthly Amount (<?php echo h($monthLabel); ?>)</h2>
                    <span class="meta">Admin only</span>
                </div>
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:16px; padding:10px 0;">
                    <div class="stat-card" style="margin:0;">
                        <div class="stat-icon">&#8369;</div>
                        <div>
                            <p>Business Zoning Clearance</p>
                            <h2 style="font-size:24px;">&#8369;<?php echo number_format($businessMonthAmount, 2); ?></h2>
                        </div>
                    </div>
                    <div class="stat-card" style="margin:0;">
                        <div class="stat-icon">&#8369;</div>
                        <div>
                            <p>Locational Clearance</p>
                            <h2 style="font-size:24px;">&#8369;<?php echo number_format($locationalMonthAmount, 2); ?></h2>
                        </div>
                    </div>
                    <div class="stat-card" style="margin:0;">
                        <div class="stat-icon">&#8369;</div>
                        <div>
                            <p>Total (This Month)</p>
                            <h2 style="font-size:24px;">&#8369;<?php echo number_format($businessMonthAmount + $locationalMonthAmount, 2); ?></h2>
                        </div>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap:20px; align-items:stretch;">
                <section class="table-card" style="margin-bottom:0;">
                    <div class="table-heading">
                        <h2>Clearance Distribution</h2>
                    </div>
                    <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; gap:18px; padding:10px 0; min-height:320px;">
                        <div style="width:240px; max-width:100%;">
                            <?php if ($total <= 0): ?>
                                <div class="empty" style="padding:20px 0;">No data yet.</div>
                            <?php else: ?>
                            <svg viewBox="0 0 42 42" width="240" height="240" aria-label="Clearance distribution pie chart" role="img" style="display:block; margin:0 auto; max-width:100%; height:auto;">
                                <circle cx="21" cy="21" r="15.9155" fill="transparent" stroke="#e5e7eb" stroke-width="6"></circle>
                                <circle cx="21" cy="21" r="15.9155" fill="transparent" stroke="#2563eb" stroke-width="6"
                                    stroke-dasharray="<?php echo number_format($businessPct, 4, '.', ''); ?> <?php echo number_format(100 - $businessPct, 4, '.', ''); ?>"
                                    stroke-dashoffset="25"></circle>
                                <circle cx="21" cy="21" r="15.9155" fill="transparent" stroke="#16a34a" stroke-width="6"
                                    stroke-dasharray="<?php echo number_format($locationalPct, 4, '.', ''); ?> <?php echo number_format(100 - $locationalPct, 4, '.', ''); ?>"
                                    stroke-dashoffset="<?php echo number_format(25 - $businessPct, 4, '.', ''); ?>"></circle>
                                <text x="21" y="20.2" text-anchor="middle" font-size="4.2" fill="#111827" font-weight="700">Clearance</text>
                                <text x="21" y="24.8" text-anchor="middle" font-size="3.4" fill="#6b7280">Distribution</text>
                            </svg>
                            <?php endif; ?>
                        </div>
                        <div style="width:100%; max-width:320px;">
                            <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
                                <span style="width:14px; height:14px; background:#2563eb; border-radius:3px; display:inline-block;"></span>
                                <span style="flex:1;">Business Zoning Clearance</span>
                                <strong><?php echo number_format($businessPct, 1); ?>%</strong>
                            </div>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <span style="width:14px; height:14px; background:#16a34a; border-radius:3px; display:inline-block;"></span>
                                <span style="flex:1;">Locational Clearance</span>
                                <strong><?php echo number_format($locationalPct, 1); ?>%</strong>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="table-card" style="margin-bottom:0;">
                    <div class="table-heading">
                        <h2>Recent Applications</h2>
                        <a href="clearances.php">View All</a>
                    </div>
                    <div class="table-wrapper">
                        <?php if (empty($recent)): ?>
                            <div class="empty">No clearance applications yet. <a class="view-link" href="clearance_form.php">Create one</a>.</div>
                        <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>CONTROL NO.</th>
                                    <th>APPLICANT</th>
                                    <th>PROJECT</th>
                                    <th>DATE</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($recent as $c): ?>
                                <tr>
                                    <td><?php echo h($c['control_no'] ?? ''); ?></td>
                                    <td><?php echo h($c['applicant_name'] ?? ''); ?></td>
                                    <td><?php echo h($c['project_type'] ?? ''); ?></td>
                                    <td><?php echo h($c['date_filed'] ?? ''); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        </section>
    </main>
</div>
</body>
</html>
