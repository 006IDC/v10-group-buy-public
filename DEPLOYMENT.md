# 拼团：安装与使用

# 拼团 1.0.4：安装与功能范围

目标目录：`public/plugins/addon/community_group_buy`。将安装ZIP解压到空目录，按顶层结构放置插件，再从原生插件管理安装、启用并分配权限；数字菜单ID使用本机原生导航。升级须先保存源码和数据库恢复物，再走原生本地升级，核旧业务，不用卸载重装代替升级。

请先启用 V10 10.7.5 配套的官方优惠码基础版 PromoCode 4.2.3。新版沿用原有两张拼团表，保留已发券和成员关联。旧 36 位码不自动迁移。

本轮基线为指定V10 10.7.5；官方默认PC主题可自适应为手机H5，无需单独mobile主题。具体业务验收见[兼容范围](docs/COMPATIBILITY.md)。本版在启用 ONLY_FULL_GROUP_BY 和 STRICT_TRANS_TABLES 的 MariaDB 10.11.20 上验证；包不会修改目标MySQL设置。目标站的依赖与原生设置须另核，不能把该原包结果外推其他构建或主题。

从 1.0.3 升级时，请先备份插件目录和数据库，再替换文件并执行本地升级。已用旧版团券验证升级后的下单与取消返还。

## 下载与升级

已发布1.0.4安装包：[community_group_buy_1.0.4_v10_import.zip](https://github.com/006IDC/v10-group-buy-public/releases/download/v1.0.4/community_group_buy_1.0.4_v10_import.zip)。SHA256 `5c678fd2e77405bd0e959286d2e8dc9f48f0b785d3c3c485a739abfcddf5a5bd`，按随Release的校验文件核对；不要用GitHub自动生成的源码压缩包安装。

同一公开系列旧版使用原生本地升级并核旧业务，先备份，不用卸载重装代替升级；其他旧身份、整合版和不同账本不自动迁移，不能直接覆盖。

具体兼容范围见[COMPATIBILITY](docs/COMPATIBILITY.md)。
