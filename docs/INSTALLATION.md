# 商品拼团 v1.0.7 安装与升级

[下载 community_group_buy_1.0.7_v10_import.zip](https://github.com/006IDC/v10-group-buy-public/releases/download/v1.0.7/community_group_buy_1.0.7_v10_import.zip) · 正式版。可用 Release 附件 `SHA256SUMS.txt` 核对摘要。不要下载 Source code。

先启用官方优惠码基础版 PromoCode 4.2.3。

将安装 ZIP 的内容解压到 V10 根目录下的 `public/plugins/`，保留包内的 `addon/` 目录。进入后台「应用列表」安装并确认已启用。

入口文件应为 `public/plugins/addon/community_group_buy/CommunityGroupBuy.php`。

同一插件从 1.0.6 升级时，先备份原目录和数据库，按上面的目录覆盖本插件文件，在后台选择「本地升级」，核对版本、启停状态、原配置和自定义菜单名称。不要卸载重装或替换整个分类目录。

目标目录：`public/plugins/addon/community_group_buy`。安装后分配权限；数字菜单ID使用本机原生导航。升级须先保存源码和数据库恢复物，再走原生本地升级，核旧业务，不用卸载重装代替升级。

请先启用 V10 10.7.5 配套的官方优惠码基础版 PromoCode 4.2.3。新版沿用原有两张拼团表，保留已发券和成员关联。旧 36 位码不自动迁移。

本轮基线为指定 V10 10.7.5；官方默认 PC 主题可自适应为手机 H5，无需单独 mobile 主题。具体业务验收见兼容范围。本版在启用 ONLY_FULL_GROUP_BY 和 STRICT_TRANS_TABLES 的 MariaDB 10.11.20 上验证；包不会修改目标MySQL设置。目标站的依赖与原生设置须另核，不能把该原包结果外推其他构建或主题。



## 首次配置与核对

1. 在原生后台确认官方 PromoCode 4.2.3 已安装启用，再从应用管理安装、启用 `CommunityGroupBuy`。进入拼团后台，为有操作权的管理员分配原生权限。
2. 打开「商品白名单与风控」，输入商品名称或准确 ID 搜索并勾选可售的付费商品，保存后重开页面核对选择。多于 500 个商品时，较旧商品须用搜索查找；已选旧商品仍显示在默认列表。
3. 客户从会员中心拼团入口开团、邀请参团，成团后到原生商品购买页使用本人券。0.1 元补贴模式默认关闭；启用前另设基础款白名单、总预算和次数上限。

仅普通 3/5/10 人团无需开启补贴。管理员停用的官方券不随撤单恢复；旧 36 位码需按历史处理说明单独核对。
