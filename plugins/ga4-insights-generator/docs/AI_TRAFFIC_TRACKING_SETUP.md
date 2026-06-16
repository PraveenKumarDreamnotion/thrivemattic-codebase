# AI Traffic Insights Guide

The GA4 Insights Generator surfaces traffic that originates from popular AI assistants without requiring any additional instrumentation inside a Google Analytics 4 property.

## How Detection Works

- The plugin analyses standard GA4 session data (e.g., `sessionSource`, `sessionMedium`, landing pages and engagement metrics).
- Sources that contain well-known AI assistant hosts—such as `chatgpt.com`, `chat.openai.com`, `perplexity.ai`, `gemini.google.com`, `claude.ai`, `you.com`, `copilot.microsoft.com`, and similar domains—are grouped together as **AI Traffic**.
- All processing happens server-side via the GA4 Data API, so no custom JavaScript, custom dimensions, or additional GTM setup is required.

This approach aligns with the guidance in industry research (for example, [Dana DiTomaso’s write-up on tracking AI-driven clicks in GA4](https://kpplaybook.com/resources/how-to-track-traffic-from-aio-featured-snippets-paa-results-ga4/)) while avoiding any dependency on property-level changes that might not be feasible for client accounts.

## Prerequisites

1. The site must already be collecting GA4 data (standard pageview tracking).
2. The GA4 property should allow referral information to flow through (no filters that strip referrers from AI tools).
3. The plugin must have valid OAuth access to read GA4 reports for the property.

No additional scripts, events, or custom dimensions are required.

## Verifying the Data

1. Use GA4’s **Traffic acquisition** or **Explore** reports, add `Session source` as the dimension and search for domains such as `chatgpt`, `perplexity`, `gemini`, `claude`, `you.com`, or `copilot` to confirm that GA4 is receiving these referrals.
2. Generate a report using the plugin—an **AI Traffic Insights** section will appear automatically when matching sessions exist for the selected date range.
3. The section includes:
   - Total sessions, users, page views, engagement rate, and conversions attributable to AI assistants.
   - Top AI referrers (source/medium breakdown).
   - Top landing pages reached from AI assistants.

## Troubleshooting

- **No AI traffic showing:** Extend the date range or confirm the property actually receives visits from the tracked sources. Many GA4 properties simply have no AI referrals yet.
- **Unexpected sources:** The plugin matches on partial host names. If you see false positives (e.g., internal systems that contain “ai”), consider adding GA4 filters or adjusting acquisition rules to exclude them.
- **Missing conversions:** GA4 only returns conversion metrics when conversions are configured for the property. Otherwise, the conversions column will remain zero.
- **Still not seeing data:** Double-check OAuth permissions and confirm the connected Google account can access the GA4 Data API for the selected property.

## Extending the Source List

The source list lives in `includes/class-ga4-insights-ai-traffic.php`. If new AI assistants begin sending traffic, add their host/brand patterns to the `AI_SOURCES` constant to include them in future reports.

## Support

1. Review the plugin error logs (`WP_DEBUG_LOG`) for GA4 API response details.
2. Confirm the OAuth token is valid via **Settings → GA4 Insights → Google Connection**.
3. Regenerate a report once you have verified that GA4 contains referral rows for the desired AI hosts.

For deeper analysis on AI-related referral patterns, consult the resources linked above or run a GA4 Explore report that mixes `sessionSource`, `sessionMedium`, `deviceCategory`, and landing pages to create additional lenses on the data.
