import sys
import time
from pathlib import Path

sys.path.insert(0, str(Path(__file__).parents[1] / "python"))
from timi_client import sign, verify_callback

assert sign("s3cret", "POST", "/api/v1/orders", "1795761909", "abc", b'{"a":1}') == "fdf143c419b25f751e4bded6136e9175c4f2591d93b86265353e3b9018bdff71"
now = str(int(time.time()))
headers = {"X-Timestamp": now, "X-Nonce": "n", "X-Signature": sign("s3cret", "POST", "/cb?a=1", now, "n", b"{}")}
assert verify_callback("s3cret", "/cb?a=1", b"{}", headers)
assert not verify_callback("s3cret", "/cb?a=1", b"{ }", headers)
print("Python ok")
