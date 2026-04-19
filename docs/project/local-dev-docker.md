# Local Dev Docker (WordPress Fresh Image)

This project uses a dedicated Docker stack on `http://localhost:8098` to avoid collision with the existing `8088` project.

## 1) Pull fresh images

```bash
docker pull wordpress:latest
docker pull mariadb:11
docker pull wordpress:cli
```

## 2) Start stack

```bash
./scripts/dev/start-dev.sh person
```

## 3) Install WordPress (first run)

```bash
docker compose -f docker-compose.dev.yml run --rm wpcli core install \
  --url=http://localhost:8098 \
  --title="MedLaw Dev" \
  --admin_user=admin \
  --admin_password=admin123456 \
  --admin_email=admin@medlaw.com \
  --skip-email \
  --allow-root
```

## 4) Activate theme and plugins

```bash
docker compose -f docker-compose.dev.yml run --rm wpcli theme activate medlaw --allow-root
docker compose -f docker-compose.dev.yml run --rm wpcli plugin install polylang --activate --allow-root
```

## 5) Configure Polylang languages (EN/ZH only)

```bash
docker compose -f docker-compose.dev.yml run --rm wpcli eval '
if(!function_exists("PLL")){ echo "Polylang inactive"; return; }
$model = PLL()->model;
$langs = function_exists("pll_languages_list") ? pll_languages_list(array("fields"=>"slug")) : array();
if(!in_array("en",$langs,true)){ $model->add_language(array("locale"=>"en_US","slug"=>"en","name"=>"English","flag"=>"us")); }
if(!in_array("zh",$langs,true)){ $model->add_language(array("locale"=>"zh_CN","slug"=>"zh","name"=>"Chinese","flag"=>"cn")); }
PLL()->options["default_lang"] = "en";
update_option("polylang", PLL()->options);
' --allow-root
```

Then in WP admin (`/wp-admin`) confirm:
- Default language is English.
- Only English and Chinese are enabled.
- MedLaw CPTs/taxonomies are translatable (auto-enabled via bridge hooks).

## 6) Seed site structure (navigation + IA placeholders)

```bash
./scripts/dev/seed-site-structure.sh
```

This seeds:
- Core pages (`home`, `about`, `case-review`) and sets `home` as static front page.
- Baseline CPT placeholders for topic/product/injury/litigation/update/faq/profile.
- Rewrite refresh so archive routes are ready (`/topic/`, `/product/`, `/injury/`, `/litigation/`, `/update/`).

## 7) S3 integration

The stack reads keys from AWS profile `person` at startup (`scripts/dev/start-dev.sh`) and also mounts `~/.aws` for profile fallback.

Runtime variables:
- `MEDLAW_S3_BUCKET=medlaw.com`
- `MEDLAW_AWS_REGION=us-west-1`
- `MEDLAW_AWS_PROFILE=person`

Case review attachments are uploaded to:
- `s3://medlaw.com/case-reviews/{submission_id}/...`

## 8) Optional Stripe priority-review checkout

To enable payment checkout in local dev, set:

```bash
export STRIPE_SECRET_KEY="sk_test_..."
export STRIPE_WEBHOOK_SECRET="whsec_..."
export MEDLAW_PRIORITY_REVIEW_AMOUNT_CENTS=4900
export MEDLAW_PRIORITY_REVIEW_CURRENCY=usd
```

Restart containers after setting vars:

```bash
docker compose -f docker-compose.dev.yml up -d --force-recreate wordpress wpcli
```

Webhook endpoint:

- `POST /wp-json/medlaw/v1/payments/stripe/webhook`
