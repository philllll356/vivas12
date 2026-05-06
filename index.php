<?php
declare(strict_types=1);

$sessionDir = __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'sessions';
if (!is_dir($sessionDir)) {
    mkdir($sessionDir, 0777, true);
}
session_save_path($sessionDir);
session_start();

const APP_NAME = 'Campus Library Manager';
const PAGE_SIZE = 6;
const DB_HOST = '127.0.0.1';
const DB_NAME = 'vivas12';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $server = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS);
    $server->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    initializeDatabase($pdo);

    return $pdo;
}

function columnExists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $stmt->execute([$table, $column]);
    return (int) $stmt->fetchColumn() > 0;
}

function initializeDatabase(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categories (
            category_id INT AUTO_INCREMENT PRIMARY KEY,
            category_name VARCHAR(80) NOT NULL UNIQUE,
            description TEXT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS members (
            member_id INT AUTO_INCREMENT PRIMARY KEY,
            student_no VARCHAR(30) NOT NULL UNIQUE,
            full_name VARCHAR(120) NOT NULL,
            program VARCHAR(120) NOT NULL,
            email VARCHAR(150) NOT NULL UNIQUE,
            phone VARCHAR(30) NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS users (
            user_id INT AUTO_INCREMENT PRIMARY KEY,
            member_id INT NULL,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(120) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'borrower',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (member_id) REFERENCES members(member_id)
                ON UPDATE CASCADE
                ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS books (
            book_id INT AUTO_INCREMENT PRIMARY KEY,
            category_id INT NOT NULL,
            isbn VARCHAR(20) NOT NULL UNIQUE,
            title VARCHAR(160) NOT NULL,
            author VARCHAR(120) NOT NULL,
            publisher VARCHAR(120) NULL,
            published_year INT NULL,
            shelf_location VARCHAR(30) NOT NULL,
            copies_total INT NOT NULL CHECK (copies_total >= 0),
            copies_available INT NOT NULL CHECK (copies_available >= 0),
            is_archived TINYINT(1) NOT NULL DEFAULT 0 CHECK (is_archived IN (0, 1)),
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(category_id)
                ON UPDATE CASCADE
                ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS loans (
            loan_id INT AUTO_INCREMENT PRIMARY KEY,
            book_id INT NOT NULL,
            member_id INT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            borrowed_at DATETIME NULL,
            due_at DATE NULL,
            returned_at DATETIME NULL,
            notes VARCHAR(255) NULL,
            FOREIGN KEY (book_id) REFERENCES books(book_id)
                ON UPDATE CASCADE
                ON DELETE RESTRICT,
            FOREIGN KEY (member_id) REFERENCES members(member_id)
                ON UPDATE CASCADE
                ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $migrations = [
        ['members', 'phone', "ALTER TABLE members ADD phone VARCHAR(30) NULL"],
        ['members', 'status', "ALTER TABLE members ADD status VARCHAR(20) NOT NULL DEFAULT 'active'"],
        ['users', 'member_id', "ALTER TABLE users ADD member_id INT NULL"],
        ['users', 'role', "ALTER TABLE users ADD role VARCHAR(20) NOT NULL DEFAULT 'borrower'"],
        ['books', 'publisher', "ALTER TABLE books ADD publisher VARCHAR(120) NULL"],
        ['books', 'published_year', "ALTER TABLE books ADD published_year INT NULL"],
        ['loans', 'status', "ALTER TABLE loans ADD status VARCHAR(20) NOT NULL DEFAULT 'borrowed'"],
        ['loans', 'requested_at', "ALTER TABLE loans ADD requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP"],
        ['loans', 'notes', "ALTER TABLE loans ADD notes VARCHAR(255) NULL"],
    ];

    foreach ($migrations as [$table, $column, $sql]) {
        if (!columnExists($pdo, $table, $column)) {
            $pdo->exec($sql);
        }
    }

    $pdo->exec("
        ALTER TABLE loans MODIFY borrowed_at DATETIME NULL;
        ALTER TABLE loans MODIFY due_at DATE NULL;
        ALTER TABLE loans MODIFY returned_at DATETIME NULL;
        ALTER TABLE loans MODIFY status VARCHAR(20) NOT NULL DEFAULT 'pending';
    ");

    if ((int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn() === 0) {
        $stmt = $pdo->prepare('INSERT INTO categories (category_name, description) VALUES (?, ?)');
        foreach ([
            ['Programming', 'Software development and computer science books'],
            ['Business', 'Accounting, entrepreneurship, and management titles'],
            ['Research', 'Academic writing, thesis, and methodology references'],
            ['General Education', 'Core subjects and general reference books'],
            ['Fiction', 'Stories, novels, and leisure reading'],
        ] as $category) {
            $stmt->execute($category);
        }
    }

    if ((int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn() === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO members (student_no, full_name, program, email, phone) VALUES (?, ?, ?, ?, ?)'
        );
        foreach ([
            ['STU-2026-001', 'Mika Santos', 'BS Information Systems', 'mika.santos@example.edu', '09170000001'],
            ['STU-2026-002', 'Noah Reyes', 'BS Computer Science', 'noah.reyes@example.edu', '09170000002'],
            ['STU-2026-003', 'Iris Tan', 'BS Business Administration', 'iris.tan@example.edu', '09170000003'],
        ] as $member) {
            $stmt->execute($member);
        }
    }

    $adminExists = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
    $adminExists->execute(['admin']);
    if ((int) $adminExists->fetchColumn() === 0) {
        $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)');
        $stmt->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'Library Administrator', 'admin']);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE username = 'admin'");
        $stmt->execute();
    }

    $borrowerExists = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
    $borrowerExists->execute(['borrower']);
    if ((int) $borrowerExists->fetchColumn() === 0) {
        $memberId = (int) $pdo->query("SELECT member_id FROM members WHERE student_no = 'STU-2026-001'")->fetchColumn();
        $stmt = $pdo->prepare(
            'INSERT INTO users (member_id, username, password_hash, full_name, role) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$memberId, 'borrower', password_hash('borrower123', PASSWORD_DEFAULT), 'Mika Santos', 'borrower']);
    } else {
        $memberId = (int) $pdo->query("SELECT member_id FROM members WHERE student_no = 'STU-2026-001'")->fetchColumn();
        $stmt = $pdo->prepare("UPDATE users SET role = 'borrower', member_id = COALESCE(member_id, ?) WHERE username = 'borrower'");
        $stmt->execute([$memberId]);
    }

    if ((int) $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn() === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO books
             (category_id, isbn, title, author, publisher, published_year, shelf_location, copies_total, copies_available)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ([
            [1, '9780132350884', 'Clean Code', 'Robert C. Martin', 'Prentice Hall', 2008, 'A1-01', 5, 5],
            [1, '9781491950296', 'Designing Data-Intensive Applications', 'Martin Kleppmann', 'O Reilly', 2017, 'A1-02', 3, 3],
            [2, '9780066620992', 'Good to Great', 'Jim Collins', 'HarperBusiness', 2001, 'B2-03', 4, 4],
            [3, '9781412961271', 'Research Design', 'John W. Creswell', 'SAGE', 2009, 'C3-05', 2, 2],
            [4, '9780321982384', 'The Craft of Research', 'Wayne C. Booth', 'University of Chicago Press', 2016, 'C3-07', 3, 3],
            [1, '9780201633610', 'Design Patterns', 'Erich Gamma', 'Addison-Wesley', 1994, 'A1-04', 2, 2],
            [2, '9780307887894', 'The Lean Startup', 'Eric Ries', 'Crown Business', 2011, 'B2-01', 4, 4],
            [5, '9780141439600', 'Jane Eyre', 'Charlotte Bronte', 'Penguin Classics', 2003, 'F5-09', 3, 3],
        ] as $book) {
            $stmt->execute($book);
        }
    }

    reconcileBookAvailability($pdo);
}

function reconcileBookAvailability(PDO $pdo): void
{
    $pdo->exec("
        UPDATE books b
        LEFT JOIN (
            SELECT book_id, COUNT(*) AS borrowed_count
            FROM loans
            WHERE status = 'borrowed'
            GROUP BY book_id
        ) active_loans ON active_loans.book_id = b.book_id
        SET b.copies_available = GREATEST(0, b.copies_total - COALESCE(active_loans.borrowed_count, 0))
    ");
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path = 'index.php'): never
{
    header('Location: ' . $path);
    exit;
}

function flash(?string $message = null, string $type = 'success'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        return null;
    }

    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isAdmin(): bool
{
    return (currentUser()['role'] ?? '') === 'admin';
}

function requireLogin(): void
{
    if (!currentUser()) {
        redirect('index.php?login=1');
    }
}

function requireAdmin(): void
{
    requireLogin();
    if (!isAdmin()) {
        flash('Only administrators can use that action.', 'error');
        redirect();
    }
}

function validateBook(array $input): array
{
    $book = [
        'category_id' => (int) ($input['category_id'] ?? 0),
        'isbn' => trim((string) ($input['isbn'] ?? '')),
        'title' => trim((string) ($input['title'] ?? '')),
        'author' => trim((string) ($input['author'] ?? '')),
        'publisher' => trim((string) ($input['publisher'] ?? '')),
        'published_year' => (int) ($input['published_year'] ?? 0),
        'shelf_location' => trim((string) ($input['shelf_location'] ?? '')),
        'copies_total' => filter_var($input['copies_total'] ?? null, FILTER_VALIDATE_INT),
        'copies_available' => filter_var($input['copies_available'] ?? null, FILTER_VALIDATE_INT),
    ];
    $errors = [];

    if ($book['category_id'] <= 0) {
        $errors[] = 'Choose a category.';
    }
    if ($book['title'] === '') {
        $errors[] = 'Book title is required.';
    }
    if ($book['author'] === '') {
        $errors[] = 'Author is required.';
    }
    if (!preg_match('/^[0-9-]{10,20}$/', $book['isbn'])) {
        $errors[] = 'ISBN must be 10 to 20 digits or dashes.';
    }
    if ($book['shelf_location'] === '') {
        $errors[] = 'Shelf location is required.';
    }
    if ($book['published_year'] < 0 || $book['published_year'] > (int) date('Y') + 1) {
        $errors[] = 'Published year is invalid.';
    }
    if ($book['copies_total'] === false || $book['copies_total'] < 0) {
        $errors[] = 'Total copies must be zero or higher.';
    }
    if ($book['copies_available'] === false || $book['copies_available'] < 0) {
        $errors[] = 'Available copies must be zero or higher.';
    }
    if ($book['copies_total'] !== false && $book['copies_available'] !== false && $book['copies_available'] > $book['copies_total']) {
        $errors[] = 'Available copies cannot exceed total copies.';
    }

    $book['publisher'] = $book['publisher'] === '' ? null : $book['publisher'];
    $book['published_year'] = $book['published_year'] === 0 ? null : $book['published_year'];

    return [$errors, $book];
}

function validateMember(array $input): array
{
    $member = [
        'student_no' => trim((string) ($input['student_no'] ?? '')),
        'full_name' => trim((string) ($input['full_name'] ?? '')),
        'program' => trim((string) ($input['program'] ?? '')),
        'email' => trim((string) ($input['email'] ?? '')),
        'phone' => trim((string) ($input['phone'] ?? '')),
    ];
    $errors = [];

    if ($member['student_no'] === '') {
        $errors[] = 'Student number is required.';
    }
    if ($member['full_name'] === '') {
        $errors[] = 'Full name is required.';
    }
    if ($member['program'] === '') {
        $errors[] = 'Program is required.';
    }
    if (!filter_var($member['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email is required.';
    }

    return [$errors, $member];
}

function handlePost(PDO $pdo): void
{
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([trim((string) ($_POST['username'] ?? ''))]);
        $user = $stmt->fetch();

        if ($user && password_verify((string) ($_POST['password'] ?? ''), $user['password_hash'])) {
            $_SESSION['user'] = [
                'id' => (int) $user['user_id'],
                'member_id' => $user['member_id'] ? (int) $user['member_id'] : null,
                'name' => $user['full_name'],
                'role' => $user['role'],
            ];
            flash('Welcome back, ' . $user['full_name'] . '.');
            redirect();
        }

        flash('Invalid username or password.', 'error');
        redirect('index.php?login=1');
    }

    if ($action === 'logout') {
        session_destroy();
        redirect('index.php?login=1');
    }

    requireLogin();

    if (in_array($action, ['create_book', 'update_book', 'archive_book', 'restore_book', 'create_member', 'create_category', 'approve_loan', 'reject_loan', 'admin_return'], true)) {
        requireAdmin();
    }

    if ($action === 'create_book' || $action === 'update_book') {
        [$errors, $book] = validateBook($_POST);
        if ($errors) {
            flash(implode(' ', $errors), 'error');
            redirect($action === 'update_book' ? 'index.php?view=admin&edit=' . (int) ($_POST['book_id'] ?? 0) : 'index.php?view=admin');
        }

        try {
            if ($action === 'create_book') {
                $stmt = $pdo->prepare(
                    'INSERT INTO books
                     (category_id, isbn, title, author, publisher, published_year, shelf_location, copies_total, copies_available)
                     VALUES (:category_id, :isbn, :title, :author, :publisher, :published_year, :shelf_location, :copies_total, :copies_available)'
                );
                $stmt->execute($book);
                flash('Book added successfully.');
            } else {
                $book['book_id'] = (int) ($_POST['book_id'] ?? 0);
                $stmt = $pdo->prepare(
                    'UPDATE books SET
                        category_id = :category_id,
                        isbn = :isbn,
                        title = :title,
                        author = :author,
                        publisher = :publisher,
                        published_year = :published_year,
                        shelf_location = :shelf_location,
                        copies_total = :copies_total,
                        copies_available = :copies_available
                     WHERE book_id = :book_id'
                );
                $stmt->execute($book);
                flash('Book updated successfully.');
            }
        } catch (PDOException $exception) {
            flash(str_contains($exception->getMessage(), 'Duplicate') ? 'That ISBN already exists.' : 'Database error: ' . $exception->getMessage(), 'error');
        }
        redirect('index.php?view=admin');
    }

    if ($action === 'archive_book' || $action === 'restore_book') {
        $bookId = (int) ($_POST['book_id'] ?? 0);
        if ($action === 'archive_book') {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE book_id = ? AND status IN ('pending', 'borrowed')");
            $stmt->execute([$bookId]);
            if ((int) $stmt->fetchColumn() > 0) {
                flash('This book has pending or borrowed records, so it cannot be archived yet.', 'error');
                redirect('index.php?view=admin');
            }
        }

        $stmt = $pdo->prepare('UPDATE books SET is_archived = ? WHERE book_id = ?');
        $stmt->execute([$action === 'archive_book' ? 1 : 0, $bookId]);
        flash($action === 'archive_book' ? 'Book archived.' : 'Book restored.');
        redirect('index.php?view=admin');
    }

    if ($action === 'create_member') {
        [$errors, $member] = validateMember($_POST);
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if ($username === '') {
            $errors[] = 'Borrower username is required.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Borrower password must be at least 6 characters.';
        }
        if ($errors) {
            flash(implode(' ', $errors), 'error');
            redirect('index.php?view=admin&tab=members');
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                throw new RuntimeException('Username already exists. Please choose another username.');
            }

            $stmt = $pdo->prepare('SELECT * FROM members WHERE student_no = ? OR email = ?');
            $stmt->execute([$member['student_no'], $member['email']]);
            $matches = $stmt->fetchAll();

            if (count($matches) > 1) {
                throw new RuntimeException('Student number and email belong to different existing members.');
            }

            if (count($matches) === 1) {
                $existingMember = $matches[0];
                if ($existingMember['student_no'] !== $member['student_no']) {
                    throw new RuntimeException('Email already exists under another student number.');
                }
                if ($existingMember['email'] !== $member['email']) {
                    throw new RuntimeException('Student number already exists with another email address.');
                }

                $stmt = $pdo->prepare('SELECT username FROM users WHERE member_id = ?');
                $stmt->execute([$existingMember['member_id']]);
                $existingUser = $stmt->fetch();
                if ($existingUser) {
                    throw new RuntimeException('This borrower already has a login account: ' . $existingUser['username']);
                }

                $memberId = (int) $existingMember['member_id'];
                $stmt = $pdo->prepare('UPDATE members SET full_name = ?, program = ?, phone = ?, status = ? WHERE member_id = ?');
                $stmt->execute([$member['full_name'], $member['program'], $member['phone'], 'active', $memberId]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO members (student_no, full_name, program, email, phone) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$member['student_no'], $member['full_name'], $member['program'], $member['email'], $member['phone']]);
                $memberId = (int) $pdo->lastInsertId();
            }

            $stmt = $pdo->prepare('INSERT INTO users (member_id, username, password_hash, full_name, role) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$memberId, $username, password_hash($password, PASSWORD_DEFAULT), $member['full_name'], 'borrower']);
            $pdo->commit();
            flash('Borrower account created.');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = str_contains($exception->getMessage(), 'Duplicate')
                ? 'Duplicate record found. Please check the student number, email, or username.'
                : $exception->getMessage();
            flash($message, 'error');
        }
        redirect('index.php?view=admin&tab=members');
    }

    if ($action === 'create_category') {
        $name = trim((string) ($_POST['category_name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        if ($name === '') {
            flash('Category name is required.', 'error');
            redirect('index.php?view=admin&tab=categories');
        }
        try {
            $stmt = $pdo->prepare('INSERT INTO categories (category_name, description) VALUES (?, ?)');
            $stmt->execute([$name, $description]);
            flash('Category added.');
        } catch (PDOException) {
            flash('That category already exists.', 'error');
        }
        redirect('index.php?view=admin&tab=categories');
    }

    if ($action === 'request_loan') {
        $user = currentUser();
        if (($user['role'] ?? '') !== 'borrower' || !$user['member_id']) {
            flash('Only borrower accounts can request books.', 'error');
            redirect();
        }
        $bookId = (int) ($_POST['book_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT copies_available, is_archived FROM books WHERE book_id = ?");
        $stmt->execute([$bookId]);
        $book = $stmt->fetch();
        if (!$book || (int) $book['is_archived'] === 1 || (int) $book['copies_available'] <= 0) {
            flash('This book is not available for request.', 'error');
            redirect();
        }
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE book_id = ? AND member_id = ? AND status IN ('pending', 'borrowed')");
        $stmt->execute([$bookId, $user['member_id']]);
        if ((int) $stmt->fetchColumn() > 0) {
            flash('You already have a pending or borrowed record for this book.', 'error');
            redirect();
        }
        $stmt = $pdo->prepare('INSERT INTO loans (book_id, member_id, status, notes) VALUES (?, ?, ?, ?)');
        $stmt->execute([$bookId, $user['member_id'], 'pending', 'Borrower requested from dashboard']);
        flash('Book request sent to admin.');
        redirect();
    }

    if ($action === 'approve_loan') {
        $loanId = (int) ($_POST['loan_id'] ?? 0);
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                "SELECT l.*, b.copies_available
                 FROM loans l
                 JOIN books b ON b.book_id = l.book_id
                 WHERE l.loan_id = ? AND l.status = 'pending'
                 FOR UPDATE"
            );
            $stmt->execute([$loanId]);
            $loan = $stmt->fetch();
            if (!$loan || (int) $loan['copies_available'] <= 0) {
                throw new RuntimeException('Loan cannot be approved because no copy is available.');
            }
            $pdo->prepare('UPDATE books SET copies_available = copies_available - 1 WHERE book_id = ?')->execute([$loan['book_id']]);
            $pdo->prepare("UPDATE loans SET status = 'borrowed', borrowed_at = CURRENT_TIMESTAMP, due_at = DATE_ADD(CURDATE(), INTERVAL 7 DAY) WHERE loan_id = ?")->execute([$loanId]);
            $pdo->commit();
            flash('Loan request approved.');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash($exception->getMessage(), 'error');
        }
        redirect('index.php?view=admin&tab=loans');
    }

    if ($action === 'reject_loan') {
        $loanId = (int) ($_POST['loan_id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE loans SET status = 'rejected', notes = 'Rejected by admin' WHERE loan_id = ? AND status = 'pending'");
        $stmt->execute([$loanId]);
        flash('Loan request rejected.');
        redirect('index.php?view=admin&tab=loans');
    }

    if ($action === 'return_loan' || $action === 'admin_return') {
        $loanId = (int) ($_POST['loan_id'] ?? 0);
        $user = currentUser();
        try {
            $pdo->beginTransaction();
            $sql = "SELECT * FROM loans WHERE loan_id = ? AND status = 'borrowed'";
            $params = [$loanId];
            if ($action === 'return_loan' && ($user['role'] ?? '') === 'borrower') {
                $sql .= ' AND member_id = ?';
                $params[] = $user['member_id'];
            }
            $stmt = $pdo->prepare($sql . ' FOR UPDATE');
            $stmt->execute($params);
            $loan = $stmt->fetch();
            if (!$loan) {
                throw new RuntimeException('Borrowed record was not found.');
            }
            $pdo->prepare("UPDATE loans SET status = 'returned', returned_at = CURRENT_TIMESTAMP WHERE loan_id = ?")->execute([$loanId]);
            $pdo->prepare('UPDATE books SET copies_available = LEAST(copies_total, copies_available + 1) WHERE book_id = ?')->execute([$loan['book_id']]);
            $pdo->commit();
            flash('Book returned successfully.');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash($exception->getMessage(), 'error');
        }
        redirect(isAdmin() ? 'index.php?view=admin&tab=loans' : 'index.php?view=borrower&tab=loans');
    }
}

function getCategories(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM categories ORDER BY category_name')->fetchAll();
}

function getMembers(PDO $pdo): array
{
    return $pdo->query(
        'SELECT m.*, u.username
         FROM members m
         LEFT JOIN users u ON u.member_id = m.member_id
         ORDER BY m.member_id DESC'
    )->fetchAll();
}

function getBookForEdit(PDO $pdo): ?array
{
    $bookId = (int) ($_GET['edit'] ?? 0);
    if ($bookId <= 0) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM books WHERE book_id = ?');
    $stmt->execute([$bookId]);
    return $stmt->fetch() ?: null;
}

function getBookFilters(): array
{
    $requestedStatus = $_GET['status'] ?? 'active';
    return [
        'search' => trim((string) ($_GET['search'] ?? '')),
        'category_id' => (int) ($_GET['category_id'] ?? 0),
        'status' => in_array($requestedStatus, ['active', 'archived', 'all'], true) ? $requestedStatus : 'active',
        'page' => max(1, (int) ($_GET['page'] ?? 1)),
    ];
}

function getBooks(PDO $pdo, array $filters): array
{
    $where = [];
    $params = [];
    if ($filters['search'] !== '') {
        $where[] = '(b.title LIKE :search OR b.author LIKE :search OR b.isbn LIKE :search OR b.publisher LIKE :search)';
        $params['search'] = '%' . $filters['search'] . '%';
    }
    if ($filters['category_id'] > 0) {
        $where[] = 'b.category_id = :category_id';
        $params['category_id'] = $filters['category_id'];
    }
    if ($filters['status'] === 'active') {
        $where[] = 'b.is_archived = 0';
    } elseif ($filters['status'] === 'archived') {
        $where[] = 'b.is_archived = 1';
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM books b $whereSql");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $pageCount = max(1, (int) ceil($total / PAGE_SIZE));
    $page = min(max(1, $filters['page']), $pageCount);
    $offset = ($page - 1) * PAGE_SIZE;

    $stmt = $pdo->prepare(
        "SELECT b.*, c.category_name,
            SUM(CASE WHEN l.status = 'borrowed' THEN 1 ELSE 0 END) AS active_loans,
            SUM(CASE WHEN l.status = 'pending' THEN 1 ELSE 0 END) AS pending_loans
         FROM books b
         JOIN categories c ON c.category_id = b.category_id
         LEFT JOIN loans l ON l.book_id = b.book_id
         $whereSql
         GROUP BY b.book_id
         ORDER BY b.updated_at DESC, b.book_id DESC
         LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', PAGE_SIZE, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return [$stmt->fetchAll(), $total, $page, $pageCount];
}

function getLoans(PDO $pdo, ?int $memberId = null): array
{
    $sql = "
        SELECT l.*, b.title, b.isbn, b.shelf_location, m.full_name, m.student_no
        FROM loans l
        JOIN books b ON b.book_id = l.book_id
        JOIN members m ON m.member_id = l.member_id
    ";
    $params = [];
    if ($memberId !== null) {
        $sql .= ' WHERE l.member_id = ?';
        $params[] = $memberId;
    }
    $sql .= " ORDER BY FIELD(l.status, 'pending', 'borrowed', 'returned', 'rejected'), l.requested_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getStats(PDO $pdo, ?int $memberId = null): array
{
    if ($memberId !== null) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE member_id = ? AND status = 'pending'");
        $stmt->execute([$memberId]);
        $pending = (int) $stmt->fetchColumn();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE member_id = ? AND status = 'borrowed'");
        $stmt->execute([$memberId]);
        $borrowed = (int) $stmt->fetchColumn();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE member_id = ? AND status = 'returned'");
        $stmt->execute([$memberId]);
        $returned = (int) $stmt->fetchColumn();
        return [
            'available' => (int) $pdo->query('SELECT COUNT(*) FROM books WHERE is_archived = 0 AND copies_available > 0')->fetchColumn(),
            'pending' => $pending,
            'borrowed' => $borrowed,
            'returned' => $returned,
        ];
    }

    return [
        'books' => (int) $pdo->query('SELECT COUNT(*) FROM books WHERE is_archived = 0')->fetchColumn(),
        'members' => (int) $pdo->query("SELECT COUNT(*) FROM members WHERE status = 'active'")->fetchColumn(),
        'pending' => (int) $pdo->query("SELECT COUNT(*) FROM loans WHERE status = 'pending'")->fetchColumn(),
        'borrowed' => (int) $pdo->query("SELECT COUNT(*) FROM loans WHERE status = 'borrowed'")->fetchColumn(),
    ];
}

function getBorrowerActiveBookIds(PDO $pdo, ?int $memberId): array
{
    if (!$memberId) {
        return [];
    }

    $stmt = $pdo->prepare("SELECT book_id FROM loans WHERE member_id = ? AND status IN ('pending', 'borrowed')");
    $stmt->execute([$memberId]);
    return array_map('intval', array_column($stmt->fetchAll(), 'book_id'));
}

function queryString(array $changes): string
{
    return http_build_query(array_merge($_GET, $changes));
}

$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handlePost($pdo);
}

$isLoginPage = isset($_GET['login']) && !currentUser();
if (!$isLoginPage) {
    requireLogin();
}

$flash = flash();
$user = currentUser();
$view = $_GET['view'] ?? ($user && ($user['role'] ?? '') === 'admin' ? 'admin' : 'borrower');
if ($user && ($user['role'] ?? '') !== 'admin') {
    $view = 'borrower';
}
$isAdminDashboard = $view === 'admin' && isAdmin();
$borrowerMemberId = null;
if ($user) {
    if (($user['role'] ?? '') === 'borrower') {
        $borrowerMemberId = (int) $user['member_id'];
    } elseif (!$isAdminDashboard) {
        $borrowerMemberId = (int) $pdo->query("SELECT member_id FROM users WHERE role = 'borrower' AND member_id IS NOT NULL ORDER BY user_id LIMIT 1")->fetchColumn();
    }
}

$categories = currentUser() ? getCategories($pdo) : [];
$filters = currentUser() ? getBookFilters() : ['search' => '', 'category_id' => 0, 'status' => 'active', 'page' => 1];
[$books, $totalBooks, $currentPage, $pageCount] = currentUser() ? getBooks($pdo, $filters) : [[], 0, 1, 1];
$editBook = $isAdminDashboard ? getBookForEdit($pdo) : null;
$members = $isAdminDashboard ? getMembers($pdo) : [];
$loans = currentUser() ? getLoans($pdo, $isAdminDashboard ? null : $borrowerMemberId) : [];
$stats = currentUser() ? getStats($pdo, $isAdminDashboard ? null : $borrowerMemberId) : [];
$borrowerActiveBookIds = currentUser() && !$isAdminDashboard ? getBorrowerActiveBookIds($pdo, $borrowerMemberId) : [];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(APP_NAME) ?></title>
    <style>
        :root {
            --bg: #f5f7fb;
            --surface: #ffffff;
            --ink: #182235;
            --muted: #667085;
            --line: #d9e1ec;
            --brand: #176b87;
            --brand-dark: #0e4f66;
            --accent: #e9b44c;
            --danger: #b42318;
            --success: #15803d;
            --info: #2563eb;
            --shadow: 0 16px 40px rgba(24, 34, 53, .09);
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            color: var(--ink);
            background: var(--bg);
            font-family: Arial, Helvetica, sans-serif;
            line-height: 1.45;
        }
        a { color: inherit; }
        h1, h2, h3 { margin: 0; letter-spacing: 0; }
        p { margin: 0; }

        .login-body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 28px;
            background: linear-gradient(135deg, #176b87, #0b4356);
        }
        .login-card {
            width: min(980px, 100%);
            display: grid;
            grid-template-columns: 1.05fr .95fr;
            overflow: hidden;
            border-radius: 8px;
            background: var(--surface);
            box-shadow: var(--shadow);
        }
        .login-panel {
            padding: 48px;
            color: #fff;
            background: linear-gradient(160deg, #176b87, #0b4356);
        }
        .login-panel h1 {
            max-width: 10ch;
            margin-bottom: 16px;
            font-size: clamp(2.2rem, 4vw, 3.7rem);
            line-height: 1;
        }
        .login-panel p { max-width: 44ch; color: rgba(255,255,255,.82); }
        .login-form {
            padding: 46px;
            display: grid;
            align-content: center;
            gap: 16px;
        }
        .credential-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .credential {
            padding: 12px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #f8fafc;
            color: var(--muted);
            font-size: .88rem;
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 10;
            border-bottom: 1px solid var(--line);
            background: rgba(255,255,255,.94);
            backdrop-filter: blur(10px);
        }
        .topbar-inner, .main {
            width: min(1220px, calc(100% - 32px));
            margin: 0 auto;
        }
        .topbar-inner {
            min-height: 72px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 900;
        }
        .brand-mark {
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            border-radius: 8px;
            color: #fff;
            background: var(--brand);
        }
        .nav {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--muted);
            font-size: .92rem;
        }
        .main { padding: 28px 0 46px; }

        .hero {
            display: grid;
            grid-template-columns: 1.2fr .8fr;
            gap: 22px;
            margin-bottom: 22px;
        }
        .hero-copy {
            padding: 30px;
            border-radius: 8px;
            color: #fff;
            background: linear-gradient(135deg, #176b87, #0b4356);
            box-shadow: var(--shadow);
        }
        .hero-copy h1 {
            margin-bottom: 10px;
            font-size: clamp(1.9rem, 4vw, 3.2rem);
            line-height: 1.02;
        }
        .hero-copy p { max-width: 64ch; color: rgba(255,255,255,.82); }
        .stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        .stat {
            padding: 20px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--surface);
            box-shadow: 0 12px 28px rgba(24, 34, 53, .06);
        }
        .stat strong {
            display: block;
            font-size: 2rem;
            line-height: 1;
        }
        .stat span {
            display: block;
            margin-top: 8px;
            color: var(--muted);
            font-size: .88rem;
        }

        .tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 18px;
        }
        .tab {
            display: inline-flex;
            min-height: 38px;
            align-items: center;
            justify-content: center;
            padding: 8px 13px;
            border: 1px solid var(--line);
            border-radius: 8px;
            color: var(--muted);
            background: #fff;
            font-size: .9rem;
            font-weight: 800;
            text-decoration: none;
        }
        .tab.active {
            color: #fff;
            border-color: var(--brand);
            background: var(--brand);
        }

        .layout {
            display: grid;
            grid-template-columns: 360px 1fr;
            gap: 20px;
            align-items: start;
        }
        .panel {
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--surface);
            box-shadow: 0 12px 28px rgba(24, 34, 53, .05);
        }
        .panel-header {
            padding: 18px 20px;
            border-bottom: 1px solid var(--line);
        }
        .panel-header h2 { font-size: 1.04rem; }
        .panel-header p {
            margin-top: 5px;
            color: var(--muted);
            font-size: .88rem;
        }
        .form {
            padding: 20px;
            display: grid;
            gap: 13px;
        }
        label {
            display: grid;
            gap: 7px;
            color: var(--muted);
            font-size: .85rem;
            font-weight: 800;
        }
        input, select, textarea {
            width: 100%;
            min-height: 42px;
            padding: 10px 12px;
            border: 1px solid var(--line);
            border-radius: 8px;
            color: var(--ink);
            background: #fff;
            font: inherit;
            font-size: .93rem;
            outline: none;
        }
        textarea { min-height: 86px; resize: vertical; }
        input:focus, select:focus, textarea:focus {
            border-color: var(--brand);
            box-shadow: 0 0 0 3px rgba(23,107,135,.13);
        }
        .two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .filters {
            padding: 16px 18px;
            display: grid;
            grid-template-columns: 1.35fr .75fr .65fr auto;
            gap: 12px;
            align-items: end;
            border-bottom: 1px solid var(--line);
        }
        .btn {
            min-height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 9px 13px;
            border: 1px solid transparent;
            border-radius: 8px;
            cursor: pointer;
            color: #fff;
            background: var(--brand);
            font: inherit;
            font-size: .88rem;
            font-weight: 900;
            text-decoration: none;
            white-space: nowrap;
        }
        .btn:hover { background: var(--brand-dark); }
        .btn.secondary {
            color: var(--ink);
            border-color: var(--line);
            background: #fff;
        }
        .btn.secondary:hover { background: #f8fafc; }
        .btn.danger { background: var(--danger); }
        .btn.warning { color: #422006; background: var(--accent); }
        .btn.success { background: var(--success); }
        .btn.info { background: var(--info); }
        .button-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .flash {
            margin-bottom: 18px;
            padding: 13px 16px;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            color: #14532d;
            background: #f0fdf4;
            font-weight: 800;
        }
        .flash.error {
            border-color: #fed7aa;
            color: #7c2d12;
            background: #fff7ed;
        }
        .table-wrap { overflow-x: auto; }
        table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }
        th, td {
            padding: 13px 15px;
            border-bottom: 1px solid var(--line);
            text-align: left;
            vertical-align: middle;
            font-size: .9rem;
        }
        th {
            color: var(--muted);
            background: #f8fafc;
            font-size: .75rem;
            text-transform: uppercase;
        }
        .title { font-weight: 900; }
        .muted { color: var(--muted); }
        .chip {
            display: inline-flex;
            align-items: center;
            min-height: 27px;
            padding: 4px 9px;
            border-radius: 8px;
            color: var(--brand-dark);
            background: #eaf4fb;
            font-size: .76rem;
            font-weight: 900;
        }
        .chip.pending { color: #854d0e; background: #fef3c7; }
        .chip.borrowed { color: #1d4ed8; background: #dbeafe; }
        .chip.returned { color: #166534; background: #dcfce7; }
        .chip.rejected, .chip.archived { color: #991b1b; background: #fee2e2; }
        .empty {
            padding: 30px;
            text-align: center;
            color: var(--muted);
        }
        .pagination {
            padding: 14px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            color: var(--muted);
            font-size: .9rem;
        }
        .db-notes { margin-top: 22px; padding: 22px; }

        @media (max-width: 980px) {
            .login-card, .hero, .layout { grid-template-columns: 1fr; }
            .filters { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 640px) {
            .topbar-inner { align-items: flex-start; flex-direction: column; padding: 14px 0; }
            .login-panel, .login-form, .hero-copy { padding: 28px; }
            .stats, .two-col, .filters, .credential-grid { grid-template-columns: 1fr; }
            .pagination { align-items: flex-start; flex-direction: column; }
        }
    </style>
</head>
<body class="<?= $isLoginPage ? 'login-body' : '' ?>">
<?php if ($isLoginPage): ?>
    <main class="login-card">
        <section class="login-panel">
            <h1><?= h(APP_NAME) ?></h1>
        </section>
        <form class="login-form" method="post">
            <input type="hidden" name="action" value="login">
            <div>
                <h2>Sign in</h2>
                <p class="muted">Use either demo account to show both dashboards.</p>
            </div>
            <?php if ($flash): ?>
                <div class="flash <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
            <?php endif; ?>
            <label>Username <input name="username" required autocomplete="username" value="admin"></label>
            <label>Password <input name="password" type="password" required autocomplete="current-password" value="admin123"></label>
            <button class="btn" type="submit">Sign in</button>
            <div class="credential-grid">
                <div class="credential"><strong>Admin</strong><br>admin / admin123</div>
                <div class="credential"><strong>Borrower</strong><br>borrower / borrower123</div>
            </div>
        </form>
    </main>
<?php else: ?>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">
                <div class="brand-mark">CL</div>
                <span><?= h(APP_NAME) ?></span>
            </div>
            <nav class="nav">
                <?php if (isAdmin()): ?>
                    <a class="tab <?= $view === 'admin' ? 'active' : '' ?>" href="index.php?view=admin">Admin Dashboard</a>
                    <a class="tab <?= $view === 'borrower' ? 'active' : '' ?>" href="index.php?view=borrower">Borrower Preview</a>
                <?php endif; ?>
                <span><?= h($user['name']) ?> (<?= h($user['role']) ?>)</span>
                <form method="post">
                    <input type="hidden" name="action" value="logout">
                    <button class="btn secondary" type="submit">Logout</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="main">
        <?php if ($flash): ?>
            <div class="flash <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
        <?php endif; ?>

        <?php if ($isAdminDashboard): ?>
            <?php $tab = $_GET['tab'] ?? 'books'; ?>
            <section class="hero">
                <div class="hero-copy">
                    <h1>Admin dashboard for inventory, borrowers, and loan approvals.</h1>
                </div>
                <div class="stats">
                    <div class="stat"><strong><?= h($stats['books']) ?></strong><span>Active books</span></div>
                    <div class="stat"><strong><?= h($stats['members']) ?></strong><span>Borrowers</span></div>
                    <div class="stat"><strong><?= h($stats['pending']) ?></strong><span>Pending requests</span></div>
                    <div class="stat"><strong><?= h($stats['borrowed']) ?></strong><span>Borrowed books</span></div>
                </div>
            </section>

            <div class="tabs">
                <a class="tab <?= $tab === 'books' ? 'active' : '' ?>" href="index.php?view=admin&tab=books">Books</a>
                <a class="tab <?= $tab === 'loans' ? 'active' : '' ?>" href="index.php?view=admin&tab=loans">Loans</a>
                <a class="tab <?= $tab === 'members' ? 'active' : '' ?>" href="index.php?view=admin&tab=members">Borrowers</a>
                <a class="tab <?= $tab === 'categories' ? 'active' : '' ?>" href="index.php?view=admin&tab=categories">Categories</a>
            </div>

            <?php if ($tab === 'books'): ?>
                <section class="layout">
                    <aside class="panel">
                        <div class="panel-header">
                            <h2><?= $editBook ? 'Edit Book' : 'Add Book' ?></h2>
                        </div>
                        <form class="form" method="post">
                            <input type="hidden" name="action" value="<?= $editBook ? 'update_book' : 'create_book' ?>">
                            <?php if ($editBook): ?><input type="hidden" name="book_id" value="<?= h($editBook['book_id']) ?>"><?php endif; ?>
                            <label>Title <input name="title" required value="<?= h($editBook['title'] ?? '') ?>"></label>
                            <label>Author <input name="author" required value="<?= h($editBook['author'] ?? '') ?>"></label>
                            <label>ISBN <input name="isbn" required pattern="[0-9-]{10,20}" value="<?= h($editBook['isbn'] ?? '') ?>"></label>
                            <div class="two-col">
                                <label>Publisher <input name="publisher" value="<?= h($editBook['publisher'] ?? '') ?>"></label>
                                <label>Year <input name="published_year" type="number" min="0" max="<?= h((int) date('Y') + 1) ?>" value="<?= h($editBook['published_year'] ?? '') ?>"></label>
                            </div>
                            <label>Category
                                <select name="category_id" required>
                                    <option value="">Choose category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= h($category['category_id']) ?>" <?= (int) ($editBook['category_id'] ?? 0) === (int) $category['category_id'] ? 'selected' : '' ?>>
                                            <?= h($category['category_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>Shelf Location <input name="shelf_location" required value="<?= h($editBook['shelf_location'] ?? '') ?>"></label>
                            <div class="two-col">
                                <label>Total Copies <input name="copies_total" type="number" min="0" required value="<?= h($editBook['copies_total'] ?? 1) ?>"></label>
                                <label>Available <input name="copies_available" type="number" min="0" required value="<?= h($editBook['copies_available'] ?? 1) ?>"></label>
                            </div>
                            <div class="button-row">
                                <button class="btn" type="submit"><?= $editBook ? 'Save Changes' : 'Add Book' ?></button>
                                <?php if ($editBook): ?><a class="btn secondary" href="index.php?view=admin&tab=books">Cancel</a><?php endif; ?>
                            </div>
                        </form>
                    </aside>
                    <?php include __DIR__ . '/partials_books.php'; ?>
                </section>
            <?php elseif ($tab === 'loans'): ?>
                <?php include __DIR__ . '/partials_loans.php'; ?>
            <?php elseif ($tab === 'members'): ?>
                <?php include __DIR__ . '/partials_members.php'; ?>
            <?php else: ?>
                <?php include __DIR__ . '/partials_categories.php'; ?>
            <?php endif; ?>
        <?php else: ?>
            <?php $borrowerTab = $_GET['tab'] ?? 'catalog'; ?>
            <section class="hero">
                <div class="hero-copy">
                    <h1>Borrower dashboard for browsing and requesting books.</h1>
                </div>
                <div class="stat"><strong><?= h($stats['available'] ?? 0) ?></strong><span>Available titles</span></div>
<div class="stat"><strong><?= h($stats['pending'] ?? 0) ?></strong><span>My pending requests</span></div>
<div class="stat"><strong><?= h($stats['borrowed'] ?? 0) ?></strong><span>My borrowed books</span></div>
<div class="stat"><strong><?= h($stats['returned'] ?? 0) ?></strong><span>My returned books</span></div>
            </section>
            <div class="tabs">
                <a class="tab <?= $borrowerTab === 'catalog' ? 'active' : '' ?>" href="index.php?view=borrower&tab=catalog">Book Catalog</a>
                <a class="tab <?= $borrowerTab === 'loans' ? 'active' : '' ?>" href="index.php?view=borrower&tab=loans">My Loans</a>
            </div>
            <?php if ($borrowerTab === 'loans'): ?>
                <?php include __DIR__ . '/partials_loans.php'; ?>
            <?php else: ?>
                <?php include __DIR__ . '/partials_books.php'; ?>
            <?php endif; ?>
        <?php endif; ?>
    </main>
<?php endif; ?>
</body>
</html>
