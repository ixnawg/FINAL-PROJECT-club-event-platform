<?php
// export_points.php
require_once __DIR__ . '/config/db.php';

// Kiểm tra quyền CTSV
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ctsv_admin') {
    die("Từ chối truy cập: Bạn không có quyền tải file này.");
}

$semester = isset($_GET['semester']) ? trim($_GET['semester']) : 'HK242';

// Truy vấn danh sách điểm rèn luyện sinh viên
$stmt = $pdo->prepare("
    SELECT u.student_id, u.full_name, u.email, 
           COALESCE(sp.points, 0) as semester_points
    FROM users u
    LEFT JOIN student_points sp ON u.id = sp.user_id AND sp.semester = ?
    WHERE u.role = 'student'
    ORDER BY u.student_id ASC
");
$stmt->execute([$semester]);
$students = $stmt->fetchAll();

// Đặt headers để tải xuống file CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="diem_ren_luyen_' . $semester . '.csv"');

// Ghi UTF-8 BOM để Excel hiển thị đúng dấu tiếng Việt
echo "\xEF\xBB\xBF";

$output = fopen('php://output', 'w');

// Ghi tiêu đề cột
fputcsv($output, ['Mã Sinh Viên', 'Họ và Tên', 'Email', 'Học Kỳ', 'Điểm Rèn Luyện']);

// Ghi dữ liệu sinh viên
foreach ($students as $st) {
    fputcsv($output, [
        $st['student_id'],
        $st['full_name'],
        $st['email'],
        $semester,
        $st['semester_points']
    ]);
}

fclose($output);
exit;
?>
