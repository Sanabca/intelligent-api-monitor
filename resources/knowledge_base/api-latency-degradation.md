# API Latency Degradation

## Overview
Latency degradation occurs when an endpoint still returns the expected HTTP status (e.g. 200 OK), but response time exceeds the acceptable threshold.

## Common Root Causes
- N+1 database queries triggered by growing data volume.
- Cache stampede or Redis cache eviction causing frequent cache misses.
- Garbage collection pauses or high CPU contention on the application host.
- Cold starts after autoscaling or container restarts.

## Recommended Actions
1. Compare current p95/average latency against historical baselines to see if degradation was sudden or gradual.
2. Check Redis hit/miss ratios and memory usage.
3. Profile the endpoint for N+1 queries or missing database indexes.
4. Inspect host CPU steal, load average, and autoscaling events.
