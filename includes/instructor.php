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
        <p class="role-title"><i class="fas fa-chalkboard-teacher"></i> Vai trò: Instructor (Giảng viên)</p>
            <p class="welcome-message">Chào mừng bạn đến với hệ thống quản lý học tập. Dưới đây là tổng quan về hoạt động của bạn.</p>
        </div>
        
        <?php
        // Lấy thống kê nhanh cho instructor
        $total_courses = 0;
        $total_students = 0;
        $total_quizzes = 0;
        $total_assignments = 0;
        $recent_activities = null;
        
        // Thử kết nối database nếu có
        try {
            require_once dirname(__DIR__) . '/db.php';
            $instructor_id = $_SESSION['user_id'];
            
            // Thống kê khóa học
            try {
                $courses_sql = "SELECT COUNT(*) as total_courses FROM course";
                $courses_result = $conn->query($courses_sql);
                $total_courses = $courses_result ? $courses_result->fetch_assoc()['total_courses'] : 0;
            } catch (Exception $e) {
                $total_courses = 0;
            }
            
            // Thống kê sinh viên
            try {
                $students_sql = "SELECT COUNT(DISTINCT e.userID) as total_students FROM enrollment e";
                $students_result = $conn->query($students_sql);
                $total_students = $students_result ? $students_result->fetch_assoc()['total_students'] : 0;
            } catch (Exception $e) {
                $total_students = 0;
            }
            
            // Thống kê quiz
            try {
                $quizzes_sql = "SELECT COUNT(*) as total_quizzes FROM quiz";
                $quizzes_result = $conn->query($quizzes_sql);
                $total_quizzes = $quizzes_result ? $quizzes_result->fetch_assoc()['total_quizzes'] : 0;
            } catch (Exception $e) {
                $total_quizzes = 0;
            }
            
            // Thống kê assignment
            try {
                $assignments_sql = "SELECT COUNT(*) as total_assignments FROM assignment";
                $assignments_result = $conn->query($assignments_sql);
                $total_assignments = $assignments_result ? $assignments_result->fetch_assoc()['total_assignments'] : 0;
            } catch (Exception $e) {
                $total_assignments = 0;
            }
            
            // Lấy hoạt động gần đây
            try {
                $recent_activities_sql = "
                    SELECT 'course' as type, c.title as title, c.courseID as id, 'Khóa học mới được tạo' as action
                    FROM course c 
                    ORDER BY c.courseID DESC 
                    LIMIT 3
                ";
                $recent_activities = $conn->query($recent_activities_sql);
                if (!$recent_activities) {
                    $recent_activities = null;
                }
            } catch (Exception $e) {
                $recent_activities = null;
            }
        } catch (Exception $e) {
            // Nếu không kết nối được database, sử dụng giá trị mặc định
            $total_courses = 0;
            $total_students = 0;
            $total_quizzes = 0;
            $total_assignments = 0;
            $recent_activities = null;
        }
        ?>
        
        <!-- Thống kê nhanh -->
        <div class="quick-stats" style="margin: 24px 0;">
            <div class="stats-row">
                <div class="stat-item">
                    <div class="stat-icon"><i class="fas fa-book"></i></div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $total_courses; ?></div>
                        <div class="stat-label">Khóa học</div>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $total_students; ?></div>
                        <div class="stat-label">Sinh viên</div>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $total_quizzes; ?></div>
                        <div class="stat-label">Quiz</div>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon"><i class="fas fa-tasks"></i></div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $total_assignments; ?></div>
                        <div class="stat-label">Assignment</div>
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
                                <?php echo $activity['type'] === 'course' ? '<i class="fas fa-book"></i>' : '<i class="fas fa-clipboard-list"></i>'; ?>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title"><?php echo htmlspecialchars($activity['title']); ?></div>
                                <div class="activity-action"><?php echo $activity['action']; ?></div>
                            </div>
                            <div class="activity-link">
                                <a href="/SDLC/instructor/courses.php" class="btn-small">Xem</a>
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
            <a href="/SDLC/instructor/courses.php" class="lms-feature-card">
                <div class="lms-feature-icon"><i class="fas fa-book"></i></div>
                <div class="lms-feature-title">Quản lý khóa học</div>
                <div class="lms-feature-desc">Tạo, chỉnh sửa, xóa khóa học. Xem danh sách sinh viên đăng ký.</div>
            </a>
            <a href="/SDLC/instructor/quizzes.php" class="lms-feature-card">
                <div class="lms-feature-icon"><i class="fas fa-clipboard-list"></i></div>
                <div class="lms-feature-title">Quản lý Quiz</div>
                <div class="lms-feature-desc">Tạo quiz, thêm câu hỏi, xem kết quả làm bài của sinh viên.</div>
            </a>
            <a href="/SDLC/instructor/assignments.php" class="lms-feature-card">
                <div class="lms-feature-icon"><i class="fas fa-tasks"></i></div>
                <div class="lms-feature-title">Quản lý Assignment</div>
                <div class="lms-feature-desc">Tạo bài tập, chấm điểm, xem bài nộp của sinh viên.</div>
            </a>
            <a href="/SDLC/instructor/analytics.php" class="lms-feature-card">
                <div class="lms-feature-icon"><i class="fas fa-chart-line"></i></div>
                <div class="lms-feature-title">Phân tích & Báo cáo</div>
                <div class="lms-feature-desc">Xem thống kê, báo cáo kết quả học tập tổng quan.</div>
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
        }
        
        .activity-action {
            color: #6b7280;
            font-size: 0.75rem;
            margin-top: 2px;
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
        }
    </style> 