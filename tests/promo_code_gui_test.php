<?php
namespace think\facade {
    class Db
    {
        public static $knownCode = '';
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
        public function find() { return $this->table === 'addon_community_group_buy_member' ? ['group_id' => 1, 'promo_code_id' => 1] : null; }
        public function lock($value) { return $this; }
    }
}
namespace {
    require dirname(__DIR__) . '/model/GroupBuyService.php';
    $class = new \ReflectionClass(\addon\community_group_buy\model\GroupBuyService::class);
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
