# System Architecture - Excel Score Sheet Integration

## High-Level Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                     Teacher Interface                            │
│                   (Browser / Blade Templates)                   │
└─────────────────────┬───────────────────────────────────────────┘
                      │
        ┌─────────────┼─────────────┐
        │             │             │
        ▼             ▼             ▼
┌──────────────┐ ┌──────────────┐ ┌──────────────┐
│   Dashboard  │ │  Individual  │ │  Excel-Style │
│              │ │  Score Entry │ │  Score Sheet │ ⭐ NEW
│ /dashboard   │ │              │ │              │
│              │ │ /scores      │ │ /scores/excel│
└──────────────┘ └──────────────┘ └──────────────┘
        │             │             │
        └─────────────┼─────────────┘
                      │
                      ▼
        ┌──────────────────────────┐
        │    StudentScoreController │
        │                          │
        │ Methods:                 │
        │ - index()    [Individual]│
        │ - excel()    [Excel] ⭐  │
        │ - store()    [Save]      │
        │ - history()  [Audit]     │
        └──────────────┬───────────┘
                      │
        ┌─────────────┼─────────────┐
        │             │             │
        ▼             ▼             ▼
┌──────────────┐ ┌──────────────┐ ┌──────────────┐
│   Gradebook  │ │  StudentScore│ │ScoreChange   │
│              │ │   Model      │ │  Model       │
│ - calculate()│ │              │ │              │
│ - compute()  │ │ Stores:      │ │ Logs:        │
│              │ │ - value      │ │ - old_value  │
│ Implements:  │ │ - activity   │ │ - new_value  │
│ - Formula A  │ │ - student    │ │ - timestamp  │
│ - Formula B  │ │ - timestamp  │ │ - user_id    │
│ - Formula C  │ │              │ │              │
│ - Formula D  │ │              │ │              │
│ - Formula E  │ │              │ │              │
│ - Formula F  │ │              │ │              │
└──────────────┘ └──────────────┘ └──────────────┘
                      │
                      ▼
        ┌──────────────────────────┐
        │      Database (MySQL)    │
        │                          │
        │ Tables:                  │
        │ - class_records          │
        │ - class_record_students  │
        │ - grading_periods        │
        │ - grading_components     │
        │ - assessment_activities  │
        │ - student_scores         │
        │ - score_changes          │
        │ - students               │
        │                          │
        └──────────────────────────┘
```

## Request/Response Flow - Excel Score Sheet

```
┌────────────────────────────────────────────────────────────┐
│                    Browser (Teacher)                        │
│                                                             │
│  1. Click "Excel-style score sheet"                       │
│  2. See all students with their scores                    │
│  3. Click on score cell                                   │
│  4. Type score (e.g., 18)                                 │
│  5. Press Tab/Enter                                       │
└────────────────────┬────────────────────────────────────────┘
                     │
                     ▼
        ┌──────────────────────────┐
        │  AJAX Request (async)    │
        │                          │
        │  POST /scores/save       │
        │  {                       │
        │   student_id: 1,         │
        │   activity_id: 5,        │
        │   score: 18              │
        │  }                       │
        └──────────────┬───────────┘
                       │
                       ▼
        ┌──────────────────────────────────────┐
        │   StudentScoreController::store()    │
        │                                      │
        │  1. Validate authorization          │
        │  2. Validate score input            │
        │  3. Load activity rules            │
        │  4. Check bounds (max/negative)     │
        │  5. Start DB transaction            │
        └──────────────┬──────────────────────┘
                       │
                       ▼
        ┌──────────────────────────────────────┐
        │      Database Transaction           │
        │                                      │
        │  1. Lock class record               │
        │  2. Load student enrollment         │
        │  3. Find/create StudentScore        │
        │  4. Update score value              │
        │  5. Save StudentScore               │
        │  6. Create ScoreChange (audit)      │
        │  7. Commit transaction              │
        └──────────────┬──────────────────────┘
        │              │
        └──────────────┘
                       │
                       ▼
        ┌──────────────────────────────────────┐
        │     Gradebook::calculate()           │
        │                                      │
        │  1. Load all periods, components     │
        │  2. Load all student scores          │
        │  3. Calculate totals                 │
        │  4. Apply formulas                   │
        │  5. Return grades structure          │
        └──────────────┬──────────────────────┘
                       │
                       ▼
        ┌──────────────────────────────────────┐
        │     JSON Response (200 OK)           │
        │                                      │
        │  {                                   │
        │   "grades": {                        │
        │     "periods": {                     │
        │       "midterm": {                   │
        │         "grade": 85.5,              │
        │         "components": {...}         │
        │       },                             │
        │       "final": {...}                 │
        │     },                               │
        │     "overall": {                     │
        │       "grade": 83.0,                │
        │       "remark": "Passed"            │
        │     }                                │
        │   },                                 │
        │   "score": "18"                      │
        │  }                                   │
        └──────────────┬──────────────────────┘
                       │
                       ▼
        ┌──────────────────────────────────────┐
        │      Browser JavaScript              │
        │                                      │
        │  1. Mark cell as "Saved"            │
        │  2. Update component totals          │
        │  3. Update grade summary             │
        │  4. Clear error messages             │
        │  5. Visual feedback (white cell)    │
        └──────────────┬──────────────────────┘
                       │
                       ▼
        ┌──────────────────────────────────────┐
        │     Teacher Sees Updated Data        │
        │                                      │
        │  Cell: 18 ✓ (saved)                 │
        │  Component Raw: 57/60                │
        │  Grade: 85.5                         │
        │  Ready for next cell                 │
        └──────────────────────────────────────┘
```

## Data Flow - Grade Calculation

```
Input (Scores)
    ↓
    ├─ Student 1: Activity 1 = 18, Activity 2 = 19, Activity 3 = 20
    └─ Student 2: Activity 1 = 15, Activity 2 = 16, Activity 3 = 17
            │
            ▼
    ┌────────────────────────────────────┐
    │  Component: Quizzes (Weight: 40%)  │
    └────────┬───────────────────────────┘
            │
            ├─→ Raw Score = Sum(scores) = 57 (Student 1)
            ├─→ Max Score = Sum(maximums) = 60
            ├─→ Percentage = 57/60 = 95%
            └─→ Weighted = 95% × 40% = 38%
            │
            ▼
    ┌────────────────────────────────────┐
    │  Period: Midterm                   │
    └────────┬───────────────────────────┘
            │
            ├─→ Quizzes Weighted: 38%
            ├─→ Written Weighted: 32%
            ├─→ Lab Weighted: 20%
            │
            ├─→ Period Grade = (38 + 32 + 20) / 3 = 30%
            └─→ Plus base 50 = 50 + 30 = 80
            │
            ▼
    ┌────────────────────────────────────┐
    │  Overall Grade                     │
    └────────┬───────────────────────────┘
            │
            ├─→ Midterm: 80
            ├─→ Final: 90
            │
            ├─→ Overall = (80 + 90) / 2 = 85
            │
            ├─→ Remarks = IF(85 >= 74.5) = "Passed"
            │
            ▼
    Output (Grades)
    {
      "periods": {
        "midterm": {
          "grade": 80,
          "components": {...}
        },
        "final": {
          "grade": 90,
          "components": {...}
        }
      },
      "overall": {
        "grade": 85,
        "remark": "Passed"
      }
    }
```

## Component Relationships

```
ClassRecord
    │
    ├─── Teacher (1:1)
    │
    ├─── Subject (1:1)
    │
    ├─── Section (1:1)
    │
    ├─── GradingTemplate (1:1)
    │    │
    │    └─── GradingPeriod (1:N) [Midterm, Final]
    │         │
    │         └─── GradingComponent (1:N) [Quizzes, Exercises, etc.]
    │              │
    │              └─── AssessmentActivity (1:N) [Quiz 1, Quiz 2, etc.]
    │                   │
    │                   └─── StudentScore (1:N)
    │                        │
    │                        └─── ScoreChange (1:N) [Audit Trail]
    │
    └─── ClassRecordStudent (1:N)
         │
         ├─── Student (1:1)
         │
         └─── StudentScore (1:N)
              │
              └─── ScoreChange (1:N)
```

## Authorization & Security

```
Route Access: GET /class-records/{classRecord}/scores/excel
    │
    └─→ Middleware: can:view,classRecord
        │
        ├─→ Check if user is Teacher
        ├─→ Check if teacher owns this class record
        │
        └─→ if Authorized
            │
            ├─→ Load class record
            ├─→ Load students
            ├─→ Load periods, components, activities
            ├─→ Load all scores
            ├─→ Calculate all grades
            │
            └─→ Render excel-view.blade.php
            
        └─→ if NOT Authorized
            │
            └─→ 403 Forbidden
```

## Real-Time Updates

```
User Input (Score)
    │
    ├─→ Validation (Client-side)
    │   ├─ Check format
    │   ├─ Check bounds
    │   └─ Check required
    │
    ├─→ Debounced Auto-save (500ms)
    │   │
    │   ├─→ AJAX POST to /scores/store
    │   │
    │   ├─→ Server Validation
    │   │   ├─ Re-check authorization
    │   │   ├─ Re-check score bounds
    │   │   └─ Re-check activity rules
    │   │
    │   ├─→ Database Save
    │   │   ├─ Create/update StudentScore
    │   │   └─ Log ScoreChange
    │   │
    │   ├─→ Grade Recalculation
    │   │   ├─ All components
    │   │   ├─ All periods
    │   │   └─ Overall grade
    │   │
    │   └─→ JSON Response (grades)
    │
    ├─→ Update UI (JavaScript)
    │   ├─ Update cell color (white/yellow)
    │   ├─ Update component totals
    │   ├─ Update grade summary
    │   └─ Show status message
    │
    └─→ Ready for next input
```

## File Structure

```
grading/
├── app/
│   └── Http/
│       └── Controllers/
│           └── StudentScoreController.php (Modified)
│               └── excel() ⭐ NEW METHOD
│
├── resources/
│   └── views/
│       ├── scores/
│       │   ├── index.blade.php (Modified)
│       │   ├── excel-view.blade.php (NEW) ⭐
│       │   └── history.blade.php
│       │
│       └── class-records/
│           └── show.blade.php (Modified)
│
├── routes/
│   └── web.php (Modified)
│       └── Added scores.excel route ⭐
│
├── docs/
│   ├── EXCEL_SCORESHEET_GUIDE.md ⭐ NEW
│   ├── EXCEL_SCORESHEET_IMPLEMENTATION.md ⭐ NEW
│   ├── SCORING_METHODS_GUIDE.md ⭐ NEW
│   └── EXCEL_SCORESHEET_SUMMARY.md ⭐ NEW
│
└── [Database unchanged - no migrations needed]
```

---

This architecture diagram shows how the Excel Score Sheet seamlessly integrates with the existing Student Grading System while maintaining all security, validation, and audit requirements.
