<?php
/** Read-only V10 10.7.5 post-settlement amount and Hook evidence probe. */
const PROBE_ROOT = '/dev/shm/006idc-public-v10-remediation-20261210/10.7.5';
const PROBE_DSN = 'mysql:host=127.0.0.1;port=18996;dbname=v10_public_fixture;charset=utf8mb4';
function required($name)
{
    $value = getenv($name);
    if ($value === false || $value === '') throw new RuntimeException('缺少 ' . $name);
    return $value;
}
function check($ok, $message)
{
    if (!$ok) throw new RuntimeException($message);
}
function table($name)
{
    $prefix = (string) (getenv('GROUP_TEST_DB_PREFIX') ?: '');
    check((bool) preg_match('/^[A-Za-z0-9_]*$/', $prefix), '表前缀无效');
    return '`' . $prefix . $name . '`';
}
function row($db, $sql, $params)
{
    $query = $db->prepare($sql);
    $query->execute($params);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}
function rows($db, $sql, $params)
{
    $query = $db->prepare($sql);
    $query->execute($params);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}
try {
    check(realpath(required('ROOT')) === PROBE_ROOT && is_file(PROBE_ROOT . '/config.php'),
        'ROOT 只能是本次隔离站');
    check(required('GROUP_TEST_DSN') === PROBE_DSN, 'DSN 只能是本次隔离库');
    $case = required('GROUP_PROBE_CASE');
    check(in_array($case, ['normal', 'subsidy', 'zero'], true), '场景只能是 normal/subsidy/zero');
    $groupId = (int) required('GROUP_PROBE_GROUP_ID');
    $memberId = (int) required('GROUP_PROBE_MEMBER_ID');
    $orderId = (int) required('GROUP_PROBE_ORDER_ID');
    check($groupId > 0 && $memberId > 0 && $orderId > 0, '业务 ID 无效');
    $expected = $case === 'subsidy' ? '0.10' : ($case === 'zero' ? '0.00' : required('GROUP_PROBE_EXPECT_AMOUNT'));
    check((bool) preg_match('/^\d+(?:\.\d{1,2})?$/', $expected), '期望金额格式无效');
    $db = new PDO(PROBE_DSN, (string) (getenv('GROUP_TEST_DB_USER') ?: ''),
        (string) (getenv('GROUP_TEST_DB_PASSWORD') ?: ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    check($db->query('SELECT DATABASE()')->fetchColumn() === 'v10_public_fixture', '数据库身份不符');
    $group = row($db, 'SELECT id,product_id,mode,status FROM '
        . table('addon_community_group_buy_group') . ' WHERE id=?', [$groupId]);
    $member = row($db, 'SELECT id,group_id,client_id,status,order_id,promo_code_id,final_amount FROM '
        . table('addon_community_group_buy_member') . ' WHERE id=?', [$memberId]);
    $order = row($db, 'SELECT id,client_id,type,status,amount,amount_unpaid,pay_time FROM '
        . table('order') . ' WHERE id=?', [$orderId]);
    check($group && $member && $order && (int) $group['product_id'] > 0
        && (int) $member['group_id'] === $groupId && (int) $member['order_id'] === $orderId
        && (int) $order['client_id'] === (int) $member['client_id'] && $order['type'] === 'new',
        '团、成员与原生新购订单身份不符');
    check(($case === 'subsidy') === ($group['mode'] === 'subsidy') || $case === 'zero',
        '场景与拼团模式不符');
    check(bccomp((string) $order['amount'], $expected, 2) === 0
        && bccomp((string) $order['amount_unpaid'], $expected, 2) === 0
        && bccomp((string) $member['final_amount'], $expected, 2) === 0,
        '原生订单金额、未付金额或成员目标金额与场景不一致');
    $items = rows($db, 'SELECT id,type,host_id,product_id,amount FROM '
        . table('order_item') . ' WHERE order_id=? ORDER BY id', [$orderId]);
    $sum = '0.00'; $hostItems = [];
    foreach ($items as $item) {
        $sum = bcadd($sum, (string) $item['amount'], 2);
        if ($item['type'] === 'host' && (int) $item['product_id'] === (int) $group['product_id']) $hostItems[] = $item;
    }
    $requiredItemType = trim((string) (getenv('GROUP_PROBE_REQUIRED_ITEM_TYPE') ?: ''));
    if ($requiredItemType !== '') {
        check((bool) preg_match('/^[A-Za-z0-9_]+$/', $requiredItemType)
            && in_array($requiredItemType, array_column($items, 'type'), true),
            '指定的其他优惠/调整 Hook 订单子项不存在');
    }
    check(count($hostItems) === 1 && bccomp($sum, $expected, 2) === 0,
        '原生订单必须有一件对应商品，全部订单子项合计须等于最终金额');
    $gradeEvidence = null;
    if ($case === 'normal') {
        $gradeId = (int) required('GROUP_PROBE_EXPECT_GRADE_ID');
        check($gradeId > 0, '独立等级 ID 无效');
        $applications = rows($db, 'SELECT order_item_id,order_id,client_id,grade_id,discount_amount FROM '
            . table('addon_six_customer_grade_application') . ' WHERE order_id=?', [$orderId]);
        check(count($applications) === 1 && (int) $applications[0]['order_item_id'] === (int) $hostItems[0]['id']
            && (int) $applications[0]['client_id'] === (int) $member['client_id']
            && (int) $applications[0]['grade_id'] === $gradeId
            && bccomp((string) $applications[0]['discount_amount'], '0.00', 2) > 0,
            '独立等级应用记录没有精确关联本人原生商品子项');
        $manual = array_values(array_filter($items, function ($item) use ($hostItems, $applications) {
            return $item['type'] === 'manual'
                && (int) $item['host_id'] === (int) $hostItems[0]['host_id']
                && bccomp((string) $item['amount'], '-' . $applications[0]['discount_amount'], 2) === 0;
        }));
        check(count($manual) === 1, '独立等级应用金额未由原生 manual 子项落账');
        $gradeEvidence = ['grade_id' => $gradeId,
            'discount_amount' => $applications[0]['discount_amount'],
            'manual_order_item_id' => (int) $manual[0]['id']];
    }
    $host = row($db, 'SELECT id,client_id,order_id,product_id,first_payment_amount,status FROM '
        . table('host') . ' WHERE id=?', [(int) $hostItems[0]['host_id']]);
    check($host && (int) $host['client_id'] === (int) $member['client_id']
        && (int) $host['order_id'] === $orderId && (int) $host['product_id'] === (int) $group['product_id']
        && bccomp((string) $host['first_payment_amount'], $expected, 2) === 0,
        '原生 host 首付金额或归属与订单不一致');
    $coupon = row($db, 'SELECT id,target_client_id,used,status FROM '
        . table('addon_promo_code') . ' WHERE id=?', [(int) $member['promo_code_id']]);
    $logs = rows($db, 'SELECT id,client_id,order_id,product_id FROM '
        . table('addon_promo_code_log') . ' WHERE addon_promo_code_id=? AND order_id=?',
        [(int) $member['promo_code_id'], $orderId]);
    check($coupon && (int) $coupon['target_client_id'] === (int) $member['client_id']
        && (int) $coupon['used'] === 1 && count($logs) === 1
        && (int) $logs[0]['client_id'] === (int) $member['client_id']
        && (int) $logs[0]['product_id'] === (int) $group['product_id'],
        '官方券客户、使用次数或原生核销日志不一致');
    if ($case === 'zero') {
        check($order['status'] === 'Paid' && (int) $order['pay_time'] > 0
            && $member['status'] === 'used', '零元订单未由原生付款履约并将成员转 used');
    } else {
        check($order['status'] === 'Unpaid' && (int) $order['pay_time'] === 0
            && $member['status'] === 'locked', '非零订单应保持未付及成员锁券');
    }
    $hooks = rows($db, 'SELECT name,hook_order FROM ' . table('plugin')
        . " WHERE module='addon' AND name IN ('PromoCode','CommunityGroupBuy') ORDER BY hook_order,id", []);
    check(count($hooks) === 2 && count(array_unique(array_column($hooks, 'name'))) === 2, '优惠码或拼团未登记');
    check(!in_array('addon_community_group_buy', array_column($items, 'type'), true), '拼团不得重复生成调价项');
    echo json_encode(['status' => 'OK', 'case' => $case, 'group_id' => $groupId,
        'member_id' => $memberId, 'order_id' => $orderId, 'amount' => $expected,
        'order_status' => $order['status'], 'member_status' => $member['status'],
        'coupon_id' => (int) $coupon['id'], 'promo_log_id' => (int) $logs[0]['id'],
        'order_item_types' => array_values(array_unique(array_column($items, 'type'))),
        'grade_evidence' => $gradeEvidence,
        'hook_order' => $hooks], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'native_amount_probe: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
