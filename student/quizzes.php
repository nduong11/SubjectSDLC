<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../index.php');
    exit();
}

require_once dirname(__DIR__) . '/db.php';

$user_id = $_SESSION['user_id'];
$course_filter = isset($_GET['course']) ? (int)$_GET['course'] : 0;

// Handle quiz taking
if (isset($_POST['take_quiz'])) {
    $quiz_id = (int)$_POST['quiz_id'];
    header("Location: take_quiz.php?quiz_id=$quiz_id");
    exit();
}

// Get enrolled courses for filter
$enrolled_courses = [];
try {
    $stmt = $conn->prepare("
        SELECT c.courseID, c.title 
        FROM course c 
        INNER JOIN enrollment e ON c.courseID = e.courseID 
        WHERE e.userID = ?
        ORDER BY c.title
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $enrolled_courses = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $enrolled_courses = [];
}

// Get quizzes
$quizzes = [];
try {
    $where_clause = "q.courseID IN (SELECT courseID FROM enrollment WHERE userID = ?)";
    $params = [$user_id];
    $types = "i";
    
    if ($course_filter > 0) {
        $where_clause .= " AND q.courseID = ?";
        $params[] = $course_filter;
        $types .= "i";
    }
    
    $stmt = $conn->prepare("
        SELECT q.quizID, q.title, q.courseID, c.title as course_title,
               (SELECT COUNT(*) FROM question WHERE quizID = q.quizID) as question_count,
               (SELECT COUNT(*) FROM attempt WHERE quizID = q.quizID AND userID = ?) as attempt_count,
               (SELECT MAX(score) FROM attempt WHERE quizID = q.quizID AND userID = ?) as best_score
        FROM quiz q
        INNER JOIN course c ON q.courseID = c.courseID
        WHERE $where_clause
        ORDER BY c.title, q.title
    ");
    
    $params[] = $user_id;
    $params[] = $user_id;
    $types .= "ii";
    
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $quizzes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $quizzes = [];
}

include '../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>📝 Quản lý Quiz</h1>
        <p>Xem danh sách quiz, làm bài và xem kết quả</p>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label for="course">Lọc theo khóa học:</label>
                <select name="course" id="course" onchange="this.form.submit()">
                    <option value="0">Tất cả khóa học</option>
                    <?php foreach ($enrolled_courses as $course): ?>
                        <option value="<?php echo $course['courseID']; ?>" 
                                <?php echo $course_filter == $course['courseID'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($course['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>

    <!-- Quiz List -->
    <div class="content-section">
        <div class="section-header">
            <h2>📚 Danh sách Quiz</h2>
            <p>Tổng cộng: <?php echo count($quizzes); ?> quiz</p>
        </div>

        <?php if (empty($quizzes)): ?>
            <div class="empty-state">
                <div class="empty-icon">📝</div>
                <h3>Chưa có quiz nào</h3>
                <p>Bạn chưa đăng ký khóa học nào hoặc chưa có quiz trong khóa học đã đăng ký.</p>
                <a href="courses.php" class="btn btn-primary">Đăng ký khóa học</a>
            </div>
        <?php else: ?>
            <div class="quiz-grid">
                <?php foreach ($quizzes as $quiz): ?>
                    <div class="quiz-card">
                        <div class="quiz-header">
                            <h3><?php echo htmlspecialchars($quiz['title']); ?></h3>
                            <span class="course-badge"><?php echo htmlspecialchars($quiz['course_title']); ?></span>
                        </div>
                        
                        <div class="quiz-stats">
                            <div class="stat-item">
                                <span class="stat-label">Câu hỏi:</span>
                                <span class="stat-value"><?php echo $quiz['question_count']; ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Lần làm:</span>
                                <span class="stat-value"><?php echo $quiz['attempt_count']; ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Điểm cao nhất:</span>
                                <span class="stat-value <?php echo $quiz['best_score'] ? 'score-high' : 'score-none'; ?>">
                                    <?php echo $quiz['best_score'] ? $quiz['best_score'] . '/100' : 'Chưa làm'; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="quiz-actions">
                            <?php if ($quiz['question_count'] > 0): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="quiz_id" value="<?php echo $quiz['quizID']; ?>">
                                    <button type="submit" name="take_quiz" class="btn btn-primary">
                                        <?php echo $quiz['attempt_count'] > 0 ? '🔄 Làm lại' : '📝 Làm bài'; ?>
                                    </button>
                                </form>
                                
                                <?php if ($quiz['attempt_count'] > 0): ?>
                                    <a href="quiz_results.php?quiz_id=<?php echo $quiz['quizID']; ?>" class="btn btn-secondary">
                                        📊 Xem kết quả
                                    </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="btn btn-disabled">Chưa có câu hỏi</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.filter-section {
    background: white;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 24px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.filter-form {
    display: flex;
    align-items: center;
    gap: 16px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group label {
    font-weight: 600;
    color: #374151;
    font-size: 0.875rem;
}

.form-group select {
    padding: 8px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 0.875rem;
    min-width: 200px;
}

.quiz-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.quiz-card {
    background: white;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
    transition: all 0.2s ease;
}

.quiz-card:hover {
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    transform: translateY(-2px);
}

.quiz-header {
    margin-bottom: 16px;
}

.quiz-header h3 {
    margin: 0 0 8px 0;
    font-size: 1.25rem;
    font-weight: 600;
    color: #111827;
}

.course-badge {
    display: inline-block;
    background: #e0e7ff;
    color: #3730a3;
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 0.75rem;
    font-weight: 500;
}

.quiz-stats {
    margin-bottom: 20px;
}

.stat-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px solid #f3f4f6;
}

.stat-item:last-child {
    border-bottom: none;
}

.stat-label {
    font-weight: 500;
    color: #6b7280;
    font-size: 0.875rem;
}

.stat-value {
    font-weight: 600;
    color: #111827;
    font-size: 0.875rem;
}

.score-high {
    color: #059669;
}

.score-none {
    color: #6b7280;
    font-style: italic;
}

.quiz-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    font-size: 0.875rem;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-primary {
    background: #3b82f6;
    color: white;
}

.btn-primary:hover {
    background: #2563eb;
}

.btn-secondary {
    background: #f3f4f6;
    color: #374151;
    border: 1px solid #d1d5db;
}

.btn-secondary:hover {
    background: #e5e7eb;
}

.btn-disabled {
    background: #f3f4f6;
    color: #9ca3af;
    cursor: not-allowed;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.empty-icon {
    font-size: 3rem;
    margin-bottom: 16px;
}

.empty-state h3 {
    margin: 0 0 8px 0;
    color: #374151;
    font-size: 1.25rem;
}

.empty-state p {
    margin: 0 0 24px 0;
    color: #6b7280;
    font-size: 0.875rem;
}
</style>

<?php include '../includes/footer.php'; ?>
