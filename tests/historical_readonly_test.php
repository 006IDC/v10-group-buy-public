<?php
/** A SQLite counterexample for historical triage, using only synthetic IDs. */
$dbFile = tempnam(sys_get_temp_dir(), 'cgb_history_');
$iniFile = tempnam(sys_get_temp_dir(), 'cgb_history_ini_');
try {
    $db = new PDO('sqlite:' . $dbFile);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('CREATE TABLE addon_community_group_buy_group (id INTEGER, status TEXT, mode TEXT, reserved_loss DECIMAL)');
    $db->exec('CREATE TABLE addon_community_group_buy_member (id INTEGER, group_id INTEGER, client_id INTEGER, promo_code_id INTEGER, status TEXT, order_id INTEGER, reserved_loss DECIMAL)');
    $db->exec('CREATE TABLE addon_promo_code (id INTEGER, code TEXT, target_client_id INTEGER, status INTEGER, used INTEGER)');
    $db->exec('CREATE TABLE addon_promo_code_log (id INTEGER, addon_promo_code_id INTEGER, order_id INTEGER, client_id INTEGER, product_id INTEGER)');
    $db->exec("INSERT INTO addon_community_group_buy_group VALUES (1,'success','normal',0)");
    $db->exec("INSERT INTO addon_community_group_buy_member VALUES
        (1,1,11,101,'issued',0,0),
        (2,1,12,102,'locked',20,0),
        (3,1,13,103,'locked',30,0),
        (4,1,14,104,'issued',0,0),
        (5,1,15,105,'issued',0,0),
        (6,1,16,106,'used',60,0),
        (7,1,17,107,'used',70,0)");
    $db->exec('INSERT INTO addon_promo_code VALUES
        (101,"GBN-0123456789ABCDEF0123456789ABCDEF",11,1,0),(102,"Na1234567",12,1,1),(103,"Na1234568",13,1,0),
        (104,"Na1234569",14,1,1),(105,"Na1234570",15,0,0),(106,"Na1234571",16,1,1),(107,"Na1234572",17,1,1)');
    $db->exec('INSERT INTO addon_promo_code_log VALUES (1,102,20,12,3),(2,104,40,14,3),(3,106,60,16,3)');
    $config = "dsn=\"sqlite:{$dbFile}\"\nuser=fixture\npassword=fixture\nprefix=\n";
    file_put_contents($iniFile, $config);
    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(dirname(__DIR__) . '/tools/historical_readonly_check.php')
        . ' --config ' . escapeshellarg($iniFile);
    exec($command . ' 2>&1', $lines, $code);
    if ($code !== 0) throw new RuntimeException('历史只读工具执行失败: ' . implode("\n", $lines));
    $result = json_decode(implode("\n", $lines), true);
    $mismatch = $result['cases']['active_code_state_mismatch'] ?? null;
    if (!is_array($mismatch) || $mismatch['count'] !== 3 || $mismatch['member_ids'] !== [3, 4, 5]) {
        throw new RuntimeException('合法 locked 核销被误报，或异常/管理员停用券漏报: ' . json_encode($mismatch));
    }
    $used = $result['cases']['used_without_code_usage'] ?? null;
    if (!is_array($used) || $used['count'] !== 1 || $used['member_ids'] !== [7]) {
        throw new RuntimeException('已使用券缺少本人原生核销日志未被识别: ' . json_encode($used));
    }
    $gui = $result['cases']['gui_code_too_long'] ?? null;
    if (!is_array($gui) || $gui['count'] !== 1 || $gui['member_ids'] !== [1]) {
        throw new RuntimeException('旧长码未列入原生页面迁移清单: ' . json_encode($gui));
    }
    echo "historical_readonly_test: OK\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'historical_readonly_test: ' . $e->getMessage() . PHP_EOL);
    exit(1);
} finally {
    @unlink($dbFile);
    @unlink($iniFile);
}
