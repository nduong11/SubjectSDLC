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

$assignment_id = $_GET['id'] ?? '';
$action = $_GET['action'] ?? 'list';
$message = '';

if (!$assignment_id) {
    header('Location: assignments.php');
    exit();
}

// Lấy thông tin assignment
$assignment_sql = "SELECT a.title as assignment_title, a.description, a.deadline, c.title as course_title 
                   FROM assignment a 
                   JOIN course c ON a.courseID = c.courseID 
                   WHERE a.assignmentID = ?";
$stmt = $conn->prepare($assignment_sql);
$stmt->bind_param('i', $assignment_id);
$stmt->execute();
$assignment_info = $stmt->get_result()->fetch_assoc();

if (!$assignment_info) {
    header('Location: assignments.php');
    exit();
}

// Xử lý chấm điểm
if ($_POST && isset($_POST['grade_submission'])) {
    $submission_id = $_POST['submission_id'];
    $score = $_POST['score'];
    $feedback = trim($_POST['feedback']);
    
    if (is_numeric($score) && $score >= 0 && $score <= 10) {
        $stmt = $conn->prepare('UPDATE submission SET score = ? WHERE submissionID = ?');
        $stmt->bind_param('ii', $score, $submission_id);
        if ($stmt->execute()) {
            $message = 'Chấm điểm thành công!';
        } else {
            $message = 'Lỗi chấm điểm!';
        }
    } else {
        $message = 'Điểm phải từ 0-10!';
    }
}

// Lấy thống kê assignment
$stats_sql = "SELECT 
    COUNT(DISTINCT s.submissionID) as total_submissions,
    COUNT(DISTINCT s.userID) as unique_students,
    AVG(s.score) as avg_score,
    COUNT(CASE WHEN s.score IS NOT NULL THEN 1 END) as graded_submissions
    FROM submission s 
    WHERE s.assignmentID = ?";
$stmt = $conn->prepare($stats_sql);
$stmt->bind_param('i', $assignment_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Lấy danh sách bài nộp
$submissions_sql = "SELECT s.submissionID, s.submitted_file, s.score, s.submission_date,
                    u.name as student_name, u.email as student_email
                    FROM submission s
                    JOIN user u ON s.userID = u.userID
                    WHERE s.assignmentID = ?
                    ORDER BY s.submission_date DESC";
$stmt = $conn->prepare($submissions_sql);
$stmt->bind_param('i', $assignment_id);
$stmt->execute();
$submissions_result = $stmt->get_result();
?>

<div class="dashboard-container">
    <div class="assignment-header">
        <h2>📄 Quản lý bài nộp Assignment</h2>
        <div class="assignment-info">
            <p><strong>Assignment:</strong> <?php echo htmlspecialchars($assignment_info['assignment_title']); ?></p>
            <p><strong>Khóa học:</strong> <?php echo htmlspecialchars($assignment_info['course_title']); ?></p>
            <p><strong>Deadline:</strong> <?php echo date('d/m/Y', strtotime($assignment_info['deadline'])); ?></p>
            <p><strong>Mô tả:</strong> <?php echo htmlspecialchars($assignment_info['description']); ?></p>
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
                    <div class="stat-label">Sinh viên nộp bài</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📄</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['total_submissions']; ?></div>
                    <div class="stat-label">Tổng bài nộp</div>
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
                <div class="stat-icon">✅</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['graded_submissions']; ?></div>
                    <div class="stat-label">Đã chấm điểm</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Danh sách bài nộp -->
    <div class="submissions-section">
        <h3>📋 Danh sách bài nộp</h3>
        <div class="submissions-controls">
            <a href="assignments.php" class="btn-secondary">← Quay lại Assignment</a>
        </div>

        <div class="submissions-list">
            <?php if ($submissions_result->num_rows > 0): ?>
                <?php while ($submission = $submissions_result->fetch_assoc()): ?>
                    <div class="submission-card">
                        <div class="submission-header">
                            <div class="student-info">
                                <h4><?php echo htmlspecialchars($submission['student_name']); ?></h4>
                                <p class="student-email"><?php echo htmlspecialchars($submission['student_email']); ?></p>
                            </div>
                            <div class="submission-meta">
                                <span class="submission-date">📅 <?php echo date('d/m/Y H:i', strtotime($submission['submission_date'])); ?></span>
                                <?php if ($submission['score'] !== null): ?>
                                    <span class="score-badge <?php echo $submission['score'] >= 8 ? 'excellent' : ($submission['score'] >= 6 ? 'good' : 'poor'); ?>">
                                        Điểm: <?php echo $submission['score']; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="score-badge pending">Chưa chấm</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="submission-content">
                            <div class="file-info">
                                <span class="file-icon">📎</span>
                                <span class="file-name"><?php echo htmlspecialchars($submission['submitted_file']); ?></span>
                                <a href="../uploads/<?php echo $submission['submitted_file']; ?>" class="btn-download" target="_blank">⬇️ Tải xuống</a>
                            </div>
                        </div>
                        
                        <div class="submission-actions">
                            <button class="btn-grade" onclick="openGradeModal(<?php echo $submission['submissionID']; ?>, '<?php echo htmlspecialchars($submission['student_name']); ?>', <?php echo $submission['score'] ?: 'null'; ?>)">
                                <?php echo $submission['score'] !== null ? '✏️ Chấm lại' : '📝 Chấm điểm'; ?>
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-submissions">
                    <p>Chưa có sinh viên nào nộp bài</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal chấm điểm -->
<div id="gradeModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeGradeModal()">&times;</span>
        <h3>📝 Chấm điểm</h3>
        <form method="POST" class="grade-form">
            <input type="hidden" name="submission_id" id="submission_id">
            <div class="input-group">
                <label>Sinh viên:</label>
                <input type="text" id="student_name" readonly>
            </div>
            <div class="input-group">
                <label>Điểm (0-10):</label>
                <input type="number" name="score" id="score" min="0" max="10" step="0.1" required>
            </div>
            <div class="input-group">
                <label>Nhận xét:</label>
                <textarea name="feedback" rows="3" placeholder="Nhận xét về bài nộp..."></textarea>
            </div>
            <div class="button-group">
                <button type="submit" name="grade_submission">Lưu điểm</button>
                <button type="button" onclick="closeGradeModal()" class="btn-secondary">Hủy</button>
            </div>
        </form>
    </div>
</div>

<style>
.dashboard-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.assignment-header {
    margin-bottom: 30px;
}

.assignment-header h2 {
    color: #1f2937;
    margin-bottom: 10px;
}

.assignment-info {
    background: #f3f4f6;
    padding: 16px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.assignment-info p {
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

.submissions-section {
    margin-bottom: 40px;
}

.submissions-section h3 {
    color: #1f2937;
    margin-bottom: 20px;
    font-size: 1.5rem;
    font-weight: 600;
}

.submissions-controls {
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

.submissions-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.submission-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
}

.submission-header {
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
    margin: 0;
    color: #6b7280;
    font-size: 0.875rem;
}

.submission-meta {
    display: flex;
    flex-direction: column;
    gap: 8px;
    align-items: flex-end;
}

.submission-date {
    color: #6b7280;
    font-size: 0.875rem;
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

.score-badge.pending {
    background: #f3f4f6;
    color: #6b7280;
}

.submission-content {
    margin-bottom: 16px;
}

.file-info {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    background: #f9fafb;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
}

.file-icon {
    font-size: 1.25rem;
}

.file-name {
    flex: 1;
    color: #1f2937;
    font-weight: 500;
}

.btn-download {
    background: #60a5fa;
    color: #1e40af;
    padding: 6px 12px;
    border-radius: 4px;
    text-decoration: none;
    font-size: 0.875rem;
    font-weight: 500;
}

.submission-actions {
    display: flex;
    justify-content: flex-end;
}

.btn-grade {
    background: #6366f1;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
    font-size: 0.875rem;
}

.btn-grade:hover {
    background: #4f46e5;
}

.no-submissions {
    text-align: center;
    padding: 40px;
    color: #6b7280;
}

/* Modal styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: white;
    margin: 5% auto;
    padding: 24px;
    border-radius: 12px;
    width: 90%;
    max-width: 500px;
    position: relative;
}

.close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    position: absolute;
    right: 20px;
    top: 15px;
}

.close:hover {
    color: #000;
}

.grade-form .input-group {
    margin-bottom: 16px;
}

.grade-form label {
    display: block;
    margin-bottom: 4px;
    font-weight: 500;
    color: #374151;
}

.grade-form input,
.grade-form textarea {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 1rem;
    box-sizing: border-box;
}

.grade-form textarea {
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
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .stat-card {
        flex-direction: column;
        text-align: center;
    }
    
    .submission-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .submission-meta {
        align-items: flex-start;
    }
}
</style>

<script>
function openGradeModal(submissionId, studentName, currentScore) {
    document.getElementById('submission_id').value = submissionId;
    document.getElementById('student_name').value = studentName;
    document.getElementById('score').value = currentScore !== null ? currentScore : '';
    document.getElementById('gradeModal').style.display = 'block';
}

function closeGradeModal() {
    document.getElementById('gradeModal').style.display = 'none';
}

// Đóng modal khi click ra ngoài
window.onclick = function(event) {
    var modal = document.getElementById('gradeModal');
    if (event.target === modal) {
        closeGradeModal();
    }
}
</script>

<?php include '../includes/footer.php'; ?> 