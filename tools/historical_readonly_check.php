<?php
// Read-only triage of issued group entitlements and reservations.
if ($argc !== 3 || $argv[1] !== '--config') {
    fwrite(STDERR, "Usage: php tools/historical_readonly_check.php --config /secure/read-only.ini\n");
    exit(2);
}
$config = parse_ini_file($argv[2], false, INI_SCANNER_RAW);
if (!is_array($config) || empty($config['dsn']) || !isset($config['user'], $config['password'])) {
    fwrite(STDERR, "Config requires dsn, user, password and optional prefix\n");
    exit(2);
}
$prefix = (string) ($config['prefix'] ?? '');
if (!preg_match('/^[A-Za-z0-9_]*$/', $prefix)) {
    fwrite(STDERR, "Invalid table prefix\n");
    exit(2);
}
try {
    $db = new PDO($config['dsn'], $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
        $db->exec('SET SESSION TRANSACTION READ ONLY');
    } elseif ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $db->exec('PRAGMA query_only = ON');
    }
    $member = '`' . $prefix . 'addon_community_group_buy_member`';
    $group = '`' . $prefix . 'addon_community_group_buy_group`';
    $promo = '`' . $prefix . 'addon_promo_code`';
    $log = '`' . $prefix . 'addon_promo_code_log`';
    $cases = [
        'target_client_mismatch' => ["SELECT m.id FROM {$member} m LEFT JOIN {$promo} p ON p.id = m.promo_code_id WHERE m.promo_code_id > 0 AND (p.id IS NULL OR p.target_client_id <> m.client_id)", 'member_ids'],
        'active_code_state_mismatch' => ["SELECT m.id FROM {$member} m LEFT JOIN {$promo} p ON p.id = m.promo_code_id WHERE m.status IN ('issued','prepared','locked') AND (m.promo_code_id IS NULL OR p.id IS NULL OR p.status <> 1 OR (m.status IN ('issued','prepared') AND (p.used <> 0 OR EXISTS (SELECT 1 FROM {$log} l WHERE l.addon_promo_code_id = m.promo_code_id))) OR (m.status = 'locked' AND (m.order_id <= 0 OR p.used <> 1 OR NOT EXISTS (SELECT 1 FROM {$log} l WHERE l.addon_promo_code_id = m.promo_code_id AND l.order_id = m.order_id AND l.client_id = m.client_id))))", 'member_ids'],
        'used_without_code_usage' => ["SELECT m.id FROM {$member} m LEFT JOIN {$promo} p ON p.id = m.promo_code_id WHERE m.status = 'used' AND (p.id IS NULL OR p.used < 1 OR m.order_id <= 0 OR NOT EXISTS (SELECT 1 FROM {$log} l WHERE l.addon_promo_code_id = m.promo_code_id AND l.order_id = m.order_id AND l.client_id = m.client_id))", 'member_ids'],
        'gui_code_too_long' => ["SELECT m.id FROM {$member} m JOIN {$promo} p ON p.id = m.promo_code_id WHERE m.status IN ('issued','prepared','locked') AND LENGTH(p.code) > 9", 'member_ids'],
        'reservation_mismatch' => ["SELECT g.id FROM {$group} g LEFT JOIN {$member} m ON m.group_id = g.id WHERE g.status = 'success' AND g.mode = 'subsidy' GROUP BY g.id, g.reserved_loss HAVING ABS(g.reserved_loss - COALESCE(SUM(m.reserved_loss), 0)) > 0.01", 'group_ids'],
    ];
    $result = ['scope' => 'historical_readonly', 'cases' => []];
    foreach ($cases as $name => [$sql, $idLabel]) {
        $count = $db->query("SELECT COUNT(*) FROM ({$sql}) candidates");
        $rows = $db->query($sql . ($name === 'reservation_mismatch' ? ' ORDER BY g.id ASC' : ' ORDER BY m.id ASC') . ' LIMIT 100');
        $result['cases'][$name] = ['count' => (int) $count->fetchColumn(),
            $idLabel => array_map('intval', $rows->fetchAll(PDO::FETCH_COLUMN))];
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, "Read-only check failed: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
