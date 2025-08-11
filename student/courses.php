<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra quyền student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../index.php');
    exit();
}

include '../includes/header.php';
require_once '../db.php';

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? 'list';
$message = '';

// Xử lý đăng ký khóa học
if (isset($_GET['enroll']) && is_numeric($_GET['enroll'])) {
    $courseID = $_GET['enroll'];
    
    // Kiểm tra đã đăng ký chưa
    $check_sql = "SELECT enrollmentID FROM enrollment WHERE userID = ? AND courseID = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param('ii', $user_id, $courseID);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $message = 'Bạn đã đăng ký khóa học này rồi!';
    } else {
        $enroll_sql = "INSERT INTO enrollment (userID, courseID, enrollment_date) VALUES (?, ?, CURDATE())";
        $stmt = $conn->prepare($enroll_sql);
        $stmt->bind_param('ii', $user_id, $courseID);
        if ($stmt->execute()) {
            $message = 'Đăng ký khóa học thành công!';
        } else {
            $message = 'Lỗi đăng ký khóa học!';
        }
    }
}

// Xử lý hủy đăng ký
if (isset($_GET['unenroll']) && is_numeric($_GET['unenroll'])) {
    $courseID = $_GET['unenroll'];
    $unenroll_sql = "DELETE FROM enrollment WHERE userID = ? AND courseID = ?";
    $stmt = $conn->prepare($unenroll_sql);
    $stmt->bind_param('ii', $user_id, $courseID);
    if ($stmt->execute()) {
        $message = 'Hủy đăng ký khóa học thành công!';
    } else {
        $message = 'Lỗi hủy đăng ký!';
    }
}

// Lấy danh sách khóa học đã đăng ký
$enrolled_sql = "SELECT c.courseID, c.title, c.description, e.enrollment_date,
    COUNT(DISTINCT q.quizID) as quiz_count,
    COUNT(DISTINCT a.assignmentID) as assignment_count,
    COUNT(DISTINCT at.attemptID) as completed_quizzes,
    COUNT(DISTINCT s.submissionID) as completed_assignments
    FROM enrollment e
    JOIN course c ON e.courseID = c.courseID
    LEFT JOIN quiz q ON c.courseID = q.courseID
    LEFT JOIN assignment a ON c.courseID = a.courseID
    LEFT JOIN attempt at ON q.quizID = at.quizID AND at.userID = e.userID
    LEFT JOIN submission s ON a.assignmentID = s.assignmentID AND s.userID = e.userID
    WHERE e.userID = ?
    GROUP BY c.courseID
    ORDER BY e.enrollment_date DESC";
$stmt = $conn->prepare($enrolled_sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$enrolled_result = $stmt->get_result();

// Lấy danh sách khóa học chưa đăng ký
$available_sql = "SELECT c.courseID, c.title, c.description,
    COUNT(DISTINCT e.userID) as student_count,
    COUNT(DISTINCT q.quizID) as quiz_count,
    COUNT(DISTINCT a.assignmentID) as assignment_count
    FROM course c
    LEFT JOIN enrollment e ON c.courseID = e.courseID
    LEFT JOIN quiz q ON c.courseID = q.courseID
    LEFT JOIN assignment a ON c.courseID = a.courseID
    WHERE c.courseID NOT IN (
        SELECT courseID FROM enrollment WHERE userID = ?
    )
    GROUP BY c.courseID
    ORDER BY c.courseID DESC";
$stmt = $conn->prepare($available_sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$available_result = $stmt->get_result();
?>

<div class="dashboard-container">
    <h2><i class="fas fa-book"></i> Khóa học của tôi</h2>
    
    <?php if ($message): ?>
        <div class="message-box <?php echo strpos($message, 'thành công') !== false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- Khóa học đã đăng ký -->
    <div class="enrolled-courses">
        <h3><i class="fas fa-check-circle"></i> Khóa học đã đăng ký</h3>
        <div class="courses-grid">
            <?php if ($enrolled_result->num_rows > 0): ?>
                <?php while ($course = $enrolled_result->fetch_assoc()): ?>
                    <div class="course-card enrolled">
                        <div class="course-header">
                            <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                            <div class="course-actions">
                                <a href="?unenroll=<?php echo $course['courseID']; ?>" class="btn-unenroll" onclick="return confirm('Bạn có chắc muốn hủy đăng ký khóa học này?')"><i class="fas fa-times"></i></a>
                            </div>
                        </div>
                        <p class="course-description"><?php echo htmlspecialchars($course['description']); ?></p>
                        <div class="course-meta">
                            <span class="enrollment-date"><i class="fas fa-calendar-alt"></i> Đăng ký: <?php echo date('d/m/Y', strtotime($course['enrollment_date'])); ?></span>
                        </div>
                        <div class="course-progress">
                            <div class="progress-item">
                                <span class="progress-icon"><i class="fas fa-clipboard-list"></i></span>
                                <span class="progress-text">Quiz: <?php echo $course['completed_quizzes']; ?>/<?php echo $course['quiz_count']; ?></span>
                            </div>
                            <div class="progress-item">
                                <span class="progress-icon"><i class="fas fa-tasks"></i></span>
                                <span class="progress-text">Assignment: <?php echo $course['completed_assignments']; ?>/<?php echo $course['assignment_count']; ?></span>
                            </div>
                        </div>
                        <div class="course-actions-bottom">
                            <a href="../student/quizzes.php?course_id=<?php echo $course['courseID']; ?>" class="btn-view"><i class="fas fa-clipboard-list"></i> Làm Quiz</a>
                            <a href="../student/assignments.php?course_id=<?php echo $course['courseID']; ?>" class="btn-view"><i class="fas fa-tasks"></i> Làm Assignment</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-courses">
                    <p>Bạn chưa đăng ký khóa học nào. Hãy đăng ký khóa học đầu tiên!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Khóa học có sẵn -->
    <div class="available-courses">
        <h3><i class="fas fa-book"></i> Khóa học có sẵn</h3>
        <div class="courses-grid">
            <?php if ($available_result->num_rows > 0): ?>
                <?php while ($course = $available_result->fetch_assoc()): ?>
                    <div class="course-card available">
                        <div class="course-header">
                            <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                            <div class="course-actions">
                                <a href="?enroll=<?php echo $course['courseID']; ?>" class="btn-enroll"><i class="fas fa-check"></i></a>
                            </div>
                        </div>
                        <p class="course-description"><?php echo htmlspecialchars($course['description']); ?></p>
                        <div class="course-stats">
                            <div class="stat">
                                <span class="stat-icon"><i class="fas fa-users"></i></span>
                                <span class="stat-value"><?php echo $course['student_count']; ?></span>
                                <span class="stat-label">Sinh viên</span>
                            </div>
                            <div class="stat">
                                <span class="stat-icon"><i class="fas fa-clipboard-list"></i></span>
                                <span class="stat-value"><?php echo $course['quiz_count']; ?></span>
                                <span class="stat-label">Quiz</span>
                            </div>
                            <div class="stat">
                                <span class="stat-icon"><i class="fas fa-tasks"></i></span>
                                <span class="stat-value"><?php echo $course['assignment_count']; ?></span>
                                <span class="stat-label">Assignment</span>
                            </div>
                        </div>
                        <div class="course-actions-bottom">
                            <a href="?enroll=<?php echo $course['courseID']; ?>" class="btn-enroll-full"><i class="fas fa-check"></i> Đăng ký khóa học</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-courses">
                    <p>Không có khóa học nào khác để đăng ký.</p>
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

.enrolled-courses, .available-courses {
    margin-bottom: 40px;
}

.enrolled-courses h3, .available-courses h3 {
    color: #1f2937;
    margin-bottom: 20px;
    font-size: 1.5rem;
    font-weight: 600;
}

.courses-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 20px;
}

.course-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
}

.course-card.enrolled {
    border-left: 4px solid #10b981;
}

.course-card.available {
    border-left: 4px solid #6366f1;
}

.course-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 12px;
}

.course-header h3 {
    margin: 0;
    color: #1f2937;
    font-size: 1.25rem;
    font-weight: 600;
}

.course-actions {
    display: flex;
    gap: 8px;
}

.btn-enroll, .btn-unenroll {
    padding: 6px 10px;
    border-radius: 4px;
    text-decoration: none;
    font-size: 0.875rem;
}

.btn-enroll {
    background: #10b981;
    color: white;
}

.btn-unenroll {
    background: #ef4444;
    color: white;
}

.course-description {
    color: #6b7280;
    margin-bottom: 16px;
    line-height: 1.5;
}

.course-meta {
    margin-bottom: 16px;
}

.enrollment-date {
    color: #059669;
    font-size: 0.875rem;
    font-weight: 500;
}

.course-progress {
    margin-bottom: 16px;
    padding: 12px;
    background: #f9fafb;
    border-radius: 8px;
}

.progress-item {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}

.progress-item:last-child {
    margin-bottom: 0;
}

.progress-icon {
    font-size: 1rem;
}

.progress-text {
    color: #374151;
    font-size: 0.875rem;
}

.course-stats {
    display: flex;
    gap: 16px;
    margin-bottom: 16px;
    padding: 12px;
    background: #f9fafb;
    border-radius: 8px;
}

.stat {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
}

.stat-icon {
    font-size: 1.25rem;
    margin-bottom: 4px;
}

.stat-value {
    font-weight: 600;
    color: #1f2937;
    font-size: 1.125rem;
}

.stat-label {
    font-size: 0.75rem;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.course-actions-bottom {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.btn-view {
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

.btn-view:hover {
    background: #e5e7eb;
}

.btn-enroll-full {
    background: #10b981;
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    text-decoration: none;
    text-align: center;
    font-size: 0.875rem;
    font-weight: 500;
    transition: background-color 0.2s;
}

.btn-enroll-full:hover {
    background: #059669;
}

.no-courses {
    grid-column: 1 / -1;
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
    .courses-grid {
        grid-template-columns: 1fr;
    }
    
    .course-stats {
        flex-direction: column;
        gap: 8px;
    }
}
</style>

<?php include '../includes/footer.php'; ?> 