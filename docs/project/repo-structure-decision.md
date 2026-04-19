# Repository Structure Decision

## Decision

Use **standard WordPress pathing** in this repository:

- `wp-content/themes/medlaw/`
- `wp-content/mu-plugins/medlaw-core/`

## Why

- Current repository has no existing Bedrock bootstrap.
- This keeps WBS execution direct and avoids introducing infrastructure migration risk.
- Can be mapped later if Bedrock adoption is required.

## Consequence

- Deployment workflow must ensure WordPress core/app path compatibility outside this repository.
- Future migration to Bedrock should be tracked as a separate roadmap item.
