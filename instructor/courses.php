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
$message = '';

// Xử lý tạo khóa học mới
if ($_POST && isset($_POST['create_course'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    
    if ($title && $description) {
        $stmt = $conn->prepare('INSERT INTO course (title, description) VALUES (?, ?)');
        $stmt->bind_param('ss', $title, $description);
        if ($stmt->execute()) {
            $message = 'Tạo khóa học thành công!';
            $action = 'list';
        } else {
            $message = 'Lỗi tạo khóa học!';
        }
    } else {
        $message = 'Vui lòng nhập đầy đủ thông tin!';
    }
}

// Xử lý xóa khóa học
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $courseID = $_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM course WHERE courseID = ?');
    $stmt->bind_param('i', $courseID);
    if ($stmt->execute()) {
        $message = 'Xóa khóa học thành công!';
    } else {
        $message = 'Lỗi xóa khóa học!';
    }
}

// Lấy danh sách khóa học
$sql = "SELECT c.courseID, c.title, c.description, 
        COUNT(DISTINCT e.userID) as student_count,
        COUNT(DISTINCT q.quizID) as quiz_count,
        COUNT(DISTINCT a.assignmentID) as assignment_count
        FROM course c 
        LEFT JOIN enrollment e ON c.courseID = e.courseID
        LEFT JOIN quiz q ON c.courseID = q.courseID
        LEFT JOIN assignment a ON c.courseID = a.courseID
        GROUP BY c.courseID
        ORDER BY c.courseID DESC";
$result = $conn->query($sql);
?>

<div class="dashboard-container">
    <h2><i class="fas fa-book"></i> Quản lý khóa học</h2>
    
    <?php if ($message): ?>
        <div class="message-box <?php echo strpos($message, 'thành công') !== false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($action === 'create'): ?>
        <!-- Form tạo khóa học mới -->
        <div class="form-container">
            <h3>➕ Tạo khóa học mới</h3>
            <form method="POST" class="course-form">
                <div class="input-group">
                    <label>Tiêu đề khóa học:</label>
                    <input type="text" name="title" required>
                </div>
                <div class="input-group">
                    <label>Mô tả:</label>
                    <textarea name="description" rows="4" required></textarea>
                </div>
                <div class="button-group">
                    <button type="submit" name="create_course">Tạo khóa học</button>
                    <a href="?action=list" class="btn-secondary">Hủy</a>
                </div>
            </form>
        </div>
    <?php else: ?>
        <!-- Danh sách khóa học -->
        <div class="course-controls">
            <a href="?action=create" class="btn-primary"><i class="fas fa-plus"></i> Tạo khóa học mới</a>
        </div>

        <div class="courses-grid">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="course-card">
                        <div class="course-header">
                            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                            <div class="course-actions">
                                <a href="edit_course.php?id=<?php echo $row['courseID']; ?>" class="btn-edit"><i class="fas fa-edit"></i></a>
                                <a href="?delete=<?php echo $row['courseID']; ?>" class="btn-delete" onclick="return confirm('Bạn có chắc muốn xóa khóa học này?')"><i class="fas fa-trash"></i></a>
                            </div>
                        </div>
                        <p class="course-description"><?php echo htmlspecialchars($row['description']); ?></p>
                        <div class="course-stats">
                            <div class="stat">
                                <span class="stat-icon"><i class="fas fa-users"></i></span>
                                <span class="stat-value"><?php echo $row['student_count']; ?></span>
                                <span class="stat-label">Sinh viên</span>
                            </div>
                            <div class="stat">
                                <span class="stat-icon"><i class="fas fa-clipboard-list"></i></span>
                                <span class="stat-value"><?php echo $row['quiz_count']; ?></span>
                                <span class="stat-label">Quiz</span>
                            </div>
                            <div class="stat">
                                <span class="stat-icon"><i class="fas fa-tasks"></i></span>
                                <span class="stat-value"><?php echo $row['assignment_count']; ?></span>
                                <span class="stat-label">Bài tập</span>
                            </div>
                        </div>
                        <div class="course-actions-bottom">
                            <a href="course_students.php?id=<?php echo $row['courseID']; ?>" class="btn-view"><i class="fas fa-users"></i> Xem sinh viên</a>
                            <a href="../instructor/quizzes.php?course_id=<?php echo $row['courseID']; ?>" class="btn-view"><i class="fas fa-clipboard-list"></i> Quản lý Quiz</a>
                            <a href="../instructor/assignments.php?course_id=<?php echo $row['courseID']; ?>" class="btn-view"><i class="fas fa-tasks"></i> Quản lý Assignment</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-courses">
                    <p>Chưa có khóa học nào. Hãy tạo khóa học đầu tiên!</p>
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

.course-controls {
    margin-bottom: 20px;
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

.courses-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 20px;
}

.course-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
}

.course-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 12px;
}

.course-header h3 {
    margin: 0;
    color: #1f2937;
    font-size: 1.25rem;
    font-weight: 600;
}

.course-actions {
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

.course-description {
    color: #6b7280;
    margin-bottom: 16px;
    line-height: 1.5;
}

.course-stats {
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

.course-actions-bottom {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.btn-view {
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

.btn-view:hover {
    background: #e5e7eb;
}

.no-courses {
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

.course-form .input-group {
    margin-bottom: 16px;
}

.course-form label {
    display: block;
    margin-bottom: 4px;
    font-weight: 500;
    color: #374151;
}

.course-form input,
.course-form textarea {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 1rem;
    box-sizing: border-box;
}

.course-form textarea {
    resize: vertical;
    min-height: 100px;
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
    .courses-grid {
        grid-template-columns: 1fr;
    }
    
    .course-stats {
        flex-direction: column;
        gap: 8px;
    }
}
</style>

<?php include '../includes/footer.php'; ?> 