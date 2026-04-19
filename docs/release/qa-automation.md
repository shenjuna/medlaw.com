# QA Automation

## Commands

```bash
# Full baseline suite (functional + security + SEO + a11y)
./tests/qa/run-all.sh

# Stage-specific suites
npm run qa:perf
npm run qa:uat
npm run qa:seo-i18n
npm run qa:security
```

## Coverage

- `qa:run`: functional/API, intake wizard, baseline security, SEO, a11y
- `qa:perf`: TTFB/LCP/CLS/transfer budget checks
- `qa:uat`: front submission -> admin review -> status update -> language switching
- `qa:seo-i18n`: EN/ZH seeded translation pair + canonical/hreflang/html lang/switcher checks
- `qa:security`: admin access control, encrypted payload, token upload + direct presigned PUT, bucket block, SSE, noindex, key-rotation command

## Output directories

```text
reports/qa/<timestamp>/qa-report.{json,md}
reports/perf/<timestamp>/perf-report.{json,md}
reports/uat/<timestamp>/uat-report.{json,md}
reports/seo-i18n/<timestamp>/seo-i18n-report.{json,md}
reports/security/<timestamp>/security-report.{json,md}
```

## Latest verified reports (this run)

- `/Users/shenjun/Documents/GitHub/medlaw.com/reports/qa/2026-04-18T12-38-54-352Z/qa-report.md` (`18/18`)
- `/Users/shenjun/Documents/GitHub/medlaw.com/reports/perf/2026-04-18T12-36-57-455Z/perf-report.md` (`3/3`)
- `/Users/shenjun/Documents/GitHub/medlaw.com/reports/uat/2026-04-18T12-37-05-962Z/uat-report.md` (`8/8`)
- `/Users/shenjun/Documents/GitHub/medlaw.com/reports/seo-i18n/2026-04-18T12-37-10-909Z/seo-i18n-report.md` (`13/13`)
- `/Users/shenjun/Documents/GitHub/medlaw.com/reports/security/2026-04-18T12-37-14-377Z/security-report.md` (`11/11`)
