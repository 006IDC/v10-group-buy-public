# 拼团：安装与使用

# 拼团 1.0.3：安装与功能范围

目标目录：`public/plugins/addon/community_group_buy`。将安装ZIP解压到空目录，按顶层结构放置插件，再从原生插件管理安装、启用并分配权限；数字菜单ID使用本机原生导航。升级须先保存源码和数据库恢复物，再走原生本地升级，核旧业务，不用卸载重装代替升级。

需启用指定10.7.5配套PromoCode4.2.3。旧36位码不自动迁移，先只读列清单，历史写入另授权。仍有明确的官方券私表与后置订单Hook兼容依赖，升级依赖须重验。

本轮基线为指定V10 10.7.5；官方默认PC主题可自适应为手机H5，无需单独mobile主题。具体业务验收见[兼容范围](docs/COMPATIBILITY.md)。本版在启用 ONLY_FULL_GROUP_BY 和 STRICT_TRANS_TABLES 的 MySQL 5.7.44 上验证；包不会修改目标MySQL设置。目标站的依赖与原生设置须另核，不能把该原包结果外推其他构建或主题。

1.0.3 已用最终同一安装包完成原生升级、非空数据保留、启停与卸载重装；真实渠道结果与具体部署需单独核实。历史只读检查先按准确实例授权，不自动补账、补发、迁码或重放付款。本插件安装包不修改宿主文件。

## 下载与升级

已发布1.0.3安装包：[community_group_buy_1.0.3_v10_import.zip](https://github.com/006IDC/v10-group-buy-public/releases/download/v1.0.3/community_group_buy_1.0.3_v10_import.zip)。SHA256 `23f8b7c4ade04c28dcf082038c0c0db4d40a45f7e822640ed8325ee4084a9fbb`，按随Release的校验文件核对；不要用GitHub自动生成的源码压缩包安装。

同一公开系列旧版使用原生本地升级并核旧业务，先备份，不用卸载重装代替升级；其他旧身份、整合版和不同账本不自动迁移，不能直接覆盖。

具体兼容范围见[COMPATIBILITY](docs/COMPATIBILITY.md)。
