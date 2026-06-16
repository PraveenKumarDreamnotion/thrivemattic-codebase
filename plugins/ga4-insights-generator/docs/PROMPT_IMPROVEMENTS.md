# Prompt Improvements for Metric Insights

## Overview

Enhanced the prompts used for generating individual and batch metric insights to produce more specific, actionable, and data-driven content instead of generic fallback-like responses.

## Problem Identified

The original prompts were too basic and resulted in generic insights that looked like fallback content:
- Minimal context provided
- No specific guidance on what makes a good insight
- No instructions to avoid generic statements
- Missing emphasis on data-driven analysis

## Changes Made

### 1. Individual Metric Prompt Enhancement

**Location**: `generate_single_metric_insight()` method in `class-ga4-insights-openai.php`

**Before**:
```php
System: "You are an analytics expert. Provide a concise analysis..."
User: "Analyze this Google Analytics 4 metric:
Metric: {label}
Current Value: {value}
..."
```

**After**:
```php
System: "You are an analytics expert specializing in Google Analytics 4. 
Analyze GA4 metrics and provide insights in the exact JSON format specified. 
Keep each section under 50 words. Make insights actionable, specific, and 
data-driven. Avoid generic recommendations - provide concrete actions based 
on the actual metric values and trends."

User: "Analyze the following Google Analytics 4 metric and provide insights 
in this exact JSON format:

{
  "description": "current state and trend analysis",
  "action": "recommended action",
  "impact": "expected impact"
}

For this metric, provide:
- description: Current state and trend analysis (under 50 words). Include 
  specific numbers, percentages, and what they indicate about performance.
- action: Specific recommended action based on the metric's performance 
  (under 50 words). Be concrete and actionable.
- impact: Expected impact of the recommended action (under 50 words). 
  Explain the business value.

Metric to analyze:

Metric: {label}
Current Value: {value}
Previous Value: {previous}
Change: {percentage}%

Provide specific, actionable insights. Avoid generic statements. Focus on 
what the numbers mean and what should be done about them."
```

### 2. Batch Metric Prompt Enhancement

**Location**: `generate_batch_metric_insights()` method in `class-ga4-insights-openai.php`

**Before**:
```php
System: "You are an analytics expert. Analyze multiple GA4 metrics..."
User: "For each metric, provide:
- description: Current state and trend (under 50 words)
- action: Specific recommended action (under 50 words)
- impact: Expected impact of the action (under 50 words)"
```

**After**:
```php
System: "You are an analytics expert specializing in Google Analytics 4. 
Analyze multiple GA4 metrics and provide insights in the exact JSON format 
specified. Keep each section under 50 words. Make insights actionable, 
specific, and data-driven. Avoid generic recommendations - provide concrete 
actions based on the actual metric values and trends. Include specific 
numbers and percentages in your analysis. Focus on what the numbers mean 
and what should be done about them."

User: "For each metric, provide:
- description: Current state and trend analysis (under 50 words). Include 
  specific numbers, percentages, and what they indicate about performance.
- action: Specific recommended action based on the metric's performance 
  (under 50 words). Be concrete and actionable. Avoid generic statements.
- impact: Expected impact of the recommended action (under 50 words). 
  Explain the business value and expected outcomes.

Important: Provide specific, actionable insights. Avoid generic statements 
like 'improve user experience' or 'increase engagement' without context. 
Focus on what the numbers mean and what should be done about them."
```

## Key Improvements

### 1. **More Specific System Prompt**
- Added "specializing in Google Analytics 4" for context
- Emphasized "actionable, specific, and data-driven"
- Explicitly instructed to "avoid generic recommendations"
- Added instruction to "include specific numbers and percentages"

### 2. **Enhanced User Prompt Structure**
- Shows exact JSON format expected
- Provides detailed instructions for each field
- Includes examples of what to avoid (generic statements)
- Emphasizes data-driven analysis

### 3. **Better Guidance**
- Clear instructions on what makes a good insight
- Examples of generic statements to avoid
- Emphasis on concrete actions based on actual values
- Focus on business value and expected outcomes

## Expected Results

With these improvements, the AI should generate:

✅ **Before**: "Page views have increased. Focus on user engagement."
✅ **After**: "Page views increased by 21.19% (1,144 vs 944), indicating higher content consumption. This suggests successful content strategy or marketing campaigns. Optimize top-performing pages for conversions by adding clear CTAs and reducing friction in the conversion path. Expected impact: 15-25% increase in conversion rate from these high-traffic pages."

### Characteristics of Improved Insights:

1. **Specific Numbers**: Includes actual values and percentages
2. **Context**: Explains what the numbers mean
3. **Concrete Actions**: Specific, actionable recommendations
4. **Business Value**: Explains expected impact with numbers
5. **Avoids Generic Statements**: No vague recommendations

## Testing

To verify the improvements:

1. Generate a new report and check the metric card insights
2. Look for specific numbers and percentages in descriptions
3. Verify actions are concrete and specific
4. Check that insights don't sound generic or template-like
5. Review `debug.log` to see the enhanced prompts being used

## Backward Compatibility

✅ All changes are backward compatible
✅ Fallback mechanism still works if API fails
✅ Existing functionality unchanged
✅ Only prompt content improved

## Summary

These prompt enhancements ensure that:
- Insights are specific and data-driven
- Recommendations are concrete and actionable
- Generic fallback-like content is avoided
- Business value is clearly explained
- Numbers and percentages are included in analysis

The improved prompts guide the AI to produce professional, insightful, and actionable metric analysis that provides real value to users.

