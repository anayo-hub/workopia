<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Workopia - Job Listings'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="bi bi-briefcase"></i> Workopia
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="index.php">
                        <i class="bi bi-house"></i> Home
                    </a>
                    
                    <?php if (isLoggedIn()): ?>
                        <span class="navbar-text me-3">
                            <i class="bi bi-person-circle"></i> 
                            Welcome, <?php echo $_SESSION['user_name']; ?>
                            <small class="badge bg-<?php echo $_SESSION['user_type'] == 'company' ? 'info' : 'success'; ?>">
                                <?php echo ucfirst($_SESSION['user_type']); ?>
                            </small>
                        </span>
                        
                        <?php if ($_SESSION['user_type'] == 'company'): ?>
                            <a class="nav-link" href="index.php?page=create">
                                <i class="bi bi-plus-circle"></i> Post Job
                            </a>
                            <a class="nav-link" href="index.php?page=my-jobs">
                                <i class="bi bi-briefcase"></i> My Jobs
                            </a>
                            <a class="nav-link" href="index.php?page=applications">
                                <i class="bi bi-file-text"></i> Applications
                            </a>
                        <?php else: ?>
                            <a class="nav-link" href="index.php?page=my-applications">
                                <i class="bi bi-file-person"></i> My Applications
                            </a>
                            <a class="nav-link" href="index.php?page=profile">
                                <i class="bi bi-person"></i> Profile
                            </a>
                        <?php endif; ?>
                        
                        <a class="nav-link" href="index.php?action=logout">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    <?php else: ?>
                        <a class="nav-link" href="index.php?page=login">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </a>
                        <a class="nav-link" href="index.php?page=register">
                            <i class="bi bi-person-plus"></i> Register
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    
    <div class="container mt-4">
        <?php echo getMessage(); ?>