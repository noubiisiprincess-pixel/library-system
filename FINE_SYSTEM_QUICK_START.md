# Fine System Quick Start Guide

## ⚡ For Admins - 5-Minute Setup

### Step 1: Initialize the System (1 minute)
1. Login as Admin
2. Go to **Admin Dashboard**
3. Click **Setup Fine System**
4. Click **Initialize Fine System** button
5. ✅ Done! The system is now active

### Step 2: Process First Return with Fine (2 minutes)
1. Go to **Admin Dashboard** → **Book Returns**
2. You'll see all active book borrowings
3. When a book is returned:
   - If **ON TIME** (green) → No fine
   - If **OVERDUE** (red) → Fine automatically created
4. Click **Mark Returned** button
5. System calculates and creates the fine

### Step 3: Manage Fines (1 minute)
1. Go to **Admin Dashboard** → **Fines Management**
2. You'll see:
   - **Pending Fines** count & total amount
   - **Paid Fines** count & total amount
   - **Waived Fines** count & total amount
3. To waive a fine: Click **Waive** button (if you choose to)
4. See complete member and book details

### Step 4: Check Member Fines (1 minute)
In **Activity Report**:
1. Go to **Admin Dashboard** → **Activity Report** (sidebar)
2. View members with their:
   - Pending Fines amount (red)
   - Paid Fines amount (green)
3. Printable for records

---

## ⚡ For Users - How to Check Fines

### Method 1: Dashboard Alert (Instant)
- Login → **Member Portal**
- If you have fines, see **red alert** at top
- Click **View Details** button
- See all your fines

### Method 2: Fines Page (Detailed)
- Login → Click **Fines** in navigation navbar
- See all your fines with:
  - Book title & author
  - Due date
  - Days overdue
  - Fine amount
  - Status (Pending/Paid/Waived)

---

## 📊 Fine Calculation Examples

### Example 1: 1 Book, 3 Days Late
```
Due Date: Feb 15, 2026
Return Date: Feb 18, 2026
Days Overdue: 3
Fine = 3 × 500 FRW = 1,500 FRW
```

### Example 2: 2 Books, Both 5 Days Late
```
Book A: Due Feb 15 → Returned Feb 20 = 5 days × 500 = 2,500 FRW
Book B: Due Feb 15 → Returned Feb 20 = 5 days × 500 = 2,500 FRW
Total Outstanding: 5,000 FRW
```

### Example 3: Book Returned On Time
```
Due Date: Feb 28, 2026
Return Date: Feb 27, 2026
Days Overdue: 0
Fine: 0 FRW
```

---

## 🔄 The Complete Workflow

```
┌─────────────────────────────────┐
│ 1. USER BORROWS BOOK            │
│ - 14-day borrowing period       │
│ - Due date set automatically    │
└────────────┬────────────────────┘
             │
             ▼
┌─────────────────────────────────┐
│ 2. BOOK BORROWED (Active)       │
│ - Status: 'active'              │
│ - Due date visible to user      │
└────────────┬────────────────────┘
             │
             ├─────────────────────────────────────┐
             │                                     │
      ON TIME (Return before due date)    OVERDUE (Return after due date)
             │                                     │
             ▼                                     ▼
    ┌─────────────────┐           ┌──────────────────────────┐
    │ 3. Mark Returned│           │ 3. Mark Returned         │
    │ Status: Returned│           │ Status: Returned         │
    │ Fine: $0        │           │ Fine: AUTO-CALCULATED    │
    └────────┬────────┘           │ Status: PENDING          │
             │                    └──────────────┬───────────┘
             │                                   │
             │                    ┌──────────────▼───────────┐
             │                    │ 4. FINE CREATED          │
             │                    │ Amount: days × 500 FRW  │
             │                    │ Status: pending payment  │
             │                    └──────────────┬───────────┘
             │                                   │
             │                    ┌──────────────▼───────────┐
             │                    │ 5. USER PAYS/ADMIN WAIVES│
             │                    │ Status: paid OR waived   │
             │                    └──────────────────────────┘
             │
             │ (Always reaches here)
             ▼
    ┌──────────────────┐
    │ END: Complete    │
    │ Book available   │
    │ Transaction Done │
    └──────────────────┘
```

---

## 📱 User Dashboard - What They See

### With Pending Fines:
```
┌─────────────────────────────────────────┐
│ ❌ OUTSTANDING FINES                    │
│ You have FRW 3,500 in pending penalties │
│ for overdue books.                      │
│              [VIEW DETAILS]      →      │
└─────────────────────────────────────────┘
```

### Without Pending Fines:
```
(No alert shown - clean record!)
```

---

## 🛠️ Admin Dashboard Links

**After initialization, admins get:**

| Link | Purpose |
|------|---------|
| 📋 **Book Requests** | Pending approval queue |
| 📖 **Request History** | All requests (approved/rejected) |
| ⬅️ **Book Returns** | Process returns & auto-create fines |
| 💰 **Fines Management** | View/waive all fines |
| 📊 **Activity Report** | Member report with fine data |

---

## ⚙️ Behind-the-Scenes Automatic Features

When you mark a book as returned:
```
✓ Transaction status → 'returned'
✓ Return date set → Today's date
✓ Book status → 'available' (can be borrowed again)
✓ SMART: If overdue → Automatically create fine
✓ SMART: Calculate days & amount
✓ SMART: Member notified (optional)
```

---

## 💡 Tips & Best Practices

### For Admins:
1. **Check Returns Daily** - Go to "Book Returns" each day
2. **Review Fines Weekly** - Check "Fines Management" for overview
3. **Communicate with Users** - Let them know about fines proactively
4. **Document Waivers** - Add notes when waiving fines
5. **Include in Reports** - Fine data in monthly activity reports

### For Users:
1. **Note Due Dates** - Calendar shows "Due: [Date]"
2. **Return Early** - No rush, but don't be late!
3. **Check Fines Page** - Monthly review of your account
4. **Track Multiple Borrows** - Dashboard shows all books
5. **Pay Promptly** - Clear fine status to borrow more

---

## ❓ Common Questions

**Q: How much do fines cost?**
A: 500 FRW per day per book.

**Q: If I borrow 2 books and both are 3 days late?**
A: That's 3 days × 500 = 1,500 FRW per book = **3,000 FRW total**

**Q: Can I negotiate fines?**
A: Contact admin. They can waive fines at their discretion.

**Q: Do I get a receipt for payment?**
A: Currently you mark as "paid" (integration with payment system coming soon)

**Q: What if I return early?**
A: No fine! The system only charges if you return AFTER the due date.

**Q: Can I extend the due date?**
A: Not yet - contact admin to request an extension.

---

## 📞 Support

If you encounter issues:
1. Check that fines table exists (go to Setup page)
2. Verify user has library card ID assigned
3. Ensure book due_date is in database
4. Check admin permissions and login status

---

**Version:** 1.0 | **Last Updated:** Feb 2026
