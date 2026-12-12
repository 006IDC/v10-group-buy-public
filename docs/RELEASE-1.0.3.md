# 商品拼团 v1.0.3

[下载 community_group_buy_1.0.3_v10_import.zip](https://github.com/006IDC/v10-group-buy-public/releases/download/v1.0.3/community_group_buy_1.0.3_v10_import.zip) · [安装说明](https://github.com/006IDC/v10-group-buy-public/blob/v1.0.3/docs/INSTALLATION.md) · [兼容范围](https://github.com/006IDC/v10-group-buy-public/blob/v1.0.3/docs/COMPATIBILITY.md)

修复插件执行顺序导致的重复优惠和固定价团叠加等级折扣的问题。仅识别实际用券字段，使用官方核销结果核对订单，不改插件排序或支付状态。

## 安装与升级

下载上面的插件 ZIP，跳过 GitHub 自动生成的 Source code。将插件目录放在 `public/plugins/addon/community_group_buy/`，在原生管理页安装并启用，按需分配权限。先启用官方 PromoCode 4.2.3。普通团取现有优惠价与团价中的较低值，0.10 元团使用独享固定价。

从 1.0.2 升级时，先备份原目录和数据库，再替换文件并执行原生本地升级。升级无需卸载。历史数据不会自动补发或重算。

## 本版验证

在 V10 10.7.5、PHP 7.4.34、MySQL 5.7.44 隔离环境完成安装、升级、启停、卸载重装和入口检查。直购和购物车两种执行顺序共验证 36 笔订单，含等级、零元和补贴组合。缺少核销、漏绑权益和额外调价共 6 个反例均回滚，另核 4 次取消返券。拼团依赖配套优惠码表。单主机首付只在核销、归属和金额核对通过后同步。未迁移历史券或改写已结订单。 其他宿主构建及第三方主题需单独验证。

SHA-256 `23f8b7c4ade04c28dcf082038c0c0db4d40a45f7e822640ed8325ee4084a9fbb`
