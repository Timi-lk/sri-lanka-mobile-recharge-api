import secrets
import sys
import time

from timi_client import TimiClient


def check(response):
    if response["code"] != "OK":
        sys.exit(f"{response['code']}: {response['message']} (request {response['request_id']})")
    return response["data"]


timi = TimiClient()
print("Available: LKR", check(timi.request("GET", "/balance"))["wallets"][0]["available"])

products = check(timi.request("GET", "/products?operator=dialog&type=data"))["products"]
product = next((p for p in products if p["amount_mode"] == "fixed"), None)
if product is None:
    sys.exit("No Dialog data bundle is on sale.")

# Save this ID before sending. After a timeout, retry with the same ID.
order_id = f"DEMO-{int(time.time())}-{secrets.token_hex(3)}"
order = check(timi.request("POST", "/orders", {
    "client_order_id": order_id,
    "product_code": product["product_code"],
    "msisdn": "0771234561",  # In the sandbox, a last digit of 1 succeeds.
}))["order"]
print(f"Order {order['order_no']}: {product['name']} for LKR {order['price']}")

for _ in range(30):
    if order["status"] != "PROCESSING":
        break
    time.sleep(10)
    order = check(timi.request("GET", f"/orders?client_order_id={order_id}"))["order"]
print("Status:", order["status"])
