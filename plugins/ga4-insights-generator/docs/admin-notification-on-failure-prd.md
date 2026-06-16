# Admin Email Notification for Report Generation/Sharing Failures - PRD

---

## **Feature Overview**

Add a feature to the GA4 Insights Generator plugin that allows the admin to specify up to 3 email addresses (comma-separated) in the plugin's settings. If any of the following processes fail at any step, an email notification is sent to these addresses with the user email, property name (if available), and the reason for failure:

- **Frontend report generation** (from user sign-in to displaying the report)
- **Weekly update report generation**
- **Weekly update report sharing to subscribers**

Debug logs should be added at each step. No existing functionality should be disturbed.

---

## **Current Plugin Architecture (Summary of Findings)**

### **Settings Page:**
- Implemented in `admin/partials/ga4-insights-admin-settings.php` and registered via `class-ga4-insights-admin.php`.
- Settings are registered in `register_settings()` and rendered via dedicated render methods.

### **Report Generation:**
- Main logic in `includes/class-ga4-insights-report-generator.php` and `class-ga4-insights-weekly-reports.php`.
- Frontend and weekly reports use `generate_report()` and related methods.
- Failures are returned as `WP_Error` objects.

### **Email Handling:**
- Managed by `includes/class-ga4-insights-email-handler.php`.
- Email logs are written via `includes/class-ga4-insights-email-log-handler.php` to a custom DB table.
- Email logs are displayed in the "Logs" admin page.

### **Admin Pages:**
- "Logs", "Users", "Subscribers" pages are in `admin/partials/`.
- All use DB queries to display status, errors, and actions.

---

## **Implementation Steps**

### 1. **Settings Page: Add Admin Email Field**
- Add a new settings field to the plugin settings page for up to 3 admin email addresses (comma-separated).
- Validate and sanitize input (max 3, valid emails, comma-separated).
- Store in a new option: `ga4_insights_admin_notification_emails`.

### 2. **Failure Detection Points**

#### **Frontend Report Generation:**
In `class-ga4-insights-report-generator.php` and related AJAX handlers, detect any `WP_Error` or exception during:
- Google sign-in
- Data fetch
- OpenAI call
- Report storage
- Report rendering
- User navigation away or refresh (if detectable)

#### **Weekly Update Report Generation:**
In `class-ga4-insights-weekly-reports.php`, detect any `WP_Error` or exception during:
- Scheduled cron job
- Data fetch
- Report generation
- Email sending

#### **Weekly Update Report Sharing:**
In `class-ga4-insights-email-handler.php` and weekly reports, detect any `WP_Error` or exception during:
- Email send attempts to subscribers

### 3. **Notification Logic**
- On failure at any of the above points:
  - Compose an email to the admin notification addresses.
  - Include:
    - User email (if available)
    - Property name (if available)
    - Reason for failure (error message, exception, or context)
    - Step where failure occurred (e.g., "OpenAI API call", "GA4 data fetch", "User navigation away")
  - Use the existing email handler for sending.
  - Log the notification in the email log table as type `admin_alert`.

### 4. **Debug Logging**
- At each step of the report generation and sharing process, add debug logs using `error_log()` and/or the plugin's logging system.
- Ensure logs include enough context to trace the failure.

### 5. **No Disturbance to Existing Functionality**
- All new code must be additive and not modify existing logic unless necessary for error detection.
- All hooks, filters, and actions must remain backward compatible.

### 6. **Testing & Edge Cases**
- Test with:
  - Invalid admin email input (more than 3, invalid format)
  - Failures at each step (simulate OpenAI, DB, network, and user navigation errors)
  - No admin emails set (fail gracefully, log only)
  - Multiple failures in a short period (rate limit notifications if needed)

### 7. **Documentation**
- Update plugin documentation to describe the new feature and how to configure admin notification emails.

---

## **File/Function Touchpoints**

- `admin/class-ga4-insights-admin.php`  
  - Register and render new settings field.
- `admin/partials/ga4-insights-admin-settings.php`  
  - Add field to settings form.
- `includes/class-ga4-insights-report-generator.php`  
  - Add failure detection and notification logic.
- `includes/class-ga4-insights-weekly-reports.php`  
  - Add failure detection and notification logic.
- `includes/class-ga4-insights-email-handler.php`  
  - Add method to send admin notification emails.
- `includes/class-ga4-insights-email-log-handler.php`  
  - Log admin alert emails.

---

## **Sample Email Content**

> **Subject:** GA4 Insights Report Generation Failure  
> **Body:**  
> - **User Email:** user@example.com  
> - **Property Name:** Example Property  
> - **Failure Step:** OpenAI API Call  
> - **Reason:** OpenAI API returned error: "Quota exceeded"  
> - **Timestamp:** 2024-06-XX XX:XX:XX

---

## **Implementation Priority**

1. **High Priority:** Settings field addition and validation
2. **High Priority:** Failure detection in report generation
3. **Medium Priority:** Email notification system
4. **Medium Priority:** Debug logging enhancement
5. **Low Priority:** Documentation updates

---

## **Success Criteria**

- [ ] Admin can configure up to 3 email addresses in settings
- [ ] Email notifications are sent on any report generation failure
- [ ] Email notifications are sent on any report sharing failure
- [ ] Debug logs are added at each step
- [ ] No existing functionality is broken
- [ ] All edge cases are handled gracefully
- [ ] Documentation is updated

---

*This PRD was created on: 2024-12-19* 