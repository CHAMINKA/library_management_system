-- Library Management System Database Schema
-- PostgreSQL Database

-- Drop existing database and recreate
DROP DATABASE IF EXISTS library_management_system;
CREATE DATABASE library_management_system;

-- Connect to the database
\c library_management_system;

-- Create admins table
CREATE TABLE admins (
    admin_id SERIAL PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create members table
CREATE TABLE members (
    member_id SERIAL PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create books table
CREATE TABLE books (
    book_id SERIAL PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(100) NOT NULL,
    isbn VARCHAR(20) UNIQUE,
    publisher VARCHAR(100),
    publication_year INTEGER,
    total_copies INTEGER DEFAULT 1 CHECK (total_copies >= 1),
    available_copies INTEGER DEFAULT 1 CHECK (available_copies >= 0),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT copies_not_negative CHECK (available_copies <= total_copies)
);

-- Create borrow_records table
CREATE TABLE borrow_records (
    borrow_id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(member_id) ON DELETE RESTRICT,
    book_id INTEGER NOT NULL REFERENCES books(book_id) ON DELETE RESTRICT,
    borrowed_at DATE DEFAULT CURRENT_DATE NOT NULL,
    due_date DATE NOT NULL,
    returned_at DATE,
    status VARCHAR(20) DEFAULT 'borrowed' CHECK (status IN ('borrowed', 'returned')),
    CONSTRAINT valid_dates CHECK (returned_at IS NULL OR returned_at >= borrowed_at)
);

-- Create indexes for better performance
CREATE INDEX idx_members_email ON members(email);
CREATE INDEX idx_members_status ON members(status);
CREATE INDEX idx_books_isbn ON books(isbn);
CREATE INDEX idx_books_status ON books(available_copies);
CREATE INDEX idx_borrow_records_member_id ON borrow_records(member_id);
CREATE INDEX idx_borrow_records_book_id ON borrow_records(book_id);
CREATE INDEX idx_borrow_records_status ON borrow_records(status);
CREATE INDEX idx_borrow_records_due_date ON borrow_records(due_date);

-- Insert sample admin account (username: admin, password: admin123)
-- Password hash generated with password_hash('admin123', PASSWORD_DEFAULT)
INSERT INTO admins (username, email, password_hash) VALUES
('admin', 'admin@library.com', '$2y$10$T.dQGHUrT5wWV8ZQSoKJuugw8mTH3xHNCd5t8xWuAOLlh8F/h5mkO');

-- Insert sample members (5 members)
INSERT INTO members (full_name, email, phone, address, status) VALUES
('John Smith', 'john.smith@email.com', '555-1234', '123 Main St, City', 'active'),
('Jane Doe', 'jane.doe@email.com', '555-5678', '456 Oak Ave, Town', 'active'),
('Michael Johnson', 'michael.j@email.com', '555-9012', '789 Pine Rd, Village', 'active'),
('Sarah Williams', 'sarah.w@email.com', '555-3456', '321 Elm St, County', 'active'),
('Robert Brown', 'robert.brown@email.com', '555-7890', '654 Birch Lane, State', 'inactive');

-- Insert sample books (10 books)
INSERT INTO books (title, author, isbn, publisher, publication_year, total_copies, available_copies) VALUES
('The Great Gatsby', 'F. Scott Fitzgerald', '978-0743273565', 'Scribner', 1925, 3, 3),
('To Kill a Mockingbird', 'Harper Lee', '978-0061120084', 'J.B. Lippincott', 1960, 2, 2),
('1984', 'George Orwell', '978-0451524935', 'Secker & Warburg', 1949, 2, 2),
('Pride and Prejudice', 'Jane Austen', '978-0141439518', 'T. Egerton', 1813, 1, 1),
('The Catcher in the Rye', 'J.D. Salinger', '978-0316769488', 'Little, Brown', 1951, 2, 2),
('Brave New World', 'Aldous Huxley', '978-0060850524', 'Chatto & Windus', 1932, 2, 2),
('The Hobbit', 'J.R.R. Tolkien', '978-0547928227', 'George Allen & Unwin', 1937, 3, 3),
('Fahrenheit 451', 'Ray Bradbury', '978-1451673319', 'Ballantine Books', 1953, 2, 2),
('Animal Farm', 'George Orwell', '978-0451526342', 'Secker & Warburg', 1945, 2, 2),
('Lord of the Flies', 'William Golding', '978-0571191475', 'Faber & Faber', 1954, 1, 1);

-- Insert sample borrowing records (current borrows)
INSERT INTO borrow_records (member_id, book_id, borrowed_at, due_date, status) VALUES
(1, 1, CURRENT_DATE - INTERVAL '5 days', CURRENT_DATE + INTERVAL '9 days', 'borrowed'),
(2, 2, CURRENT_DATE - INTERVAL '10 days', CURRENT_DATE + INTERVAL '4 days', 'borrowed'),
(3, 3, CURRENT_DATE - INTERVAL '15 days', CURRENT_DATE - INTERVAL '1 days', 'borrowed');

-- Insert sample returned records
INSERT INTO borrow_records (member_id, book_id, borrowed_at, due_date, returned_at, status) VALUES
(1, 4, CURRENT_DATE - INTERVAL '30 days', CURRENT_DATE - INTERVAL '16 days', CURRENT_DATE - INTERVAL '15 days', 'returned'),
(2, 5, CURRENT_DATE - INTERVAL '25 days', CURRENT_DATE - INTERVAL '11 days', CURRENT_DATE - INTERVAL '10 days', 'returned'),
(3, 6, CURRENT_DATE - INTERVAL '20 days', CURRENT_DATE - INTERVAL '6 days', CURRENT_DATE - INTERVAL '5 days', 'returned');

-- Insert sample overdue records
INSERT INTO borrow_records (member_id, book_id, borrowed_at, due_date, status) VALUES
(1, 7, CURRENT_DATE - INTERVAL '20 days', CURRENT_DATE - INTERVAL '6 days', 'borrowed'),
(2, 8, CURRENT_DATE - INTERVAL '25 days', CURRENT_DATE - INTERVAL '11 days', 'borrowed');

-- Update available copies based on borrow records
UPDATE books SET available_copies = total_copies - 1 WHERE book_id IN (1, 2, 3, 7, 8);
UPDATE books SET available_copies = total_copies - 0 WHERE book_id IN (4, 5, 6, 9, 10);

-- Create function to update updated_at timestamp
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Create triggers for updated_at
CREATE TRIGGER update_members_updated_at BEFORE UPDATE ON members
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_books_updated_at BEFORE UPDATE ON books
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
