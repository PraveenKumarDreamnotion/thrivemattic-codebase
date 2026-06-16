# PRD: Transactional Log for Brevo Email Requests in GA4 Insights Generator

**Objective:**  
Implement a robust transactional logging system for all Brevo email requests (weekly update, report sharing, etc.) in the GA4 Insights Generator plugin.
- Log every Brevo email request and its response (success or failure) without affecting any existing plugin functionality.
- Add a new "Logs" admin page, similar to "Reports" or "Users", to view these logs.
- Display Brevo API responses in the WordPress `debug.log` file for debugging.
- **Log the full Brevo API error response (including quota/credit errors) to debug.log for all failed attempts.**
- **Ensure all failed email attempts (including due to credit exhaustion) are visible in both debug.log and the plugin's transactional log.**
- Ensure all changes are modular, maintainable, and do not interfere with current features or disturb any existing plugin functionality.

---

## 1. Requirements

### 1.1. Logging
- Log every Brevo email request and its response (success or error) to a custom database table (`wp_ga4_insights_email_logs`).
- Each log entry must include:
  - Timestamp
  - Email type (weekly update, report share, etc.)
  - Recipient email(s)
  - Request payload (JSON)
  - Brevo API response (success or error, full response body)
  - Status (success/failure)
  - Trigger source (frontend, cron, manual, etc.)
- **Log the full Brevo API error response (including quota/credit errors) to debug.log for all failed attempts.**
- **Ensure all failed email attempts (including due to credit exhaustion) are visible in both debug.log and the plugin's transactional log.**

### 1.2. Admin Logs Page
- Add a new submenu page "Logs" under the GA4 Insights menu in the WordPress admin.
- The Logs page should:
  - List all email log entries in a paginated table.
  - Allow filtering by status (success/failure), type, and date range.
  - Show details for each log (expandable row or modal).
  - Display the full Brevo API response and request payload for each entry.
  - Be styled consistently with existing admin pages.

### 1.3. Debug Log Integration
- Continue logging Brevo API responses and errors to `debug.log` using `error_log()`, as currently done.
- Ensure that both success and error responses are logged for traceability.
- **Log the full API response for all failed attempts, including quota/credit errors.**

### 1.4. No Side Effects
- All new code must be fully backward-compatible.
- No changes to existing email sending, reporting, or user management logic.
- All logging must be non-blocking and must not affect email delivery or user experience.
- **Do not disturb any existing functionality of the plugin.**

---

## 2. Implementation Steps

### 2.1. Database Table
- On plugin activation, create a new table `wp_ga4_insights_email_logs` with columns:
  - `id` (INT, PK, auto-increment)
  - `timestamp` (DATETIME)
  - `email_type` (VARCHAR)
  - `recipient` (VARCHAR)
  - `request_payload` (LONGTEXT)
  - `response_body` (LONGTEXT)
  - `status` (ENUM: success, failure)
  - `source` (VARCHAR)
- Add logic to check and update the table schema on plugin updates.

### 2.2. Logging Handler
- Create a new class `GA4_Insights\Email_Log_Handler` in `includes/class-ga4-insights-email-log-handler.php`.
- Provide a static method to log email transactions:
  - Accepts all required fields as parameters.
  - Inserts a new row into the log table.
- Update the Brevo email sending logic (`class-ga4-insights-brevo.php`) to call this logger after every API request, passing the request, response, status, and context.
- **Log the full Brevo API error response (including quota/credit errors) to debug.log for all failed attempts.**
- **Add robust error detection based on actual Brevo API responses, including quota/credit/limit errors.**
- **Always log failed attempts (including due to credit exhaustion) to both debug.log and the plugin's transactional log.**

### 2.3. Admin Logs Page
- Add a new submenu in `class-ga4-insights-admin.php`:
  - Menu title: "Logs"
  - Slug: `ga4-insights-logs`
  - Callback: `display_plugin_admin_logs`
- Create a new partial: `admin/partials/ga4-insights-admin-logs.php`
  - Display a paginated, filterable table of log entries.
  - Allow viewing full details for each log.
  - Use WordPress admin table styles for consistency.

### 2.4. Debug Log Output
- In `class-ga4-insights-brevo.php`, ensure all API responses (success and error) are logged to `debug.log` using `error_log()`.
- **Log the full API response for all failed attempts, including quota/credit errors.**
- Include the request and response bodies in the log for traceability.

### 2.5. Testing & QA
- Test all email flows (weekly, manual, frontend) to ensure logs are created.
- **Test with exhausted Brevo credits to ensure failed attempts are visible in both debug.log and the plugin's transactional log, and not in Brevo's transactional logs.**
- Verify that the Logs admin page displays entries correctly and filters work.
- Confirm that no existing functionality is affected.

---

## 3. Deliverables

- New DB table: `wp_ga4_insights_email_logs`
- New class: `includes/class-ga4-insights-email-log-handler.php`
- Updated Brevo handler: logs all email transactions, logs full API error responses, and robustly detects quota/credit errors
- New admin page: `Logs` (with partial: `admin/partials/ga4-insights-admin-logs.php`)
- PRD file: `docs/transactional-email-log-prd.md` (this document)

---

## 4. References

- [How to log and notify via email if a WordPress plugin is deactivated or deleted? (wp-staging.com)](https://wp-staging.com/how-to-log-and-notify-via-email-if-a-wordpress-plugin-is-deactivated-or-deleted/)
- [keima_wp-plugin_save-log (GitHub)](https://github.com/keima-in-vn/keima_wp-plugin_save-log)
- [Activity Log Manager (GitHub)](https://github.com/johnzenith/activitlogmanager-dev)
- [Brevo API Reference: Get Transactional Emails List](https://developers.brevo.com/reference/gettransacemailslist)
- [WordPress Debugging Guide](https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/)

---

**End of PRD** 