# Prompt Optimizer Styling Guide

## Table of Contents
1. [Container Layout](#container-layout)
2. [Input Section](#input-section)
3. [Analysis Section](#analysis-section)
4. [History Section](#history-section)
5. [Score Indicators](#score-indicators)
6. [Interactive Elements](#interactive-elements)
7. [Notifications](#notifications)
8. [Loading States](#loading-states)

## Container Layout
- Maximum width: 1200px
- Margin: 20px top and bottom
- Each section uses:
  - White background
  - Light border (#ccd0d4)
  - 4px border radius
  - 20px padding
  - Consistent spacing between sections (30px)

## Input Section
### Textarea
- Full width (100%)
- 10px vertical margins
- 15px padding
- 14px font size
- 1.5 line height
- Minimum height: 150px
- Vertical resize enabled
- Border color: #ccd0d4

## Analysis Section
### Overall Score
- Centered text
- 20px padding
- 30px bottom margin
- 4px border radius
- 24px font size
- Bold text
- White text color

### Analysis Items
- 25px bottom margin and padding
- Light border bottom (#eee)
- Last item has no border
- Headers:
  - No top/bottom margin
  - Dark color (#23282d)
  - Flex display for score alignment

## History Section
### History Items
- Flex display layout
- 15px padding
- Light border bottom (#eee)
- Last item has no border
- Three-column layout:
  1. Prompt preview (flex: 1)
  2. Score indicator
  3. Load button

## Score Indicators
Three color schemes for different score ranges:
1. Good (≥8):
   - Background: #46b450 (green)
   - Color: white
2. Warning (5-7):
   - Background: #ffb900 (yellow)
   - Color: white
3. Poor (<5):
   - Background: #dc3232 (red)
   - Color: white

Common properties:
- 5px horizontal, 10px vertical padding
- 4px border radius
- Bold font
- 14px font size

## Interactive Elements
### Buttons
- WordPress default button styles
- Primary button for "Analyze"
- Secondary button for "Load"

### Hover States
- Default WordPress button hover effects
- Cursor changes to pointer
- Slight opacity change

## Notifications
### Error Notices
- No margin
- 12px padding
- 4px left border (red #dc3232)
- White background
- Clear paragraph margins

## Loading States
### Button Loading Animation
- Color becomes transparent
- Disabled pointer events
- Centered loading spinner:
  - 16x16px size
  - 2px border
  - White top border
  - Semi-transparent remaining border
  - Infinite rotation animation
- Animation properties:
  - 1 second duration
  - Ease-in-out timing
  - 360-degree rotation

## CSS Variables (Future Implementation)
Suggested variables for consistent theming: 