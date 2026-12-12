# 商品拼团 v1.0.4

[下载安装包 community_group_buy_1.0.4_v10_import.zip](https://github.com/006IDC/v10-group-buy-public/releases/download/v1.0.4/community_group_buy_1.0.4_v10_import.zip) · [安装说明](https://github.com/006IDC/v10-group-buy-public/blob/v1.0.4/docs/INSTALLATION.md) · [兼容范围](https://github.com/006IDC/v10-group-buy-public/blob/v1.0.4/docs/COMPATIBILITY.md)

改用 V10 原生插件检查、优惠码和订单模型。取消订单按券、订单和客户返还使用次数，保留管理员停用状态。无需新建表或迁移旧券。

## 安装与升级

先启用 V10 10.7.5 配套的 PromoCode 4.2.3。下载上面的插件 ZIP，解压后将 `community_group_buy` 目录放到 `public/plugins/addon/`，在应用管理中安装并启用。GitHub 自动生成的 Source code 用于开发。

从 1.0.3 升级时，先备份插件目录和数据库，再替换文件并执行原生本地升级，无需卸载。普通团保留更低会员价，0.10 元固定价团继续独享。

## 验证

三人普通团和十人固定价团共 13 张券，逐一用官方接口核对客户和商品。直购和购物车在两种插件执行顺序下完成 36 笔订单，6 个异常场景回滚，4 次撤单返券。另从 1.0.3 升级，原团券可下单和取消返还。

SHA-256 `5c678fd2e77405bd0e959286d2e8dc9f48f0b785d3c3c485a739abfcddf5a5bd`
