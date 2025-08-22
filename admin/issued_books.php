<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$conn = getDBConnection();
$message = '';
$error = '';

// Handle form submissions - MUST be before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        try {
            $conn->begin_transaction();
            switch ($_POST['action']) {
                case 'issue':
                    $studentId = $_POST['studentId'];
                    $bookId = $_POST['bookId'];
                    $issueDate = date('Y-m-d');
                    $dueDate = date('Y-m-d', strtotime($issueDate . ' + 14 days'));

                    // Check for existing active issue of the same book by the same student
                    $duplicateCheckStmt = $conn->prepare("SELECT COUNT(*) as count FROM issued_books WHERE StudentID = ? AND BookID = ? AND (ReturnStatus = 'Pending' OR ReturnStatus = 'Overdue')");
                    $duplicateCheckStmt->bind_param("ii", $studentId, $bookId);
                    $duplicateCheckStmt->execute();
                    $duplicateResult = $duplicateCheckStmt->get_result()->fetch_assoc();
                    $duplicateCheckStmt->close();

                    if ($duplicateResult && $duplicateResult['count'] > 0) {
                        $error = "This student already has an active issue of this book.";
                        // No further action for 'issue', will redirect with error below
                    } else {
                        // Check if book is available
                        $bookCheckStmt = $conn->prepare("SELECT AvailableUnits FROM books WHERE BookID = ?");
                        $bookCheckStmt->bind_param("i", $bookId);
                        $bookCheckStmt->execute();
                        $bookResult = $bookCheckStmt->get_result()->fetch_assoc();
                        $bookCheckStmt->close();

                        if ($bookResult && $bookResult['AvailableUnits'] > 0) {
                            // Decrease available units
                            $updateBookStmt = $conn->prepare("UPDATE books SET AvailableUnits = AvailableUnits - 1 WHERE BookID = ?");
                            $updateBookStmt->bind_param("i", $bookId);
                            $updateBookStmt->execute();
                            $updateBookStmt->close();

                            // Insert into issued_books
                            $stmt = $conn->prepare("INSERT INTO issued_books (StudentID, BookID, IssueDate, DueDate, ReturnStatus) VALUES (?, ?, ?, ?, 'Pending')");
                            $stmt->bind_param("iiss", $studentId, $bookId, $issueDate, $dueDate);
                            $stmt->execute();
                            $stmt->close();
                            $message = "Book issued successfully.";
                        } else {
                            $error = "Book not available or does not exist.";
                        }
                    }
                    break;

                case 'return':
                    $issueId = $_POST['issue_id'];
                    $returnDate = date('Y-m-d');

                    // Get BookID to update its AvailableUnits
                    $getIssueStmt = $conn->prepare("SELECT BookID, ReturnStatus FROM issued_books WHERE IssueID = ?");
                    $getIssueStmt->bind_param("i", $issueId);
                    $getIssueStmt->execute();
                    $issueResult = $getIssueStmt->get_result()->fetch_assoc();

                    if ($issueResult && $issueResult['ReturnStatus'] === 'Pending') {
                        // Update issued_books
                        $stmt = $conn->prepare("UPDATE issued_books SET ReturnDate = ?, ReturnStatus = 'Returned' WHERE IssueID = ?");
                        $stmt->bind_param("si", $returnDate, $issueId);
                        $stmt->execute();

                        // Increase available units for the book
                        $updateBookStmt = $conn->prepare("UPDATE books SET AvailableUnits = AvailableUnits + 1 WHERE BookID = ?");
                        $updateBookStmt->bind_param("i", $issueResult['BookID']);
                        $updateBookStmt->execute();
                        $message = "Book returned successfully.";
                    } else {
                        $error = "Book already returned or issue ID is invalid.";
                    }
                    break;
            }
            $conn->commit();
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $error = "Database error: " . $e->getMessage();
        }
        
        // Redirect to clear POST data and show messages
        $redirectUrl = 'issued_books.php';
        if ($message) $redirectUrl .= '?message=' . urlencode($message);
        if ($error) $redirectUrl .= '?error=' . urlencode($error);
        header('Location: ' . $redirectUrl);
        exit();
    }
}

// Modified Header Inclusion with Select2 CSS - now safe to include after potential redirects
ob_start();
include 'includes/header.php';
$header_output = ob_get_clean();

// Inject Select2 CSS before closing </head>
$select2_css = '<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />' . "\n";
// Also add custom CSS for Bootstrap 5 compatibility with Select2 if needed, common is select2-bootstrap-5-theme
$select2_css .= '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />' . "\n";
$header_output = str_replace('</head>', $select2_css . '</head>', $header_output);

// Find the end of the desired header content
$header_end_marker = '<!-- The actual page content will be loaded here by the specific PHP files -->';
$marker_pos = strpos($header_output, $header_end_marker);
if ($marker_pos !== false) {
    echo substr($header_output, 0, $marker_pos + strlen($header_end_marker)) . "\n";
} else {
    // Fallback if marker not found
    $header_output = preg_replace('/\s*<\/body>\s*<\/html>\s*$/is', '', $header_output);
    $header_output = preg_replace('/\s*<\/div>\s*<\/div>\s*$/is', '', $header_output, 1);
    echo $header_output;
}

// --- Student Filtering for Issue Form (dropdown in the "Issue New Book" card) ---
$filter_issue_class_get = isset($_GET['filter_issue_class']) ? trim($_GET['filter_issue_class']) : '';
$filter_issue_roll_get = isset($_GET['filter_issue_roll']) ? trim($_GET['filter_issue_roll']) : '';

$studentsQuery_for_issue_form = "SELECT StudentID, CONCAT(FirstName, ' ', LastName, CASE WHEN RollNumber IS NOT NULL AND RollNumber != '' THEN CONCAT(' (', RollNumber, ')') ELSE '' END) as StudentName FROM students";
$studentWhereClauses_for_issue_form = [];
if ($filter_issue_class_get !== '') {
    $studentWhereClauses_for_issue_form[] = "Class LIKE '%". $conn->real_escape_string($filter_issue_class_get) ."%'";
}
if ($filter_issue_roll_get !== '') {
    $studentWhereClauses_for_issue_form[] = "RollNumber LIKE '%". $conn->real_escape_string($filter_issue_roll_get) ."%'";
}
if (!empty($studentWhereClauses_for_issue_form)) {
    $studentsQuery_for_issue_form .= " WHERE " . implode(" AND ", $studentWhereClauses_for_issue_form);
}
$studentsQuery_for_issue_form .= " ORDER BY StudentName";
$students_for_issue_dropdown = $conn->query($studentsQuery_for_issue_form)->fetch_all(MYSQLI_ASSOC);
// --- End Student Filtering for Issue Form ---

// --- Main Record Filters (for the table of issued books) ---
$main_filter_student_id_get = isset($_GET['filter_student_id']) ? $_GET['filter_student_id'] : ''; // Keep raw for repopulating form
$main_filter_book_id_get    = isset($_GET['filter_book_id']) ? $_GET['filter_book_id'] : '';    // Keep raw for repopulating form
$main_filter_status_get     = isset($_GET['filter_status']) ? $_GET['filter_status'] : '';       // Keep raw for repopulating form
$main_filter_roll_no_get    = isset($_GET['filter_roll_no']) ? trim($_GET['filter_roll_no']) : ''; // Keep raw for repopulating form

// Processed values for SQL query construction
$sql_filter_student_id = intval($main_filter_student_id_get);
$sql_filter_book_id    = intval($main_filter_book_id_get);
$sql_filter_status     = trim($main_filter_status_get);
$sql_filter_roll_no    = trim($main_filter_roll_no_get);

// DEBUG: Show what filter values are being received and processed (AFTER any POST redirect logic)
echo "<!-- RAW GET PARAMS (Main Filters): filter_student_id=" . htmlspecialchars($main_filter_student_id_get) . ", filter_book_id=" . htmlspecialchars($main_filter_book_id_get) . ", filter_status=" . htmlspecialchars($main_filter_status_get) . ", filter_roll_no=" . htmlspecialchars($main_filter_roll_no_get) . " -->\n";
echo "<!-- PROCESSED SQL VALUES (Main Filters): StudentID='" . htmlspecialchars($sql_filter_student_id) . "', BookID='" . htmlspecialchars($sql_filter_book_id) . "', Status='" . htmlspecialchars($sql_filter_status) . "', RollNo='" . htmlspecialchars($sql_filter_roll_no) . "' -->\n";
echo "<!-- PROCESSED ISSUE FORM FILTERS: Class='" . htmlspecialchars($filter_issue_class_get) . "', Roll='" . htmlspecialchars($filter_issue_roll_get) . "' -->\n";

// Get flash messages from URL parameters (if redirected from POST)
if(isset($_GET['message'])) $message = htmlspecialchars($_GET['message']);
if(isset($_GET['error'])) $error = htmlspecialchars($_GET['error']);

$books_for_issue_dropdown = $conn->query("SELECT BookID, Title, AvailableUnits FROM books WHERE AvailableUnits > 0 ORDER BY Title")->fetch_all(MYSQLI_ASSOC);

// Fetch issued books records (Main Query for the table)
$issuedBooksQuery_string = "
    SELECT ib.*, s.FirstName, s.LastName, b.Title, s.RollNumber 
    FROM issued_books ib
    JOIN students s ON ib.StudentID = s.StudentID
    JOIN books b ON ib.BookID = b.BookID";

$whereClauses_for_main_table = [];
if ($sql_filter_student_id > 0) {
    $whereClauses_for_main_table[] = "ib.StudentID = " . $sql_filter_student_id;
}
if ($sql_filter_book_id > 0) {
    $whereClauses_for_main_table[] = "ib.BookID = " . $sql_filter_book_id;
}
if ($sql_filter_roll_no !== '') {
    $whereClauses_for_main_table[] = "s.RollNumber LIKE '%". $conn->real_escape_string($sql_filter_roll_no) ."%'";
}
if ($sql_filter_status !== '') {
    switch ($sql_filter_status) {
        case 'Pending':
            $whereClauses_for_main_table[] = "(ib.ReturnStatus = 'Pending' AND ib.DueDate >= CURDATE())";
            break;
        case 'Overdue':
            $whereClauses_for_main_table[] = "(ib.ReturnStatus = 'Pending' AND ib.DueDate < CURDATE())";
            break;
        case 'Returned':
            $whereClauses_for_main_table[] = "ib.ReturnStatus = '" . $conn->real_escape_string($sql_filter_status) . "'";
            break;
    }
}

if (!empty($whereClauses_for_main_table)) {
    $issuedBooksQuery_string .= " WHERE " . implode(" AND ", $whereClauses_for_main_table);
}
$issuedBooksQuery_string .= " ORDER BY ib.IssueDate DESC";

// DEBUG: Output the generated SQL for the main filter table
echo "<!-- DEBUG SQL QUERY (Main Table): " . htmlspecialchars($issuedBooksQuery_string) . " -->\n";

$issuedBooks = $conn->query($issuedBooksQuery_string)->fetch_all(MYSQLI_ASSOC);

$allStudentsForFilter_dropdown = $conn->query("SELECT StudentID, CONCAT(FirstName, ' ', LastName) as StudentName FROM students ORDER BY StudentName")->fetch_all(MYSQLI_ASSOC);
$allBooksForFilter_dropdown = $conn->query("SELECT BookID, Title FROM books ORDER BY Title")->fetch_all(MYSQLI_ASSOC);

?>

<div class="container-fluid">
    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row mb-4">
        <div class="col-md-6">
            <h2>Issue New Book</h2>
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="mb-3"> <!-- Form for student filters -->
                        <div class="row g-2">
                            <div class="col-md">
                                <input type="text" class="form-control form-control-sm" name="filter_issue_class" placeholder="Filter by Class" value="<?php echo htmlspecialchars($filter_issue_class_get); ?>">
                            </div>
                            <div class="col-md">
                                <input type="text" class="form-control form-control-sm" name="filter_issue_roll" placeholder="Filter by Roll No." value="<?php echo htmlspecialchars($filter_issue_roll_get); ?>">
                            </div>
                            <div class="col-md-auto">
                                <button type="submit" class="btn btn-sm btn-secondary">Filter Students</button>
                            </div>
                        </div>
                    </form>

                    <form method="POST"> <!-- Main form for issuing book -->
                        <input type="hidden" name="action" value="issue">
                        <div class="mb-3">
                            <label for="studentId" class="form-label">Select Student</label>
                            <select class="form-select" id="studentId" name="studentId" required>
                                <option value="">-- Select Student --</option>
                                <?php foreach ($students_for_issue_dropdown as $student): ?>
                                    <option value="<?php echo $student['StudentID']; ?>" <?php echo ($main_filter_student_id_get == $student['StudentID']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($student['StudentName']); ?></option>
                                <?php endforeach; ?>
                                <?php if (empty($students_for_issue_dropdown) && ($filter_issue_class_get || $filter_issue_roll_get) ): ?>
                                    <option value="" disabled>No students match current filters.</option>
                                <?php elseif (empty($students_for_issue_dropdown)): ?>
                                    <option value="" disabled>No students found. Add students first.</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="bookId" class="form-label">Select Book (Available)</label>
                            <select class="form-select" id="bookId" name="bookId" required>
                                <option value="">-- Select Book --</option>
                                <?php foreach ($books_for_issue_dropdown as $book): ?>
                                    <option value="<?php echo $book['BookID']; ?>" <?php echo ($main_filter_book_id_get == $book['BookID']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($book['Title']); ?> (<?php echo $book['AvailableUnits']; ?> left)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-journal-plus"></i> Issue Book</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <h2>Return Book</h2>
            <div class="card">
                <div class="card-body">
                     <form method="POST">
                        <input type="hidden" name="action" value="return">
                        <div class="mb-3">
                            <label for="issue_id_return" class="form-label">Select Issued Book to Return</label>
                            <select class="form-select" id="issue_id_return" name="issue_id" required>
                                <option value="">-- Select Issued Book --</option>
                                <?php 
                                $pendingIssues = array_filter($issuedBooks, function($ib){ return $ib['ReturnStatus'] === 'Pending'; });
                                foreach ($pendingIssues as $issue): 
                                ?>
                                    <option value="<?php echo $issue['IssueID']; ?>" <?php echo ($main_filter_student_id_get == $issue['StudentID'] && $main_filter_book_id_get == $issue['BookID']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($issue['Title'] . ' - issued to ' . $issue['FirstName'] . ' ' . $issue['LastName'] . ' (Due: ' . $issue['DueDate'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                                <?php if(empty($pendingIssues)): ?>
                                     <option value="" disabled>No pending books to return.</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success" <?php echo empty($pendingIssues) ? 'disabled' : ''; ?>>
                            <i class="bi bi-journal-check"></i> Mark as Returned
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <h2>Issued Book Records</h2>
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="filter_student_id" class="form-label">Filter by Student</label>
                    <select class="form-select" id="filter_student_id" name="filter_student_id">
                        <option value="">All Students</option>
                        <?php foreach ($allStudentsForFilter_dropdown as $student): ?>
                            <option value="<?php echo $student['StudentID']; ?>" <?php echo ($main_filter_student_id_get == $student['StudentID']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($student['StudentName']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="filter_book_id" class="form-label">Filter by Book</label>
                    <select class="form-select" id="filter_book_id" name="filter_book_id">
                        <option value="">All Books</option>
                        <?php foreach ($allBooksForFilter_dropdown as $book): ?>
                            <option value="<?php echo $book['BookID']; ?>" <?php echo ($main_filter_book_id_get == $book['BookID']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($book['Title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="filter_status" class="form-label">Filter by Status</label>
                    <select class="form-select" id="filter_status" name="filter_status">
                        <option value="">All Statuses</option>
                        <option value="Pending" <?php echo ($main_filter_status_get == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="Returned" <?php echo ($main_filter_status_get == 'Returned') ? 'selected' : ''; ?>>Returned</option>
                        <option value="Overdue" <?php echo ($main_filter_status_get == 'Overdue') ? 'selected' : ''; ?>>Overdue</option> 
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="filter_roll_no" class="form-label">Filter by Roll No.</label>
                    <input type="text" class="form-control" id="filter_roll_no" name="filter_roll_no" value="<?php echo htmlspecialchars($main_filter_roll_no_get); ?>">
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-info"><i class="bi bi-filter"></i> Filter</button>
                    <a href="issued_books.php" class="btn btn-secondary"><i class="bi bi-arrow-clockwise"></i> Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Issue ID</th>
                            <th>Book Title</th>
                            <th>Student Name</th>
                            <th>Issue Date</th>
                            <th>Due Date</th>
                            <th>Return Date</th>
                            <th>Status</th>
                            <th>Days Left/Overdue</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($issuedBooks)): ?>
                            <tr>
                                <td colspan="9" class="text-center">No issued book records found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($issuedBooks as $record): ?>
                                <?php
                                $statusClass = '';
                                $daysLeftText = '-';
                                $currentDate = new DateTime();
                                $dueDate = new DateTime($record['DueDate']);
                                if ($record['ReturnStatus'] === 'Pending') {
                                    if ($currentDate > $dueDate) {
                                        $statusClass = 'table-danger'; // Overdue
                                        $record['ReturnStatus'] = 'Overdue'; // Visually mark as Overdue
                                        $daysOverdue = $currentDate->diff($dueDate)->days;
                                        $daysLeftText = 'Overdue by ' . $daysOverdue . ' day(s)';
                                    } else {
                                        $statusClass = 'table-warning'; // Pending
                                        $daysLeft = $currentDate->diff($dueDate)->days;
                                        $daysLeftText = $daysLeft . ' day(s) left';
                                    }
                                } elseif ($record['ReturnStatus'] === 'Returned') {
                                    $statusClass = 'table-success'; // Returned
                                }
                                
                                ?>
                                <tr class="<?php echo $statusClass; ?>">
                                    <td><?php echo htmlspecialchars($record['IssueID']); ?></td>
                                    <td><?php echo htmlspecialchars($record['Title']); ?></td>
                                    <td><?php echo htmlspecialchars($record['FirstName'] . ' ' . $record['LastName']); ?></td>
                                    <td><?php echo htmlspecialchars($record['IssueDate']); ?></td>
                                    <td><?php echo htmlspecialchars($record['DueDate']); ?></td>
                                    <td><?php echo htmlspecialchars($record['ReturnDate'] ?: '-'); ?></td>
                                    <td><?php echo htmlspecialchars($record['ReturnStatus']); ?></td>
                                    <td><?php echo $daysLeftText; ?></td>
                                    <td>
                                        <?php if ($record['ReturnStatus'] === 'Pending' || $record['ReturnStatus'] === 'Overdue'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="return">
                                                <input type="hidden" name="issue_id" value="<?php echo $record['IssueID']; ?>">
                                                <button type="submit" class="btn btn-sm btn-success">Mark Returned</button>
                                            </form>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
// Modified Footer Inclusion
echo '</div> <!-- Closing .content div -->';
echo '</div> <!-- Closing .main-container div -->';
?>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> <!-- Select2 requires jQuery -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    // Initialize Select2
    // For Issue New Book form
    $('#studentId').select2({
        theme: "bootstrap-5",
        dropdownParent: $('#studentId').closest('.modal').length ? $('#studentId').closest('.modal') : $(document.body) // Handle modals
    });
    $('#bookId').select2({
        theme: "bootstrap-5",
        dropdownParent: $('#bookId').closest('.modal').length ? $('#bookId').closest('.modal') : $(document.body)
    });

    // For Return Book form
    $('#issue_id_return').select2({
        theme: "bootstrap-5",
        dropdownParent: $('#issue_id_return').closest('.modal').length ? $('#issue_id_return').closest('.modal') : $(document.body) 
    });

    // For Filter section
    $('#filter_student_id').select2({
        theme: "bootstrap-5",
        // dropdownParent for filters might not be needed if not in a modal
    });
    $('#filter_book_id').select2({
        theme: "bootstrap-5",
    });
    
    // Hack to fix Select2 in Bootstrap Modals focus issue if any
    $(document).on('select2:open', () => {
        let allFound = document.querySelectorAll('.select2-container--open .select2-search__field');
        allFound[allFound.length - 1].focus();
    });
});
</script>
<?php
// closeDBConnection($conn); // Call this after all HTML output
?>
</body>
</html>
<?php
closeDBConnection($conn);
?> 