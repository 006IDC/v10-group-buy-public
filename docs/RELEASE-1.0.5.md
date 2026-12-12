## 商品拼团 v1.0.5（正式版）

**[下载安装包 community_group_buy_1.0.5_v10_import.zip](https://github.com/006IDC/v10-group-buy-public/releases/download/v1.0.5/community_group_buy_1.0.5_v10_import.zip)** · [安装说明](https://github.com/006IDC/v10-group-buy-public/blob/v1.0.5/docs/INSTALLATION.md) · [兼容范围](https://github.com/006IDC/v10-group-buy-public/blob/v1.0.5/docs/COMPATIBILITY.md)

先启用官方优惠码基础版 PromoCode 4.2.3。

将安装 ZIP 的内容解压到 V10 根目录下的 `public/plugins/`，保留包内的 `addon/` 目录。进入后台「应用列表」安装并确认已启用。

入口文件应为 `public/plugins/addon/community_group_buy/CommunityGroupBuy.php`。

安装包现已包含 `addon/` 目录。请勿再解压到 `public/plugins/addon/`。

同一插件从 1.0.4 升级时，先备份原目录和数据库，按上面的目录覆盖本插件文件，在后台选择「本地升级」，核对版本和原配置。不要卸载重装或替换整个分类目录。

已在 V10 10.7.5 隔离环境验证新装、启停和从 v1.0.4 本地升级。用附件 `SHA256SUMS.txt` 核对安装 ZIP。GitHub 自动生成的 Source code 仅供查看源码。
