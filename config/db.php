<?php
// config/db.php
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'club_event_platform');

try {
    // Thử kết nối trực tiếp đến database
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    // Nếu lỗi do chưa có database, tự động tạo và import dữ liệu mẫu
    if ($e->getCode() == 1049) { // SQLSTATE[HY000] [1049] Unknown database
        try {
            $temp_pdo = new PDO("mysql:host=" . DB_HOST . ";charset=utf8mb4", DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            
            // Đọc file schema
            $schemaFile = dirname(__DIR__) . '/database/schema.sql';
            if (file_exists($schemaFile)) {
                $sql = file_get_contents($schemaFile);
                
                // Thực thi các câu lệnh SQL để khởi tạo database & bảng & dữ liệu mẫu
                $temp_pdo->exec($sql);
                
                // Thử kết nối lại
                $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
            } else {
                die("Không tìm thấy tệp tin schema.sql tại: " . htmlspecialchars($schemaFile));
            }
        } catch (PDOException $ex) {
            die("Không thể tự động tạo cơ sở dữ liệu. Vui lòng kiểm tra XAMPP MySQL. Chi tiết lỗi: " . $ex->getMessage());
        }
    } else {
        die("Kết nối cơ sở dữ liệu thất bại! Vui lòng bật Apache và MySQL trên XAMPP. Chi tiết lỗi: " . $e->getMessage());
    }
}

// Khởi chạy session nếu chưa có
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Luôn làm mới quyền trong session theo dữ liệu mới nhất trong bảng users.
// Tránh trường hợp đã thu hồi quyền trong DB nhưng phiên đăng nhập cũ vẫn còn role/club_id cũ.
function refresh_current_session(PDO $pdo): void
{
    if (!isset($_SESSION['user_id'])) {
        return;
    }

    $stmt = $pdo->prepare("SELECT id, username, full_name, role, student_id, club_id FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        session_unset();
        session_destroy();
        return;
    }

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['student_id'] = $user['student_id'];
    $_SESSION['club_id'] = $user['club_id'];
}

refresh_current_session($pdo);
?>
