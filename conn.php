<?php

if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'])) {
    http_response_code(403);
    exit('Forbidden');
}

$host = "localhost";
$dbname = "db_zoning";
$username = "root";
$password = "";

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die("Database connection failed.");
}

// Keep existing databases in sync with newer form fields.
function ensure_clearance_columns(PDO $conn) {
    static $checked = false;
    if ($checked) return;
    $columns = [
        'business_clearances' => [
            'distance' => "VARCHAR(50) NOT NULL DEFAULT 'WITHIN 100 METERS'",
            'created_by' => "VARCHAR(150) DEFAULT NULL",
            'print_released' => "TINYINT(1) NOT NULL DEFAULT 0",
        ],
        'locational_clearances' => [
            'distance' => "VARCHAR(50) NOT NULL DEFAULT 'WITHIN 100 METERS'",
            'created_by' => "VARCHAR(150) DEFAULT NULL",
            'print_released' => "TINYINT(1) NOT NULL DEFAULT 0",
        ],
    ];
    foreach ($columns as $table => $definitions) {
        foreach ($definitions as $name => $definition) {
            try {
                $stmt = $conn->prepare(
                    "SELECT COUNT(*) FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
                );
                $stmt->execute([$table, $name]);
                if ((int)$stmt->fetchColumn() === 0) {
                    $conn->exec("ALTER TABLE `{$table}` ADD COLUMN `{$name}` {$definition}");
                }
            } catch (Exception $e) {
                // Ignore; the save action will report if a required column is missing.
            }
        }
    }
    $checked = true;
}
ensure_clearance_columns($conn);

function clearance_table_for_type($type) {
    return ($type === 'Business Zoning Clearance') ? 'business_clearances' : 'locational_clearances';
}

function clearance_table_from_request($type) {
    if ($type === 'Business Zoning Clearance' || $type === 'business') return 'business_clearances';
    if ($type === 'Locational Clearance' || $type === 'locational') return 'locational_clearances';
    return '';
}

function fetch_clearance_by_id(PDO $conn, $id, $type = '') {
    $id = (int)$id;
    if ($id <= 0) return [null, ''];
    $table = clearance_table_from_request($type);
    $tables = $table !== '' ? [$table] : ['business_clearances', 'locational_clearances'];
    foreach ($tables as $t) {
        $stmt = $conn->prepare("SELECT * FROM {$t} WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) return [$row, $t];
    }
    return [null, ''];
}

function clearance_type_param($type) {
    return ($type === 'Business Zoning Clearance') ? 'Business Zoning Clearance' : 'Locational Clearance';
}
?>
