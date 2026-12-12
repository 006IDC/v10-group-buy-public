<?php

namespace think\facade {
    class Db
    {
        public static $rows = [];

        public static function transaction($callback)
        {
            return $callback();
        }

        public static function name($table)
        {
            return new Query($table);
        }
    }

    class Query
    {
        private $table;
        private $conditions = [];

        public function __construct($table)
        {
            $this->table = $table;
        }

        public function where($column, $value)
        {
            $this->conditions[$column] = $value;
            return $this;
        }

        public function lock($enabled)
        {
            return $this;
        }

        private function matches($row)
        {
            foreach ($this->conditions as $column => $value) {
                if (!isset($row[$column]) || (string) $row[$column] !== (string) $value) {
                    return false;
                }
            }
            return true;
        }

        public function find()
        {
            foreach (Db::$rows[$this->table] ?? [] as $row) {
                if ($this->matches($row)) {
                    return $row;
                }
            }
            return null;
        }

        public function delete()
        {
            Db::$rows[$this->table] = array_values(array_filter(
                Db::$rows[$this->table] ?? [],
                function ($row) { return !$this->matches($row); }
            ));
        }

        public function count()
        {
            return count(array_filter(Db::$rows[$this->table] ?? [],
                function ($row) { return $this->matches($row); }));
        }

        public function update($values)
        {
            foreach (Db::$rows[$this->table] as &$row) {
                if ($this->matches($row)) {
                    $row = array_merge($row, $values);
                }
            }
        }
    }
}

namespace {
    use addon\community_group_buy\model\GroupBuyService;
    use think\facade\Db;

    require __DIR__ . '/native_models.php';
    require dirname(__DIR__) . '/lib/Money.php';
    require dirname(__DIR__) . '/model/GroupBuyService.php';

    function active_log()
    {
    }

    function releaseFixture($status, $expireTime = null)
    {
        $expireTime = $expireTime === null ? time() + 3600 : $expireTime;
        Db::$rows = [
            'addon_community_group_buy_member' => [[
                'id' => 5, 'order_id' => 42, 'group_id' => 3, 'client_id' => 7,
                'status' => 'locked', 'promo_code_id' => 9,
                'expire_time' => $expireTime, 'reserved_loss' => '0.00',
            ]],
            'order' => [['id' => 42, 'status' => 'Cancelled']],
            'addon_promo_code_log' => [[
                'addon_promo_code_id' => 9, 'order_id' => 42, 'client_id' => 7,
            ]],
            'addon_promo_code' => [['id' => 9, 'status' => $status, 'used' => 1]],
        ];
    }

    releaseFixture(0);
    GroupBuyService::releaseOrder(42, 'cancel');
    if (Db::$rows['addon_promo_code'][0]['status'] !== 0
        || Db::$rows['addon_promo_code'][0]['used'] !== 0
        || Db::$rows['addon_community_group_buy_member'][0]['status'] !== 'issued') {
        fwrite(STDERR, "FAIL: 管理员停用的券在撤单后不得重启，团员占用应释放\n");
        exit(1);
    }

    releaseFixture(1);
    GroupBuyService::releaseOrder(42, 'cancel');
    if (Db::$rows['addon_promo_code'][0]['status'] !== 1
        || Db::$rows['addon_promo_code'][0]['used'] !== 0) {
        fwrite(STDERR, "FAIL: 正常券撤单后仍应可用且用量归零\n");
        exit(1);
    }

    releaseFixture(1);
    $other = [
        ['addon_promo_code_id' => 9, 'order_id' => 43, 'client_id' => 7],
        ['addon_promo_code_id' => 9, 'order_id' => 42, 'client_id' => 8],
        ['addon_promo_code_id' => 10, 'order_id' => 42, 'client_id' => 7],
    ];
    Db::$rows['addon_promo_code_log'] = array_merge(Db::$rows['addon_promo_code_log'], $other);
    GroupBuyService::releaseOrder(42, 'cancel');
    GroupBuyService::releaseOrder(42, 'delete');
    if (Db::$rows['addon_promo_code_log'] !== $other || Db::$rows['addon_promo_code'][0]['used'] !== 2) {
        throw new \RuntimeException('撤单只能释放本客户、本券、本订单的核销');
    }

    releaseFixture(1, time() - 1);
    GroupBuyService::releaseOrder(42, 'cancel');
    if (Db::$rows['addon_promo_code'][0]['status'] !== 1
        || Db::$rows['addon_community_group_buy_member'][0]['status'] !== 'expired') {
        fwrite(STDERR, "FAIL: 到期由原生券 end_time 管理，拼团撤单不得改官方启停状态\n");
        exit(1);
    }

    fwrite(STDOUT, "release_order_test: OK\n");
}
