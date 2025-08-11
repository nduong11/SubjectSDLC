<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$name = $_SESSION['name'];
$email = isset($_SESSION['email']) ? $_SESSION['email'] : '';
?>
    <div class="dashboard-container">
        <h2>Xin chào, <?php echo htmlspecialchars($name); ?>!</h2>
        <p>Email: <?php echo htmlspecialchars($email ? $email : 'Chưa cập nhật'); ?></p>
        <p class="role-title"><i class="fas fa-crown"></i> Vai trò: Admin (Quản trị viên)</p>
        <div class="lms-features-grid" style="margin-top:32px;">
            <a href="/SDLC/admin/users.php" class="lms-feature-card">
                <div class="lms-feature-icon"><i class="fas fa-users"></i></div>
                <div class="lms-feature-title">Quản lý người dùng</div>
                <div class="lms-feature-desc">Tạo, chỉnh sửa, xóa tài khoản giảng viên và sinh viên.</div>
            </a>
            <a href="/SDLC/admin/users.php?filter=instructor" class="lms-feature-card">
                <div class="lms-feature-icon"><i class="fas fa-chalkboard-teacher"></i></div>
                <div class="lms-feature-title">Quản lý giảng viên</div>
                <div class="lms-feature-desc">Xem danh sách và quản lý tài khoản giảng viên.</div>
            </a>
            <a href="/SDLC/admin/users.php?filter=student" class="lms-feature-card">
                <div class="lms-feature-icon"><i class="fas fa-user-graduate"></i></div>
                <div class="lms-feature-title">Quản lý sinh viên</div>
                <div class="lms-feature-desc">Xem danh sách và quản lý tài khoản sinh viên.</div>
            </a>
            <a href="/SDLC/admin/users.php?action=create" class="lms-feature-card">
                <div class="lms-feature-icon"><i class="fas fa-user-plus"></i></div>
                <div class="lms-feature-title">Tạo tài khoản mới</div>
                <div class="lms-feature-desc">Thêm người dùng mới vào hệ thống.</div>
            </a>
        </div>
    </div> 