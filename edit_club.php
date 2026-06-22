<?php
// edit_club.php
require_once __DIR__ . '/header.php';

// Kiểm tra quyền CTSV
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ctsv_admin') {
    header("Location: login.php");
    exit;
}

$clubId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($clubId <= 0) {
    header("Location: ctsv_dashboard.php");
    exit;
}

// 1. Lấy thông tin CLB
$clubStmt = $pdo->prepare("SELECT * FROM clubs WHERE id = ?");
$clubStmt->execute([$clubId]);
$club = $clubStmt->fetch();

if (!$club) {
    header("Location: ctsv_dashboard.php");
    exit;
}

// 2. Lấy danh sách thành viên hiện tại của CLB
$membersStmt = $pdo->prepare("
    SELECT m.*, u.full_name, u.username, u.email, u.student_id
    FROM club_members m
    JOIN users u ON m.user_id = u.id
    WHERE m.club_id = ?
    ORDER BY CASE m.role WHEN 'president' THEN 1 WHEN 'vice_president' THEN 2 ELSE 3 END
");
$membersStmt->execute([$clubId]);
$members = $membersStmt->fetchAll();

// 3. Lấy danh sách người dùng có thể bổ nhiệm làm Chủ nhiệm
$potentialLeaders = $pdo->query("
    SELECT id, full_name, username, role, student_id, club_id
    FROM users
    WHERE role IN ('club_admin', 'student')
    ORDER BY full_name ASC
")->fetchAll();

$error = '';
$success = '';

function syncClubAdminStatus(PDO $pdo, int $userId): void
{
    if ($userId <= 0) {
        return;
    }

    $leaderStmt = $pdo->prepare("SELECT id FROM clubs WHERE leader_id = ? LIMIT 1");
    $leaderStmt->execute([$userId]);
    $leaderClubId = $leaderStmt->fetchColumn();

    if ($leaderClubId) {
        $upd = $pdo->prepare("UPDATE users SET role = 'club_admin', club_id = ? WHERE id = ? AND role <> 'ctsv_admin'");
        $upd->execute([(int)$leaderClubId, $userId]);
        return;
    }

    $upd = $pdo->prepare("UPDATE users SET role = 'student', club_id = NULL WHERE id = ? AND role = 'club_admin'");
    $upd->execute([$userId]);
}

// Xử lý form cập nhật
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    // === Cập nhật thông tin CLB ===
    if ($action === 'update_club') {
        $cName = trim($_POST['club_name']);
        $cShort = trim($_POST['club_short']);
        $cDesc = trim($_POST['club_desc']);
        $newLeaderId = isset($_POST['leader_id']) && !empty($_POST['leader_id']) ? (int)$_POST['leader_id'] : null;
        $oldLeaderId = $club['leader_id'] ? (int)$club['leader_id'] : null;
        
        if (!empty($cName) && !empty($cShort)) {
            try {
                $pdo->beginTransaction();
                
                // Cập nhật thông tin cơ bản của CLB
                $updClub = $pdo->prepare("UPDATE clubs SET name = ?, short_name = ?, description = ?, leader_id = ? WHERE id = ?");
                $updClub->execute([$cName, $cShort, $cDesc, $newLeaderId, $clubId]);
                
                // Nếu thay đổi Chủ nhiệm
                if ($newLeaderId !== $oldLeaderId) {
                    // Hạ cấp Chủ nhiệm cũ (nếu có) thành member
                    if ($oldLeaderId) {
                        $demote = $pdo->prepare("UPDATE club_members SET role = 'member' WHERE club_id = ? AND user_id = ? AND role = 'president'");
                        $demote->execute([$clubId, $oldLeaderId]);
                        syncClubAdminStatus($pdo, $oldLeaderId);
                    }
                    
                    // Bổ nhiệm Chủ nhiệm mới
                    if ($newLeaderId) {
                        // Kiểm tra user mới đã là thành viên CLB này chưa
                        $chkMember = $pdo->prepare("SELECT id FROM club_members WHERE club_id = ? AND user_id = ?");
                        $chkMember->execute([$clubId, $newLeaderId]);
                        $existingMember = $chkMember->fetch();
                        
                        if ($existingMember) {
                            // Đã là thành viên → nâng cấp lên president
                            $promote = $pdo->prepare("UPDATE club_members SET role = 'president' WHERE club_id = ? AND user_id = ?");
                            $promote->execute([$clubId, $newLeaderId]);
                        } else {
                            // Chưa là thành viên → thêm mới với vai trò president
                            $insMember = $pdo->prepare("INSERT INTO club_members (club_id, user_id, role) VALUES (?, ?, 'president')");
                            $insMember->execute([$clubId, $newLeaderId]);
                        }
                        
                        syncClubAdminStatus($pdo, $newLeaderId);
                    }
                }
                
                $pdo->commit();
                $success = 'Cập nhật thông tin CLB và bổ nhiệm Chủ nhiệm thành công!';
                
                // Reload dữ liệu CLB
                $clubStmt->execute([$clubId]);
                $club = $clubStmt->fetch();
                $membersStmt->execute([$clubId]);
                $members = $membersStmt->fetchAll();
                
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Lỗi khi cập nhật: ' . $e->getMessage();
            }
        } else {
            $error = 'Tên CLB và tên viết tắt không được để trống!';
        }
    }
    
    // === Thêm thành viên vào CLB ===
    if ($action === 'add_member') {
        $memberId = isset($_POST['member_id']) ? (int)$_POST['member_id'] : 0;
        $memberRole = isset($_POST['member_role']) ? $_POST['member_role'] : 'member';
        
        if ($memberId > 0 && in_array($memberRole, ['member', 'vice_president', 'president'])) {
            // Kiểm tra đã là thành viên chưa
            $chk = $pdo->prepare("SELECT id FROM club_members WHERE club_id = ? AND user_id = ?");
            $chk->execute([$clubId, $memberId]);
            if ($chk->fetch()) {
                $error = 'Người dùng này đã là thành viên của CLB!';
            } else {
                $ins = $pdo->prepare("INSERT INTO club_members (club_id, user_id, role) VALUES (?, ?, ?)");
                $ins->execute([$clubId, $memberId, $memberRole]);
                $success = 'Đã thêm thành viên mới vào CLB thành công!';
                
                // Reload
                $membersStmt->execute([$clubId]);
                $members = $membersStmt->fetchAll();
            }
        }
    }
    
    // === Xóa thành viên khỏi CLB ===
    if ($action === 'remove_member') {
        $removeMemberId = isset($_POST['remove_member_id']) ? (int)$_POST['remove_member_id'] : 0;
        if ($removeMemberId > 0) {
            try {
                $pdo->beginTransaction();

                $del = $pdo->prepare("DELETE FROM club_members WHERE club_id = ? AND user_id = ?");
                $del->execute([$clubId, $removeMemberId]);

                if ((int)($club['leader_id'] ?? 0) === $removeMemberId) {
                    $clearLeader = $pdo->prepare("UPDATE clubs SET leader_id = NULL WHERE id = ? AND leader_id = ?");
                    $clearLeader->execute([$clubId, $removeMemberId]);
                }

                syncClubAdminStatus($pdo, $removeMemberId);

                $pdo->commit();
                $success = 'Đã xóa thành viên khỏi CLB.';
                
                // Reload
                $clubStmt->execute([$clubId]);
                $club = $clubStmt->fetch();
                $membersStmt->execute([$clubId]);
                $members = $membersStmt->fetchAll();
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Lỗi khi xóa thành viên: ' . $e->getMessage();
            }
        }
    }
}
?>

<div class="dashboard-grid">
    <!-- Sidebar -->
    <aside class="sidebar-card no-print">
        <h3 style="margin-bottom: 15px; font-size: 1.1rem; border-bottom: 1px solid var(--neutral-border); padding-bottom: 8px;">
            🏢 Phòng CTSV
        </h3>
        <ul class="sidebar-menu">
            <li>
                <a href="ctsv_dashboard.php" class="sidebar-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                    Bàn làm việc CTSV
                </a>
            </li>
            <li>
                <a href="#" class="sidebar-link active">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                    Sửa / Bổ nhiệm CLB
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><span>⚠️</span> <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><span>✅</span> <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <!-- Form chỉnh sửa thông tin CLB + Bổ nhiệm Chủ nhiệm -->
        <div class="card">
            <div class="card-title">
                <span>✏️ Chỉnh sửa & Bổ nhiệm Chủ nhiệm: <?php echo htmlspecialchars($club['name']); ?></span>
                <a href="ctsv_dashboard.php" class="btn btn-secondary btn-sm">← Quay lại</a>
            </div>
            
            <form action="edit_club.php?id=<?php echo $clubId; ?>" method="POST">
                <input type="hidden" name="action" value="update_club">
                
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label class="form-label" for="club_name">Tên Câu lạc bộ <span style="color: var(--danger);">*</span></label>
                        <input type="text" id="club_name" name="club_name" class="form-control" value="<?php echo htmlspecialchars($club['name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="club_short">Tên viết tắt <span style="color: var(--danger);">*</span></label>
                        <input type="text" id="club_short" name="club_short" class="form-control" value="<?php echo htmlspecialchars($club['short_name']); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="club_desc">Mô tả / Tôn chỉ CLB</label>
                    <textarea id="club_desc" name="club_desc" class="form-control"><?php echo htmlspecialchars($club['description']); ?></textarea>
                </div>
                
                <div class="form-group" style="border: 2px solid var(--primary); padding: 20px; border-radius: var(--radius-md); background: var(--primary-light);">
                    <label class="form-label" for="leader_id" style="color: var(--primary); font-size: 1rem;">
                        👑 Bổ nhiệm Chủ nhiệm CLB
                    </label>
                    <p style="font-size: 0.82rem; color: var(--neutral-body); margin-bottom: 10px;">
                        Chọn người dùng để bổ nhiệm làm Chủ nhiệm CLB. Nếu thay đổi, chủ nhiệm cũ sẽ được hạ cấp thành thành viên thường, và người được chọn sẽ tự động được cấp quyền quản trị CLB.
                    </p>
                    <select id="leader_id" name="leader_id" class="form-control" style="font-size: 1rem; padding: 12px;">
                        <option value="">-- Chưa chỉ định Chủ nhiệm --</option>
                        <?php foreach ($potentialLeaders as $pl): ?>
                            <option value="<?php echo $pl['id']; ?>" <?php echo ((int)$club['leader_id'] === (int)$pl['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($pl['full_name']); ?> 
                                (<?php echo $pl['student_id'] ? htmlspecialchars($pl['student_id']) : htmlspecialchars($pl['username']); ?>)
                                - <?php echo $pl['role'] === 'club_admin' ? 'BCN CLB' : 'Sinh viên'; ?>
                                <?php echo ((int)$club['leader_id'] === (int)$pl['id']) ? ' ★ Chủ nhiệm hiện tại' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="margin-top: 20px; border-top: 1px solid var(--neutral-border); padding-top: 20px; text-align: right;">
                    <a href="ctsv_dashboard.php" class="btn btn-secondary" style="margin-right: 10px;">Hủy bỏ</a>
                    <button type="submit" class="btn btn-primary">💾 Lưu thay đổi & Bổ nhiệm</button>
                </div>
            </form>
        </div>

        <!-- Quản lý danh sách thành viên CLB -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
            <!-- Danh sách thành viên hiện tại -->
            <div class="card">
                <div class="card-title">
                    <span>👥 Danh sách Thành viên hiện tại</span>
                    <span class="badge badge-primary"><?php echo count($members); ?> người</span>
                </div>
                
                <?php if (count($members) === 0): ?>
                    <div style="text-align: center; padding: 20px; color: var(--neutral-body); font-size: 0.88rem;">
                        CLB này chưa có thành viên nào.
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table style="font-size: 0.85rem;">
                            <thead>
                                <tr>
                                    <th>Họ Tên</th>
                                    <th>Vai Trò</th>
                                    <th style="text-align: right;">Xóa</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($members as $m): ?>
                                    <tr>
                                        <td>
                                            <div style="font-weight: 600;"><?php echo htmlspecialchars($m['full_name']); ?></div>
                                            <div style="font-size: 0.72rem; color: var(--neutral-body);"><?php echo $m['student_id'] ? htmlspecialchars($m['student_id']) : htmlspecialchars($m['username']); ?></div>
                                        </td>
                                        <td>
                                            <?php 
                                                if ($m['role'] === 'president') echo '<span class="badge badge-danger">Chủ nhiệm</span>';
                                                elseif ($m['role'] === 'vice_president') echo '<span class="badge badge-warning">Phó chủ nhiệm</span>';
                                                else echo '<span class="badge badge-primary">Thành viên</span>';
                                            ?>
                                        </td>
                                        <td style="text-align: right;">
                                            <?php if ($m['role'] !== 'president'): ?>
                                                <form action="edit_club.php?id=<?php echo $clubId; ?>" method="POST" style="display: inline;" onsubmit="return confirm('Bạn có chắc chắn muốn xóa thành viên này khỏi CLB?');">
                                                    <input type="hidden" name="action" value="remove_member">
                                                    <input type="hidden" name="remove_member_id" value="<?php echo $m['user_id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm" style="padding: 2px 8px; font-size: 0.72rem;">✕ Xóa</button>
                                                </form>
                                            <?php else: ?>
                                                <span style="font-size: 0.72rem; color: #94a3b8;">Không thể xóa</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Form thêm thành viên mới -->
            <div class="card">
                <div class="card-title">
                    <span>➕ Thêm Thành viên vào CLB</span>
                </div>
                
                <form action="edit_club.php?id=<?php echo $clubId; ?>" method="POST">
                    <input type="hidden" name="action" value="add_member">
                    
                    <div class="form-group">
                        <label class="form-label">Chọn người dùng</label>
                        <select name="member_id" class="form-control" required>
                            <option value="">-- Chọn người dùng --</option>
                            <?php foreach ($potentialLeaders as $pl): ?>
                                <?php 
                                    // Bỏ qua những người đã là thành viên
                                    $alreadyMember = false;
                                    foreach ($members as $m) {
                                        if ((int)$m['user_id'] === (int)$pl['id']) {
                                            $alreadyMember = true;
                                            break;
                                        }
                                    }
                                    if ($alreadyMember) continue;
                                ?>
                                <option value="<?php echo $pl['id']; ?>">
                                    <?php echo htmlspecialchars($pl['full_name']); ?>
                                    (<?php echo $pl['student_id'] ? htmlspecialchars($pl['student_id']) : htmlspecialchars($pl['username']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Vai trò trong CLB</label>
                        <select name="member_role" class="form-control">
                            <option value="member">Thành viên</option>
                            <option value="vice_president">Phó chủ nhiệm</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Thêm thành viên</button>
                </form>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
