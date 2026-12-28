"""Minimal callback receiver. Put it behind your HTTPS web server."""
import json
import os
from http.server import BaseHTTPRequestHandler, HTTPServer

from timi_client import verify_callback


class Handler(BaseHTTPRequestHandler):
    def do_POST(self):
        raw_body = self.rfile.read(int(self.headers.get("Content-Length", 0)))
        if not verify_callback(os.environ["TIMI_API_SECRET"], self.path, raw_body, self.headers):
            return self.reply(401, b"Invalid signature")
        event = json.loads(raw_body)
        if event.get("event") == "order.finished":
            # Update your own order here. The same callback can arrive more than once,
            # so do nothing if this client_order_id already has this status.
            print("TIMI order", event["order"]["client_order_id"], event["order"]["status"])
        self.reply(200, b"OK")

    def reply(self, status, body):
        self.send_response(status)
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)


if __name__ == "__main__":
    HTTPServer(("127.0.0.1", int(os.environ.get("PORT", 8000))), Handler).serve_forever()
