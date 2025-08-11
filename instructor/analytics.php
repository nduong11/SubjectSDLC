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

// Lấy thống kê tổng quan
$stats_sql = "SELECT 
    COUNT(DISTINCT c.courseID) as total_courses,
    COUNT(DISTINCT e.userID) as total_students,
    COUNT(DISTINCT q.quizID) as total_quizzes,
    COUNT(DISTINCT a.assignmentID) as total_assignments,
    COUNT(DISTINCT at.attemptID) as total_attempts,
    COUNT(DISTINCT s.submissionID) as total_submissions,
    AVG(at.score) as avg_quiz_score,
    AVG(s.score) as avg_assignment_score
FROM course c
LEFT JOIN enrollment e ON c.courseID = e.courseID
LEFT JOIN quiz q ON c.courseID = q.courseID
LEFT JOIN assignment a ON c.courseID = a.courseID
LEFT JOIN attempt at ON q.quizID = at.quizID
LEFT JOIN submission s ON a.assignmentID = s.assignmentID";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Lấy top khóa học theo số sinh viên
$top_courses_sql = "SELECT c.title, COUNT(DISTINCT e.userID) as student_count
FROM course c
LEFT JOIN enrollment e ON c.courseID = e.courseID
GROUP BY c.courseID
ORDER BY student_count DESC
LIMIT 5";
$top_courses_result = $conn->query($top_courses_sql);

// Lấy thống kê quiz theo khóa học
$quiz_stats_sql = "SELECT c.title, 
    COUNT(DISTINCT q.quizID) as quiz_count,
    COUNT(DISTINCT at.attemptID) as attempt_count,
    AVG(at.score) as avg_score
FROM course c
LEFT JOIN quiz q ON c.courseID = q.courseID
LEFT JOIN attempt at ON q.quizID = at.quizID
GROUP BY c.courseID
HAVING quiz_count > 0
ORDER BY avg_score DESC";
$quiz_stats_result = $conn->query($quiz_stats_sql);

// Lấy thống kê assignment theo khóa học
$assignment_stats_sql = "SELECT c.title,
    COUNT(DISTINCT a.assignmentID) as assignment_count,
    COUNT(DISTINCT s.submissionID) as submission_count,
    AVG(s.score) as avg_score
FROM course c
LEFT JOIN assignment a ON c.courseID = a.courseID
LEFT JOIN submission s ON a.assignmentID = s.assignmentID
GROUP BY c.courseID
HAVING assignment_count > 0
ORDER BY avg_score DESC";
$assignment_stats_result = $conn->query($assignment_stats_sql);
?>

<div class="dashboard-container">
    <h2>📊 Phân tích & Báo cáo</h2>
    
    <!-- Thống kê tổng quan -->
    <div class="stats-overview">
        <h3>📈 Thống kê tổng quan</h3>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['total_courses']; ?></div>
                    <div class="stat-label">Khóa học</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['total_students']; ?></div>
                    <div class="stat-label">Sinh viên</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['total_quizzes']; ?></div>
                    <div class="stat-label">Quiz</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['total_assignments']; ?></div>
                    <div class="stat-label">Assignment</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🎯</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['total_attempts']; ?></div>
                    <div class="stat-label">Lần làm Quiz</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📄</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['total_submissions']; ?></div>
                    <div class="stat-label">Bài nộp</div>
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

    <!-- Top khóa học -->
    <div class="top-courses">
        <h3>🏆 Top khóa học theo số sinh viên</h3>
        <div class="courses-list">
            <?php if ($top_courses_result->num_rows > 0): ?>
                <?php $rank = 1; ?>
                <?php while ($course = $top_courses_result->fetch_assoc()): ?>
                    <div class="course-item">
                        <div class="course-rank">#<?php echo $rank; ?></div>
                        <div class="course-info">
                            <div class="course-title"><?php echo htmlspecialchars($course['title']); ?></div>
                            <div class="course-students"><?php echo $course['student_count']; ?> sinh viên</div>
                        </div>
                    </div>
                    <?php $rank++; ?>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-data">Chưa có dữ liệu</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Thống kê Quiz theo khóa học -->
    <div class="quiz-analytics">
        <h3>📝 Phân tích Quiz theo khóa học</h3>
        <div class="analytics-table">
            <table>
                <thead>
                    <tr>
                        <th>Khóa học</th>
                        <th>Số Quiz</th>
                        <th>Lần làm</th>
                        <th>Điểm TB</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($quiz_stats_result->num_rows > 0): ?>
                        <?php while ($quiz = $quiz_stats_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($quiz['title']); ?></td>
                                <td><?php echo $quiz['quiz_count']; ?></td>
                                <td><?php echo $quiz['attempt_count']; ?></td>
                                <td><?php echo $quiz['avg_score'] ? round($quiz['avg_score'], 1) : '0'; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="no-data">Chưa có dữ liệu Quiz</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Thống kê Assignment theo khóa học -->
    <div class="assignment-analytics">
        <h3>📋 Phân tích Assignment theo khóa học</h3>
        <div class="analytics-table">
            <table>
                <thead>
                    <tr>
                        <th>Khóa học</th>
                        <th>Số Assignment</th>
                        <th>Bài nộp</th>
                        <th>Điểm TB</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($assignment_stats_result->num_rows > 0): ?>
                        <?php while ($assignment = $assignment_stats_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($assignment['title']); ?></td>
                                <td><?php echo $assignment['assignment_count']; ?></td>
                                <td><?php echo $assignment['submission_count']; ?></td>
                                <td><?php echo $assignment['avg_score'] ? round($assignment['avg_score'], 1) : '0'; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="no-data">Chưa có dữ liệu Assignment</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.dashboard-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.stats-overview, .avg-scores, .top-courses, .quiz-analytics, .assignment-analytics {
    margin-bottom: 40px;
}

.stats-overview h3, .avg-scores h3, .top-courses h3, .quiz-analytics h3, .assignment-analytics h3 {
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

.courses-list {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.course-item {
    display: flex;
    align-items: center;
    padding: 16px 20px;
    border-bottom: 1px solid #e5e7eb;
}

.course-item:last-child {
    border-bottom: none;
}

.course-rank {
    background: #6366f1;
    color: white;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    margin-right: 16px;
}

.course-info {
    flex: 1;
}

.course-title {
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 4px;
}

.course-students {
    color: #6b7280;
    font-size: 0.875rem;
}

.analytics-table {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.analytics-table table {
    width: 100%;
    border-collapse: collapse;
}

.analytics-table th,
.analytics-table td {
    padding: 12px 16px;
    text-align: left;
    border-bottom: 1px solid #e5e7eb;
}

.analytics-table th {
    background: #f9fafb;
    font-weight: 600;
    color: #374151;
}

.analytics-table td {
    color: #1f2937;
}

.no-data {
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
    
    .course-item {
        flex-direction: column;
        text-align: center;
        gap: 12px;
    }
    
    .course-rank {
        margin-right: 0;
    }
}
</style>

<?php include '../includes/footer.php'; ?> 