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
$course_filter = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$message = '';

// Xử lý nộp bài tập
if (isset($_POST['submit_assignment'])) {
    $assignment_id = (int)$_POST['assignment_id'];
    
    // Kiểm tra file upload
    if (isset($_FILES['assignment_file']) && $_FILES['assignment_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['assignment_file'];
        $file_name = $file['name'];
        $file_tmp = $file['tmp_name'];
        $file_size = $file['size'];
        
        // Kiểm tra kích thước file (max 10MB)
        if ($file_size > 10 * 1024 * 1024) {
            $message = 'File quá lớn! Kích thước tối đa là 10MB.';
        } else {
            // Tạo thư mục uploads nếu chưa có
            $upload_dir = '../uploads/assignments/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Tạo tên file unique
            $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
            $unique_filename = 'assignment_' . $assignment_id . '_user_' . $user_id . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $unique_filename;
            
            if (move_uploaded_file($file_tmp, $upload_path)) {
                // Kiểm tra đã nộp chưa
                $check_sql = "SELECT submissionID FROM submission WHERE assignmentID = ? AND userID = ?";
                $stmt = $conn->prepare($check_sql);
                $stmt->bind_param('ii', $assignment_id, $user_id);
                $stmt->execute();
                
                if ($stmt->get_result()->num_rows > 0) {
                    // Cập nhật bài nộp
                    $update_sql = "UPDATE submission SET submitted_file = ?, submission_date = NOW() WHERE assignmentID = ? AND userID = ?";
                    $stmt = $conn->prepare($update_sql);
                    $stmt->bind_param('sii', $unique_filename, $assignment_id, $user_id);
                    if ($stmt->execute()) {
                        $message = 'Cập nhật bài nộp thành công!';
                    } else {
                        $message = 'Lỗi cập nhật bài nộp!';
                    }
                } else {
                    // Thêm bài nộp mới
                    $insert_sql = "INSERT INTO submission (assignmentID, userID, submitted_file, submission_date) VALUES (?, ?, ?, NOW())";
                    $stmt = $conn->prepare($insert_sql);
                    $stmt->bind_param('iis', $assignment_id, $user_id, $unique_filename);
                    if ($stmt->execute()) {
                        $message = 'Nộp bài tập thành công!';
                    } else {
                        $message = 'Lỗi nộp bài tập!';
                    }
                }
            } else {
                $message = 'Lỗi upload file!';
            }
        }
    } else {
        $message = 'Vui lòng chọn file để nộp!';
    }
}

// Lấy danh sách khóa học đã đăng ký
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

// Lấy danh sách bài tập
$assignments = [];
try {
    $where_clause = "a.courseID IN (SELECT courseID FROM enrollment WHERE userID = ?)";
    $params = [$user_id];
    $types = "i";
    
    if ($course_filter > 0) {
        $where_clause .= " AND a.courseID = ?";
        $params[] = $course_filter;
        $types .= "i";
    }
    
    $stmt = $conn->prepare("
        SELECT a.assignmentID, a.title, a.description, a.deadline, a.courseID, c.title as course_title,
               (SELECT COUNT(*) FROM submission WHERE assignmentID = a.assignmentID AND userID = ?) as submission_count,
               (SELECT submitted_file FROM submission WHERE assignmentID = a.assignmentID AND userID = ? LIMIT 1) as submitted_file,
               (SELECT score FROM submission WHERE assignmentID = a.assignmentID AND userID = ? LIMIT 1) as score
        FROM assignment a
        INNER JOIN course c ON a.courseID = c.courseID
        WHERE $where_clause
        ORDER BY a.deadline ASC
    ");
    
    $params[] = $user_id;
    $params[] = $user_id;
    $params[] = $user_id;
    $types .= "iii";
    
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $assignments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $assignments = [];
}
?>

<div class="dashboard-container">
    <h2>📋 Quản lý bài tập</h2>
    
    <?php if ($message): ?>
        <div class="message-box <?php echo strpos($message, 'thành công') !== false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- Filter Section -->
    <div class="filter-section">
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label for="course_id">Lọc theo khóa học:</label>
                <select name="course_id" id="course_id" onchange="this.form.submit()">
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

    <!-- Assignment List -->
    <div class="content-section">
        <div class="section-header">
            <h3>📚 Danh sách bài tập</h3>
            <p>Tổng cộng: <?php echo count($assignments); ?> bài tập</p>
        </div>

        <?php if (empty($assignments)): ?>
            <div class="empty-state">
                <div class="empty-icon">📋</div>
                <h3>Chưa có bài tập nào</h3>
                <p>Bạn chưa đăng ký khóa học nào hoặc chưa có bài tập trong khóa học đã đăng ký.</p>
                <a href="courses.php" class="btn btn-primary">Đăng ký khóa học</a>
            </div>
        <?php else: ?>
            <div class="assignment-grid">
                <?php foreach ($assignments as $assignment): ?>
                    <div class="assignment-card">
                        <div class="assignment-header">
                            <h3><?php echo htmlspecialchars($assignment['title']); ?></h3>
                            <span class="course-badge"><?php echo htmlspecialchars($assignment['course_title']); ?></span>
                        </div>
                        
                        <div class="assignment-description">
                            <?php echo htmlspecialchars($assignment['description']); ?>
                        </div>
                        
                        <div class="assignment-meta">
                                            <div class="meta-item">
                    <span class="meta-label">📅 Hạn nộp:</span>
                    <span class="meta-value <?php echo strtotime($assignment['deadline']) < time() ? 'overdue' : ''; ?>">
                        <?php echo date('d/m/Y', strtotime($assignment['deadline'])); ?>
                    </span>
                </div>
                            <div class="meta-item">
                                <span class="meta-label">📤 Trạng thái:</span>
                                <span class="meta-value <?php echo $assignment['submission_count'] > 0 ? 'submitted' : 'not-submitted'; ?>">
                                    <?php echo $assignment['submission_count'] > 0 ? 'Đã nộp' : 'Chưa nộp'; ?>
                                </span>
                            </div>
                            <?php if ($assignment['score'] !== null): ?>
                                <div class="meta-item">
                                    <span class="meta-label">📊 Điểm:</span>
                                    <span class="meta-value score"><?php echo $assignment['score']; ?>/100</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="assignment-actions">
                            <?php if ($assignment['submission_count'] > 0): ?>
                                <div class="submission-info">
                                    <span class="submission-file">📎 File đã nộp: <?php echo htmlspecialchars($assignment['submitted_file']); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" enctype="multipart/form-data" class="submit-form">
                                <input type="hidden" name="assignment_id" value="<?php echo $assignment['assignmentID']; ?>">
                                <div class="file-input-group">
                                    <input type="file" name="assignment_file" accept=".pdf,.doc,.docx,.txt,.zip,.rar" required>
                                    <button type="submit" name="submit_assignment" class="btn btn-primary">
                                        <?php echo $assignment['submission_count'] > 0 ? '🔄 Cập nhật bài nộp' : '📤 Nộp bài'; ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.dashboard-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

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

.content-section {
    margin-top: 24px;
}

.section-header {
    margin-bottom: 20px;
}

.section-header h3 {
    color: #1f2937;
    margin-bottom: 8px;
    font-size: 1.5rem;
    font-weight: 600;
}

.section-header p {
    color: #6b7280;
    font-size: 0.875rem;
}

.assignment-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap: 20px;
}

.assignment-card {
    background: white;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
    transition: all 0.2s ease;
}

.assignment-card:hover {
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    transform: translateY(-2px);
}

.assignment-header {
    margin-bottom: 16px;
}

.assignment-header h3 {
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

.assignment-description {
    color: #6b7280;
    margin-bottom: 16px;
    line-height: 1.5;
}

.assignment-meta {
    margin-bottom: 20px;
    padding: 12px;
    background: #f9fafb;
    border-radius: 8px;
}

.meta-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 4px 0;
}

.meta-label {
    font-weight: 500;
    color: #6b7280;
    font-size: 0.875rem;
}

.meta-value {
    font-weight: 600;
    color: #111827;
    font-size: 0.875rem;
}

.meta-value.overdue {
    color: #dc2626;
}

.meta-value.submitted {
    color: #059669;
}

.meta-value.not-submitted {
    color: #d97706;
}

.meta-value.score {
    color: #059669;
}

.assignment-actions {
    border-top: 1px solid #e5e7eb;
    padding-top: 16px;
}

.submission-info {
    margin-bottom: 12px;
    padding: 8px 12px;
    background: #f0f9ff;
    border-radius: 6px;
    border: 1px solid #bae6fd;
}

.submission-file {
    color: #0369a1;
    font-size: 0.875rem;
    font-weight: 500;
}

.submit-form {
    margin-top: 12px;
}

.file-input-group {
    display: flex;
    gap: 12px;
    align-items: center;
}

.file-input-group input[type="file"] {
    flex: 1;
    padding: 8px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 0.875rem;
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
    .assignment-grid {
        grid-template-columns: 1fr;
    }
    
    .file-input-group {
        flex-direction: column;
        align-items: stretch;
    }
    
    .meta-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
    }
}
</style>

<?php include '../includes/footer.php'; ?> 