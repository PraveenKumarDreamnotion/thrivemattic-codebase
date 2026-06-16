# Prompt Framework Update - Senior Consultant Approach

## Overview

Updated all prompts (Analytics Overview, Individual Metrics, and Batch Metrics) to use a comprehensive senior digital analytics consultant framework with dynamic context awareness.

## Changes Made

### 1. Analytics Overview Prompt (`get_system_prompt()`)

**Location**: `includes/class-ga4-insights-openai.php`

**Key Updates**:
- ✅ Made dynamic with context from database and analytics data
- ✅ Automatically detects website type from database
- ✅ Maps website type to business goal (e-commerce → sales, corporate → lead generation, etc.)
- ✅ Extracts date ranges from analytics data
- ✅ Determines site maturity based on user volume
- ✅ Uses the complete senior consultant framework

**Dynamic Context**:
- Website type: Retrieved from `wp_ga4_insights_auth_details` table
- Business goal: Mapped from website type
- Analysis period: Extracted from `analytics_data['dateRanges']`
- Comparison period: Extracted from `analytics_data['comparison_data']['dateRanges']`
- Site maturity: Calculated from total users (< 1000 = new, else established)

### 2. Batch Metric Insights Prompt (`generate_batch_metric_insights()`)

**Location**: `includes/class-ga4-insights-openai.php`

**Key Updates**:
- ✅ Uses senior consultant persona
- ✅ Includes website type and business goal context
- ✅ Applies analysis framework (Primary story, Root cause, Business impact)
- ✅ Quality checklist included
- ✅ Style guidelines for narrative-driven insights

**Framework Applied**:
1. Identify PRIMARY story for each metric
2. Apply root cause thinking
3. Assess business impact

### 3. Individual Metric Insights Prompt (`generate_single_metric_insight()`)

**Location**: `includes/class-ga4-insights-openai.php`

**Key Updates**:
- ✅ Uses senior consultant persona
- ✅ Includes website type and business goal context
- ✅ Applies same analysis framework
- ✅ Quality checklist included
- ✅ Focused on single metric but with full framework

## Prompt Structure

All prompts now follow this structure:

```
You are a senior digital analytics consultant with 15 years of experience.

CONTEXT:
- Website type: [Dynamic]
- Business goal: [Dynamic]
- Analysis period: [Dynamic]
- Comparison period: [Dynamic]
- Site maturity: [Dynamic]

ANALYSIS FRAMEWORK:
1. Identify the PRIMARY story
2. Apply root cause analysis
3. Assess business impact

OUTPUT REQUIREMENTS:
[Specific format requirements]

STYLE GUIDELINES:
[Writing style requirements]

QUALITY CHECKLIST:
[Quality assurance checks]
```

## Business Goal Mapping

Website types are automatically mapped to business goals:

| Website Type | Business Goal |
|-------------|---------------|
| e-commerce | sales |
| corporate | lead generation |
| educational | engagement |
| blog | engagement |
| news | engagement |
| portfolio | engagement |
| forum | engagement |
| wiki | engagement |
| social | engagement |
| unknown | engagement |

## Context Detection

### Website Type
- Retrieved from `wp_ga4_insights_auth_details` table
- Uses `website_type` column
- Falls back to 'unknown' if not found

### Date Ranges
- Extracted from `analytics_data['dateRanges'][0]`
- Comparison period from `analytics_data['comparison_data']['dateRanges'][0]`
- Formatted as "YYYY-MM-DD to YYYY-MM-DD"

### Site Maturity
- Calculated from total users in analytics data
- < 1000 users = "new"
- ≥ 1000 users = "established"

## Benefits

### 1. **Context-Aware Analysis**
- Insights are tailored to website type
- Business goals inform recommendations
- Date ranges provide temporal context

### 2. **Consistent Framework**
- All prompts use the same analysis approach
- Unified quality standards
- Coherent narrative style

### 3. **Better Insights**
- Root cause analysis built-in
- Business impact assessment
- Specific, actionable recommendations

### 4. **Professional Quality**
- Senior consultant persona
- 15 years of experience framing
- Executive-level communication

## Example Output

**Before** (Generic):
```
"Page views increased. Focus on user engagement."
```

**After** (Context-Aware):
```
"Page views increased by 21.19% (1,144 vs 944) for this E-commerce site 
focused on sales. This suggests successful marketing campaigns or seasonal 
trends. Optimize top-performing product pages by adding clear CTAs and 
reducing checkout friction. Expected impact: 15-25% increase in conversion 
rate from high-traffic pages, directly affecting sales revenue."
```

## Testing

To verify the improvements:

1. **Check Context Detection**:
   - Verify website type is retrieved from database
   - Check date ranges are extracted correctly
   - Confirm business goal mapping works

2. **Review Insights Quality**:
   - Look for specific numbers and percentages
   - Verify recommendations are concrete and actionable
   - Check that insights relate to business goals

3. **Check Debug Logs**:
   - Review `debug.log` for prompt content
   - Verify context is included in system prompts
   - Check that all three prompt types use the framework

## Backward Compatibility

✅ All changes are backward compatible
✅ Falls back to defaults if context unavailable
✅ Existing functionality unchanged
✅ Only prompt content improved

## Summary

All prompts now use:
- ✅ Senior consultant persona (15 years experience)
- ✅ Dynamic context (website type, business goal, dates, maturity)
- ✅ Analysis framework (Primary story, Root cause, Business impact)
- ✅ Quality checklist
- ✅ Style guidelines
- ✅ Narrative-driven approach

This ensures consistent, high-quality, context-aware insights across all report generation scenarios.

