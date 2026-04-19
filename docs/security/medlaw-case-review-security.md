# Case Review Security Baseline

## Data Rules

- Do not store intake in `posts` or `postmeta`.
- Store encrypted payload in `wp_medlaw_case_reviews`.
- Store audit events in `wp_medlaw_case_review_audit`.

## Encryption

- Use libsodium secretbox.
- Keep encryption key out of database.
- Track key version per submission row.

## Exposure Controls

- No sensitive payload in notification emails.
- Attachments must be private and token-gated.
- Require dedicated capability `review_case_submissions` for admin review.
- Stripe webhook endpoint must verify signed payload (`STRIPE_WEBHOOK_SECRET`).

## Logging

- Record submission, review view, and status changes.
- Record payment checkout creation and webhook-driven payment status transitions.

## Anti-Abuse

- Request rate limit on public submission endpoint.
- Honeypot field enforcement.
