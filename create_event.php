<?php
// create_event.php
require_once __DIR__ . '/config/db.php';

// Kiểm tra quyền CLB
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'club_admin' || empty($_SESSION['club_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/header.php';

$clubId = $_SESSION['club_id'];
$error = '';

// Truy vấn các quy định điểm rèn luyện để sinh viên chọn
$rulesStmt = $pdo->query("SELECT * FROM activity_point_rules ORDER BY points DESC");
$rules = $rulesStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $location = trim($_POST['location']);
    $dateTime = trim($_POST['date_time']);
    $capacity = (int)$_POST['capacity'];
    $ruleId = (int)$_POST['activity_point_rule_id'];
    
    if (!empty($title) && !empty($location) && !empty($dateTime) && $capacity > 0 && $ruleId > 0) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO events (title, description, club_id, location, date_time, capacity, activity_point_rule_id, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'published')
            ");
            $stmt->execute([$title, $description, $clubId, $location, $dateTime, $capacity, $ruleId]);
            
            header("Location: club_dashboard.php?msg=event_created");
            exit;
        } catch (Exception $e) {
            $error = 'Lỗi lưu trữ dữ liệu: ' . $e->getMessage();
        }
    } else {
        $error = 'Vui lòng nhập đầy đủ các trường thông tin bắt buộc!';
    }
}
?>

<div class="dashboard-grid">
    <!-- Sidebar -->
    <aside class="sidebar-card no-print">
        <h3 style="margin-bottom: 15px; font-size: 1.1rem; border-bottom: 1px solid var(--neutral-border); padding-bottom: 8px;">
            📢 Bàn Làm Việc CLB
        </h3>
        <ul class="sidebar-menu">
            <li>
                <a href="club_dashboard.php" class="sidebar-link active">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                    Quản lý CLB & Quét mã
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div class="card">
            <div class="card-title">
                <span>➕ Tạo Sự Kiện Mới Cho Câu Lạc Bộ</span>
                <a href="club_dashboard.php" class="btn btn-secondary btn-sm">Quay lại</a>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <span>⚠️</span> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form action="create_event.php" method="POST">
                <div class="form-group">
                    <label class="form-label" for="title">Tên sự kiện <span style="color: var(--danger);">*</span></label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="Ví dụ: Lập trình Hackathon 2026" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="description">Mô tả sự kiện</label>
                    <textarea id="description" name="description" class="form-control" placeholder="Mô tả nội dung chương trình, điều kiện tham gia..."></textarea>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label class="form-label" for="location">Địa điểm tổ chức <span style="color: var(--danger);">*</span></label>
                        <input type="text" id="location" name="location" class="form-control" placeholder="Ví dụ: Hội trường C2" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="date_time">Thời gian diễn ra <span style="color: var(--danger);">*</span></label>
                        <input type="datetime-local" id="date_time" name="date_time" class="form-control" required>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label class="form-label" for="capacity">Sức chứa tối đa (Số lượng vé bán ra) <span style="color: var(--danger);">*</span></label>
                        <input type="number" id="capacity" name="capacity" class="form-control" min="1" placeholder="Ví dụ: 50" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="activity_point_rule_id">Phân loại & Điểm rèn luyện <span style="color: var(--danger);">*</span></label>
                        <select id="activity_point_rule_id" name="activity_point_rule_id" class="form-control" required>
                            <option value="">-- Chọn phân loại sự kiện --</option>
                            <?php foreach ($rules as $r): ?>
                                <option value="<?php echo $r['id']; ?>">
                                    <?php echo htmlspecialchars($r['name']); ?> (+<?php echo $r['points']; ?> ĐRL)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div style="margin-top: 20px; border-top: 1px solid var(--neutral-border); padding-top: 20px; text-align: right;">
                    <a href="club_dashboard.php" class="btn btn-secondary" style="margin-right: 10px;">Hủy bỏ</a>
                    <button type="submit" class="btn btn-primary">Xác Nhận Đăng Sự Kiện</button>
                </div>
            </form>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
