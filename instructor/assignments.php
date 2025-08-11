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

// Xử lý tạo assignment mới
if ($_POST && isset($_POST['create_assignment'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $courseID = $_POST['course_id'];
    $deadline = $_POST['deadline'];
    
    if ($title && $description && $courseID && $deadline) {
        $stmt = $conn->prepare('INSERT INTO assignment (title, description, courseID, deadline) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssis', $title, $description, $courseID, $deadline);
        if ($stmt->execute()) {
            $message = 'Tạo assignment thành công!';
            $action = 'list';
        } else {
            $message = 'Lỗi tạo assignment!';
        }
    } else {
        $message = 'Vui lòng nhập đầy đủ thông tin!';
    }
}

// Xử lý xóa assignment
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $assignmentID = $_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM assignment WHERE assignmentID = ?');
    $stmt->bind_param('i', $assignmentID);
    if ($stmt->execute()) {
        $message = 'Xóa assignment thành công!';
    } else {
        $message = 'Lỗi xóa assignment!';
    }
}

// Lấy danh sách khóa học
$courses_sql = "SELECT courseID, title FROM course ORDER BY title";
$courses_result = $conn->query($courses_sql);

// Lấy danh sách assignment
$where_clause = '';
if ($course_id) {
    $where_clause = "WHERE a.courseID = $course_id";
}

$sql = "SELECT a.assignmentID, a.title, a.description, a.deadline, c.title as course_title, c.courseID,
        COUNT(DISTINCT s.submissionID) as submission_count,
        AVG(s.score) as avg_score
        FROM assignment a 
        LEFT JOIN course c ON a.courseID = c.courseID
        LEFT JOIN submission s ON a.assignmentID = s.assignmentID
        $where_clause
        GROUP BY a.assignmentID
        ORDER BY a.deadline ASC";
$result = $conn->query($sql);
?>

<div class="dashboard-container">
    <h2><i class="fas fa-tasks"></i> Quản lý Assignment</h2>
    
    <?php if ($message): ?>
        <div class="message-box <?php echo strpos($message, 'thành công') !== false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($action === 'create'): ?>
        <!-- Form tạo assignment mới -->
        <div class="form-container">
            <h3>➕ Tạo Assignment mới</h3>
            <form method="POST" class="assignment-form">
                <div class="input-group">
                    <label>Tiêu đề Assignment:</label>
                    <input type="text" name="title" required>
                </div>
                <div class="input-group">
                    <label>Mô tả:</label>
                    <textarea name="description" rows="4" required></textarea>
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
                <div class="input-group">
                    <label>Deadline:</label>
                    <input type="date" name="deadline" required>
                </div>
                <div class="button-group">
                    <button type="submit" name="create_assignment">Tạo Assignment</button>
                    <a href="?action=list<?php echo $course_id ? "&course_id=$course_id" : ''; ?>" class="btn-secondary">Hủy</a>
                </div>
            </form>
        </div>
    <?php else: ?>
        <!-- Danh sách assignment -->
        <div class="assignment-controls">
            <a href="?action=create<?php echo $course_id ? "&course_id=$course_id" : ''; ?>" class="btn-primary"><i class="fas fa-plus"></i> Tạo Assignment mới</a>
            <?php if ($course_id): ?>
                <a href="?" class="btn-secondary">Xem tất cả Assignment</a>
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

        <div class="assignments-grid">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="assignment-card">
                        <div class="assignment-header">
                            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                            <div class="assignment-actions">
                                <a href="edit_assignment.php?id=<?php echo $row['assignmentID']; ?>" class="btn-edit"><i class="fas fa-edit"></i></a>
                                <a href="assignment_submissions.php?id=<?php echo $row['assignmentID']; ?>" class="btn-view"><i class="fas fa-file-alt"></i></a>
                                <a href="?delete=<?php echo $row['assignmentID']; ?>" class="btn-delete" onclick="return confirm('Bạn có chắc muốn xóa assignment này?')"><i class="fas fa-trash"></i></a>
                            </div>
                        </div>
                        <p class="assignment-course"><i class="fas fa-book"></i> <?php echo htmlspecialchars($row['course_title']); ?></p>
                        <p class="assignment-description"><?php echo htmlspecialchars($row['description']); ?></p>
                        <div class="assignment-deadline">
                            <span class="deadline-label"><i class="fas fa-clock"></i> Deadline:</span>
                            <span class="deadline-date <?php echo strtotime($row['deadline']) < time() ? 'expired' : ''; ?>">
                                <?php echo date('d/m/Y', strtotime($row['deadline'])); ?>
                            </span>
                        </div>
                        <div class="assignment-stats">
                            <div class="stat">
                                <span class="stat-icon"><i class="fas fa-file-alt"></i></span>
                                <span class="stat-value"><?php echo $row['submission_count']; ?></span>
                                <span class="stat-label">Bài nộp</span>
                            </div>
                            <div class="stat">
                                <span class="stat-icon"><i class="fas fa-chart-line"></i></span>
                                <span class="stat-value"><?php echo $row['avg_score'] ? round($row['avg_score'], 1) : '0'; ?></span>
                                <span class="stat-label">Điểm TB</span>
                            </div>
                        </div>
                        <div class="assignment-actions-bottom">
                            <a href="assignment_submissions.php?id=<?php echo $row['assignmentID']; ?>" class="btn-view"><i class="fas fa-file-alt"></i> Xem bài nộp</a>
                            <a href="edit_assignment.php?id=<?php echo $row['assignmentID']; ?>" class="btn-view"><i class="fas fa-edit"></i> Chỉnh sửa</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-assignments">
                    <p>Chưa có assignment nào. Hãy tạo assignment đầu tiên!</p>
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

.assignment-controls {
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

.assignments-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap: 20px;
}

.assignment-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
}

.assignment-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 12px;
}

.assignment-header h3 {
    margin: 0;
    color: #1f2937;
    font-size: 1.25rem;
    font-weight: 600;
}

.assignment-actions {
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

.assignment-course {
    color: #6b7280;
    margin-bottom: 12px;
    font-size: 0.875rem;
}

.assignment-description {
    color: #374151;
    margin-bottom: 16px;
    line-height: 1.5;
}

.assignment-deadline {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 16px;
    padding: 8px 12px;
    background: #f9fafb;
    border-radius: 6px;
}

.deadline-label {
    font-weight: 500;
    color: #374151;
}

.deadline-date {
    font-weight: 600;
    color: #059669;
}

.deadline-date.expired {
    color: #dc2626;
}

.assignment-stats {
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

.assignment-actions-bottom {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.assignment-actions-bottom .btn-view {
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

.assignment-actions-bottom .btn-view:hover {
    background: #e5e7eb;
}

.no-assignments {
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

.assignment-form .input-group {
    margin-bottom: 16px;
}

.assignment-form label {
    display: block;
    margin-bottom: 4px;
    font-weight: 500;
    color: #374151;
}

.assignment-form input,
.assignment-form select,
.assignment-form textarea {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 1rem;
    box-sizing: border-box;
}

.assignment-form textarea {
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
    .assignments-grid {
        grid-template-columns: 1fr;
    }
    
    .assignment-stats {
        flex-direction: column;
        gap: 8px;
    }
}
</style>

<?php include '../includes/footer.php'; ?> 