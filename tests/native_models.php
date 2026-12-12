<?php
// Lightweight stand-ins for the standalone tests. The native suite loads V10 itself.
namespace think\db {
    class Raw
    {
        public $amount;
        public function __construct($sql, $values)
        {
            if ($sql !== '?' || !is_string($values[0])) throw new \RuntimeException('券面额须绑定十进制字符串');
            $this->amount = $values[0];
        }
    }
}
namespace app\admin\model {
    class PluginModel
    {
        public function checkPlugin($name, $module = 'gateway')
        {
            return $name === 'PromoCode' && $module === 'addon' && \think\facade\Db::$enabled;
        }
    }
}
namespace app\common\model {
    class OrderModel
    {
        public static function where($field, $value)
        {
            return \think\facade\Db::name('order')->where($field, $value);
        }
    }
}
namespace addon\promo_code\model {
    use think\facade\Db;

    class PromoCodeModel
    {
        public static function getTableFields() { return Db::$hasTargetColumn ? ['id', 'target_client_id'] : ['id']; }
        public static function where($field, $value)
        {
            return Db::name('addon_promo_code')->where($field, $value);
        }
        public static function create($data)
        {
            Db::$issued = $data;
            return (object) ['id' => 71];
        }
    }

    class PromoCodeProductModel
    {
        public static function create($data) { Db::$relation = $data; }
    }

    class PromoCodeLogModel
    {
        public static function where($field, $value)
        {
            return Db::name('addon_promo_code_log')->where($field, $value);
        }
    }
}
