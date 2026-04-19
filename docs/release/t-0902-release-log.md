# MedLaw Production Release Log (`T-0902`)

Date: 2026-04-18  
Execution mode: `SSH`  
Current stage: `local dev rehearsal`

## 1) Release context

- This record is a pre-production execution log template.
- Real production domain and SSH host are not provided yet.
- Legal sign-off (`T-0807`) and release readiness (`T-0901`) are complete.

## 2) Planned SSH flow

```bash
# placeholder command, replace with real host
ssh <deploy-user>@<production-host>

# inside host: maintenance + deploy + rewrite/cache flush
wp maintenance-mode activate --allow-root
# deploy artifact / checkout release tag
wp rewrite flush --hard --allow-root
wp cache flush --allow-root
wp maintenance-mode deactivate --allow-root
```

Reference runbook:

- `/Users/shenjun/Documents/GitHub/medlaw.com/docs/release/lightsail-ssh-migration.md`

## 3) Smoke validation command

```bash
BASE_URL="https://<production-domain>" ./scripts/release/smoke-check.sh
```

## 4) Rehearsal result (local verification)

- Command: `BASE_URL=http://localhost:8098 ./scripts/release/smoke-check.sh`
- Timestamp: `2026-04-18T20:53:50+0800`
- Result: `PASS (9/9)`

## 5) Final release status

- Current status: `PENDING REAL SSH TARGET`
- To execute final `T-0902`, provide:
  - production domain
  - SSH host/IP
  - deploy path or artifact source
