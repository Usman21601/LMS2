<?php
// session_start(); // Session is already started in each page that includes this header.
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

// Get current page for active nav highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LMS Admin - <?php echo ucfirst(str_replace('.php', '', $current_page)); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol";
            background: url('/LMS/pexels-rickyrecap-1907785.jpg') no-repeat center center fixed;
            background-size: cover;
            display: flex;
            min-height: 100vh;
            flex-direction: column;
        }
        .main-container {
            display: flex;
            flex: 1;
        }
        .sidebar {
            width: 250px;
            background-color: #2E4F2D; /* Deep green from logo */
            padding-top: 20px;
            min-height: 100vh; /* Ensure sidebar takes full height */
            box-shadow: 2px 0 10px rgba(0,0,0,0.3); /* Subtle shadow for depth */
            border-top-right-radius: 10px; /* Rounded corner */
            border-bottom-right-radius: 10px; /* Rounded corner */
        }
        .sidebar .navbar-brand {
            color: #fff;
            font-size: 1.5rem;
            padding: 10px 20px;
            margin-bottom: 20px;
            display: block;
            text-align: center;
            text-decoration: none;
        }
        .sidebar-logo {
            width: 60px; /* Adjust size for sidebar */
            height: auto;
            margin-bottom: 5px;
            /* filter: invert(100%); /* Uncomment if logo needs to be white on dark background */
        }
        .sidebar-college-name {
            color: #fff;
            font-weight: 600; /* Slightly bolder */
            font-size: 1.15rem; /* Slightly larger */
            line-height: 1.2;
        }
        .sidebar-college-location {
            color: #adb5bd;
            font-size: 0.85rem; /* Slightly larger */
        }
        .sidebar .nav-link {
            color: #adb5bd; /* Lighter text for nav links */
            padding: 12px 20px; /* Increased padding */
            margin: 5px 0;
            border-radius: .25rem; /* Slight rounding for links */
            transition: all 0.2s ease-in-out; /* Smooth transitions */
        }
        .sidebar .nav-link:hover {
            background-color: #4C7E4F; /* Lighter green on hover */
            color: #fff;
            transform: translateX(5px); /* Subtle slide effect on hover */
        }
        .sidebar .nav-link.active {
            background-color: #B82A2A; /* Vibrant red for active link */
            color: #fff;
            font-weight: 600; /* Bolder when active */
            box-shadow: inset 3px 0 0 white; /* White line on active link */
        }
        .sidebar .nav-link i {
            margin-right: 10px;
        }
        .content {
            flex: 1;
            padding: 30px; /* Increased padding */
            background-color: #fcfcfc; /* Very light off-white */
            border-radius: 10px; /* Rounded corners for content area */
            box-shadow: 0 0 15px rgba(0,0,0,0.1); /* Subtle shadow for content area */
            box-sizing: border-box; /* Include padding in the width calculation */
        }
        .sticky-footer {
            padding: 1.2rem;
            background-color: #FDF5E6; /* Light gold/orange from logo */
            text-align: center;
            font-size: 0.95rem;
            color: #6c757d;
            border-top: 1px solid rgba(0,0,0,0.1); /* Subtle top border */
            margin-top: auto; /* Push to bottom */
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Sidebar -->
        <div class="sidebar d-flex flex-column">
            <a href="dashboard.php" class="navbar-brand text-center d-block">
                <img src="/LMS/FGEI LOGO.png" alt="FG Degree College Logo" class="sidebar-logo">
                <div class="sidebar-college-name">FG Degree College</div>
                <div class="sidebar-college-location">Okara Cantt</div>
            </a>
            <ul class="nav flex-column mb-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>"
                       href="dashboard.php">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'books.php' ? 'active' : ''; ?>"
                       href="books.php">
                        <i class="bi bi-journal-richtext"></i> Books
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'students.php' ? 'active' : ''; ?>"
                       href="students.php">
                        <i class="bi bi-people"></i> Students
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'issued_books.php' ? 'active' : ''; ?>"
                       href="issued_books.php">
                        <i class="bi bi-card-list"></i> Issued Books
                    </a>
                </li>
            </ul>
            <div class="mt-auto p-3">
                 <a class="nav-link text-white" href="../auth/logout.php">
                    <i class="bi bi-box-arrow-right"></i> Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="content">
            <!-- The actual page content will be loaded here by the specific PHP files -->
        </div>
    </div>
</body>
</html> 