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

$course_id = $_GET['id'] ?? '';
$message = '';

if (!$course_id) {
    header('Location: courses.php');
    exit();
}

// Lấy thông tin khóa học
$course_sql = "SELECT title, description FROM course WHERE courseID = ?";
$stmt = $conn->prepare($course_sql);
$stmt->bind_param('i', $course_id);
$stmt->execute();
$course_info = $stmt->get_result()->fetch_assoc();

if (!$course_info) {
    header('Location: courses.php');
    exit();
}

// Xử lý cập nhật khóa học
if ($_POST && isset($_POST['update_course'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    
    if ($title && $description) {
        $stmt = $conn->prepare('UPDATE course SET title = ?, description = ? WHERE courseID = ?');
        $stmt->bind_param('ssi', $title, $description, $course_id);
        if ($stmt->execute()) {
            $message = 'Cập nhật khóa học thành công!';
            // Cập nhật thông tin hiển thị
            $course_info['title'] = $title;
            $course_info['description'] = $description;
        } else {
            $message = 'Lỗi cập nhật khóa học!';
        }
    } else {
        $message = 'Vui lòng nhập đầy đủ thông tin!';
    }
}
?>

<div class="dashboard-container">
    <div class="edit-header">
        <h2>✏️ Chỉnh sửa Khóa học</h2>
    </div>
    
    <?php if ($message): ?>
        <div class="message-box <?php echo strpos($message, 'thành công') !== false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="form-container">
        <form method="POST" class="edit-form">
            <div class="input-group">
                <label>Tiêu đề khóa học:</label>
                <input type="text" name="title" value="<?php echo htmlspecialchars($course_info['title']); ?>" required>
            </div>
            <div class="input-group">
                <label>Mô tả:</label>
                <textarea name="description" rows="6" required><?php echo htmlspecialchars($course_info['description']); ?></textarea>
            </div>
            <div class="button-group">
                <button type="submit" name="update_course">Cập nhật</button>
                <a href="courses.php" class="btn-secondary">Hủy</a>
                <a href="course_students.php?id=<?php echo $course_id; ?>" class="btn-view">👥 Xem sinh viên</a>
                <a href="quizzes.php?course_id=<?php echo $course_id; ?>" class="btn-view">📝 Quản lý Quiz</a>
                <a href="assignments.php?course_id=<?php echo $course_id; ?>" class="btn-view">📋 Quản lý Assignment</a>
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
    min-height: 120px;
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