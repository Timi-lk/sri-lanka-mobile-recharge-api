import assert from "node:assert/strict";
import { sign, verifyCallback } from "../node/timi-client.mjs";

assert.equal(sign("s3cret", "POST", "/api/v1/orders", "1795761909", "abc", '{"a":1}'), "fdf143c419b25f751e4bded6136e9175c4f2591d93b86265353e3b9018bdff71");
const now = String(Math.floor(Date.now() / 1000));
const headers = { "x-timestamp": now, "x-nonce": "n", "x-signature": sign("s3cret", "POST", "/cb?a=1", now, "n", "{}") };
assert.ok(verifyCallback("s3cret", "/cb?a=1", "{}", headers));
assert.ok(!verifyCallback("s3cret", "/cb?a=1", "{ }", headers));
console.log("Node.js ok");
