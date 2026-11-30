# Database Connection Pool Exhaustion

## Overview
Database connection errors (such as `SQLSTATE[08006]`, `too many clients`, or connection timeouts) occur when the application cannot acquire a database connection.

## Common Root Causes
- Connection limit (`max_connections`) reached due to traffic spike or too many worker processes.
- Long-running transactions or leaked connections not being released promptly.
- Database server restart, failover, or network partition.
- Invalid credentials or expired TLS certificates on the database connection.

## Recommended Actions
1. Check active connections and idle-in-transaction sessions in PostgreSQL (`pg_stat_activity`).
2. Verify connection pooling (e.g. PgBouncer) health and pool size limits.
3. Restart stuck queue workers or long-running CLI scripts holding open connections.
4. Confirm database host reachability, disk space, and credentials.
