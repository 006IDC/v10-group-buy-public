# V10 商品拼团插件（开源版）

**[下载安装包 community_group_buy_1.0.7_v10_import.zip](https://github.com/006IDC/v10-group-buy-public/releases/download/v1.0.7/community_group_buy_1.0.7_v10_import.zip)** · [v1.0.7 正式版](https://github.com/006IDC/v10-group-buy-public/releases/tag/v1.0.7) · [安装说明](docs/INSTALLATION.md) · [兼容范围](docs/COMPATIBILITY.md) · [版本说明](docs/RELEASE-1.0.7.md)

将安装 ZIP 的内容解压到 V10 根目录下的 `public/plugins/`，保留包内的 `addon/` 目录。进入后台「应用列表」安装并确认已启用。请跳过 GitHub 自动生成的 Source code。

入口文件应为 `public/plugins/addon/community_group_buy/CommunityGroupBuy.php`。先启用官方优惠码基础版 PromoCode 4.2.3。

后台列表按实际总数分页，团广场和我的权益支持加载更多。过期结算交给 V10 的 minute_cron，参团时仍校验期限。升级后检查会员端权益查询权限。

支持指定10.7.5原包；官方默认 PC 主题同时提供响应式手机 H5。具体已验业务见兼容范围，10.4.6、独立 mobile 与第三方主题未验。同公开旧版走原生本地升级，不用卸载重装代替。


适用于 ZJMF-CBAP V10 的商品拼团 Addon，支持 3、5、10 人团及独立可控的 0.1 元获客补贴模式。

[使用文档](docs/repository-guide.md) · [部署说明](DEPLOYMENT.md) · [版本下载](https://github.com/006IDC/v10-group-buy-public/releases) · [更新记录](CHANGELOG.md)



## 主要功能

- 商品白名单与用户自助开团：3 人 9 折、5 人 8 折、10 人 7 折。
- 邀请链接、二维码及宣传图，不绕过登录和参团校验。
- 本人、指定商品、仅新购的一次性官方优惠权益。
- 0.1 元模式的独立白名单、预算与终身次数限制。

## 安装与升级

适用于 V10 10.7.5 和官方 PromoCode 4.2.3，需要 BCMath 和 Mbstring。1.0.4 复用官方优惠码与订单模型，已发券保持有效，无需新增表或迁移券码。

1. 从 [v1.0.7 Release](https://github.com/006IDC/v10-group-buy-public/releases/tag/v1.0.7) 下载安装ZIP并核对摘要。解压到 `public/plugins/` 后在后台「应用列表」安装并启用。
2. 保持 `CommunityGroupBuy / community_group_buy` 身份；升级前备份数据库与插件目录，不用卸载重装代替常规升级。详细步骤见[部署说明](DEPLOYMENT.md)和[使用文档](docs/repository-guide.md)。

> 其他 V10 10.x 小版本上线前须隔离回归。0.1 元模式是预算补贴，默认关闭，不是保本承诺。

<details>
<summary>从源码开发构建</summary>

安装包内的插件目录固定为 `community_group_buy`；源码仓目录可使用克隆时的默认名称，仓库技术名与插件安装身份分别维护：

```bash
git clone https://github.com/006IDC/v10-group-buy-public.git community_group_buy
cd community_group_buy
```

</details>

## 版本与兼容性

本版的安装与升级见[版本说明](docs/RELEASE-1.0.7.md)。此前的订单验证见[1.0.4 记录](docs/RELEASE-1.0.4.md)。

## 许可证与维护

由[零零陆云计算（006IDC）](https://github.com/006IDC)独立维护。原创代码采用 [MIT License](LICENSE)。V10、官方优惠码插件与宿主二维码组件不在本仓授权范围，见[第三方声明](THIRD_PARTY_NOTICES.md)。
