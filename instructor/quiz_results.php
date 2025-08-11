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

$quiz_id = $_GET['quiz_id'] ?? '';
$message = '';

if (!$quiz_id) {
    header('Location: quizzes.php');
    exit();
}

// Lấy thông tin quiz
$quiz_sql = "SELECT q.title as quiz_title, c.title as course_title 
              FROM quiz q 
              JOIN course c ON q.courseID = c.courseID 
              WHERE q.quizID = ?";
$stmt = $conn->prepare($quiz_sql);
$stmt->bind_param('i', $quiz_id);
$stmt->execute();
$quiz_info = $stmt->get_result()->fetch_assoc();

if (!$quiz_info) {
    header('Location: quizzes.php');
    exit();
}

// Lấy thống kê quiz
$stats_sql = "SELECT 
    COUNT(DISTINCT at.attemptID) as total_attempts,
    COUNT(DISTINCT at.userID) as unique_students,
    AVG(at.score) as avg_score,
    MAX(at.score) as max_score,
    MIN(at.score) as min_score
    FROM attempt at 
    WHERE at.quizID = ?";
$stmt = $conn->prepare($stats_sql);
$stmt->bind_param('i', $quiz_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Lấy danh sách kết quả của sinh viên
$results_sql = "SELECT at.attemptID, at.score, at.attempt_Date, 
                u.name as student_name, u.email as student_email
                FROM attempt at
                JOIN user u ON at.userID = u.userID
                WHERE at.quizID = ?
                ORDER BY at.attempt_Date DESC";
$stmt = $conn->prepare($results_sql);
$stmt->bind_param('i', $quiz_id);
$stmt->execute();
$results_result = $stmt->get_result();
?>

<div class="dashboard-container">
    <div class="quiz-header">
        <h2>📊 Kết quả Quiz</h2>
        <div class="quiz-info">
            <p><strong>Quiz:</strong> <?php echo htmlspecialchars($quiz_info['quiz_title']); ?></p>
            <p><strong>Khóa học:</strong> <?php echo htmlspecialchars($quiz_info['course_title']); ?></p>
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
                    <div class="stat-value"><?php echo $stats['unique_students']; ?></div>
                    <div class="stat-label">Sinh viên tham gia</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['total_attempts']; ?></div>
                    <div class="stat-label">Lần làm bài</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['avg_score'] ? round($stats['avg_score'], 1) : '0'; ?></div>
                    <div class="stat-label">Điểm trung bình</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🏆</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['max_score'] ?: '0'; ?></div>
                    <div class="stat-label">Điểm cao nhất</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Danh sách kết quả -->
    <div class="results-section">
        <h3>📋 Danh sách kết quả</h3>
        <div class="results-controls">
            <a href="quizzes.php" class="btn-secondary">← Quay lại Quiz</a>
        </div>

        <div class="results-table">
            <table>
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Sinh viên</th>
                        <th>Email</th>
                        <th>Điểm</th>
                        <th>Ngày làm</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($results_result->num_rows > 0): ?>
                        <?php $stt = 1; ?>
                        <?php while ($result = $results_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $stt; ?></td>
                                <td><?php echo htmlspecialchars($result['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($result['student_email']); ?></td>
                                <td>
                                    <span class="score-badge <?php echo $result['score'] >= 8 ? 'excellent' : ($result['score'] >= 6 ? 'good' : 'poor'); ?>">
                                        <?php echo $result['score']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($result['attempt_Date'])); ?></td>
                                <td>
                                    <a href="quiz_detail.php?attempt_id=<?php echo $result['attemptID']; ?>" class="btn-view">👁️</a>
                                </td>
                            </tr>
                            <?php $stt++; ?>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="no-data">Chưa có sinh viên nào làm bài</td>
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

.quiz-header {
    margin-bottom: 30px;
}

.quiz-header h2 {
    color: #1f2937;
    margin-bottom: 10px;
}

.quiz-info {
    background: #f3f4f6;
    padding: 16px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.quiz-info p {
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

.results-section {
    margin-bottom: 40px;
}

.results-section h3 {
    color: #1f2937;
    margin-bottom: 20px;
    font-size: 1.5rem;
    font-weight: 600;
}

.results-controls {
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

.results-table {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.results-table table {
    width: 100%;
    border-collapse: collapse;
}

.results-table th,
.results-table td {
    padding: 12px 16px;
    text-align: left;
    border-bottom: 1px solid #e5e7eb;
}

.results-table th {
    background: #f9fafb;
    font-weight: 600;
    color: #374151;
}

.results-table td {
    color: #1f2937;
}

.score-badge {
    padding: 4px 8px;
    border-radius: 6px;
    font-weight: 600;
    font-size: 0.875rem;
}

.score-badge.excellent {
    background: #dcfce7;
    color: #166534;
}

.score-badge.good {
    background: #fef3c7;
    color: #92400e;
}

.score-badge.poor {
    background: #fee2e2;
    color: #991b1b;
}

.btn-view {
    background: #60a5fa;
    color: #1e40af;
    padding: 6px 10px;
    border-radius: 4px;
    text-decoration: none;
    font-size: 0.875rem;
}

.no-data {
    text-align: center;
    color: #6b7280;
    font-style: italic;
    padding: 20px;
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
    
    .results-table {
        overflow-x: auto;
    }
    
    .results-table table {
        min-width: 600px;
    }
}
</style>

<?php include '../includes/footer.php'; ?> 