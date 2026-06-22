<?php
// ctsv_dashboard.php
require_once __DIR__ . '/header.php';

// Kiểm tra quyền CTSV
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ctsv_admin') {
    header("Location: login.php");
    exit;
}

// Lấy học kỳ lọc (mặc định HK242)
$semesterFilter = isset($_GET['semester']) ? trim($_GET['semester']) : 'HK242';

// 1. Tính toán thống kê nhanh
$totalClubs = $pdo->query("SELECT COUNT(*) FROM clubs")->fetchColumn();
$totalEvents = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'published'")->fetchColumn();
$totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$totalCheckins = $pdo->query("SELECT COUNT(*) FROM event_registrations WHERE status = 'checked_in'")->fetchColumn();

// 2. Truy vấn danh sách Câu lạc bộ & Chủ nhiệm
$clubsStmt = $pdo->query("
    SELECT c.*, u.full_name as leader_name 
    FROM clubs c
    LEFT JOIN users u ON c.leader_id = u.id
    ORDER BY c.name ASC
");
$clubsList = $clubsStmt->fetchAll();

// 3. Truy vấn danh sách điểm rèn luyện của Sinh viên theo học kỳ lọc
$studentsStmt = $pdo->prepare("
    SELECT u.id as student_user_id, u.full_name, u.student_id, u.email, 
           COALESCE(sp.points, 0) as semester_points, sp.last_updated
    FROM users u
    LEFT JOIN student_points sp ON u.id = sp.user_id AND sp.semester = ?
    WHERE u.role = 'student'
    ORDER BY u.student_id ASC
");
$studentsStmt->execute([$semesterFilter]);
$studentsList = $studentsStmt->fetchAll();

// 4. Truy vấn các Quy tắc điểm rèn luyện
$rulesStmt = $pdo->query("SELECT * FROM activity_point_rules ORDER BY points DESC");
$rulesList = $rulesStmt->fetchAll();

// 5. Truy vấn danh sách người dùng có thể bổ nhiệm làm Chủ nhiệm CLB
// Lấy tất cả user có vai trò club_admin CHƯA được liên kết đến CLB nào, hoặc tất cả user
$potentialLeaders = $pdo->query("
    SELECT id, full_name, username, role, student_id
    FROM users 
    WHERE role IN ('club_admin', 'student')
    ORDER BY full_name ASC
")->fetchAll();

// Xử lý Thêm mới CLB
$clubError = '';
if (isset($_POST['action']) && $_POST['action'] === 'add_club') {
    $cName = trim($_POST['club_name']);
    $cShort = trim($_POST['club_short']);
    $cDesc = trim($_POST['club_desc']);
    $cLeaderId = isset($_POST['leader_id']) && !empty($_POST['leader_id']) ? (int)$_POST['leader_id'] : null;
    
    if (!empty($cName) && !empty($cShort)) {
        try {
            $pdo->beginTransaction();
            
            // Tạo CLB mới với leader_id
            $insClub = $pdo->prepare("INSERT INTO clubs (name, short_name, description, founded_date, leader_id) VALUES (?, ?, ?, CURRENT_DATE, ?)");
            $insClub->execute([$cName, $cShort, $cDesc, $cLeaderId]);
            $newClubId = $pdo->lastInsertId();
            
            // Nếu có chỉ định Chủ nhiệm, thêm vào bảng club_members và cập nhật user
            if ($cLeaderId) {
                // Thêm vào bảng club_members với vai trò president
                $insMember = $pdo->prepare("INSERT INTO club_members (club_id, user_id, role) VALUES (?, ?, 'president')");
                $insMember->execute([$newClubId, $cLeaderId]);
                
                // Cập nhật vai trò user thành club_admin và liên kết club_id
                $updUser = $pdo->prepare("UPDATE users SET role = 'club_admin', club_id = ? WHERE id = ?");
                $updUser->execute([$newClubId, $cLeaderId]);
            }
            
            $pdo->commit();
            header("Location: ctsv_dashboard.php?msg=club_added");
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $clubError = 'Lỗi khi thành lập CLB: ' . $e->getMessage();
        }
    } else {
        $clubError = 'Vui lòng điền đầy đủ tên CLB và tên viết tắt!';
    }
}

// Xử lý Thêm mới Quy định điểm
$ruleError = '';
if (isset($_POST['action']) && $_POST['action'] === 'add_rule') {
    $rName = trim($_POST['rule_name']);
    $rPoints = (int)$_POST['rule_points'];
    $rDesc = trim($_POST['rule_desc']);
    
    if (!empty($rName) && $rPoints > 0) {
        $insRule = $pdo->prepare("INSERT INTO activity_point_rules (name, points, description) VALUES (?, ?, ?)");
        $insRule->execute([$rName, $rPoints, $rDesc]);
        header("Location: ctsv_dashboard.php?msg=rule_added");
        exit;
    } else {
        $ruleError = 'Vui lòng điền tên quy định và số điểm rèn luyện hợp lệ (>0)!';
    }
}
?>

<div class="dashboard-grid">
    <!-- Sidebar CTSV -->
    <aside class="sidebar-card no-print">
        <h3 style="margin-bottom: 15px; font-size: 1.1rem; border-bottom: 1px solid var(--neutral-border); padding-bottom: 8px;">
            🏢 Phòng CTSV
        </h3>
        <ul class="sidebar-menu">
            <li>
                <a href="index.php" class="sidebar-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                    Xem trang chủ sự kiện
                </a>
            </li>
            <li>
                <a href="#dashboard" class="sidebar-link active">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                    Bàn làm việc CTSV
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'club_added'): ?>
            <div class="alert alert-success">
                <span>✅</span> Đã thành lập Câu lạc bộ mới thành công!
            </div>
        <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'rule_added'): ?>
            <div class="alert alert-success">
                <span>✅</span> Cấu hình điểm rèn luyện ngoại khóa mới đã được lưu thành công!
            </div>
        <?php endif; ?>

        <!-- Stats Section -->
        <div class="stats-grid" id="dashboard">
            <div class="stat-card">
                <div class="stat-icon primary">📢</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $totalClubs; ?></div>
                    <div class="stat-label">Tổng số Câu lạc bộ</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon warning">📅</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $totalEvents; ?></div>
                    <div class="stat-label">Sự kiện đang diễn ra</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon success">🎓</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $totalStudents; ?></div>
                    <div class="stat-label">Tổng số Sinh viên</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon secondary">✓</div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $totalCheckins; ?></div>
                    <div class="stat-label">Số lượt Check-in</div>
                </div>
            </div>
        </div>

        <!-- Quản lý và Xuất Điểm Rèn Luyện Sinh Viên (Backend Activity Points & Export) -->
        <div class="card">
            <div class="card-title">
                <span>📊 Tổng hợp & Xuất Điểm Rèn Luyện Sinh Viên</span>
                <div style="display: flex; gap: 10px; align-items: center;" class="no-print">
                    <form action="ctsv_dashboard.php" method="GET" style="display: flex; gap: 5px; align-items: center;">
                        <select name="semester" class="form-control" style="padding: 4px 10px; font-size: 0.85rem; width: auto;" onchange="this.form.submit()">
                            <option value="HK242" <?php echo $semesterFilter === 'HK242' ? 'selected' : ''; ?>>Học kỳ HK242</option>
                            <option value="HK241" <?php echo $semesterFilter === 'HK241' ? 'selected' : ''; ?>>Học kỳ HK241</option>
                        </select>
                    </form>
                    <a href="export_points.php?semester=<?php echo urlencode($semesterFilter); ?>" class="btn btn-success btn-sm">
                        📥 Xuất CSV (Export)
                    </a>
                </div>
            </div>
            
            <p style="font-size: 0.85rem; color: var(--neutral-body); margin-bottom: 15px;">
                Danh sách tổng điểm rèn luyện tích lũy của sinh viên trong học kỳ được chọn. Hệ thống tự động cộng dồn khi sinh viên quét mã check-in thành công.
            </p>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Mã Sinh Viên</th>
                            <th>Họ và Tên</th>
                            <th>Email Sinh Viên</th>
                            <th>Học Kỳ</th>
                            <th>Điểm Tích Lũy</th>
                            <th>Cập Nhật Lần Cuối</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($studentsList as $st): ?>
                            <tr>
                                <td style="font-weight: 700; color: var(--primary);"><?php echo htmlspecialchars($st['student_id']); ?></td>
                                <td style="font-weight: 600; color: var(--neutral-dark);"><?php echo htmlspecialchars($st['full_name']); ?></td>
                                <td style="font-size: 0.85rem;"><?php echo htmlspecialchars($st['email']); ?></td>
                                <td><span class="badge badge-primary"><?php echo htmlspecialchars($semesterFilter); ?></span></td>
                                <td>
                                    <span style="font-size: 1.1rem; font-weight: 800; color: var(--success);">
                                        <?php echo $st['semester_points']; ?>
                                    </span> điểm
                                </td>
                                <td style="font-size: 0.8rem; color: var(--neutral-body);">
                                    <?php echo $st['last_updated'] ? date('H:i d/m/Y', strtotime($st['last_updated'])) : 'Chưa ghi nhận điểm'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Quản lý Câu Lạc Bộ & Quy Tắc Điểm -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
            
            <!-- Danh sách CLB & Thêm CLB -->
            <div class="card">
                <div class="card-title">
                    <span>👥 Danh sách Câu Lạc Bộ</span>
                </div>
                
                <div class="table-container" style="max-height: 250px; overflow-y: auto; margin-bottom: 20px;">
                    <table style="font-size: 0.85rem;">
                        <thead>
                            <tr>
                                <th>Tên CLB</th>
                                <th>Chủ Nhiệm</th>
                                <th style="text-align: right;">Hành Động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clubsList as $c): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($c['name']); ?></strong> (<?php echo htmlspecialchars($c['short_name']); ?>)
                                    </td>
                                    <td><?php echo $c['leader_name'] ? htmlspecialchars($c['leader_name']) : '<em style="color: #94a3b8;">Chưa bổ nhiệm</em>'; ?></td>
                                    <td style="text-align: right;">
                                        <a href="edit_club.php?id=<?php echo $c['id']; ?>" class="btn btn-secondary btn-sm" style="padding: 3px 8px; font-size: 0.75rem;">✏️ Sửa / Bổ nhiệm</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Form thành lập CLB -->
                <div style="border-top: 1px dashed var(--neutral-border); padding-top: 15px;">
                    <h4 style="font-size: 0.9rem; margin-bottom: 10px;">➕ Thành lập câu lạc bộ mới</h4>
                    <?php if (!empty($clubError)): ?><p style="color: var(--danger); font-size: 0.8rem; margin-bottom: 5px;"><?php echo $clubError; ?></p><?php endif; ?>
                    <form action="ctsv_dashboard.php" method="POST">
                        <input type="hidden" name="action" value="add_club">
                        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 10px; margin-bottom: 8px;">
                            <input type="text" name="club_name" class="form-control" placeholder="Tên câu lạc bộ (ví dụ: CLB Mỹ thuật)" required>
                            <input type="text" name="club_short" class="form-control" placeholder="Viết tắt (ART)" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 10px;">
                            <input type="text" name="club_desc" class="form-control" placeholder="Mô tả ngắn gọn về tôn chỉ CLB">
                        </div>
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="form-label" style="font-size: 0.82rem;">Bổ nhiệm Chủ nhiệm CLB</label>
                            <select name="leader_id" class="form-control">
                                <option value="">-- Chưa chỉ định (bổ nhiệm sau) --</option>
                                <?php foreach ($potentialLeaders as $pl): ?>
                                    <option value="<?php echo $pl['id']; ?>">
                                        <?php echo htmlspecialchars($pl['full_name']); ?> 
                                        (<?php echo $pl['student_id'] ? htmlspecialchars($pl['student_id']) : htmlspecialchars($pl['username']); ?>) 
                                        - <?php echo $pl['role'] === 'club_admin' ? 'BCN CLB' : 'Sinh viên'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm" style="width: 100%;">Quyết định thành lập CLB</button>
                    </form>
                </div>
            </div>

            <!-- Quy tắc Điểm Rèn Luyện & Thêm Quy Tắc -->
            <div class="card">
                <div class="card-title">
                    <span>⚙️ Danh mục Quy đổi Điểm rèn luyện</span>
                </div>
                
                <div class="table-container" style="max-height: 250px; overflow-y: auto; margin-bottom: 20px;">
                    <table style="font-size: 0.85rem;">
                        <thead>
                            <tr>
                                <th>Loại Sự Kiện</th>
                                <th>ĐRL</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rulesList as $r): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($r['name']); ?></strong>
                                        <div style="font-size: 0.72rem; color: var(--neutral-body);"><?php echo htmlspecialchars($r['description']); ?></div>
                                    </td>
                                    <td><span class="badge badge-success">+<?php echo $r['points']; ?> điểm</span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Form thêm quy định mới -->
                <div style="border-top: 1px dashed var(--neutral-border); padding-top: 15px;">
                    <h4 style="font-size: 0.9rem; margin-bottom: 10px;">➕ Thêm loại điểm rèn luyện</h4>
                    <?php if (!empty($ruleError)): ?><p style="color: var(--danger); font-size: 0.8rem; margin-bottom: 5px;"><?php echo $ruleError; ?></p><?php endif; ?>
                    <form action="ctsv_dashboard.php" method="POST">
                        <input type="hidden" name="action" value="add_rule">
                        <div style="display: grid; grid-template-columns: 3fr 1fr; gap: 10px; margin-bottom: 8px;">
                            <input type="text" name="rule_name" class="form-control" placeholder="Tên quy tắc (ví dụ: Hội thảo chuyển đề)" required>
                            <input type="number" name="rule_points" class="form-control" placeholder="ĐRL" min="1" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 10px;">
                            <input type="text" name="rule_desc" class="form-control" placeholder="Mô tả nội dung quy định">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm" style="width: 100%;">Thêm quy tắc quy đổi</button>
                    </form>
                </div>
            </div>

        </div>
    </main>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
