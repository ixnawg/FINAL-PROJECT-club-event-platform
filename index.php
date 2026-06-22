<?php
// index.php
require_once __DIR__ . '/header.php';

// Xử lý bộ lọc Câu lạc bộ
$clubFilter = isset($_GET['club_id']) ? $_GET['club_id'] : '';

// Truy vấn danh sách CLB để hiển thị bộ lọc
$clubsStmt = $pdo->query("SELECT * FROM clubs ORDER BY name ASC");
$allClubs = $clubsStmt->fetchAll();

// Xây dựng câu truy vấn danh sách sự kiện
$query = "SELECT e.*, c.name as club_name, c.short_name as club_short, r.points, r.name as rule_name 
          FROM events e 
          LEFT JOIN clubs c ON e.club_id = c.id 
          JOIN activity_point_rules r ON e.activity_point_rule_id = r.id 
          WHERE e.status = 'published'";
$params = [];

if ($clubFilter !== '') {
    if ($clubFilter === 'ctsv') {
        $query .= " AND e.club_id IS NULL";
    } else {
        $query .= " AND e.club_id = ?";
        $params[] = (int)$clubFilter;
    }
}

$query .= " ORDER BY e.date_time ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll();

// Lấy danh sách ID các sự kiện sinh viên hiện tại đã đăng ký (nếu đã đăng nhập sinh viên)
$registeredEventIds = [];
if ($currentUser && $currentUser['role'] === 'student') {
    $regStmt = $pdo->prepare("SELECT event_id FROM event_registrations WHERE user_id = ? AND status != 'cancelled'");
    $regStmt->execute([$currentUser['id']]);
    $registeredEventIds = $regStmt->fetchAll(PDO::FETCH_COLUMN);
}
?>

<div class="dashboard-grid">
    <!-- Sidebar / Bộ lọc -->
    <aside class="sidebar-card no-print">
        <h3 style="margin-bottom: 15px; font-size: 1.1rem; border-bottom: 1px solid var(--neutral-border); padding-bottom: 8px;">
            🧭 Menu Hệ Thống
        </h3>
        <ul class="sidebar-menu" style="margin-bottom: 30px;">
            <li>
                <a href="index.php" class="sidebar-link active">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                    Trang chủ sự kiện
                </a>
            </li>
            <?php if ($currentUser): ?>
                <li>
                    <?php if ($currentUser['role'] === 'ctsv_admin'): ?>
                        <a href="ctsv_dashboard.php" class="sidebar-link">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                            Bàn làm việc CTSV
                        </a>
                    <?php elseif ($currentUser['role'] === 'club_admin'): ?>
                        <a href="club_dashboard.php" class="sidebar-link">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                            Bàn làm việc CLB
                        </a>
                    <?php else: ?>
                        <a href="student_dashboard.php" class="sidebar-link">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            Cổng Sinh Viên
                        </a>
                    <?php endif; ?>
                </li>
            <?php endif; ?>
        </ul>

        <h3 style="margin-bottom: 15px; font-size: 1.1rem; border-bottom: 1px solid var(--neutral-border); padding-bottom: 8px;">
            🔍 Lọc Câu Lạc Bộ
        </h3>
        <ul class="sidebar-menu">
            <li>
                <a href="index.php" class="sidebar-link <?php echo $clubFilter === '' ? 'active' : ''; ?>" style="font-size: 0.9rem; padding: 8px 12px;">
                    Tất cả sự kiện
                </a>
            </li>
            <li>
                <a href="index.php?club_id=ctsv" class="sidebar-link <?php echo $clubFilter === 'ctsv' ? 'active' : ''; ?>" style="font-size: 0.9rem; padding: 8px 12px;">
                    🏢 Phòng CTSV tổ chức
                </a>
            </li>
            <?php foreach ($allClubs as $club): ?>
                <li>
                    <a href="index.php?club_id=<?php echo $club['id']; ?>" class="sidebar-link <?php echo (string)$clubFilter === (string)$club['id'] ? 'active' : ''; ?>" style="font-size: 0.9rem; padding: 8px 12px;">
                        📢 CLB <?php echo htmlspecialchars($club['short_name']); ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'registered_success'): ?>
            <div class="alert alert-success">
                <span>✅</span> <strong>Đăng ký thành công!</strong> Vé điện tử và mã QR của bạn đã được lưu trong mục Cổng Sinh Viên.
            </div>
        <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'full'): ?>
            <div class="alert alert-danger">
                <span>⚠️</span> <strong>Đăng ký thất bại!</strong> Sự kiện này đã đạt giới hạn sức chứa tối đa.
            </div>
        <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'already_registered'): ?>
            <div class="alert alert-warning">
                <span>ℹ️</span> Bạn đã đăng ký tham gia sự kiện này trước đó rồi!
            </div>
        <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'permission_denied'): ?>
            <div class="alert alert-danger">
                <span>⚠️</span> Chỉ tài khoản có vai trò <strong>Sinh viên</strong> mới có thể đăng ký tham gia sự kiện!
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-title">
                <span>📅 Danh sách Sự kiện sắp diễn ra</span>
                <span class="badge badge-primary"><?php echo count($events); ?> sự kiện</span>
            </div>

            <?php if (count($events) === 0): ?>
                <div style="text-align: center; padding: 40px 20px; color: var(--neutral-body);">
                    <p style="font-size: 1.1rem; font-weight: 500;">Chưa có sự kiện nào sắp diễn ra.</p>
                    <p style="font-size: 0.85rem; margin-top: 5px;">Vui lòng quay lại sau hoặc lọc theo câu lạc bộ khác.</p>
                </div>
            <?php else: ?>
                <div class="events-grid">
                    <?php foreach ($events as $event): ?>
                        <?php 
                            $isFull = $event['registered_count'] >= $event['capacity'];
                            $isRegistered = in_array($event['id'], $registeredEventIds);
                            $fillPercent = min(100, ($event['registered_count'] / $event['capacity']) * 100);
                            $fillClass = '';
                            if ($fillPercent >= 100) $fillClass = 'danger';
                            elseif ($fillPercent >= 80) $fillClass = 'warning';
                        ?>
                        <div class="event-card">
                            <div class="event-banner">
                                <span class="event-club-tag">
                                    <?php echo $event['club_name'] ? htmlspecialchars($event['club_short']) : '🏢 Nhà trường'; ?>
                                </span>
                                <span class="event-points-tag">
                                    +<?php echo htmlspecialchars($event['points']); ?> ĐRL
                                </span>
                                <div style="font-size: 1.1rem; font-weight: 800;"><?php echo htmlspecialchars($event['title']); ?></div>
                            </div>
                            
                            <div class="event-body">
                                <p class="event-desc"><?php echo htmlspecialchars($event['description']); ?></p>
                                
                                <div class="event-meta">
                                    <div class="event-meta-item">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                        <span><?php echo date('H:i d/m/Y', strtotime($event['date_time'])); ?></span>
                                    </div>
                                    <div class="event-meta-item">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                                        <span><?php echo htmlspecialchars($event['location']); ?></span>
                                    </div>
                                </div>
                                
                                <div class="event-footer">
                                    <div class="event-capacity-bar">
                                        <div class="capacity-info">
                                            <span>Đăng ký:</span>
                                            <span><strong><?php echo $event['registered_count']; ?></strong>/<?php echo $event['capacity']; ?></span>
                                        </div>
                                        <div class="capacity-track">
                                            <div class="capacity-fill <?php echo $fillClass; ?>" style="width: <?php echo $fillPercent; ?>%"></div>
                                        </div>
                                    </div>

                                    <?php if ($isRegistered): ?>
                                        <button class="btn btn-success btn-sm" disabled>✓ Đã đăng ký</button>
                                    <?php elseif ($isFull): ?>
                                        <button class="btn btn-secondary btn-sm" disabled>Hết chỗ</button>
                                    <?php else: ?>
                                        <a href="register_event.php?event_id=<?php echo $event['id']; ?>" class="btn btn-primary btn-sm">Đăng ký</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
