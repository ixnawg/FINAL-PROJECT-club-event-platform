<?php
// student_dashboard.php
require_once __DIR__ . '/header.php';

// Bảo vệ quyền truy cập
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

// 1. Lấy thông tin điểm rèn luyện tích lũy theo học kỳ của sinh viên
$pointsStmt = $pdo->prepare("SELECT * FROM student_points WHERE user_id = ? ORDER BY semester DESC");
$pointsStmt->execute([$userId]);
$semesterPoints = $pointsStmt->fetchAll();

// 2. Lấy danh sách sự kiện đã đăng ký
$regStmt = $pdo->prepare("
    SELECT r.id as reg_id, r.qr_code_token, r.status as reg_status, r.registered_at,
           e.id as event_id, e.title, e.date_time, e.location, e.description,
           c.name as club_name, rule.points as rule_points, rule.name as rule_name
    FROM event_registrations r
    JOIN events e ON r.event_id = e.id
    LEFT JOIN clubs c ON e.club_id = c.id
    JOIN activity_point_rules rule ON e.activity_point_rule_id = rule.id
    WHERE r.user_id = ? AND r.status != 'cancelled'
    ORDER BY e.date_time DESC
");
$regStmt->execute([$userId]);
$registrations = $regStmt->fetchAll();

// Lấy tham số hiển thị vé QR
$showTicketRegId = isset($_GET['show_ticket']) ? (int)$_GET['show_ticket'] : 0;
$activeTicket = null;
if ($showTicketRegId > 0) {
    foreach ($registrations as $reg) {
        if ($reg['reg_id'] === $showTicketRegId) {
            $activeTicket = $reg;
            break;
        }
    }
}
?>

<div class="dashboard-grid">
    <!-- Sidebar -->
    <aside class="sidebar-card no-print">
        <h3 style="margin-bottom: 15px; font-size: 1.1rem; border-bottom: 1px solid var(--neutral-border); padding-bottom: 8px;">
            🎓 Cổng Sinh Viên
        </h3>
        <ul class="sidebar-menu">
            <li>
                <a href="index.php" class="sidebar-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                    Trang chủ sự kiện
                </a>
            </li>
            <li>
                <a href="student_dashboard.php" class="sidebar-link active">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    Lịch sử đăng ký & Điểm ĐRL
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Bảng điểm rèn luyện -->
        <div class="card">
            <div class="card-title">
                <span>📈 Bảng điểm rèn luyện tích lũy</span>
                <span class="badge badge-success">Học kỳ hiện tại: HK242</span>
            </div>
            
            <div class="stats-grid">
                <?php if (count($semesterPoints) === 0): ?>
                    <div style="padding: 10px; color: var(--neutral-body);">Chưa ghi nhận điểm rèn luyện kỳ nào.</div>
                <?php else: ?>
                    <?php foreach ($semesterPoints as $sp): ?>
                        <div class="stat-card">
                            <div class="stat-icon success">★</div>
                            <div class="stat-content">
                                <div class="stat-value"><?php echo $sp['points']; ?> điểm</div>
                                <div class="stat-label">Học kỳ: <?php echo htmlspecialchars($sp['semester']); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <p style="font-size: 0.82rem; color: var(--neutral-body); margin-top: 5px;">
                💡 <em>Lưu ý: Điểm rèn luyện của sự kiện sẽ tự động cộng vào học kỳ hiện tại sau khi bạn quét mã QR check-in thành công tại sự kiện.</em>
            </p>
        </div>

        <!-- Chi tiết Vé QR nếu được chọn -->
        <?php if ($activeTicket): ?>
            <div class="card" id="ticket-section" style="border: 2px solid var(--primary); background: var(--primary-light);">
                <div class="card-title" style="border-bottom: 1px solid rgba(59, 130, 246, 0.2);">
                    <span>🎟️ Vé Điện Tử Tham Gia Sự Kiện</span>
                    <a href="student_dashboard.php" class="btn btn-secondary btn-sm">Đóng vé</a>
                </div>
                
                <div class="ticket-container">
                    <div class="ticket">
                        <div class="ticket-header">
                            <h3><?php echo htmlspecialchars($activeTicket['title']); ?></h3>
                            <p><?php echo htmlspecialchars($activeTicket['club_name'] ? $activeTicket['club_name'] : 'Phòng Công tác Sinh viên'); ?></p>
                        </div>
                        
                        <div class="ticket-body">
                            <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--primary);">
                                Mã QR Check-in của bạn
                            </div>
                            
                            <div class="ticket-qr">
                                <!-- Tạo mã QR bằng API -->
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=170x170&data=<?php echo urlencode($activeTicket['qr_code_token']); ?>" alt="QR Code">
                            </div>
                            
                            <div style="font-family: monospace; font-size: 0.85rem; font-weight: 700; color: var(--neutral-body); margin-bottom: 5px;">
                                <?php echo htmlspecialchars($activeTicket['qr_code_token']); ?>
                            </div>
                            
                            <div class="ticket-info">
                                <div>
                                    <div class="ticket-info-label">Họ và tên SV</div>
                                    <div class="ticket-info-value"><?php echo htmlspecialchars($currentUser['full_name']); ?></div>
                                </div>
                                <div>
                                    <div class="ticket-info-label">Mã số SV</div>
                                    <div class="ticket-info-value"><?php echo htmlspecialchars($currentUser['student_id']); ?></div>
                                </div>
                                <div>
                                    <div class="ticket-info-label">Thời gian</div>
                                    <div class="ticket-info-value" style="font-size: 0.72rem;"><?php echo date('d/m H:i', strtotime($activeTicket['date_time'])); ?></div>
                                </div>
                                <div>
                                    <div class="ticket-info-label">Trạng thái</div>
                                    <div class="ticket-info-value">
                                        <?php if ($activeTicket['reg_status'] === 'checked_in'): ?>
                                            <span style="color: var(--success); font-weight: 700;">ĐÃ CHECK-IN</span>
                                        <?php else: ?>
                                            <span style="color: var(--warning); font-weight: 700;">CHƯA CHECK-IN</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div style="text-align: center; margin-top: 15px;">
                    <p style="font-size: 0.85rem; color: var(--neutral-body); margin-bottom: 10px;">
                        Hãy xuất trình vé này cho Ban tổ chức tại cửa ra vào để quét mã check-in.
                    </p>
                    <button class="btn btn-secondary btn-sm" onclick="window.print()">In Vé</button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Danh sách sự kiện đã đăng ký -->
        <div class="card">
            <div class="card-title">
                <span>📅 Sự kiện đã đăng ký tham gia</span>
                <span class="badge badge-primary"><?php echo count($registrations); ?> đã đăng ký</span>
            </div>

            <?php if (count($registrations) === 0): ?>
                <div style="text-align: center; padding: 40px 20px; color: var(--neutral-body);">
                    <p style="font-size: 1rem; font-weight: 500;">Bạn chưa đăng ký sự kiện nào.</p>
                    <a href="index.php" class="btn btn-primary btn-sm" style="margin-top: 15px;">Xem các sự kiện đang mở</a>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Tên Sự Kiện</th>
                                <th>Thời Gian</th>
                                <th>Địa Điểm</th>
                                <th>Điểm Rèn Luyện</th>
                                <th>Trạng Thái</th>
                                <th style="text-align: right;">Hành Động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($registrations as $reg): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 600; color: var(--neutral-dark);"><?php echo htmlspecialchars($reg['title']); ?></div>
                                        <div style="font-size: 0.75rem; color: var(--neutral-body);"><?php echo $reg['club_name'] ? htmlspecialchars($reg['club_name']) : 'Phòng CTSV'; ?></div>
                                    </td>
                                    <td style="font-size: 0.85rem; white-space: nowrap;">
                                        <?php echo date('d/m/Y H:i', strtotime($reg['date_time'])); ?>
                                    </td>
                                    <td style="font-size: 0.85rem;">
                                        <?php echo htmlspecialchars($reg['location']); ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary">+<?php echo $reg['rule_points']; ?> điểm</span>
                                        <div style="font-size: 0.7rem; color: var(--neutral-body);"><?php echo htmlspecialchars($reg['rule_name']); ?></div>
                                    </td>
                                    <td>
                                        <?php if ($reg['reg_status'] === 'checked_in'): ?>
                                            <span class="badge badge-success">Đã điểm danh</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Đã đăng ký</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <a href="student_dashboard.php?show_ticket=<?php echo $reg['reg_id']; ?>#ticket-section" class="btn btn-secondary btn-sm" style="padding: 4px 10px;">
                                            🎟️ Vé QR
                                        </a>
                                        
                                        <?php if ($reg['reg_status'] === 'checked_in'): ?>
                                            <a href="generate_certificate.php?event_id=<?php echo $reg['event_id']; ?>" class="btn btn-success btn-sm" style="padding: 4px 10px; margin-left: 5px;">
                                                🎓 Chứng nhận
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
