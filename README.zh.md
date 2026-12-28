# 斯里兰卡话费充值 API：TIMI 对接示例

[English](README.md) | 中文

这里是 [TIMI](https://timi.lk/zh) 代理商 API 的 PHP、Python 和 Node.js 示例，可以直接运行。通过这个 API，可以给斯里兰卡 **Dialog、Mobitel、Hutch、Airtel** 的预付费号码充话费和流量套餐。

- **完整 API 文档：** https://timi.lk/zh/developers
- **注册代理商账户：** https://timi.lk/zh

以 timi.lk 上的文档为准。如果这里的内容和文档不一致，请按文档对接。目前不支持后付费账单缴费。

## 在沙盒里试用

沙盒不会真的充值，也不会扣你的真实余额。

1. 在 [timi.lk](https://timi.lk/zh) 注册。
2. 在**开发者 → API 设置 → 沙盒**里创建沙盒凭证，沙盒 Key 以 `tk_test_` 开头。
3. 设置环境变量：

   ```bash
   export TIMI_API_KEY="tk_test_..."
   export TIMI_API_SECRET="..."
   ```

4. 运行任意一个示例，不需要安装其他包：

   ```bash
   php php/topup.php             # PHP 8+，需要 curl 扩展
   python python/topup.py        # Python 3.8+
   node node/topup.mjs           # Node.js 18+
   ```

示例会显示余额，给测试号码下一单流量套餐，然后查询到订单完成为止。

正式使用时，换成正式 Key（`tk_live_...`），并把 `TIMI_PREFIX` 设为空值。**正式订单会真的充值，并从钱包扣款。**

## 避免重复充值

- 每笔充值使用一个唯一的 `client_order_id`，发送请求前先保存好。
- 请求超时后，用**同一个** `client_order_id` 重试，会返回原订单，不会重复扣款。
- `"code": "OK"` 只表示订单已受理，不代表充值成功。请等到 `SUCCESS` 或 `FAILED`。
- 同一个回调可能收到多次，每个订单只处理一次。

## 保护好密钥

API Secret 只能放在你的服务器上，不要写进手机应用、网页代码或公开仓库。建议在 API 设置里把服务器 IP 加入白名单。

## 许可

示例代码采用 [MIT 许可证](LICENSE)。
