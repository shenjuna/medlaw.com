# Environment Topology

## Environments

- `dev`: daily implementation and integration.
- `staging`: legal/security/QA validation.
- `prod`: public release.

## Access Model

- `dev`: engineering team.
- `staging`: engineering + QA + legal reviewer.
- `prod`: restricted deploy access.

## Baseline Controls

- Enforce HTTPS in all environments.
- Use environment-specific secrets for encryption and upload signing.
- Disable indexing for non-production.
- Keep separate database/storage buckets per environment.

## Release Path

1. Merge to main.
2. Deploy to `staging`.
3. Pass all gates.
4. Deploy to `prod`.
5. Run smoke tests and 72-hour monitoring.
