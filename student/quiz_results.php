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
$attempt_id = isset($_GET['attempt_id']) ? (int)$_GET['attempt_id'] : 0;

if (!$quiz_id) {
    header('Location: quizzes.php');
    exit();
}

// Lấy thông tin quiz và attempt
$quiz_info_sql = "SELECT q.quizID, q.title, c.title as course_title, at.attemptID, at.score, at.attempt_Date
                   FROM quiz q 
                   JOIN course c ON q.courseID = c.courseID 
                   JOIN attempt at ON q.quizID = at.quizID
                   WHERE q.quizID = ? AND at.attemptID = ? AND at.userID = ?";
$stmt = $conn->prepare($quiz_info_sql);
$stmt->bind_param('iii', $quiz_id, $attempt_id, $user_id);
$stmt->execute();
$quiz_info_result = $stmt->get_result();

if ($quiz_info_result->num_rows === 0) {
    header('Location: quizzes.php');
    exit();
}

$quiz_info = $quiz_info_result->fetch_assoc();

// Lấy chi tiết câu trả lời
$answers_sql = "SELECT q.content, q.OptionA, q.OptionB, q.OptionC, q.OptionD, q.correctAnswer,
                        ad.student_answer, ad.is_correct
                 FROM question q
                 LEFT JOIN attempt_detail ad ON q.questionID = ad.questionID AND ad.attemptID = ?
                 WHERE q.quizID = ?
                 ORDER BY q.questionID";
$stmt = $conn->prepare($answers_sql);
$stmt->bind_param('ii', $attempt_id, $quiz_id);
$stmt->execute();
$answers_result = $stmt->get_result();

// Tính thống kê
$total_questions = 0;
$correct_answers = 0;
$answers_data = [];

while ($answer = $answers_result->fetch_assoc()) {
    $answers_data[] = $answer;
    $total_questions++;
    if ($answer['is_correct']) {
        $correct_answers++;
    }
}

$percentage = $total_questions > 0 ? round(($correct_answers / $total_questions) * 100) : 0;
?>

<div class="dashboard-container">
    <div class="results-header">
        <h2>📊 Kết quả Quiz</h2>
        <div class="quiz-info">
            <h3><?php echo htmlspecialchars($quiz_info['title']); ?></h3>
            <p class="course-info">Khóa học: <?php echo htmlspecialchars($quiz_info['course_title']); ?></p>
            <p class="attempt-info">Lần làm: <?php echo date('d/m/Y H:i', strtotime($quiz_info['attempt_Date'])); ?></p>
        </div>
    </div>

    <!-- Thống kê tổng quan -->
    <div class="results-summary">
        <div class="summary-grid">
            <div class="summary-item">
                <div class="summary-icon">📝</div>
                <div class="summary-content">
                    <div class="summary-value"><?php echo $total_questions; ?></div>
                    <div class="summary-label">Tổng câu hỏi</div>
                </div>
            </div>
            <div class="summary-item">
                <div class="summary-icon">✅</div>
                <div class="summary-content">
                    <div class="summary-value"><?php echo $correct_answers; ?></div>
                    <div class="summary-label">Câu đúng</div>
                </div>
            </div>
            <div class="summary-item">
                <div class="summary-icon">❌</div>
                <div class="summary-content">
                    <div class="summary-value"><?php echo $total_questions - $correct_answers; ?></div>
                    <div class="summary-label">Câu sai</div>
                </div>
            </div>
            <div class="summary-item">
                <div class="summary-icon">🎯</div>
                <div class="summary-content">
                    <div class="summary-value"><?php echo $percentage; ?>%</div>
                    <div class="summary-label">Tỷ lệ đúng</div>
                </div>
            </div>
        </div>
        
        <div class="score-display">
            <div class="score-circle <?php echo $percentage >= 80 ? 'excellent' : ($percentage >= 60 ? 'good' : 'poor'); ?>">
                <div class="score-value"><?php echo $quiz_info['score']; ?></div>
                <div class="score-label">/100</div>
            </div>
        </div>
    </div>

    <!-- Chi tiết từng câu hỏi -->
    <div class="questions-review">
        <h3>📋 Chi tiết từng câu hỏi</h3>
        <div class="questions-list">
            <?php 
            $question_number = 1;
            foreach ($answers_data as $answer): 
            ?>
                <div class="question-review <?php echo $answer['is_correct'] ? 'correct' : 'incorrect'; ?>">
                    <div class="question-header">
                        <span class="question-number">Câu <?php echo $question_number; ?></span>
                        <span class="question-status <?php echo $answer['is_correct'] ? 'correct' : 'incorrect'; ?>">
                            <?php echo $answer['is_correct'] ? '✅ Đúng' : '❌ Sai'; ?>
                        </span>
                    </div>
                    
                    <div class="question-text">
                        <?php echo htmlspecialchars($answer['content']); ?>
                    </div>
                    
                    <div class="options-review">
                        <div class="option-review <?php echo $answer['correctAnswer'] === 'A' ? 'correct-answer' : ''; ?>">
                            <span class="option-label">A.</span>
                            <span class="option-text"><?php echo htmlspecialchars($answer['OptionA']); ?></span>
                            <?php if ($answer['correctAnswer'] === 'A'): ?>
                                <span class="correct-badge">✓ Đáp án đúng</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="option-review <?php echo $answer['correctAnswer'] === 'B' ? 'correct-answer' : ''; ?>">
                            <span class="option-label">B.</span>
                            <span class="option-text"><?php echo htmlspecialchars($answer['OptionB']); ?></span>
                            <?php if ($answer['correctAnswer'] === 'B'): ?>
                                <span class="correct-badge">✓ Đáp án đúng</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="option-review <?php echo $answer['correctAnswer'] === 'C' ? 'correct-answer' : ''; ?>">
                            <span class="option-label">C.</span>
                            <span class="option-text"><?php echo htmlspecialchars($answer['OptionC']); ?></span>
                            <?php if ($answer['correctAnswer'] === 'C'): ?>
                                <span class="correct-badge">✓ Đáp án đúng</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="option-review <?php echo $answer['correctAnswer'] === 'D' ? 'correct-answer' : ''; ?>">
                            <span class="option-label">D.</span>
                            <span class="option-text"><?php echo htmlspecialchars($answer['OptionD']); ?></span>
                            <?php if ($answer['correctAnswer'] === 'D'): ?>
                                <span class="correct-badge">✓ Đáp án đúng</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="student-answer">
                        <span class="answer-label">Đáp án của bạn:</span>
                        <span class="answer-value <?php echo $answer['is_correct'] ? 'correct' : 'incorrect'; ?>">
                            <?php echo $answer['student_answer']; ?>
                        </span>
                    </div>
                </div>
            <?php 
            $question_number++;
            endforeach; 
            ?>
        </div>
    </div>

    <!-- Actions -->
    <div class="results-actions">
        <a href="quizzes.php" class="btn btn-primary">📝 Làm Quiz khác</a>
        <a href="analytics.php" class="btn btn-secondary">📊 Xem thống kê</a>
    </div>
</div>

<style>
.dashboard-container {
    max-width: 900px;
    margin: 0 auto;
    padding: 20px;
}

.results-header {
    text-align: center;
    margin-bottom: 32px;
    padding: 24px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.results-header h2 {
    margin: 0 0 16px 0;
    color: #1f2937;
    font-size: 1.75rem;
    font-weight: 600;
}

.quiz-info h3 {
    margin: 0 0 8px 0;
    color: #1f2937;
    font-size: 1.25rem;
    font-weight: 600;
}

.course-info, .attempt-info {
    margin: 4px 0;
    color: #6b7280;
    font-size: 0.875rem;
}

.results-summary {
    background: white;
    border-radius: 12px;
    padding: 24px;
    margin-bottom: 32px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    display: flex;
    align-items: center;
    gap: 32px;
}

.summary-grid {
    flex: 1;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
}

.summary-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    background: #f9fafb;
    border-radius: 8px;
}

.summary-icon {
    font-size: 1.5rem;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #6366f1;
    color: white;
    border-radius: 8px;
}

.summary-content {
    flex: 1;
}

.summary-value {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1f2937;
    line-height: 1;
}

.summary-label {
    color: #6b7280;
    font-size: 0.75rem;
    margin-top: 2px;
}

.score-display {
    text-align: center;
}

.score-circle {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
}

.score-circle.excellent {
    background: linear-gradient(135deg, #10b981, #059669);
}

.score-circle.good {
    background: linear-gradient(135deg, #f59e0b, #d97706);
}

.score-circle.poor {
    background: linear-gradient(135deg, #ef4444, #dc2626);
}

.score-value {
    font-size: 2rem;
    line-height: 1;
}

.score-label {
    font-size: 0.875rem;
    opacity: 0.9;
}

.questions-review {
    background: white;
    border-radius: 12px;
    padding: 24px;
    margin-bottom: 32px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.questions-review h3 {
    margin: 0 0 20px 0;
    color: #1f2937;
    font-size: 1.25rem;
    font-weight: 600;
}

.questions-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.question-review {
    border: 2px solid #e5e7eb;
    border-radius: 12px;
    padding: 20px;
    transition: all 0.2s ease;
}

.question-review.correct {
    border-color: #10b981;
    background: #f0fdf4;
}

.question-review.incorrect {
    border-color: #ef4444;
    background: #fef2f2;
}

.question-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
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

.question-status {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
}

.question-status.correct {
    background: #10b981;
    color: white;
}

.question-status.incorrect {
    background: #ef4444;
    color: white;
}

.question-text {
    font-size: 1.125rem;
    font-weight: 500;
    color: #1f2937;
    margin-bottom: 16px;
    line-height: 1.6;
}

.options-review {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 16px;
}

.option-review {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    position: relative;
}

.option-review.correct-answer {
    border-color: #10b981;
    background: #f0fdf4;
}

.option-label {
    font-weight: 600;
    color: #6366f1;
    min-width: 20px;
}

.option-text {
    flex: 1;
    color: #374151;
}

.correct-badge {
    background: #10b981;
    color: white;
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 600;
}

.student-answer {
    padding: 12px;
    background: #f3f4f6;
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.answer-label {
    font-weight: 600;
    color: #6b7280;
    font-size: 0.875rem;
}

.answer-value {
    font-weight: 600;
    font-size: 0.875rem;
}

.answer-value.correct {
    color: #10b981;
}

.answer-value.incorrect {
    color: #ef4444;
}

.results-actions {
    text-align: center;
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

@media (max-width: 768px) {
    .results-summary {
        flex-direction: column;
        gap: 20px;
    }
    
    .summary-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .results-actions {
        flex-direction: column;
        align-items: stretch;
    }
    
    .question-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
    }
}
</style>

<?php include '../includes/footer.php'; ?> 