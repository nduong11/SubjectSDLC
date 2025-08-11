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
$message = '';

if (!$assignment_id) {
    header('Location: assignments.php');
    exit();
}

// Lấy thông tin assignment
$assignment_sql = "SELECT a.title, a.description, a.deadline, a.courseID, c.title as course_title 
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

// Xử lý cập nhật assignment
if ($_POST && isset($_POST['update_assignment'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $deadline = $_POST['deadline'];
    
    if ($title && $description && $deadline) {
        $stmt = $conn->prepare('UPDATE assignment SET title = ?, description = ?, deadline = ? WHERE assignmentID = ?');
        $stmt->bind_param('sssi', $title, $description, $deadline, $assignment_id);
        if ($stmt->execute()) {
            $message = 'Cập nhật assignment thành công!';
            // Cập nhật thông tin hiển thị
            $assignment_info['title'] = $title;
            $assignment_info['description'] = $description;
            $assignment_info['deadline'] = $deadline;
        } else {
            $message = 'Lỗi cập nhật assignment!';
        }
    } else {
        $message = 'Vui lòng nhập đầy đủ thông tin!';
    }
}

// Lấy danh sách khóa học
$courses_sql = "SELECT courseID, title FROM course ORDER BY title";
$courses_result = $conn->query($courses_sql);
?>

<div class="dashboard-container">
    <div class="edit-header">
        <h2>✏️ Chỉnh sửa Assignment</h2>
        <div class="assignment-info">
            <p><strong>Khóa học:</strong> <?php echo htmlspecialchars($assignment_info['course_title']); ?></p>
        </div>
    </div>
    
    <?php if ($message): ?>
        <div class="message-box <?php echo strpos($message, 'thành công') !== false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="form-container">
        <form method="POST" class="edit-form">
            <div class="input-group">
                <label>Tiêu đề:</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($assignment_info['title']); ?>" required>
            </div>
            <div class="input-group">
                <label>Mô tả:</label>
                <textarea name="description" rows="4" required><?php echo htmlspecialchars($assignment_info['description']); ?></textarea>
            </div>
            <div class="input-group">
                <label>Deadline:</label>
                <input type="date" name="deadline" value="<?php echo $assignment_info['deadline']; ?>" required>
            </div>
            <div class="button-group">
                <button type="submit" name="update_assignment">Cập nhật</button>
                <a href="assignments.php" class="btn-secondary">Hủy</a>
                <a href="assignment_submissions.php?id=<?php echo $assignment_id; ?>" class="btn-view">📄 Xem bài nộp</a>
            </div>
        </form>
    </div>
</div>

<style>
.dashboard-container {
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

.edit-header {
    margin-bottom: 30px;
}

.edit-header h2 {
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

.form-container {
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
}

.edit-form .input-group {
    margin-bottom: 20px;
}

.edit-form label {
    display: block;
    margin-bottom: 6px;
    font-weight: 500;
    color: #374151;
}

.edit-form input,
.edit-form textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 1rem;
    box-sizing: border-box;
}

.edit-form textarea {
    resize: vertical;
    min-height: 100px;
}

.edit-form input:focus,
.edit-form textarea:focus {
    outline: none;
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

.button-group {
    display: flex;
    gap: 12px;
    margin-top: 24px;
    flex-wrap: wrap;
}

.button-group button {
    background: #6366f1;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
    font-size: 1rem;
}

.button-group button:hover {
    background: #4f46e5;
}

.btn-secondary {
    background: #6b7280;
    color: white;
    padding: 10px 20px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 600;
    font-size: 1rem;
}

.btn-secondary:hover {
    background: #4b5563;
}

.btn-view {
    background: #60a5fa;
    color: #1e40af;
    padding: 10px 20px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 600;
    font-size: 1rem;
}

.btn-view:hover {
    background: #3b82f6;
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
    .button-group {
        flex-direction: column;
    }
    
    .button-group button,
    .button-group a {
        text-align: center;
    }
}
</style>

<?php include '../includes/footer.php'; ?> 