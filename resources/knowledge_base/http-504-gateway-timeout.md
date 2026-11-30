# API Timeout and HTTP 504 Gateway Timeout

## Overview
Timeouts happen when the monitored endpoint fails to return a response within the configured timeout window or when an upstream proxy times out waiting for the application.

## Common Root Causes
- Slow or unindexed database queries locking tables or scanning large datasets.
- Synchronous calls to slow third-party APIs (payment gateways, webhooks, email providers) without circuit breakers.
- Deadlocks or long-running transactions holding row locks.
- Network packet loss or saturated upstream bandwidth.

## Recommended Actions
1. Check database slow query logs and active locks (`pg_stat_activity`).
2. Identify any external HTTP calls made synchronously inside the endpoint and measure their latency.
3. Verify queue workers are healthy so heavy work is offloaded rather than run inline.
4. Check network latency and upstream timeout configurations.
