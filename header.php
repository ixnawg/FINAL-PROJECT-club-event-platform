<?php
// header.php
require_once __DIR__ . '/config/db.php';

// Xác định trang hiện tại để đánh dấu active trong menu
$currentPage = basename($_SERVER['PHP_SELF']);

// Kiểm tra quyền đăng nhập nếu không phải trang chủ hoặc trang đăng nhập
if (!isset($_SESSION['user_id']) && $currentPage !== 'index.php' && $currentPage !== 'login.php') {
    header("Location: login.php");
    exit;
}

$currentUser = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $currentUser = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ thống Quản lý Sự kiện & CLB Sinh viên</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

    <!-- Floating Role Switcher Bar (Dành cho Giáo viên chấm bài / Người kiểm thử) -->
    <div class="role-switcher-bar no-print">
        <div class="role-switcher-title">
            <span>MÔ PHỎNG</span> Bảng điều khiển thử nghiệm nhanh:
        </div>
        <div class="role-buttons">
            <a href="switch_role.php?user_id=4" class="role-btn <?php echo (isset($_SESSION['role']) && $_SESSION['role'] === 'student' && $_SESSION['username'] === 'sv_nam') ? 'active' : ''; ?>">
                🎓 Sinh viên (Nam)
            </a>
            <a href="switch_role.php?user_id=5" class="role-btn <?php echo (isset($_SESSION['role']) && $_SESSION['role'] === 'student' && $_SESSION['username'] === 'sv_hoa') ? 'active' : ''; ?>">
                🎓 Sinh viên (Hoa)
            </a>
            <a href="switch_role.php?user_id=2" class="role-btn <?php echo (isset($_SESSION['role']) && $_SESSION['role'] === 'club_admin' && $_SESSION['club_id'] == 1) ? 'active' : ''; ?>">
                💻 BCN CLB Tin Học
            </a>
            <a href="switch_role.php?user_id=3" class="role-btn <?php echo (isset($_SESSION['role']) && $_SESSION['role'] === 'club_admin' && $_SESSION['club_id'] == 2) ? 'active' : ''; ?>">
                🗣️ BCN CLB Tiếng Anh
            </a>
            <a href="switch_role.php?user_id=1" class="role-btn <?php echo (isset($_SESSION['role']) && $_SESSION['role'] === 'ctsv_admin') ? 'active' : ''; ?>">
                🏢 Phòng CTSV
            </a>
            <a href="db_inspector.php" class="role-btn inspector <?php echo ($currentPage === 'db_inspector.php') ? 'active' : ''; ?>">
                🔍 Xem 9 bảng DB
            </a>
        </div>
    </div>

    <!-- App Container -->
    <div class="container">
        <!-- Main Application Header -->
        <header class="app-header no-print">
            <div class="app-logo-group">
                <div class="app-logo-icon">E</div>
                <div class="app-title">
                    <h1>Club & Event Platform</h1>
                    <p>Cổng thông tin câu lạc bộ và quản lý hoạt động ngoại khóa</p>
                </div>
            </div>
            
            <div class="app-nav-actions">
                <?php if ($currentUser): ?>
                    <div class="user-badge">
                        <div class="user-avatar">
                            <?php 
                                $words = explode(' ', $currentUser['full_name']);
                                $lastWord = end($words);
                                echo mb_substr($lastWord, 0, 1, 'utf-8');
                            ?>
                        </div>
                        <div class="user-info">
                            <span class="user-name"><?php echo htmlspecialchars($currentUser['full_name']); ?></span>
                            <span class="user-role-label">
                                <?php 
                                    if ($currentUser['role'] === 'ctsv_admin') echo 'Cán bộ CTSV';
                                    elseif ($currentUser['role'] === 'club_admin') echo 'Bản chủ nhiệm CLB';
                                    else echo 'Sinh viên (' . htmlspecialchars($currentUser['student_id']) . ')';
                                ?>
                            </span>
                        </div>
                        <a href="logout.php" class="btn btn-secondary btn-sm" style="margin-left: 10px; padding: 4px 10px; border-radius: 50px;">Đăng xuất</a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary">Đăng nhập</a>
                <?php endif; ?>
            </div>
        </header>
