<?php
// modules/students/portal/grades.php
// Student Portal - My Grades (Full View)

session_start();
require_once '../../../config/database.php';

if (!isset($_SESSION['student_id']) || $_SESSION['role'] !== 'Student') {
    header('Location: ../../../student_login.php');
    exit;
}

$student_id = $_SESSION['student_id'];
$student_name = $_SESSION['student_name'];
$lrn = $_SESSION['student_lrn'];

// Get all grades
$grades = getRecords("
    SELECT g.*, sub.subject_name, sub.subject_code
    FROM grades g
    JOIN subjects sub ON g.subject_code = sub.subject_code
    WHERE g.student_id = ?
    ORDER BY g.term, sub.subject_name
", [$student_id]);

// Group grades by term
$terms = ['1st Quarter', '2nd Quarter', '3rd Quarter', '4th Quarter'];
$grades_by_term = [];
foreach ($grades as $g) {
    $grades_by_term[$g['term']][] = $g;
}

// Calculate overall average
$overall_average = 0;
if (count($grades) > 0) {
    $total = 0;
    foreach ($grades as $g) $total += $g['final_grade'];
    $overall_average = $total / count($grades);
}

$passed = 0;
foreach ($grades as $g) { if ($g['final_grade'] >= 75) $passed++; }

// AI Tutorial Recommender - warning popup + YouTube tutorials for failed subjects
require_once '../../../includes/tutorial_ai.php';

$page_title = 'My Grades';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Grades - EGRADEPRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../../../static/css/style.css" rel="stylesheet">
    <style>
        .badge-passed { background: var(--success-tint); color: var(--success); padding: 4px 12px; border-radius: 20px; font-weight: 600; }
        .badge-failed { background: var(--danger-tint); color: var(--danger); padding: 4px 12px; border-radius: 20px; font-weight: 600; }

        @media (max-width: 768px) {
            .sidebar { position: fixed !important; top: 0; left: -300px; width: 280px; height: 100vh; z-index: 1050; transition: left 0.3s ease; overflow-y: auto; padding-top: 20px; box-shadow: 2px 0 20px rgba(0,0,0,0.3); }
            .sidebar.show { left: 0; }
            .mobile-menu-btn { display: inline-block !important; }
            .main-content { padding: 15px !important; margin-left: 0 !important; }
            .topbar { flex-wrap: wrap; gap: 10px; padding: 10px 15px !important; }
            .topbar h4 { font-size: 16px !important; }
            .table { min-width: 500px; font-size: 13px; }
            .table td, .table th { padding: 8px 10px !important; white-space: nowrap; }
        }
        @media (max-width: 576px) {
            .sidebar { width: 260px; left: -280px; }
            .main-content { padding: 10px !important; }
            .topbar { padding: 8px 12px !important; }
            .topbar h4 { font-size: 14px !important; }
            .mobile-menu-btn { padding: 5px 12px; font-size: 16px; }
            .table { font-size: 12px; min-width: 400px; }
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
                <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
                <a href="grades.php" class="nav-link active"><i class="fas fa-calculator"></i> My Grades</a>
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
                    <div>
                        <h4><i class="fas fa-calculator text-primary me-2"></i>My Grades</h4>
                        <small class="text-muted"><?php echo htmlspecialchars($student_name); ?> • LRN: <span class="lrn"><?php echo htmlspecialchars($lrn); ?></span></small>
                    </div>
                </div>
                <a href="dashboard.php" class="btn btn-outline-primary btn-sm"><i class="fas fa-arrow-left me-1"></i> Back</a>
            </div>

            <!-- Summary Stats -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="card stats-card border-0 shadow-sm rounded-3">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1">Overall Average</h6>
                                <h2 class="mb-0 <?php echo $overall_average >= 75 ? 'text-success' : 'text-danger'; ?>"><?php echo number_format($overall_average, 2); ?>%</h2>
                            </div>
                            <div class="stats-icon bg-primary bg-opacity-10"><i class="fas fa-gauge-high text-primary"></i></div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card stats-card border-0 shadow-sm rounded-3">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1">Subjects Taken</h6>
                                <h2 class="mb-0 text-primary"><?php echo count($grades); ?></h2>
                            </div>
                            <div class="stats-icon bg-info bg-opacity-10"><i class="fas fa-book text-info"></i></div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card stats-card border-0 shadow-sm rounded-3">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1">Passed</h6>
                                <h2 class="mb-0 text-success"><?php echo $passed; ?></h2>
                            </div>
                            <div class="stats-icon bg-success bg-opacity-10"><i class="fas fa-check-circle text-success"></i></div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card stats-card border-0 shadow-sm rounded-3">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1">Failed</h6>
                                <h2 class="mb-0 text-danger"><?php echo count($grades) - $passed; ?></h2>
                            </div>
                            <div class="stats-icon bg-danger bg-opacity-10"><i class="fas fa-exclamation-circle text-danger"></i></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grades by Term -->
            <?php if (count($grades) > 0): ?>
            <div class="card shadow-sm rounded-3">
                <div class="card-header bg-white border-0 pt-3"><h5 class="mb-0"><i class="fas fa-table text-primary me-2"></i>Grades Summary</h5></div>
                <div class="card-body">
                    <ul class="nav nav-tabs mb-3" role="tablist">
                        <?php foreach ($terms as $index => $term): ?>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?php echo $index === 0 ? 'active' : ''; ?>" 
                                        data-bs-toggle="tab" data-bs-target="#term-<?php echo $index; ?>" type="button" role="tab">
                                    <?php echo $term; ?>
                                    <?php $term_grades = $grades_by_term[$term] ?? []; ?>
                                    <span class="badge bg-secondary ms-1"><?php echo count($term_grades); ?></span>
                                </button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="tab-content">
                        <?php foreach ($terms as $index => $term): ?>
                            <div class="tab-pane fade <?php echo $index === 0 ? 'show active' : ''; ?>" id="term-<?php echo $index; ?>" role="tabpanel">
                                <?php $term_grades = $grades_by_term[$term] ?? []; ?>
                                <?php if (count($term_grades) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead><tr><th>Subject</th><th>Written Works (30%)</th><th>Performance Tasks (50%)</th><th>Quarterly Assessment (20%)</th><th>Final Grade</th><th>Remarks</th></tr></thead>
                                            <tbody>
                                                <?php foreach ($term_grades as $g): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($g['subject_name']); ?></strong></td>
                                                    <td><?php echo number_format($g['written_work'], 2); ?></td>
                                                    <td><?php echo number_format($g['performance_task'], 2); ?></td>
                                                    <td><?php echo number_format($g['quarterly_assessment'], 2); ?></td>
                                                    <td><strong><?php echo number_format($g['final_grade'], 2); ?></strong></td>
                                                    <td><span class="<?php echo $g['final_grade'] >= 75 ? 'badge-passed' : 'badge-failed'; ?>"><?php echo $g['remarks']; ?></span></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                            <tfoot>
                                                <tr class="table-light">
                                                    <td colspan="4"><strong>Term Average</strong></td>
                                                    <td><strong><?php echo number_format(array_sum(array_column($term_grades, 'final_grade')) / count($term_grades), 2); ?>%</strong></td>
                                                    <td><span class="<?php echo (array_sum(array_column($term_grades, 'final_grade')) / count($term_grades)) >= 75 ? 'badge-passed' : 'badge-failed'; ?>">
                                                        <?php echo (array_sum(array_column($term_grades, 'final_grade')) / count($term_grades)) >= 75 ? 'Passed' : 'Failed'; ?></span></td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4 text-muted"><i class="fas fa-calculator fa-2x d-block mb-2"></i><h6>No grades for <?php echo $term; ?></h6></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="card shadow-sm rounded-3">
                <div class="card-body text-center py-5 text-muted">
                    <i class="fas fa-calculator fa-3x d-block mb-3"></i>
                    <h5>No grades recorded yet</h5>
                    <p>Check back later for your grades.</p>
                </div>
            </div>
            <?php endif; ?>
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

<?php aiMaybeRenderTutorialWarning($grades); ?>
</body>
</html>