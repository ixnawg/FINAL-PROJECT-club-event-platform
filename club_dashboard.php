<?php
// club_dashboard.php
require_once __DIR__ . '/config/db.php';

// Kiểm tra quyền Ban chủ nhiệm CLB
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'club_admin' || empty($_SESSION['club_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/header.php';

$clubId = $_SESSION['club_id'];
$adminUserId = $_SESSION['user_id'];

// 1. Lấy thông tin Câu lạc bộ của admin hiện tại
$clubStmt = $pdo->prepare("SELECT * FROM clubs WHERE id = ?");
$clubStmt->execute([$clubId]);
$myClub = $clubStmt->fetch();

if (!$myClub) {
    die("Lỗi: Không tìm thấy thông tin Câu lạc bộ được liên kết với tài khoản này.");
}

// 2. Lấy danh sách thành viên Câu lạc bộ
$membersStmt = $pdo->prepare("
    SELECT m.role as member_role, m.joined_at, u.full_name, u.email, u.student_id
    FROM club_members m
    JOIN users u ON m.user_id = u.id
    WHERE m.club_id = ?
    ORDER BY CASE m.role WHEN 'president' THEN 1 WHEN 'vice_president' THEN 2 ELSE 3 END, u.full_name ASC
");
$membersStmt->execute([$clubId]);
$members = $membersStmt->fetchAll();

// 3. Lấy danh sách sự kiện do CLB này tổ chức
$eventsStmt = $pdo->prepare("
    SELECT e.*, r.name as rule_name, r.points 
    FROM events e 
    JOIN activity_point_rules r ON e.activity_point_rule_id = r.id
    WHERE e.club_id = ?
    ORDER BY e.date_time DESC
");
$eventsStmt->execute([$clubId]);
$clubEvents = $eventsStmt->fetchAll();

// 4. Lấy danh sách đăng ký & check-in gần đây để hiển thị thống kê nhanh
$logsStmt = $pdo->prepare("
    SELECT l.scanned_at, u.full_name, u.student_id, e.title as event_title
    FROM checkin_logs l
    JOIN event_registrations r ON l.registration_id = r.id
    JOIN users u ON r.user_id = u.id
    JOIN events e ON r.event_id = e.id
    WHERE e.club_id = ?
    ORDER BY l.scanned_at DESC LIMIT 5
");
$logsStmt->execute([$clubId]);
$recentLogs = $logsStmt->fetchAll();
?>

<div class="dashboard-grid">
    <!-- Sidebar điều hướng của CLB -->
    <aside class="sidebar-card no-print">
        <h3 style="margin-bottom: 15px; font-size: 1.1rem; border-bottom: 1px solid var(--neutral-border); padding-bottom: 8px;">
            📢 Bàn Làm Việc CLB
        </h3>
        <p style="font-size: 0.78rem; color: var(--neutral-body); margin-bottom: 15px; font-weight: 600; text-transform: uppercase;">
            CLB: <?php echo htmlspecialchars($myClub['short_name']); ?>
        </p>
        <ul class="sidebar-menu">
            <li>
                <a href="index.php" class="sidebar-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                    Xem trang chủ sự kiện
                </a>
            </li>
            <li>
                <a href="#club-info" class="sidebar-link active">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                    Quản lý sự kiện & quét mã
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'event_created'): ?>
            <div class="alert alert-success">
                <span>✅</span> Thêm mới sự kiện thành công!
            </div>
        <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'event_updated'): ?>
            <div class="alert alert-success">
                <span>✅</span> Cập nhật thông tin sự kiện thành công!
            </div>
        <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'permission_denied'): ?>
            <div class="alert alert-danger">
                <span>⚠️</span> Hành động bị từ chối! Bạn không có quyền truy cập sự kiện của CLB khác.
            </div>
        <?php endif; ?>

        <!-- Panel Thông tin CLB -->
        <div class="card" id="club-info">
            <div class="card-title">
                <span>📢 Thông tin Câu lạc bộ: <?php echo htmlspecialchars($myClub['name']); ?> (<?php echo htmlspecialchars($myClub['short_name']); ?>)</span>
                <span class="badge badge-primary">Thành lập: <?php echo date('d/m/Y', strtotime($myClub['founded_date'])); ?></span>
            </div>
            <p style="color: var(--neutral-body); font-size: 0.95rem; line-height: 1.6;">
                <?php echo nl2br(htmlspecialchars($myClub['description'])); ?>
            </p>
        </div>

        <!-- Module Quét Mã Check-in QR và Điểm Danh -->
        <div class="card" style="border: 1px solid var(--primary);">
            <div class="card-title" style="color: var(--primary);">
                <span>🎯 Máy Quét Check-in Sự Kiện & Tự Động Cộng Điểm</span>
                <span class="badge badge-primary">Mô phỏng Quét QR</span>
            </div>
            
            <div class="scanner-container">
                <p style="font-size: 0.88rem; color: var(--neutral-body); margin-bottom: 15px;">
                    Dành cho Ban tổ chức: Chọn quét qua Camera hoặc nhập Mã Token in trên Vé QR của sinh viên để ghi nhận check-in trực tiếp.
                </p>
                
                <!-- Kết quả check-in bằng AJAX -->
                <div id="checkin-result" style="display: none; margin-bottom: 20px;"></div>

                <div class="scanner-box">
                    <div class="scanner-video-mock">
                        <div class="scanner-laser"></div>
                        <div class="scanner-target-box"></div>
                        <div style="position: absolute; bottom: 15px; font-size: 0.75rem; color: rgba(255,255,255,0.7); z-index: 100;">
                            HỆ THỐNG QUÉT CAMERA ONLINE (HTML5 API)
                        </div>
                    </div>
                </div>

                <!-- Form nhập mã QR thủ công hoặc mô phỏng quét -->
                <div style="max-width: 350px; margin: 0 auto;">
                    <div class="form-group" style="margin-bottom: 12px;">
                        <input type="text" id="qr_token_input" class="form-control" placeholder="Nhập mã Vé QR (ví dụ: REG-EV1-US4-5582)" style="text-align: center; font-family: monospace; font-weight: 700; letter-spacing: 1px;">
                    </div>
                    <button class="btn btn-primary" onclick="performCheckin()" style="width: 100%;">Ghi nhận Check-in</button>
                    
                    <div style="margin-top: 15px; font-size: 0.78rem; text-align: left; background: var(--neutral-light); padding: 10px; border-radius: var(--radius-sm); border: 1px solid var(--neutral-border);">
                        <strong>💡 Gợi ý mã test nhanh từ Database:</strong>
                        <ul style="margin-left: 15px; margin-top: 5px; list-style-type: circle;">
                            <li>Vé của Nam (Hội thảo AI): <code style="font-weight: 700; color: var(--primary);">REG-EV1-US4-5582</code></li>
                            <li>Vé của Hoa (Hội thảo AI): <code style="font-weight: 700; color: var(--primary);">REG-EV1-US5-3392</code></li>
                            <li>Vé của Hoa (English Day): <code style="font-weight: 700; color: var(--primary);">REG-EV2-US5-1102</code></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sự kiện của CLB & Danh sách thành viên (Chia cột hoặc Tab) -->
        <div style="display: grid; grid-template-columns: 1fr; gap: 24px;">
            <!-- Quản lý Sự kiện -->
            <div class="card">
                <div class="card-title">
                    <span>📅 Danh sách Sự kiện đã tạo</span>
                    <a href="create_event.php" class="btn btn-primary btn-sm">➕ Thêm Sự Kiện</a>
                </div>
                
                <?php if (count($clubEvents) === 0): ?>
                    <div style="text-align: center; padding: 30px; color: var(--neutral-body);">
                        Chưa có sự kiện nào được tạo cho CLB này.
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Sự Kiện</th>
                                    <th>Thời Gian & Địa Điểm</th>
                                    <th>Sức Chứa / Đã Đăng Ký</th>
                                    <th>Quy tắc Điểm Rèn Luyện</th>
                                    <th>Trạng Thái</th>
                                    <th style="text-align: right;">Hành Động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clubEvents as $event): ?>
                                    <tr>
                                        <td>
                                            <div style="font-weight: 600; color: var(--neutral-dark);"><?php echo htmlspecialchars($event['title']); ?></div>
                                            <div style="font-size: 0.75rem; color: var(--neutral-body);">ID sự kiện: <?php echo $event['id']; ?></div>
                                        </td>
                                        <td style="font-size: 0.82rem;">
                                            <div>📅 <?php echo date('d/m/Y H:i', strtotime($event['date_time'])); ?></div>
                                            <div>📍 <?php echo htmlspecialchars($event['location']); ?></div>
                                        </td>
                                        <td>
                                            <span style="font-weight: 600; color: var(--neutral-dark);"><?php echo $event['registered_count']; ?></span> / <?php echo $event['capacity']; ?>
                                            <div style="font-size: 0.72rem; color: var(--neutral-body);">
                                                <?php echo ($event['registered_count'] >= $event['capacity']) ? '⚠️ Đầy chỗ' : 'Còn trống'; ?>
                                            </div>
                                        </td>
                                        <td style="font-size: 0.82rem;">
                                            <span class="badge badge-primary">+<?php echo $event['points']; ?> điểm</span>
                                            <div style="font-size: 0.72rem; color: var(--neutral-body);"><?php echo htmlspecialchars($event['rule_name']); ?></div>
                                        </td>
                                        <td>
                                            <?php if ($event['status'] === 'published'): ?>
                                                <span class="badge badge-success">Mở đăng ký</span>
                                            <?php elseif ($event['status'] === 'completed'): ?>
                                                <span class="badge badge-primary">Đã diễn ra</span>
                                            <?php elseif ($event['status'] === 'cancelled'): ?>
                                                <span class="badge badge-danger">Đã hủy</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Bản nháp</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: right; white-space: nowrap;">
                                            <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="btn btn-secondary btn-sm">✏️ Sửa</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Thống kê check-in gần đây & Thành viên CLB -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
                <!-- Log check-in gần đây -->
                <div class="card">
                    <div class="card-title">
                        <span>📋 Lịch sử Check-in mới nhất</span>
                    </div>
                    <?php if (count($recentLogs) === 0): ?>
                        <div style="text-align: center; padding: 20px; color: var(--neutral-body); font-size: 0.88rem;">
                            Chưa có dữ liệu check-in trong kỳ này.
                        </div>
                    <?php else: ?>
                        <ul style="list-style: none; display: flex; flex-direction: column; gap: 10px;">
                            <?php foreach ($recentLogs as $log): ?>
                                <li style="font-size: 0.82rem; border-bottom: 1px dashed var(--neutral-border); padding-bottom: 8px;">
                                    <span style="color: var(--primary); font-weight: 600;"><?php echo htmlspecialchars($log['full_name']); ?></span> (<?php echo htmlspecialchars($log['student_id']); ?>) <br>
                                    đã check-in sự kiện: <strong style="color: var(--neutral-dark);"><?php echo htmlspecialchars($log['event_title']); ?></strong> <br>
                                    <span style="font-size: 0.72rem; color: var(--neutral-body);">Vào lúc: <?php echo date('H:i:s d/m/Y', strtotime($log['scanned_at'])); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <!-- Thành viên CLB -->
                <div class="card">
                    <div class="card-title">
                        <span>👥 Danh sách Thành viên CLB</span>
                        <span class="badge badge-primary"><?php echo count($members); ?> người</span>
                    </div>
                    <div class="table-container" style="max-height: 250px; overflow-y: auto;">
                        <table style="font-size: 0.85rem;">
                            <thead>
                                <tr>
                                    <th>Họ Tên / MSSV</th>
                                    <th>Vai Trò</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($members as $member): ?>
                                    <tr>
                                        <td>
                                            <div style="font-weight: 600;"><?php echo htmlspecialchars($member['full_name']); ?></div>
                                            <div style="font-size: 0.72rem; color: var(--neutral-body);"><?php echo $member['student_id'] ? htmlspecialchars($member['student_id']) : 'BCN'; ?></div>
                                        </td>
                                        <td>
                                            <?php 
                                                if ($member['member_role'] === 'president') echo '<span class="badge badge-danger">Chủ nhiệm</span>';
                                                elseif ($member['member_role'] === 'vice_president') echo '<span class="badge badge-warning">Phó chủ nhiệm</span>';
                                                else echo '<span class="badge badge-primary">Thành viên</span>';
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Script xử lý AJAX check-in -->
<script>
function performCheckin() {
    const tokenInput = document.getElementById('qr_token_input');
    const resultDiv = document.getElementById('checkin-result');
    const token = tokenInput.value.trim();
    
    if (token === '') {
        alert('Vui lòng nhập mã Vé QR cần check-in!');
        return;
    }
    
    // Gửi AJAX request
    fetch('checkin_api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'qr_token=' + encodeURIComponent(token)
    })
    .then(response => response.json())
    .then(data => {
        resultDiv.style.display = 'block';
        if (data.status === 'success') {
            resultDiv.className = 'alert alert-success';
            resultDiv.innerHTML = `
                <div>
                    <strong>✅ Điểm danh thành công!</strong> <br>
                    Sinh viên: <strong>${data.student_name}</strong> (MSSV: ${data.student_id}) <br>
                    Sự kiện: <strong>${data.event_title}</strong> <br>
                    Điểm rèn luyện tích lũy học kỳ được cộng: <strong style="color: var(--success);">+${data.points_added} điểm</strong>!
                </div>
            `;
            tokenInput.value = ''; // Reset input
            
            // Tải lại lịch sử check-in nhỏ sau 2 giây để cập nhật bảng
            setTimeout(() => {
                location.reload();
            }, 1800);
        } else {
            resultDiv.className = 'alert alert-danger';
            resultDiv.innerHTML = `
                <div>
                    <strong>❌ Thất bại:</strong> ${data.message}
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        resultDiv.style.display = 'block';
        resultDiv.className = 'alert alert-danger';
        resultDiv.innerHTML = '<div><strong>❌ Lỗi:</strong> Không thể kết nối với API điểm danh.</div>';
    });
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
