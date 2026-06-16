# PUMR University Research Plugin - Feature Documentation

This document provides a comprehensive guide to the frontend features and workflow for displaying university content, searching, report previews, form submission with OTP and domain validation, and full report access with PDF download in the PUMR University Research plugin.

---

## 1. Display All Content with `[search_university_and_report_card]` Shortcode

### Description
- The `[search_university_and_report_card]` shortcode is used to render the main university search and report card interface on the frontend.
- It displays:
  - A search input for universities
  - A list/grid of universities (all or filtered by search)
  - Report preview and access options

### Steps
1. Add the shortcode `[search_university_and_report_card]` to any page or post.
2. The plugin will enqueue necessary JS/CSS and render the search UI and results container.
3. All universities (or a default set) are displayed initially.

---

## 2. Search Functionality (`input#pumr-search-input`)

### Description
- The search input allows users to filter universities by name or keyword.
- Results update dynamically as the user types.

### Steps
1. User enters a query in the search box (`<input id="pumr-search-input">`).
2. JavaScript listens for input events and sends an AJAX request to fetch matching universities.
3. The results container updates to show only universities matching the search term.
4. If no results are found, a message is displayed.

---

## 3. Report Preview and "Access Full Report Card" Button

### Description
- Each university result includes a preview of the report card (summary or highlights).
- A button labeled "Access full report card" is shown for each university.

### Steps
1. User clicks the "Access full report card" button for a university.
2. A modal or section appears with a form (see next section) to collect user details.
3. After successful form submission and validation, the full report is displayed.

---

## 4. CF7 Fields and Form Submission with OTP & Domain Validation

### Description
- The form uses Contact Form 7 (CF7) fields to collect user information (e.g., name, email, phone).
- Submission triggers OTP (One-Time Password) verification and domain-based email validation.

### Steps
1. User fills out the form (fields: name, email, phone, etc.).
2. On submission:
   - The system checks if the email domain is allowed (e.g., only .edu or specific domains).
   - An OTP is sent to the provided email or phone.
3. User enters the OTP in the verification field.
4. If OTP and domain are valid, access to the full report is granted.
5. If validation fails, an error message is shown and access is denied.

---

## 5. Full Report Display with PDF Report Button

### Description
- After successful validation, the full university report is displayed to the user.
- A button labeled "Download PDF Report" is available.

### Steps
1. The full report card (detailed data, charts, etc.) is shown on the page or in a modal.
2. User clicks the "Download PDF Report" button.
3. The system generates and downloads a PDF version of the report (using server-side PDF generation).

---

## Summary Workflow Diagram

```mermaid
graph TD
    A[User visits page with shortcode] --> B[Sees search input and all universities]
    B --> C[User types in search box]
    C --> D[Filtered results shown]
    D --> E[Clicks 'Access full report card']
    E --> F[Form appears (CF7 fields)]
    F --> G[User submits form]
    G --> H[Domain & OTP validation]
    H -->|Valid| I[Show full report + PDF button]
    H -->|Invalid| J[Show error message]
    I --> K[User downloads PDF]
```

---

## Notes
- All AJAX and dynamic UI handled in `assets/js/pumr-frontend.js`.
- Shortcode and server logic in `includes/frontend/class-pumr-frontend.php`.
- PDF generation in `includes/frontend/class-pumr-pdf.php`.
- Form and validation logic may use additional hooks or custom endpoints.

---

For further details, refer to the code in the respective files and the README for setup instructions.
