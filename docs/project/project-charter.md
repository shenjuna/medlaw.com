# Project Charter

## Project

MedLaw WordPress platform based on the approved AnkinLaw-derived UI/layout implementation proposal.

## Objective

Build a bilingual legal information platform with a controlled legal intake flow, not a generic lead-gen site.

## In Scope

- WordPress block theme for public presentation.
- MU plugin for content model, relations, API, and case review backend.
- Custom secure intake storage and audit model.
- Bilingual structure (`/en/`, `/zh/`) and editorial workflow.
- Release gates: security, legal copy, SEO, accessibility.

## Out of Scope (V1)

- Chinese localized slug strategy.
- Third-language rollout.
- Advanced CRM automation beyond secure intake and status workflow.

## Non-Negotiable Constraints

- No legal guarantee claims.
- No attorney-client relationship implication at submission time.
- No sensitive intake data in `postmeta`.
- No public attachment URLs for intake files.

## Success Criteria

- Topic/Product/Injury/Litigation/Update/FAQ model is operational.
- Home and content templates render from structured data.
- Case review flow stores encrypted sensitive fields and full audit trail.
- `/en/` and `/zh/` work with consistent legal copy and language switch.
