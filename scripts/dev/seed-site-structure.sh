#!/usr/bin/env bash
set -euo pipefail

COMPOSE_FILE="${COMPOSE_FILE:-docker-compose.dev.yml}"
WP_PATH="${WP_PATH:-/var/www/html}"

wp() {
  docker compose -f "${COMPOSE_FILE}" run --rm wpcli --path="${WP_PATH}" "$@" --allow-root
}

ensure_page() {
  local slug="$1"
  local title="$2"
  local content="$3"
  local id

  id="$(wp post list --post_type=page --name="${slug}" --post_status=any --format=ids | tr -d '[:space:]')"

  if [[ -z "${id}" ]]; then
    id="$(wp post create --post_type=page --post_status=publish --post_title="${title}" --post_name="${slug}" --post_content="${content}" --porcelain)"
  fi

  printf '%s' "${id}"
}

publish_page() {
  local id="$1"
  if [[ -n "${id}" ]]; then
    wp post update "${id}" --post_status=publish >/dev/null
  fi
}

ensure_cpt_entry() {
  local post_type="$1"
  local slug="$2"
  local title="$3"
  local excerpt="$4"
  local content="$5"
  local id

  id="$(wp post list --post_type="${post_type}" --name="${slug}" --post_status=any --format=ids | tr -d '[:space:]')"

  if [[ -z "${id}" ]]; then
    wp post create \
      --post_type="${post_type}" \
      --post_status=publish \
      --post_title="${title}" \
      --post_name="${slug}" \
      --post_excerpt="${excerpt}" \
      --post_content="${content}" >/dev/null
  fi
}

main() {
  wp core is-installed >/dev/null
  wp theme activate medlaw >/dev/null

  local home_id
  home_id="$(ensure_page \
    "home" \
    "Home" \
    "<!-- wp:paragraph --><p>MedLaw editorial legal-medical homepage placeholder. Section copy will be refined by content review.</p><!-- /wp:paragraph -->")"

  ensure_page \
    "about" \
    "About MedLaw" \
    "<!-- wp:paragraph --><p>About page placeholder. Firm profile, bilingual capability, and review methodology will be expanded.</p><!-- /wp:paragraph -->" >/dev/null

  ensure_page \
    "case-review" \
    "Case Review" \
    "<!-- wp:paragraph --><p>Secure case review entry page placeholder. Intake flow is active and copy will be finalized after legal review.</p><!-- /wp:paragraph -->" >/dev/null

  local privacy_id
  local disclaimer_id
  local terms_id
  local sitemap_id

  privacy_id="$(ensure_page \
    "privacy-policy" \
    "Privacy Policy" \
    "<!-- wp:paragraph --><p>Privacy policy placeholder. Final policy copy will be published after legal review.</p><!-- /wp:paragraph -->")"

  disclaimer_id="$(ensure_page \
    "disclaimer" \
    "Disclaimer" \
    "<!-- wp:paragraph --><p>Disclaimer placeholder. This page will host the final legal disclaimer language.</p><!-- /wp:paragraph -->")"

  terms_id="$(ensure_page \
    "terms-of-use" \
    "Terms of Use" \
    "<!-- wp:paragraph --><p>Terms of use placeholder. Final terms will be published after legal review.</p><!-- /wp:paragraph -->")"

  sitemap_id="$(ensure_page \
    "site-map" \
    "Site Map" \
    "<!-- wp:paragraph --><p>Site map placeholder. Navigation index will be expanded as content grows.</p><!-- /wp:paragraph -->")"

  publish_page "${privacy_id}"
  publish_page "${disclaimer_id}"
  publish_page "${terms_id}"
  publish_page "${sitemap_id}"

  wp option update show_on_front page >/dev/null
  wp option update page_on_front "${home_id}" >/dev/null
  wp option update page_for_posts 0 >/dev/null
  wp option update blogname "MedLaw" >/dev/null

  ensure_cpt_entry "med_topic" "glp-1-topic" "GLP-1 Topic" "Overview of GLP-1 product risk and case review scope." "Topic placeholder content for GLP-1." 
  ensure_cpt_entry "med_topic" "dupixent-topic" "Dupixent Topic" "Overview of Dupixent-related concerns under review." "Topic placeholder content for Dupixent."
  ensure_cpt_entry "med_topic" "depo-provera-topic" "Depo-Provera Topic" "Overview of Depo-Provera injury and litigation tracking." "Topic placeholder content for Depo-Provera."

  ensure_cpt_entry "med_product" "depo-provera" "Depo-Provera" "Product profile baseline." "Product placeholder content for Depo-Provera."
  ensure_cpt_entry "med_product" "dupixent" "Dupixent" "Product profile baseline." "Product placeholder content for Dupixent."
  ensure_cpt_entry "med_product" "semaglutide" "Semaglutide (GLP-1)" "Product profile baseline." "Product placeholder content for Semaglutide."

  ensure_cpt_entry "med_injury" "meningioma" "Meningioma" "Injury profile baseline." "Injury placeholder content for meningioma."
  ensure_cpt_entry "med_injury" "gastroparesis" "Gastroparesis" "Injury profile baseline." "Injury placeholder content for gastroparesis."
  ensure_cpt_entry "med_injury" "vision-injury" "Vision Injury" "Injury profile baseline." "Injury placeholder content for vision-related symptoms."

  ensure_cpt_entry "med_litigation" "depo-provera-meningioma-litigation" "Depo-Provera Meningioma Litigation" "Litigation status baseline." "Litigation placeholder status update for Depo-Provera."
  ensure_cpt_entry "med_litigation" "glp-1-gastroparesis-litigation" "GLP-1 Gastroparesis Litigation" "Litigation status baseline." "Litigation placeholder status update for GLP-1."
  ensure_cpt_entry "med_litigation" "dupixent-vision-injury-litigation" "Dupixent Vision Injury Litigation" "Litigation status baseline." "Litigation placeholder status update for Dupixent."

  ensure_cpt_entry "med_update" "glp-1-safety-update-2026" "GLP-1 Safety Update (2026)" "Update stream baseline." "Update placeholder for GLP-1 safety monitoring."
  ensure_cpt_entry "med_update" "depo-provera-labeling-update-2026" "Depo-Provera Labeling Update (2026)" "Update stream baseline." "Update placeholder for Depo-Provera labeling monitoring."
  ensure_cpt_entry "med_update" "dupixent-research-update-2026" "Dupixent Research Update (2026)" "Update stream baseline." "Update placeholder for Dupixent research tracking."

  ensure_cpt_entry "med_faq" "case-review-faq" "How does case review work?" "FAQ placeholder." "FAQ placeholder answer."
  ensure_cpt_entry "med_profile" "medlaw-editorial-desk" "MedLaw Editorial Desk" "Profile placeholder." "Profile placeholder content."

  wp rewrite flush --hard >/dev/null

  echo "Seed complete. Front page ID: ${home_id}"
}

main "$@"
