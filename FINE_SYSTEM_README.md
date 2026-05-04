# Fine & Penalty System Documentation

## Overview
The Fine & Penalty System is a comprehensive module for the Open Library System that automatically tracks and manages penalties for overdue books. Each book borrowed costs **500 Rwandan Francs (FRW)** per day if not returned by the due date.

---

## System Components

### 1. **Fine Rate**
- **Amount:** 500 FRW per day per book
- **Calculation:** Automatically calculated from the due date to the return date (or current date if not yet returned)
- **Example:** If a book is 5 days overdue, the fine is 500 × 5 = 2,500 FRW

### 2. **Database Table: `fines`**
Stores all fine records with the following fields:

| Field | Type | Purpose |
|-------|------|---------|
| `fine_id` | INT | Primary key, unique identifier |
| `transaction_id` | INT | Links to the book borrow transaction |
| `user_id` | INT | Member who owes the fine |
| `book_id` | INT | The book that triggered the fine |
| `due_date` | DATE | When the book was due |
| `return_date` | DATE | When the book was actually returned (NULL if not returned) |
| `days_overdue` | INT | Number of days the book was late |
| `fine_amount` | DECIMAL | Total fine amount (days × 500) |
| `status` | ENUM | pending / paid / waived |
| `paid_date` | DATETIME | When the fine was paid |
| `notes` | TEXT | Admin notes (e.g., waiver reason) |
| `created_at` | TIMESTAMP | When the fine was created |

---

## User-Facing Features

### 1. **My Fines Page** (`user_fines.php`)
**Access:** User Dashboard → "Fines" link in navigation

**Features:**
- View all personal fines (pending, paid, waived)
- See fine details: book title, author, due date, days overdue, amount
- Mark fines as paid (payment placeholder)
- Statistics: number of pending/paid fines, total amounts
- Color-coded status badges

**Flow:**
1. User logs in and goes to dashboard
2. If outstanding fines exist, sees alert banner
3. Clicks "Fines" in navbar or "View Details" on alert
4. Views complete list of all fines with details
5. Can mark fines as "Paid" if payment has been made

---

### 2. **Dashboard Fine Alert** (`user_dashboard.php`)
- **Visibility:** Only shows if user has pending fines
- **Content:** "Outstanding Fines: FRW [amount] in pending penalties"
- **Action:** Direct link to "My Fines" page
- **Styling:** Red warning box with invoice icon

---

## Admin-Facing Features

### 1. **Fines Management Page** (`admin_fines.php`)
**Access:** Admin Dashboard → "Fines Management" in sidebar

**Features:**
- View ALL fines from all members
- Statistics dashboard: pending count, paid count, waived count
- Display total amounts for each category
- Member information: name, library card ID
- Book information: title, author
- Status filtering and viewing
- Ability to waive fines (with notes)
- Sortable by status and creation date

**Admin Actions:**
- **Waive Fine:** Click "Waive" button on pending fines
- May add notes explaining the waiver
- Fine status changes to "waived"
- Cannot undo waiver (design decision)

---

### 2. **Book Returns Page** (`admin_returns.php`)
**Access:** Admin Dashboard → "Book Returns" in sidebar

**Features:**
- View all currently borrowed books
- Organized by due date
- Color-coded by status:
  - 🟢 Green: Normal (more than 3 days remaining)
  - 🟡 Yellow: Due Soon (3 days or less remaining)
  - 🔴 Red: Overdue (past due date)
- One-click return processing
- Automatic fine creation if overdue

**Return Process:**
1. Admin sees all active borrowings
2. When book is returned, clicks "Mark Returned"
3. System:
   - Updates transaction to "returned"
   - Sets return date to today
   - Updates book status to "available"
   - **Automatically creates fine** if overdue
   - Shows confirmation with fine amount if applicable

---

### 3. **Activity Report** (`admin_report.php`)
**Updated to include:**
- Pending Fines column showing each member's outstanding fines
- Paid Fines column showing completed fines
- Color-coded fine amounts (red for pending, green for paid)
- Printable PDF report with fine data

---

## Configuration Functions (in `config.php`)

### Constants
```php
const FINE_RATE_PER_DAY = 500;  // FRW per day
```

### Functions

#### `calculateFine($due_date, $return_date = null)`
**Purpose:** Calculate the fine amount for a book

**Parameters:**
- `$due_date` (string): Date the book was due (Y-m-d format)
- `$return_date` (string, optional): Date the book was returned; if null, uses today

**Returns:** (int) Fine amount in FRW

**Example:**
```php
$fine = calculateFine('2026-02-15', '2026-02-22');  // 7 days × 500 = 3500
```

#### `getDaysOverdue($due_date, $return_date = null)`
**Purpose:** Calculate the number of days a book is overdue

**Parameters:**
- `$due_date` (string): Date the book was due
- `$return_date` (string, optional): Return date; if null, uses today

**Returns:** (int) Number of overdue days

**Example:**
```php
$days = getDaysOverdue('2026-02-15');  // Returns 0+ depending on today's date
```

#### `createFineRecord($conn, $transaction_id, $user_id, $book_id, $due_date, $return_date = null)`
**Purpose:** Create a fine record in the database

**Parameters:**
- `$conn`: Database connection
- `$transaction_id`: Transaction ID from the borrow
- `$user_id`: User ID of the borrower
- `$book_id`: Book ID that's overdue
- `$due_date`: When the book was due
- `$return_date` (optional): When returned; if null, uses today

**Returns:** (bool) True if successful

**Automatically called by:** `admin_returns.php` when processing returns

#### `getUserTotalFines($conn, $user_id)`
**Purpose:** Get total pending fine amount for a user

**Parameters:**
- `$conn`: Database connection
- `$user_id`: User ID to check
                                                                              
**Returns:** (float) Total pending fine amount

**Example:**
```php
$total = getUserTotalFines($conn, 5);  // Get user 5's total pending fines
```

---

## Setup Instructions

### Step 1: Initialize the System
1. Log in as Admin
2. Go to Admin Dashboard
3. Click "Setup Fine System" (visible until initialized)
4. Click "Initialize Fine System" button
5. Database table will be created automatically

**Or manually** visit: `/setup_fine_system.php`

### Step 2: Verify Features are Available
After initialization, these should be accessible:
- ✅ User "Fines" link in navbar (user_fines.php)
- ✅ Admin "Fines Management" link (admin_fines.php)
- ✅ Admin "Book Returns" link (admin_returns.php)
- ✅ Fine alerts on user dashboard

### Step 3: Test the System
1. **Create a test borrow:**
   - Admin: Approve a book request
   - Note the due date (14 days from now)

2. **Trigger an overdue:**
   - Update the transaction's due_date to a past date (for testing)
   - Or wait 14 days

3. **Process return:**
   - Admin: Go to "Book Returns"
   - Click "Mark Returned" on the book
   - See fine created if overdue

4. **View fine:**
   - User: Go to "My Fines" page
   - See fine with calculated amount
   - Option to mark as paid

---

## Workflow Examples

### Example 1: On-Time Return
```
Day 1:  User borrows "Programming 101"
        Due date: Day 15
Day 5:  Admin returns the book (Day 5)
Result: NO FINE (returned before due date)
```

### Example 2: Overdue Return
```
Day 1:  User borrows "Database Design"
        Due date: Day 15
Day 20: Admin marks book as returned
        System calculates: 20 - 15 = 5 days overdue
        Fine = 5 × 500 = 2,500 FRW
Result: FINE CREATED = 2,500 FRW (pending)
```

### Example 3: Overdue with Multiple Books
```
User borrows 2 books on Day 1:
- Book A: Due Day 15
- Book B: Due Day 15

On Day 22, returns both:
- Book A: 7 days overdue × 500 = 3,500 FRW fine
- Book B: 7 days overdue × 500 = 3,500 FRW fine
Total Outstanding: 7,000 FRW
```

---

## Database Queries

### Get User's Total Outstanding Fines
```sql
SELECT SUM(fine_amount) as total 
FROM fines 
WHERE user_id = 5 
AND status = 'pending';
```

### Get All Overdue Fines (Not Yet Returned Books)
```sql
SELECT f.*, u.full_name, b.title
FROM fines f
JOIN users u ON f.user_id = u.user_id
JOIN books b ON f.book_id = b.book_id
WHERE f.status = 'pending'
AND f.return_date IS NULL;
```

### Get Total Fine Revenue
```sql
SELECT 
  COUNT(*) as total_fines,
  SUM(fine_amount) as total_amount,
  SUM(CASE WHEN status = 'pending' THEN fine_amount ELSE 0 END) as pending_amount,
  SUM(CASE WHEN status = 'paid' THEN fine_amount ELSE 0 END) as paid_amount,
  SUM(CASE WHEN status = 'waived' THEN fine_amount ELSE 0 END) as waived_amount
FROM fines;
```

---

## Integration Points

### 1. **admin_returns.php** - Automatic Fine Creation
When admin processes a return:
```php
if ($is_overdue) {
    createFineRecord($conn, $transaction_id, $user_id, $book_id, $due_date, $return_date);
}
```

### 2. **user_dashboard.php** - Fine Alert Display
Shows warning if pending fines exist:
```php
$outstanding_fines = getUserTotalFines($conn, $user_id);
if ($outstanding_fines > 0) {
    // Display warning banner
}
```

### 3. **admin_report.php** - Fine Statistics
Included in activity reports:
```php
SELECT 
  SUM(fine_amount) FROM fines WHERE user_id = u.user_id AND status = 'pending'
  SUM(fine_amount) FROM fines WHERE user_id = u.user_id AND status = 'paid'
```

---

## Security Measures

✅ **Prepared Statements** - All queries use mysqli prepared statements to prevent SQL injection
✅ **User Verification** - Fine pages verify user ownership before displaying data
✅ **Admin-Only Functions** - Waiving fines requires admin authentication
✅ **Data Integrity** - Foreign keys ensure data consistency
✅ **Audit Trail** - All fines have timestamps for accountability

---

## Future Enhancements

- [ ] Email notification when fine is created
- [ ] Automatic fine payment tracking integration
- [ ] Penalty escalation (e.g., account suspension after X days)
- [ ] Fine waiver approval workflow
- [ ] Bulk fine operations for batch imports
- [ ] SMS notifications for overdue books
- [ ] Fine payment receipts

---

## Support & Troubleshooting

**Q: Fine not appearing after return?**
A: Check that the return date is AFTER the due date in the database.

**Q: Can't waive fines?**
A: Ensure you're logged in as admin and the fine status is 'pending'.

**Q: Users can't see their fines?**
A: Verify `user_fines.php` is in the root directory and database has the fines table.

**Q: Need to recalculate fines?**
A: Delete fine records and re-process returns from `admin_returns.php`.

---

## File Manifest

| File | Purpose | Access |
|------|---------|--------|
| `user_fines.php` | User's fine view/payment page | Users |
| `admin_fines.php` | Admin fine management | Admins |
| `admin_returns.php` | Process book returns | Admins |
| `setup_fine_system.php` | Initialize the system | Admins |
| `config.php` | Fine calculation functions | Internal |
| `user_dashboard.php` | Dashboard with fine alerts | Users |
| `admin_dashboard.php` | Admin panel with links | Admins |
| `admin_report.php` | Activity report with fines | Admins |

---

**System Version:** 1.0
**Fine Rate:** 500 FRW/day
**Last Updated:** February 2026
