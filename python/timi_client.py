import hashlib
import hmac
import json
import os
import secrets
import time
import urllib.error
import urllib.request


def sign(secret, method, path_and_query, timestamp, nonce, body):
    to_sign = "\n".join([method.upper(), path_and_query, timestamp, nonce, hashlib.sha256(body).hexdigest()])
    return hmac.new(secret.encode(), to_sign.encode(), hashlib.sha256).hexdigest()


def verify_callback(secret, path_and_query, raw_body, headers):
    """path_and_query is that of your own callback URL. raw_body is bytes."""
    timestamp = headers.get("X-Timestamp", "")
    if not timestamp.isdecimal() or abs(time.time() - int(timestamp)) > 300:
        return False
    expected = sign(secret, "POST", path_and_query, timestamp, headers.get("X-Nonce", ""), raw_body)
    return hmac.compare_digest(expected.encode(), headers.get("X-Signature", "").encode())


class TimiClient:
    def __init__(self, key=None, secret=None, prefix=None):
        """prefix is "/sandbox" for the sandbox and "" for live orders."""
        self.key = key or os.environ["TIMI_API_KEY"]
        self.secret = secret or os.environ["TIMI_API_SECRET"]
        self.prefix = os.environ.get("TIMI_PREFIX", "/sandbox") if prefix is None else prefix

    def request(self, method, path, payload=None):
        """path starts after /api/v1, for example "/balance"."""
        path_and_query = self.prefix + "/api/v1" + path
        body = b"" if payload is None else json.dumps(payload).encode()
        timestamp, nonce = str(int(time.time())), secrets.token_hex(16)
        request = urllib.request.Request("https://timi.lk" + path_and_query, data=body or None, method=method, headers={
            "Content-Type": "application/json; charset=utf-8",
            "User-Agent": "MyShop/1.0",  # Python's default User-Agent is blocked.
            "X-Api-Key": self.key,
            "X-Timestamp": timestamp,
            "X-Nonce": nonce,
            "X-Signature": sign(self.secret, method, path_and_query, timestamp, nonce, body),
        })
        try:
            with urllib.request.urlopen(request, timeout=30) as response:
                return json.load(response)
        except urllib.error.HTTPError as error:
            return json.load(error)  # API errors are JSON too.
