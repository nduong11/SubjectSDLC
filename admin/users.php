<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra quyền admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

include '../includes/header.php';
require_once '../db.php';

$action = $_GET['action'] ?? 'list';
$filter = $_GET['filter'] ?? '';
$message = '';

// Xử lý tạo người dùng mới
if ($_POST && isset($_POST['create_user'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    if ($name && $email && $password && $role) {
        // Kiểm tra email đã tồn tại
        $stmt = $conn->prepare('SELECT userID FROM user WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $message = 'Email đã tồn tại!';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO user (name, email, password, role) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $name, $email, $hashed, $role);
            if ($stmt->execute()) {
                $message = 'Tạo người dùng thành công!';
                $action = 'list';
            } else {
                $message = 'Lỗi tạo người dùng!';
            }
        }
    } else {
        $message = 'Vui lòng nhập đầy đủ thông tin!';
    }
}

// Xử lý xóa người dùng
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $userID = $_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM user WHERE userID = ?');
    $stmt->bind_param('i', $userID);
    if ($stmt->execute()) {
        $message = 'Xóa người dùng thành công!';
    } else {
        $message = 'Lỗi xóa người dùng!';
    }
}

// Lấy danh sách người dùng
$where_clause = '';
if ($filter === 'instructor') {
    $where_clause = 'WHERE role = "Instructor"';
} elseif ($filter === 'student') {
    $where_clause = 'WHERE role = "Student"';
}

$sql = "SELECT userID, name, email, role FROM user $where_clause ORDER BY role, name";
$result = $conn->query($sql);
?>

<div class="dashboard-container">
    <h2>👑 Quản lý người dùng</h2>
    
    <?php if ($message): ?>
        <div class="message-box <?php echo strpos($message, 'thành công') !== false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($action === 'create'): ?>
        <!-- Form tạo người dùng mới -->
        <div class="form-container">
            <h3>➕ Tạo người dùng mới</h3>
            <form method="POST" class="admin-form">
                <div class="input-group">
                    <label>Họ tên:</label>
                    <input type="text" name="name" required>
                </div>
                <div class="input-group">
                    <label>Email:</label>
                    <input type="email" name="email" required>
                </div>
                <div class="input-group">
                    <label>Mật khẩu:</label>
                    <input type="password" name="password" required>
                </div>
                <div class="input-group">
                    <label>Vai trò:</label>
                    <select name="role" required>
                        <option value="Student">Sinh viên</option>
                        <option value="Instructor">Giảng viên</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>
                <div class="button-group">
                    <button type="submit" name="create_user">Tạo người dùng</button>
                    <a href="?action=list" class="btn-secondary">Hủy</a>
                </div>
            </form>
        </div>
    <?php else: ?>
        <!-- Danh sách người dùng -->
        <div class="admin-controls">
            <a href="?action=create" class="btn-primary"><i class="fas fa-user-plus"></i> Tạo người dùng mới</a>
            <div class="filter-buttons">
                <a href="?" class="btn-filter <?php echo !$filter ? 'active' : ''; ?>">Tất cả</a>
                <a href="?filter=instructor" class="btn-filter <?php echo $filter === 'instructor' ? 'active' : ''; ?>">Giảng viên</a>
                <a href="?filter=student" class="btn-filter <?php echo $filter === 'student' ? 'active' : ''; ?>">Sinh viên</a>
            </div>
        </div>

        <div class="users-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Họ tên</th>
                        <th>Email</th>
                        <th>Vai trò</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['userID']; ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                <td>
                                    <span class="role-badge <?php echo strtolower($row['role']); ?>">
                                        <?php 
                                        $role_icons = [
                                            'Admin' => '<i class="fas fa-crown"></i>',
                                            'Instructor' => '<i class="fas fa-chalkboard-teacher"></i>',
                                            'Student' => '<i class="fas fa-user-graduate"></i>'
                                        ];
                                        echo $role_icons[$row['role']] ?? '<i class="fas fa-user"></i>';
                                        ?>
                                        <?php echo $row['role']; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?action=edit&id=<?php echo $row['userID']; ?>" class="btn-edit"><i class="fas fa-edit"></i></a>
                                    <a href="?delete=<?php echo $row['userID']; ?>" class="btn-delete" onclick="return confirm('Bạn có chắc muốn xóa người dùng này?')"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="no-data">Không có người dùng nào</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<style>
.dashboard-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.admin-controls {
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

.filter-buttons {
    display: flex;
    gap: 10px;
}

.btn-filter {
    padding: 8px 16px;
    border-radius: 6px;
    text-decoration: none;
    color: #374151;
    background: #f3f4f6;
    border: 1px solid #d1d5db;
}

.btn-filter.active {
    background: #6366f1;
    color: white;
}

.users-table {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 12px 16px;
    text-align: left;
    border-bottom: 1px solid #e5e7eb;
}

th {
    background: #f9fafb;
    font-weight: 600;
    color: #374151;
}

.role-badge {
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 0.875rem;
    font-weight: 500;
}

.role-badge.admin {
    background: #fef3c7;
    color: #92400e;
}

.role-badge.instructor {
    background: #dbeafe;
    color: #1e40af;
}

.role-badge.student {
    background: #dcfce7;
    color: #166534;
}

.btn-edit, .btn-delete {
    padding: 6px 10px;
    border-radius: 4px;
    text-decoration: none;
    margin-right: 5px;
}

.btn-edit {
    background: #fbbf24;
    color: #92400e;
}

.btn-delete {
    background: #f87171;
    color: #991b1b;
}

.no-data {
    text-align: center;
    color: #6b7280;
    font-style: italic;
}

.form-container {
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    max-width: 500px;
    margin: 0 auto;
}

.admin-form .input-group {
    margin-bottom: 16px;
}

.admin-form label {
    display: block;
    margin-bottom: 4px;
    font-weight: 500;
    color: #374151;
}

.admin-form input,
.admin-form select {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 1rem;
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
</style>

<?php include '../includes/footer.php'; ?> 