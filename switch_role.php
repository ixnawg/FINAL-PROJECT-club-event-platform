<?php
// switch_role.php
require_once __DIR__ . '/config/db.php';

if (isset($_GET['user_id'])) {
    $userId = (int)$_GET['user_id'];
    
    // Tìm người dùng trong database
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['student_id'] = $user['student_id'];
        $_SESSION['club_id'] = $user['club_id'];
        
        // Điều hướng đến đúng dashboard hoặc trang trước đó
        if (isset($_GET['redirect_to_inspector'])) {
            header("Location: db_inspector.php");
            exit;
        }
        
        switch ($user['role']) {
            case 'ctsv_admin':
                header("Location: ctsv_dashboard.php");
                break;
            case 'club_admin':
                header("Location: club_dashboard.php");
                break;
            case 'student':
            default:
                header("Location: student_dashboard.php");
                break;
        }
        exit;
    }
}

// Nếu không có tham số hợp lệ, quay về trang chủ
header("Location: index.php");
exit;
?>
