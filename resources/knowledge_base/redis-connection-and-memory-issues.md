# Redis Connection and Memory Issues

## Overview
Redis failures can break caching, session storage, rate limiting, and queued job dispatching, often cascading into HTTP 500 errors across API endpoints.

## Common Root Causes
- Redis server OOM (`OOM command not allowed when used memory > 'maxmemory'`).
- Network timeout or connection refused between app containers and Redis.
- Blocking commands (e.g. `KEYS *` on large keyspaces) stalling the single-threaded Redis event loop.

## Recommended Actions
1. Check Redis connectivity (`redis-cli ping`) and memory stats (`INFO memory`).
2. Verify `maxmemory-policy` (e.g. `allkeys-lru` for cache vs `noeviction` for queues).
3. Inspect slowlog (`SLOWLOG GET`) for blocking commands.
4. Ensure separate Redis databases or instances are used for cache and queues if eviction occurs.
