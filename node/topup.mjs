import crypto from "node:crypto";
import { setTimeout as sleep } from "node:timers/promises";
import { TimiClient } from "./timi-client.mjs";

function check(response) {
  if (response.code !== "OK") throw new Error(`${response.code}: ${response.message} (request ${response.request_id})`);
  return response.data;
}

const timi = new TimiClient();
console.log("Available: LKR", check(await timi.request("GET", "/balance")).wallets[0].available);

const { products } = check(await timi.request("GET", "/products?operator=dialog&type=data"));
const product = products.find((p) => p.amount_mode === "fixed");
if (!product) throw new Error("No Dialog data bundle is on sale.");

// Save this ID before sending. After a timeout, retry with the same ID.
const id = `DEMO-${Date.now()}-${crypto.randomBytes(3).toString("hex")}`;
let { order } = check(await timi.request("POST", "/orders", {
  client_order_id: id,
  product_code: product.product_code,
  msisdn: "0771234561", // In the sandbox, a last digit of 1 succeeds.
}));
console.log(`Order ${order.order_no}: ${product.name} for LKR ${order.price}`);

for (let i = 0; i < 30 && order.status === "PROCESSING"; i++) {
  await sleep(10_000);
  ({ order } = check(await timi.request("GET", `/orders?client_order_id=${id}`)));
}
console.log("Status:", order.status);
