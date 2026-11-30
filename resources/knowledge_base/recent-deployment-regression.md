# Recent Deployment Regression

## Overview
Sudden failures or latency spikes that begin immediately after a code or infrastructure change are frequently caused by a deployment regression.

## Common Root Causes
- Unrun database migrations or schema mismatch between old and new code.
- Missing or renamed environment variables in `.env` / secrets manager.
- Stale route/config cache (`php artisan config:cache`) pointing to old values.
- Dependency upgrade introducing a breaking change.

## Recommended Actions
1. Correlate the incident `opened_at` timestamp with recent Git commits and CI/CD deployments.
2. Verify all pending migrations ran successfully.
3. Clear and rebuild framework caches if config/routes changed.
4. Roll back to the previous known-good release if root cause is not immediately obvious.
