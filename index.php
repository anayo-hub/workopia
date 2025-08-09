<!-- part one -->
 <?php
require_once 'config.php';
require_once 'functions.php';

// Get the current page and action
$page = $_GET['page'] ?? 'home';
$action = $_GET['action'] ?? '';
$id = (int)($_GET['id'] ?? 0);

// Handle actions first
if ($action) {
    switch ($action) {
        case 'logout':
            session_destroy();
            redirect('index.php');
            break;
            
        case 'delete-job':
            requireCompany();
            $stmt = $pdo->prepare("SELECT user_id FROM jobs WHERE id = ?");
            $stmt->execute([$id]);
            $job = $stmt->fetch();
            
            if ($job && $job['user_id'] == $_SESSION['user_id']) {
                // Delete applications first (cascade should handle this, but let's be safe)
                $pdo->prepare("DELETE FROM job_applications WHERE job_id = ?")->execute([$id]);
                // Delete job
                $pdo->prepare("DELETE FROM jobs WHERE id = ?")->execute([$id]);
                setMessage("Job deleted successfully!");
            } else {
                setMessage("Unauthorized action!", 'error');
            }
            redirect('index.php?page=my-jobs');
            break;
            
        case 'apply':
            requireSeeker();
            $job_id = $id;
            $user_id = $_SESSION['user_id'];
            
            // Check if already applied
            if (hasUserApplied($pdo, $job_id, $user_id)) {
                setMessage("You have already applied for this job!", 'error');
                redirect("index.php?page=job&id=$job_id");
            }
            
            // Check if job exists and is active
            $stmt = $pdo->prepare("SELECT id FROM jobs WHERE id = ? AND status = 'active'");
            $stmt->execute([$job_id]);
            if (!$stmt->fetch()) {
                setMessage("Job not found or no longer active!", 'error');
                redirect('index.php');
            }
            
            $cover_letter = sanitize($_POST['cover_letter'] ?? '');
            
            try {
                $stmt = $pdo->prepare("INSERT INTO job_applications (job_id, user_id, cover_letter) VALUES (?, ?, ?)");
                $stmt->execute([$job_id, $user_id, $cover_letter]);
                setMessage("Application submitted successfully!");
                redirect("index.php?page=job&id=$job_id");
            } catch (Exception $e) {
                setMessage("Error submitting application!", 'error');
                redirect("index.php?page=job&id=$job_id");
            }
            break;
            
        case 'update-application-status':
            requireCompany();
            $application_id = (int)($_POST['application_id'] ?? 0);
            $status = $_POST['status'] ?? '';
            
            if (!in_array($status, ['pending', 'reviewed', 'accepted', 'rejected'])) {
                setMessage("Invalid status!", 'error');
                redirect('index.php?page=applications');
            }
            
            // Verify the application belongs to a job owned by this company
            $stmt = $pdo->prepare("
                SELECT ja.id FROM job_applications ja 
                JOIN jobs j ON ja.job_id = j.id 
                WHERE ja.id = ? AND j.user_id = ?
            ");
            $stmt->execute([$application_id, $_SESSION['user_id']]);
            
            if ($stmt->fetch()) {
                $stmt = $pdo->prepare("UPDATE job_applications SET status = ? WHERE id = ?");
                $stmt->execute([$status, $application_id]);
                setMessage("Application status updated successfully!");
            } else {
                setMessage("Unauthorized action!", 'error');
            }
            redirect('index.php?page=applications');
            break;
    }
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    switch ($page) {
        case 'login':
            $email = sanitize($_POST['email']);
            $password = $_POST['password'];
            
            if (!validateEmail($email) || !validateRequired($password)) {
                setMessage("Please provide valid email and password!", 'error');
            } else {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_type'] = $user['user_type'];
                    $_SESSION['user_email'] = $user['email'];
                    setMessage("Welcome back, " . $user['name'] . "!");
                    redirect('index.php');
                } else {
                    setMessage("Invalid email or password!", 'error');
                }
            }
            break;
            
        case 'register':
            $name = sanitize($_POST['name']);
            $email = sanitize($_POST['email']);
            $city = sanitize($_POST['city']);
            $state = sanitize($_POST['state']);
            $password = $_POST['password'];
            $confirm_password = $_POST['confirm_password'];
            $user_type = $_POST['user_type'] ?? 'seeker';
            
            $errors = [];
            
            if (!validateRequired($name)) $errors[] = "Name is required";
            if (!validateEmail($email)) $errors[] = "Valid email is required";
            if (!validateRequired($city)) $errors[] = "City is required";
            if (!validateRequired($state)) $errors[] = "State is required";
            if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters";
            if ($password !== $confirm_password) $errors[] = "Passwords do not match";
            if (!in_array($user_type, ['seeker', 'company'])) $errors[] = "Invalid user type";
            
            if (empty($errors)) {
                try {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, city, state, password, user_type) VALUES (?, ?, ?, ?, ?, ?)");

<!-- ende of part one -->


<!-- part two -->
<?php
// Continuing from Part 1...
                    $stmt->execute([$name, $email, $city, $state, $hashed_password, $user_type]);
                    setMessage("Registration successful! Please login.");
                    redirect('index.php?page=login');
                } catch (Exception $e) {
                    if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                        setMessage("Email already exists!", 'error');
                    } else {
                        setMessage("Registration failed. Please try again.", 'error');
                    }
                }
            } else {
                setMessage(implode('<br>', $errors), 'error');
            }
            break;
            
        case 'create':
        case 'edit':
            requireCompany();
            $title = sanitize($_POST['title']);
            $company = sanitize($_POST['company']);
            $location = sanitize($_POST['location']);
            $city = sanitize($_POST['city']);
            $state = sanitize($_POST['state']);
            $salary = sanitize($_POST['salary']);
            $description = sanitize($_POST['description']);
            $requirements = sanitize($_POST['requirements']);
            $email = sanitize($_POST['email']);
            $job_id = (int)($_POST['job_id'] ?? 0);
            
            $errors = [];
            if (!validateRequired($title)) $errors[] = "Job title is required";
            if (!validateRequired($company)) $errors[] = "Company name is required";
            if (!validateRequired($location)) $errors[] = "Location is required";
            if (!validateRequired($city)) $errors[] = "City is required";
            if (!validateRequired($state)) $errors[] = "State is required";
            if (!validateRequired($description)) $errors[] = "Job description is required";
            if (!validateEmail($email)) $errors[] = "Valid contact email is required";
            
            if (empty($errors)) {
                if ($page == 'create') {
                    $stmt = $pdo->prepare("INSERT INTO jobs (user_id, title, company, location, city, state, salary, description, requirements, email) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$_SESSION['user_id'], $title, $company, $location, $city, $state, $salary, $description, $requirements, $email]);
                    setMessage("Job posted successfully!");
                    redirect('index.php');
                } else {
                    // Verify ownership
                    $stmt = $pdo->prepare("SELECT user_id FROM jobs WHERE id = ?");
                    $stmt->execute([$job_id]);
                    $job = $stmt->fetch();
                    
                    if ($job && $job['user_id'] == $_SESSION['user_id']) {
                        $stmt = $pdo->prepare("UPDATE jobs SET title=?, company=?, location=?, city=?, state=?, salary=?, description=?, requirements=?, email=?, updated_at=NOW() WHERE id=?");
                        $stmt->execute([$title, $company, $location, $city, $state, $salary, $description, $requirements, $email, $job_id]);
                        setMessage("Job updated successfully!");
                        redirect('index.php?page=my-jobs');
                    } else {
                        setMessage("Unauthorized action!", 'error');
                        redirect('index.php');
                    }
                }
            } else {
                setMessage(implode('<br>', $errors), 'error');
            }
            break;
            
        case 'profile':
            requireLogin();
            $name = sanitize($_POST['name']);
            $email = sanitize($_POST['email']);
            $city = sanitize($_POST['city']);
            $state = sanitize($_POST['state']);
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            
            $errors = [];
            if (!validateRequired($name)) $errors[] = "Name is required";
            if (!validateEmail($email)) $errors[] = "Valid email is required";
            if (!validateRequired($city)) $errors[] = "City is required";
            if (!validateRequired($state)) $errors[] = "State is required";
            
            // Check if email is already taken by another user
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $_SESSION['user_id']]);
            if ($stmt->fetch()) {
                $errors[] = "Email is already taken by another user";
            }
            
            // If changing password
            if (!empty($new_password)) {
                if (strlen($new_password) < 6) $errors[] = "New password must be at least 6 characters";
                if ($new_password !== $confirm_password) $errors[] = "New passwords do not match";
                
                // Verify current password
                $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch();
                if (!password_verify($current_password, $user['password'])) {
                    $errors[] = "Current password is incorrect";
                }
            }
            
            if (empty($errors)) {
                if (!empty($new_password)) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, city=?, state=?, password=?, updated_at=NOW() WHERE id=?");
                    $stmt->execute([$name, $email, $city, $state, $hashed_password, $_SESSION['user_id']]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, city=?, state=?, updated_at=NOW() WHERE id=?");
                    $stmt->execute([$name, $email, $city, $state, $_SESSION['user_id']]);
                }
                
                // Update session
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                
                setMessage("Profile updated successfully!");
            } else {
                setMessage(implode('<br>', $errors), 'error');
            }
            break;
    }
}

// Include header
include 'header.php';
?>
<!-- ende of part two -->



<!-- part three -->
 <?php
// Display pages
switch ($page) {
    case 'home':
    default:
        // Get recent jobs
        $stmt = $pdo->query("SELECT j.*, u.name as company_name FROM jobs j JOIN users u ON j.user_id = u.id WHERE j.status = 'active' ORDER BY j.created_at DESC LIMIT 12");
        $jobs = $stmt->fetchAll();
        
        // Get stats
        $total_jobs = $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'active'")->fetchColumn();
        $total_companies = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'company'")->fetchColumn();
        $total_seekers = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'seeker'")->fetchColumn();
        ?>
        
        <!-- Hero Section -->
        <div class="hero-section rounded mb-4">
            <div class="container text-center">
                <h1 class="display-4 fw-bold mb-4">Find Your Dream Job</h1>
                <p class="lead mb-4">Connect with top companies and discover amazing career opportunities</p>
                <?php if (!isLoggedIn()): ?>
                    <a href="index.php?page=register" class="btn btn-light btn-lg me-3">Get Started</a>
                    <a href="index.php?page=login" class="btn btn-outline-light btn-lg">Sign In</a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Stats Section -->
        <div class="row mb-5">
            <div class="col-md-4">
                <div class="stats-card">
                    <i class="bi bi-briefcase-fill"></i>
                    <h3><?php echo number_format($total_jobs); ?></h3>
                    <p class="text-muted">Active Jobs</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <i class="bi bi-building"></i>
                    <h3><?php echo number_format($total_companies); ?></h3>
                    <p class="text-muted">Companies</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <i class="bi bi-people-fill"></i>
                    <h3><?php echo number_format($total_seekers); ?></h3>
                    <p class="text-muted">Job Seekers</p>
                </div>
            </div>
        </div>
        
        <!-- Recent Jobs -->
        <div class="row">
            <div class="col-12">
                <h2 class="mb-4">
                    <i class="bi bi-clock"></i> Recent Job Listings
                </h2>
                
                <?php if (empty($jobs)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-briefcase display-1 text-muted"></i>
                        <h3 class="text-muted">No jobs available</h3>
                        <p>Be the first company to post a job!</p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($jobs as $job): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="job-card h-100">
                                    <h4><?php echo htmlspecialchars($job['title']); ?></h4>
                                    <div class="job-meta">
                                        <div><i class="bi bi-building"></i> <?php echo htmlspecialchars($job['company']); ?></div>
                                        <div><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($job['city'] . ', ' . $job['state']); ?></div>
                                        <?php if ($job['salary']): ?>
                                            <div><i class="bi bi-currency-dollar"></i> <?php echo htmlspecialchars($job['salary']); ?></div>
                                        <?php endif; ?>
                                        <div><i class="bi bi-calendar"></i> <?php echo formatDate($job['created_at']); ?></div>
                                    </div>
                                    <p><?php echo htmlspecialchars(substr($job['description'], 0, 120)) . '...'; ?></p>
                                    <div class="mt-auto">
                                        <a href="index.php?page=job&id=<?php echo $job['id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="bi bi-eye"></i> View Details
                                        </a>
                                        <?php if (isLoggedIn() && $_SESSION['user_type'] == 'seeker'): ?>
                                            <?php if (hasUserApplied($pdo, $job['id'], $_SESSION['user_id'])): ?>
                                                <span class="btn btn-applied btn-sm ms-2">
                                                    <i class="bi bi-check-circle"></i> Applied
                                                </span>
                                            <?php else: ?>
                                                <a href="index.php?page=job&id=<?php echo $job['id']; ?>#apply" class="btn btn-apply btn-sm ms-2">
                                                    <i class="bi bi-plus-circle"></i> Apply
                                                </a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="text-center mt-4">
                        <a href="index.php?page=all-jobs" class="btn btn-outline-primary btn-lg">
                            View All Jobs <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        break;
        
    case 'all-jobs':
        $search = sanitize($_GET['search'] ?? '');
        $location = sanitize($_GET['location'] ?? '');
        $state_filter = sanitize($_GET['state'] ?? '');
        
        $where_conditions = ["j.status = 'active'"];
        $params = [];
        
        if ($search) {
            $where_conditions[] = "(j.title LIKE ? OR j.company LIKE ? OR j.description LIKE ?)";
            $search_term = "%$search%";
            $params[] = $search_term;
            $params[] = $search_term;
            $params[] = $search_term;
        }
        
        if ($location) {
            $where_conditions[] = "(j.city LIKE ? OR j.location LIKE ?)";
            $location_term = "%$location%";
            $params[] = $location_term;
            $params[] = $location_term;
        }
        
        if ($state_filter) {
            $where_conditions[] = "j.state = ?";
            $params[] = $state_filter;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $stmt = $pdo->prepare("SELECT j.*, u.name as company_name FROM jobs j JOIN users u ON j.user_id = u.id WHERE $where_clause ORDER BY j.created_at DESC");
        $stmt->execute($params);
        $jobs = $stmt->fetchAll();
        ?>
        
        <div class="page-header">
            <h1><i class="bi bi-briefcase"></i> All Jobs</h1>
        </div>
        
        <!-- Search Filters -->
        <div class="search-filters">
            <form method="GET" action="index.php">
                <input type="hidden" name="page" value="all-jobs">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="form-floating">
                            <input type="text" class="form-control" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Job title, company, or keyword">
                            <label for="search">Search Jobs</label>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="form-floating">
                            <input type="text" class="form-control" id="location" name="location" value="<?php echo htmlspecialchars($location); ?>" placeholder="City or location">
                            <label for="location">Location</label>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="form-floating">
                            <select class="form-select" id="state" name="state">
                                <option value="">All States</option>
                                <?php foreach (getStates() as $code => $name): ?>
                                    <option value="<?php echo $code; ?>" <?php echo $state_filter == $code ? 'selected' : ''; ?>>
                                        <?php echo $name; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <label for="state">State</label>
                        </div>
                    </div>
                    <div class="col-md-2 mb-3">
                        <button type="submit" class="btn btn-primary h-100 w-100">
                            <i class="bi bi-search"></i> Search
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Results -->
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5><?php echo count($jobs); ?> jobs found</h5>
                    <?php if ($search || $location || $state_filter): ?>
                        <a href="index.php?page=all-jobs" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-x-circle"></i> Clear Filters
                        </a>
                    <?php endif; ?>
                </div>
                
                <?php if (empty($jobs)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-search display-1 text-muted"></i>
                        <h3 class="text-muted">No jobs found</h3>
                        <p>Try adjusting your search criteria</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($jobs as $job): ?>
                        <div class="job-card">
                            <div class="row">
                                <div class="col-md-8">
                                    <h4><?php echo htmlspecialchars($job['title']); ?></h4>
                                    <div class="job-meta">
                                        <span><i class="bi bi-building"></i> <?php echo htmlspecialchars($job['company']); ?></span> •
                                        <span><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($job['city'] . ', ' . $job['state']); ?></span>
                                        <?php if ($job['salary']): ?>
                                            • <span><i class="bi bi-currency-dollar"></i> <?php echo htmlspecialchars($job['salary']); ?></span>
                                        <?php endif; ?>
                                        • <span><i class="bi bi-calendar"></i> <?php echo formatDate($job['created_at']); ?></span>
                                    </div>
                                    <p><?php echo htmlspecialchars(substr($job['description'], 0, 200)) . '...'; ?></p>
                                </div>
                                <div class="col-md-4 text-end">
                                    <a href="index.php?page=job&id=<?php echo $job['id']; ?>" class="btn btn-primary mb-2">
                                        <i class="bi bi-eye"></i> View Details
                                    </a>
                                    <?php if (isLoggedIn() && $_SESSION['user_type'] == 'seeker'): ?>
                                        <br>
                                        <?php if (hasUserApplied($pdo, $job['id'], $_SESSION['user_id'])): ?>
                                            <span class="btn btn-applied btn-sm">
                                                <i class="bi bi-check-circle"></i> Applied
                                            </span>
                                        <?php else: ?>
                                            <a href="index.php?page=job&id=<?php echo $job['id']; ?>#apply" class="btn btn-apply btn-sm">
                                                <i class="bi bi-plus-circle"></i> Quick Apply
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php
        break;
<!-- ende of part three -->


<!-- part four -->
case 'job':
        $job_id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT j.*, u.name as company_name, u.city as company_city, u.state as company_state FROM jobs j JOIN users u ON j.user_id = u.id WHERE j.id = ?");
        $stmt->execute([$job_id]);
        $job = $stmt->fetch();
        
        if (!$job) {
            setMessage("Job not found!", 'error');
            redirect('index.php');
        }
        
        $application_count = getApplicationCount($pdo, $job_id);
        $user_has_applied = false;
        $user_application = null;
        
        if (isLoggedIn() && $_SESSION['user_type'] == 'seeker') {
            $user_has_applied = hasUserApplied($pdo, $job_id, $_SESSION['user_id']);
            if ($user_has_applied) {
                $stmt = $pdo->prepare("SELECT * FROM job_applications WHERE job_id = ? AND user_id = ?");
                $stmt->execute([$job_id, $_SESSION['user_id']]);
                $user_application = $stmt->fetch();
            }
        }
        ?>
        <div class="row">
            <div class="col-md-8">
                <div class="job-card">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h1><?php echo htmlspecialchars($job['title']); ?></h1>
                            <h4 class="text-primary"><?php echo htmlspecialchars($job['company']); ?></h4>
                        </div>
                        <?php if (isLoggedIn() && $_SESSION['user_id'] == $job['user_id']): ?>
                            <div>
                                <a href="index.php?page=edit&id=<?php echo $job['id']; ?>" class="btn btn-edit btn-sm me-2">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <a href="index.php?action=delete-job&id=<?php echo $job['id']; ?>" 
                                   class="btn btn-delete btn-sm"
                                   onclick="return confirm('Are you sure you want to delete this job?')">
                                    <i class="bi bi-trash"></i> Delete
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="job-meta mb-4">
                        <div class="row">
                            <div class="col-sm-6">
                                <p><i class="bi bi-geo-alt"></i> <strong>Location:</strong> <?php echo htmlspecialchars($job['location']); ?></p>
                                <p><i class="bi bi-building"></i> <strong>Company:</strong> <?php echo htmlspecialchars($job['company_name']); ?></p>
                            </div>
                            <div class="col-sm-6">
                                <?php if ($job['salary']): ?>
                                    <p><i class="bi bi-currency-dollar"></i> <strong>Salary:</strong> <?php echo htmlspecialchars($job['salary']); ?></p>
                                <?php endif; ?>
                                <p><i class="bi bi-calendar"></i> <strong>Posted:</strong> <?php echo formatDate($job['created_at']); ?></p>
                                <p><i class="bi bi-people"></i> <strong>Applications:</strong> <?php echo $application_count; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <h4><i class="bi bi-file-text"></i> Job Description</h4>
                    <div class="mb-4">
                        <?php echo nl2br(htmlspecialchars($job['description'])); ?>
                    </div>
                    
                    <?php if ($job['requirements']): ?>
                        <h4><i class="bi bi-list-check"></i> Requirements</h4>
                        <div class="mb-4">
                            <?php echo nl2br(htmlspecialchars($job['requirements'])); ?>
                        </div>
                    <?php endif; ?>
                    
                    <hr>
                    
                    <div class="mb-3">
                        <h5><i class="bi bi-envelope"></i> Contact Information</h5>
                        <p><strong>Email:</strong> <a href="mailto:<?php echo htmlspecialchars($job['email']); ?>"><?php echo htmlspecialchars($job['email']); ?></a></p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <?php if (isLoggedIn() && $_SESSION['user_type'] == 'seeker'): ?>
                    <div class="job-card">
                        <?php if ($user_has_applied): ?>
                            <h5 class="text-success"><i class="bi bi-check-circle"></i> Application Submitted</h5>
                            <p>You applied on <?php echo formatDateTime($user_application['applied_at']); ?></p>
                            <p><strong>Status:</strong> 
                                <span class="badge status-badge <?php echo getStatusBadgeClass($user_application['status']); ?>">
                                    <?php echo ucfirst($user_application['status']); ?>
                                </span>
                            </p>
                            <?php if ($user_application['cover_letter']): ?>
                                <p><strong>Your Cover Letter:</strong></p>
                                <div class="bg-light p-3 rounded">
                                    <?php echo nl2br(htmlspecialchars($user_application['cover_letter'])); ?>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <h5 id="apply"><i class="bi bi-plus-circle"></i> Apply for this Job</h5>
                            <form method="POST" action="index.php?action=apply&id=<?php echo $job_id; ?>">
                                <div class="mb-3">
                                    <label for="cover_letter" class="form-label">Cover Letter (Optional)</label>
                                    <textarea class="form-control" id="cover_letter" name="cover_letter" rows="8" placeholder="Tell the employer why you're perfect for this role..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-apply w-100">
                                    <i class="bi bi-send"></i> Submit Application
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php elseif (!isLoggedIn()): ?>
                    <div class="job-card text-center">
                        <h5><i class="bi bi-person-plus"></i> Apply for this Job</h5>
                        <p>You need to be logged in as a job seeker to apply.</p>
                        <a href="index.php?page=login" class="btn btn-primary me-2">Login</a>
                        <a href="index.php?page=register" class="btn btn-outline-primary">Register</a>
                    </div>
                <?php endif; ?>
                
                <div class="job-card">
                    <h5><i class="bi bi-info-circle"></i> Job Summary</h5>
                    <ul class="list-unstyled">
                        <li><strong>Position:</strong> <?php echo htmlspecialchars($job['title']); ?></li>
                        <li><strong>Company:</strong> <?php echo htmlspecialchars($job['company']); ?></li>
                        <li><strong>Location:</strong> <?php echo htmlspecialchars($job['city'] . ', ' . $job['state']); ?></li>
                        <li><strong>Posted:</strong> <?php echo formatDate($job['created_at']); ?></li>
                        <li><strong>Status:</strong> <span class="badge bg-success">Active</span></li>
                    </ul>
                </div>
            </div>
        </div>
        
        <div class="mt-4">
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Jobs
            </a>
        </div>
        <?php
        break;
        
    case 'login':
        if (isLoggedIn()) redirect('index.php');
        ?>
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="job-card">
                    <div class="text-center mb-4">
                        <h2><i class="bi bi-box-arrow-in-right"></i> Login</h2>
                        <p class="text-muted">Welcome back to Workopia</p>
                    </div>
                    
                    <form method="POST">
                        <div class="form-floating mb-3">
                            <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required>
                            <label for="email">Email Address</label>
                        </div>
                        
                        <div class="form-floating mb-4">
                            <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                            <label for="password">Password</label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 mb-3">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </button>
                    </form>
                    
                    <div class="text-center">
                        <p class="mb-0">Don't have an account? 
                            <a href="index.php?page=register" class="text-decoration-none">Register here</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <?php
        break;
        
    case 'register':
        if (isLoggedIn()) redirect('index.php');
        ?>
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="job-card">
                    <div class="text-center mb-4">
                        <h2><i class="bi bi-person-plus"></i> Create Account</h2>
                        <p class="text-muted">Join Workopia and start your career journey</p>
                    </div>
                    
                    <form
<!-- ende of part four -->

<!-- part five -->
 <form method="POST" id="registerForm">
                        <!-- User Type Selection -->
                        <div class="user-type-selection">
                            <h5 class="mb-3">I am a:</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="user-type-card" onclick="selectUserType('seeker')">
                                        <input type="radio" name="user_type" value="seeker" id="seeker" checked hidden>
                                        <i class="bi bi-person-search"></i>
                                        <h5>Job Seeker</h5>
                                        <p class="text-muted">Looking for job opportunities</p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="user-type-card" onclick="selectUserType('company')">
                                        <input type="radio" name="user_type" value="company" id="company" hidden>
                                        <i class="bi bi-building"></i>
                                        <h5>Company</h5>
                                        <p class="text-muted">Posting job opportunities</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="name" name="name" placeholder="Full Name" required>
                                    <label for="name">Full Name / Company Name</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required>
                                    <label for="email">Email Address</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="city" name="city" placeholder="City" required>
                                    <label for="city">City</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="state" name="state" required>
                                        <option value="">Choose State</option>
                                        <?php foreach (getStates() as $code => $name): ?>
                                            <option value="<?php echo $code; ?>"><?php echo $name; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="state">State</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="password" class="form-control" id="password" name="password" placeholder="Password" required minlength="6">
                                    <label for="password">Password</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-4">
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm Password" required>
                                    <label for="confirm_password">Confirm Password</label>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 mb-3">
                            <i class="bi bi-person-plus"></i> Create Account
                        </button>
                    </form>
                    
                    <div class="text-center">
                        <p class="mb-0">Already have an account? 
                            <a href="index.php?page=login" class="text-decoration-none">Login here</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <script>
        function selectUserType(type) {
            // Remove selected class from all cards
            document.querySelectorAll('.user-type-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selected class to clicked card
            event.currentTarget.classList.add('selected');
            
            // Set radio button
            document.getElementById(type).checked = true;
        }
        
        // Set initial selection
        document.addEventListener('DOMContentLoaded', function() {
            selectUserType('seeker');
        });
        
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
        </script>
        <?php
        break;
        
    case 'create':
        requireCompany();
        ?>
        <div class="row">
            <div class="col-md-8">
                <div class="page-header">
                    <h2><i class="bi bi-plus-circle"></i> Post a New Job</h2>
                </div>
                
                <div class="job-card">
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="title" name="title" placeholder="Job Title" required>
                                    <label for="title">Job Title</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="company" name="company" placeholder="Company" required value="<?php echo htmlspecialchars($_SESSION['user_name']); ?>">
                                    <label for="company">Company Name</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="location" name="location" placeholder="Full Location" required>
                                    <label for="location">Full Location (e.g., New York, NY)</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="city" name="city" placeholder="City" required>
                                    <label for="city">City</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="state" name="state" required>
                                        <option value="">Choose State</option>
                                        <?php foreach (getStates() as $code => $name): ?>
                                            <option value="<?php echo $code; ?>"><?php echo $name; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="state">State</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="salary" name="salary" placeholder="Salary Range">
                                    <label for="salary">Salary Range (e.g., $50,000 - $70,000)</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="email" class="form-control" id="email" name="email" placeholder="Contact Email" required>
                                    <label for="email">Contact Email</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-floating mb-3">
                            <textarea class="form-control" id="description" name="description" style="height: 150px" placeholder="Job Description" required></textarea>
                            <label for="description">Job Description</label>
                        </div>
                        
                        <div class="form-floating mb-4">
                            <textarea class="form-control" id="requirements" name="requirements" style="height: 120px" placeholder="Requirements"></textarea>
                            <label for="requirements">Requirements (Optional)</label>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="index.php" class="btn btn-secondary me-md-2">
                                <i class="bi bi-x-circle"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-plus-circle"></i> Post Job
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="job-card">
                    <h5><i class="bi bi-lightbulb"></i> Tips for a Great Job Post</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Use a clear, descriptive job title</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Include specific requirements</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Mention salary range if possible</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Describe your company culture</li>
                        <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Be specific about location</li>
                    </ul>
                </div>
            </div>
        </div>
        <?php
        break;
        
    case 'edit':
        requireCompany();
        $job_id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM jobs WHERE id = ? AND user_id = ?");
        $stmt->execute([$job_id, $_SESSION['user_id']]);
        $job = $stmt->fetch();
        
        if (!$job) {
            setMessage("Job not found or unauthorized!", 'error');
            redirect('index.php');
        }
        ?>
        <div class="row">
            <div class="col-md-8">
                <div class="page-header">
                    <h2><i class="bi bi-pencil"></i> Edit Job</h2>
                </div>
                
                <div class="job-card">
                    <form method="POST">
                        <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($job['title']); ?>" required>
                                    <label for="title">Job Title</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="company" name="company" value="<?php echo htmlspecialchars($job['company']); ?>" required>
                                    <label for="company">Company Name</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="location" name="location" value="<?php echo htmlspecialchars($job['location']); ?>" required>
                                    <label for="location">Full Location</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="city" name="city" value="<?php echo htmlspecialchars($job['city']); ?>" required>
                                    <label for="city">City</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="state" name="state" required>
                                        <option value="">Choose State</option>
                                        <?php foreach (getStates() as $code => $name): ?>
                                            <option value="<?php echo $code; ?>" <?php echo $job['state'] == $code ? 'selected' : ''; ?>>
                                                <?php echo $name; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="state">State</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="salary" name="salary" value="<?php echo htmlspecialchars($job['salary']); ?>">
                                    <label for="salary">Salary Range</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($job['email']); ?>" required>
                                    <label for="email">Contact Email</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-floating mb-3">
                            <textarea class="form-control" id="description" name="description" style="height: 150px" required><?php echo htmlspecialchars($job['description']); ?></textarea>
                            <label for="description">Job Description</label>
                        </div>
                        
                        <div class="form-floating mb-4">
                            <textarea class="form-control" id="requirements" name="requirements" style="height: 120px"><?php echo htmlspecialchars($job['requirements']); ?></textarea>
                            <label for="requirements">Requirements</label>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="index.php?page=my-jobs" class="btn btn-secondary me-md-2">
                                <i class="bi bi-x-circle"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Update Job
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="job-card">
                    <h5><i class="bi bi-info-circle"></i> Job Statistics</h5>
                    <p><strong>Applications:</strong> <?php echo getApplicationCount($pdo, $job['id']); ?></p>
                    <p><strong>Posted:</strong> <?php echo formatDate($job['created_at']); ?></p>
                    <p><strong>Last Updated:</strong> <?php echo formatDate($job['updated_at']); ?></p>
                    <a href="index.php?page=job&id=<?php echo $job['id']; ?>" class="btn btn-outline-primary btn-sm w-100">
                        <i class="bi bi-eye"></i> View Public Page
                    </a>
                </div>
            </div>
        </div>
        <?php
        break;
<!-- ende of part five -->

<!-- part six -->
case 'my-jobs':
        requireCompany();
        $stmt = $pdo->prepare("SELECT j.*, COUNT(ja.id) as application_count FROM jobs j LEFT JOIN job_applications ja ON j.id = ja.job_id WHERE j.user_id = ? GROUP BY j.id ORDER BY j.created_at DESC");
        $stmt->execute([$_SESSION['user_id']]);
        $jobs = $stmt->fetchAll();
        ?>
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <h1><i class="bi bi-briefcase"></i> My Job Listings</h1>
                <a href="index.php?page=create" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Post New Job
                </a>
            </div>
        </div>
        
        <?php if (empty($jobs)): ?>
            <div class="text-center py-5">
                <i class="bi bi-briefcase display-1 text-muted"></i>
                <h3 class="text-muted">No jobs posted yet</h3>
                <p>Start by posting your first job listing!</p>
                <a href="index.php?page=create" class="btn btn-primary btn-lg">
                    <i class="bi bi-plus-circle"></i> Post Your First Job
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($jobs as $job): ?>
                <div class="job-card">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h4><?php echo htmlspecialchars($job['title']); ?></h4>
                            <div class="job-meta">
                                <span><i class="bi bi-building"></i> <?php echo htmlspecialchars($job['company']); ?></span> •
                                <span><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($job['city'] . ', ' . $job['state']); ?></span> •
                                <span><i class="bi bi-calendar"></i> <?php echo formatDate($job['created_at']); ?></span> •
                                <span><i class="bi bi-people"></i> <?php echo $job['application_count']; ?> applications</span>
                            </div>
                            <p class="mb-2"><?php echo htmlspecialchars(substr($job['description'], 0, 150)) . '...'; ?></p>
                            <span class="badge bg-<?php echo $job['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                <?php echo ucfirst($job['status']); ?>
                            </span>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="btn-group-vertical w-100">
                                <a href="index.php?page=job&id=<?php echo $job['id']; ?>" class="btn btn-outline-primary btn-sm mb-1">
                                    <i class="bi bi-eye"></i> View
                                </a>
                                <a href="index.php?page=edit&id=<?php echo $job['id']; ?>" class="btn btn-edit btn-sm mb-1">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <?php if ($job['application_count'] > 0): ?>
                                    <a href="index.php?page=applications&job_id=<?php echo $job['id']; ?>" class="btn btn-info btn-sm mb-1">
                                        <i class="bi bi-file-text"></i> Applications (<?php echo $job['application_count']; ?>)
                                    </a>
                                <?php endif; ?>
                                <a href="index.php?action=delete-job&id=<?php echo $job['id']; ?>" 
                                   class="btn btn-delete btn-sm"
                                   onclick="return confirm('Are you sure? This will delete the job and all applications.')">
                                    <i class="bi bi-trash"></i> Delete
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <?php
        break;
        
    case 'applications':
        requireCompany();
        $job_id = (int)($_GET['job_id'] ?? 0);
        
        if ($job_id) {
            // Verify job belongs to this company
            $stmt = $pdo->prepare("SELECT title FROM jobs WHERE id = ? AND user_id = ?");
            $stmt->execute([$job_id, $_SESSION['user_id']]);
            $job = $stmt->fetch();
            
            if (!$job) {
                setMessage("Job not found or unauthorized!", 'error');
                redirect('index.php?page=my-jobs');
            }
            
            $stmt = $pdo->prepare("
                SELECT ja.*, u.name as applicant_name, u.email as applicant_email, u.city, u.state, j.title as job_title
                FROM job_applications ja 
                JOIN users u ON ja.user_id = u.id 
                JOIN jobs j ON ja.job_id = j.id
                WHERE ja.job_id = ? 
                ORDER BY ja.applied_at DESC
            ");
            $stmt->execute([$job_id]);
            $applications = $stmt->fetchAll();
            $page_title = "Applications for " . htmlspecialchars($job['title']);
        } else {
            // All applications for all jobs
            $stmt = $pdo->prepare("
                SELECT ja.*, u.name as applicant_name, u.email as applicant_email, u.city, u.state, j.title as job_title, j.id as job_id
                FROM job_applications ja 
                JOIN users u ON ja.user_id = u.id 
                JOIN jobs j ON ja.job_id = j.id
                WHERE j.user_id = ? 
                ORDER BY ja.applied_at DESC
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $applications = $stmt->fetchAll();
            $page_title = "All Applications";
        }
        ?>
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <h1><i class="bi bi-file-text"></i> <?php echo $page_title; ?></h1>
                <a href="index.php?page=my-jobs" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to My Jobs
                </a>
            </div>
        </div>
        
        <?php if (empty($applications)): ?>
            <div class="text-center py-5">
                <i class="bi bi-file-text display-1 text-muted"></i>
                <h3 class="text-muted">No applications yet</h3>
                <p>Applications will appear here when job seekers apply to your jobs.</p>
            </div>
        <?php else: ?>
            <?php foreach ($applications as $app): ?>
                <div class="application-card">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5><?php echo htmlspecialchars($app['applicant_name']); ?></h5>
                                <span class="badge status-badge <?php echo getStatusBadgeClass($app['status']); ?>">
                                    <?php echo ucfirst($app['status']); ?>
                                </span>
                            </div>
                            
                            <div class="mb-2">
                                <strong>Applied for:</strong> 
                                <?php if (!$job_id): ?>
                                    <a href="index.php?page=job&id=<?php echo $app['job_id']; ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($app['job_title']); ?>
                                    </a>
                                <?php else: ?>
                                    <?php echo htmlspecialchars($app['job_title']); ?>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mb-2">
                                <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($app['applicant_email']); ?> •
                                <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($app['city'] . ', ' . $app['state']); ?> •
                                <i class="bi bi-calendar"></i> Applied <?php echo formatDateTime($app['applied_at']); ?>
                            </div>
                            
                            <?php if ($app['cover_letter']): ?>
                                <div class="mt-3">
                                    <strong>Cover Letter:</strong>
                                    <div class="bg-light p-3 rounded mt-2">
                                        <?php echo nl2br(htmlspecialchars($app['cover_letter'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-4">
                            <form method="POST" action="index.php?action=update-application-status" class="d-grid gap-2">
                                <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                
                                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="pending" <?php echo $app['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="reviewed" <?php echo $app['status'] == 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                                    <option value="accepted" <?php echo $app['status'] == 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                                    <option value="rejected" <?php echo $app['status'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                                
                                <a href="mailto:<?php echo htmlspecialchars($app['applicant_email']); ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-envelope"></i> Contact
                                </a>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <?php
        break;
        
    case 'my-applications':
        requireSeeker();
        $stmt = $pdo->prepare("
            SELECT ja.*, j.title, j.company, j.city, j.state, j.salary, u.name as company_name
            FROM job_applications ja 
            JOIN jobs j ON ja.job_id = j.id 
            JOIN users u ON j.user_id = u.id
            WHERE ja.user_id = ? 
            ORDER BY ja.applied_at DESC
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $applications = $stmt->fetchAll();
        ?>
        <div class="page-header">
            <h1><i class="bi bi-file-person"></i> My Applications</h1>
        </div>
        
        <?php if (empty($applications)): ?>
            <div class="text-center py-5">
                <i class="bi bi-file-person display-1 text-muted"></i>
                <h3 class="text-muted">No applications yet</h3>
                <p>Start applying to jobs to see your applications here.</p>
                <a href="index.php" class="btn btn-primary btn-lg">
                    <i class="bi bi-search"></i> Browse Jobs
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($applications as $app): ?>
                <div class="application-card">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h4>
                                    <a href="index.php?page=job&id=<?php echo $app['job_id']; ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($app['title']); ?>
                                    </a>
                                </h4>
                                <span class="badge status-badge <?php echo getStatusBadgeClass($app['status']); ?>">
                                    <?php echo ucfirst($app['status']); ?>
                                </span>
                            </div>
                            
                            <div class="job-meta mb-3">
                                <span><i class="bi bi-building"></i> <?php echo htmlspecialchars($app['company']); ?></span> •
                                <span><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($app['city'] . ', ' . $app['state']); ?></span>
                                <?php if ($app['salary']): ?>
                                    • <span><i class="bi bi-currency-dollar"></i> <?php echo htmlspecialchars($app['salary']); ?></span>
                                <?php endif; ?>
                                • <span><i class="bi bi-calendar"></i> Applied <?php echo formatDateTime($app['applied_at']); ?></span>
                            </div>
                            
                            <?php if ($app['cover_letter']): ?>
                                <div class="mt-3">
                                    <strong>Your Cover Letter:</strong>
                                    <div class="bg-light p-3 rounded mt
<!-- ende of part six -->

<!-- part seven -->
 <div class="bg-light p-3 rounded mt-2">
                                        <?php echo nl2br(htmlspecialchars($app['cover_letter'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-4 text-end">
                            <a href="index.php?page=job&id=<?php echo $app['job_id']; ?>" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-eye"></i> View Job
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <?php
        break;
        
    case 'profile':
        requireLogin();
        
        // Get current user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        ?>
        <div class="row">
            <div class="col-md-8">
                <div class="page-header">
                    <h2><i class="bi bi-person"></i> My Profile</h2>
                </div>
                
                <div class="job-card">
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                    <label for="name"><?php echo $_SESSION['user_type'] == 'company' ? 'Company Name' : 'Full Name'; ?></label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    <label for="email">Email Address</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="city" name="city" value="<?php echo htmlspecialchars($user['city']); ?>" required>
                                    <label for="city">City</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="state" name="state" required>
                                        <option value="">Choose State</option>
                                        <?php foreach (getStates() as $code => $name): ?>
                                            <option value="<?php echo $code; ?>" <?php echo $user['state'] == $code ? 'selected' : ''; ?>>
                                                <?php echo $name; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label for="state">State</label>
                                </div>
                            </div>
                        </div>
                        
                        <hr>
                        <h5><i class="bi bi-key"></i> Change Password (Optional)</h5>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-floating mb-3">
                                    <input type="password" class="form-control" id="current_password" name="current_password">
                                    <label for="current_password">Current Password</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-floating mb-3">
                                    <input type="password" class="form-control" id="new_password" name="new_password" minlength="6">
                                    <label for="new_password">New Password</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-floating mb-4">
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                                    <label for="confirm_password">Confirm New Password</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Update Profile
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="job-card">
                    <h5><i class="bi bi-info-circle"></i> Account Information</h5>
                    <p><strong>Account Type:</strong> 
                        <span class="badge bg-<?php echo $user['user_type'] == 'company' ? 'info' : 'success'; ?>">
                            <?php echo ucfirst($user['user_type']); ?>
                        </span>
                    </p>
                    <p><strong>Member Since:</strong> <?php echo formatDate($user['created_at']); ?></p>
                    <p><strong>Last Updated:</strong> <?php echo formatDate($user['updated_at']); ?></p>
                    
                    <?php if ($user['user_type'] == 'seeker'): ?>
                        <?php
                        $app_count = $pdo->prepare("SELECT COUNT(*) FROM job_applications WHERE user_id = ?");
                        $app_count->execute([$_SESSION['user_id']]);
                        $total_apps = $app_count->fetchColumn();
                        ?>
                        <hr>
                        <h6><i class="bi bi-graph-up"></i> Your Stats</h6>
                        <p><strong>Total Applications:</strong> <?php echo $total_apps; ?></p>
                    <?php else: ?>
                        <?php
                        $job_count = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE user_id = ?");
                        $job_count->execute([$_SESSION['user_id']]);
                        $total_jobs = $job_count->fetchColumn();
                        
                        $app_count = $pdo->prepare("SELECT COUNT(*) FROM job_applications ja JOIN jobs j ON ja.job_id = j.id WHERE j.user_id = ?");
                        $app_count->execute([$_SESSION['user_id']]);
                        $total_apps = $app_count->fetchColumn();
                        ?>
                        <hr>
                        <h6><i class="bi bi-graph-up"></i> Your Stats</h6>
                        <p><strong>Posted Jobs:</strong> <?php echo $total_jobs; ?></p>
                        <p><strong>Total Applications Received:</strong> <?php echo $total_apps; ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword && confirmPassword && newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // If changing password, require current password
        document.getElementById('new_password').addEventListener('input', function() {
            const currentPassword = document.getElementById('current_password');
            if (this.value) {
                currentPassword.required = true;
            } else {
                currentPassword.required = false;
            }
        });
        </script>
        <?php
        break;
        
    default:
        // 404 page
        ?>
        <div class="text-center py-5">
            <i class="bi bi-exclamation-triangle display-1 text-warning"></i>
            <h1 class="display-4">404 - Page Not Found</h1>
            <p class="lead">The page you're looking for doesn't exist.</p>
            <a href="index.php" class="btn btn-primary btn-lg">
                <i class="bi bi-house"></i> Go Home
            </a>
        </div>
        <?php
        break;
}

// Include footer
include 'footer.php';
?>
<!-- ende of part seven -->