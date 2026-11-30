# HTTP 502 Bad Gateway and 503 Service Unavailable

## Overview
HTTP 502 and 503 errors typically occur at the reverse proxy or load balancer layer (Nginx, Cloudflare, ALB) when the backend application process is unreachable, crashed, or overloaded.

## Common Root Causes
- Application container or PHP-FPM / upstream process crashed or is restarting.
- Upstream health check failing, causing the load balancer to drain all targets.
- Worker pool saturation where all application workers are blocked on slow I/O.
- Temporary maintenance mode or incomplete rolling deployment.

## Recommended Actions
1. Check reverse proxy / load balancer error logs (e.g. Nginx `upstream prematurely closed connection`).
2. Verify application container/pod health and recent restart counts.
3. Inspect CPU, memory, and active worker counts on upstream nodes.
4. Confirm deployment rollout status and revert if a new release fails readiness probes.
