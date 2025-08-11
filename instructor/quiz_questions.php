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
$action = $_GET['action'] ?? 'list';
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

// Xử lý thêm câu hỏi mới
if ($_POST && isset($_POST['add_question'])) {
    $content = trim($_POST['content']);
    $optionA = trim($_POST['optionA']);
    $optionB = trim($_POST['optionB']);
    $optionC = trim($_POST['optionC']);
    $optionD = trim($_POST['optionD']);
    $correctAnswer = $_POST['correctAnswer'];
    
    if ($content && $optionA && $optionB && $optionC && $optionD && $correctAnswer) {
        $stmt = $conn->prepare('INSERT INTO question (quizID, content, OptionA, OptionB, OptionC, OptionD, correctAnswer) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('issssss', $quiz_id, $content, $optionA, $optionB, $optionC, $optionD, $correctAnswer);
        if ($stmt->execute()) {
            $message = 'Thêm câu hỏi thành công!';
            $action = 'list';
        } else {
            $message = 'Lỗi thêm câu hỏi!';
        }
    } else {
        $message = 'Vui lòng nhập đầy đủ thông tin!';
    }
}

// Xử lý xóa câu hỏi
if (isset($_GET['delete_question']) && is_numeric($_GET['delete_question'])) {
    $questionID = $_GET['delete_question'];
    $stmt = $conn->prepare('DELETE FROM question WHERE questionID = ? AND quizID = ?');
    $stmt->bind_param('ii', $questionID, $quiz_id);
    if ($stmt->execute()) {
        $message = 'Xóa câu hỏi thành công!';
    } else {
        $message = 'Lỗi xóa câu hỏi!';
    }
}

// Lấy danh sách câu hỏi
$questions_sql = "SELECT questionID, content, OptionA, OptionB, OptionC, OptionD, correctAnswer 
                  FROM question 
                  WHERE quizID = ? 
                  ORDER BY questionID";
$stmt = $conn->prepare($questions_sql);
$stmt->bind_param('i', $quiz_id);
$stmt->execute();
$questions_result = $stmt->get_result();
?>

<div class="dashboard-container">
    <div class="quiz-header">
        <h2>❓ Quản lý câu hỏi Quiz</h2>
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

    <?php if ($action === 'add'): ?>
        <!-- Form thêm câu hỏi mới -->
        <div class="form-container">
            <h3>➕ Thêm câu hỏi mới</h3>
            <form method="POST" class="question-form">
                <div class="input-group">
                    <label>Câu hỏi:</label>
                    <textarea name="content" rows="3" required></textarea>
                </div>
                <div class="input-group">
                    <label>Lựa chọn A:</label>
                    <input type="text" name="optionA" required>
                </div>
                <div class="input-group">
                    <label>Lựa chọn B:</label>
                    <input type="text" name="optionB" required>
                </div>
                <div class="input-group">
                    <label>Lựa chọn C:</label>
                    <input type="text" name="optionC" required>
                </div>
                <div class="input-group">
                    <label>Lựa chọn D:</label>
                    <input type="text" name="optionD" required>
                </div>
                <div class="input-group">
                    <label>Đáp án đúng:</label>
                    <select name="correctAnswer" required>
                        <option value="">Chọn đáp án</option>
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
                    </select>
                </div>
                <div class="button-group">
                    <button type="submit" name="add_question">Thêm câu hỏi</button>
                    <a href="?quiz_id=<?php echo $quiz_id; ?>&action=list" class="btn-secondary">Hủy</a>
                </div>
            </form>
        </div>
    <?php else: ?>
        <!-- Danh sách câu hỏi -->
        <div class="questions-controls">
            <a href="?quiz_id=<?php echo $quiz_id; ?>&action=add" class="btn-primary">➕ Thêm câu hỏi mới</a>
            <a href="quizzes.php" class="btn-secondary">← Quay lại Quiz</a>
        </div>

        <div class="questions-list">
            <?php if ($questions_result->num_rows > 0): ?>
                <?php $question_num = 1; ?>
                <?php while ($question = $questions_result->fetch_assoc()): ?>
                    <div class="question-card">
                        <div class="question-header">
                            <h3>Câu <?php echo $question_num; ?></h3>
                            <div class="question-actions">
                                <a href="?quiz_id=<?php echo $quiz_id; ?>&action=edit&question_id=<?php echo $question['questionID']; ?>" class="btn-edit">✏️</a>
                                <a href="?quiz_id=<?php echo $quiz_id; ?>&delete_question=<?php echo $question['questionID']; ?>" class="btn-delete" onclick="return confirm('Bạn có chắc muốn xóa câu hỏi này?')">🗑️</a>
                            </div>
                        </div>
                        <div class="question-content">
                            <p class="question-text"><?php echo htmlspecialchars($question['content']); ?></p>
                            <div class="question-options">
                                <div class="option <?php echo $question['correctAnswer'] === 'A' ? 'correct' : ''; ?>">
                                    <span class="option-label">A.</span>
                                    <span class="option-text"><?php echo htmlspecialchars($question['OptionA']); ?></span>
                                </div>
                                <div class="option <?php echo $question['correctAnswer'] === 'B' ? 'correct' : ''; ?>">
                                    <span class="option-label">B.</span>
                                    <span class="option-text"><?php echo htmlspecialchars($question['OptionB']); ?></span>
                                </div>
                                <div class="option <?php echo $question['correctAnswer'] === 'C' ? 'correct' : ''; ?>">
                                    <span class="option-label">C.</span>
                                    <span class="option-text"><?php echo htmlspecialchars($question['OptionC']); ?></span>
                                </div>
                                <div class="option <?php echo $question['correctAnswer'] === 'D' ? 'correct' : ''; ?>">
                                    <span class="option-label">D.</span>
                                    <span class="option-text"><?php echo htmlspecialchars($question['OptionD']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php $question_num++; ?>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-questions">
                    <p>Chưa có câu hỏi nào. Hãy thêm câu hỏi đầu tiên!</p>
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

.questions-controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    flex-wrap: wrap;
    gap: 10px;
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

.questions-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.question-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
}

.question-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}

.question-header h3 {
    margin: 0;
    color: #1f2937;
    font-size: 1.25rem;
    font-weight: 600;
}

.question-actions {
    display: flex;
    gap: 8px;
}

.btn-edit, .btn-delete {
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

.question-content {
    margin-bottom: 16px;
}

.question-text {
    font-size: 1.1rem;
    color: #1f2937;
    margin-bottom: 16px;
    line-height: 1.5;
}

.question-options {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.option {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    border-radius: 8px;
    background: #f9fafb;
    border: 1px solid #e5e7eb;
}

.option.correct {
    background: #dcfce7;
    border-color: #10b981;
}

.option-label {
    font-weight: 600;
    color: #374151;
    min-width: 20px;
}

.option-text {
    color: #1f2937;
    flex: 1;
}

.no-questions {
    text-align: center;
    padding: 40px;
    color: #6b7280;
}

.form-container {
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    max-width: 600px;
    margin: 0 auto;
}

.question-form .input-group {
    margin-bottom: 16px;
}

.question-form label {
    display: block;
    margin-bottom: 4px;
    font-weight: 500;
    color: #374151;
}

.question-form input,
.question-form select,
.question-form textarea {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 1rem;
    box-sizing: border-box;
}

.question-form textarea {
    resize: vertical;
    min-height: 80px;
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
    .questions-controls {
        flex-direction: column;
        align-items: stretch;
    }
    
    .question-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
}
</style>

<?php include '../includes/footer.php'; ?> 