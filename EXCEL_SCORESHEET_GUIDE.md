# Excel-Style Score Sheet Guide

## Overview

The Excel-style score sheet provides a spreadsheet-like interface for teachers to quickly enter student scores for all students in a class at once. This interface is similar to the Excel class record format and is optimized for rapid data entry.

## Features

### Score Entry
- **Spreadsheet Layout**: Students in rows, assessment activities in columns
- **Quick Entry**: Click on any cell to enter a score
- **Auto-Save**: Scores save automatically after a short delay
- **Visual Feedback**: 
  - Yellow highlighted cells indicate missing scores
  - White cells indicate scores that have been entered
  - Red text shows error messages

### Grade Calculations
- **Real-time Updates**: Component totals update automatically
- **Summary Display**: View all grades in one table including:
  - Student ID and name
  - Midterm grade
  - Final period grade
  - Overall final grade
  - Remarks (Passed/Failed/IP)

### Activity Management
- **Add Activities**: Click "+ Add activity" under each component to add new assessment activities
- **Activity Properties**:
  - Activity name (e.g., "Quiz 1", "Exercise 1")
  - Maximum possible score
  - Activities are added for all students in the class automatically

### Component Organization
- Activities are grouped by grading component (Quizzes, Written Assessments, etc.)
- Each component shows:
  - Component name and weight
  - Student raw scores
  - Student maximum possible scores
  - Student weighted scores

## Usage

### Accessing the Excel Score Sheet

1. Navigate to a class record
2. Click **"Excel-style score sheet"** link

Alternatively:
- From **Grading Configuration**, click **"Open score sheet"**, then click **"Excel-style score sheet"**
- From **Individual Score Entry**, click **"Excel-style score sheet"**

### Entering Scores

1. **Click on a score cell** (white or yellow box in an activity column)
2. **Type the score** (use decimals if needed: 8.5, 10.25, etc.)
3. **Press Tab or Enter** to move to the next cell
4. The score **saves automatically** after you stop typing

### Understanding Columns

- **Student**: Student ID and name (sticky left column for easy scrolling)
- **Activity Columns**: One column per assessment activity, showing max score (e.g., "/20")
- **Raw**: Total of all scores in this component
- **Max**: Total maximum possible score in this component
- **Weighted**: Component score weighted by component percentage

### Understanding the Grade Summary Table

Displayed at the bottom of the page:

| Column | Meaning |
|--------|---------|
| Student | Student ID and name |
| Midterm | Midterm period calculated grade |
| Final | Final period calculated grade |
| Overall | Overall final grade (average of midterm and final) |
| Remarks | Student status (Passed/Failed/IP) |

**Remarks Logic**:
- **Passed**: Overall grade ≥ 74.5
- **Failed**: Overall grade < 74.5 and ≥ 0
- **IP**: Incomplete/In Progress - overall grade < 0

### Score Validation

- Scores cannot exceed the activity maximum (validation on save)
- Negative scores are not allowed unless configured otherwise
- Missing scores show as blank cells (highlighted in yellow)
- Zero is different from blank (zero is a valid score)

### Navigation

**Buttons and Links**:
- **Back to class record**: Return to the class record overview
- **Grading configuration**: Modify component and activity settings
- **Individual score entry**: Switch to the single-student interface
- **Score change history**: View audit log of all score changes

### Troubleshooting

#### "Saving..." text appears and doesn't go away
- The system is trying to save your score
- Check your internet connection
- Try refreshing the page if it persists

#### "Invalid score" error
- The score you entered is outside the allowed range
- Check if the score exceeds the activity maximum
- Verify negative scores are allowed for this activity

#### Scores not saving
- Ensure you have permission to edit this class record
- Try refreshing the page
- Check the browser console (F12 → Console) for error messages

#### Can't see all columns
- Use **horizontal scrolling** (arrow keys or mouse wheel) to view more activities
- The student column stays visible on the left while you scroll

## Tips for Efficient Entry

1. **Tab Between Cells**: Press Tab after each score to move to the next activity in the same row
2. **Multi-Day Entry**: You can leave the page and return later - all scores are saved
3. **Review Missing Scores**: Yellow cells indicate missing scores; use this to track completion
4. **Check the Summary**: Review the grade summary table to verify calculations are correct
5. **Audit Trail**: Check "Score change history" to see when changes were made and by whom

## Import/Export

Currently, the system supports:
- **Manual Entry**: Via the Excel-style score sheet
- **Individual Entry**: Via the individual score entry interface
- **Export**: Via class record reports (PDF, Excel)

For bulk import, please use the administrative student management features.

## Technical Notes

- Scores are saved with up to 6 decimal places precision
- Display values are rounded to 6 decimal places (trailing zeros removed)
- Calculations use the original precision for accuracy
- All changes are logged in the audit trail with timestamp and user information

## Security & Access Control

- Teachers can only access score sheets for their own class records
- Students (if enabled) can view their own grades but not edit
- Administrators can manage system-wide settings
- All score changes are tracked and logged

## Related Features

- **Grading Configuration**: Set up components, activities, and weights
- **Individual Score Entry**: Enter scores for one student at a time with detailed feedback
- **Reports**: Generate and export class records in PDF and Excel formats
- **Score History**: Review all changes made to student scores

---

For more information about grading computation and configuration, see the main documentation.
