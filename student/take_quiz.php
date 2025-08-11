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
$quiz_id = isset($_GET['quiz_id']) ? (int)$_GET['quiz_id'] : 0;

if (!$quiz_id) {
    header('Location: quizzes.php');
    exit();
}

// Kiểm tra quiz có tồn tại và student có quyền làm không
$quiz_check_sql = "SELECT q.quizID, q.title, q.courseID, c.title as course_title 
                   FROM quiz q 
                   JOIN course c ON q.courseID = c.courseID 
                   JOIN enrollment e ON c.courseID = e.courseID 
                   WHERE q.quizID = ? AND e.userID = ?";
$stmt = $conn->prepare($quiz_check_sql);
$stmt->bind_param('ii', $quiz_id, $user_id);
$stmt->execute();
$quiz_result = $stmt->get_result();

if ($quiz_result->num_rows === 0) {
    header('Location: quizzes.php');
    exit();
}

$quiz = $quiz_result->fetch_assoc();

// Xử lý nộp bài quiz
if (isset($_POST['submit_quiz'])) {
    $answers = $_POST['answers'] ?? [];
    $total_questions = 0;
    $correct_answers = 0;
    
    // Lấy đáp án đúng
    $correct_answers_sql = "SELECT questionID, correctAnswer FROM question WHERE quizID = ?";
    $stmt = $conn->prepare($correct_answers_sql);
    $stmt->bind_param('i', $quiz_id);
    $stmt->execute();
    $correct_answers_result = $stmt->get_result();
    
    $correct_answers_data = [];
    while ($row = $correct_answers_result->fetch_assoc()) {
        $correct_answers_data[$row['questionID']] = $row['correctAnswer'];
        $total_questions++;
    }
    
    // Tính điểm
    foreach ($answers as $question_id => $student_answer) {
        if (isset($correct_answers_data[$question_id]) && $student_answer === $correct_answers_data[$question_id]) {
            $correct_answers++;
        }
    }
    
    $score = $total_questions > 0 ? round(($correct_answers / $total_questions) * 100) : 0;
    
    // Lưu kết quả
    $insert_sql = "INSERT INTO attempt (quizID, userID, score, attempt_Date) VALUES (?, ?, ?, CURDATE())";
    $stmt = $conn->prepare($insert_sql);
    $stmt->bind_param('iii', $quiz_id, $user_id, $score);
    
    if ($stmt->execute()) {
        $attempt_id = $conn->insert_id;
        
        // Lưu chi tiết câu trả lời
        foreach ($answers as $question_id => $student_answer) {
            $detail_sql = "INSERT INTO attempt_detail (attemptID, questionID, student_answer, is_correct) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($detail_sql);
            $is_correct = (isset($correct_answers_data[$question_id]) && $student_answer === $correct_answers_data[$question_id]) ? 1 : 0;
            $stmt->bind_param('iisi', $attempt_id, $question_id, $student_answer, $is_correct);
            $stmt->execute();
        }
        
        // Chuyển hướng đến trang kết quả
        header("Location: quiz_results.php?quiz_id=$quiz_id&attempt_id=$attempt_id");
        exit();
    } else {
        $error_message = 'Lỗi lưu kết quả!';
    }
}

// Lấy danh sách câu hỏi
$questions_sql = "SELECT questionID, content, OptionA, OptionB, OptionC, OptionD FROM question WHERE quizID = ? ORDER BY questionID";
$stmt = $conn->prepare($questions_sql);
$stmt->bind_param('i', $quiz_id);
$stmt->execute();
$questions_result = $stmt->get_result();
?>

<div class="dashboard-container">
    <div class="quiz-header">
        <h2>📝 Làm bài: <?php echo htmlspecialchars($quiz['title']); ?></h2>
        <p class="course-info">Khóa học: <?php echo htmlspecialchars($quiz['course_title']); ?></p>
    </div>

    <?php if (isset($error_message)): ?>
        <div class="message-box error">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>

    <?php if ($questions_result->num_rows === 0): ?>
        <div class="empty-state">
            <div class="empty-icon">📝</div>
            <h3>Chưa có câu hỏi</h3>
            <p>Quiz này chưa có câu hỏi nào.</p>
            <a href="quizzes.php" class="btn btn-primary">Quay lại</a>
        </div>
    <?php else: ?>
        <form method="POST" class="quiz-form">
            <div class="quiz-instructions">
                <h3>📋 Hướng dẫn làm bài</h3>
                <ul>
                    <li>Đọc kỹ từng câu hỏi trước khi chọn đáp án</li>
                    <li>Bạn có thể thay đổi đáp án trước khi nộp bài</li>
                    <li>Sau khi nộp bài, bạn sẽ không thể sửa đổi</li>
                    <li>Điểm sẽ được tính dựa trên số câu trả lời đúng</li>
                </ul>
            </div>

            <div class="questions-container">
                <?php 
                $question_number = 1;
                while ($question = $questions_result->fetch_assoc()): 
                ?>
                    <div class="question-card">
                        <div class="question-header">
                            <span class="question-number">Câu <?php echo $question_number; ?></span>
                        </div>
                        
                        <div class="question-text">
                            <?php echo htmlspecialchars($question['content']); ?>
                        </div>
                        
                        <div class="options-container">
                            <div class="option-item">
                                <input type="radio" name="answers[<?php echo $question['questionID']; ?>]" 
                                       id="q<?php echo $question['questionID']; ?>_a" value="A" required>
                                <label for="q<?php echo $question['questionID']; ?>_a">
                                    <span class="option-label">A.</span>
                                    <?php echo htmlspecialchars($question['OptionA']); ?>
                                </label>
                            </div>
                            
                            <div class="option-item">
                                <input type="radio" name="answers[<?php echo $question['questionID']; ?>]" 
                                       id="q<?php echo $question['questionID']; ?>_b" value="B" required>
                                <label for="q<?php echo $question['questionID']; ?>_b">
                                    <span class="option-label">B.</span>
                                    <?php echo htmlspecialchars($question['OptionB']); ?>
                                </label>
                            </div>
                            
                            <div class="option-item">
                                <input type="radio" name="answers[<?php echo $question['questionID']; ?>]" 
                                       id="q<?php echo $question['questionID']; ?>_c" value="C" required>
                                <label for="q<?php echo $question['questionID']; ?>_c">
                                    <span class="option-label">C.</span>
                                    <?php echo htmlspecialchars($question['OptionC']); ?>
                                </label>
                            </div>
                            
                            <div class="option-item">
                                <input type="radio" name="answers[<?php echo $question['questionID']; ?>]" 
                                       id="q<?php echo $question['questionID']; ?>_d" value="D" required>
                                <label for="q<?php echo $question['questionID']; ?>_d">
                                    <span class="option-label">D.</span>
                                    <?php echo htmlspecialchars($question['OptionD']); ?>
                                </label>
                            </div>
                        </div>
                    </div>
                <?php 
                $question_number++;
                endwhile; 
                ?>
            </div>

            <div class="quiz-submit">
                <button type="submit" name="submit_quiz" class="btn btn-primary" onclick="return confirm('Bạn có chắc muốn nộp bài?')">
                    📤 Nộp bài
                </button>
                <a href="quizzes.php" class="btn btn-secondary">❌ Hủy</a>
            </div>
        </form>
    <?php endif; ?>
</div>

<style>
.dashboard-container {
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

.quiz-header {
    text-align: center;
    margin-bottom: 32px;
    padding: 24px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.quiz-header h2 {
    margin: 0 0 8px 0;
    color: #1f2937;
    font-size: 1.75rem;
    font-weight: 600;
}

.course-info {
    margin: 0;
    color: #6b7280;
    font-size: 1rem;
}

.quiz-instructions {
    background: #f0f9ff;
    border: 1px solid #bae6fd;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 24px;
}

.quiz-instructions h3 {
    margin: 0 0 12px 0;
    color: #0369a1;
    font-size: 1.125rem;
    font-weight: 600;
}

.quiz-instructions ul {
    margin: 0;
    padding-left: 20px;
    color: #0369a1;
}

.quiz-instructions li {
    margin-bottom: 4px;
}

.questions-container {
    margin-bottom: 32px;
}

.question-card {
    background: white;
    border-radius: 12px;
    padding: 24px;
    margin-bottom: 20px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
}

.question-header {
    margin-bottom: 16px;
}

.question-number {
    background: #6366f1;
    color: white;
    padding: 6px 12px;
    border-radius: 6px;
    font-weight: 600;
    font-size: 0.875rem;
}

.question-text {
    font-size: 1.125rem;
    font-weight: 500;
    color: #1f2937;
    margin-bottom: 20px;
    line-height: 1.6;
}

.options-container {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.option-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.option-item:hover {
    border-color: #6366f1;
    background: #f8fafc;
}

.option-item input[type="radio"] {
    width: 18px;
    height: 18px;
    accent-color: #6366f1;
}

.option-item label {
    flex: 1;
    cursor: pointer;
    font-size: 1rem;
    color: #374151;
    display: flex;
    align-items: center;
    gap: 8px;
}

.option-label {
    font-weight: 600;
    color: #6366f1;
    min-width: 20px;
}

.quiz-submit {
    text-align: center;
    padding: 24px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    display: flex;
    gap: 16px;
    justify-content: center;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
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

.message-box {
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.message-box.error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

@media (max-width: 768px) {
    .quiz-submit {
        flex-direction: column;
        align-items: stretch;
    }
    
    .option-item {
        padding: 16px;
    }
    
    .option-item label {
        font-size: 0.875rem;
    }
}
</style>

<?php include '../includes/footer.php'; ?> 