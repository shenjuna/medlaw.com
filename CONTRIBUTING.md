# Contributing

This repository follows the WBS defined in [requirement/MedLaw-完整任务清单.md](/Users/shenjun/Documents/GitHub/medlaw.com/requirement/MedLaw-完整任务清单.md).

## Branch Rules

- Use non-interactive git commands only.
- Default branch prefix: `codex/`.
- Feature branch names:
  - `feat/theme-foundation`
  - `feat/content-model-api`
  - `feat/case-review-security`
  - `feat/i18n-workflow`
  - `chore/qa-launch`
- Docs branch names:
  - `docs/architecture-freeze`

## Commit Rules

- Keep commit scope aligned to one WBS block where possible.
- Prefix commit subject with area:
  - `docs:`
  - `theme:`
  - `core:`
  - `security:`
  - `i18n:`
  - `qa:`
- Avoid mixing security intake changes with unrelated UI/content changes.

## Pull Request Rules

- One PR per planned stream:
  - PR-1: architecture freeze docs
  - PR-2: theme foundation
  - PR-3: content model and API
  - PR-4: case review security
  - PR-5: i18n workflow
  - PR-6: QA and launch prep
- Required in PR description:
  - WBS task IDs covered
  - Scope included and explicitly excluded
  - Risk and rollback notes
  - Test evidence

## Legal Copy Freeze

- Any file that contains legal disclaimer, consent, privilege, or attorney-client wording requires legal reviewer approval before merge.
- Do not modify baseline legal text directly. Changes must go through the legal workflow.
