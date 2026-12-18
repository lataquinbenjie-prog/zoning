<?php
session_start();
require_once __DIR__ . '/conn.php';
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$creatorName = $_SESSION['full_name'] ?? $_SESSION['user'];
$businessNoPrefix = 'BZC-';
$distanceOptions = ['WITHIN 100 METERS', 'MORE THAN 100 METERS'];

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$typeParam = trim($_GET['type'] ?? ($_POST['clearance_type'] ?? ''));
$editing = null;
$editingTable = '';
if ($id > 0) {
    try {
        [$editing, $editingTable] = fetch_clearance_by_id($conn, $id, $typeParam);
    } catch (Exception $e) { $editing = null; $editingTable = ''; }
    if (!$editing) { $id = 0; $editingTable = ''; }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    $postedClearanceType = trim($_POST['clearance_type'] ?? '');
    $postedIsBusiness = ($postedClearanceType === 'Business Zoning Clearance');
    $controlNoInput = trim($_POST['control_no'] ?? '');
    $controlNoValue = $controlNoInput;
    if ($postedIsBusiness) {
        // BZC- is a permanent prefix for business zoning clearance numbers.
        $controlNoValue = preg_replace('/^BZC\s*-?\s*/i', '', $controlNoInput);
        $controlNoValue = trim((string)$controlNoValue);
    }
    $record = [
        'id' => $id,
        'control_no' => ($postedIsBusiness && $controlNoValue !== '') ? $businessNoPrefix . $controlNoValue : $controlNoValue,
        'distance' => in_array($_POST['distance'] ?? '', $distanceOptions, true) ? $_POST['distance'] : 'WITHIN 100 METERS',
        'clearance_type' => trim($_POST['clearance_type'] ?? ''),
        'applicant_name' => trim($_POST['applicant_name'] ?? ''),
        'owner_name' => trim($_POST['owner_name'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'location' => trim($_POST['location'] ?? ''),
        'lot_no' => trim($_POST['lot_no'] ?? ''),
        'tct_no' => trim($_POST['tct_no'] ?? ''),
        'project_type' => trim($_POST['project_type'] ?? ''),
        'land_use' => trim($_POST['land_use'] ?? ''),
        'floor_area' => trim($_POST['floor_area'] ?? ''),
        'remarks' => trim($_POST['remarks'] ?? ''),
        'status' => trim($_POST['status'] ?? 'Pending'),
        'date_filed' => trim($_POST['date_filed'] ?? date('Y-m-d')),
        'or_no' => trim($_POST['or_no'] ?? ''),
        'issued_at' => trim($_POST['issued_at'] ?? ''),
        'amount_paid' => trim($_POST['amount_paid'] ?? ''),
        'created_by' => $creatorName,
    ];

    if ($id > 0) {
        [$existing, $resolvedTable] = fetch_clearance_by_id($conn, $id, $record['clearance_type'] !== '' ? $record['clearance_type'] : $typeParam);
        if (!$existing) {
            $errors[] = 'The clearance record could not be found.';
        } else {
            $editingTable = $resolvedTable;
            // Keep clearance type and original creator tied to the stored record/table.
            $record['clearance_type'] = (string)($existing['clearance_type'] ?? $record['clearance_type']);
            $record['created_by'] = (string)($existing['created_by'] ?? $creatorName);
        }
    }

    $allowedClearanceTypes = ['Business Zoning Clearance', 'Locational Clearance'];
    $isBusiness = ($record['clearance_type'] === 'Business Zoning Clearance');
    if ($record['clearance_type'] === '' || !in_array($record['clearance_type'], $allowedClearanceTypes, true)) $errors[] = 'Clearance type is required.';
    if ($record['control_no'] === '') $errors[] = ($isBusiness ? 'Zoning Clearance No. is required.' : 'Control No. is required.');
    if ($record['applicant_name'] === '') $errors[] = ($isBusiness ? 'Business name is required.' : 'Applicant name is required.');
    if ($record['owner_name'] === '' && $isBusiness) $errors[] = 'Owner name is required.';
    if ($record['address'] === '' && $isBusiness) $errors[] = 'Address is required.';
    if ($record['project_type'] === '') $errors[] = ($isBusiness ? 'Type of business is required.' : 'Project type is required.');
    if (!$isBusiness && $record['location'] === '') $errors[] = 'Project location is required.';
    if (!in_array($record['status'], ['Pending', 'Approved', 'Denied'], true)) $record['status'] = 'Pending';
    if ($record['date_filed'] === '') $record['date_filed'] = date('Y-m-d');
    if ($isBusiness) $record['location'] = $record['address'];
    $amountRaw = trim((string)$record['amount_paid']);
    $amount = ($amountRaw === '' ? 0 : (is_numeric($amountRaw) ? (float)$amountRaw : null));
    if ($amount === null) $errors[] = 'Amount must be a valid number.';

    if (empty($errors)) {
        try {
            $table = $id > 0 ? $editingTable : clearance_table_for_type($record['clearance_type']);
            if ($table === '') {
                throw new RuntimeException('Unknown clearance table.');
            }
            if ($id > 0) {
                $stmt = $conn->prepare("UPDATE {$table} SET control_no=?, clearance_type=?, applicant_name=?, owner_name=?, address=?, location=?, lot_no=?, distance=?, tct_no=?, project_type=?, land_use=?, floor_area=?, remarks=?, status=?, date_filed=?, or_no=?, issued_at=?, amount_paid=?, created_by=? WHERE id=?");
                $stmt->execute([$record['control_no'], $record['clearance_type'], $record['applicant_name'], $record['owner_name'], $record['address'], $record['location'], $record['lot_no'], $record['distance'], $record['tct_no'], $record['project_type'], $record['land_use'], $record['floor_area'], $record['remarks'], $record['status'], $record['date_filed'], $record['or_no'], $record['issued_at'], $amount, $record['created_by'], $id]);
            } else {
                $stmt = $conn->prepare("INSERT INTO {$table} (control_no, clearance_type, applicant_name, owner_name, address, location, lot_no, distance, tct_no, project_type, land_use, floor_area, remarks, status, date_filed, or_no, issued_at, amount_paid, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$record['control_no'], $record['clearance_type'], $record['applicant_name'], $record['owner_name'], $record['address'], $record['location'], $record['lot_no'], $record['distance'], $record['tct_no'], $record['project_type'], $record['land_use'], $record['floor_area'], $record['remarks'], $record['status'], $record['date_filed'], $record['or_no'], $record['issued_at'], $amount, $record['created_by']]);
                $id = (int)$conn->lastInsertId();
            }
            header('Location: view_clearance.php?id=' . urlencode((string)$id) . '&type=' . urlencode($record['clearance_type']) . '&saved=1');
            exit;
        } catch (Exception $e) {
            $errors[] = 'Unable to save the clearance. Please check the database tables/columns.';
        }
    }
    $editing = $record;
}

$val = function ($key, $default = '') use ($editing) {
    return htmlspecialchars((string)($editing[$key] ?? $default), ENT_QUOTES, 'UTF-8');
};

$projectTypes = [];
try { $projectTypes = $conn->query("SELECT business_type_name FROM business_types ORDER BY business_type_name")->fetchAll(PDO::FETCH_COLUMN) ?: []; } catch (Exception $e) {}
try {
    $dbTypes = $conn->query("SELECT DISTINCT project_type FROM business_clearances WHERE project_type <> '' UNION SELECT DISTINCT project_type FROM locational_clearances WHERE project_type <> '' ORDER BY project_type")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($dbTypes as $t) { if (!in_array($t, $projectTypes, true)) $projectTypes[] = $t; }
} catch (Exception $e) {}
if (empty($projectTypes)) {
    $typesFile = __DIR__ . '/data/project_types.json';
    if (is_file($typesFile)) { $jsonTypes = json_decode((string)file_get_contents($typesFile), true); if (is_array($jsonTypes)) $projectTypes = $jsonTypes; }
}
$currentType = $editing['project_type'] ?? '';
if ($currentType !== '' && !in_array($currentType, $projectTypes, true)) $projectTypes[] = $currentType;
$projectTypes = array_values(array_unique(array_filter(array_map('strval', $projectTypes), function ($v) { return trim($v) !== ''; })));
sort($projectTypes, SORT_NATURAL | SORT_FLAG_CASE);

$addresses = [];
try { $addresses = $conn->query("SELECT address_name FROM addresses ORDER BY address_name")->fetchAll(PDO::FETCH_COLUMN) ?: []; } catch (Exception $e) {}
$currentLocation = $editing['location'] ?? '';
if ($currentLocation !== '' && !in_array($currentLocation, $addresses, true)) $addresses[] = $currentLocation;
$addresses = array_values(array_unique(array_filter(array_map('strval', $addresses), function ($v) { return trim($v) !== ''; })));
sort($addresses, SORT_NATURAL | SORT_FLAG_CASE);
$clearanceTypes = ['Business Zoning Clearance', 'Locational Clearance'];
$currentClearanceType = $editing['clearance_type'] ?? ($_POST['clearance_type'] ?? ($_GET['type'] ?? ''));
if ($currentClearanceType !== '' && !in_array($currentClearanceType, $clearanceTypes, true)) $currentClearanceType = '';
$needsTypeSelection = ($id <= 0 && $_SERVER['REQUEST_METHOD'] !== 'POST' && $currentClearanceType === '');
$isBusiness = ($currentClearanceType === 'Business Zoning Clearance');
$formActionTypeParam = ($id > 0 && $currentClearanceType !== '') ? '&type=' . urlencode($currentClearanceType) : '';
$controlDisplay = preg_replace('/^BZC\s*-?\s*/i', '', (string)($editing['control_no'] ?? ''));
$controlDisplay = trim((string)$controlDisplay);
$currentDistance = $editing['distance'] ?? 'WITHIN 100 METERS';
if (!in_array($currentDistance, $distanceOptions, true)) $currentDistance = 'WITHIN 100 METERS';
$username = $_SESSION['full_name'] ?? $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $id > 0 ? 'Edit' : 'New'; ?> Clearance - Zoning Clearance System</title>
    <link rel="stylesheet" href="style.css?v=32">
</head>
<body>
<div class="dashboard">
    <aside class="sidebar">
        <div class="brand"><img src="FB_IMG_1642759215171.jpg" alt="Logo" class="brand-logo"><h2>Zoning Clearance System</h2></div>
        <nav class="sidebar-nav">
            <a href="index.php" class="nav-link"><span>&#9638;</span> Dashboard</a>
            <a href="clearances.php" class="nav-link"><span>&#9636;</span> Clearances</a>
            <a href="clearance_form.php" class="nav-link active"><span>&#43;</span> New Application</a>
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
            <div class="page-heading">
                <h1><?php echo $id > 0 ? 'Edit Clearance' : 'New Clearance'; ?></h1>
                <p><?php echo $id > 0 ? 'Update application details' : 'Create a new application'; ?></p>
            </div>
            <div class="panel pad-lg">
                <h2 class="page-title"><?php echo $id > 0 ? 'Edit Clearance Application' : 'New Clearance Application'; ?></h2>
                <?php if (!empty($errors)): ?>
                    <div class="errors"><strong>Please fix the following:</strong><ul><?php foreach ($errors as $e): ?><li><?php echo htmlspecialchars($e); ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <?php if ($needsTypeSelection): ?>
                    <p class="note" style="margin-bottom:14px;">Select a clearance type to continue.</p>
                    <div class="stats-grid type-select-grid">
                        <?php foreach ($clearanceTypes as $ct): ?>
                            <a class="stat-card type-select-card" href="clearance_form.php?type=<?php echo urlencode($ct); ?>">
                                <div class="stat-icon">&#9636;</div>
                                <div><p>Clearance Type</p><h2 style="font-size:18px; line-height:1.3;"><?php echo h($ct); ?></h2></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <div class="actions-row" style="margin-top:8px;">
                        <a class="btn btn-secondary" href="clearances.php">Back to Clearances</a>
                    </div>
                <?php else: ?>
                <div class="type-banner">
                    <div><span class="type-label">Clearance Type</span><strong class="type-value"><?php echo h($currentClearanceType !== '' ? $currentClearanceType : 'Not selected'); ?></strong></div>
                    <?php if ($id <= 0): ?><a class="btn btn-secondary btn-sm" href="clearance_form.php">Change Type</a><?php endif; ?>
                </div>
                <form method="post" action="clearance_form.php<?php echo $id > 0 ? '?id=' . urlencode((string)$id) . $formActionTypeParam : ''; ?>">
                    <input type="hidden" name="id" value="<?php echo $val('id'); ?>">
                    <input type="hidden" name="clearance_type" value="<?php echo h($currentClearanceType); ?>">
                    <div class="form-grid">
                        <div class="field"><label for="applicant_name"><?php echo $isBusiness ? 'Business Name' : 'Applicant Name'; ?> <span class="req">*</span></label><input type="text" id="applicant_name" name="applicant_name" value="<?php echo $val('applicant_name'); ?>" required></div>
                        <div class="field"><label for="owner_name"><?php echo $isBusiness ? 'Owner Name' : 'Name of Corporation'; ?><?php if ($isBusiness): ?> <span class="req">*</span><?php endif; ?></label><input type="text" id="owner_name" name="owner_name" value="<?php echo $val('owner_name'); ?>" <?php echo $isBusiness ? 'required' : ''; ?>></div>
                        <div class="field full"><label for="address"><?php echo $isBusiness ? 'Address' : 'Applicant Address'; ?><?php if ($isBusiness): ?> <span class="req">*</span><?php endif; ?></label><input type="text" id="address" name="address" value="<?php echo $val('address'); ?>" <?php echo $isBusiness ? 'required' : ''; ?>></div>

                        <div class="field"><label for="project_type"><?php echo $isBusiness ? 'Type of Business' : 'Project Type / Use'; ?> <span class="req">*</span></label>
                            <input type="text" id="project_type" name="project_type" value="<?php echo $val('project_type'); ?>" required>
                        </div>
                        <div class="field"><label for="control_no"><?php echo $isBusiness ? 'Zoning Clearance No.' : 'Control No.'; ?> <span class="req">*</span></label>
                            <?php if ($isBusiness): ?>
                            <div style="display:flex;align-items:stretch;">
                                <span style="display:inline-flex;align-items:center;padding:0 10px;border:1px solid #cfdad3;border-right:0;border-radius:6px 0 0 6px;background:#eef5f0;color:#087a3e;font-weight:700;font-size:14px;white-space:nowrap;"><?php echo h($businessNoPrefix); ?></span>
                                <input type="text" id="control_no" name="control_no" value="<?php echo h($controlDisplay); ?>" placeholder="10-26-26-1124" style="flex:1;width:auto;border-top-left-radius:0;border-bottom-left-radius:0;" required>
                            </div>
                            <small style="display:block;color:#5b6b60;margin-top:4px;font-size:12px;">BZC- is permanent and added automatically.</small>
                            <?php else: ?>
                            <input type="text" id="control_no" name="control_no" value="<?php echo $val('control_no'); ?>" required>
                            <?php endif; ?>
                        </div>

                        <div class="field"><label for="lot_no">Lot No.</label><input type="text" id="lot_no" name="lot_no" value="<?php echo $val('lot_no'); ?>"></div>
                        <?php if ($isBusiness): ?>
                        <div class="field"><label for="distance">Distance Requirement</label>
                            <select id="distance" name="distance">
                                <?php foreach ($distanceOptions as $opt): ?>
                                    <option value="<?php echo h($opt); ?>" <?php echo $currentDistance === $opt ? 'selected' : ''; ?>><?php echo h($opt); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <div class="field"><label for="status"><?php echo $isBusiness ? 'Decision' : 'Status'; ?></label>
                            <select id="status" name="status">
                                <?php foreach (['Pending','Approved','Denied'] as $s): ?><option value="<?php echo $s; ?>" <?php echo ($editing['status'] ?? 'Pending') === $s ? 'selected' : ''; ?>><?php echo $s; ?></option><?php endforeach; ?>
                            </select>
                        </div>

                        <div class="field"><label for="amount_paid"><?php echo $isBusiness ? 'Amount' : 'Amount Paid'; ?></label><input type="text" id="amount_paid" name="amount_paid" value="<?php echo $val('amount_paid'); ?>"></div>
                        <div class="field"><label for="or_no">O.R. No.</label><input type="text" id="or_no" name="or_no" value="<?php echo $val('or_no'); ?>"></div>
                        <div class="field"><label for="issued_at">Issued at</label><input type="text" id="issued_at" name="issued_at" value="<?php echo $val('issued_at'); ?>" placeholder="<?php echo $isBusiness ? 'e.g. MPDO Office' : ''; ?>"></div>
                        <div class="field"><label for="date_filed"><?php echo $isBusiness ? 'Issued on' : 'Date Filed'; ?></label><input type="date" id="date_filed" name="date_filed" value="<?php echo $val('date_filed', date('Y-m-d')); ?>"></div>

                        <?php if (!$isBusiness): ?>
                        <div class="field"><label for="location">Project Location (Barangay) <span class="req">*</span></label>
                            <?php if (!empty($addresses)): ?>
                            <select id="location" name="location" required>
                                <option value="">-- Select Barangay --</option>
                                <?php foreach ($addresses as $addr): ?><option value="<?php echo h($addr); ?>" <?php echo $currentLocation === $addr ? 'selected' : ''; ?>><?php echo h($addr); ?></option><?php endforeach; ?>
                            </select>
                            <?php else: ?>
                            <input type="text" id="location" name="location" value="<?php echo $val('location'); ?>" required>
                            <?php endif; ?>
                        </div>
                        <div class="field"><label for="tct_no">Right Over Land (TCT / OCT No.)</label><input type="text" id="tct_no" name="tct_no" value="<?php echo $val('tct_no'); ?>"></div>
                        <div class="field"><label for="land_use">Land Use / Zone Classification</label><input type="text" id="land_use" name="land_use" value="<?php echo $val('land_use'); ?>" placeholder="e.g. Residential, Commercial"></div>
                        <div class="field"><label for="floor_area">Floor Area (sq.m.)</label><input type="text" id="floor_area" name="floor_area" value="<?php echo $val('floor_area'); ?>"></div>
                        <div class="field full"><label for="remarks">Remarks / Conditions</label><textarea id="remarks" name="remarks"><?php echo $val('remarks'); ?></textarea></div>
                        <?php else: ?>
                        <input type="hidden" name="location" value="<?php echo $val('location'); ?>">
                        <input type="hidden" name="tct_no" value="<?php echo $val('tct_no'); ?>">
                        <input type="hidden" name="land_use" value="<?php echo $val('land_use'); ?>">
                        <input type="hidden" name="floor_area" value="<?php echo $val('floor_area'); ?>">
                        <input type="hidden" name="remarks" value="<?php echo $val('remarks'); ?>">
                        <?php endif; ?>
                    </div>
                    <div class="actions-row">
                        <button type="submit" class="btn"><?php echo $id > 0 ? 'Update Application' : 'Save Application'; ?></button>
                        <a class="btn btn-secondary" href="clearances.php">Cancel</a>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>
</body>
</html>
