# Library Management System

A complete, functional Library Management System built with PHP and PostgreSQL.

## Features

- **Admin Authentication**: Secure login with bcrypt password hashing and CSRF protection
- **Book Management**: Full CRUD operations with search functionality
- **Member Management**: Register, edit, deactivate members with borrowing history preservation
- **Book Borrowing**: Transaction-based borrowing with automatic due date calculation (14 days)
- **Book Returning**: Transaction-based returns with overdue detection
- **Overdue Management**: Dynamic calculation of overdue books
- **Dashboard**: Real-time statistics and activity monitoring

## Technology Stack

- **Backend**: PHP 8.3+
- **Database**: PostgreSQL 12+
- **Frontend**: Bootstrap 5 with custom styling
- **Security**: CSRF tokens, prepared statements, bcrypt password hashing

## Database Design

### Tables

1. **admins** - Administrator accounts
2. **members** - Library members
3. **books** - Book catalog
4. **borrow_records** - Borrowing/return records

### Key Features

- Foreign key constraints with RESTRICT to preserve history
- CHECK constraints for data integrity
- Indexes for performance optimization
- Triggers for automatic timestamp updates
- Transactions for atomic borrow/return operations

## Installation

### Prerequisites

- PHP 8.3 or higher
- PostgreSQL 12 or higher
- Web server (Apache, Nginx, or PHP built-in server)

### Database Setup

1. Start PostgreSQL service
2. Open pgAdmin or use psql
3. Execute the SQL file:

```bash
psql -U postgres -f library_management_system.sql
```

Or in pgAdmin:
- Open Query Tool
- Open `library_management_system.sql`
- Execute the script

### Configuration

Edit `config.php` with your database credentials:

```php
define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_NAME', 'library_management_system');
define('DB_USER', 'postgres');
define('DB_PASSWORD', 'your_password');
```

### Running the Application

Using PHP built-in server:

```bash
php -S localhost:8000
```

Access the application at: `http://localhost:8000`

## Default Admin Login

- **Username**: `admin`
- **Password**: `admin123`

**Important**: Change the default password in production!

## Usage

### Dashboard
- View real-time statistics
- Monitor overdue books
- See recent borrowing activity

### Books
- Add new books with ISBN validation
- Search books by title, author, or ISBN
- Edit book information
- Delete books (only if no borrowing history)
- Track available copies

### Members
- Register new members
- Search members by name, email, or phone
- Edit member information
- Activate/deactivate members
- View member borrowing history
- Delete members (only if no borrowing history)

### Borrow Books
- Select active member
- Select available book
- Set borrow date
- Automatic due date calculation (14 days)
- Transaction-based atomic operation

### Return Books
- View all currently borrowed books
- Identify overdue books with days overdue
- Return books with one click
- Transaction-based atomic operation
- Prevent duplicate returns

### Borrowing History
- View all borrowing records
- Filter by status (borrowed/returned/overdue)
- Complete audit trail

## Security Features

- **CSRF Protection**: All forms include CSRF tokens
- **SQL Injection Prevention**: All queries use prepared statements
- **XSS Protection**: Input sanitization and output escaping
- **Password Security**: bcrypt hashing for all passwords
- **Session Security**: Secure session configuration with HTTP-only cookies
- **Authentication**: Session-based authentication with regeneration on login

## Database Transactions

The system uses PostgreSQL transactions for critical operations:

- **Borrowing**: Creates borrow record and updates book stock atomically
- **Returning**: Updates borrow record and increases available copies atomically
- Prevents race conditions and data inconsistencies

## Overdue Detection

Overdue books are calculated dynamically using SQL:

```sql
SELECT * FROM borrow_records
WHERE status = 'borrowed'
AND due_date < CURRENT_DATE
```

No separate overdue table needed - status is calculated in real-time.

## Data Preservation

The system follows the principle of preserving historical data:

- Members are deactivated instead of deleted if they have borrowing history
- Books cannot be deleted if they have borrowing records
- All borrowing records are preserved for audit trail

## Project Structure

```
library-management-system/
├── config.php                 # Database configuration
├── security.php               # Security helpers and validation
├── library_management_system.sql  # Complete database schema
├── index.php                  # Dashboard
├── login.php                  # Login page
├── logout.php                 # Logout handler
├── books.php                  # Book management
├── members.php                # Member management
├── borrow.php                 # Borrow books
├── return.php                 # Return books
├── history.php                # Borrowing history
└── README.md                  # This file
```

## Testing Checklist

- [x] Admin login with correct credentials
- [x] Admin login rejection with wrong credentials
- [x] Add, edit, delete books
- [x] Add, edit, deactivate members
- [x] Borrow available books
- [x] Prevent borrowing when stock is zero
- [x] Prevent borrowing by inactive members
- [x] Return borrowed books
- [x] Prevent duplicate returns
- [x] Overdue detection and display
- [x] Database relationship integrity
- [x] Transaction rollback on errors

## License

MIT License
