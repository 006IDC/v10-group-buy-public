<?php
namespace think\facade {
    class Db
    {
        public static $knownCode = '';
        public static $issued = [];
        public static $enabled = true;
        public static $relation;
        public static function name($table) { return new Query($table); }
        public static function transaction($work) { return $work(); }
    }
    class Query
    {
        private $table;
        private $code = '';
        public function __construct($table) { $this->table = $table; }
        public function where($field, $value) { if ($field === 'code') $this->code = $value; return $this; }
        public function count() { return 0; }
        public function value($field) { return $this->table === 'addon_promo_code' && strcasecmp($this->code, Db::$knownCode) === 0 ? 1 : 0; }
        public function find() { if ($this->table === 'plugin') return ['status' => 1]; return $this->table === 'addon_community_group_buy_member' ? ['group_id' => 1, 'promo_code_id' => 1] : null; }
        public function lock($value) { return $this; }
    }
}
namespace {
    function hook($name, $params)
    {
        if ($name !== 'client_discount_by_amount' || $params['scene'] !== 'host') {
            throw new \RuntimeException('unexpected discount context');
        }
        return [['status' => 200, 'data' => ['discount' => '5.00']]];
    }
    require __DIR__ . '/native_models.php';
    require dirname(__DIR__) . '/lib/Money.php';
    require dirname(__DIR__) . '/model/GroupBuyService.php';
    $class = new \ReflectionClass(\addon\community_group_buy\model\GroupBuyService::class);
    $issue = $class->getMethod('createNativePromoCode');
    if (PHP_VERSION_ID < 80100) $issue->setAccessible(true);
    foreach (['subsidy' => ['replace_price', '0.10', 1], 'normal' => ['percent', '5.00', 0]] as $mode => $expected) {
        $id = $issue->invoke(null, 'Gn1ABCdef', 7, $mode, ['id' => 1, 'price_rate_bps' => 9000,
            'subsidy_reference_price' => '100.00'], 11, time(), time() + 60);
        $coupon = \think\facade\Db::$issued;
        if ($id !== 71 || $coupon['target_client_id'] !== 11
            || \think\facade\Db::$relation !== ['addon_promo_code_id' => $id, 'product_id' => 7]) {
            throw new \RuntimeException('团券必须按官方返回的 ID 绑定到目标商品和客户');
        }
        if ([$coupon['type'], $coupon['value']->amount, $coupon['exclude_with_client_level']] !== $expected) {
            throw new \RuntimeException('固定价团必须排除等级叠加，普通团只补齐差额');
        }
    }
    $method = $class->getMethod('newCode');
    if (PHP_VERSION_ID < 80100) $method->setAccessible(true);
    foreach (['GBN' => 'Gn', 'GBS' => 'Gs'] as $prefix => $mode) {
        $seen = [];
        for ($i = 0; $i < 100; $i++) {
            $code = $method->invoke(null, $prefix);
            // Native PromoCodeValidate::checkCode() and the real goods-page input.
            if (strlen($code) !== 9 || !preg_match('/^[0-9A-Za-z]{9}$/D', $code)
                || !preg_match('/[0-9]/', $code) || !preg_match('/[a-z]/', $code)
                || !preg_match('/[A-Z]/', $code) || substr($code, 0, 2) !== $mode || isset($seen[$code])) {
                fwrite(STDERR, "FAIL: generated group coupon is not a unique native GUI code\n");
                exit(1);
            }
            $seen[$code] = true;
        }
        $candidate = null;
        foreach (array_keys($seen) as $generated) {
            if (preg_match('/[A-Za-z]/', substr($generated, 2))) {
                $candidate = $generated;
                break;
            }
        }
        if ($candidate === null) {
            fwrite(STDERR, "FAIL: no native-valid case variant could be selected\n");
            exit(1);
        }
        \think\facade\Db::$knownCode = $candidate;
        $result = \addon\community_group_buy\model\GroupBuyService::beforeOrderCreate([
            'param' => ['customfield' => ['promo_code' => $candidate]],
        ]);
        if (!is_array($result) || (int) ($result['status'] ?? 0) !== 400
            || strpos((string) ($result['msg'] ?? ''), '团购记录不存在') === false) {
            fwrite(STDERR, "FAIL: native order hook skipped a short group coupon\n");
            exit(1);
        }
        $noise = ['note' => $candidate, 'metadata' => ['promo_code' => $candidate]];
        $service = \addon\community_group_buy\model\GroupBuyService::class;
        foreach ([
            ['param' => ['customfield' => $noise]],
            ['cart' => [['description' => $candidate, 'config_options' => ['promo_code' => $candidate]]]],
        ] as $ordinary) {
            if ($service::beforeOrderCreate($ordinary) !== true) {
                throw new \RuntimeException('普通订单的备注、商品配置或报价码不能触发拼团核销');
            }
        }
        if ($service::afterOrderCreate(23, $noise) !== true) {
            throw new \RuntimeException('建单后仅核对原生用券字段');
        }
        $cartResult = $service::beforeOrderCreate(['cart' => [3 => ['customfield' => ['promo_code' => $candidate]]]]);
        if (($cartResult['msg'] ?? '') !== '团购记录不存在') {
            throw new \RuntimeException('购物车行级团码未识别');
        }
        try {
            $service::afterOrderCreate(23, ['host_customfield' => [['id' => 7, 'customfield' => ['promo_code' => $candidate]]]]);
            throw new \RuntimeException('漏掉原生产品行团码');
        } catch (\RuntimeException $e) {
            if ($e->getMessage() !== '团购权益只能用于新购订单') throw $e;
        }
        $variant = $candidate[0] . strtoupper($candidate[1]) . substr($candidate, 2);
        if (!preg_match('/[a-z]/', $variant)) {
            for ($i = 2; $i < strlen($variant); $i++) {
                if (ctype_upper($variant[$i])) {
                    $variant[$i] = strtolower($variant[$i]);
                    break;
                }
            }
        }
        if (!preg_match('/[A-Z]/', $variant) || !preg_match('/[a-z]/', $variant)
            || !preg_match('/[0-9]/', $variant) || strcasecmp($variant, $candidate) !== 0) {
            fwrite(STDERR, "FAIL: case variant is not accepted by the native code format\n");
            exit(1);
        }
        $variantResult = \addon\community_group_buy\model\GroupBuyService::beforeOrderCreate([
            'param' => ['customfield' => ['promo_code' => $variant]],
        ]);
        if (!is_array($variantResult) || (int) ($variantResult['status'] ?? 0) !== 400
            || strpos((string) ($variantResult['msg'] ?? ''), '团购记录不存在') === false) {
            fwrite(STDERR, "FAIL: native case-insensitive coupon lookup bypassed the group hook\n");
            exit(1);
        }
        $duplicateContext = \addon\community_group_buy\model\GroupBuyService::beforeOrderCreate([
            'param' => ['customfield' => ['promo_code' => $candidate]],
            'cart' => [['customfield' => ['promo_code' => $variant]]],
        ]);
        if (!is_array($duplicateContext) || strpos((string) ($duplicateContext['msg'] ?? ''), '团购记录不存在') === false) {
            fwrite(STDERR, "FAIL: same coupon in two cases was treated as two entitlements\n");
            exit(1);
        }
    }
    \think\facade\Db::$knownCode = '';
    $other = \addon\community_group_buy\model\GroupBuyService::beforeOrderCreate([
        'param' => ['customfield' => ['promo_code' => 'Gn1ABCdef']],
    ]);
    if ($other !== true) {
        fwrite(STDERR, "FAIL: unrelated native coupon was intercepted\n");
        exit(1);
    }
    echo "promo_code_gui_test: OK\n";
}
