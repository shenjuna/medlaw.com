# MedLaw Local Dev -> AWS Lightsail SSH Migration Runbook

Date: 2026-04-18  
Applies to: future production cutover (`T-0902`)

## Current alignment

- Current working mode: local Docker dev (`localhost:8098`)
- Planned production model: AWS Lightsail single instance
- Deployment method: SSH migration (same pattern as `glplawsuits.com-wp`)

## Script

- `/Users/shenjun/Documents/GitHub/medlaw.com/scripts/release/sync-to-lightsail.sh`

Default behavior is safe dry-run.  
Real write mode requires `DRY_RUN=0 CONFIRM_EXECUTE=1`.

## Required inputs

- `REMOTE_HOST` (Lightsail public IP / host)
- `REMOTE_USER` (default `bitnami`)
- `REMOTE_WP_PATH` (default `/opt/bitnami/wordpress`)
- `PROD_URL` (final production URL)
- Optional: `REMOTE_SSH_KEY`, `REMOTE_WP_CLI`

Payment-related env expected on production WordPress host:

- `STRIPE_SECRET_KEY`
- `STRIPE_WEBHOOK_SECRET`
- `MEDLAW_PRIORITY_REVIEW_AMOUNT_CENTS` (default `4900`)
- `MEDLAW_PRIORITY_REVIEW_CURRENCY` (default `usd`)

## Dry-run example

```bash
REMOTE_HOST="1.2.3.4" \
PROD_URL="https://example.com" \
DRY_RUN=1 \
./scripts/release/sync-to-lightsail.sh
```

## Execute example

```bash
REMOTE_HOST="1.2.3.4" \
REMOTE_USER="bitnami" \
REMOTE_SSH_KEY="$HOME/.ssh/lightsail.pem" \
REMOTE_WP_PATH="/opt/bitnami/wordpress" \
PROD_URL="https://example.com" \
DRY_RUN=0 \
CONFIRM_EXECUTE=1 \
./scripts/release/sync-to-lightsail.sh
```

## Post-migration checks

1. Run smoke:

```bash
BASE_URL="https://example.com" ./scripts/release/smoke-check.sh
```

2. Verify admin access and case review flow.
3. If Stripe is enabled, send a signed test webhook and confirm payment status transitions on Case Review admin detail.
4. Record release timestamp and start `T-0903` 72h monitoring.
