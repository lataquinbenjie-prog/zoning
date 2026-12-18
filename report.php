<?php
session_start();
require_once __DIR__ . '/conn.php';
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit;
}
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$typeFilter = trim($_GET['type'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$day = trim($_GET['day'] ?? '');
$month = trim($_GET['month'] ?? '');
$year = trim($_GET['year'] ?? '');
$q = trim($_GET['q'] ?? '');

$allowedTypes = ['Business Zoning Clearance', 'Locational Clearance'];
$allowedStatuses = ['Pending', 'Approved', 'Denied'];
$monthNames = [1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];
if (!in_array($typeFilter, $allowedTypes, true)) $typeFilter = '';
if (!in_array($statusFilter, $allowedStatuses, true)) $statusFilter = '';
if ($day !== '' && (!ctype_digit($day) || (int)$day < 1 || (int)$day > 31)) $day = '';
if ($month !== '' && (!ctype_digit($month) || (int)$month < 1 || (int)$month > 12)) $month = '';
if ($year !== '' && (!ctype_digit($year) || (int)$year < 2000 || (int)$year > 2100)) $year = '';

$filterParts = [];
$filterParts[] = 'Type: ' . ($typeFilter !== '' ? $typeFilter : 'All Clearances');
$filterParts[] = 'Status: ' . ($statusFilter !== '' ? $statusFilter : 'All Statuses');
$filterParts[] = 'Day: ' . ($day !== '' ? str_pad($day, 2, '0', STR_PAD_LEFT) : 'All');
$filterParts[] = 'Month: ' . ($month !== '' && isset($monthNames[(int)$month]) ? $monthNames[(int)$month] : 'All');
$filterParts[] = 'Year: ' . ($year !== '' ? $year : 'All');
if ($q !== '') $filterParts[] = 'Search: ' . $q;
$filterSummary = implode(' | ', $filterParts);

// Resolve creator to user's name (handles records that stored username).
$usernamesByFullName = [];
$fullNamesByUsername = [];
try {
    $userRows = $conn->query("SELECT full_name, username FROM users ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($userRows as $u) {
        $fullName = trim((string)($u['full_name'] ?? ''));
        $userName = trim((string)($u['username'] ?? ''));
        if ($fullName !== '' && $userName !== '') {
            $usernamesByFullName[$fullName] = $userName;
            $fullNamesByUsername[$userName] = $fullName;
        }
    }
} catch (Exception $e) {
}
$displayCreator = function ($value) use ($usernamesByFullName, $fullNamesByUsername) {
    $value = trim((string)$value);
    if ($value === '') return '-';
    if (isset($fullNamesByUsername[$value])) return $fullNamesByUsername[$value]; // stored as username
    if (isset($usernamesByFullName[$value])) return $value; // already a full name
    return $value;
};

function build_report_query($typeFilter, $statusFilter, $day, $month, $year, $q) {
    $select = "SELECT id, control_no, clearance_type, applicant_name, owner_name, address, location,
                      lot_no, tct_no, project_type, land_use, floor_area, remarks, status,
                      date_filed, or_no, issued_at, amount_paid, created_by";
    $where = " WHERE 1=1";
    $params = [];
    if ($typeFilter !== '') { $where .= " AND clearance_type = ?"; $params[] = $typeFilter; }
    if ($statusFilter !== '') { $where .= " AND status = ?"; $params[] = $statusFilter; }
    if ($day !== '') { $where .= " AND DAY(date_filed) = ?"; $params[] = (int)$day; }
    if ($month !== '') { $where .= " AND MONTH(date_filed) = ?"; $params[] = (int)$month; }
    if ($year !== '') { $where .= " AND YEAR(date_filed) = ?"; $params[] = (int)$year; }
    if ($q !== '') {
        $where .= " AND (control_no LIKE ? OR applicant_name LIKE ? OR project_type LIKE ? OR location LIKE ? OR or_no LIKE ? OR created_by LIKE ?)";
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like, $like, $like);
    }
    $sql = $select . " FROM business_clearances" . $where . "
            UNION ALL
            " . $select . " FROM locational_clearances" . $where . "
            ORDER BY date_filed DESC, id DESC";
    return [$sql, array_merge($params, $params)];
}

$records = [];
$dbError = '';
try {
    [$sql, $params] = build_report_query($typeFilter, $statusFilter, $day, $month, $year, $q);
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $dbError = 'Unable to load report data. Please check the database setup.';
}

$summary = [
    'total' => count($records),
    'business' => 0,
    'locational' => 0,
    'approved' => 0,
    'pending' => 0,
    'denied' => 0,
    'amount' => 0.0,
    'business_amount' => 0.0,
    'locational_amount' => 0.0,
];
$businessRecords = [];
$locationalRecords = [];
foreach ($records as $r) {
    $amountPaid = (float)($r['amount_paid'] ?? 0);
    if (($r['clearance_type'] ?? '') === 'Business Zoning Clearance') {
        $summary['business']++;
        $summary['business_amount'] += $amountPaid;
        $businessRecords[] = $r;
    } elseif (($r['clearance_type'] ?? '') === 'Locational Clearance') {
        $summary['locational']++;
        $summary['locational_amount'] += $amountPaid;
        $locationalRecords[] = $r;
    }
    $status = $r['status'] ?? '';
    if ($status === 'Approved') $summary['approved']++;
    if ($status === 'Pending') $summary['pending']++;
    if ($status === 'Denied') $summary['denied']++;
    $summary['amount'] += $amountPaid;
}

$reportSections = [];
if ($typeFilter === '' || $typeFilter === 'Business Zoning Clearance') {
    $reportSections[] = ['title' => 'Business Zoning Clearance Report', 'records' => $businessRecords, 'amount' => $summary['business_amount']];
}
if ($typeFilter === '' || $typeFilter === 'Locational Clearance') {
    $reportSections[] = ['title' => 'Locational Clearance Report', 'records' => $locationalRecords, 'amount' => $summary['locational_amount']];
}



$username = $_SESSION['full_name'] ?? $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Zoning Clearance System</title>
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
            <a href="report.php" class="nav-link active"><span>&#128202;</span> Reports</a>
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
                    <h1>Reports</h1>
                    <p>Clearance records from the database</p>
                </div>
                <div class="actions-row" style="margin-top:0;">
                    <button type="button" class="btn" onclick="window.print()">Print Report</button>
                </div>
            </div>

            <?php if ($dbError !== ''): ?>
                <div class="errors"><?php echo h($dbError); ?></div>
            <?php endif; ?>

            <div class="panel no-print">
                <h2>Report Filters</h2>
                <form class="filters" method="get" action="report.php">
                    <div class="filter-field filter-search">
                        <label for="q">Search</label>
                        <input type="text" id="q" name="q" placeholder="Control no., applicant, project, location, O.R. no., creator..." value="<?php echo h($q); ?>">
                    </div>
                    <div class="filter-field">
                        <label for="type">Clearance Type</label>
                        <select id="type" name="type">
                            <option value="">All Clearances</option>
                            <?php foreach ($allowedTypes as $t): ?>
                                <option value="<?php echo h($t); ?>" <?php echo $typeFilter === $t ? 'selected' : ''; ?>><?php echo h($t); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="">All Statuses</option>
                            <?php foreach ($allowedStatuses as $s): ?>
                                <option value="<?php echo $s; ?>" <?php echo $statusFilter === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label for="day">Day</label>
                        <select id="day" name="day">
                            <option value="">All Days</option>
                            <?php for ($d = 1; $d <= 31; $d++): ?>
                                <option value="<?php echo $d; ?>" <?php echo $day === (string)$d ? 'selected' : ''; ?>><?php echo str_pad((string)$d, 2, '0', STR_PAD_LEFT); ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label for="month">Month</label>
                        <select id="month" name="month">
                            <option value="">All Months</option>
                            <?php foreach ($monthNames as $mNum => $mName): ?>
                                <option value="<?php echo $mNum; ?>" <?php echo $month === (string)$mNum ? 'selected' : ''; ?>><?php echo h($mName); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label for="year">Year</label>
                        <select id="year" name="year">
                            <option value="">All Years</option>
                            <?php for ($y = (int)date('Y'); $y >= 2020; $y--): ?>
                                <option value="<?php echo $y; ?>" <?php echo $year === (string)$y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn">Generate</button>
                        <a class="btn btn-secondary" href="report.php">Reset</a>
                    </div>
                </form>
            </div>

            <div class="stats-grid">
                <div class="stat-card"><div class="stat-icon">&#9636;</div><div><p>Total Records</p><h2><?php echo $summary['total']; ?></h2></div></div>
                <div class="stat-card"><div class="stat-icon">&#10003;</div><div><p>Approved</p><h2><?php echo $summary['approved']; ?></h2></div></div>
                <div class="stat-card"><div class="stat-icon">&#9673;</div><div><p>Pending</p><h2><?php echo $summary['pending']; ?></h2></div></div>
                <div class="stat-card"><div class="stat-icon">&#8369;</div><div><p>Total Amount</p><h2 style="font-size:22px;">&#8369;<?php echo number_format($summary['amount'], 2); ?></h2></div></div>
            </div>

            <div class="report-section">
                <div class="panel-header">
                    <h2>Applied Filters</h2>
                </div>
                <div class="note" style="margin-top:0;"><strong>Filters:</strong> <?php echo h($filterSummary); ?></div>
            </div>

            <?php foreach ($reportSections as $section): ?>
            <div class="report-section">
                <div class="panel-header">
                    <h2><?php echo h($section['title']); ?></h2>
                    <span class="meta">Generated: <?php echo date('F d, Y h:i A'); ?> &middot; <?php echo count($section['records']); ?> record(s) &middot; Total Amount: &#8369;<?php echo number_format((float)($section['amount'] ?? 0), 2); ?><br>Filters: <?php echo h($filterSummary); ?></span>
                </div>
                <?php if (empty($section['records'])): ?>
                    <div class="empty">No records match the selected filters.</div>
                <?php else: ?>
                <div class="table-wrapper">
                <table class="clearances-table">
                    <thead>
                        <tr>
                            <th>Control No.</th>
                            <th>Date Filed</th>
                            <th>Applicant / Business</th>
                            <th>Project / Use</th>
                            <th>Location</th>
                            <th>Created By</th>
                            <th>Status</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($section['records'] as $r): ?>
                        <tr>
                            <td><?php echo h($r['control_no'] ?? ''); ?></td>
                            <td><?php echo h($r['date_filed'] ?? ''); ?></td>
                            <td><?php echo h($r['applicant_name'] ?? ''); ?></td>
                            <td><?php echo h($r['project_type'] ?? ''); ?></td>
                            <td><?php echo h($r['location'] ?? ''); ?></td>
                            <td><?php echo h($displayCreator($r['created_by'] ?? '')); ?></td>
                            <td><span class="badge <?php echo h($r['status'] ?? 'Pending'); ?>"><?php echo h($r['status'] ?? 'Pending'); ?></span></td>
                            <td>&#8369;<?php echo number_format((float)($r['amount_paid'] ?? 0), 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="7" style="text-align:right; font-weight:bold;">Total Amount</td>
                            <td style="font-weight:bold;">&#8369;<?php echo number_format((float)($section['amount'] ?? 0), 2); ?></td>
                        </tr>
                    </tfoot>
                </table>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>

            <div class="note">Showing <?php echo count($records); ?> record(s) total. Business: <?php echo $summary['business']; ?> (&#8369;<?php echo number_format((float)$summary['business_amount'], 2); ?>) &middot; Locational: <?php echo $summary['locational']; ?> (&#8369;<?php echo number_format((float)$summary['locational_amount'], 2); ?>) &middot; Denied: <?php echo $summary['denied']; ?> &middot; Grand Total: &#8369;<?php echo number_format((float)$summary['amount'], 2); ?></div>
        </section>
    </main>
</div>
</body>
</html>
