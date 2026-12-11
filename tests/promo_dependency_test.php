<?php

namespace app\common\lib {
    class Plugin {}
}

namespace think\facade {
    class Db
    {
        public static $enabled = false;
        public static $hasTargetColumn = false;

        public static function name($table)
        {
            return new PromoDependencyQuery($table);
        }

        public static function query($sql, $params = [])
        {
            if (strpos($sql, 'information_schema.COLUMNS') === false
                || ($params[0] ?? '') !== 'idcsmart_addon_promo_code'
                || ($params[1] ?? '') !== 'target_client_id') {
                throw new \RuntimeException('意外的前置依赖查询');
            }
            return [['n' => self::$hasTargetColumn ? 1 : 0]];
        }
    }

    class PromoDependencyQuery
    {
        private $table;
        public function __construct($table) { $this->table = $table; }
        public function where($column, $value) { return $this; }
        public function find() { return $this->table === 'plugin' && Db::$enabled ? ['status' => 1] : null; }
        public function getTable() { return 'idcsmart_' . $this->table; }
    }
}

namespace {
    use addon\community_group_buy\CommunityGroupBuy;
    use addon\community_group_buy\model\GroupBuyService;
    use think\facade\Db;

    require dirname(__DIR__) . '/CommunityGroupBuy.php';
    require dirname(__DIR__) . '/model/GroupBuyService.php';

    function expectDependencyFailure($action, $message)
    {
        try { $action(); }
        catch (\DomainException $e) {
            if (strpos($e->getMessage(), $message) !== false) return;
            throw new \RuntimeException('错误提示不明确: ' . $e->getMessage());
        }
        catch (\RuntimeException $e) {
            if (strpos($e->getMessage(), $message) !== false) return;
            throw $e;
        }
        throw new \RuntimeException('应当拒绝缺失的官方优惠码能力');
    }

    $plugin = new CommunityGroupBuy();
    $checkInstall = (new \ReflectionClass($plugin))->getMethod('assertPromoCodeDependency');
    if (PHP_VERSION_ID < 80100) $checkInstall->setAccessible(true);
    $install = function () use ($plugin, $checkInstall) { $checkInstall->invoke($plugin); };

    Db::$enabled = false;
    Db::$hasTargetColumn = true;
    expectDependencyFailure($install, '请先安装并启用');
    expectDependencyFailure(function () { GroupBuyService::assertPromoCodeEnabled(); }, '请先安装并启用');

    Db::$enabled = true;
    Db::$hasTargetColumn = false;
    expectDependencyFailure($install, 'target_client_id');

    Db::$enabled = true;
    Db::$hasTargetColumn = true;
    $install();
    GroupBuyService::assertPromoCodeEnabled();
    echo "promo_dependency_test: OK\n";
}
