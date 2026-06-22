<?php
// register.php
require_once __DIR__ . '/config/db.php';

// Nếu đã đăng nhập, tự động chuyển hướng
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'ctsv_admin') {
        header("Location: ctsv_dashboard.php");
    } elseif ($_SESSION['role'] === 'club_admin') {
        header("Location: club_dashboard.php");
    } else {
        header("Location: student_dashboard.php");
    }
    exit;
}

$error = '';
$success = '';

// Lấy danh sách câu lạc bộ để hiển thị cho BCN CLB đăng ký
$clubsStmt = $pdo->query("SELECT * FROM clubs ORDER BY name ASC");
$allClubs = $clubsStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $fullName = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $studentId = isset($_POST['student_id']) ? trim($_POST['student_id']) : null;
    $clubId = isset($_POST['club_id']) ? (int)$_POST['club_id'] : null;

    if (!empty($username) && !empty($password) && !empty($fullName) && !empty($email) && in_array($role, ['student', 'club_admin'])) {
        try {
            // Kiểm tra tên đăng nhập tồn tại chưa
            $chkStmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $chkStmt->execute([$username]);
            if ($chkStmt->fetch()) {
                $error = 'Tên đăng nhập này đã tồn tại trên hệ thống!';
            } else {
                // Kiểm tra MSSV tồn tại chưa nếu là sinh viên
                if ($role === 'student' && !empty($studentId)) {
                    $chkSv = $pdo->prepare("SELECT id FROM users WHERE student_id = ?");
                    $chkSv->execute([$studentId]);
                    if ($chkSv->fetch()) {
                        $error = 'Mã số sinh viên (MSSV) này đã được đăng ký!';
                    }
                }
                
                if (empty($error)) {
                    // Mã hóa mật khẩu
                    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                    
                    $pdo->beginTransaction();
                    
                    // Thêm tài khoản mới
                    $insStmt = $pdo->prepare("
                        INSERT INTO users (username, password, full_name, email, role, student_id, club_id) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $insStmt->execute([
                        $username, 
                        $hashedPassword, 
                        $fullName, 
                        $email, 
                        $role, 
                        ($role === 'student') ? $studentId : null,
                        ($role === 'club_admin') ? $clubId : null
                    ]);
                    
                    $newUserId = $pdo->lastInsertId();
                    
                    // Logic bổ sung theo vai trò
                    if ($role === 'student') {
                        // Khởi tạo bảng điểm rèn luyện mặc định cho sinh viên mới trong học kỳ HK242
                        $initPoints = $pdo->prepare("INSERT INTO student_points (user_id, semester, points) VALUES (?, 'HK242', 0)");
                        $initPoints->execute([$newUserId]);
                    } elseif ($role === 'club_admin' && $clubId > 0) {
                        // Đăng ký làm thành viên chính của câu lạc bộ đó với tư cách president / leader
                        $insMember = $pdo->prepare("INSERT INTO club_members (club_id, user_id, role) VALUES (?, ?, 'president')");
                        $insMember->execute([$clubId, $newUserId]);
                        
                        // Cập nhật lại leader của câu lạc bộ
                        $updClub = $pdo->prepare("UPDATE clubs SET leader_id = ? WHERE id = ?");
                        $updClub->execute([$newUserId, $clubId]);
                    }
                    
                    $pdo->commit();
                    $success = 'Đăng ký tài khoản thành công! Vui lòng quay lại trang Đăng nhập.';
                }
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Lỗi hệ thống trong quá trình đăng ký: ' . $e->getMessage();
        }
    } else {
        $error = 'Vui lòng nhập đầy đủ các trường thông tin bắt buộc!';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký tài khoản - Club & Event Platform</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .role-conditional {
            display: none;
        }
        .role-conditional.active {
            display: block;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="login-card" style="max-width: 550px; margin: 40px auto;">
            <div class="login-header">
                <div class="app-logo-icon" style="margin: 0 auto 15px auto;">E</div>
                <h2>Đăng Ký Tài Khoản</h2>
                <p style="color: var(--neutral-body); font-size: 0.88rem; margin-top: 5px;">Tham gia hệ thống quản lý sự kiện và CLB</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <span>⚠️</span> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <span>✅</span> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <form action="register.php" method="POST">
                <div class="form-group">
                    <label class="form-label" for="full_name">Họ và Tên <span style="color: var(--danger);">*</span></label>
                    <input type="text" id="full_name" name="full_name" class="form-control" placeholder="Ví dụ: Nguyễn Văn C" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="email">Địa chỉ Email <span style="color: var(--danger);">*</span></label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="Ví dụ: sv.c@student.edu.vn" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="role">Vai trò đăng ký <span style="color: var(--danger);">*</span></label>
                    <select id="role" name="role" class="form-control" onchange="toggleRoleFields()" required>
                        <option value="student">Sinh viên tham gia sự kiện</option>
                        <option value="club_admin">Ban chủ nhiệm Câu lạc bộ</option>
                    </select>
                </div>

                <!-- Trường ẩn dành riêng cho Sinh viên -->
                <div id="student_fields" class="form-group role-conditional active">
                    <label class="form-label" for="student_id">Mã số sinh viên (MSSV) <span style="color: var(--danger);">*</span></label>
                    <input type="text" id="student_id" name="student_id" class="form-control" placeholder="Ví dụ: SV004">
                </div>

                <!-- Trường ẩn dành riêng cho BCN Câu lạc bộ -->
                <div id="club_fields" class="form-group role-conditional">
                    <label class="form-label" for="club_id">Lựa chọn Câu lạc bộ quản lý <span style="color: var(--danger);">*</span></label>
                    <select id="club_id" name="club_id" class="form-control">
                        <option value="">-- Chọn câu lạc bộ --</option>
                        <?php foreach ($allClubs as $club): ?>
                            <option value="<?php echo $club['id']; ?>">
                                CLB <?php echo htmlspecialchars($club['name']); ?> (<?php echo htmlspecialchars($club['short_name']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="border-top: 1px solid var(--neutral-border); margin-top: 20px; padding-top: 20px;"></div>

                <div class="form-group">
                    <label class="form-label" for="username">Tên đăng nhập <span style="color: var(--danger);">*</span></label>
                    <input type="text" id="username" name="username" class="form-control" placeholder="Ví dụ: sv_tuan, bcn_it" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Mật khẩu <span style="color: var(--danger);">*</span></label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Nhập mật khẩu của bạn" required>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 1rem; margin-top: 10px;">Đăng Ký Ngay</button>
            </form>
            
            <div style="text-align: center; margin-top: 20px; display: flex; justify-content: space-between;">
                <a href="login.php" style="color: var(--primary); text-decoration: none; font-weight: 600; font-size: 0.9rem;">← Quay lại Đăng nhập</a>
                <a href="index.php" style="color: var(--neutral-body); text-decoration: none; font-weight: 600; font-size: 0.9rem;">Trang chủ →</a>
            </div>
        </div>
    </div>

    <script>
    function toggleRoleFields() {
        const role = document.getElementById('role').value;
        const studentFields = document.getElementById('student_fields');
        const clubFields = document.getElementById('club_fields');
        const studentInput = document.getElementById('student_id');
        const clubSelect = document.getElementById('club_id');
        
        if (role === 'student') {
            studentFields.classList.add('active');
            clubFields.classList.remove('active');
            studentInput.required = true;
            clubSelect.required = false;
        } else {
            studentFields.classList.remove('active');
            clubFields.classList.add('active');
            studentInput.required = false;
            clubSelect.required = true;
        }
    }
    
    // Chạy lúc load trang
    toggleRoleFields();
    </script>

</body>
</html>
