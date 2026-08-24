<?php
// modules/students/portal/dashboard.php
// Student Portal Dashboard

session_start();
require_once '../../../config/database.php';

// Check if student is logged in
if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'Student') {
    header('Location: ../../../student_login.php');
    exit;
}

$student_id = $_SESSION['student_id'];
$lrn = $_SESSION['student_lrn'];
$student_name = $_SESSION['student_name'];

// Get student data including profile image
$student = getRecord("SELECT * FROM students WHERE student_id = ?", [$student_id]);

// Get student grades
$grades = getRecords("
    SELECT g.*, sub.subject_name, sub.subject_code
    FROM grades g
    JOIN subjects sub ON g.subject_code = sub.subject_code
    WHERE g.student_id = ?
    ORDER BY g.term
", [$student_id]);

// Calculate average
$average = 0;
if ($grades && count($grades) > 0) {
    $total = 0;
    foreach ($grades as $g) {
        $total += $g['final_grade'];
    }
    $average = $total / count($grades);
}

// Get enrollment info
$enrollment = getRecord("
    SELECT e.*, sec.section_name, sy.sy_name
    FROM enrollments e
    LEFT JOIN sections sec ON e.section_id = sec.section_id
    LEFT JOIN school_years sy ON e.school_year_id = sy.sy_id
    WHERE e.student_id = ? AND sy.is_active = 1
", [$student_id]);

// Get AI analysis
$ai_analysis = getRecord("
    SELECT * FROM ai_analysis
    WHERE student_id = ?
    ORDER BY generated_at DESC LIMIT 1
", [$student_id]);

// Get AI chatbot recommendations (from teacher's AI Assistant conversations)
$chat_recommendations = getRecords("
    SELECT * FROM ai_chat_recommendations
    WHERE student_id = ?
    ORDER BY created_at DESC
    LIMIT 10
", [$student_id]);

// Check profile image
$profile_image = '';
if (!empty($student['profile_image']) && file_exists('../../../static/uploads/profiles/' . $student['profile_image'])) {
    $profile_image = '../../../static/uploads/profiles/' . $student['profile_image'];
}

$page_title = 'Student Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - EGRADEPRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../../static/css/style.css" rel="stylesheet">
    <style>
        .badge-risk { padding: 5px 12px; border-radius: 20px; }
        .profile-img { width: 45px; height: 45px; border-radius: 50%; object-fit: cover; border: 2px solid var(--ink); }
        .profile-placeholder { font-size: 40px; color: var(--ink); }
        .rec-icon {
            width: 36px; height: 36px; border-radius: 50%;
            background: #0d6efd1a; color: #0d6efd;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; font-size: .9rem;
        }

        @media (max-width: 768px) {
            .sidebar { position: fixed !important; top: 0; left: -300px; width: 280px; height: 100vh; z-index: 1050; transition: left 0.3s ease; overflow-y: auto; padding-top: 20px; box-shadow: 2px 0 20px rgba(0,0,0,0.3); }
            .sidebar.show { left: 0; }
            .mobile-menu-btn { display: inline-block !important; }
            .main-content { padding: 15px !important; margin-left: 0 !important; }
            .topbar { flex-wrap: wrap; gap: 10px; padding: 10px 15px !important; }
            .topbar h4 { font-size: 16px !important; }
            .topbar .badge { font-size: 11px !important; padding: 4px 10px !important; }
            .topbar small { font-size: 12px !important; }
            .btn-logout { padding: 5px 12px !important; font-size: 12px !important; }
            .stats-card { margin-bottom: 10px; }
            .table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; }
            .table { min-width: 600px; font-size: 13px; }
            .table td, .table th { padding: 8px 10px !important; white-space: nowrap; }
        }
        @media (max-width: 576px) {
            .sidebar { width: 260px; left: -280px; }
            .main-content { padding: 10px !important; }
            .topbar { padding: 8px 12px !important; }
            .topbar h4 { font-size: 14px !important; }
            .mobile-menu-btn { padding: 5px 12px; font-size: 16px; }
            .stats-card { padding: 12px !important; }
            .stats-card h2 { font-size: 18px !important; }
            .table { font-size: 12px; min-width: 500px; }
        }
        @media (min-width: 769px) {
            .mobile-menu-btn { display: none !important; }
            .sidebar-overlay { display: none !important; }
            .sidebar { display: block !important; position: fixed !important; top: 0 !important; left: 0 !important; height: 100vh !important; overflow-y: auto !important; }
            .main-content { margin-left: var(--sidebar-width, 250px) !important; width: calc(100% - var(--sidebar-width, 250px)) !important; max-width: calc(100% - var(--sidebar-width, 250px)) !important; flex: 0 0 auto !important; }
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-2 sidebar">
            <div class="logo">
                <img src="../../../static/images/logo.png" alt="School Logo" class="sidebar-logo-img"
                    onerror="this.remove(); this.closest('.logo').classList.add('no-logo');">
                <span>EGRADEPRO<br><small style="font-size:10px;font-weight:500;letter-spacing:0.08em;color:rgba(255,255,255,0.5);">STUDENT PORTAL</small></span>
            </div>
            <nav class="nav flex-column">
                <a href="dashboard.php" class="nav-link active"><i class="fas fa-home"></i> Dashboard</a>
                <a href="grades.php" class="nav-link"><i class="fas fa-calculator"></i> My Grades</a>
                <a href="enrollment.php" class="nav-link"><i class="fas fa-user-plus"></i> Enrollment Status</a>
                <a href="profile.php" class="nav-link"><i class="fas fa-user"></i> My Profile</a>
                <hr>
                <a href="../../../logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
            <div class="mt-auto" style="margin-top: 50px;"><small style="color: rgba(255,255,255,0.4);">© <?php echo date('Y'); ?></small></div>
        </div>

        <!-- Main Content -->
        <div class="col-md-10 main-content">
            <!-- Top Bar -->
            <div class="topbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="mobile-menu-btn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                    <?php if ($profile_image): ?>
                        <img src="<?php echo $profile_image; ?>" alt="Profile" class="profile-img">
                    <?php else: ?>
                        <i class="fas fa-user-circle profile-placeholder"></i>
                    <?php endif; ?>
                    <div>
                        <h4>Welcome, <?php echo htmlspecialchars($student_name); ?>!</h4>
                        <small class="text-muted">LRN: <span class="lrn"><?php echo htmlspecialchars($lrn); ?></span></small>
                    </div>
                </div>
                <div>
                    <span class="badge bg-<?php echo ($enrollment && $enrollment['enrollment_status'] === 'Approved') ? 'success' : 'warning'; ?> me-3">
                        <i class="fas fa-circle me-1"></i> <?php echo $enrollment ? $enrollment['enrollment_status'] : 'Not Enrolled'; ?>
                    </span>
                    <a href="../../../logout.php" class="btn btn-logout btn-sm"><i class="fas fa-sign-out-alt me-1"></i> Logout</a>
                </div>
            </div>

            <!-- Stats -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="card stats-card border-0 shadow-sm rounded-3">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div><h6 class="mb-1">Overall Average</h6><h2 class="mb-0"><?php echo number_format($average, 2); ?>%</h2></div>
                            <div class="stats-icon bg-primary bg-opacity-10"><i class="fas fa-star text-primary"></i></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card border-0 shadow-sm rounded-3">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div><h6 class="mb-1">Subjects Taken</h6><h2 class="mb-0"><?php echo count($grades); ?></h2></div>
                            <div class="stats-icon bg-success bg-opacity-10"><i class="fas fa-book text-success"></i></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card border-0 shadow-sm rounded-3">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div><h6 class="mb-1">Grade Level</h6><h2 class="mb-0"><?php echo htmlspecialchars($enrollment['grade_level'] ?? 'N/A'); ?></h2></div>
                            <div class="stats-icon bg-warning bg-opacity-10"><i class="fas fa-layer-group text-warning"></i></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card border-0 shadow-sm rounded-3">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div><h6 class="mb-1">Section</h6><h2 class="mb-0"><?php echo htmlspecialchars($enrollment['section_name'] ?? 'N/A'); ?></h2></div>
                            <div class="stats-icon bg-info bg-opacity-10"><i class="fas fa-users text-info"></i></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- AI Analysis -->
            <?php if ($ai_analysis): ?>
            <div class="card shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white border-0 pt-3"><h5 class="mb-0"><i class="fas fa-brain text-primary me-2"></i>AI Performance Analysis</h5></div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge badge-risk bg-<?php echo $ai_analysis['risk_level'] === 'Low' ? 'success' : ($ai_analysis['risk_level'] === 'Medium' ? 'warning' : 'danger'); ?>">
                                    <i class="fas fa-circle me-1"></i> <?php echo $ai_analysis['risk_level']; ?> Risk
                                </span>
                                <div><strong>Performance Score:</strong> <?php echo number_format($ai_analysis['performance_score'] ?? 0, 2); ?>%</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <?php if (!empty($ai_analysis['recommendations'])): ?>
                                <div class="alert alert-info mb-0"><i class="fas fa-lightbulb me-2"></i> <?php echo htmlspecialchars($ai_analysis['recommendations']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- AI Assistant Recommendations (from teacher's chatbot conversations) -->
            <?php if ($chat_recommendations && count($chat_recommendations) > 0): ?>
            <div class="card shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white border-0 pt-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-comment-medical text-primary me-2"></i>Recommendations</h5>
                    <span class="badge bg-primary"><?php echo count($chat_recommendations); ?></span>
                </div>
                <div class="card-body">
                    <?php foreach ($chat_recommendations as $rec): ?>
                        <div class="d-flex align-items-start gap-3 mb-3 pb-3 border-bottom">
                            <div class="rec-icon">
                                <i class="fas fa-robot"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="mb-1" style="white-space: pre-line;"><?php echo htmlspecialchars($rec['message']); ?></div>
                                <small class="text-muted"><?php echo date('M d, Y g:i A', strtotime($rec['created_at'])); ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Grades Table -->
            <div class="card shadow-sm rounded-3">
                <div class="card-header bg-white border-0 pt-3"><h5 class="mb-0"><i class="fas fa-calculator text-primary me-2"></i>My Grades</h5></div>
                <div class="card-body p-0">
                    <?php if ($grades && count($grades) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 grade-table">
                            <thead><tr><th>Subject</th><th>Term</th><th>Written Works</th><th>Performance Tasks</th><th>Quarterly Assessment</th><th>Final Grade</th><th>Remarks</th></tr></thead>
                            <tbody>
                                <?php foreach ($grades as $g): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($g['subject_name']); ?></td>
                                    <td><?php echo $g['term']; ?></td>
                                    <td><?php echo number_format($g['written_work'], 2); ?></td>
                                    <td><?php echo number_format($g['performance_task'], 2); ?></td>
                                    <td><?php echo number_format($g['quarterly_assessment'], 2); ?></td>
                                    <td><strong><?php echo number_format($g['final_grade'], 2); ?></strong></td>
                                    <td><span class="badge bg-<?php echo $g['final_grade'] >= 75 ? 'success' : 'danger'; ?>"><?php echo $g['remarks']; ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-5 text-muted"><i class="fas fa-calculator fa-3x d-block mb-3"></i><h5>No grades recorded yet</h5><p>Check back later for your grades.</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() {
    document.querySelector('.sidebar').classList.toggle('show');
    document.getElementById('sidebarOverlay').classList.toggle('show');
}
document.addEventListener('click', function(e) {
    var sidebar = document.querySelector('.sidebar');
    var overlay = document.getElementById('sidebarOverlay');
    var btn = document.querySelector('.mobile-menu-btn');
    if (!sidebar) return;
    if (!sidebar.contains(e.target) && !(btn && btn.contains(e.target)) && window.innerWidth <= 768) {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
    }
});
window.addEventListener('resize', function() {
    if (window.innerWidth > 768) {
        document.querySelector('.sidebar')?.classList.remove('show');
        document.getElementById('sidebarOverlay')?.classList.remove('show');
    }
});
</script>

<?php
// AI Tutorial Recommender - warning popup + YouTube tutorials for failed subjects
require_once '../../../includes/tutorial_ai.php';
aiMaybeRenderTutorialWarning($grades);
?>
</body>
</html>