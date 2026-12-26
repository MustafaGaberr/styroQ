# Archived Legacy Migrations (January–February 2025)

This directory archives the 12 unrecorded table-creation migration files dated January and February 2025. Their corresponding tables already existed in production, and the original files are preserved here verbatim without modification.

## Exclusion From Laravel & CI/CD

- Because these files live outside `database/migrations/`, Laravel's default migration discovery automatically ignores them.
- **Do not** pass `--path=database/legacy-migrations/2025` (or any parent path) to `php artisan migrate`, `migrate:rollback`, or CI/CD deployment scripts.
- **Do not** manually insert records for these files into the production `migrations` table.

## Fresh Database Installations

Running `database/migrations/` alone on an empty database is **insufficient** to stand up StyroQ. Fresh environments must initialize from a verified production schema baseline dump or restore the existing schema before running subsequent migrations in `database/migrations/`.

## Production Schema Audit Summary (2026-12-26)

### Exact matches (6)
- `2025_01_01_000001_create_tags_table.php` (`tags`)
- `2025_02_12_000000_create_admins_table.php` (`admins`)
- `2025_02_27_150111_create_shop_carts_table.php` (`shop_carts`)
- `2025_02_27_150111_create_shop_countries_table.php` (`shop_countries`)
- `2025_02_27_150111_create_shop_order_details_table.php` (`shop_order_details`)
- `2025_02_27_150111_create_shop_shipping_methods_table.php` (`shop_shipping_methods`)

### Compatible additive supersets (3)
- `2025_01_01_000000_create_categories_table.php` (`post_categories`): extra nullable `name_en` (`varchar(200)`) in production. Note: `down()` mistakenly calls `dropIfExists('categories')` instead of `post_categories`.
- `2025_02_27_150111_create_shop_categories_table.php` (`shop_categories`): extra nullable SEO columns (`meta_title`, `meta_title_en`, `meta_description`, `meta_description_en`, `meta_keywords`).
- `2025_02_27_150111_create_shop_products_table.php` (`shop_products`): extra `discount` (`decimal(10,3) NOT NULL DEFAULT 0.000`) and nullable `box_models` (`varchar(255)`).

### Structural schema discrepancies (3)
- `2025_01_01_000002_create_posts_table.php` (`posts`): `author_id` is nullable in production vs `NOT NULL` in migration; both foreign key constraints (`users`, `categories`) are absent in production (only indexes exist, and the migration FK also referenced `categories` instead of `post_categories`); production adds `title_en`, `excerpt_en`, `body_en`, `image` (`NOT NULL`), `meta_title_en`, `meta_description_en`, and `meta_keyword` (`utf32_general_ci`).
- `2025_01_01_000003_create_post_tag_table.php` (`post_tag`): both foreign key constraints (`posts`, `tags`) are absent in production (only primary key and `post_tag_tag_id_foreign` index exist).
- `2025_02_27_150111_create_shop_orders_table.php` (`shop_orders`): column name drift (`f_name`/`l_name` in migration vs `fname`/`lname` in production and live application code), plus legacy columns (`company`, `mf_session`) and December 2026 migrated columns.
