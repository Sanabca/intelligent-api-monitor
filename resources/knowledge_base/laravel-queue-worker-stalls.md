# Laravel Queue Worker Stalls and Failures

## Overview
When queue workers crash or fall behind, asynchronous jobs (notifications, webhooks, data processing) back up and may cause downstream timeouts or stale data.

## Common Root Causes
- Uncaught exceptions or memory leaks causing `queue:work` processes to exit without a supervisor restart.
- Poison-pill job repeatedly timing out and blocking worker slots.
- Redis or database queue connection drops.

## Recommended Actions
1. Check failed jobs (`php artisan queue:failed`) and worker logs.
2. Verify Supervisor/container process status for `queue:work`.
3. Inspect queue depth in Redis to detect backlog growth.
4. Ensure jobs define `$tries`, `$backoff`, and `$timeout` appropriately.
