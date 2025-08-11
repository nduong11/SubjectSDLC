<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
include 'includes/header.php';
?>
<main class="lms-hero">
  <!-- Hero Section -->
  <section class="lms-hero-content">
    <div class="hero-badge">
      <i class="fas fa-star"></i>
      <span>Nền tảng LMS hàng đầu Việt Nam</span>
    </div>
    <h1 class="lms-hero-title">Nền tảng <span>LMS</span> Đại học</h1>
    <p class="lms-hero-desc">Quản lý học tập, kết nối giảng viên & sinh viên, theo dõi tiến độ và phát triển bản thân trên một nền tảng duy nhất.</p>
    <div class="hero-cta-group">
      <a href="#" id="openRegisterBtn2" class="lms-cta-btn primary">Bắt đầu ngay <span class="lms-cta-icon">→</span></a>
      <a href="#features" class="lms-cta-btn secondary">Tìm hiểu thêm <i class="fas fa-arrow-down"></i></a>
    </div>
    <div class="hero-stats">
      <div class="stat-item">
        <span class="stat-number">10,000+</span>
        <span class="stat-label">Sinh viên</span>
      </div>
      <div class="stat-item">
        <span class="stat-number">500+</span>
        <span class="stat-label">Khóa học</span>
      </div>
      <div class="stat-item">
        <span class="stat-number">200+</span>
        <span class="stat-label">Giảng viên</span>
      </div>
    </div>
  </section>

  <!-- Features Grid Section -->
  <section id="features" class="lms-features-section">
    <div class="section-header">
      <h2 class="section-title">Tính năng nổi bật</h2>
      <p class="section-subtitle">Khám phá những công cụ mạnh mẽ giúp việc học tập trở nên hiệu quả hơn</p>
    </div>
    <div class="lms-features-grid">
      <div class="lms-feature-card">
        <div class="lms-feature-icon"><i class="fas fa-book"></i></div>
        <h3 class="lms-feature-title">Quản lý khóa học</h3>
        <p class="lms-feature-desc">Tổ chức, duyệt và cập nhật tài liệu học tập, quản lý đăng ký sinh viên dễ dàng.</p>
        <div class="feature-benefits">
          <span class="benefit-tag">Tài liệu đa phương tiện</span>
          <span class="benefit-tag">Lịch học thông minh</span>
        </div>
      </div>
      <div class="lms-feature-card">
        <div class="lms-feature-icon"><i class="fas fa-comments"></i></div>
        <h3 class="lms-feature-title">Tương tác sinh viên</h3>
        <p class="lms-feature-desc">Diễn đàn, nhắn tin, trao đổi trực tiếp với giảng viên, môi trường học tập cộng tác.</p>
        <div class="feature-benefits">
          <span class="benefit-tag">Chat real-time</span>
          <span class="benefit-tag">Diễn đàn thảo luận</span>
        </div>
      </div>
      <div class="lms-feature-card">
        <div class="lms-feature-icon"><i class="fas fa-clipboard-check"></i></div>
        <h3 class="lms-feature-title">Công cụ đánh giá</h3>
        <p class="lms-feature-desc">Tạo bài kiểm tra, bài tập, nộp bài và chấm điểm trực tuyến, theo dõi tiến độ học tập.</p>
        <div class="feature-benefits">
          <span class="benefit-tag">Quiz tự động</span>
          <span class="benefit-tag">Chấm điểm AI</span>
        </div>
      </div>
      <div class="lms-feature-card">
        <div class="lms-feature-icon"><i class="fas fa-chart-line"></i></div>
        <h3 class="lms-feature-title">Phân tích học tập</h3>
        <p class="lms-feature-desc">Thống kê, báo cáo hiệu quả khóa học, trực quan hóa tiến trình và kết quả học tập.</p>
        <div class="feature-benefits">
          <span class="benefit-tag">Báo cáo chi tiết</span>
          <span class="benefit-tag">Dashboard thông minh</span>
        </div>
      </div>
    </div>
  </section>

  <!-- How It Works Section -->
  <section class="how-it-works-section">
    <div class="section-header">
      <h2 class="section-title">Cách thức hoạt động</h2>
      <p class="section-subtitle">Chỉ với 3 bước đơn giản, bạn đã có thể bắt đầu hành trình học tập</p>
    </div>
    <div class="steps-container">
      <div class="step-item">
        <div class="step-number">1</div>
        <div class="step-icon"><i class="fas fa-user-plus"></i></div>
        <h3 class="step-title">Đăng ký tài khoản</h3>
        <p class="step-desc">Tạo tài khoản miễn phí với email và thông tin cá nhân cơ bản</p>
      </div>
      <div class="step-connector"></div>
      <div class="step-item">
        <div class="step-number">2</div>
        <div class="step-icon"><i class="fas fa-search"></i></div>
        <h3 class="step-title">Tìm khóa học</h3>
        <p class="step-desc">Khám phá hàng trăm khóa học từ các giảng viên hàng đầu</p>
      </div>
      <div class="step-connector"></div>
      <div class="step-item">
        <div class="step-number">3</div>
        <div class="step-icon"><i class="fas fa-graduation-cap"></i></div>
        <h3 class="step-title">Bắt đầu học</h3>
        <p class="step-desc">Tham gia khóa học và bắt đầu hành trình học tập của bạn</p>
      </div>
    </div>
  </section>

  <!-- Testimonials Section -->
  <section class="testimonials-section">
    <div class="section-header">
      <h2 class="section-title">Người dùng nói gì</h2>
      <p class="section-subtitle">Những phản hồi từ sinh viên và giảng viên đang sử dụng nền tảng</p>
    </div>
    <div class="testimonials-grid">
      <div class="testimonial-card">
        <div class="testimonial-content">
          <p>"Nền tảng LMS này đã thay đổi hoàn toàn cách tôi giảng dạy. Giao diện thân thiện và tính năng đầy đủ."</p>
        </div>
        <div class="testimonial-author">
          <div class="author-avatar">
            <i class="fas fa-user"></i>
          </div>
          <div class="author-info">
            <h4>TS. Nguyễn Văn An</h4>
            <span>Giảng viên Khoa CNTT</span>
          </div>
        </div>
      </div>
      <div class="testimonial-card">
        <div class="testimonial-content">
          <p>"Việc học trở nên dễ dàng hơn bao giờ hết. Tôi có thể học mọi lúc, mọi nơi và theo dõi tiến độ rõ ràng."</p>
        </div>
        <div class="testimonial-author">
          <div class="author-avatar">
            <i class="fas fa-user"></i>
          </div>
          <div class="author-info">
            <h4>Lê Thị Thúy</h4>
            <span>Sinh viên năm 3</span>
          </div>
        </div>
      </div>
      <div class="testimonial-card">
        <div class="testimonial-content">
          <p>"Tính năng tương tác giữa sinh viên và giảng viên rất tốt. Tôi có thể hỏi đáp trực tiếp và nhận phản hồi nhanh chóng."</p>
        </div>
        <div class="testimonial-author">
          <div class="author-avatar">
            <i class="fas fa-user"></i>
          </div>
          <div class="author-info">
            <h4>Trần Văn Cường</h4>
            <span>Sinh viên năm 2</span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Statistics Section -->
  <section class="statistics-section">
    <div class="stats-container">
      <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-users"></i></div>
        <div class="stat-content">
          <h3 class="stat-number">15,000+</h3>
          <p class="stat-label">Sinh viên đang học</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-book-open"></i></div>
        <div class="stat-content">
          <h3 class="stat-number">800+</h3>
          <p class="stat-label">Khóa học đa dạng</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-chalkboard-teacher"></i></div>
        <div class="stat-content">
          <h3 class="stat-number">300+</h3>
          <p class="stat-label">Giảng viên uy tín</p>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-award"></i></div>
        <div class="stat-content">
          <h3 class="stat-number">98%</h3>
          <p class="stat-label">Hài lòng từ người dùng</p>
        </div>
      </div>
    </div>
  </section>

  <!-- CTA Section -->
  <section class="cta-section">
    <div class="cta-content">
      <h2 class="cta-title">Sẵn sàng bắt đầu hành trình học tập?</h2>
      <p class="cta-desc">Tham gia cùng hàng nghìn sinh viên và giảng viên đang sử dụng nền tảng LMS của chúng tôi</p>
      <div class="cta-buttons">
        <a href="#" id="openRegisterBtn3" class="cta-btn primary">Đăng ký miễn phí</a>
        <a href="#" class="cta-btn secondary">Liên hệ tư vấn</a>
      </div>
    </div>
  </section>
</main>

<!-- Form Đăng nhập Modal -->
<div id="loginModal" class="modal">
  <form id="popupLoginForm" method="post" action="#" class="modal-content">
    <span class="close" id="closeLogin">&times;</span>
    <h2>Đăng nhập</h2>
    <div id="loginMessage"></div>
    <div class="input-icon-group"><span class="input-icon"><i class="fas fa-envelope"></i></span><input type="email" name="email" placeholder="Email" required></div>
    <div class="input-icon-group"><span class="input-icon"><i class="fas fa-lock"></i></span><input type="password" name="password" placeholder="Mật khẩu" required></div>
    <button type="submit">Đăng nhập</button>
    <p>Chưa có tài khoản? <a href="#" id="showRegisterFromLogin">Đăng ký</a></p>
  </form>
</div>

<!-- Form Đăng ký Modal -->
<div id="registerModal" class="modal">
  <form id="popupRegisterForm" method="post" action="#" class="modal-content">
    <span class="close" id="closeRegister">&times;</span>
    <h2>Đăng ký</h2>
    <div id="registerMessage"></div>
    <div class="input-icon-group"><span class="input-icon"><i class="fas fa-user"></i></span><input type="text" name="name" placeholder="Họ tên" required></div>
    <div class="input-icon-group"><span class="input-icon"><i class="fas fa-envelope"></i></span><input type="email" name="email" placeholder="Email" required></div>
    <div class="input-icon-group"><span class="input-icon"><i class="fas fa-lock"></i></span><input type="password" name="password" placeholder="Mật khẩu" required></div>
    <div class="input-icon-group"><span class="input-icon"><i class="fas fa-graduation-cap"></i></span><select name="role" required>
      <option value="Student">Sinh viên</option>
      <option value="Instructor">Giảng viên</option>
    </select></div>
    <button type="submit">Đăng ký</button>
    <p>Đã có tài khoản? <a href="#" id="showLoginFromRegister">Đăng nhập</a></p>
  </form>
</div>

<?php
include 'includes/footer.php';
?>

<div id="globalMessageBox" class="message-box" style="display:none;"></div>

<script>
function showGlobalMessage(msg, type = 'info') {
  const box = document.getElementById('globalMessageBox');
  box.textContent = msg;
  box.className = 'message-box ' + (type === 'success' ? 'success' : (type === 'error' ? 'error' : 'info'));
  box.style.display = 'block';
  setTimeout(() => { box.style.display = 'none'; }, 2000);
}

// Đăng ký AJAX
const registerForm = document.getElementById('popupRegisterForm');
if (registerForm) {
  registerForm.onsubmit = function(e) {
    e.preventDefault();
    const formData = new FormData(registerForm);
    fetch('includes/register_process.php', {
      method: 'POST',
      body: formData
    })
    .then(res => res.json())
    .then(data => {
      showGlobalMessage(data.message, data.success ? 'success' : 'error');
      if (data.success) {
        registerForm.reset();
        setTimeout(() => { document.getElementById('registerModal').classList.remove('show'); }, 1200);
      }
    })
    .catch(() => {
      showGlobalMessage('Lỗi kết nối máy chủ!', 'error');
    });
  }
}

// Đăng nhập AJAX
const loginForm = document.getElementById('popupLoginForm');
if (loginForm) {
  loginForm.onsubmit = function(e) {
    e.preventDefault();
    const formData = new FormData(loginForm);
    fetch('includes/login_process.php', {
      method: 'POST',
      body: formData
    })
    .then(res => res.json())
    .then(data => {
      showGlobalMessage(data.message, data.success ? 'success' : 'error');
      if (data.success) {
        setTimeout(() => { window.location.href = 'dashboard.php'; }, 1000);
      }
    })
    .catch(() => {
      showGlobalMessage('Lỗi kết nối máy chủ!', 'error');
    });
  }
}

// Smooth scrolling for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
  anchor.addEventListener('click', function (e) {
    e.preventDefault();
    const target = document.querySelector(this.getAttribute('href'));
    if (target) {
      target.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
      });
    }
  });
});

// Animation on scroll
const observerOptions = {
  threshold: 0.1,
  rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add('animate-in');
    }
  });
}, observerOptions);

// Observe elements for animation
document.querySelectorAll('.lms-feature-card, .step-item, .testimonial-card, .stat-card').forEach(el => {
  observer.observe(el);
});
</script> 