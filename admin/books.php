<?php
require_once '../config/database.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$conn = getDBConnection();
$message = ''; // Initialize message variable
$error = '';   // Initialize error variable

// Handle form submissions - MUST be before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json'); // Set Content-Type for AJAX responses
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $title = $_POST['title'];
                $author = $_POST['author'];
                $publisher = $_POST['publisher'];
                $category = $_POST['category'];
                $totalUnits = $_POST['totalUnits'];
                // AvailableUnits will be the same as TotalUnits when adding a new book
                $availableUnits = $totalUnits;

                $stmt = $conn->prepare("INSERT INTO books (Title, Author, Publisher, Category, TotalUnits, AvailableUnits) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssii", $title, $author, $publisher, $category, $totalUnits, $availableUnits);
                if ($stmt->execute()) {
                    $message = "Book added successfully.";
                    echo json_encode(['success' => true, 'message' => $message]);
                } else {
                    error_log("DEBUG: MySQL Error during book addition: " . $conn->error);
                    $error = "Error adding book: " . $conn->error;
                    echo json_encode(['success' => false, 'error' => $error]);
                }
                exit(); // Exit after JSON response
                break;

            case 'edit':
                $id = $_POST['book_id'];
                $title = $_POST['title'];
                $author = $_POST['author'];
                $publisher = $_POST['publisher'];
                $category = $_POST['category'];
                $totalUnits = $_POST['totalUnits'];
                $availableUnits = $_POST['availableUnits']; // Available units can be edited directly

                // Ensure available units do not exceed total units
                if ($availableUnits > $totalUnits) {
                    $availableUnits = $totalUnits;
                }

                $stmt = $conn->prepare("UPDATE books SET Title=?, Author=?, Publisher=?, Category=?, TotalUnits=?, AvailableUnits=? WHERE BookID=?");
                $stmt->bind_param("ssssiii", $title, $author, $publisher, $category, $totalUnits, $availableUnits, $id);
                if ($stmt->execute()) {
                    $message = "Book updated successfully.";
                    echo json_encode(['success' => true, 'message' => $message]);
                } else {
                    $error = "Error updating book.";
                    echo json_encode(['success' => false, 'error' => $error]);
                }
                exit(); // Exit after JSON response
                break;

            case 'delete':
                $id = $_POST['book_id'];

                // Check if the book has ANY associated issued_books records (Pending or Overdue)
                $checkIssuedStmt = $conn->prepare("SELECT COUNT(*) as count FROM issued_books WHERE BookID = ? AND (ReturnStatus = 'Pending' OR ReturnStatus = 'Overdue')");
                $checkIssuedStmt->bind_param("i", $id);
                $checkIssuedStmt->execute();
                $issuedResult = $checkIssuedStmt->get_result()->fetch_assoc();
                $checkIssuedStmt->close();

                error_log("DEBUG: BookID for deletion attempt: " . $id);
                error_log("DEBUG: Count of active issued_books (Pending/Overdue) for BookID " . $id . ": " . $issuedResult['count']);

                if ($issuedResult['count'] > 0) {
                    $error = "Cannot delete this book because it is currently issued to one or more students.";
                    echo json_encode(['success' => false, 'error' => $error]);
                    exit(); // Exit after JSON response
                } else {
                    // If no active (pending/overdue) issues, delete ALL historical issued records for this book
                    $deleteIssuedStmt = $conn->prepare("DELETE FROM issued_books WHERE BookID = ?");
                    $deleteIssuedStmt->bind_param("i", $id);
                    if ($deleteIssuedStmt->execute()) {
                        error_log("DEBUG: Successfully deleted historical issued_books for BookID: " . $id);
                    } else {
                        error_log("DEBUG: Failed to delete historical issued_books for BookID " . $id . ": " . $conn->error);
                        $error = "Error deleting historical issued books: " . $conn->error; // More specific error
                        echo json_encode(['success' => false, 'error' => $error]);
                        exit(); // Exit if historical deletion fails
                    }
                    $deleteIssuedStmt->close();

                    // Then, proceed with deletion of the book
                    $stmt = $conn->prepare("DELETE FROM books WHERE BookID=?");
                    $stmt->bind_param("i", $id);
                    if ($stmt->execute()) {
                        $message = "Book deleted successfully.";
                        echo json_encode(['success' => true, 'message' => $message]);
                    } else {
                        error_log("DEBUG: MySQL Error during book deletion for BookID " . $id . ": " . $conn->error);
                        $error = "Error deleting book from the database: " . $conn->error;
                        echo json_encode(['success' => false, 'error' => $error]);
                    }
                    exit(); // Exit after JSON response
                }
                break;
        }
    }
} else { // This else block handles non-POST (i.e., GET) requests, for initial page load

    // Get messages from URL parameters (if redirected from POST)
    if(isset($_GET['message'])) $message = htmlspecialchars($_GET['message']);
    if(isset($_GET['error'])) $error = htmlspecialchars($_GET['error']);

    // Fetch all books
    $result = $conn->query("SELECT * FROM books ORDER BY Title");
    $books = $result->fetch_all(MYSQLI_ASSOC);

    // Close DB Connection after all data fetching
    closeDBConnection($conn);

    // Include header AFTER all PHP logic that might send headers
    ob_start();
    include 'includes/header.php';
    $header_output = ob_get_clean();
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
}
?>

<div class="container-fluid">
    <div id="successAlert" class="alert alert-success alert-dismissible fade show d-none" role="alert">
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <div id="errorAlert" class="alert alert-danger alert-dismissible fade show d-none" role="alert">
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php if ($message && !isset($_POST['action'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($error && !isset($_POST['action'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row mb-4">
        <div class="col">
            <h1>Book Management</h1>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBookModal">
                <i class="bi bi-plus-circle"></i> Add New Book
            </button>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Publisher</th>
                            <th>Category</th>
                            <th>Total Units</th>
                            <th>Available Units</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($books)): ?>
                            <tr>
                                <td colspan="7" class="text-center">No books found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($books as $book): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($book['Title']); ?></td>
                                <td><?php echo htmlspecialchars($book['Author']); ?></td>
                                <td><?php echo htmlspecialchars($book['Publisher']); ?></td>
                                <td><?php echo htmlspecialchars($book['Category']); ?></td>
                                <td><?php echo htmlspecialchars($book['TotalUnits']); ?></td>
                                <td><?php echo htmlspecialchars($book['AvailableUnits']); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-info" onclick="editBook(<?php echo htmlspecialchars(json_encode($book)); ?>)">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteBook(<?php echo $book['BookID']; ?>)">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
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

<!-- Add Book Modal -->
<div class="modal fade" id="addBookModal" tabindex="-1" aria-labelledby="addBookModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addBookModalLabel">Add New Book</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addBookForm" method="POST" action="books.php">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label for="addTitle" class="form-label">Title</label>
                        <input type="text" class="form-control" id="addTitle" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="addAuthor" class="form-label">Author</label>
                        <input type="text" class="form-control" id="addAuthor" name="author" required>
                    </div>
                    <div class="mb-3">
                        <label for="addPublisher" class="form-label">Publisher</label>
                        <input type="text" class="form-control" id="addPublisher" name="publisher" required>
                    </div>
                    <div class="mb-3">
                        <label for="addCategory" class="form-label">Category</label>
                        <input type="text" class="form-control" id="addCategory" name="category" required>
                    </div>
                    <div class="mb-3">
                        <label for="addTotalUnits" class="form-label">Total Units</label>
                        <input type="number" class="form-control" id="addTotalUnits" name="totalUnits" min="0" required>
                    </div>
                    <button type="submit" class="btn btn-primary" onclick="console.log('Add Book button clicked.');">Add Book</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Book Modal -->
<div class="modal fade" id="editBookModal" tabindex="-1" aria-labelledby="editBookModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editBookModalLabel">Edit Book</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editBookForm" method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="book_id" id="editBookId">
                    <div class="mb-3">
                        <label for="editTitle" class="form-label">Title</label>
                        <input type="text" class="form-control" id="editTitle" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="editAuthor" class="form-label">Author</label>
                        <input type="text" class="form-control" id="editAuthor" name="author" required>
                    </div>
                    <div class="mb-3">
                        <label for="editPublisher" class="form-label">Publisher</label>
                        <input type="text" class="form-control" id="editPublisher" name="publisher" required>
                    </div>
                    <div class="mb-3">
                        <label for="editCategory" class="form-label">Category</label>
                        <input type="text" class="form-control" id="editCategory" name="category" required>
                    </div>
                    <div class="mb-3">
                        <label for="editTotalUnits" class="form-label">Total Units</label>
                        <input type="number" class="form-control" id="editTotalUnits" name="totalUnits" min="0" required>
                    </div>
                     <div class="mb-3">
                        <label for="editAvailableUnits" class="form-label">Available Units</label>
                        <input type="number" class="form-control" id="editAvailableUnits" name="availableUnits" min="0" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Update Book</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function editBook(book) {
    document.getElementById('editBookId').value = book.BookID;
    document.getElementById('editTitle').value = book.Title;
    document.getElementById('editAuthor').value = book.Author;
    document.getElementById('editPublisher').value = book.Publisher;
    document.getElementById('editCategory').value = book.Category;
    document.getElementById('editTotalUnits').value = book.TotalUnits;
    document.getElementById('editAvailableUnits').value = book.AvailableUnits;
    
    new bootstrap.Modal(document.getElementById('editBookModal')).show();
}

function deleteBook(id) {
    if (confirm('Are you sure you want to delete this book? This action cannot be undone.')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('book_id', id);

        fetch('books.php', { // Submit to books.php
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            console.log('Delete Server Response:', data);
            const successAlert = document.getElementById('successAlert');
            const errorAlert = document.getElementById('errorAlert');

            // Hide any currently visible alerts
            if (successAlert) successAlert.classList.add('d-none');
            if (errorAlert) errorAlert.classList.add('d-none');

            if (data.success) {
                if (successAlert) {
                    successAlert.innerHTML = data.message + '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                    successAlert.classList.remove('d-none');
                }
                setTimeout(() => {
                    window.location.reload();
                }, 1500); 
            } else {
                if (errorAlert) {
                    errorAlert.innerHTML = data.error + '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                    errorAlert.classList.remove('d-none');
                }
                setTimeout(() => {
                    if (errorAlert) {
                        errorAlert.classList.add('d-none');
                    }
                }, 5000); 
            }
        })
        .catch(error => {
            console.error('Error during deletion:', error);
            alert('An error occurred during deletion.');
        });
    }
}

// Ensure available units do not exceed total units on edit form
document.getElementById('editBookForm').addEventListener('submit', function(event) {
    const totalUnits = parseInt(document.getElementById('editTotalUnits').value);
    const availableUnits = parseInt(document.getElementById('editAvailableUnits').value);
    if (availableUnits > totalUnits) {
        alert('Available units cannot exceed total units.');
        event.preventDefault(); // Prevent form submission
    }
});

console.log("JavaScript loaded and ready."); // Added for debugging

document.getElementById('addBookForm').addEventListener('submit', function(event) {
    console.log("Add Book form submitted."); // New debug message
    event.preventDefault(); // Prevent default form submission

    const form = event.target;
    const formData = new FormData(form);

    // Get the form action explicitly to avoid conflict with input name="action"
    const formActionUrl = form.getAttribute('action');

    fetch(formActionUrl, {
        method: form.method,
        body: formData
    })
    .then(response => response.json()) // Get response as JSON
    .then(data => {
        console.log('Server Response:', data);
        if (data.success) {
            document.getElementById('addBookModal').querySelector('.btn-close').click(); // Close the modal
            const successAlert = document.getElementById('successAlert');
            if (successAlert) {
                successAlert.innerHTML = data.message + '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                successAlert.classList.remove('d-none');
            }
            setTimeout(() => {
                window.location.reload(); // Reload on success to show new book
            }, 1500);
        } else {
            const errorAlert = document.getElementById('errorAlert');
            if (errorAlert) {
                errorAlert.innerHTML = data.error + '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
                errorAlert.classList.remove('d-none');
            }
            // Optionally, hide the alert after some time
            setTimeout(() => {
                if (errorAlert) {
                    errorAlert.classList.add('d-none');
                }
            }, 5000);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while adding the book.');
    });
});
</script>
<footer class="sticky-footer">
    <div class="container text-center">
        <span>&copy; <?php echo date('Y'); ?> FG Degree College. All Rights Reserved.</span>
    </div>
</footer>
        </div>
    </div>
</body>
</html> 