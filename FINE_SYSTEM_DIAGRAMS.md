# Fine System - Visual Flowcharts & Diagrams

## 1. Complete System Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    OPEN LIBRARY SYSTEM                    │
│                   FINE & PENALTY MODULE v1.0                │
└─────────────────────────────────────────────────────────────┘

                        ┌──────────────────┐
                        │  USERS (Members) │
                        └────────┬─────────┘
                                 │
                ┌────────────────┼────────────────┐
                │                │                │
                ▼                ▼                ▼
        ┌─────────────┐  ┌────────────┐  ┌──────────────┐
        │   Borrow    │  │   View My  │  │   Check My   │
        │    Book     │  │   Fines    │  │  Dashboard   │
        │(14 days)    │  │(user_fines)│  │Fine Alert    │
        └──────┬──────┘  └────────────┘  └──────────────┘
               │
               └──────────────────┬─────────────────────────┐
                                  │                         │
                        Return On Time    Return Late (OVERDUE)
                                  │                         │
                                  ▼                         ▼
                        ┌──────────────────┐      ┌──────────────────┐
                        │  Status: Return  │      │ AUTOMATIC FINE:  │
                        │  No Fine Created │      │ Days × 500 FRW   │
                        └──────────────────┘      └────────┬─────────┘
                                                           │
                                                           ▼
                                          ┌────────────────────────────┐
                                          │   Fine Record Created      │
                                          │   Status: PENDING          │
                                          │   Amount: Auto-calculated  │
                                          └────────┬───────────────────┘
                                                   │
                        ┌──────────────────────────┴──────────────────────────┐
                        │                                                      │
                        ▼                                                      ▼
                ┌─────────────────┐                                  ┌──────────────────┐
                │     ADMIN       │                                  │      USER        │
                │ Fines Management│                                  │  View/Pay Fines  │
                │   Page          │                                  │   user_fines.php │
                │                 │                                  │                  │
                │ Actions:        │                                  │ Actions:         │
                │ - View all      │                                  │ - View own fines │
                │ - Waive fine    │                                  │ - Mark as paid   │
                │ - Add notes     │                                  │ - See amounts    │
                │ - See stats     │                                  │ - Check dates    │
                └─────────────────┘                                  └──────────────────┘

                        ┌────────────────────────────────────────┐
                        │    REPORTS & ANALYTICS                │
                        │   (Activity Report, Dashboard Stats)  │
                        │   Shows fine data + member overview   │
                        └────────────────────────────────────────┘
```

---

## 2. Book Borrowing Timeline (Fine Creation)

```
┌─────────────────────────────────────────────────────────────┐
│              BOOK BORROWING LIFECYCLE                       │
└─────────────────────────────────────────────────────────────┘

DAY 1 (FEB 15)
┌─────────────┐
│   REQUEST   │ User requests book
│             │ Status: pending → Admin approval
└──────┬──────┘
       │
       ▼
┌─────────────┐
│  APPROVED   │ Admin approves request
│             │ Book → 'borrowed' status
└──────┬──────┘
       │
       ▼
┌─────────────┐
│   BORROW    │ User gets book
│  (Active)   │ 14-day period starts
│ Due: Feb 29 │ Status: 'active'
└──────┬──────┘
       │
       │ ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
       │   14 DAYS PASS (Book should be returned)
       │ ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
       │
       ├──────────────────────────┬──────────────────────────┐
       │                          │                          │
  SCENARIO A: ON TIME         SCENARIO B: OVERDUE         SCENARIO C: VERY LATE
  (Return by Feb 29)          (Return Mar 1-7)           (Return Mar 8+)
       │                          │                          │
       ▼                          ▼                          ▼

┌──────────────┐         ┌──────────────┐          ┌──────────────┐
│   FEB 27     │         │   MAR 5      │          │   MAR 20     │
│ Return Book  │         │ Return Book  │          │ Return Book  │
│ (2 days     │         │ (6 days     │          │ (19 days    │
│  early)      │         │  late)       │          │  late)       │
└──────┬───────┘         └──────┬───────┘          └──────┬───────┘
       │                        │                         │
       ▼                        ▼                         ▼

   FINE: $0             FINE: $3,000              FINE: $9,500
   (No charge)          (6 × 500 FRW)            (19 × 500 FRW)
   Status: Returned     Status: Pending (OWED)   Status: Pending (OWED)
   Record: Clean        Alert: YES                Alert: YES
                        Payment: Needed          Payment: Needed

```

---

## 3. Admin Fine Management Workflow

```
┌─────────────────────────────────────────────────────────────┐
│           ADMIN FINE MANAGEMENT WORKFLOW                    │
└─────────────────────────────────────────────────────────────┘

                    ┌──────────────────┐
                    │  ADMIN LOGIN     │
                    │  (Authenticated) │
                    └────────┬─────────┘
                             │
                    ┌────────▼─────────┐
                    │ Admin Dashboard  │
                    └────────┬─────────┘
                             │
                    ┌────────▼──────────────┐
                    │ "Fines Management"    │
                    │ Sidebar Link Clicked  │
                    └────────┬──────────────┘
                             │
                    ┌────────▼────────────────────────┐
                    │   admin_fines.php LOADS         │
                    │   ┌─────────────────────────┐  │
                    │   │ STATISTICS DASHBOARD    │  │
                    │   │ Pending: 45 / 67,500    │  │
                    │   │ Paid:    32 / 48,000    │  │
                    │   │ Waived:  8  / 12,000    │  │
                    │   └─────────────────────────┘  │
                    └────────┬────────────────────────┘
                             │
                    ┌────────▼──────────────────────┐
                    │  FINE DETAILS TABLE           │
                    │  ┌────────────────────────┐  │
                    │  │ Member │ Book │Amount │  │
                    │  │ John   │ PHP  │ 1500  │  │
                    │  │ Mary   │ Java │ 2500  │  │
                    │  │ Peter  │ C++  │ 3500  │  │
                    │  │ ...                 ...  │  │
                    │  └────────────────────────┘  │
                    └────────┬──────────────────────┘
                             │
              ┌──────────────┴──────────────┐
              │                             │
              ▼                             ▼
    ┌──────────────────┐        ┌──────────────────┐
    │ WAIVE BUTTON     │        │ VIEW BUTTON      │
    │ (Pending fines)  │        │ (All fines)      │
    │                  │        │                  │
    │ ┌──────────────┐ │        │ ┌──────────────┐ │
    │ │ Waive        │ │        │ │ Status:  Paid│ │
    │ │ Add Notes    │ │        │ │ Paid Date: ✓ │ │
    │ │ Submit       │ │        │ │ (Read-only)  │ │
    │ └──────────────┘ │        │ └──────────────┘ │
    └────────┬─────────┘        └──────────────────┘
             │
             ▼
    ┌──────────────────┐
    │ Fine Status      │
    │ Changed:         │
    │ pending → waived │
    │                  │
    │ Confirmation     │
    │ Message shown    │
    └──────────────────┘
```

---

## 4. Book Return Process (Admin)

```
┌─────────────────────────────────────────────────────────────┐
│           BOOK RETURN PROCESSING (ADMIN SIDE)               │
└─────────────────────────────────────────────────────────────┘

Admin Dashboard
       │
       ▼
"Book Returns" Link
       │
       ▼
admin_returns.php LOADS
       │
       ▼
┌──────────────────────────────────────────┐
│  ALL ACTIVE BORROWINGS DISPLAYED         │
│  ┌──────────────────────────────────────┐│
│  │ Book A: Due Feb 15 (🟢 5 days left)  ││
│  │ Book B: Due Feb 10 (🟡 Due soon!)    ││
│  │ Book C: Due Feb 8  (🔴 7 DAYS LATE!)  ││
│  └──────────────────────────────────────┘│
└──────────────────────────────────────────┘
       │
       ▼
Admin clicks "Mark Returned" for Book C
       │
       ▼
┌──────────────────────────────┐
│  EVALUATE RETURN             │
│  ┌────────────────────────┐ │
│  │ Due:    Feb 8          │ │
│  │ Return: Today (Mar 15) │ │
│  │ Status: OVERDUE        │ │
│  │ Days:   35 late        │ │
│  │ Fine:   35 × 500       │ │
│  │       = 17,500 FRW     │ │
│  └────────────────────────┘ │
│  [CONFIRM RETURN] button     │
└────────┬────────────────────┘
         │
         ▼
┌──────────────────────────────────┐
│  DATABASE UPDATES (Auto):        │
│  1. transactions.status          │
│     'active' → 'returned'        │
│  2. transactions.return_date     │
│     NULL → '2026-03-15'          │
│  3. books.status                 │
│     'borrowed' → 'available'     │
│  4. CREATE fine record           │
│     fines table entry            │
│     amount: 17,500 FRW           │
│     status: 'pending'            │
└──────────────────────────────────┘
         │
         ▼
┌──────────────────────────────────┐
│  SUCCESS CONFIRMATION            │
│  ✓ Book returned                 │
│  ✓ Fine created: 17,500 FRW      │
│  ✓ Book available for next user  │
│  [OK] Button                      │
└──────────────────────────────────┘
         │
         ▼
Back to "Book Returns" list
(Book C no longer shown - returned)
```

---

## 5. User Fine Payment Flow

```
┌─────────────────────────────────────────────────────────────┐
│        USER FINE DISCOVERY & PAYMENT FLOW                   │
└─────────────────────────────────────────────────────────────┘

User Logs In
       │
       ▼
Member Portal (user_dashboard.php)
       │
       ├─────────────────────────────────┐
       │                                 │
       ▼                                 ▼
(No Fines)              (HAS FINES - Red Alert!)
   │                            │
   │            ┌───────────────────────────┐
   │            │ ❌ OUTSTANDING FINES!     │
   │            │ FRW 7,500 in penalties    │
   │            │     [VIEW DETAILS] -->    │
   │            └───────────────────────────┘
   │                            │
   │                            ▼
   │                  user_fines.php
   │                            │
   │            ┌───────────────▼────────────┐
   │            │  FINE STATISTICS           │
   │            │  ┌─────────────────────┐  │
   │            │  │ Pending: 2 / 7,500  │  │
   │            │  │ Paid:    1 / 3,500  │  │
   │            │  │ Waived:  0 / 0      │  │
   │            │  └─────────────────────┘  │
   │            └───────────────┬────────────┘
   │                            │
   │            ┌───────────────▼────────────┐
   │            │  FINE DETAILS TABLE        │
   │            │  ┌─────────────────────┐ │
   │            │  │ Book: PHP Fundamentals
   │            │  │ Due:  Feb 15         ││
   │            │  │ Late: 5 days         ││
   │            │  │ Fine: FRW 2,500      ││
   │            │  │ Status: [pending]    ││
   │            │  │ [Mark Paid] button   ││
   │            │  └─────────────────────┘ │
   │            │  ┌─────────────────────┐ │
   │            │  │ Book: Database Design
   │            │  │ Due:  Feb 18         ││
   │            │  │ Late: 2 days         ││
   │            │  │ Fine: FRW 5,000      ││
   │            │  │ Status: [pending]    ││
   │            │  │ [Mark Paid] button   ││
   │            │  └─────────────────────┘ │
   │            └───────────────┬────────────┘
   │                            │
   │                ┌───────────┴──────────┐
   │                │                      │
   │                ▼                      ▼
   │        ┌──────────────────┐  ┌──────────────────┐
   │        │ User Clicks:     │  │ User Ignores:    │
   │        │ "Mark Paid"      │  │ Fine sits there  │
   │        │ (For Each Fine)  │  │ Alert repeats    │
   │        │                  │  │ each login       │
   │        │ Status Changes:  │  │                  │
   │        │ pending → paid   │  │ FUTURE: Could be │
   │        │                  │  │ suspension after │
   │        │ Alert Clears     │  │ 30 days unpaid   │
   │        │ (Next login)     │  │                  │
   │        └──────────────────┘  └──────────────────┘
   │
   ▼
(No alerts) - User in good standing
```

---

## 6. Fine Calculation Flowchart

```
┌─────────────────────────────────────────────────────────┐
│       AUTOMATIC FINE CALCULATION DECISION TREE          │
└─────────────────────────────────────────────────────────┘

START: Book Being Returned
       │
       ▼
        ┌─────────────────────┐
        │ Get Dates:          │
        │ - due_date (DB)     │
        │ - return_date (now) │
        └────────┬────────────┘
                 │
                 ▼
        ┌─────────────────────────┐
        │ Compare:                │
        │ return_date > due_date? │
        └────────┬─────────┬──────┘
                 │         │
            NO  │         │  YES
                 ▼         ▼
          ┌──────────┐   ┌──────────────────┐
          │ NO FINE! │   │ CALCULATE FINE   │
          │ Status:  │   │                  │
          │ returned │   │ Days = return -  │
          │ Clean!   │   │ due              │
          └──────────┘   │ Amount = Days ×  │
                         │ 500 FRW          │
                         └────────┬─────────┘
                                  │
                         ┌────────▼────────┐
                         │ CREATE RECORD:  │
                         │ - fine_id       │
                         │ - user_id       │
                         │ - book_id       │
                         │ - days_overdue  │
                         │ - fine_amount   │
                         │ - status:       │
                         │   'pending'     │
                         │ - timestamp     │
                         └────────┬────────┘
                                  │
                         ┌────────▼────────┐
                         │ USER NOTIFIED:  │
                         │ Dashboard alert │
                         │ Email (future)  │
                         │ SMS (future)    │
                         └─────────────────┘
```

---

## 7. Status Transitions Diagram

```
┌─────────────────────────────────────────────────────────┐
│            FINE STATUS LIFECYCLE                        │
└─────────────────────────────────────────────────────────┘

              ┌──────────────┐
              │   CREATED    │
              │ (In Database)│
              └────────┬─────┘
                       │
                       ▼
          ┌────────────────────────┐
          │   STATUS: PENDING      │
          │ (Awaiting Payment)     │
          │ Amount: 500 × Days FRW │
          └────────┬──────┬────────┘
                   │      │
              USER │      │ ADMIN
          PAYMENT  │      │ ACTION
                   │      │
           ┌───────▼─┐   ┌▼────────┐
           │   ↓     │   │   ↓     │
           │ MARK    │   │ WAIVE   │
           │ PAID    │   │ (With   │
           │         │   │ Notes)  │
           └───┬─────┘   └────┬────┘
               │              │
               ▼              ▼
         ┌─────────────┐  ┌─────────────┐
         │   PAID      │  │   WAIVED    │
         │ Amount      │  │ Forgiven    │
         │ Collected   │  │ by Admin    │
         │ Date Stored │  │ Notes in DB │
         └─────────────┘  └─────────────┘
               │              │
               └──────┬───────┘
                      │
                      ▼
           ┌────────────────────┐
           │  SETTLED/CLOSED    │
           │ (Fine Complete)    │
           │ User: Good Standing│
           │ Can Borrow Again   │
           └────────────────────┘

NO REVERSE: Once PAID or WAIVED, cannot return to PENDING
```

---

## 8. System Integration Points

```
┌──────────────────────────────────────────────────────────────┐
│         FINE SYSTEM INTEGRATION MAP (All Touchpoints)        │
└──────────────────────────────────────────────────────────────┘

                    config.php
                    │
        ┌───────────┼───────────┐
        │           │           │
        ▼           ▼           ▼
   Fine Calc    Fine Create   Get Total
   Functions    Functions     Fines Function
        │           │           │
        └───────────┼───────────┘
                    │
        ┌───────────┴───────────┬───────────────┬────────────┐
        │                       │               │            │
        ▼                       ▼               ▼            ▼
   admin_returns.php    admin_fines.php   user_dashboard   user_fines.php
   (Auto-create)        (View/Waive)      (Alert Banner)   (User View)
        │                       │               │            │
        └───────────┬───────────┴───────────────┴────────────┘
                    │
                    ▼
         DATABASE: fines table
        (Persistent Storage)
                    │
        ┌───────────┴───────────┬──────────────┐
        │                       │              │
        ▼                       ▼              ▼
   All User Queries    Admin Reports   Activity Report
   (user_fines.php)   (admin_fines)   (admin_report.php)
       │                   │              │
       └───────────────────┴──────────────┘
                    │
                    ▼
         DASHBOARD DISPLAY
       (User & Admin Views)
```

---

## 9. File Dependency Map

```
┌──────────────────────────────────────────────────────────┐
│           FILE DEPENDENCY HIERARCHY                      │
└──────────────────────────────────────────────────────────┘

                        config.php
                    (Fine Functions)
                            │
         ┌──────────────────┼──────────────────┐
         │                  │                  │
         ▼                  ▼                  ▼
    admin_returns    admin_fines      user_dashboard
    (Process Return) (Manage Fines)   (Alert Display)
         │                  │              │
         └──────────────────┼──────────────┘
                            │
                    ┌───────┴──────┐
                    │              │
                    ▼              ▼
               user_fines    admin_report
               (View Fines)   (Fine Report)
                    │              │
                    └──────┬───────┘
                           │
                           ▼
                 ┌─────────────────────┐
                 │  FINES DATABASE     │
                 │  (MySQL Table)      │
                 └─────────────────────┘
```

---

## 10. Daily Operation Checklist

```
┌──────────────────────────────────────────────────────────────┐
│            DAILY OPERATION CHECKLIST                         │
└──────────────────────────────────────────────────────────────┘

DAILY (Admin):
─────────────
☐ Open Admin Dashboard
☐ Check "Book Returns" for any active borrowings
☐ Process any returned books
  - Click "Mark Returned"
  - Confirm if overdue
  - Check fine automatic creation
☐ Spot-check 3-5 fines in "Fines Management"
☐ Note any anomalies

WEEKLY (Admin):
───────────────
☐ Generate "Activity Report"
☐ Review total pending fines
☐ Identify top 10 members with outstanding fines
☐ Plan outreach to members
☐ Check for any waived fine requests
☐ Review fine statistics

MONTHLY (Admin):
────────────────
☐ Archive settled fines
☐ List all members who paid fines
☐ List all members with waived fines + reasons
☐ Calculate total fine revenue
☐ Update fine policy if needed
☐ Report to library management

ONGOING (Users):
────────────────
☐ Check Book Returns due date
☐ Return books on or before due date
☐ Check "My Fines" monthly
☐ Pay any outstanding fines promptly
☐ Monitor dashboard for fine alerts
```

---

**Diagrams Summary:** Complete visual representation of the Fine System
**Version:** 1.0
**Updated:** February 15, 2026
