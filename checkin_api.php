<?php
// checkin_api.php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config/db.php';

// 1. Kiểm tra đăng nhập & quyền quét (BCN CLB hoặc CTSV)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['club_admin', 'ctsv_admin'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Bạn không có quyền thực hiện chức năng này.'
    ]);
    exit;
}

$scannedBy = $_SESSION['user_id'];
$userRole = $_SESSION['role'];
$clubId = isset($_SESSION['club_id']) ? $_SESSION['club_id'] : null;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['qr_token'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Yêu cầu không hợp lệ.'
    ]);
    exit;
}

$qrToken = trim($_POST['qr_token']);

if (empty($qrToken)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Mã vé QR trống.'
    ]);
    exit;
}

try {
    // 2. Tìm kiếm thông tin đăng ký theo token
    $stmt = $pdo->prepare("
        SELECT r.*, e.title as event_title, e.club_id as event_club_id, e.activity_point_rule_id,
               u.full_name as student_name, u.student_id, u.id as student_user_id
        FROM event_registrations r
        JOIN events e ON r.event_id = e.id
        JOIN users u ON r.user_id = u.id
        WHERE r.qr_code_token = ?
    ");
    $stmt->execute([$qrToken]);
    $reg = $stmt->fetch();
    
    if (!$reg) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Vé không hợp lệ! Mã QR này không tồn tại trên hệ thống.'
        ]);
        exit;
    }
    
    if ($reg['status'] === 'cancelled') {
        echo json_encode([
            'status' => 'error',
            'message' => 'Vé này đã bị hủy bỏ bởi người dùng.'
        ]);
        exit;
    }
    
    // 3. RÀNG BUỘC PHÂN QUYỀN: BCN CLB chỉ được check-in cho sự kiện của CLB mình
    if ($userRole === 'club_admin') {
        if ($reg['event_club_id'] === null || (int)$reg['event_club_id'] !== (int)$clubId) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Bảo mật: Bạn không có quyền điểm danh cho sự kiện thuộc câu lạc bộ khác.'
            ]);
            exit;
        }
    }
    
    // 4. NGĂN QUÉT TRÙNG (Duplicate Check-in Scan)
    if ($reg['status'] === 'checked_in') {
        echo json_encode([
            'status' => 'error',
            'message' => 'Cảnh báo: Sinh viên này đã được check-in điểm danh trước đó!'
        ]);
        exit;
    }
    
    // Lấy thông tin luật điểm rèn luyện
    $ruleStmt = $pdo->prepare("SELECT points FROM activity_point_rules WHERE id = ?");
    $ruleStmt->execute([$reg['activity_point_rule_id']]);
    $rule = $ruleStmt->fetch();
    $pointsToAdd = $rule ? (int)$rule['points'] : 0;
    
    // Bắt đầu cập nhật dữ liệu (sử dụng transaction để an toàn tuyệt đối)
    $pdo->beginTransaction();
    
    // A. Cập nhật trạng thái đăng ký thành checked_in
    $updReg = $pdo->prepare("UPDATE event_registrations SET status = 'checked_in' WHERE id = ?");
    $updReg->execute([$reg['id']]);
    
    // B. Ghi nhận log quét mã check-in
    $insLog = $pdo->prepare("INSERT INTO checkin_logs (registration_id, scanned_by, device_info) VALUES (?, ?, ?)");
    $insLog->execute([$reg['id'], $scannedBy, 'Web Scanner (XAMPP Server)']);
    
    // C. Tự động cộng điểm rèn luyện vào hồ sơ sinh viên ở học kỳ hiện tại (mặc định HK242)
    $activeSemester = 'HK242';
    $pointsUpd = $pdo->prepare("
        INSERT INTO student_points (user_id, semester, points) 
        VALUES (?, ?, ?) 
        ON DUPLICATE KEY UPDATE points = points + ?, last_updated = CURRENT_TIMESTAMP
    ");
    $pointsUpd->execute([$reg['student_user_id'], $activeSemester, $pointsToAdd, $pointsToAdd]);
    
    // D. Tự động phát hành chứng chỉ
    $certCode = 'CERT-EV' . $reg['event_id'] . '-US' . $reg['student_user_id'] . '-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
    $certTitle = 'Giấy chứng nhận tham gia: ' . $reg['event_title'];
    
    $insCert = $pdo->prepare("
        INSERT INTO certificates (user_id, event_id, certificate_code, title) 
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE certificate_code = certificate_code -- Tránh trùng
    ");
    $insCert->execute([$reg['student_user_id'], $reg['event_id'], $certCode, $certTitle]);
    
    $pdo->commit();
    
    // Trả về kết quả thành công cho AJAX
    echo json_encode([
        'status' => 'success',
        'student_name' => $reg['student_name'],
        'student_id' => $reg['student_id'],
        'event_title' => $reg['event_title'],
        'points_added' => $pointsToAdd
    ]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'status' => 'error',
        'message' => 'Lỗi hệ thống: ' . $e->getMessage()
    ]);
}
?>
