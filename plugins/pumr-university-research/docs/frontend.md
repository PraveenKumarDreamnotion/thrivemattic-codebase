# Frontend - University Report Card

## Frontend Flow
1. User searches for a university using the shortcode interface.
2. Results load live via AJAX from the custom table.
3. User selects a university to see a preview card.
4. User clicks "Access full report card" to reveal the Contact Form 7 form.
5. On successful CF7 submission, the plugin validates the email domain against the university website domain.
6. If valid, the full report is unlocked for the session and a PDF download link appears.

## Search Logic
- AJAX endpoint: `pumr_search_universities`
- Matches against `university_name` in `wp_pumr_universities` using a LIKE query.
- Returns top 10 matches ordered alphabetically.
- Loading and empty states are displayed in the UI.

## Preview Logic
- Uses AJAX endpoint `pumr_get_preview`.
- Displays identity fields (name, type, city, state, website).
- Metrics are masked and labeled as "Preview data" (no full values displayed).

## Brand Styling
- The preview layout uses CSS variables scoped to `.pumr-report-card`.
- Override colors via the `pumr_brand_colors` filter.
- Supported keys: `primary`, `accent`, `soft`, `border`, `text`, `muted`.

## Validation Logic
- CF7 submission triggers server-side validation via `wpcf7_mail_sent`.
- The email domain is compared to the university website domain from the database.
- If the domain does not match, the report remains locked and a message is shown:
  "Please submit the form using an email ID associated with your university domain."
- Unlock status is stored in a session-based transient (`pumr_unlock_{session}`) for 24 hours.

## Brevo Integration
- On successful CF7 submission, the plugin sends contact data to Brevo:
  - `NAME` -> `your-name`
  - `EMAIL` -> `your-email`
  - `UNIVERSITY_NAME` -> hidden `university_name`
- Endpoint: `https://api.brevo.com/v3/contacts`
- List ID: 18
- Uses `wp_remote_post()` with error logging when `WP_DEBUG` is true.
- The API key is defined in `pumr-university-research.php` and can be overridden via the `pumr_brevo_api_key` filter or a constant.

## PDF Generation
- Download endpoint: `pumr_download_pdf`
- Requires a valid nonce and an unlocked session.
- Uses an internal PDF builder with a branded cover page and score highlight bars.
- Includes university name, all metrics, and competitor data.
- Brand colors can be overridden with the `pumr_pdf_brand_colors` filter (RGB arrays, 0-1 values).
- To show a logo on the cover, place the file at `assets/img/pumr-logo.jpg` (preferred), `assets/img/pumr-logo.png`, or set `PUMR_PDF_LOGO_PATH` / the `pumr_pdf_logo_path` filter.

## Known Limitations
- PDF charts are simple bar visuals (no advanced charting library).
- Domain validation relies on `website_url` and supports subdomains of that host.
- Only one university is unlocked per session at a time.
- The API key is stored in the plugin file by default (move to `wp-config.php` in production).

## Phase 3 Suggestions
- Add richer PDF formatting (cover imagery, charts, branding assets).
- Support multiple allowed domains per university.
- Add rate limiting to search endpoint.
- Add caching for full report rendering.
- Add front-end filtering by university type, tier, and state.
