# Audit Findings

## Fixed this run

1. Duplicate/conflicting multilingual metadata
   Evidence: before the patch, `/` and `/zh/` emitted both Polylang alternates and theme-generated alternates, causing duplicate `hreflang` tags and wrong `en`/`x-default` targets on `/zh/`.
   Fix: theme fallback now exits when Polylang is active and no longer emits duplicate canonical tags.

2. QA false negative on multilingual SEO
   Evidence: the old QA only searched raw HTML for `hreflang="en"` and `hreflang="zh"`, so invalid duplicate output still passed.
   Fix: both SEO audit scripts now parse head links and verify one EN/ZH alternate each plus no conflicting targets.

## Still open

1. Chinese homepage content parity gap
   Evidence: [`/Users/shenjun/Documents/GitHub/medlaw.com/artifacts/runs/2026-04-18-2114/screenshots/home-zh.png`](/Users/shenjun/Documents/GitHub/medlaw.com/artifacts/runs/2026-04-18-2114/screenshots/home-zh.png) shows English hero, CTA, and section copy on `/zh/`.
   Code evidence:
   - [`/Users/shenjun/Documents/GitHub/medlaw.com/wp-content/themes/medlaw/patterns/hero-editorial.php`](/Users/shenjun/Documents/GitHub/medlaw.com/wp-content/themes/medlaw/patterns/hero-editorial.php)
   - [`/Users/shenjun/Documents/GitHub/medlaw.com/wp-content/themes/medlaw/patterns/case-review-teaser.php`](/Users/shenjun/Documents/GitHub/medlaw.com/wp-content/themes/medlaw/patterns/case-review-teaser.php)
   Impact: `T-0701` and `T-0706` should be treated as `needs_fix`, not fully done.
