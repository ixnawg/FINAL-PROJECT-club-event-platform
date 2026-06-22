<?php
// generate_certificate.php
require_once __DIR__ . '/config/db.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$eventId = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;

if ($eventId <= 0) {
    die("Sự kiện không hợp lệ.");
}

// 1. Kiểm tra xem sinh viên đã tham gia (được check-in) sự kiện này chưa
$stmt = $pdo->prepare("
    SELECT r.*, e.title as event_title, e.date_time as event_time, c.name as club_name
    FROM event_registrations r
    JOIN events e ON r.event_id = e.id
    LEFT JOIN clubs c ON e.club_id = c.id
    WHERE r.event_id = ? AND r.user_id = ?
");
$stmt->execute([$eventId, $userId]);
$reg = $stmt->fetch();

if (!$reg || $reg['status'] !== 'checked_in') {
    die("Bạn chưa check-in sự kiện này hoặc không có quyền xem chứng nhận này.");
}

// 2. Kiểm tra xem chứng chỉ đã được ghi nhận trong bảng certificates chưa
$certStmt = $pdo->prepare("SELECT * FROM certificates WHERE event_id = ? AND user_id = ?");
$certStmt->execute([$eventId, $userId]);
$certificate = $certStmt->fetch();

// Nếu chưa có chứng chỉ, tạo một bản ghi mới tự động
if (!$certificate) {
    $certCode = 'CERT-EV' . $eventId . '-US' . $userId . '-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
    $certTitle = 'Giấy chứng nhận tham gia: ' . $reg['event_title'];
    
    $insStmt = $pdo->prepare("INSERT INTO certificates (user_id, event_id, certificate_code, title) VALUES (?, ?, ?, ?)");
    $insStmt->execute([$userId, $eventId, $certCode, $certTitle]);
    
    // Lấy lại dữ liệu chứng chỉ vừa tạo
    $certStmt->execute([$eventId, $userId]);
    $certificate = $certStmt->fetch();
}

// Lấy thông tin tài khoản người dùng
$userStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$userStmt->execute([$userId]);
$student = $userStmt->fetch();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giấy chứng nhận: <?php echo htmlspecialchars($reg['event_title']); ?></title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        body {
            background: #f1f5f9;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }
        .action-bar {
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
        }
    </style>
</head>
<body>

    <!-- Thanh thao tác trên màn hình (Sẽ ẩn đi khi in ấn) -->
    <div class="action-bar no-print">
        <a href="student_dashboard.php" class="btn btn-secondary">← Quay lại Cổng Sinh Viên</a>
        <button class="btn btn-primary" onclick="window.print()">🖨️ Tải xuống / In chứng chỉ</button>
    </div>

    <!-- Giấy Chứng Nhận (Sẽ được in) -->
    <div class="certificate-paper">
        <!-- Hoa văn 4 góc -->
        <div class="cert-corner-decor cert-tl"></div>
        <div class="cert-corner-decor cert-tr"></div>
        <div class="cert-corner-decor cert-bl"></div>
        <div class="cert-corner-decor cert-br"></div>
        
        <div class="cert-header">
            <div class="cert-university">TRƯỜNG ĐẠI HỌC CÔNG NGHỆ & ĐÀO TẠO</div>
            <div style="font-size: 0.72rem; color: #475569; letter-spacing: 0.5px; font-weight: 500;">HỘI SINH VIÊN - BAN CHẤP HÀNH CÂU LẠC BỘ</div>
            <div class="cert-title-main">GIẤY CHỨNG NHẬN</div>
        </div>
        
        <div class="cert-body">
            <div class="cert-recipient-label">Ban Tổ chức trân trọng chứng nhận sinh viên</div>
            <div class="cert-recipient-name"><?php echo htmlspecialchars($student['full_name']); ?></div>
            <div style="font-size: 0.9rem; font-weight: 600; color: #475569; margin-bottom: 12px;">Mã số sinh viên: <?php echo htmlspecialchars($student['student_id']); ?></div>
            
            <div class="cert-desc">
                Đã tích cực tham gia sự kiện <span class="cert-event-name">"<?php echo htmlspecialchars($reg['event_title']); ?>"</span> 
                do <?php echo $reg['club_name'] ? htmlspecialchars($reg['club_name']) : 'Phòng Công tác Sinh viên (CTSV)'; ?> tổ chức vào ngày 
                <?php echo date('d/m/Y', strtotime($reg['event_time'])); ?>.
            </div>
        </div>
        
        <!-- Đóng dấu mô phỏng ở giữa -->
        <div class="cert-seal">
            ĐÃ XÁC NHẬN<br>
            CHECK-IN<br>
            HỆ THỐNG
        </div>
        
        <div class="cert-footer">
            <div class="cert-meta-info">
                <strong>Mã chứng nhận:</strong> <?php echo htmlspecialchars($certificate['certificate_code']); ?><br>
                <strong>Ngày cấp:</strong> <?php echo date('d/m/Y', strtotime($certificate['issued_at'])); ?><br>
                <strong>Hệ thống:</strong> Web Club & Event Platform
            </div>
            
            <div class="cert-signature">
                <div class="cert-signature-title">ĐẠI DIỆN BAN TỔ CHỨC</div>
                <!-- Ký tên mẫu -->
                <div style="font-family: 'Georgia', serif; font-style: italic; font-size: 1.1rem; color: #1e3a8a; margin-bottom: 2px;">
                    <?php echo $reg['club_name'] ? 'Chủ nhiệm CLB' : 'Trưởng phòng CTSV'; ?>
                </div>
                <div class="cert-signature-name">Đã ký điện tử</div>
            </div>
        </div>
    </div>

</body>
</html>
