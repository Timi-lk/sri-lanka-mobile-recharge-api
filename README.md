# Sri Lanka Mobile Recharge API: examples for TIMI

English | [中文](README.zh.md)

Working PHP, Python and Node.js examples for the [TIMI](https://timi.lk) reseller API. The API tops up prepaid **Dialog, Mobitel, Hutch and Airtel** numbers in Sri Lanka with airtime (reload) and data bundles.

- **Full API reference:** https://timi.lk/developers
- **Open a reseller account:** https://timi.lk

The reference on timi.lk is always the current version. If this repository and the reference differ, follow the reference.

## What you can do

| Task | Endpoint |
| --- | --- |
| Check your wallet balance | `GET /api/v1/balance` |
| List products and your prices | `GET /api/v1/products` |
| Send a top-up | `POST /api/v1/orders` |
| Check a top-up | `GET /api/v1/orders?client_order_id=…` |
| Receive the result | Signed callback to your HTTPS URL |

Postpaid bill payment is not supported.

## Try it in the sandbox

The sandbox never sends real top-ups and never charges your real wallet.

1. Register at [timi.lk](https://timi.lk).
2. Create sandbox credentials under **Developer → API settings → Sandbox**. Sandbox keys start with `tk_test_`.
3. Set them as environment variables:

   ```bash
   export TIMI_API_KEY="tk_test_..."
   export TIMI_API_SECRET="..."
   ```

4. Run one of the examples. Each one needs no extra packages.

   ```bash
   php php/topup.php             # PHP 8+ with the curl extension
   python python/topup.py        # Python 3.8+
   node node/topup.mjs           # Node.js 18+
   ```

Each example prints your balance, orders one data bundle for a test number, and checks the order until it finishes.

In the sandbox the last digit of the number decides the result: `1` succeeds, `2` fails with a refund, and `3` stays `PROCESSING` for about 3 minutes. The [sandbox section](https://timi.lk/developers#12-sandbox) lists the others.

To go live, use your live key (`tk_live_...`) and set `TIMI_PREFIX` to an empty value. **Live orders send real top-ups and charge your wallet.**

## Files

| | Client and signing | Send a top-up | Receive callbacks |
| --- | --- | --- | --- |
| PHP | [TimiClient.php](php/TimiClient.php) | [topup.php](php/topup.php) | [callback.php](php/callback.php) |
| Python | [timi_client.py](python/timi_client.py) | [topup.py](python/topup.py) | [callback.py](python/callback.py) |
| Node.js | [timi-client.mjs](node/timi-client.mjs) | [topup.mjs](node/topup.mjs) | [callback.mjs](node/callback.mjs) |

The scripts in [tests](tests) check each client against the signature test vector in the API reference.

## Avoid double top-ups

- Give every top-up its own `client_order_id`, and save it before you send the request.
- After a timeout, retry with the **same** `client_order_id`. You get the original order back and are not charged twice.
- `"code": "OK"` means the order was accepted, not that the top-up succeeded. Wait for `SUCCESS` or `FAILED`.
- Callbacks can arrive more than once. Process each order only once.

## Keep your secret safe

Keep the API Secret on your server. Never put it in a mobile app, browser code or a public repository. Add your server's IP address to the allowlist in your API settings.

## Guides

- [How to integrate a Sri Lanka reload API](https://timi.lk/guides/sri-lanka-reload-api-integration)
- [Test in the sandbox](https://timi.lk/guides/reload-api-sandbox-testing)
- [Handle callbacks](https://timi.lk/guides/reload-api-callbacks)
- [Error codes](https://timi.lk/guides/reload-api-error-codes)
- [API security](https://timi.lk/guides/reload-api-security)

## License

The example code is available under the [MIT License](LICENSE).
