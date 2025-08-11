<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra quyền instructor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'instructor') {
    header('Location: ../index.php');
    exit();
}

include '../includes/header.php';
require_once '../db.php';

$course_id = $_GET['id'] ?? '';
$message = '';

if (!$course_id) {
    header('Location: courses.php');
    exit();
}

// Lấy thông tin khóa học
$course_sql = "SELECT title, description FROM course WHERE courseID = ?";
$stmt = $conn->prepare($course_sql);
$stmt->bind_param('i', $course_id);
$stmt->execute();
$course_info = $stmt->get_result()->fetch_assoc();

if (!$course_info) {
    header('Location: courses.php');
    exit();
}

// Lấy thống kê sinh viên
$stats_sql = "SELECT 
    COUNT(DISTINCT e.userID) as total_students,
    COUNT(DISTINCT at.attemptID) as total_quiz_attempts,
    COUNT(DISTINCT s.submissionID) as total_submissions,
    AVG(at.score) as avg_quiz_score,
    AVG(s.score) as avg_assignment_score
    FROM enrollment e
    LEFT JOIN attempt at ON e.userID = at.userID
    LEFT JOIN submission s ON e.userID = s.userID
    WHERE e.courseID = ?";
$stmt = $conn->prepare($stats_sql);
$stmt->bind_param('i', $course_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Lấy danh sách sinh viên đăng ký
$students_sql = "SELECT e.enrollment_date, e.userID,
                 u.name as student_name, u.email as student_email,
                 COUNT(DISTINCT at.attemptID) as quiz_attempts,
                 COUNT(DISTINCT s.submissionID) as assignment_submissions,
                 AVG(at.score) as avg_quiz_score,
                 AVG(s.score) as avg_assignment_score
                 FROM enrollment e
                 JOIN user u ON e.userID = u.userID
                 LEFT JOIN attempt at ON e.userID = at.userID
                 LEFT JOIN submission s ON e.userID = s.userID
                 WHERE e.courseID = ?
                 GROUP BY e.userID
                 ORDER BY e.enrollment_date DESC";
$stmt = $conn->prepare($students_sql);
$stmt->bind_param('i', $course_id);
$stmt->execute();
$students_result = $stmt->get_result();
?>

<div class="dashboard-container">
    <div class="course-header">
        <h2>👥 Sinh viên đăng ký khóa học</h2>
        <div class="course-info">
            <p><strong>Khóa học:</strong> <?php echo htmlspecialchars($course_info['title']); ?></p>
            <p><strong>Mô tả:</strong> <?php echo htmlspecialchars($course_info['description']); ?></p>
        </div>
    </div>
    
    <?php if ($message): ?>
        <div class="message-box <?php echo strpos($message, 'thành công') !== false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- Thống kê tổng quan -->
    <div class="stats-overview">
        <h3>📈 Thống kê tổng quan</h3>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['total_students']; ?></div>
                    <div class="stat-label">Sinh viên đăng ký</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['total_quiz_attempts']; ?></div>
                    <div class="stat-label">Lần làm Quiz</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['total_submissions']; ?></div>
                    <div class="stat-label">Bài nộp Assignment</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['avg_quiz_score'] ? round($stats['avg_quiz_score'], 1) : '0'; ?></div>
                    <div class="stat-label">Điểm Quiz TB</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['avg_assignment_score'] ? round($stats['avg_assignment_score'], 1) : '0'; ?></div>
                    <div class="stat-label">Điểm Assignment TB</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Danh sách sinh viên -->
    <div class="students-section">
        <h3>📋 Danh sách sinh viên</h3>
        <div class="students-controls">
            <a href="courses.php" class="btn-secondary">← Quay lại Khóa học</a>
        </div>

        <div class="students-list">
            <?php if ($students_result->num_rows > 0): ?>
                <?php while ($student = $students_result->fetch_assoc()): ?>
                    <div class="student-card">
                        <div class="student-header">
                            <div class="student-info">
                                <h4><?php echo htmlspecialchars($student['student_name']); ?></h4>
                                <p class="student-email"><?php echo htmlspecialchars($student['student_email']); ?></p>
                                <p class="enrollment-date">📅 Đăng ký: <?php echo date('d/m/Y', strtotime($student['enrollment_date'])); ?></p>
                            </div>
                            <div class="student-actions">
                                <a href="../admin/users.php?filter=student&search=<?php echo urlencode($student['student_email']); ?>" class="btn-view">👁️</a>
                            </div>
                        </div>
                        
                        <div class="student-stats">
                            <div class="stat-item">
                                <span class="stat-icon">📝</span>
                                <span class="stat-label">Quiz:</span>
                                <span class="stat-value"><?php echo $student['quiz_attempts']; ?> lần</span>
                                <span class="stat-score">(<?php echo $student['avg_quiz_score'] ? round($student['avg_quiz_score'], 1) : '0'; ?> điểm TB)</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-icon">📋</span>
                                <span class="stat-label">Assignment:</span>
                                <span class="stat-value"><?php echo $student['assignment_submissions']; ?> bài</span>
                                <span class="stat-score">(<?php echo $student['avg_assignment_score'] ? round($student['avg_assignment_score'], 1) : '0'; ?> điểm TB)</span>
                            </div>
                        </div>
                        
                        <div class="student-actions-bottom">
                            <a href="student_progress.php?course_id=<?php echo $course_id; ?>&student_id=<?php echo $student['userID']; ?>" class="btn-view">📊 Xem tiến độ</a>
                            <a href="quizzes.php?course_id=<?php echo $course_id; ?>" class="btn-view">📝 Xem Quiz</a>
                            <a href="assignments.php?course_id=<?php echo $course_id; ?>" class="btn-view">📋 Xem Assignment</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-students">
                    <p>Chưa có sinh viên nào đăng ký khóa học này</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.dashboard-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.course-header {
    margin-bottom: 30px;
}

.course-header h2 {
    color: #1f2937;
    margin-bottom: 10px;
}

.course-info {
    background: #f3f4f6;
    padding: 16px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.course-info p {
    margin: 5px 0;
    color: #374151;
}

.stats-overview {
    margin-bottom: 40px;
}

.stats-overview h3 {
    color: #1f2937;
    margin-bottom: 20px;
    font-size: 1.5rem;
    font-weight: 600;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.stat-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
    display: flex;
    align-items: center;
    gap: 16px;
}

.stat-icon {
    font-size: 2rem;
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f3f4f6;
    border-radius: 12px;
}

.stat-content {
    flex: 1;
}

.stat-value {
    font-size: 2rem;
    font-weight: 700;
    color: #1f2937;
    line-height: 1;
}

.stat-label {
    color: #6b7280;
    font-size: 0.875rem;
    margin-top: 4px;
}

.students-section {
    margin-bottom: 40px;
}

.students-section h3 {
    color: #1f2937;
    margin-bottom: 20px;
    font-size: 1.5rem;
    font-weight: 600;
}

.students-controls {
    margin-bottom: 20px;
}

.btn-secondary {
    background: #6b7280;
    color: white;
    padding: 10px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
}

.students-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.student-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
}

.student-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 16px;
    flex-wrap: wrap;
    gap: 10px;
}

.student-info h4 {
    margin: 0 0 4px 0;
    color: #1f2937;
    font-size: 1.125rem;
    font-weight: 600;
}

.student-email {
    margin: 0 0 4px 0;
    color: #6b7280;
    font-size: 0.875rem;
}

.enrollment-date {
    margin: 0;
    color: #059669;
    font-size: 0.875rem;
    font-weight: 500;
}

.student-actions {
    display: flex;
    gap: 8px;
}

.btn-view {
    background: #60a5fa;
    color: #1e40af;
    padding: 6px 10px;
    border-radius: 4px;
    text-decoration: none;
    font-size: 0.875rem;
}

.student-stats {
    margin-bottom: 16px;
    padding: 12px;
    background: #f9fafb;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}

.stat-item:last-child {
    margin-bottom: 0;
}

.stat-item .stat-icon {
    font-size: 1rem;
    width: auto;
    height: auto;
    background: none;
}

.stat-item .stat-label {
    font-weight: 500;
    color: #374151;
    margin: 0;
    font-size: 0.875rem;
}

.stat-item .stat-value {
    font-weight: 600;
    color: #1f2937;
    margin: 0;
    font-size: 0.875rem;
}

.stat-item .stat-score {
    color: #6b7280;
    font-size: 0.75rem;
    margin: 0;
}

.student-actions-bottom {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.student-actions-bottom .btn-view {
    background: #f3f4f6;
    color: #374151;
    padding: 8px 12px;
    border-radius: 6px;
    text-decoration: none;
    text-align: center;
    font-size: 0.875rem;
    font-weight: 500;
    transition: background-color 0.2s;
}

.student-actions-bottom .btn-view:hover {
    background: #e5e7eb;
}

.no-students {
    text-align: center;
    padding: 40px;
    color: #6b7280;
}

.message-box {
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.message-box.success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
}

.message-box.error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .stat-card {
        flex-direction: column;
        text-align: center;
    }
    
    .student-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .student-actions {
        align-self: flex-end;
    }
    
    .student-actions-bottom {
        flex-direction: column;
    }
}
</style>

<?php include '../includes/footer.php'; ?> 