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

// Lấy thống kê tổng quan của sinh viên
$stats_sql = "SELECT 
    COUNT(DISTINCT e.courseID) as enrolled_courses,
    COUNT(DISTINCT at.attemptID) as total_quiz_attempts,
    COUNT(DISTINCT s.submissionID) as total_submissions,
    AVG(at.score) as avg_quiz_score,
    AVG(s.score) as avg_assignment_score,
    COUNT(DISTINCT q.quizID) as available_quizzes,
    COUNT(DISTINCT a.assignmentID) as available_assignments
FROM enrollment e
LEFT JOIN quiz q ON e.courseID = q.courseID
LEFT JOIN assignment a ON e.courseID = a.assignmentID
LEFT JOIN attempt at ON q.quizID = at.quizID AND at.userID = e.userID
LEFT JOIN submission s ON a.assignmentID = s.assignmentID AND s.userID = e.userID
WHERE e.userID = ?";
$stmt = $conn->prepare($stats_sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Lấy điểm số theo khóa học
$course_scores_sql = "SELECT c.title,
    COUNT(DISTINCT at.attemptID) as quiz_attempts,
    AVG(at.score) as avg_quiz_score,
    COUNT(DISTINCT s.submissionID) as assignment_submissions,
    AVG(s.score) as avg_assignment_score
FROM enrollment e
JOIN course c ON e.courseID = c.courseID
LEFT JOIN quiz q ON c.courseID = q.courseID
LEFT JOIN assignment a ON c.courseID = a.courseID
LEFT JOIN attempt at ON q.quizID = at.quizID AND at.userID = e.userID
LEFT JOIN submission s ON a.assignmentID = s.assignmentID AND s.userID = e.userID
WHERE e.userID = ?
GROUP BY c.courseID
ORDER BY c.title";
$stmt = $conn->prepare($course_scores_sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$course_scores_result = $stmt->get_result();

// Lấy lịch sử làm quiz gần đây
$recent_quizzes_sql = "SELECT q.title as quiz_title, c.title as course_title, at.score, at.attempt_Date
FROM attempt at
JOIN quiz q ON at.quizID = q.quizID
JOIN course c ON q.courseID = c.courseID
WHERE at.userID = ?
ORDER BY at.attempt_Date DESC
LIMIT 5";
$stmt = $conn->prepare($recent_quizzes_sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$recent_quizzes_result = $stmt->get_result();

// Lấy lịch sử nộp assignment gần đây
$recent_assignments_sql = "SELECT a.title as assignment_title, c.title as course_title, s.score, s.submitted_file
FROM submission s
JOIN assignment a ON s.assignmentID = a.assignmentID
JOIN course c ON a.courseID = c.courseID
WHERE s.userID = ?
ORDER BY s.submissionID DESC
LIMIT 5";
$stmt = $conn->prepare($recent_assignments_sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$recent_assignments_result = $stmt->get_result();

// Tính tỷ lệ hoàn thành
$completion_rate = 0;
if ($stats['available_quizzes'] + $stats['available_assignments'] > 0) {
    $completion_rate = round((($stats['total_quiz_attempts'] + $stats['total_submissions']) / ($stats['available_quizzes'] + $stats['available_assignments'])) * 100, 1);
}
?>

<div class="dashboard-container">
    <h2>📊 Phân tích học tập của tôi</h2>
    
    <!-- Thống kê tổng quan -->
    <div class="stats-overview">
        <h3>📈 Thống kê tổng quan</h3>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['enrolled_courses']; ?></div>
                    <div class="stat-label">Khóa học đã đăng ký</div>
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
                    <div class="stat-label">Bài nộp</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🎯</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $completion_rate; ?>%</div>
                    <div class="stat-label">Tỷ lệ hoàn thành</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Điểm trung bình -->
    <div class="avg-scores">
        <h3>📊 Điểm trung bình</h3>
        <div class="score-cards">
            <div class="score-card">
                <div class="score-icon">📝</div>
                <div class="score-content">
                    <div class="score-value"><?php echo $stats['avg_quiz_score'] ? round($stats['avg_quiz_score'], 1) : '0'; ?></div>
                    <div class="score-label">Điểm Quiz TB</div>
                </div>
            </div>
            <div class="score-card">
                <div class="score-icon">📋</div>
                <div class="score-content">
                    <div class="score-value"><?php echo $stats['avg_assignment_score'] ? round($stats['avg_assignment_score'], 1) : '0'; ?></div>
                    <div class="score-label">Điểm Assignment TB</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Điểm số theo khóa học -->
    <div class="course-scores">
        <h3>📚 Điểm số theo khóa học</h3>
        <div class="scores-table">
            <table>
                <thead>
                    <tr>
                        <th>Khóa học</th>
                        <th>Quiz</th>
                        <th>Điểm Quiz TB</th>
                        <th>Assignment</th>
                        <th>Điểm Assignment TB</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($course_scores_result->num_rows > 0): ?>
                        <?php while ($course = $course_scores_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($course['title']); ?></td>
                                <td><?php echo $course['quiz_attempts']; ?></td>
                                <td><?php echo $course['avg_quiz_score'] ? round($course['avg_quiz_score'], 1) : '0'; ?></td>
                                <td><?php echo $course['assignment_submissions']; ?></td>
                                <td><?php echo $course['avg_assignment_score'] ? round($course['avg_assignment_score'], 1) : '0'; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="no-data">Chưa có dữ liệu điểm số</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Lịch sử gần đây -->
    <div class="recent-activity">
        <h3>🕒 Hoạt động gần đây</h3>
        <div class="activity-grid">
            <div class="activity-section">
                <h4>📝 Quiz gần đây</h4>
                <div class="activity-list">
                    <?php if ($recent_quizzes_result->num_rows > 0): ?>
                        <?php while ($quiz = $recent_quizzes_result->fetch_assoc()): ?>
                            <div class="activity-item">
                                <div class="activity-icon">📝</div>
                                <div class="activity-content">
                                    <div class="activity-title"><?php echo htmlspecialchars($quiz['quiz_title']); ?></div>
                                    <div class="activity-subtitle"><?php echo htmlspecialchars($quiz['course_title']); ?></div>
                                    <div class="activity-meta">
                                        <span class="activity-score">Điểm: <?php echo $quiz['score']; ?></span>
                                        <span class="activity-date"><?php echo date('d/m/Y', strtotime($quiz['attempt_Date'])); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="no-activity">Chưa có hoạt động Quiz</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="activity-section">
                <h4>📋 Assignment gần đây</h4>
                <div class="activity-list">
                    <?php if ($recent_assignments_result->num_rows > 0): ?>
                        <?php while ($assignment = $recent_assignments_result->fetch_assoc()): ?>
                            <div class="activity-item">
                                <div class="activity-icon">📋</div>
                                <div class="activity-content">
                                    <div class="activity-title"><?php echo htmlspecialchars($assignment['assignment_title']); ?></div>
                                    <div class="activity-subtitle"><?php echo htmlspecialchars($assignment['course_title']); ?></div>
                                    <div class="activity-meta">
                                        <span class="activity-score">Điểm: <?php echo $assignment['score']; ?></span>
                                        <span class="activity-file"><?php echo htmlspecialchars($assignment['submitted_file']); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="no-activity">Chưa có hoạt động Assignment</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.dashboard-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.stats-overview, .avg-scores, .course-scores, .recent-activity {
    margin-bottom: 40px;
}

.stats-overview h3, .avg-scores h3, .course-scores h3, .recent-activity h3 {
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

.score-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.score-card {
    background: white;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
    display: flex;
    align-items: center;
    gap: 16px;
}

.score-icon {
    font-size: 2.5rem;
    width: 80px;
    height: 80px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    border-radius: 16px;
    color: white;
}

.score-content {
    flex: 1;
}

.score-value {
    font-size: 2.5rem;
    font-weight: 700;
    color: #1f2937;
    line-height: 1;
}

.score-label {
    color: #6b7280;
    font-size: 1rem;
    margin-top: 8px;
}

.scores-table {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.scores-table table {
    width: 100%;
    border-collapse: collapse;
}

.scores-table th,
.scores-table td {
    padding: 12px 16px;
    text-align: left;
    border-bottom: 1px solid #e5e7eb;
}

.scores-table th {
    background: #f9fafb;
    font-weight: 600;
    color: #374151;
}

.scores-table td {
    color: #1f2937;
}

.activity-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 20px;
}

.activity-section {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.activity-section h4 {
    color: #1f2937;
    margin-bottom: 16px;
    font-size: 1.25rem;
    font-weight: 600;
}

.activity-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.activity-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 12px;
    background: #f9fafb;
    border-radius: 8px;
}

.activity-icon {
    font-size: 1.25rem;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #e5e7eb;
    border-radius: 8px;
}

.activity-content {
    flex: 1;
}

.activity-title {
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 4px;
}

.activity-subtitle {
    color: #6b7280;
    font-size: 0.875rem;
    margin-bottom: 8px;
}

.activity-meta {
    display: flex;
    gap: 16px;
    font-size: 0.75rem;
}

.activity-score {
    color: #059669;
    font-weight: 500;
}

.activity-date, .activity-file {
    color: #6b7280;
}

.no-data, .no-activity {
    text-align: center;
    color: #6b7280;
    font-style: italic;
    padding: 20px;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .score-cards {
        grid-template-columns: 1fr;
    }
    
    .stat-card, .score-card {
        flex-direction: column;
        text-align: center;
    }
    
    .activity-grid {
        grid-template-columns: 1fr;
    }
    
    .activity-meta {
        flex-direction: column;
        gap: 4px;
    }
}
</style>

<?php include '../includes/footer.php'; ?> 