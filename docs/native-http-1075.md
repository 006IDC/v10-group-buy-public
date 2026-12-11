# V10 10.7.5 原生 HTTP/MySQL 验收

`tests/native_http.php` 仅面向本任务隔离站：安装根固定为 `/dev/shm/006idc-public-v10-remediation-20261210/10.7.5`，HTTP 固定 `127.0.0.1:18995`，MySQL 固定 `127.0.0.1:18996/v10_public_fixture`。脚本会在检查这些地址后才操作；JWT 与数据库账号仅从环境变量读取，不回显。不会连接生产、外部支付或外部邮件。测试数据库内的团、券与订单会保留以便核对。

## 准备

1. 隔离站安装并启用本候选及官方 PromoCode 插件。后台 `PUT /{DIR_ADMIN}/v1/community_group_buy/settings`，JSON `{"normal_product_ids":[3],"subsidy_product_ids":[],"subsidy_enabled":0,"subsidy_budget":"0.00","subsidy_lifetime_limit":1,"group_expire_minutes":60,"claim_expire_minutes":60}`，随后用 `GET` 同前缀的 `/settings` 回读。
2. 使用 V10 原生客户登录入口取得三个不同合成客户的 JWT。不要把 JWT 写进仓库、报告或聊天。
3. 仅在本任务受控执行端设置 `ROOT`、`GROUP_TEST_DSN`（必须是 `mysql:host=127.0.0.1;port=18996;dbname=v10_public_fixture;charset=utf8mb4`）、`GROUP_TEST_DB_USER`、`GROUP_TEST_DB_PASSWORD`、可选 `GROUP_TEST_DB_PREFIX`，及 `GROUP_TEST_CLIENT_ID_1/2/3`、`GROUP_TEST_CLIENT_JWT_1/2/3`。

运行 `php tests/native_http.php --prepare`。脚本先只读核对一小时内由客户 1 发起的商品 3 普通团；恰有一个就续用它，无团才创建。若有多个候选，先只读核清并设置 `GROUP_TEST_GROUP_ID` 指向本次团。脚本按原生 `RejectRepeatRequest` 的同 IP、同 URL、同参数 3 秒限制安排参团间隔，已有成员不会再次参团。随后从 MySQL 核团已成功、三名成员各有一张一次性官方券、`target_client_id` 精确归属、券只绑定商品 3。重复参团诊断只输出 API 状态与提示、`data` 字段名，以及前后成员/官方券的数量和业务 ID；请求返回不符合既有成员分支时先看诊断，不改运行包。JWT 和券码均不输出。遇到 HTTP 返回不明时，先查团与成员再续跑，不直接新建团。

验证本轮新发的可在原生商品页输入的券时，须用**新团和新成员**，设置 `GROUP_TEST_REQUIRE_GUI_CODE=1` 再执行 `--prepare`；脚本检查每张券恰好 9 位纯字母数字且具备大写、小写和数字。旧团仍持原长码，不能用此选项要求旧码自动变化。最终还须由本人在原生商品页实际输入并结算，不能只用 API 全长码代替页面验收。

## 原生订单与撤单

从 `--prepare` 返回的两个成员券 ID，在受控数据库只读查询对应 `addon_promo_code.code`，由对应客户通过 V10 **原生报价与新购下单 API** 使用券创建两笔尚未付款订单。必须形成 `order.type='new'`、对应客户的 `order.client_id`、一条 `order_item.type='host'` 且 `product_id=3`，以及每张券一条 `addon_promo_code_log` 的 `addon_promo_code_id/order_id` 记录。若商品 3 缺必填周期或配置选项，先回读其原生商品配置并按官方 API 补齐；不造 `ProductModel` 或宣称替身订单是原生链路。

设置 `GROUP_TEST_GROUP_ID`、`GROUP_TEST_ACTIVE_MEMBER_ID`、`GROUP_TEST_DISABLED_MEMBER_ID`、`GROUP_TEST_ACTIVE_ORDER_ID`、`GROUP_TEST_DISABLED_ORDER_ID`，以及 `GROUP_TEST_ADMIN_JWT`（可选 `GROUP_TEST_ADMIN_PREFIX`，默认 `admin`），运行 `php tests/native_http.php --release`。脚本先核原生优惠码占用日志、订单和 host 明细；若下单后的插件 Hook 尚未锁定成员，则调用安装实例真实 `GroupBuyService::afterOrderCreate` 完成一致性校验。随后通过官方 `PUT /{DIR_ADMIN}/v1/promo_code/status` 停用第二张券，再两次调用实际插件 `releaseOrder` 撤销每笔未付订单的券占用，核有效券仍启用、管理员停用券仍停用、成员回到可领取状态且无重复占用。脚本调用的是实际 V10 数据库和插件模型；此阶段若原生下单条件缺失会明确失败，不会静默跳过。

原生订单取消 HTTP 入口因商品类型和当前实例配置可能不同，脚本以实际 `releaseOrder` 入口验撤单逻辑。若之后取得当前商品 3 的原生取消订单 API，应另走该入口核 Hook 触发，不将本脚本的直接服务调用称作取消 API 验收。

后续已在同一隔离站另走原生本人 `DELETE /console/v1/order/:id` 验证完整取消路径：团 #2 的订单 #22、#23 取消后，两名成员均回到 `issued`，正常券保留启用、管理员停用券保留停用，占用日志清零。最终候选又以订单 #26、#30 重验本人取消及重复取消：首次取消释放占用，重复请求由原生接口拒绝且状态不变。`--release` 本身仍是直接服务入口测试，不能把它的输出单独当作 HTTP 撤单证据；完整 HTTP 事实见 [本轮整改记录](remediation-20261210.md)。
