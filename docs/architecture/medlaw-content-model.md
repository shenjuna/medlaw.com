# MedLaw Content Model

## Post Types

- `med_topic`
- `med_product`
- `med_injury`
- `med_litigation`
- `med_update`
- `med_faq`
- `med_profile`

## Taxonomies

- `med_topic_area`
- `med_product_type`
- `med_injury_system`
- `med_diagnosis_type`
- `med_litigation_stage`
- `med_jurisdiction`
- `med_update_type`
- `med_faq_group`
- `med_language_capability`

## Relation Layer

- Custom table: `wp_medlaw_relations`
- Directional edges with relation type and sort order
- Locale-aware relations to support bilingual curation
