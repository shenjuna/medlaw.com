# S3 Setup (Case Review Attachments)

## Created bucket

- Bucket: `medlaw.com`
- Region: `us-west-1`
- AWS profile used: `person`

## Hardening applied

- Public access block: enabled (all four flags true)
- Default encryption: `AES256`
- Versioning: enabled

## Verification commands

```bash
aws s3api get-bucket-location --profile person --bucket medlaw.com
aws s3api get-public-access-block --profile person --bucket medlaw.com
aws s3api get-bucket-encryption --profile person --bucket medlaw.com
aws s3api get-bucket-versioning --profile person --bucket medlaw.com
```

## Runtime env expected by MedLaw

- `MEDLAW_S3_BUCKET=medlaw.com`
- `MEDLAW_AWS_REGION=us-west-1`
- `MEDLAW_AWS_PROFILE=person` (when using shared credentials file)
- Or explicit AWS keys via:
  - `AWS_ACCESS_KEY_ID`
  - `AWS_SECRET_ACCESS_KEY`
  - `AWS_SESSION_TOKEN` (optional)
