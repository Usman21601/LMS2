-- Create database
CREATE DATABASE IF NOT EXISTS lms;
USE lms;

-- Admin table
CREATE TABLE IF NOT EXISTS admins (
    AdminID INT PRIMARY KEY AUTO_INCREMENT,
    Username VARCHAR(50) NOT NULL UNIQUE,
    Password VARCHAR(255) NOT NULL
);

-- Book table
CREATE TABLE IF NOT EXISTS books (
    BookID INT PRIMARY KEY AUTO_INCREMENT,
    Title VARCHAR(255) NOT NULL,
    Author VARCHAR(255) NOT NULL,
    Publisher VARCHAR(255) NOT NULL,
    Category VARCHAR(100) NOT NULL,
    TotalUnits INT NOT NULL DEFAULT 0,
    AvailableUnits INT NOT NULL DEFAULT 0,
    CONSTRAINT check_units CHECK (AvailableUnits <= TotalUnits)
);

-- Student table
CREATE TABLE IF NOT EXISTS students (
    StudentID INT PRIMARY KEY AUTO_INCREMENT,
    FirstName VARCHAR(50) NOT NULL,
    LastName VARCHAR(50) NOT NULL,
    Email VARCHAR(100) NOT NULL UNIQUE,
    Password VARCHAR(255) NOT NULL,
    DateOfBirth DATE,
    PhoneNumber VARCHAR(20),
    Address TEXT,
    EnrollmentDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Issued_Book table
CREATE TABLE IF NOT EXISTS issued_books (
    IssueID INT PRIMARY KEY AUTO_INCREMENT,
    StudentID INT,
    BookID INT,
    IssueDate DATE NOT NULL,
    DueDate DATE NOT NULL,
    ReturnDate DATE,
    ReturnStatus VARCHAR(20) DEFAULT 'Pending',
    FOREIGN KEY (StudentID) REFERENCES students(StudentID),
    FOREIGN KEY (BookID) REFERENCES books(BookID)
);

-- Insert default admin user (password: admin123)
INSERT INTO admins (Username, Password) VALUES ('admin', '$2y$10$8K1p/bkyzMZFX.UZv8E7YuR1Yw0MZhAVxQY1wkd6n7CXV9NYzH6Ni');
