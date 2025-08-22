# Library Management System

A web-based Library Management System built with PHP, MySQL, and XAMPP.

## Features

### User Roles
- Admin
- Student

### Admin Features
- Authentication & Session Management
- Book Management (Add/Update/Delete/View)
- Student Information Management
- View and Manage Book Issues/Returns
- Track Available Units

### Book Management
- Issue books to students
- Return book processing
- Due date tracking
- Book stock management
- Filter and search capabilities

## Technologies Used
- HTML/CSS for frontend
- JavaScript for client-side functionality
- PHP for backend
- MySQL (XAMPP) for database

## Database Structure
- admins: Store admin user information
- books: Manage book inventory
- students: Student records
- issued_books: Track book lending history

## Setup Instructions

1. Install XAMPP on your system
2. Clone this repository to `htdocs` folder in your XAMPP installation
3. Start Apache and MySQL services in XAMPP Control Panel
4. Import the database schema using phpMyAdmin
5. Access the application at `http://localhost/LMS`

## Database Schema

### Admin Table
- AdminID (PK)
- Username
- Password

### Book Table
- BookID (PK)
- Title
- Author
- Publisher
- Category
- TotalUnits
- AvailableUnits

### Student Table
- StudentID (PK)
- Name
- RollNumber
- Class
- Section

### Issued_Book Table
- IssueID (PK)
- StudentID (FK)
- BookID (FK)
- IssueDate
- DueDate
- ReturnDate
- ReturnStatus 