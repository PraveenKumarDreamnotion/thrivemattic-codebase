# Private University Marketing Research (PUMR)

## Plugin Overview
This plugin provides admin-only tools to import and export university research data using CSV files. Data is stored in a dedicated custom table and keyed by the university slug to prevent duplicates.

## Folder Structure
- `pumr-university-research.php` (main plugin bootstrap)
- `includes/` (core classes for database, CSV, and admin logic)
- `admin/` (admin views)
- `assets/` (admin assets)
- `docs/` (phase notes)
- `README.md` (this file)

## Database Schema
Table name: `{prefix}pumr_universities`

Primary key: `id`
Unique key: `slug`
Timestamps: `created_at`, `updated_at`

CSV-mapped columns:
```
university_name
university_type
city
state
website_url
slug
admission_score
admission_tier
rank
percentile_rank
ai_visibility_score
content_completeness_score
content_depth_score
ux_navigation_score
technical_excellence_score
lighthouse_performance
lighthouse_seo
lighthouse_accessibility
lighthouse_best_practices
lighthouse_overall
reddit_posts_found
reddit_sentiment
reddit_sentiment_score
chatgpt_mentions
chatgpt_sentiment
serp_position
serp_top_3
serp_top_10
social_presence
wikipedia_present
edu_platform_count
cms
server
is_wordpress
has_google_analytics
uses_cdn
uses_modern_framework
total_website_pages
entry_points
categories_found
has_application_form
has_fee_information
has_deadline_info
has_requirements_info
has_financial_aid_info
competitor_1_name
competitor_1_match_score
competitor_1_tier
competitor_1_admission_score
competitor_2_name
competitor_2_match_score
competitor_2_tier
competitor_2_admission_score
competitor_3_name
competitor_3_match_score
competitor_3_tier
competitor_3_admission_score
competitor_4_name
competitor_4_match_score
competitor_4_tier
competitor_4_admission_score
competitor_5_name
competitor_5_match_score
competitor_5_tier
competitor_5_admission_score
competitor_6_name
competitor_6_match_score
competitor_6_tier
competitor_6_admission_score
competitor_7_name
competitor_7_match_score
competitor_7_tier
competitor_7_admission_score
competitor_count
top_competitor
frameworks
analytics_tools
cdn_providers
competitors_list
```

## CSV Format
- The CSV header must contain the columns listed above.
- Column order can vary; columns must match exactly by name.
- Competitor universities are imported as provided (no auto-calculation).

## Import/Export Behavior
- Import uses the `slug` column to insert new rows or update existing rows.
- Duplicate slugs are prevented by a unique key.
- Import is streamed line-by-line to handle large files safely.
- Export outputs all stored rows in the canonical column order shown above.

## Assumptions Made
- `university_type` is treated as the discipline/category on the dashboard summary.
- All CSV values are stored as text to preserve import/export fidelity.
- The provided CSV header is the source of truth for the table schema.

## Notes for Phase 2
- Add frontend report card templates that read from `{prefix}pumr_universities`.
- Consider caching and pagination for large datasets.
- Add filters for university type, location, and competitor sets.


## Frontend Feature (Phase 2)
- Shortcode: [search_university_and_report_card]
- Documentation: docs/frontend.md
- Frontend branding: use the `pumr_brand_colors` filter to customize UI colors.
- PDF branding: use the `pumr_pdf_brand_colors` filter to customize cover and chart colors.
- PDF logo: place your logo at `assets/img/pumr-logo.jpg` (preferred) or `assets/img/pumr-logo.png`, or set `PUMR_PDF_LOGO_PATH` / `pumr_pdf_logo_path` to point to a logo file.
