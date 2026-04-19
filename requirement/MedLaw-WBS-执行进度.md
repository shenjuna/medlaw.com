# MedLaw WBS Execution Progress

Last update: 2026-04-18

## Completed in this run

- `T-0001` project charter created
- `T-0002` contribution and branch/PR conventions created
- `T-0003` legal copy freeze workflow created
- `T-0004` environment topology created
- `T-0005` repo structure decision recorded (standard WordPress paths)
- `T-0101` page inventory created
- `T-0102` content graph documented
- `T-0103` taxonomy dictionary documented
- `T-0104` relation schema documented
- `T-0105` page blueprints documented
- `T-0106` tone guide documented
- `T-0107` legal copy baseline documented
- `T-0201` theme skeleton created
- `T-0202` layout/container tokens created
- `T-0203` typography/spacing tokens created
- `T-0204` color and visual baseline created
- `T-0205` header shell created
- `T-0206` footer shell created
- `T-0207` editor styles baseline created
- `T-0208` global spacing rhythm baseline created
- `T-0301` front-page template created
- `T-0302` page-about template created
- `T-0303` page-case-review template created
- `T-0304` archive-med_topic template created
- `T-0305` single-med_topic template created
- `T-0306` single-med_product template created
- `T-0307` single-med_injury template created
- `T-0308` single-med_litigation template created
- `T-0309` archive-med_update template created
- `T-0310` single-med_update template created
- `T-0311` to `T-0319` core patterns created
- `T-0320` template/pattern structure locking baseline added
- `T-0311`/`T-0312`/`T-0313`/`T-0317` homepage upgraded to editorial Knowledge Center layout (hero proof list + overview + TOC + capability grid + structured case-review teaser)
- `T-0304`~`T-0310` and `T-0314` non-home templates upgraded to two-column knowledge layout (main content + right rail navigation/search/CTA)
- `T-0203` typography system refined again (global readable scale uplift, stronger heading hierarchy, navigation font-size and weight uplift)
- `T-0401` mu-plugin skeleton created
- `T-0402` CPT registration implemented
- `T-0403` taxonomy registration implemented
- `T-0404` relation table migration implemented
- `T-0405` relation service implemented
- `T-0406` relation admin meta box implemented
- `T-0407` related query helper implemented
- `T-0409` admin editing baseline via relation meta box implemented
- `T-0501` to `T-0506` public routes and search routes implemented
- `T-0507` API cache baseline + content-change invalidation hook implemented
- `T-0508` front-end templates now bind API data on key surfaces (home topic/update sections + single key facts/related)
- `T-0601` and `T-0602` case review and audit tables implemented
- `T-0603` encryption module implemented
- `T-0604` key rotation CLI command + runbook baseline implemented
- `T-0605` case review submission route implemented
- `T-0606` rate limit/honeypot/validation baseline implemented
- `T-0607` attachment upload finalized: token-based server upload + direct presigned PUT to S3 (`medlaw.com` bucket)
- `T-0608` notification module implemented
- `T-0609` dedicated capability implemented
- `T-0610` admin review screen baseline implemented
- `T-0611` audit logging baseline implemented
- `T-0612` advanced 5-step case review wizard implemented (step state, validation, review summary, submit feedback, optional attachments)
- `T-0613` runtime noindex hook baseline implemented
- `T-0614` security regression checks executed and passing report generated
- `T-0701` and `T-0702` i18n-ready labels/text-domain usage baseline
- `T-0703` Polylang (free) integration baseline implemented and EN/ZH initialized in local dev (runtime options sync + zh-prefixed CPT rewrite stabilization)
- `T-0704` language switch upgraded to dynamic shortcode with Polylang-aware links and fallback completion for EN/ZH
- `T-0705` glossary created
- `T-0706` translation workflow status/source-locale post meta baseline implemented
- `T-0707` hreflang/canonical strategy implemented and full EN/ZH real-content verification executed (including html lang correctness)
- `T-0800` baseline test placeholders and QA checklist created
- `T-0801` functional automated checks executed with report output
- `T-0802` intake submission automated checks executed with report output
- `T-0803` a11y automated checks executed with report output
- `T-0804` SEO automated checks executed with report output
- `T-0805` performance baseline automation executed with report output
- `T-0806` security automated checks executed with report output
- `T-0807` legal reviewer sign-off completed (`APPROVED`, reviewer: Feng Ke Ke)
- `T-0808` full UAT workflow automation executed with report output
- `T-0801` visual verification automation added (`qa:screenshots`) and latest desktop/mobile evidence generated for home/archive/single/case-review
- `T-0901` publish readiness checklist finalized (rollback/alerts/contacts/evidence bundle consolidated, T-0902 smoke script prepared)
- `T-0902` AWS Lightsail SSH migration path documented (runbook + script + release log template)
- `T-0903` 72h monitoring report template prepared
- `T-0904` backlog archive initialized

## Latest evidence (this run)

- UI screenshot baseline (`T-0801`): `npm run qa:screenshots` output in `artifacts/screenshots/`  
  `ui-revamp-home-desktop.png`, `ui-revamp-home-full.png`, `ui-revamp-home-mobile.png`, `ui-revamp-topic-archive-desktop.png`, `ui-revamp-topic-single-desktop.png`, `ui-revamp-case-review-desktop.png`
- UAT (`T-0808`): `reports/uat/2026-04-18T15-19-28-974Z/uat-report.md` (8/8 pass)
- SEO+i18n (`T-0707`): `reports/seo-i18n/2026-04-18T15-19-29-027Z/seo-i18n-report.md` (15/15 pass)
- Security (`T-0614`/`T-0806`): `reports/security/2026-04-18T12-37-14-377Z/security-report.md` (11/11 pass)
- Local dev IA refresh (`T-0101`/`T-0205`): core pages seeded, static front page enabled, header navigation expanded, and archive routes verified (`/topic/`, `/product/`, `/injury/`, `/litigation/`, `/update/` + `/zh/*` all 200).

## Next execution batch

1. Provide real production domain + AWS Lightsail SSH host/IP + deploy path, then execute final `T-0902` migration + smoke test.
2. Start and complete `T-0903` 72h monitoring after production go-live.
