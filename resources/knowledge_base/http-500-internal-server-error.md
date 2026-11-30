# HTTP 500 Internal Server Error Troubleshooting

## Overview
An HTTP 500 Internal Server Error indicates an unhandled exception or fatal crash in the upstream application server while processing a request.

## Common Root Causes
- Unhandled runtime exceptions (null pointer, missing key, type mismatch).
- Database or cache connection failure during request handling.
- Missing or invalid environment variables / secrets after a deployment.
- Exhausted PHP-FPM workers, memory limits, or disk space on the application host.

## Recommended Actions
1. Inspect application error logs (`storage/logs/laravel.log` or centralized log aggregator) around the exact incident timestamp.
2. Check for recent deployments, config changes, or Composer/package updates.
3. Verify connectivity to downstream dependencies (PostgreSQL, Redis, third-party APIs).
4. Check server disk space (`df -h`) and PHP/worker memory usage.
