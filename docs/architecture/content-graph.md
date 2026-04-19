# Content Graph

## Entity Model

- `Topic`
- `Product`
- `Injury`
- `Litigation`
- `Update`
- `FAQ`
- `Profile`

## Graph Rules

- Topic links to Product, Injury, Litigation, Update, FAQ.
- Product links to Injury, Litigation, Update, FAQ.
- Injury links to Product, Update, FAQ.
- Litigation links to Product, Update, FAQ.
- Update can link to Topic/Product/Injury/Litigation.
- Profile can link to Topic/Product for expertise mapping.

## Ordering Rules

- Relations support custom order.
- Featured relation entries are first-class and not inferred by publish date.

## Language Rules

- Relations are locale-aware (`en`/`zh`).
- Initial policy keeps slugs stable across locales.
