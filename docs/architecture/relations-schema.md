# Relations Schema

Table: `wp_medlaw_relations`

## Columns

- `id` (bigint unsigned, primary key, auto increment)
- `from_type` (varchar 32, indexed)
- `from_id` (bigint unsigned, indexed)
- `to_type` (varchar 32, indexed)
- `to_id` (bigint unsigned, indexed)
- `relation_type` (varchar 64, indexed)
- `sort_order` (int, default 0)
- `note` (text, nullable)
- `lang` (varchar 8, default `en`)
- `created_at` (datetime)
- `updated_at` (datetime)

## Indexes

- `idx_from`: (`from_type`, `from_id`, `relation_type`, `lang`, `sort_order`)
- `idx_to`: (`to_type`, `to_id`, `relation_type`, `lang`, `sort_order`)
- `uniq_edge`: (`from_type`, `from_id`, `to_type`, `to_id`, `relation_type`, `lang`)

## Relation Types (initial)

- `topic_featured_product`
- `topic_related_injury`
- `topic_related_litigation`
- `topic_featured_update`
- `product_related_injury`
- `product_related_litigation`
- `product_related_update`
- `product_related_faq`
- `injury_related_faq`
- `litigation_related_faq`

## Rules

- All relations are directional.
- Bidirectional behavior is created by writing both edges explicitly when needed.
- `sort_order` is required for featured lists.
