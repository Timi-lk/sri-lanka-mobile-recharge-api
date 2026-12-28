import crypto from "node:crypto";

export function sign(secret, method, pathAndQuery, timestamp, nonce, body) {
  const bodyHash = crypto.createHash("sha256").update(body).digest("hex");
  const toSign = [method.toUpperCase(), pathAndQuery, timestamp, nonce, bodyHash].join("\n");
  return crypto.createHmac("sha256", secret).update(toSign).digest("hex");
}

/** headers must have lower-case names, as in Node's req.headers. pathAndQuery is that of your own callback URL. */
export function verifyCallback(secret, pathAndQuery, rawBody, headers) {
  const timestamp = headers["x-timestamp"] ?? "";
  if (!/^\d+$/.test(timestamp) || Math.abs(Date.now() / 1000 - Number(timestamp)) > 300) return false;
  const expected = Buffer.from(sign(secret, "POST", pathAndQuery, timestamp, headers["x-nonce"] ?? "", rawBody));
  const received = Buffer.from(headers["x-signature"] ?? "");
  return expected.length === received.length && crypto.timingSafeEqual(expected, received);
}

export class TimiClient {
  /** prefix is "/sandbox" for the sandbox and "" for live orders. */
  constructor({ key = process.env.TIMI_API_KEY, secret = process.env.TIMI_API_SECRET, prefix = process.env.TIMI_PREFIX ?? "/sandbox" } = {}) {
    if (!key || !secret) throw new Error("Set TIMI_API_KEY and TIMI_API_SECRET.");
    Object.assign(this, { key, secret, prefix });
  }

  /** path starts after /api/v1, for example "/balance". */
  async request(method, path, payload) {
    const pathAndQuery = `${this.prefix}/api/v1${path}`;
    const body = payload === undefined ? "" : JSON.stringify(payload);
    const timestamp = String(Math.floor(Date.now() / 1000));
    const nonce = crypto.randomBytes(16).toString("hex");
    const response = await fetch(`https://timi.lk${pathAndQuery}`, {
      method,
      body: body || undefined,
      signal: AbortSignal.timeout(30_000),
      headers: {
        "Content-Type": "application/json; charset=utf-8",
        "User-Agent": "MyShop/1.0",
        "X-Api-Key": this.key,
        "X-Timestamp": timestamp,
        "X-Nonce": nonce,
        "X-Signature": sign(this.secret, method, pathAndQuery, timestamp, nonce, body),
      },
    });
    return response.json();
  }
}
