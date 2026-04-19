# MedLaw Publish Readiness Checklist (`T-0901`)

Date: 2026-04-18  
Scope: release gate before production deployment (`T-0902`)

## Gate summary

- Gate A (`T-0801`~`T-0806`) QA/Security/SEO/a11y: `PASS`
- Gate B (`T-0807`) Legal sign-off: `PASS`
- Gate C (`T-0901`) Release operations checklist: `READY`

## Execution profile

- Release mode: `SSH`
- Current stage: `Local dev only (Docker)`
- Planned production: `AWS Lightsail single instance`
- Production domain: `TBD`
- Lightsail migration runbook: `/Users/shenjun/Documents/GitHub/medlaw.com/docs/release/lightsail-ssh-migration.md`

## 1) Rollback readiness

- [x] Rollback strategy documented: keep previous theme/plugin state and revert by artifact swap.
- [x] Data safety baseline in place: custom tables are additive, no destructive migration in this release.
- [x] S3 data safety baseline in place: bucket versioning enabled for `medlaw.com`.
- [x] Backup timestamp recorded for release rehearsal: `2026-04-18T20:53:50+0800` (placeholder, non-production).

Rollback command set (run in production at release time):

```bash
# 1. Put site in maintenance mode
wp maintenance-mode activate --allow-root

# 2. Restore previous known-good code artifact
# (git/tag or deployment artifact rollback step, per production pipeline)

# 3. Flush rewrite + clear caches
wp rewrite flush --hard --allow-root
wp cache flush --allow-root

# 4. Disable maintenance mode
wp maintenance-mode deactivate --allow-root
```

## 2) Alerting & monitoring readiness

- [x] Post-release smoke targets identified: `/`, `/case-review/`, `/zh/`, `/wp-json/medlaw/v1/topics`.
- [x] Case review critical signals identified: submission 201 ratio, attachment upload errors, admin review access checks.
- [x] S3 security signals identified: public access block, object SSE (`AES256`) verification.
- [x] Production alert channel confirmed (Slack/Email/Pager) and on-call recipient list attached.

## 3) Contact matrix

- [x] Legal owner: `Feng Ke Ke (Lawyer / Content Owner)`
- [x] IT release owner: `Jack Shen`
- [x] On-call backup: `Jack Shen`
- [x] Escalation channel: `shenjunb@gmail.com`

## 4) Evidence bundle

- QA baseline: `/Users/shenjun/Documents/GitHub/medlaw.com/reports/qa/2026-04-18T12-38-54-352Z/qa-report.md`
- Perf: `/Users/shenjun/Documents/GitHub/medlaw.com/reports/perf/2026-04-18T12-36-57-455Z/perf-report.md`
- UAT: `/Users/shenjun/Documents/GitHub/medlaw.com/reports/uat/2026-04-18T12-37-05-962Z/uat-report.md`
- SEO+i18n: `/Users/shenjun/Documents/GitHub/medlaw.com/reports/seo-i18n/2026-04-18T12-37-10-909Z/seo-i18n-report.md`
- Security: `/Users/shenjun/Documents/GitHub/medlaw.com/reports/security/2026-04-18T12-37-14-377Z/security-report.md`
- Legal sign-off: `/Users/shenjun/Documents/GitHub/medlaw.com/docs/release/legal-signoff-checklist.md`
- Release log template: `/Users/shenjun/Documents/GitHub/medlaw.com/docs/release/t-0902-release-log.md`
- Monitoring template: `/Users/shenjun/Documents/GitHub/medlaw.com/docs/release/t-0903-monitoring-report.md`
- Lightsail SSH migration runbook: `/Users/shenjun/Documents/GitHub/medlaw.com/docs/release/lightsail-ssh-migration.md`

## 5) Release decision

- Current status: `CONDITIONALLY READY (SSH)`
- Remaining inputs required before `T-0902`:
  - Real production domain
  - SSH host/IP and deploy path
  - Stripe runtime secrets on host if priority checkout is enabled (`STRIPE_SECRET_KEY`, `STRIPE_WEBHOOK_SECRET`)

## 6) `T-0902` smoke command

Use the read-only smoke script immediately after production deployment:

```bash
BASE_URL="https://<your-production-domain>" ./scripts/release/smoke-check.sh
```

Script location:

- `/Users/shenjun/Documents/GitHub/medlaw.com/scripts/release/smoke-check.sh`
