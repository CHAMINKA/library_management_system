LIBRARY MANAGEMENT SYSTEM

1. PROJECT OVERVIEW

The Library Management System (LMS) is a small, web-based application
designed to help an administrator manage library books, members, book
borrowing, and book returns.

The system focuses on the essential functions required for a small
library: - Secure administrator login and logout - Book management
(Create, Read, Update, Delete) - Member management (Create, Read,
Update, Delete) - Book borrowing and returning - Expected return date
tracking - Overdue book monitoring - Dashboard statistics and recent
activity

2. MAIN TECHNOLOGIES

Database: PostgreSQL Database management: pgAdmin Frontend: Modern
responsive web interface Backend: API-based backend application
Authentication: Secure administrator authentication

The frontend, backend, and database should be kept in separate, clearly
organised parts of the project.

3. DATABASE STRUCTURE

The database uses five main tables.

3.1 admins Stores administrator login details. - admin_id: Primary key -
username: Unique administrator username - email: Unique email address -
password_hash: Securely hashed password - created_at: Account creation
date and time

3.2 members Stores library member information. - member_id: Primary
key - full_name: Member’s full name - email: Unique email address -
phone: Contact number - address: Member address - status: Active or
inactive - created_at: Record creation date and time - updated_at: Last
update date and time

3.3 books Stores book details and copy availability. - book_id: Primary
key - title: Book title - author: Author name - isbn: Unique ISBN -
publisher: Publisher name - publication_year: Publication year -
total_copies: Total number of copies owned - available_copies: Number of
copies currently available - created_at: Record creation date and time -
updated_at: Last update date and time

3.4 borrow_records Stores borrowing and return transactions. -
borrow_id: Primary key - member_id: Foreign key referencing
members.member_id - book_id: Foreign key referencing books.book_id -
borrowed_at: Borrowing date - due_date: Expected return date -
returned_at: Actual return date; NULL until returned - status: borrowed
or returned

3.5 Database relationships - One member can have many borrowing
records. - One book can have many borrowing records over time. - Each
borrowing record belongs to one member. - Each borrowing record belongs
to one book. - Foreign keys maintain the relationships between these
tables.

4. SYSTEM MODULES

4.1 Administrator Authentication - Provides an administrator login
page. - Accepts a username or email and password. - Stores passwords as
secure hashes, never as plain text. - Protects administrative pages and
API endpoints. - Provides logout functionality. - Should include login
validation and protection against repeated login attempts.

4.2 Dashboard Displays a summary of library activity: - Total book
titles - Total book copies - Available copies - Currently borrowed
books - Registered members - Overdue books - Recent borrowing activity

Dashboard figures should be retrieved from the database rather than
hard-coded.

4.3 Book Management The administrator can: - Add new books. - View the
book list. - Search by title, author, or ISBN. - Edit book details. -
Delete a book only when doing so will not damage borrowing history. -
View total and available copies.

A book cannot be borrowed when its available copy count is zero.

4.4 Member Management The administrator can: - Register new members. -
View all members. - Search by name, email, or phone number. - Edit
member details. - Activate or deactivate members. - View a member’s
borrowing history.

Inactive members cannot borrow books. Members with borrowing history
should normally be deactivated instead of permanently deleted.

4.5 Book Borrowing Borrowing workflow: 1. Select an active member. 2.
Search for and select a book. 3. Check that at least one copy is
available. 4. Set the borrowing date. 5. Calculate the expected return
date. The default borrowing period is 14 days. 6. Confirm the borrowing
operation. 7. Create a borrowing record. 8. Decrease the book’s
available copy count by one.

The stock update and borrowing record creation must be performed in one
database transaction. This prevents inconsistent data if an operation
fails.

4.6 Book Returning Returning workflow: 1. Find the active borrowing
record. 2. Display the member, book, borrowing date, and due date. 3.
Confirm the return. 4. Save the actual return date in returned_at. 5.
Change the record status to returned. 6. Increase the book’s available
copy count by one. 7. Identify whether the book was returned late.

A borrowing record must not be returned more than once. The return
update and stock update must be performed in one database transaction.

4.7 Overdue Books A book is overdue when: - Its status is borrowed. -
Its due date is earlier than the current date. - Its returned_at value
is NULL.

The system should display overdue books and the number of days overdue.
Overdue status can be calculated from the borrowing record; a separate
overdue table is not required.

5. USER INTERFACE

Use a clean, responsive administrative interface.

Recommended layout: - A left-side navigation sidebar. - A main content
area. - Consistent typography, spacing, and colours. - Searchable data
tables. - Forms for adding and editing records. - Confirmation dialogs
for delete and return actions. - Clear success and error messages. -
Loading indicators and useful empty states.

Recommended sidebar: 1. Dashboard 2. Books 3. Members 4. Borrow Books 5.
Return Books 6. Borrowing History 7. Logout

6. SQL DATABASE SETUP

The project should include a file named:

library_management_system.sql

The SQL file should contain the PostgreSQL table definitions, keys,
relationships, constraints, indexes, default values, and sample data.

Expected sample data: - One administrator account with a securely hashed
password. - At least 10 sample books. - At least 5 sample members. -
Sample active borrowing records. - Sample returned records. - Sample
overdue records.

Setup steps: 1. Install PostgreSQL and pgAdmin. 2. Open pgAdmin and
connect to the PostgreSQL server. 3. Create a database for the project,
for example: library_management_system. 4. Open the Query Tool for the
new database. 5. Load and execute library_management_system.sql. 6.
Refresh the database tree and confirm that the tables and sample records
exist. 7. Configure the backend environment variables with the database
connection details. 8. Start the backend and frontend using the
instructions provided by the project.

Note: PostgreSQL database creation may need to be performed separately
before running the SQL file, depending on how the file is written and
which tool is used.

7. IMPORTANT DATA AND SECURITY RULES

-   Never store administrator passwords as plain text.
-   Validate all user input on the backend.
-   Use parameterised SQL queries or a safe database library to prevent
    SQL injection.
-   Protect administrative routes and API endpoints.
-   Do not trust frontend stock values or member status.
-   Use database transactions for borrowing and returning.
-   Do not allow available_copies to become negative.
-   Do not allow available_copies to exceed total_copies.
-   Prevent duplicate returns.
-   Preserve borrowing history when books or members are no longer
    active.
-   Use foreign keys and suitable constraints to protect data integrity.

8. SUGGESTED PROJECT STRUCTURE

A suggested structure is:

library-management-system/ | |– frontend/ | |– src/ | |– public/ | | |–
backend/ | |– src/ | | |– modules/ | | | |– auth/ | | | |– books/ | | |
|– members/ | | | |– borrowing/ | | | |– returns/ | | | |– dashboard/ |
| |– database/ | |– library_management_system.sql | |– .env.example |–
README.txt

The exact folders may be adjusted to match the selected frontend and
backend frameworks.

9. TESTING CHECKLIST

Administrator: [ ] Login with valid credentials. [ ] Reject incorrect
credentials. [ ] Prevent access to protected pages without
authentication. [ ] Logout successfully.

Books: [ ] Add a book. [ ] View and search books. [ ] Edit a book. [ ]
Delete a book when safe. [ ] Prevent borrowing when no copies are
available.

Members: [ ] Add a member. [ ] View and search members. [ ] Edit a
member. [ ] Deactivate a member. [ ] Prevent inactive members from
borrowing.

Borrowing: [ ] Borrow an available book. [ ] Confirm that available
copies decrease by one. [ ] Prevent borrowing when stock is zero. [ ]
Prevent inactive members from borrowing. [ ] Confirm that the due date
is calculated correctly.

Returning: [ ] Return an active borrowing record. [ ] Confirm that
available copies increase by one. [ ] Prevent the same record from being
returned twice. [ ] Confirm that late returns are identified correctly.

Database: [ ] Confirm all five tables exist. [ ] Confirm primary and
foreign keys work. [ ] Confirm unique and check constraints work. [ ]
Confirm borrowing history remains available. [ ] Confirm failed
transactions do not leave stock and records inconsistent.

10. PROJECT SCOPE

This is an intentionally small library management system. Its main
purpose is to manage books, members, borrowing, returns, and overdue
records.

The initial version does not require: - Online member registration. -
Member self-service accounts. - Online payments or fines. - Email or SMS
notifications. - Multiple library branches. - Complex staff roles and
permissions. - Barcode or RFID integration.

These features can be considered in a future version if required.

11. FINAL DELIVERABLES

The completed project should include: - Working frontend application. -
Working backend application. - PostgreSQL database setup SQL file. -
Sample database records. - .env.example file. - This README.txt file. -
Instructions for installation and running the project. - Administrator
login instructions. - Testing instructions.

END OF README
