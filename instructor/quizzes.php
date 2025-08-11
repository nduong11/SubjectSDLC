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

$action = $_GET['action'] ?? 'list';
$course_id = $_GET['course_id'] ?? '';
$message = '';

// Xử lý tạo quiz mới
if ($_POST && isset($_POST['create_quiz'])) {
    $title = trim($_POST['title']);
    $courseID = $_POST['course_id'];
    
    if ($title && $courseID) {
        $stmt = $conn->prepare('INSERT INTO quiz (title, courseID) VALUES (?, ?)');
        $stmt->bind_param('si', $title, $courseID);
        if ($stmt->execute()) {
            $quizID = $conn->insert_id;
            $message = 'Tạo quiz thành công!';
            
            // Chuyển đến trang thêm câu hỏi
            header("Location: quiz_questions.php?quiz_id=$quizID");
            exit();
        } else {
            $message = 'Lỗi tạo quiz!';
        }
    } else {
        $message = 'Vui lòng nhập đầy đủ thông tin!';
    }
}

// Xử lý xóa quiz
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $quizID = $_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM quiz WHERE quizID = ?');
    $stmt->bind_param('i', $quizID);
    if ($stmt->execute()) {
        $message = 'Xóa quiz thành công!';
    } else {
        $message = 'Lỗi xóa quiz!';
    }
}

// Lấy danh sách khóa học
$courses_sql = "SELECT courseID, title FROM course ORDER BY title";
$courses_result = $conn->query($courses_sql);

// Lấy danh sách quiz
$where_clause = '';
if ($course_id) {
    $where_clause = "WHERE q.courseID = $course_id";
}

$sql = "SELECT q.quizID, q.title, c.title as course_title, c.courseID,
        COUNT(DISTINCT qu.questionID) as question_count,
        COUNT(DISTINCT a.attemptID) as attempt_count,
        AVG(a.score) as avg_score
        FROM quiz q 
        LEFT JOIN course c ON q.courseID = c.courseID
        LEFT JOIN question qu ON q.quizID = qu.quizID
        LEFT JOIN attempt a ON q.quizID = a.quizID
        $where_clause
        GROUP BY q.quizID
        ORDER BY q.quizID DESC";
$result = $conn->query($sql);
?>

<div class="dashboard-container">
    <h2><i class="fas fa-clipboard-list"></i> Quản lý Quiz</h2>
    
    <?php if ($message): ?>
        <div class="message-box <?php echo strpos($message, 'thành công') !== false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($action === 'create'): ?>
        <!-- Form tạo quiz mới -->
        <div class="form-container">
            <h3>➕ Tạo Quiz mới</h3>
            <form method="POST" class="quiz-form">
                <div class="input-group">
                    <label>Tiêu đề Quiz:</label>
                    <input type="text" name="title" required>
                </div>
                <div class="input-group">
                    <label>Khóa học:</label>
                    <select name="course_id" required>
                        <option value="">Chọn khóa học</option>
                        <?php while ($course = $courses_result->fetch_assoc()): ?>
                            <option value="<?php echo $course['courseID']; ?>" <?php echo $course_id == $course['courseID'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($course['title']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="button-group">
                    <button type="submit" name="create_quiz">Tạo Quiz</button>
                    <a href="?action=list<?php echo $course_id ? "&course_id=$course_id" : ''; ?>" class="btn-secondary">Hủy</a>
                </div>
            </form>
        </div>
    <?php else: ?>
        <!-- Danh sách quiz -->
        <div class="quiz-controls">
            <a href="?action=create<?php echo $course_id ? "&course_id=$course_id" : ''; ?>" class="btn-primary"><i class="fas fa-plus"></i> Tạo Quiz mới</a>
            <?php if ($course_id): ?>
                <a href="?" class="btn-secondary">Xem tất cả Quiz</a>
            <?php endif; ?>
        </div>

        <?php if ($course_id): ?>
            <?php
            $course_sql = "SELECT title FROM course WHERE courseID = ?";
            $stmt = $conn->prepare($course_sql);
            $stmt->bind_param('i', $course_id);
            $stmt->execute();
            $course_result = $stmt->get_result();
            $course = $course_result->fetch_assoc();
            ?>
            <div class="course-filter">
                <h3><i class="fas fa-book"></i> Khóa học: <?php echo htmlspecialchars($course['title']); ?></h3>
            </div>
        <?php endif; ?>

        <div class="quizzes-grid">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="quiz-card">
                        <div class="quiz-header">
                            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                            <div class="quiz-actions">
                                <a href="quiz_questions.php?quiz_id=<?php echo $row['quizID']; ?>" class="btn-edit"><i class="fas fa-edit"></i></a>
                                <a href="quiz_results.php?quiz_id=<?php echo $row['quizID']; ?>" class="btn-view"><i class="fas fa-chart-bar"></i></a>
                                <a href="?delete=<?php echo $row['quizID']; ?>" class="btn-delete" onclick="return confirm('Bạn có chắc muốn xóa quiz này?')"><i class="fas fa-trash"></i></a>
                            </div>
                        </div>
                        <p class="quiz-course"><i class="fas fa-book"></i> <?php echo htmlspecialchars($row['course_title']); ?></p>
                        <div class="quiz-stats">
                            <div class="stat">
                                <span class="stat-icon"><i class="fas fa-question-circle"></i></span>
                                <span class="stat-value"><?php echo $row['question_count']; ?></span>
                                <span class="stat-label">Câu hỏi</span>
                            </div>
                            <div class="stat">
                                <span class="stat-icon"><i class="fas fa-users"></i></span>
                                <span class="stat-value"><?php echo $row['attempt_count']; ?></span>
                                <span class="stat-label">Lần làm</span>
                            </div>
                            <div class="stat">
                                <span class="stat-icon"><i class="fas fa-chart-line"></i></span>
                                <span class="stat-value"><?php echo $row['avg_score'] ? round($row['avg_score'], 1) : '0'; ?></span>
                                <span class="stat-label">Điểm TB</span>
                            </div>
                        </div>
                        <div class="quiz-actions-bottom">
                            <a href="quiz_questions.php?quiz_id=<?php echo $row['quizID']; ?>" class="btn-view"><i class="fas fa-question-circle"></i> Quản lý câu hỏi</a>
                            <a href="quiz_results.php?quiz_id=<?php echo $row['quizID']; ?>" class="btn-view"><i class="fas fa-chart-bar"></i> Xem kết quả</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-quizzes">
                    <p>Chưa có quiz nào. Hãy tạo quiz đầu tiên!</p>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.dashboard-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.quiz-controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    flex-wrap: wrap;
    gap: 10px;
}

.course-filter {
    background: #f3f4f6;
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.course-filter h3 {
    margin: 0;
    color: #374151;
}

.btn-primary {
    background: #6366f1;
    color: white;
    padding: 10px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
}

.btn-secondary {
    background: #6b7280;
    color: white;
    padding: 10px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
}

.quizzes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 20px;
}

.quiz-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
}

.quiz-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 12px;
}

.quiz-header h3 {
    margin: 0;
    color: #1f2937;
    font-size: 1.25rem;
    font-weight: 600;
}

.quiz-actions {
    display: flex;
    gap: 8px;
}

.btn-edit, .btn-delete, .btn-view {
    padding: 6px 10px;
    border-radius: 4px;
    text-decoration: none;
    font-size: 0.875rem;
}

.btn-edit {
    background: #fbbf24;
    color: #92400e;
}

.btn-delete {
    background: #f87171;
    color: #991b1b;
}

.btn-view {
    background: #60a5fa;
    color: #1e40af;
}

.quiz-course {
    color: #6b7280;
    margin-bottom: 16px;
    font-size: 0.875rem;
}

.quiz-stats {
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

.quiz-actions-bottom {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.quiz-actions-bottom .btn-view {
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

.quiz-actions-bottom .btn-view:hover {
    background: #e5e7eb;
}

.no-quizzes {
    grid-column: 1 / -1;
    text-align: center;
    padding: 40px;
    color: #6b7280;
}

.form-container {
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    max-width: 500px;
    margin: 0 auto;
}

.quiz-form .input-group {
    margin-bottom: 16px;
}

.quiz-form label {
    display: block;
    margin-bottom: 4px;
    font-weight: 500;
    color: #374151;
}

.quiz-form input,
.quiz-form select {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 1rem;
    box-sizing: border-box;
}

.button-group {
    display: flex;
    gap: 10px;
    margin-top: 20px;
}

.button-group button {
    background: #6366f1;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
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
    .quizzes-grid {
        grid-template-columns: 1fr;
    }
    
    .quiz-stats {
        flex-direction: column;
        gap: 8px;
    }
}
</style>

<?php include '../includes/footer.php'; ?> 