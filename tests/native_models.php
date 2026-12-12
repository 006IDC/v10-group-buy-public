<?php
// Lightweight stand-ins for the standalone tests. The native suite loads V10 itself.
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
        public function getTable() { return 'idcsmart_addon_promo_code'; }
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
