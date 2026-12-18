<?php
session_start();
require_once __DIR__ . '/conn.php';
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$typeParam = trim($_GET['type'] ?? '');
$record = null;
if ($id > 0) {
    try {
        [$record] = fetch_clearance_by_id($conn, $id, $typeParam);
    } catch (Exception $e) {
        $record = null;
    }
}
if (!$record) {
    header('Location: clearances.php');
    exit;
}
$isAdmin = (($_SESSION['role'] ?? '') === 'admin');
if (!$isAdmin && (int)($record['print_released'] ?? 0) !== 1) {
    http_response_code(403);
    echo 'This clearance cannot be printed until the admin approves its release for printing.';
    exit;
}

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function fmt_date($d) {
    $d = trim((string)$d);
    if ($d === '' || $d === '0000-00-00') return '';
    $ts = strtotime($d);
    return $ts ? date('F d, Y', $ts) : $d;
}
function fmt_date_short($d) {
    $d = trim((string)$d);
    if ($d === '' || $d === '0000-00-00') return '';
    $ts = strtotime($d);
    return $ts ? date('m/d/Y', $ts) : $d;
}
function fmt_money($v) {
    if ($v === '' || $v === null || $v === '') return '';
    if (!is_numeric($v)) return h($v);
    return 'P ' . number_format((float)$v, 2);
}

$clearanceType = trim((string)($record['clearance_type'] ?? ''));
$isBusiness = ($clearanceType === 'Business Zoning Clearance');

$status = $record['status'] ?? 'Pending';
$decisionLoc = 'PENDING';
if ($status === 'Approved') $decisionLoc = 'L.C. GRANTED';
if ($status === 'Denied') $decisionLoc = 'L.C. DENIED';
$decisionBiz = '';
if ($status === 'Approved') $decisionBiz = 'APPROVED';
if ($status === 'Denied') $decisionBiz = 'DENIED';

$appNo = $record['control_no'] ?? '';
$dateReceipt = $record['date_filed'] ?? '';
$dateIssue = $record['date_filed'] ?? '';
$decisionNo = $record['control_no'] ?? '';
$applicant = $record['applicant_name'] ?? '';
$owner = trim((string)($record['owner_name'] ?? '')) !== '' ? $record['owner_name'] : ($applicant);
$backSignatureName = trim((string)$applicant) !== '' ? $applicant : $owner;
$corporation = $record['owner_name'] ?? '';
$address = trim((string)($record['address'] ?? '')) !== '' ? $record['address'] : ($record['location'] ?? '');
$lotNo = $record['lot_no'] ?? '';
$projectType = $record['project_type'] ?? '';
$areaLocation = $record['location'] ?? '';
$rightOverLand = trim((string)($record['tct_no'] ?? '')) !== '' ? ('TCT/OCT No. ' . $record['tct_no']) : '';
$orNo = $record['or_no'] ?? '';
$amountPaid = $record['amount_paid'] ?? '';
$issuedAt = trim((string)($record['issued_at'] ?? '')) !== '' ? $record['issued_at'] : 'Lambunao, Iloilo';
$locationalCount = 0;
try {
    $locationalCount = (int)$conn->query("SELECT COUNT(*) FROM locational_clearances")->fetchColumn();
} catch (Exception $e) {
    $locationalCount = 0;
}
$trackingNo = date('m/d/Y') . ' - ' . $locationalCount;
$distance = trim((string)($record['distance'] ?? ''));
if (!in_array($distance, ['WITHIN 100 METERS', 'MORE THAN 100 METERS'], true)) {
    $distance = 'WITHIN 100 METERS';
}

$businessConditions = [
    'No activity other than that approved shall be conducted within the project/business site.',
    'No expansion, alteration, or improvement shall be undertaken without prior clearance from this Office and compliance with applicable laws.',
    'For establishments located <strong>within one hundred (100) meters</strong> from schools, playgrounds, or other protected areas, the use, sale, distribution, retail, display, or advertisement of tobacco products and ENDS/vapor products is strictly prohibited, pursuant to Municipal Ordinance No. 17-012, Republic Act No. 9211, and Republic Act No. 11900, and shall be sufficient ground for denial or revocation of this clearance.',
    'For establishments located <strong>outside one hundred (100) meter radius</strong>, the sale or distribution of tobacco products shall be allowed only per bundle (not less than ten [10] sticks), removed from original packaging, with no sale or exposure to minors and no display or advertisement visible or accessible to minors, in accordance with Municipal Ordinance No. 17-012, Republic Act No. 9211, and Republic Act No. 11900.',
    'The project/business shall comply with all applicable laws, ordinances, and regulations, including the Zoning Ordinance, National Building Code, Fire Code of the Philippines, Sanitation Code, and environmental laws; required parking and fire safety measures shall be provided and maintained. Any verified violation or valid complaint shall be a ground for suspension or revocation of this clearance.'
];

$additionalConditions = [
    'The provisions of the Sanitation Code/ Rules and regulations of the DOH and /or the City/ Municipal Health Office shall be strictly complied with at all times.',
    'Please be advised that pursuant to PD 1586, you shall not start development or construction without first securing an Environmental Compliance Certificate (ECC) from the DENR or EMB, nor shall you construe the issuance of this Decision as an exemption from other requirements of existing laws.',
    'The issuance of this clearance is only for the specific development/ structures on site development plan and in no way binds this office to approve any other development on the project site nor should this issuance be construed as a facet conformity of this office to any activity which this project may later on be a component of.',
    'The provision of parking, loading/ unloading space within the project site shall conform strictly with the requirements of the National Building Code.',
    'No industrial and /or any other activity that is a potential source of hazard/ pollution shall be permitted within the project site.',
    'Storage of flammable materials and goods should not be permitted within the project site.',
    'Adequate safety measure against fire, duly approved by the Bureau of Fire Protection, shall be provided at all times.',
    'Any complaint against the location and/ or pollution of the project found valid after due hearing shall be sufficient ground for the revocation of this decision.'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo h(($isBusiness ? 'Zoning Clearance' : 'Decision on Zoning') . ' - ' . ($appNo !== '' ? $appNo : 'Print')); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 20px; background: #e9e9e9; font-family: "Times New Roman", serif; color: #222; }

    .print-actions { display: flex; justify-content: center; align-items: center; gap: 12px; margin: 0 auto 20px; flex-wrap: wrap; }
    .print-button { display: inline-block; padding: 12px 30px; background: #198754; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 15px; font-family: Arial, sans-serif; font-weight: 600; }
    .print-button:hover { background: #146c43; }
    .back-link { display: inline-block; padding: 11px 22px; background: #fff; color: #198754; border: 1px solid #198754; border-radius: 5px; font-size: 14px; font-family: Arial, sans-serif; font-weight: 600; text-decoration: none; }
    .back-link:hover { background: #e8f5ec; }

    /* ===== Business clearance (matches official layout) ===== */
    .paper { width: 100%; max-width: 210mm; min-height: auto; margin: auto; padding: 13mm 16mm 15mm; background: white; box-shadow: 0 0 8px rgba(0,0,0,.15); box-sizing: border-box; }
    .header { display: grid; grid-template-columns: 175px 1fr 175px; align-items: center; justify-items: center; text-align: center; gap: 8px; }
    .seal-wrap { display: flex; align-items: center; justify-content: center; }
    .seal-wrap img { width: 125px; height: 125px; object-fit: contain; }
    .header-text { line-height: 1.35; font-size: 18px; }
    .header-text .republic { font-size: 20px; }
    .header-text strong { font-size: 20px; white-space: nowrap; }
    .wow-logo { display: flex; align-items: center; justify-content: center; }
    .wow-logo img { width: 170px; height: auto; object-fit: contain; }
    .office-name { text-align: center; font-weight: bold; margin-top: 4px; font-size: 16px; }
    .document-title { text-align: center; margin-top: 10px; line-height: 1.2; }
    .document-title h1 { font-family: Arial, sans-serif; font-size: 30px; margin: 0; text-decoration: underline; letter-spacing: .5px; }
    .document-title p { margin: 3px 0 8px; font-size: 15px; }

    .details { width: 100%; border-collapse: collapse; font-size: 13px; }
    .details td { border: 1px solid #555; padding: 3px 5px; vertical-align: middle; }
    .details .label { width: 25%; }
    .details .value { font-weight: bold; }
    .details .small-label { width: 15%; }
    .details .small-value { width: 15%; text-align: center; font-weight: bold; }

    .conditions-title { margin-top: 9px; margin-bottom: 3px; font-size: 16px; font-weight: bold; }
    .conditions { list-style: none; padding: 0; margin: 0; }
    .conditions li { position: relative; padding-left: 21px; margin-bottom: 7px; font-size: 13px; font-style: italic; line-height: 1.3; text-align: justify; }
    .conditions li::before { content: "\2611"; position: absolute; left: 0; top: 0; font-size: 14px; font-style: normal; }

    .signature { text-align: center; margin-top: 75px; line-height: 1.4; }
    .signature strong { font-size: 17px; text-decoration: underline; color: #000; }
    .signature p { margin: 0; color: #777; font-size: 17px; }
    .signature .public-view-note { margin-top: 10px; font-size: 18px; font-weight: 800; color: #ffeb3b; display: inline-block; padding: 2px 6px; letter-spacing: 0.5px; text-shadow: 1px 1px 1px #000, -1px 1px 1px #000, 1px -1px 1px #000, -1px -1px 1px #000; }

    .receipt { text-align: right; margin-top: 25px; margin-right: 15px; font-family: Arial, sans-serif; font-size: 13px; font-weight: bold; line-height: 1.5; }

    /* ===== Locational clearance (existing layout) ===== */
    .loc-container { width: 100%; max-width: 210mm; min-height: auto; background: #fff; margin: auto; padding: 14mm 16mm; box-sizing: border-box; box-shadow: 0 0 8px rgba(0,0,0,.15); font-family: Arial, sans-serif; color: #000; }
    .loc-heading-row { display: grid; grid-template-columns: 1fr auto 1fr; column-gap: 10px; align-items: start; min-height: 90px; }
    .loc-seal { grid-column: 1; justify-self: end; width: 90px; text-align: left; margin-top: -10px; }
    .loc-seal img { width: 90px; height: 90px; object-fit: contain; }
    .loc-header { grid-column: 2; text-align: center; line-height: 1.4; margin-bottom: 6px; }
    .loc-header p { margin: 0; font-size: 13px; font-weight: bold; text-transform: uppercase; }
    .loc-header h3 { margin: 4px 0 0; font-size: 16px; font-weight: bold; text-transform: uppercase; }
    .loc-title { text-align: center; margin: 10px 0 6px; }
    .loc-title h1 { margin: 0; font-size: 26px; text-decoration: underline; letter-spacing: 0.5px; }
    .loc-meta-row { display: flex; justify-content: space-between; gap: 20px; font-size: 13px; margin-bottom: 10px; }
    .loc-meta-row .col { width: 48%; }
    .loc-meta-row .line { margin: 3px 0; }
    .loc-meta-row .lbl { display: inline-block; min-width: 110px; }
    .loc-meta-row .val { font-weight: bold; border-bottom: 1px solid #000; display: inline-block; min-width: 180px; padding: 0 4px; }
    .loc-section-title { font-weight: bold; font-size: 14px; margin: 10px 0 6px; text-transform: uppercase; }
    table.loc-info { width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 10px; }
    table.loc-info td { border: 1px solid #000; padding: 6px 8px; vertical-align: top; }
    table.loc-info td .label { font-size: 11px; color: #333; margin-bottom: 2px; }
    table.loc-info td .value { font-weight: bold; min-height: 14px; font-size: 13px; }
    .loc-conditions { font-size: 13px; line-height: 1.5; margin-top: 6px; }
    .loc-conditions p { margin: 4px 0; text-align: justify; }
    .loc-conditions .check { display: inline-block; width: 18px; font-weight: bold; }
    .loc-subhead { font-weight: bold; margin: 10px 0 4px; font-size: 13px; text-transform: uppercase; }
    .loc-payment { width: max-content; margin-top: 14px; margin-left: 0; margin-right: auto; }
    table.loc-pay { width: auto; border-collapse: collapse; font-size: 12px; }
    table.loc-pay td { border: 1px solid #000; padding: 4px 8px; white-space: nowrap; }
    table.loc-pay .label { width: auto; }
    table.loc-pay .value { font-weight: bold; }
    .loc-signatory { margin-top: 34px; text-align: center; font-size: 14px; width: 260px; margin-left: auto; margin-right: 10px; }
    .loc-signatory .label { margin-bottom: 28px; font-weight: bold; text-align: left; }
    .loc-signatory .name { margin-top: 80px; font-weight: bold; text-decoration: underline; font-size: 16px; }
    .loc-signatory .pos { font-size: 14px; }
    .note { font-size: 11px; color: #555; margin-top: 14px; text-align: center; font-family: Arial, sans-serif; }

    /* ===== Locational clearance back page ===== */
    .loc-back-container { width: 100%; max-width: 210mm; min-height: auto; margin: 20px auto auto; padding: 14mm 22mm 15mm; background: #fff; box-sizing: border-box; box-shadow: 0 0 8px rgba(0,0,0,.15); font-family: Arial, Helvetica, sans-serif; color: #000; page-break-before: always; break-before: page; }
    .loc-back-heading { font-size: 14px; font-weight: bold; margin: 12px 0 20px; text-transform: uppercase; }
    .loc-back-conditions { padding-left: 35px; margin: 0; }
    .loc-back-conditions li { padding-left: 5px; margin-bottom: 22px; font-size: 12px; line-height: 1.9; text-align: justify; }
    .loc-back-agreement { margin-top: 38px; font-size: 12px; line-height: 1.6; }
    .loc-back-signature-area { margin-top: 70px; display: flex; justify-content: flex-end; align-items: flex-end; min-height: 90px; }
    .loc-back-owner-signature { width: 45%; text-align: right; }
    .loc-back-owner-signature .signature-line { height: 45px; border-bottom: 1px solid transparent; }
    .loc-back-owner-label { display: inline-block; text-align: center; }
    .loc-back-owner-signature strong { display: block; font-size: 16px; line-height: 1.5; }
    .loc-back-owner-signature span { display: block; font-size: 14px; margin-top: 5px; }

    @page { size: auto; margin: 10mm; }
    @media print {
        html, body { margin: 0 !important; padding: 0 !important; }
        body { padding: 0; margin: 0; background: white; }
        .paper, .loc-container, .loc-back-container { width: 100%; max-width: 100%; min-height: auto; margin: 0 auto; box-shadow: none; }
        .paper { padding: 10mm 12mm; }
        .loc-container { padding: 10mm 12mm; }
        .loc-back-container { padding: 10mm 12mm; page-break-before: always; break-before: page; }
        .print-actions { display: none; }
        .loc-back-conditions li { break-inside: avoid; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
</head>
<body>

<div class="print-actions">
    <a class="back-link" href="view_clearance.php?id=<?php echo urlencode((string)$record['id']); ?>&type=<?php echo urlencode((string)($record['clearance_type'] ?? '')); ?>">&#8592; Back to Record</a>
    <button class="print-button" onclick="window.print()">PRINT <?php echo h($isBusiness ? 'ZONING CLEARANCE' : 'DECISION ON ZONING WITH ADDITIONAL CONDITIONS'); ?></button>
</div>

<?php if ($isBusiness): ?>
<div class="paper">

    <!-- MUNICIPAL HEADER -->
    <div class="header">
        <div class="seal-wrap">
            <img src="FB_IMG_1642759215171.jpg" alt="Municipality of Lambunao Seal">
        </div>

        <div class="header-text">
            <span class="republic">Republic of the Philippines</span><br>
            Province of Iloilo<br>
            <strong>MUNICIPALITY OF LAMBUNAO</strong>
        </div>

        <div class="wow-logo">
            <img src="wow.png" alt="WOW Lambunao Logo">
        </div>
    </div>

    <div class="office-name">
        LOCAL ZONING ADMINISTRATION OFFICE (LZAO)
    </div>

    <!-- DOCUMENT TITLE -->
    <div class="document-title">
        <h1>ZONING CLEARANCE</h1>
        <p>(For Business Permit)</p>
    </div>

    <!-- BUSINESS INFORMATION -->
    <table class="details">
        <tr>
            <td class="label">BUSINESS NAME:</td>
            <td colspan="3" class="value"><?php echo h($applicant); ?></td>
        </tr>
        <tr>
            <td>TYPE OF BUSINESS:</td>
            <td colspan="3" class="value"><?php echo h($projectType); ?></td>
        </tr>
        <tr>
            <td>OWNER:</td>
            <td colspan="3" class="value"><?php echo h($owner); ?></td>
        </tr>
        <tr>
            <td>ADDRESS:</td>
            <td class="value"><?php echo h($address); ?></td>
            <td class="small-label">LOT NO.</td>
            <td class="small-value"><?php echo h($lotNo); ?></td>
        </tr>
        <tr>
            <td>ZONING CLEARANCE NO.:</td>
            <td class="value"><?php echo h($appNo); ?></td>
            <td>DATE ISSUED:</td>
            <td class="small-value"><?php echo h(fmt_date_short($dateIssue)); ?></td>
        </tr>
        <tr>
            <td colspan="2">
                DISTANCE REQUIRED IN COMPLIANCE WITH MUNICIPAL ORDINANCE
                NO. 17-012; R.A. 9211 &amp; R.A. 11900 (SMOKING ORDINANCE)
            </td>
            <td colspan="2" class="small-value"><?php echo h($distance); ?></td>
        </tr>
        <tr>
            <td>DECISION:</td>
            <td colspan="3" class="value"><?php echo h($decisionBiz); ?></td>
        </tr>
    </table>

    <!-- CONDITIONS -->
    <div class="conditions-title">CONDITIONS:</div>
    <ul class="conditions">
        <?php foreach ($businessConditions as $condition): ?>
            <li><?php echo $condition; ?></li>
        <?php endforeach; ?>
        <?php if (trim((string)($record['remarks'] ?? '')) !== ''): ?>
            <li><?php echo nl2br(h($record['remarks'])); ?></li>
        <?php endif; ?>
    </ul>

    <!-- SIGNATURE -->
    <div class="signature">
        <strong>MR. ARIEL L. ARENGA</strong>
        <p>Zoning Officer IV</p>
        <p class="public-view-note">(THIS MUST BE DISPLAY WITHIN PUBLIE VIEW)</p>
    </div>

    <!-- PAYMENT INFORMATION -->
    <div class="receipt">
        Amount: <?php echo fmt_money($amountPaid); ?><br>
        OR N.O.: <?php echo h($orNo); ?><br>
        Issued at: <?php echo h($issuedAt); ?><br>
        Issued on: <?php echo h(fmt_date_short($dateIssue)); ?>
    </div>

</div>

<?php else: ?>
<div class="loc-container">
    <div class="loc-heading-row">
        <div class="loc-seal">
            <img src="FB_IMG_1642759215171.jpg" alt="Municipality of Lambunao Seal">
        </div>
        <div class="loc-header">
            <p>Republic of the Philippines</p>
            <p>Province of Iloilo</p>
            <p>Municipality of Lambunao</p>
            <h3>Local Zoning Administration Office</h3>
        </div>
    </div>

    <div class="loc-title">
        <h1>DECISION ON ZONING</h1>
    </div>

    <div class="loc-meta-row">
        <div class="col">
            <div class="line"><span class="lbl">Application:</span> <span class="val"><?php echo h($appNo); ?></span></div>
            <div class="line"><span class="lbl">Date of Receipt:</span> <span class="val"><?php echo h(fmt_date($dateReceipt)); ?></span></div>
        </div>
        <div class="col">
            <div class="line"><span class="lbl">Decision No.:</span> <span class="val"><?php echo h($decisionNo); ?></span></div>
            <div class="line"><span class="lbl">Date of Issue:</span> <span class="val"><?php echo h(fmt_date($dateIssue)); ?></span></div>
        </div>
    </div>

    <table class="loc-info">
        <tr>
            <td><div class="label">Applicant</div><div class="value"><?php echo h($applicant); ?></div></td>
            <td><div class="label">Name of Corporation</div><div class="value"><?php echo h($corporation); ?></div></td>
        </tr>
        <tr>
            <td><div class="label">Address</div><div class="value"><?php echo h($address); ?></div></td>
            <td><div class="label">Lot No.</div><div class="value"><?php echo h($lotNo); ?></div></td>
        </tr>
        <tr>
            <td><div class="label">Type of Project</div><div class="value"><?php echo h($projectType); ?></div></td>
            <td><div class="label">Area and Location</div><div class="value"><?php echo h($areaLocation); ?></div></td>
        </tr>
        <tr>
            <td><div class="label">Decision</div><div class="value"><?php echo h($decisionLoc); ?></div></td>
            <td><div class="label">Right Over Land</div><div class="value"><?php echo h($rightOverLand); ?></div></td>
        </tr>
    </table>

    <div class="loc-section-title">Conditions</div>
    <div class="loc-conditions">
        <p><span class="check">&#9745;</span> All conditions stipulated herein form part of this decision and are subject to monitoring.</p>
        <p><span class="check">&#9745;</span> Non-compliance therewith shall cause for cancellation or legal action.</p>
        <p><span class="check">&#9745;</span> The applicable requirements of government agencies and applicable provisions of Laws shall be complied with.</p>
        <p><span class="check">&#9745;</span> No activity other than that applied for shall be conducted within the project site.</p>
        <p><span class="check">&#9745;</span> No major expansion, alteration and/or improvement shall be introduced without prior Clearance from this office.</p>
        <p><span class="check">&#9745;</span> This decision shall not be construed as certification of DHSUD (formerly HLURB) as to the ownership by the Applicant of the parcel of land subject of this decision.</p>
        <p><span class="check">&#9745;</span> Any misrepresentation, false statement or allegations materials to the issuance of this Decision shall be sufficient cause of its revocation.</p>
    </div>

    <div class="loc-subhead">Additional Condition</div>
    <div class="loc-conditions">
        <p><span class="check">&#9745;</span> Provisions as to setback, yard requirements, bulk easement, area height and other restrictions shall strictly conform to the requirements of the National Building Code and other related laws.</p>
        <p><span class="check">&#9745;</span> This decision shall be considered automatically revoked if project is not commenced within one (1) year from date of issue of this decision.</p>
        <p><span class="check">&#9745;</span> For other conditions, please see the additional conditions on the reverse side.</p>
        <?php if (trim((string)($record['remarks'] ?? '')) !== ''): ?>
        <p><span class="check">&#9745;</span> <?php echo nl2br(h($record['remarks'])); ?></p>
        <?php endif; ?>
    </div>

    <div class="loc-signatory">
        <div class="name">MR. ARIEL L. ARENGA</div>
        <div class="pos">Zoning Officer IV</div>
    </div>

    <div class="loc-payment">
        <table class="loc-pay">
            <tr><td class="label">PMO No. / OR No.</td><td class="value"><?php echo h($orNo); ?></td></tr>
            <tr><td class="label">Amount Paid</td><td class="value"><?php echo fmt_money($amountPaid); ?></td></tr>
            <tr><td class="label">Date Issued</td><td class="value"><?php echo h(fmt_date_short($dateIssue)); ?></td></tr>
            <tr><td class="label">Tracking No.</td><td class="value"><?php echo h($trackingNo); ?></td></tr>
        </table>
    </div>

</div>

<div class="loc-back-container">

    <div class="loc-back-heading">
        ADDITIONAL CONDITIONS:
    </div>

    <ol class="loc-back-conditions">
        <?php foreach ($additionalConditions as $condition): ?>
            <li><?php echo h($condition); ?></li>
        <?php endforeach; ?>
    </ol>

    <div class="loc-back-agreement">
        I hereby agree to abide by the above-cited conditions.
    </div>

    <div class="loc-back-signature-area">
        <div class="loc-back-owner-signature">
            <div class="signature-line"></div>
            <div class="loc-back-owner-label">
                <strong><?php echo h($backSignatureName); ?></strong>
                <span>Owner</span>
            </div>
        </div>
    </div>

</div>
<?php endif; ?>

</body>
</html>
