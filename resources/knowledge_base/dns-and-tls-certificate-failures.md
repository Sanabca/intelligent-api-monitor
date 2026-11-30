# DNS and TLS Certificate Failures

## Overview
Connection failures with `cURL error 6` (Could not resolve host) or `cURL error 60` (SSL certificate problem) indicate DNS or TLS issues before an HTTP response is even received.

## Common Root Causes
- Expired or misconfigured TLS/SSL certificate (missing intermediate chain).
- DNS record misconfiguration, expired domain, or upstream DNS resolver outage.
- Firewall or security group blocking outbound/inbound port 443.

## Recommended Actions
1. Verify DNS resolution (`dig` / `nslookup`) from the monitoring host.
2. Inspect TLS certificate expiration and chain validity (`openssl s_client -connect host:443`).
3. Confirm firewall rules and security groups allow traffic on port 443.
