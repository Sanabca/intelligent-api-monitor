# HTTP 429 Rate Limiting and Throttling

## Overview
HTTP 429 Too Many Requests indicates that the target API or an upstream WAF/gateway is rejecting requests because a rate limit quota was exceeded.

## Common Root Causes
- Monitoring check interval is too aggressive for the endpoint's rate limit.
- Traffic spike, retry storm, or bot/crawler traffic exhausting shared IP/API-key quotas.
- Misconfigured rate limiter key (e.g., all traffic behind a proxy sharing one IP without `TrustProxies`).

## Recommended Actions
1. Check `Retry-After` and `X-RateLimit-*` response headers.
2. Verify `TrustProxies` configuration so client IPs are not collapsed into the load balancer IP.
3. Look for client retry loops or runaway background jobs hitting the endpoint.
4. Increase the monitoring `check_interval` or whitelist the monitor's IP if appropriate.
