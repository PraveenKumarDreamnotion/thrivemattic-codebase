# OpenAI API Integration Plan for WordPress Plugin

## 1. Plan the Integration
- Determine the exact OpenAI API endpoints and models you'll use.
- Plan for secure storage of the API key.
- Decide on the user interface for managing the API key.

## 2. Create the Settings Page
- Add a submenu item under your plugin's main menu.
- Create a settings page with a form for the API key.
- Use WordPress Settings API for managing options.

## 3. Implement Secure Key Storage
- Use `update_option()` with the third parameter set to true for autoloading.
- Consider encrypting the key before storage for added security.

## 4. Add Key Validation
- Create an AJAX endpoint for key validation.
- Use `wp_remote_post()` to make a test call to OpenAI API.
- Ensure proper error handling and user feedback.

## 5. Implement Key Management UI
- Add fields for entering, updating, and deleting the API key.
- Use JavaScript for real-time validation and feedback.
- Implement proper nonce checks and user capability checks.

## 6. Create OpenAI Integration Class
- Develop a separate class for OpenAI API interactions.
- Include methods for different API calls (completions, edits, etc.).
- Handle API responses and errors consistently.

## 7. Enhance Error Handling and Logging
- Implement comprehensive error handling for API calls.
- Add logging for failed API requests (consider using WP_DEBUG_LOG).

## 8. Optimize Performance
- Cache API responses where appropriate.
- Consider implementing rate limiting to prevent API overuse.

## 9. Implement Fallback Mechanisms
- Have fallback options if the API is unavailable or the key is invalid.

## 10. Security Considerations
- Sanitize and validate all user inputs.
- Use WordPress nonces for form submissions and AJAX calls.
- Implement proper user capability checks for all admin actions.

## 11. Internationalization
- Make all user-facing strings translatable.
- Use `load_plugin_textdomain()` for loading translations.

## 12. Documentation
- Add inline documentation for all functions and classes.
- Create user documentation explaining how to obtain and use the OpenAI API key.

## 13. Testing
- Test the integration thoroughly, including error cases.
- Verify behavior when the API is slow or unresponsive.

## 14. Compliance
- Ensure compliance with OpenAI's terms of service.
- Consider GDPR implications if storing any user data.

By following these steps, you can create a more robust, secure, and user-friendly OpenAI API integration for your WordPress plugin, avoiding common pitfalls and ensuring a smoother implementation process.


## 15. Implement Titles-Meta Sub-page

### Title Structure
- Create a "Title Structure" field with dropdown menus to build the structure.
- Include basic variables like site name, page name, category, and others from Yoast SEO's snippet variables.  https://yoast.com/help/list-available-snippet-variables-yoast-seo/#basic-variables
- Add a "-" separator variable.
- Add a "|" separator variable.

### Title Character Limit Calculation
- Implement a system to calculate the available characters for AI-generated text based on:
  - Characters used in the title structure
  - Title character limit set by the user

### Meta Description Structure
- Apply the same approach as the title structure to meta descriptions.
- Create a "Meta Description Structure" field with similar functionality.

Add Title Structure and Meta Description Structure to the AI Prompt.

## 16. Bulk Editor for Titles and Descriptions (Sub Page)

### Functionality
- Create a bulk editor interface for post titles and page titles.
- Include an option to enable bulk editing for Custom Post Types (CPTs).
- Enable bulk editing by default for Posts and Pages.

### User Interface
- Display a table of posts with options to:
  - Select multiple posts/pages/CPTs
  - Filter by content types, categories, and tags
- Provide a button to edit title and meta description for each post via a popup.

### Bulk Editing Process
- When multiple posts are selected:
  - Show an alert about bulk editing and its implications
  - Display title structure and meta description structure boxes above the table
  - Use placeholder dropdowns for information input for creating the title and meta description structure

### Duplicate Title Prevention
- Implement a system to prevent duplicate titles across posts
- Suggest using date variables, serial numbers, or other unique identifiers

## 17. Plugin Security and Access Control

### Password Protection
- Implement password protection for all plugin pages and sub-pages.

### Google Authentication
- Set up Google authentication for the plugin.
- Restrict access to users with dreamnotion.com Google accounts only.

## 18. Testing and Quality Assurance
- Thoroughly test all new features, especially the bulk editor and title/meta structure builders.
- Ensure proper functioning of the character limit calculation system.
- Verify the security measures, including password protection and Google authentication.

## 19. User Documentation
- Create comprehensive documentation for the new features:
  - How to use the title and meta description structure builders
  - Guidelines for bulk editing
  - Instructions for setting up and using Google authentication

## 20. Performance Optimization
- Optimize the bulk editor for handling large numbers of posts efficiently.
- Implement caching where appropriate to improve load times.

## 21. Compliance and Data Protection
- Ensure all new features comply with relevant data protection regulations (e.g., GDPR).
- Update privacy policy to reflect any new data handling practices.

## 2024-11-05: Title and Meta Structure Builder Implementation Plan

### 1. Create Settings Interface
- Add new submenu page "Title & Meta Structure"
- Create form with two main sections:
  - Title Structure Builder
  - Meta Description Structure Builder

### 2. Title Structure Components
#### Variables Implementation
- Basic Variables:
  - %site_name% - Website name
  - %page_name% - Current page/post title
  - %category% - Primary category
  - %ai_generated% - Placeholder for AI content
  - %separator% - Choice of " | " or " - "
  - %primary_term% - Primary term for taxonomies
  - %date% - Publication date
  - %id% - Post ID for uniqueness

#### UI Elements
- Dropdown menu for selecting variables
- "Add Variable" button to insert at cursor position
- Live preview of structure
- Character count display:
  - Total characters used
  - Available characters for AI content
  - Visual indicator (green/yellow/red) for length status

### 3. Meta Description Structure
#### Variables Implementation
- Include all title variables
- Additional variables:
  - %excerpt% - Post excerpt
  - %tags% - Post tags
  - %focus_keyword% - SEO focus keyword

#### UI Elements
- Similar interface to title structure
- Separate character limit settings
- Expanded preview area for longer text

### 4. Structure Validation
- Implement validation rules:
  - Required %ai_generated% placeholder
  - Maximum one of each variable type
  - Valid separator placement
  - Character limit warnings
  - Structure syntax validation

### 5. Database Updates
- Add new options:
  - ai_title_meta_title_structure
  - ai_title_meta_description_structure
  - ai_title_meta_title_char_limit
  - ai_title_meta_description_char_limit
  - ai_title_meta_separator_type

### 6. JavaScript Functionality
- Real-time structure preview
- Dynamic character counting
- Variable insertion at cursor position
- Validation feedback
- Error highlighting
- Undo/redo functionality

### 7. Integration with OpenAI
- Update prompt generation to include structure
- Modify response handling to fit structure
- Implement length constraints in API requests
- Add structure-aware error handling

### 8. SEO Plugin Integration
- Add compatibility with:
  - Yoast SEO
  - Rank Math
  - All in One SEO
  - The SEO Framework
- Structure variable mapping to each plugin

### 9. Testing Plan
- Unit tests for structure parsing
- Integration tests with SEO plugins
- Validation testing
- Character limit accuracy
- Preview functionality
- Error handling
- Cross-browser compatibility

### 10. Documentation Updates
- Add new section in README.md
- Create help tooltips for variables
- Add inline code documentation
- Create user guide for structure building

### 11. Performance Considerations
- Optimize JavaScript for real-time preview
- Cache structure parsing results
- Minimize DOM updates
- Implement debouncing for live preview

### 12. Security Measures
- Sanitize structure input
- Validate variable syntax
- Escape output in preview
- Add nonce verification
- Implement capability checks

Would you like me to:
1. Proceed with generating the code for any specific part of this plan?
2. Modify any aspects of the plan?
3. Add more detail to any section?