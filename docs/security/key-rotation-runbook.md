# Case Review Key Rotation Runbook

## Purpose

Rotate encrypted intake payloads from one key version to another without exposing plaintext outside application memory.

## Preconditions

- Backup database before rotation.
- Confirm old and new keys are valid base64 and 32-byte secretbox keys.
- Run in maintenance window for large datasets.

## Command

```bash
docker compose -f docker-compose.dev.yml run --rm wpcli \
  medlaw case-review rotate-key \
  --from-version=v1 \
  --to-version=v2 \
  --old-key='<old_base64_key>' \
  --new-key='<new_base64_key>' \
  --allow-root
```

Optional bounded batch:

```bash
--limit=100
```

## Post-rotation

1. Update runtime env:
   - `MEDLAW_CASE_REVIEW_KEY=<new_key>`
   - `MEDLAW_CASE_REVIEW_KEY_VERSION=v2`
2. Verify new submissions use new key version.
3. Keep old key in secure vault until verification and rollback window expires.
4. Remove old key after retention window.
