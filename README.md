# Campus Library Manager

A browser-based CRUD system for a campus library. It uses PHP and MySQL/MariaDB through XAMPP, so the database can be shown live in phpMyAdmin.

## Run

```powershell
php -S localhost:8000
```

Open `http://localhost:8000` in a browser.

The app automatically creates a MySQL database named `campus_library_manager`.

For XAMPP Apache, copy this project folder into `C:\xampp\htdocs\campus-library-manager`, start Apache and MySQL, then open:

`http://localhost/campus-library-manager`

## Demo Login

- Username: `admin`
- Password: `admin123`

Borrower:

- Username: `borrower`
- Password: `borrower123`

Second borrower:

- Username: `noah`
- Password: `noah123`

## CRUD Demo Flow

- Admin create: add books, borrowers, and categories.
- Admin read: view books, borrowers, categories, and loans in tables.
- Admin update: edit existing book records.
- Admin delete/archive: archive book records and restore archived books.
- Borrower create: request a book loan.
- Borrower read: browse catalog and view personal loan history.
- Borrower update: return borrowed books, changing loan status and book availability.

## Database

The MySQL database is created automatically after the first page load.

Open XAMPP phpMyAdmin and select:

`campus_library_manager`

Tables:

- `users` with primary key `user_id`
- `categories` with primary key `category_id`
- `members` with primary key `member_id`
- `books` with primary key `book_id` and foreign key `category_id`
- `loans` with primary key `loan_id` and foreign keys `book_id`, `member_id`
