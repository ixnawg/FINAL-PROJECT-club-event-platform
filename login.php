<?php
// login.php
require_once __DIR__ . '/config/db.php';

// Nếu đã đăng nhập rồi, tự động chuyển hướng
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'ctsv_admin') {
        header("Location: ctsv_dashboard.php");
    } elseif ($_SESSION['role'] === 'club_admin') {
        header("Location: club_dashboard.php");
    } else {
        header("Location: student_dashboard.php");
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    if (!empty($username) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['student_id'] = $user['student_id'];
            $_SESSION['club_id'] = $user['club_id'];
            
            // Chuyển hướng theo vai trò
            if ($user['role'] === 'ctsv_admin') {
                header("Location: ctsv_dashboard.php");
            } elseif ($user['role'] === 'club_admin') {
                header("Location: club_dashboard.php");
            } else {
                header("Location: student_dashboard.php");
            }
            exit;
        } else {
            $error = 'Tên đăng nhập hoặc mật khẩu không chính xác!';
        }
    } else {
        $error = 'Vui lòng điền đầy đủ tên đăng nhập và mật khẩu!';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - Hệ thống Quản lý Sự kiện & CLB</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

    <div class="container">
        <div class="login-card">
            <div class="login-header">
                <div class="app-logo-icon" style="margin: 0 auto 15px auto;">E</div>
                <h2>Đăng Nhập</h2>
                <p style="color: var(--neutral-body); font-size: 0.88rem; margin-top: 5px;">Hệ thống Quản lý Sự kiện & CLB Sinh viên</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <span>⚠️</span> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form action="login.php" method="POST">
                <div class="form-group">
                    <label class="form-label" for="username">Tên đăng nhập</label>
                    <input type="text" id="username" name="username" class="form-control" placeholder="Nhập tên đăng nhập (ví dụ: sv_nam, bcn_it, ctsv)" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Mật khẩu</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Nhập mật khẩu (mặc định: 123456)" required>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 1rem;">Đăng Nhập</button>
            </form>
            
            <div style="text-align: center; margin-top: 15px; font-size: 0.9rem;">
                Chưa có tài khoản? <a href="register.php" style="color: var(--primary); text-decoration: none; font-weight: 600;">Đăng ký thành viên mới</a>
            </div>
            
            <div class="quick-login-section">
                <h4>Đăng nhập nhanh thử nghiệm</h4>
                <div class="quick-login-grid">
                    <button class="quick-login-btn" onclick="location.href='switch_role.php?user_id=4'">
                        <div class="quick-login-btn-info">
                            <span class="quick-login-btn-name">Lê Văn Nam</span>
                            <span class="quick-login-btn-role">Mã SV: SV001</span>
                        </div>
                        <span class="quick-login-btn-badge">Sinh viên</span>
                    </button>
                    
                    <button class="quick-login-btn" onclick="location.href='switch_role.php?user_id=2'">
                        <div class="quick-login-btn-info">
                            <span class="quick-login-btn-name">Nguyễn Văn A</span>
                            <span class="quick-login-btn-role">Chủ nhiệm CLB Tin học</span>
                        </div>
                        <span class="quick-login-btn-badge">BCN CLB</span>
                    </button>
                    
                    <button class="quick-login-btn" onclick="location.href='switch_role.php?user_id=1'">
                        <div class="quick-login-btn-info">
                            <span class="quick-login-btn-name">Cán bộ Phòng CTSV</span>
                            <span class="quick-login-btn-role">Quản trị viên toàn hệ thống</span>
                        </div>
                        <span class="quick-login-btn-badge">Phòng CTSV</span>
                    </button>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 20px;">
                <a href="index.php" style="color: var(--primary); text-decoration: none; font-weight: 600; font-size: 0.9rem;">← Quay lại Trang chủ</a>
            </div>
        </div>
    </div>

</body>
</html>
