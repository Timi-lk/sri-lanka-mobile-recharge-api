// Minimal callback receiver. Put it behind your HTTPS web server.
import http from "node:http";
import { verifyCallback } from "./timi-client.mjs";

http.createServer(async (req, res) => {
  const chunks = [];
  for await (const chunk of req) chunks.push(chunk);
  const rawBody = Buffer.concat(chunks);

  if (req.method !== "POST" || !verifyCallback(process.env.TIMI_API_SECRET, req.url, rawBody, req.headers)) {
    res.writeHead(401).end("Invalid signature");
    return;
  }
  const event = JSON.parse(rawBody);
  if (event.event === "order.finished") {
    // Update your own order here. The same callback can arrive more than once,
    // so do nothing if this client_order_id already has this status.
    console.log("TIMI order", event.order.client_order_id, event.order.status);
  }
  res.end("OK");
}).listen(process.env.PORT ?? 8000, "127.0.0.1");
