<?php
// db_inspector.php
require_once __DIR__ . '/header.php';

// Chỉ cho phép admin xem DB Inspector hoặc người dùng đang thử nghiệm (chúng ta mở quyền xem cho tất cả trong chế độ mô phỏng để giáo viên dễ chấm bài)
// Nhưng nút Reset thì ai cũng có thể bấm để test lại từ đầu.

$msg = '';
if (isset($_POST['action']) && $_POST['action'] === 'reset_db') {
    try {
        $schemaFile = __DIR__ . '/database/schema.sql';
        if (file_exists($schemaFile)) {
            $sql = file_get_contents($schemaFile);
            
            // Xóa và tạo lại toàn bộ DB
            $pdo->exec($sql);
            
            // Xóa session để đăng nhập lại tránh lệch dữ liệu
            session_unset();
            session_destroy();
            
            header("Location: db_inspector.php?msg=reset_success");
            exit;
        } else {
            $msg = "Không tìm thấy file schema.sql tại " . htmlspecialchars($schemaFile);
        }
    } catch (Exception $e) {
        $msg = "Lỗi khi reset cơ sở dữ liệu: " . $e->getMessage();
    }
}

if (isset($_GET['msg']) && $_GET['msg'] === 'reset_success') {
    $msg = "Đã khôi phục cơ sở dữ liệu về trạng thái mẫu ban đầu thành công! Phiên đăng nhập cũ đã được xóa, hãy đăng nhập lại.";
}

// Bảng hiện tại đang được chọn (mặc định 'users')
$activeTable = isset($_GET['table']) ? trim($_GET['table']) : 'users';

// Danh sách 9 bảng hợp lệ
$validTables = [
    'users' => 'Tài khoản hệ thống',
    'clubs' => 'Câu lạc bộ',
    'club_members' => 'Thành viên CLB',
    'events' => 'Sự kiện ngoại khóa',
    'event_registrations' => 'Đăng ký sự kiện',
    'checkin_logs' => 'Nhật ký Check-in',
    'activity_point_rules' => 'Quy định điểm rèn luyện',
    'student_points' => 'Hồ sơ điểm rèn luyện SV',
    'certificates' => 'Chứng nhận đã cấp'
];

if (!array_key_exists($activeTable, $validTables)) {
    $activeTable = 'users';
}

// Lấy dữ liệu của bảng được chọn
$tableData = [];
$columns = [];
try {
    // Lấy tên các cột
    $colStmt = $pdo->query("DESCRIBE `$activeTable`");
    $columns = $colStmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Lấy dữ liệu hàng
    $dataStmt = $pdo->query("SELECT * FROM `$activeTable` LIMIT 100");
    $tableData = $dataStmt->fetchAll();
} catch (Exception $e) {
    $msg = "Không thể đọc dữ liệu của bảng $activeTable: " . $e->getMessage();
}
?>

<div class="card no-print" style="margin-bottom: 24px; border: 1px solid #0d9488; background: rgba(13, 148, 136, 0.05);">
    <div class="card-title" style="color: #0d9488; border-bottom: 1px solid rgba(13, 148, 136, 0.2);">
        <span>🔍 Trình Thanh Tra Cơ Sở Dữ Liệu (9 Bảng gợi ý)</span>
        <form action="db_inspector.php" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa toàn bộ dữ liệu hiện tại và khôi phục lại dữ liệu mẫu ban đầu?');">
            <input type="hidden" name="action" value="reset_db">
            <button type="submit" class="btn btn-danger btn-sm">🔄 Khôi Phục Dữ Liệu Mẫu (Reset DB)</button>
        </form>
    </div>
    
    <p style="font-size: 0.85rem; color: var(--neutral-body);">
        Công cụ này cho phép giáo viên hoặc người đánh giá xem cấu trúc dữ liệu thực tế lưu trong MySQL của 9 bảng. Khi thực hiện các hành động Đăng ký, Check-in hoặc Cộng điểm, dữ liệu ở đây sẽ thay đổi theo thời gian thực!
    </p>
    
    <?php if (!empty($msg)): ?>
        <div class="alert alert-warning" style="margin-top: 15px;">
            <span>ℹ️</span> <?php echo htmlspecialchars($msg); ?>
        </div>
    <?php endif; ?>
</div>

<!-- Tabs Chọn Bảng -->
<div class="db-tabs no-print">
    <?php foreach ($validTables as $tableName => $tableLabel): ?>
        <a href="db_inspector.php?table=<?php echo $tableName; ?>" class="db-tab-btn <?php echo $activeTable === $tableName ? 'active' : ''; ?>">
            📁 <?php echo $tableName; ?> (<?php echo $tableLabel; ?>)
        </a>
    <?php endforeach; ?>
</div>

<!-- Nội dung bảng dữ liệu -->
<div class="card">
    <div class="card-title">
        <span>📋 Bảng dữ liệu thực tế: <code style="font-size: 1.2rem; color: var(--primary);"><?php echo $activeTable; ?></code></span>
        <span class="badge badge-success"><?php echo count($tableData); ?> dòng</span>
    </div>

    <?php if (count($tableData) === 0): ?>
        <div style="text-align: center; padding: 40px 20px; color: var(--neutral-body);">
            Chưa có dòng dữ liệu nào trong bảng này.
        </div>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <?php foreach ($columns as $col): ?>
                            <th><?php echo htmlspecialchars($col); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tableData as $row): ?>
                        <tr>
                            <?php foreach ($columns as $col): ?>
                                <td>
                                    <?php 
                                        if ($row[$col] === null) {
                                            echo '<em style="color: #94a3b8;">NULL</em>';
                                        } elseif ($col === 'password') {
                                            echo '<span style="font-size:0.75rem; color:#94a3b8;" title="' . htmlspecialchars($row[$col]) . '">[Bcrypt Hash]</span>';
                                        } else {
                                            echo htmlspecialchars($row[$col]);
                                        }
                                    ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
