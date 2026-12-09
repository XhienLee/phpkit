# phpkit

Small shared helpers for the family of self-hosted PHP tools (Formbox, Upcheck, Clientbox, Sitecheck).
One file, `kit.php`, with no dependencies. It lives in its own repository so a fix is made once.

Each app keeps **its own copy** of `kit.php` (so it can still be uploaded to plain shared hosting with no build step).
Refresh the copies with:

```
./sync.sh ../formbox ../upcheck ../clientbox ../sitecheck
```

## What it does

| Function | Purpose |
| --- | --- |
| `kit_client_ip()` | The visitor's address. Believes `X-Forwarded-For` only when the connection comes from a proxy you listed. |
| `kit_is_https()` | HTTPS, also when a trusted proxy ended the encryption (`X-Forwarded-Proto`). |
| `kit_net($ip)` | One network: the address for IPv4, the /64 for IPv6 (any way it is written). Used for rate limits. |
| `kit_public_ip($ip)` | True only for public internet addresses. Blocks private, loopback, link-local, carrier-grade NAT (100.64.0.0/10), benchmarking, documentation, multicast and IPv6 tricks. |
| `kit_in_cidr($ip, $cidr)` | Is this address inside that range? |

## Setting (when a proxy sits in front of your site)

Without a setting, no proxy is trusted: the connecting address is used and forwarding headers are ignored, so nobody can fake their address.
If your host puts a reverse proxy in front (nginx, a load balancer, Cloudflare), every visitor otherwise looks like the proxy and shares one rate limit.
Tell the apps which proxies are yours:

```
KIT_TRUSTED_PROXY="127.0.0.1, 10.0.0.0/8"
```

For Cloudflare, list the ranges published at https://www.cloudflare.com/ips/ (they change now and then, so check them from time to time).
Optional: `KIT_FORWARDED_HEADER` changes the header that holds the visitor address (default `X-Forwarded-For`; for Cloudflare you can use `CF-Connecting-IP`).

## Tests

```
php tests/run.php
```

See SECURITY.md for how to report a problem.
