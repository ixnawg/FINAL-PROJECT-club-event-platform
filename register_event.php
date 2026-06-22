<?php
// register_event.php
require_once __DIR__ . '/config/db.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Kiểm tra quyền Sinh viên
if ($_SESSION['role'] !== 'student') {
    header("Location: index.php?msg=permission_denied");
    exit;
}

$userId = $_SESSION['user_id'];
$eventId = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;

if ($eventId <= 0) {
    header("Location: index.php");
    exit;
}

try {
    // Bắt đầu Transaction để tránh Race Condition (tranh chấp ghi chép khi đăng ký đồng thời)
    $pdo->beginTransaction();
    
    // 1. Khóa dòng sự kiện để kiểm tra sức chứa và cập nhật
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? FOR UPDATE");
    $stmt->execute([$eventId]);
    $event = $stmt->fetch();
    
    if (!$event) {
        $pdo->rollBack();
        header("Location: index.php");
        exit;
    }
    
    if ($event['status'] !== 'published') {
        $pdo->rollBack();
        header("Location: index.php");
        exit;
    }
    
    // 2. Kiểm tra xem sinh viên đã đăng ký chưa
    $chkStmt = $pdo->prepare("SELECT id FROM event_registrations WHERE event_id = ? AND user_id = ? AND status != 'cancelled'");
    $chkStmt->execute([$eventId, $userId]);
    if ($chkStmt->fetch()) {
        $pdo->rollBack();
        header("Location: index.php?msg=already_registered");
        exit;
    }
    
    // 3. Kiểm tra sức chứa (Capacity)
    if ($event['registered_count'] >= $event['capacity']) {
        $pdo->rollBack();
        header("Location: index.php?msg=full");
        exit;
    }
    
    // 4. Tạo token ngẫu nhiên độc nhất cho mã QR
    $qrToken = 'REG-EV' . $eventId . '-US' . $userId . '-' . rand(1000, 9999);
    
    // 5. Thêm bản ghi đăng ký sự kiện
    $insReg = $pdo->prepare("INSERT INTO event_registrations (event_id, user_id, qr_code_token, status) VALUES (?, ?, ?, 'registered')");
    $insReg->execute([$eventId, $userId, $qrToken]);
    
    // 6. Tăng số lượng đã đăng ký trong bảng events
    $updEvent = $pdo->prepare("UPDATE events SET registered_count = registered_count + 1 WHERE id = ?");
    $updEvent->execute([$eventId]);
    
    // Commit transaction thành công
    $pdo->commit();
    
    header("Location: index.php?msg=registered_success");
    exit;
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    die("Đã xảy ra lỗi trong quá trình xử lý: " . $e->getMessage());
}
?>
