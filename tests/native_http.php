<?php
/**
 * Real V10 10.7.5 HTTP/MySQL probe. Run only on the dedicated disposable fixture.
 * --prepare: three real client HTTP requests, then native coupon ownership checks.
 * --release: requires two real unpaid fixture orders, exercises real releaseOrder.
 */
const TEST_ROOT = '/dev/shm/006idc-public-v10-remediation-20261210/10.7.5';
const TEST_BASE = 'http://127.0.0.1:18995';
const TEST_DSN = 'mysql:host=127.0.0.1;port=18996;dbname=v10_public_fixture;charset=utf8mb4';
const REPEAT_REQUEST_SECONDS = 3;

function requiredEnv($name)
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        throw new RuntimeException('缺少测试环境变量 ' . $name);
    }
    return $value;
}
function ensure($condition, $message)
{
    if (!$condition) throw new RuntimeException($message);
}
function httpJson($method, $path, $jwt, $body = null)
{
    ensure((bool) preg_match('#^/[A-Za-z0-9_/-]+$#', $path), '测试路径不合法');
    $curl = curl_init(TEST_BASE . $path);
    $headers = ['Authorization: Bearer ' . $jwt, 'Accept: application/json',
        'X-Requested-With: XMLHttpRequest'];
    if ($body !== null) $headers[] = 'Content-Type: application/json';
    curl_setopt_array($curl, [CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20, CURLOPT_FOLLOWLOCATION => false]);
    if ($body !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body));
    $response = curl_exec($curl);
    $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    $result = is_string($response) ? json_decode($response, true) : null;
    ensure($httpStatus >= 200 && $httpStatus < 500 && is_array($result),
        '原生 HTTP 未返回 JSON；HTTP ' . $httpStatus);
    return $result;
}
function tableName($suffix)
{
    $prefix = (string) (getenv('GROUP_TEST_DB_PREFIX') ?: '');
    ensure((bool) preg_match('/^[A-Za-z0-9_]*$/', $prefix), '表前缀不合法');
    return '`' . $prefix . $suffix . '`';
}
function rowById($db, $table, $id)
{
    $query = $db->prepare("SELECT * FROM {$table} WHERE id = ?");
    $query->execute([(int) $id]);
    return $query->fetch(PDO::FETCH_ASSOC);
}
function memberRows($db, $groupId)
{
    $member = tableName('addon_community_group_buy_member');
    $query = $db->prepare("SELECT * FROM {$member} WHERE group_id = ? ORDER BY join_order ASC");
    $query->execute([(int) $groupId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}
function groupBusinessIds($db, $groupId)
{
    $members = memberRows($db, $groupId);
    $promos = tableName('addon_promo_code');
    $query = $db->prepare("SELECT id FROM {$promos} WHERE notes LIKE ? ORDER BY id ASC");
    $query->execute(['CommunityGroupBuy group#' . (int) $groupId . ' client#%']);
    $couponIds = array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN));
    return [
        'member_count' => count($members),
        'member_ids' => array_map(function ($member) { return (int) $member['id']; }, $members),
        'member_coupon_ids' => array_map(function ($member) { return (int) $member['promo_code_id']; }, $members),
        'coupon_count' => count($couponIds),
        'coupon_ids' => $couponIds,
    ];
}
function waitJoinWindow($lastAttempt)
{
    // V10 RejectRepeatRequest keys identical POST parameters by client IP + URL,
    // regardless of the JWT. Its three-second file-cache TTL is second-granular;
    // leave one full extra second beyond the fractional boundary.
    if ($lastAttempt === null) return;
    $remaining = $lastAttempt + REPEAT_REQUEST_SECONDS + 1.2 - microtime(true);
    if ($remaining > 0) usleep((int) ceil($remaining * 1000000));
}
function resumeGroup($db, $leaderId, $explicitId)
{
    $groups = tableName('addon_community_group_buy_group');
    if ($explicitId > 0) {
        $group = rowById($db, $groups, $explicitId);
        ensure($group && (int) $group['leader_client_id'] === $leaderId
            && (int) $group['product_id'] === 3 && $group['mode'] === 'normal'
            && in_array($group['status'], ['gathering', 'success'], true),
            '指定的已有团不属于本次三个合成客户的商品3普通团');
        return $group;
    }
    $query = $db->prepare("SELECT * FROM {$groups} WHERE leader_client_id = ? AND product_id = 3
        AND mode = 'normal' AND status IN ('gathering', 'success') AND create_time >= ? ORDER BY id DESC");
    $query->execute([$leaderId, time() - 3600]);
    $candidates = $query->fetchAll(PDO::FETCH_ASSOC);
    ensure(count($candidates) <= 1,
        '发现多个近一小时的候选团；请只读核对后设置 GROUP_TEST_GROUP_ID 再续跑');
    return $candidates[0] ?? null;
}
function checkCoupon($db, $member, $expectStatus)
{
    $coupon = rowById($db, tableName('addon_promo_code'), (int) $member['promo_code_id']);
    ensure($coupon && (int) $coupon['target_client_id'] === (int) $member['client_id'],
        '官方券 target_client_id 不属于成员 #' . (int) $member['id']);
    if ((string) getenv('GROUP_TEST_REQUIRE_GUI_CODE') === '1') {
        $code = (string) $coupon['code'];
        ensure(strlen($code) === 9 && preg_match('/^G[ns][A-Za-z0-9]{7}$/D', $code)
            && preg_match('/[A-Z]/', $code) && preg_match('/[a-z]/', $code)
            && preg_match('/[0-9]/', $code),
            '新发官方券不符合原生商品页 9 字符输入与优惠码格式，成员 #' . (int) $member['id']);
    }
    ensure($coupon['client_type'] === 'all' && $coupon['client_level'] === '',
        '官方券 client_level 未按 V10 all 客户类型写入空值');
    ensure((int) $coupon['status'] === $expectStatus && (int) $coupon['max_times'] === 1,
        '官方券状态或使用上限不符，成员 #' . (int) $member['id']);
    $product = tableName('addon_promo_code_product');
    $query = $db->prepare("SELECT COUNT(*) FROM {$product} WHERE addon_promo_code_id = ? AND product_id = 3");
    $query->execute([(int) $coupon['id']]);
    ensure((int) $query->fetchColumn() === 1, '官方券没有绑定商品3');
    return $coupon;
}
function checkNativePromoSchema($db)
{
    $prefix = (string) (getenv('GROUP_TEST_DB_PREFIX') ?: '');
    ensure((bool) preg_match('/^[A-Za-z0-9_]*$/', $prefix), '表前缀不合法');
    $query = $db->prepare("SELECT COLUMN_DEFAULT, IS_NULLABLE, EXTRA
        FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = ? AND COLUMN_NAME = 'client_level'");
    $query->execute([$prefix . 'addon_promo_code']);
    $column = $query->fetch(PDO::FETCH_ASSOC);
    ensure($column && $column['COLUMN_DEFAULT'] === null
        && $column['IS_NULLABLE'] === 'NO' && $column['EXTRA'] === '',
        '当前官方券表不是本次验证的 V10 10.7.5 必填 client_level 合同');
}
function bootNative()
{
    require TEST_ROOT . '/config.php';
    require TEST_ROOT . '/vendor/autoload.php';
    if (!defined('IDCSMART_ROOT')) define('IDCSMART_ROOT', TEST_ROOT . '/');
    if (!defined('WEB_ROOT')) define('WEB_ROOT', TEST_ROOT . '/public/');
    $app = new \think\App();
    $app->debug(APP_DEBUG);
    $app->initialize();
    $plugin = TEST_ROOT . '/public/plugins/addon/community_group_buy';
    require_once $plugin . '/lib/Money.php';
    require_once $plugin . '/model/GroupBuyService.php';
}

try {
    ensure(($argv[1] ?? '') === '--prepare' || ($argv[1] ?? '') === '--release',
        '用法: php tests/native_http.php --prepare|--release');
    ensure(realpath(requiredEnv('ROOT')) === TEST_ROOT
        && is_file(TEST_ROOT . '/config.php') && is_file(TEST_ROOT . '/vendor/autoload.php'),
        'ROOT 必须是本任务隔离站 10.7.5');
    ensure(requiredEnv('GROUP_TEST_DSN') === TEST_DSN, '只允许本任务 fixture MySQL 18996');
    $db = new PDO(TEST_DSN, (string) (getenv('GROUP_TEST_DB_USER') ?: ''),
        (string) (getenv('GROUP_TEST_DB_PASSWORD') ?: ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    checkNativePromoSchema($db);
    $phase = $argv[1];
    if ($phase === '--prepare') {
        $ids = [(int) requiredEnv('GROUP_TEST_CLIENT_ID_1'), (int) requiredEnv('GROUP_TEST_CLIENT_ID_2'),
            (int) requiredEnv('GROUP_TEST_CLIENT_ID_3')];
        $jwt = [requiredEnv('GROUP_TEST_CLIENT_JWT_1'), requiredEnv('GROUP_TEST_CLIENT_JWT_2'),
            requiredEnv('GROUP_TEST_CLIENT_JWT_3')];
        ensure(count(array_unique($ids)) === 3 && min($ids) > 0, '需要三个不同的合成客户');
        $group = resumeGroup($db, $ids[0], (int) (getenv('GROUP_TEST_GROUP_ID') ?: 0));
        if ($group === null) {
            $requestId = 'native-' . bin2hex(random_bytes(16));
            $created = httpJson('POST', '/console/v1/community_group_buy/group', $jwt[0],
                ['product_id' => 3, 'target_size' => 3, 'mode' => 'normal', 'request_id' => $requestId]);
            ensure((int) ($created['status'] ?? 0) === 200,
                '真实 HTTP 开团失败；先查已有团，禁止盲目重试：' . (string) ($created['msg'] ?? ''));
            $groupId = (int) ($created['data']['group_id'] ?? 0);
            ensure($groupId > 0, '开团未返回 group_id；先查数据库，禁止盲目重试');
            $group = rowById($db, tableName('addon_community_group_buy_group'), $groupId);
            ensure($group, '开团返回 ID，但数据库未找到团；停止续跑并人工核对');
        }
        $groupId = (int) $group['id'];
        $members = memberRows($db, $groupId);
        $memberClientIds = array_map(function ($member) { return (int) $member['client_id']; }, $members);
        ensure(count($memberClientIds) === count(array_unique($memberClientIds))
            && count(array_diff($memberClientIds, $ids)) === 0
            && in_array($ids[0], $memberClientIds, true),
            '已有团成员与三个合成客户不匹配，停止续跑');
        $lastJoinAttempt = $members && count($members) > 1 ? microtime(true) : null;
        foreach ([1, 2] as $index) {
            if (in_array($ids[$index], $memberClientIds, true)) continue;
            waitJoinWindow($lastJoinAttempt);
            $lastJoinAttempt = microtime(true);
            $joined = httpJson('POST', '/console/v1/community_group_buy/group/' . $groupId . '/join', $jwt[$index], []);
            ensure((int) ($joined['status'] ?? 0) === 200,
                '真实 HTTP 参团失败；团 #' . $groupId . ' 可续跑：' . (string) ($joined['msg'] ?? ''));
        }
        $group = rowById($db, tableName('addon_community_group_buy_group'), $groupId);
        $members = memberRows($db, $groupId);
        ensure($group && $group['status'] === 'success' && (int) $group['joined_count'] === 3
            && (int) $group['product_id'] === 3 && count($members) === 3,
            '真实数据库未形成三人普通团');
        $out = [];
        foreach ($members as $index => $member) {
            ensure((int) $member['client_id'] === $ids[$index] && $member['status'] === 'issued',
                '成员身份或发券状态不符');
            $coupon = checkCoupon($db, $member, 1);
            ensure((int) $coupon['used'] === 0, '新发官方券已被占用');
            $out[] = ['member_id' => (int) $member['id'], 'coupon_id' => (int) $coupon['id']];
        }
        $beforeRepeat = groupBusinessIds($db, $groupId);
        waitJoinWindow($lastJoinAttempt);
        $again = httpJson('POST', '/console/v1/community_group_buy/group/' . $groupId . '/join', $jwt[2], []);
        $afterRepeat = groupBusinessIds($db, $groupId);
        $repeatDiagnostic = [
            'phase' => 'repeat_join_diagnostic', 'group_id' => $groupId,
            'api_status' => (int) ($again['status'] ?? 0),
            'api_msg' => (string) ($again['msg'] ?? ''),
            'data_keys' => is_array($again['data'] ?? null) ? array_keys($again['data']) : [],
            'before' => $beforeRepeat, 'after' => $afterRepeat,
        ];
        echo json_encode($repeatDiagnostic, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
        ensure($beforeRepeat === $afterRepeat, '重复参团改变了成员或官方券业务 ID');
        ensure((int) ($again['status'] ?? 0) === 200,
            '重复参团没有按现行 joinGroup 既有成员分支返回成功，见上方诊断');
        echo json_encode(['phase' => 'prepare', 'status' => 'OK', 'group_id' => $groupId,
            'members' => $out, 'native_order_checked' => false], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
    } else {
        $groupId = (int) requiredEnv('GROUP_TEST_GROUP_ID');
        $activeMemberId = (int) requiredEnv('GROUP_TEST_ACTIVE_MEMBER_ID');
        $disabledMemberId = (int) requiredEnv('GROUP_TEST_DISABLED_MEMBER_ID');
        $activeOrderId = (int) requiredEnv('GROUP_TEST_ACTIVE_ORDER_ID');
        $disabledOrderId = (int) requiredEnv('GROUP_TEST_DISABLED_ORDER_ID');
        ensure($groupId > 0 && $activeMemberId > 0 && $disabledMemberId > 0
            && $activeMemberId !== $disabledMemberId && $activeOrderId > 0
            && $disabledOrderId > 0 && $activeOrderId !== $disabledOrderId, '订单/成员 fixture ID 不合法');
        $active = rowById($db, tableName('addon_community_group_buy_member'), $activeMemberId);
        $disabled = rowById($db, tableName('addon_community_group_buy_member'), $disabledMemberId);
        ensure($active && $disabled && (int) $active['group_id'] === $groupId
            && (int) $disabled['group_id'] === $groupId, '两个成员必须属于 prepare 阶段的团');
        $orders = tableName('order');
        foreach ([[$active, $activeOrderId], [$disabled, $disabledOrderId]] as $pair) {
            $order = rowById($db, $orders, $pair[1]);
            ensure($order && (int) $order['client_id'] === (int) $pair[0]['client_id']
                && (string) $order['type'] === 'new' && (string) $order['status'] !== 'Paid',
                '订单必须由对应合成客户通过 V10 原生入口创建且尚未付款');
            $promoLog = tableName('addon_promo_code_log');
            $log = $db->prepare("SELECT COUNT(*) FROM {$promoLog} WHERE addon_promo_code_id = ? AND order_id = ?");
            $log->execute([(int) $pair[0]['promo_code_id'], (int) $pair[1]]);
            ensure((int) $log->fetchColumn() === 1,
                '订单缺少原生优惠码占用日志，不能把造出的订单当作真实 Core 链路');
            $items = tableName('order_item');
            $item = $db->prepare("SELECT COUNT(*) FROM {$items} WHERE order_id = ? AND type = 'host' AND product_id = 3");
            $item->execute([(int) $pair[1]]);
            ensure((int) $item->fetchColumn() === 1, '订单不是一件商品3的原生 host 新购');
        }
        bootNative();
        $nativeGroup = \think\facade\Db::name('addon_community_group_buy_group')->where('id', $groupId)->find();
        ensure($nativeGroup && (int) $nativeGroup['product_id'] === 3,
            'V10 模型连接与本任务 fixture 数据库不一致');
        foreach ([[$active, $activeOrderId], [$disabled, $disabledOrderId]] as $pair) {
            if ($pair[0]['status'] === 'issued') {
                $coupon = rowById($db, tableName('addon_promo_code'), (int) $pair[0]['promo_code_id']);
                \addon\community_group_buy\model\GroupBuyService::afterOrderCreate($pair[1], ['promo_code' => $coupon['code']]);
            }
        }
        $active = rowById($db, tableName('addon_community_group_buy_member'), $activeMemberId);
        $disabled = rowById($db, tableName('addon_community_group_buy_member'), $disabledMemberId);
        ensure($active['status'] === 'locked' && (int) $active['order_id'] === $activeOrderId
            && $disabled['status'] === 'locked' && (int) $disabled['order_id'] === $disabledOrderId,
            '真实服务未将两张券锁到各自订单');
        $activeCoupon = checkCoupon($db, $active, 1);
        $disabledCoupon = checkCoupon($db, $disabled, 1);
        ensure((int) $activeCoupon['used'] === 1 && (int) $disabledCoupon['used'] === 1,
            '两张官方券必须各有一次真实订单占用');
        $adminPrefix = trim((string) (getenv('GROUP_TEST_ADMIN_PREFIX') ?: 'admin'), '/');
        ensure((bool) preg_match('/^[A-Za-z0-9_-]+$/', $adminPrefix), '后台路径不合法');
        $admin = httpJson('PUT', '/' . $adminPrefix . '/v1/promo_code/status',
            requiredEnv('GROUP_TEST_ADMIN_JWT'), ['id' => (int) $disabledCoupon['id'], 'status' => 0]);
        ensure((int) ($admin['status'] ?? 0) === 200, '原生后台停用优惠码失败');
        checkCoupon($db, $disabled, 0);
        foreach ([$activeOrderId, $disabledOrderId] as $orderId) {
            \addon\community_group_buy\model\GroupBuyService::releaseOrder($orderId, 'native_http_fixture_cancel');
            \addon\community_group_buy\model\GroupBuyService::releaseOrder($orderId, 'native_http_fixture_cancel_repeat');
        }
        $activeAfter = rowById($db, tableName('addon_community_group_buy_member'), $activeMemberId);
        $disabledAfter = rowById($db, tableName('addon_community_group_buy_member'), $disabledMemberId);
        $activeCouponAfter = checkCoupon($db, $activeAfter, 1);
        $disabledCouponAfter = checkCoupon($db, $disabledAfter, 0);
        ensure($activeAfter['status'] === 'issued' && (int) $activeAfter['order_id'] === 0
            && $disabledAfter['status'] === 'issued' && (int) $disabledAfter['order_id'] === 0
            && (int) $activeCouponAfter['used'] === 0 && (int) $disabledCouponAfter['used'] === 0,
            '撤单未释放占用，或重启了管理员停用的券');
        echo json_encode(['phase' => 'release', 'status' => 'OK', 'group_id' => $groupId,
            'active_member_id' => $activeMemberId, 'disabled_member_id' => $disabledMemberId,
            'native_order_checked' => true, 'admin_disable_http_checked' => true],
            JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'native_http: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
