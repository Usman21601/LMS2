<?php
require_once '../config/database.php';
session_start();

// Check if admin is logged in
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
        $action = $_POST['action'];
        try {
            switch ($action) {
                case 'add':
                    $firstName = $_POST['firstName'];
                    $lastName = $_POST['lastName'];
                    $rollNumber = $_POST['rollNumber'];
                    $class = $_POST['class'];
                    $sectionGroup = $_POST['sectionGroup'];

                    $stmt = $conn->prepare("INSERT INTO students (FirstName, LastName, RollNumber, Class, SectionGroup) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("sssss", $firstName, $lastName, $rollNumber, $class, $sectionGroup);
                    if ($stmt->execute()) {
                        $message = "Student added successfully.";
                    }
                    break;

                case 'edit':
                    $id = $_POST['student_id'];
                    $firstName = $_POST['firstName'];
                    $lastName = $_POST['lastName'];
                    $rollNumber = $_POST['rollNumber'];
                    $class = $_POST['class'];
                    $sectionGroup = $_POST['sectionGroup'];
                    
                    $stmt = $conn->prepare("UPDATE students SET FirstName=?, LastName=?, RollNumber=?, Class=?, SectionGroup=? WHERE StudentID=?");
                    $stmt->bind_param("sssssi", $firstName, $lastName, $rollNumber, $class, $sectionGroup, $id);
                    if ($stmt->execute()) {
                        $message = "Student updated successfully.";
                    }
                    break;

                case 'delete':
                    $id = $_POST['student_id'];

                    // Check if the student has any currently issued books (Pending or Overdue)
                    $checkIssuedStmt = $conn->prepare("SELECT COUNT(*) as count FROM issued_books WHERE StudentID = ? AND (ReturnStatus = 'Pending' OR ReturnStatus = 'Overdue')");
                    $checkIssuedStmt->bind_param("i", $id);
                    $checkIssuedStmt->execute();
                    $issuedResult = $checkIssuedStmt->get_result()->fetch_assoc();
                    $checkIssuedStmt->close();

                    if ($issuedResult['count'] > 0) {
                        // If there are active issues, prevent deletion and set an error message
                        $error = "Cannot delete this student because they currently have books issued.";
                    } else {
                        // If no active issues, proceed with deletion
                        $stmt = $conn->prepare("DELETE FROM students WHERE StudentID=?");
                        $stmt->bind_param("i", $id);
                        if ($stmt->execute()) {
                            $message = "Student deleted successfully.";
                        } else {
                            $error = "Error deleting student.";
                        }
                    }
                    break;
            }
        } catch (mysqli_sql_exception $e) {
            // Check for duplicate entry error
            if ($e->getCode() == 1062) {
                $error = "Error: A student with this Roll Number already exists.";
            } else {
                $error = "Database error: " . $e->getMessage();
            }
        }
        
        // Redirect to clear POST data and show messages
        $redirectUrl = 'students.php';
        if ($message) $redirectUrl .= '?message=' . urlencode($message);
        if ($error) $redirectUrl .= '?error=' . urlencode($error);
        header('Location: ' . $redirectUrl);
        exit();
    }
}

// Modified Header Inclusion - now safe to include after potential redirects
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

// Get messages from URL parameters
if(isset($_GET['message'])) $message = htmlspecialchars($_GET['message']);
if(isset($_GET['error'])) $error = htmlspecialchars($_GET['error']);

// Fetch all students
$result = $conn->query("SELECT StudentID, FirstName, LastName, RollNumber, Class, SectionGroup FROM students ORDER BY LastName, FirstName");
$students = $result->fetch_all(MYSQLI_ASSOC);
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
        <div class="col">
            <h1>Student Management</h1>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                <i class="bi bi-person-plus"></i> Add New Student
            </button>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Roll Number</th>
                            <th>Class</th>
                            <th>Section/Group</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="6" class="text-center">No students found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['StudentID']); ?></td>
                                <td><?php echo htmlspecialchars($student['FirstName'].' '.$student['LastName']); ?></td>
                                <td><?php echo htmlspecialchars($student['RollNumber']); ?></td>
                                <td><?php echo htmlspecialchars($student['Class']); ?></td>
                                <td><?php echo htmlspecialchars($student['SectionGroup']); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-info" onclick="editStudent(<?php echo htmlspecialchars(json_encode($student)); ?>)">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteStudent(<?php echo $student['StudentID']; ?>)">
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

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addStudentForm" method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" name="firstName" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name (Optional)</label>
                            <input type="text" class="form-control" name="lastName">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Roll Number</label>
                        <input type="text" class="form-control" name="rollNumber">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Class</label>
                        <input type="text" class="form-control" name="class">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Section/Group</label>
                        <input type="text" class="form-control" name="sectionGroup">
                    </div>
                    <button type="submit" class="btn btn-primary">Add Student</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Student Modal -->
<div class="modal fade" id="editStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editStudentForm" method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="student_id" id="editStudentId">
                     <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" name="firstName" id="editFirstName" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name (Optional)</label>
                            <input type="text" class="form-control" name="lastName" id="editLastName">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Roll Number</label>
                        <input type="text" class="form-control" name="rollNumber" id="editRollNumber">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Class</label>
                        <input type="text" class="form-control" name="class" id="editClass">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Section/Group</label>
                        <input type="text" class="form-control" name="sectionGroup" id="editSectionGroup">
                    </div>
                    <button type="submit" class="btn btn-primary">Update Student</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function editStudent(student) {
    document.getElementById('editStudentId').value = student.StudentID;
    document.getElementById('editFirstName').value = student.FirstName;
    document.getElementById('editLastName').value = student.LastName;
    document.getElementById('editRollNumber').value = student.RollNumber;
    document.getElementById('editClass').value = student.Class;
    document.getElementById('editSectionGroup').value = student.SectionGroup;
    new bootstrap.Modal(document.getElementById('editStudentModal')).show();
}

function deleteStudent(id) {
    if (confirm('Are you sure you want to delete this student? This may affect issued book records.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="student_id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php
// Modified Footer Inclusion
echo '</div> <!-- Closing .content div -->';
echo '</div> <!-- Closing .main-container div -->';
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<?php
// closeDBConnection($conn); // Call this after all HTML output
?>
</body>
</html>
<?php
closeDBConnection($conn);
?> 