# Legal Content Freeze Workflow

## Purpose

Control any legal-risk copy changes, especially disclaimer and consent language.

## Protected Copy Types

- Footer disclaimer
- Case review consent and communication consent
- Attorney-client relationship boundary text
- Privacy-handling statements for intake

## Workflow

1. Author proposes change in a docs PR with rationale and affected pages.
2. Product/content review confirms UX and translation impact.
3. Legal reviewer approves exact wording.
4. Engineering updates baseline files only after legal approval.
5. QA validates both `/en/` and `/zh/` variants.

## Blocking Rule

If legal approval is missing, the PR cannot merge.

## Recordkeeping

- Keep baseline legal copy in `docs/content/legal-copy-baseline.md`.
- Add date, reviewer, and reason for each revision.
