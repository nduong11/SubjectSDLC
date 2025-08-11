<?php
// Xác định đường dẫn CSS dựa trên vị trí file hiện tại
$css_path = '';
if (strpos($_SERVER['SCRIPT_NAME'], '/admin/') !== false || 
    strpos($_SERVER['SCRIPT_NAME'], '/instructor/') !== false || 
    strpos($_SERVER['SCRIPT_NAME'], '/student/') !== false) {
    $css_path = '../assets/css/style_v2.css';
} else {
    $css_path = './assets/css/style_v2.css';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDLC System</title>
    <link rel="stylesheet" href="<?php echo $css_path; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script>
    // Hiện/ẩn popup login/register
    function showModal(id) {
        document.getElementById(id).classList.add('show');
        document.body.classList.add('modal-open');
    }
    function hideModal(id) {
        document.getElementById(id).classList.remove('show');
        document.body.classList.remove('modal-open');
    }
    document.addEventListener('DOMContentLoaded', function() {
        var loginModal = document.getElementById('loginModal');
        var registerModal = document.getElementById('registerModal');
        var openLoginBtn = document.getElementById('openLoginBtn');
        var openRegisterBtn = document.getElementById('openRegisterBtn');
        var openRegisterBtn2 = document.getElementById('openRegisterBtn2');
        var showRegisterFromLogin = document.getElementById('showRegisterFromLogin');
        var showLoginFromRegister = document.getElementById('showLoginFromRegister');
        if(openLoginBtn) openLoginBtn.onclick = function(e){ e.preventDefault(); showModal('loginModal'); };
        if(openRegisterBtn) openRegisterBtn.onclick = function(e){ e.preventDefault(); showModal('registerModal'); };
        if(openRegisterBtn2) openRegisterBtn2.onclick = function(e){ e.preventDefault(); showModal('registerModal'); };
        if(showRegisterFromLogin) showRegisterFromLogin.onclick = function(e){ e.preventDefault(); hideModal('loginModal'); showModal('registerModal'); };
        if(showLoginFromRegister) showLoginFromRegister.onclick = function(e){ e.preventDefault(); hideModal('registerModal'); showModal('loginModal'); };
        // Đóng modal khi click ra ngoài
        window.onclick = function(event) {
            if (event.target === loginModal) hideModal('loginModal');
            if (event.target === registerModal) hideModal('registerModal');
        }
        // Event delegation cho nút đóng (x)
        document.body.addEventListener('click', function(e) {
            if (e.target.classList.contains('close')) {
                var modal = e.target.closest('.modal');
                if (modal) hideModal(modal.id);
            }
        });
    });
    </script>
</head>
<body>
<?php
function getUserRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}
?>
<header class="main-header">
    <div class="header-content">
        <div class="logo">
            <a href="<?php echo isset($_SESSION['user_id']) ? '/SDLC/dashboard.php' : '/SDLC/index.php'; ?>">
                SDLC System
                <img src="https://btec.fpt.edu.vn/wp-content/uploads/2024/06/Logo-Btec-2-1-1.png" alt="BTEC FPT Logo" class="btec-logo">
            </a>
        </div>
        <!-- Nút hamburger cho mobile -->
        <button id="mobileMenuBtn" class="hamburger" aria-label="Mở menu" type="button">
            <i class="fa-solid fa-bars"></i>
        </button>
        <nav id="mainNav">
        <?php if (!isset($_SESSION['user_id'])): ?>
            <a href="#" id="openLoginBtn">Đăng nhập</a>
            <a href="#" id="openRegisterBtn">Đăng ký</a>
        <?php else: ?>
            <?php $role = getUserRole(); ?>
            <?php if ($role === 'admin'): ?>
                <a href="/SDLC/dashboard.php">Dashboard</a>
                <a href="/SDLC/admin/users.php">Quản lý người dùng</a>
                <a href="/SDLC/includes/logout.php">Đăng xuất</a>
            <?php elseif ($role === 'instructor'): ?>
                <a href="/SDLC/dashboard.php">Dashboard</a>
                <a href="/SDLC/instructor/courses.php">Quản lý khóa học</a>
                <a href="/SDLC/instructor/quizzes.php">Quản lý Quiz</a>
                <a href="/SDLC/instructor/assignments.php">Quản lý Assignment</a>
                <a href="/SDLC/instructor/analytics.php">Phân tích</a>
                <a href="/SDLC/includes/logout.php">Đăng xuất</a>
            <?php elseif ($role === 'student'): ?>
                <a href="/SDLC/dashboard.php">Dashboard</a>
                <a href="/SDLC/student/courses.php">Khóa học của tôi</a>
                <a href="/SDLC/student/quizzes.php">Làm Quiz</a>
                <a href="/SDLC/student/assignments.php">Bài tập</a>
                <a href="/SDLC/student/analytics.php">Phân tích</a>
                <a href="/SDLC/includes/logout.php">Đăng xuất</a>
            <?php else: ?>
                <a href="/SDLC/dashboard.php">Dashboard</a>
                <a href="/SDLC/includes/logout.php">Đăng xuất</a>
            <?php endif; ?>
        <?php endif; ?>
        </nav>
        <!-- Popup nav cho mobile -->
        <div id="mobileNavPopup" class="mobile-nav-popup">
            <div class="mobile-nav-arrow"></div>
            <div class="mobile-nav-list">
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="#" id="openLoginBtnMobile">Đăng nhập</a>
                    <a href="#" id="openRegisterBtnMobile">Đăng ký</a>
                <?php else: ?>
                    <?php $role = getUserRole(); ?>
                    <?php if ($role === 'admin'): ?>
                        <a href="/SDLC/dashboard.php">Dashboard</a>
                        <a href="/SDLC/admin/users.php">Quản lý người dùng</a>
                        <a href="/SDLC/includes/logout.php">Đăng xuất</a>
                    <?php elseif ($role === 'instructor'): ?>
                        <a href="/SDLC/dashboard.php">Dashboard</a>
                        <a href="/SDLC/instructor/courses.php">Quản lý khóa học</a>
                        <a href="/SDLC/instructor/quizzes.php">Quản lý Quiz</a>
                        <a href="/SDLC/instructor/assignments.php">Quản lý Assignment</a>
                        <a href="/SDLC/instructor/analytics.php">Phân tích</a>
                        <a href="/SDLC/includes/logout.php">Đăng xuất</a>
                    <?php elseif ($role === 'student'): ?>
                        <a href="/SDLC/dashboard.php">Dashboard</a>
                        <a href="/SDLC/student/courses.php">Khóa học của tôi</a>
                        <a href="/SDLC/student/quizzes.php">Làm Quiz</a>
                        <a href="/SDLC/student/assignments.php">Bài tập</a>
                        <a href="/SDLC/student/analytics.php">Phân tích</a>
                        <a href="/SDLC/includes/logout.php">Đăng xuất</a>
                    <?php else: ?>
                        <a href="/SDLC/dashboard.php">Dashboard</a>
                        <a href="/SDLC/includes/logout.php">Đăng xuất</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var btn = document.getElementById('mobileMenuBtn');
    var popup = document.getElementById('mobileNavPopup');
    var arrow = document.querySelector('.mobile-nav-arrow');
    function closePopup(e) {
        if (!popup.contains(e.target) && e.target !== btn) {
            popup.classList.remove('show');
            btn.classList.remove('active');
            btn.setAttribute('aria-expanded', 'false');
            document.removeEventListener('click', closePopup);
        }
    }
    btn && btn.addEventListener('click', function(e) {
        e.stopPropagation();
        if (popup.classList.contains('show')) {
            popup.classList.remove('show');
            btn.classList.remove('active');
            btn.setAttribute('aria-expanded', 'false');
            document.removeEventListener('click', closePopup);
        } else {
            // Đặt vị trí popup ngay dưới nút hamburger, căn phải
            var rect = btn.getBoundingClientRect();
            popup.style.top = (rect.bottom + 8 + window.scrollY) + 'px';
            popup.style.left = 'auto';
            popup.style.right = '8px';
            popup.classList.add('show');
            btn.classList.add('active');
            btn.setAttribute('aria-expanded', 'true');
            document.addEventListener('click', closePopup);
        }
    });
    // Đăng nhập/Đăng ký trên mobile gọi modal
    var loginBtnMobile = document.getElementById('openLoginBtnMobile');
    var registerBtnMobile = document.getElementById('openRegisterBtnMobile');
    if(loginBtnMobile) loginBtnMobile.onclick = function(e){ e.preventDefault(); showModal('loginModal'); popup.classList.remove('show'); };
    if(registerBtnMobile) registerBtnMobile.onclick = function(e){ e.preventDefault(); showModal('registerModal'); popup.classList.remove('show'); };
});
</script> 