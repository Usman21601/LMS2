<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../index.php');
    exit();
}

// Modified Header Inclusion
ob_start();
include 'includes/header.php';
$header_output = ob_get_clean();
// Find the end of the desired header content
$header_end_marker = '<!-- The actual page content will be loaded here by the specific PHP files -->';
$marker_pos = strpos($header_output, $header_end_marker);
if ($marker_pos !== false) {
    echo substr($header_output, 0, $marker_pos + strlen($header_end_marker)) . "\n";
} else {
    // Fallback if marker not found, though this indicates an issue with header.php
    // Or the marker has changed. For now, echo what we got, but without premature closings.
    $header_output = preg_replace('/\s*<\/body>\s*<\/html>\s*$/is', '', $header_output);
    $header_output = preg_replace('/\s*<\/div>\s*<\/div>\s*$/is', '', $header_output, 1); // Remove last two divs if they are at the end
    echo $header_output;
}

$conn = getDBConnection();

// Get quick stats for Library Management
$totalBooks = $conn->query("SELECT COUNT(*) as count FROM books")->fetch_assoc()['count'];
$totalStudents = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
$activeIssues = $conn->query("SELECT COUNT(*) as count FROM issued_books WHERE ReturnStatus = 'Pending'")->fetch_assoc()['count'];
$overdueBooks = $conn->query("SELECT COUNT(*) as count FROM issued_books WHERE DueDate < CURDATE() AND ReturnStatus = 'Pending'")->fetch_assoc()['count'];

// Get recently issued books (last 5)
$recentIssues = $conn->query("
    SELECT 
        ib.IssueDate,
        b.Title as BookTitle,
        CONCAT(s.FirstName, ' ', s.LastName) as StudentName,
        ib.DueDate
    FROM issued_books ib
    JOIN books b ON ib.BookID = b.BookID
    JOIN students s ON ib.StudentID = s.StudentID
    ORDER BY ib.IssueDate DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Get books with low availability (e.g., less than 5 available units)
$lowStockBooks = $conn->query("
    SELECT 
        b.Title,
        b.AvailableUnits,
        b.TotalUnits
    FROM books b
    WHERE b.AvailableUnits < 5 AND b.AvailableUnits > 0
    ORDER BY b.AvailableUnits ASC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3">Library Dashboard</h1>
        </div>
    </div>

    <!-- Quick Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary mb-3">
                <div class="card-header"><i class="bi bi-book-fill"></i> Total Books</div>
                <div class="card-body">
                    <h4 class="card-title"><?php echo $totalBooks; ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success mb-3">
                <div class="card-header"><i class="bi bi-people-fill"></i> Total Students</div>
                <div class="card-body">
                    <h4 class="card-title"><?php echo $totalStudents; ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-info mb-3">
                <div class="card-header"><i class="bi bi-journal-arrow-up"></i> Active Issues</div>
                <div class="card-body">
                    <h4 class="card-title"><?php echo $activeIssues; ?></h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-danger mb-3">
                <div class="card-header"><i class="bi bi-exclamation-triangle-fill"></i> Overdue Books</div>
                <div class="card-body">
                    <h4 class="card-title"><?php echo $overdueBooks; ?></h4>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Recently Issued Books -->
        <div class="col-md-7">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="bi bi-clock-history"></i> Recently Issued Books
                </div>
                <div class="card-body">
                    <?php if (empty($recentIssues)): ?>
                        <p class="text-center">No recent issues.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($recentIssues as $issue): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?php echo htmlspecialchars($issue['BookTitle']); ?></strong> issued to 
                                        <?php echo htmlspecialchars($issue['StudentName']); ?><br>
                                        <small class="text-muted">Issued: <?php echo date('M d, Y', strtotime($issue['IssueDate'])); ?> | Due: <?php echo date('M d, Y', strtotime($issue['DueDate'])); ?></small>
                                    </div>
                                    <span class="badge bg-secondary rounded-pill">
                                        <?php 
                                            $dueDate = new DateTime($issue['DueDate']);
                                            $now = new DateTime();
                                            if ($now > $dueDate) {
                                                echo "Overdue";
                                            } else {
                                                echo $now->diff($dueDate)->days . " days left";
                                            }
                                        ?>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                 <div class="card-footer text-center">
                    <a href="issued_books.php">View All Issued Books</a>
                </div>
            </div>
        </div>

        <!-- Low Stock Books -->
        <div class="col-md-5">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="bi bi-bookshelf"></i> Low Stock Books (Less than 5 units)
                </div>
                <div class="card-body">
                    <?php if (empty($lowStockBooks)): ?>
                        <p class="text-center">No books with low stock.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($lowStockBooks as $book): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo htmlspecialchars($book['Title']); ?>
                                    <span class="badge bg-warning rounded-pill"><?php echo $book['AvailableUnits']; ?>/<?php echo $book['TotalUnits']; ?> left</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                <div class="card-footer text-center">
                    <a href="books.php">Manage Books</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-lightning-fill"></i> Quick Actions
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2 d-md-flex justify-content-md-start">
                        <a href="books.php?action=add" class="btn btn-primary me-md-2"><i class="bi bi-plus-circle"></i> Add New Book</a>
                        <a href="students.php?action=add" class="btn btn-success me-md-2"><i class="bi bi-person-plus"></i> Add New Student</a>
                        <a href="issued_books.php?action=issue" class="btn btn-info"><i class="bi bi-journal-plus"></i> Issue Book</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<?php
// Modified Footer Inclusion
echo '</div> <!-- Closing .content div -->';
echo '</div> <!-- Closing .main-container div -->';
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php // Ensure PHP context is reopened if any PHP needed before closing body/html for other footers, though not in this simple case
// closeDBConnection($conn); // Moved after HTML closing for clarity, or can be here if no more output
?>
</body>
</html>
<?php
closeDBConnection($conn);
?>
