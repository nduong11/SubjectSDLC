<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$name = $_SESSION['name'];
$email = isset($_SESSION['email']) ? $_SESSION['email'] : '';
?>
    <div class="dashboard-container">
        <div class="welcome-section">
            <h2>Xin chào, <?php echo htmlspecialchars($name); ?>! 👋</h2>
            <p class="user-info">Email: <?php echo htmlspecialchars($email ? $email : 'Chưa cập nhật'); ?></p>
            <p class="role-title"><i class="fas fa-user-graduate"></i> Vai trò: Student (Sinh viên)</p>
            <p class="welcome-message">Chào mừng bạn đến với hệ thống quản lý học tập. Dưới đây là tổng quan về hoạt động học tập của bạn.</p>
        </div>
        
        <?php
        // Lấy thống kê nhanh cho student
        $total_enrolled_courses = 0;
        $total_quiz_attempts = 0;
        $total_assignments_submitted = 0;
        $avg_quiz_score = 0;
        $avg_assignment_score = 0;
        $recent_activities = null;
        
        // Thử kết nối database nếu có
        try {
            require_once dirname(__DIR__) . '/db.php';
            $student_id = $_SESSION['user_id'];
            
            // Thống kê khóa học đã đăng ký
            try {
                $courses_sql = "SELECT COUNT(*) as total_courses FROM enrollment WHERE userID = ?";
                $stmt = $conn->prepare($courses_sql);
                $stmt->bind_param('i', $student_id);
                $stmt->execute();
                $total_enrolled_courses = $stmt->get_result()->fetch_assoc()['total_courses'];
            } catch (Exception $e) {
                $total_enrolled_courses = 0;
            }
            
            // Thống kê quiz attempts
            try {
                $quiz_sql = "SELECT COUNT(*) as total_attempts, AVG(score) as avg_score FROM attempt WHERE userID = ?";
                $stmt = $conn->prepare($quiz_sql);
                $stmt->bind_param('i', $student_id);
                $stmt->execute();
                $quiz_result = $stmt->get_result()->fetch_assoc();
                $total_quiz_attempts = $quiz_result['total_attempts'];
                $avg_quiz_score = round($quiz_result['avg_score'], 1);
            } catch (Exception $e) {
                $total_quiz_attempts = 0;
                $avg_quiz_score = 0;
            }
            
            // Thống kê assignment submissions
            try {
                $assignment_sql = "SELECT COUNT(*) as total_submissions, AVG(score) as avg_score FROM submission WHERE userID = ?";
                $stmt = $conn->prepare($assignment_sql);
                $stmt->bind_param('i', $student_id);
                $stmt->execute();
                $assignment_result = $stmt->get_result()->fetch_assoc();
                $total_assignments_submitted = $assignment_result['total_submissions'];
                $avg_assignment_score = round($assignment_result['avg_score'], 1);
            } catch (Exception $e) {
                $total_assignments_submitted = 0;
                $avg_assignment_score = 0;
            }
            
            // Lấy hoạt động gần đây
            try {
                $recent_activities_sql = "
                    (SELECT 'quiz' as type, q.title as title, c.title as course_title, at.score as score, at.attempt_Date as date
                     FROM attempt at
                     JOIN quiz q ON at.quizID = q.quizID
                     JOIN course c ON q.courseID = c.courseID
                     WHERE at.userID = ?
                     ORDER BY at.attempt_Date DESC
                     LIMIT 3)
                    UNION
                    (SELECT 'assignment' as type, a.title as title, c.title as course_title, s.score as score, s.submission_date as date
                     FROM submission s
                     JOIN assignment a ON s.assignmentID = a.assignmentID
                     JOIN course c ON a.courseID = c.courseID
                     WHERE s.userID = ?
                     ORDER BY s.submission_date DESC
                     LIMIT 3)
                    ORDER BY date DESC
                    LIMIT 5
                ";
                $stmt = $conn->prepare($recent_activities_sql);
                $stmt->bind_param('ii', $student_id, $student_id);
                $stmt->execute();
                $recent_activities = $stmt->get_result();
                if (!$recent_activities) {
                    $recent_activities = null;
                }
            } catch (Exception $e) {
                $recent_activities = null;
            }
        } catch (Exception $e) {
            // Nếu không kết nối được database, sử dụng giá trị mặc định
            $total_enrolled_courses = 0;
            $total_quiz_attempts = 0;
            $total_assignments_submitted = 0;
            $avg_quiz_score = 0;
            $avg_assignment_score = 0;
            $recent_activities = null;
        }
        ?>
        
        <!-- Thống kê nhanh -->
        <div class="quick-stats" style="margin: 24px 0;">
            <div class="stats-row">
                <div class="stat-item">
                    <div class="stat-icon"><i class="fas fa-book"></i></div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $total_enrolled_courses; ?></div>
                        <div class="stat-label">Khóa học đã đăng ký</div>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $total_quiz_attempts; ?></div>
                        <div class="stat-label">Lần làm Quiz</div>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon"><i class="fas fa-tasks"></i></div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $total_assignments_submitted; ?></div>
                        <div class="stat-label">Bài tập đã nộp</div>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon"><i class="fas fa-bullseye"></i></div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $avg_quiz_score; ?></div>
                        <div class="stat-label">Điểm Quiz TB</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Hoạt động gần đây -->
        <div class="recent-activities" style="margin: 24px 0;">
            <h3 style="color: #1f2937; margin-bottom: 16px; font-size: 1.25rem;"><i class="fas fa-clock"></i> Hoạt động gần đây</h3>
            <div class="activities-list">
                <?php if ($recent_activities && $recent_activities->num_rows > 0): ?>
                    <?php while ($activity = $recent_activities->fetch_assoc()): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <?php echo $activity['type'] === 'quiz' ? '<i class="fas fa-clipboard-list"></i>' : '<i class="fas fa-tasks"></i>'; ?>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title"><?php echo htmlspecialchars($activity['title']); ?></div>
                                <div class="activity-subtitle"><?php echo htmlspecialchars($activity['course_title']); ?></div>
                                <div class="activity-meta">
                                    <span class="activity-score">Điểm: <?php echo $activity['score']; ?></span>
                                    <span class="activity-date"><?php echo date('d/m/Y', strtotime($activity['date'])); ?></span>
                                </div>
                            </div>
                            <div class="activity-link">
                                <a href="/SDLC/student/<?php echo $activity['type'] === 'quiz' ? 'quizzes.php' : 'assignments.php'; ?>" class="btn-small">Xem</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-activities">
                        <p>Chưa có hoạt động nào</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="lms-features-grid" style="margin-top:32px;">
            <a href="/SDLC/student/courses.php" class="lms-feature-card">
                <div class="lms-feature-icon"><i class="fas fa-book"></i></div>
                <div class="lms-feature-title">Quản lý khóa học</div>
                <div class="lms-feature-desc">Đăng ký, xem danh sách khóa học và theo dõi tiến độ học tập.</div>
            </a>
            <a href="/SDLC/student/quizzes.php" class="lms-feature-card">
                <div class="lms-feature-icon"><i class="fas fa-clipboard-list"></i></div>
                <div class="lms-feature-title">Làm bài Quiz</div>
                <div class="lms-feature-desc">Làm bài kiểm tra trực tuyến, xem kết quả và điểm số.</div>
            </a>
            <a href="/SDLC/student/assignments.php" class="lms-feature-card">
                <div class="lms-feature-icon"><i class="fas fa-tasks"></i></div>
                <div class="lms-feature-title">Nộp bài tập</div>
                <div class="lms-feature-desc">Xem danh sách bài tập, nộp file và theo dõi điểm số.</div>
            </a>
            <a href="/SDLC/student/analytics.php" class="lms-feature-card">
                <div class="lms-feature-icon"><i class="fas fa-chart-line"></i></div>
                <div class="lms-feature-title">Phân tích học tập</div>
                <div class="lms-feature-desc">Xem thống kê, báo cáo tiến độ và kết quả học tập.</div>
            </a>
        </div>
    </div>
    
    <style>
    .welcome-section {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 24px;
        border-radius: 12px;
        margin-bottom: 24px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        position: relative;
        overflow: hidden;
    }
    
    .welcome-section::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.1);
        z-index: 1;
    }
    
    .welcome-section > * {
        position: relative;
        z-index: 2;
    }
    
    .welcome-section h2 {
        margin: 0 0 8px 0;
        font-size: 1.75rem;
        font-weight: 700;
        color: white;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
    }
    
    .welcome-section .user-info {
        margin: 4px 0;
        opacity: 0.95;
        font-size: 0.875rem;
        color: white;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
    }
    
    .welcome-section .role-title {
        margin: 8px 0;
        font-weight: 600;
        font-size: 1rem;
        color: white;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
    }
    
    .welcome-section .welcome-message {
        margin: 12px 0 0 0;
        opacity: 0.9;
        font-size: 0.875rem;
        line-height: 1.5;
        color: white;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
    }
    
    .quick-stats {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        border: 1px solid #e5e7eb;
    }
    
    .stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 20px;
    }
    
    .stat-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 16px;
        background: #f9fafb;
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    
    .stat-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    
    .stat-item .stat-icon {
        font-size: 1.5rem;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #6366f1;
        color: white;
        border-radius: 8px;
    }
    
    .stat-item .stat-content {
        flex: 1;
    }
    
    .stat-item .stat-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1f2937;
        line-height: 1;
    }
    
    .stat-item .stat-label {
        color: #6b7280;
        font-size: 0.875rem;
        margin-top: 2px;
    }
    
    .recent-activities {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        border: 1px solid #e5e7eb;
    }
    
    .activities-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    
    .activity-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px;
        background: #f9fafb;
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        transition: background-color 0.2s;
    }
    
    .activity-item:hover {
        background: #f3f4f6;
    }
    
    .activity-icon {
        font-size: 1.25rem;
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #6366f1;
        color: white;
        border-radius: 6px;
    }
    
    .activity-content {
        flex: 1;
    }
    
    .activity-title {
        font-weight: 600;
        color: #1f2937;
        font-size: 0.875rem;
        margin-bottom: 2px;
    }
    
    .activity-subtitle {
        color: #6b7280;
        font-size: 0.75rem;
        margin-bottom: 4px;
    }
    
    .activity-meta {
        display: flex;
        gap: 12px;
        font-size: 0.75rem;
    }
    
    .activity-score {
        color: #059669;
        font-weight: 500;
    }
    
    .activity-date {
        color: #6b7280;
    }
    
    .activity-link .btn-small {
        background: #60a5fa;
        color: #1e40af;
        padding: 4px 8px;
        border-radius: 4px;
        text-decoration: none;
        font-size: 0.75rem;
        font-weight: 500;
    }
    
    .no-activities {
        text-align: center;
        color: #6b7280;
        font-style: italic;
        padding: 20px;
    }
    
    @media (max-width: 768px) {
        .stats-row {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .stat-item {
            flex-direction: column;
            text-align: center;
        }
        
        .stat-item .stat-icon {
            margin-bottom: 8px;
        }
        
        .activity-item {
            flex-direction: column;
            text-align: center;
            gap: 8px;
        }
        
        .activity-link {
            align-self: stretch;
        }
        
        .activity-link .btn-small {
            display: block;
            text-align: center;
        }
        
        .activity-meta {
            flex-direction: column;
            gap: 4px;
        }
    }
    </style> 