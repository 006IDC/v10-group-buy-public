<?php
// Execute the plugin's upgrade path without a running V10 instance.
namespace app\common\lib { class Plugin {} }
namespace addon\promo_code\model {
    class PromoCodeModel { public static function getTableFields() { return ['target_client_id']; } }
}
namespace addon\community_group_buy\model {
    class GroupBuyService { public static function assertPromoCodeEnabled() {} }
}
namespace think\facade {
    class Db
    {
        public static $tables;
        private $table;
        private $filters = [];

        public static function execute($sql)
        {
            if (strpos(ltrim($sql), 'CREATE TABLE IF NOT EXISTS') !== 0) {
                throw new \RuntimeException('Unexpected schema write');
            }
        }
        public static function query($sql, $args) { return [['total' => 1]]; }
        public static function name($table)
        {
            $query = new self();
            $query->table = $table;
            return $query;
        }
        public function where($key, $value) { return $this->whereIn($key, [$value]); }
        public function whereIn($key, $values) { $this->filters[$key] = $values; return $this; }
        public function order($key, $order) { return $this; }
        public function select() { return $this; }
        public function toArray() { return array_values($this->matching()); }
        private function matching()
        {
            return array_filter(self::$tables[$this->table], function ($row) {
                foreach ($this->filters as $key => $values) {
                    if (!in_array($row[$key], $values, true)) return false;
                }
                return true;
            });
        }
        public function find() { $rows = $this->toArray(); return reset($rows); }
        public function value($key) { return $this->find()[$key]; }
        public function count() { return count($this->toArray()); }
        public function insert($row)
        {
            $row['id'] = count(self::$tables[$this->table]) + 100;
            self::$tables[$this->table][] = $row;
        }
        public function update($data)
        {
            foreach ($this->matching() as $key => $row) {
                self::$tables[$this->table][$key] = array_replace($row, $data);
            }
        }
    }
}
namespace {
    use think\facade\Db;
    require __DIR__ . '/../CommunityGroupBuy.php';
    function config($key) { return 'test_'; }

    $addon = new \addon\community_group_buy\CommunityGroupBuy();
    $owner = ['module' => 'addon', 'plugin' => 'CommunityGroupBuy'];
    $admin = 'nav_plugin_addon_community_group_buy';
    $home = $admin . '_clientarea';
    $neighbor = ['id' => 2, 'module' => 'addon', 'plugin' => 'Other', 'name' => 'minute_cron', 'status' => 0];
    $failures = [];
    foreach ([0, 1] as $enabled) {
        $plugin = ['id' => 7, 'module' => 'addon', 'name' => 'CommunityGroupBuy',
            'status' => $enabled, 'config' => '{"custom":42}'];
        Db::$tables = [
            'plugin' => [$plugin],
            'plugin_hook' => [$owner + ['id' => 1, 'name' => 'minute_cron', 'status' => 1 - $enabled], $neighbor],
            'nav' => [
                $owner + ['id' => 11, 'type' => 'admin', 'name' => $admin],
                $owner + ['id' => 12, 'type' => 'home', 'name' => $home],
            ],
            'menu' => [
                ['id' => 31, 'nav_id' => 11, 'type' => 'admin', 'name' => '运营中心'],
                ['id' => 32, 'nav_id' => 12, 'type' => 'home', 'name' => '限时团购', 'icon' => 'custom'],
                ['id' => 33, 'nav_id' => 11, 'type' => 'admin', 'name' => $admin],
            ],
            'clientarea_auth' => [$owner + ['id' => 1, 'title' => 'clientarea_auth_community_group_buy_access']],
            'clientarea_auth_rule' => [],
            'clientarea_auth_rule_link' => [],
        ];
        foreach (['share', 'memberships'] as $i => $action) {
            Db::$tables['clientarea_auth_rule'][] = ['id' => $i + 1,
                'name' => 'addon\\community_group_buy\\controller\\clientarea\\IndexController::' . $action];
            Db::$tables['clientarea_auth_rule_link'][] = ['clientarea_auth_rule_id' => $i + 1, 'clientarea_auth_id' => 1];
        }
        for ($pass = 0; $pass < 2; $pass++) {
            if ($addon->upgrade() !== true) throw new RuntimeException('Upgrade failed');
            $hooks = Db::name('plugin_hook')->where('plugin', 'CommunityGroupBuy')->toArray();
            if (count(array_unique(array_column($hooks, 'name'))) !== 7 || count($hooks) !== 7
                || array_unique(array_column($hooks, 'status')) !== [$enabled]) $failures[] = 'hook status';
            if (Db::$tables['plugin'] !== [$plugin] || Db::$tables['plugin_hook'][1] !== $neighbor) $failures[] = 'neighbor/config';
            $menus = Db::$tables['menu'];
            if ($menus[0]['name'] !== '运营中心' || $menus[1]['name'] !== '限时团购'
                || $menus[1]['icon'] !== 'custom') $failures[] = 'custom menu';
            if ($menus[2]['name'] !== '商品拼团' || $menus[1]['url'] !== 'plugin/7/index.htm') $failures[] = 'navigation repair';
        }
    }
    if ($failures) throw new RuntimeException(implode(', ', array_unique($failures)));
    echo "PASS disabled and enabled upgrades, hook repair, neighbor, menus and config\n";
}
