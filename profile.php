<?php
require_once 'config.php';
checkAccess(); // Bất kỳ người dùng đã đăng nhập

$error   = '';
$success = '';
$user_id = $_SESSION['user_id'];

// Lấy thông tin hiện tại
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Địa chỉ email không hợp lệ.';
        } else {
            try {
                // Kiểm tra email trùng với user khác
                $check = $conn->prepare("SELECT id FROM users WHERE email=? AND id != ?");
                $check->execute([$email, $user_id]);
                if ($check->rowCount() > 0) {
                    $error = 'Email này đã được sử dụng bởi tài khoản khác.';
                } else {
                    $conn->prepare("UPDATE users SET full_name=?, email=?, phone=? WHERE id=?")->execute([$full_name,$email,$phone,$user_id]);
                    $_SESSION['success_message'] = "Cập nhật hồ sơ thành công!";
                    header("Location: profile.php"); exit;
                }
            } catch (PDOException $e) {
                $error = "Lỗi: " . $e->getMessage();
            }
        }
    }

    if ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password     = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (!password_verify($current_password, $user['password'])) {
            $error = 'Mật khẩu hiện tại không chính xác.';
        } elseif (strlen($new_password) < 6) {
            $error = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Mật khẩu xác nhận không khớp.';
        } else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $conn->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hashed, $user_id]);
            $_SESSION['success_message'] = "Đổi mật khẩu thành công!";
            header("Location: profile.php"); exit;
        }
    }

    // Re-fetch user after potential update (for error display)
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
}

include 'header.php';
?>

<div style="max-width:680px;margin:0 auto;">
    <div style="display:flex;align-items:center;gap:16px;margin-bottom:32px;">
        <div style="width:70px;height:70px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-size:2rem;color:white;font-weight:800;flex-shrink:0;">
            <?php echo strtoupper(mb_substr($user['username'], 0, 1)); ?>
        </div>
        <div>
            <h1 style="font-size:1.8rem;font-weight:800;color:var(--dark);">Hồ Sơ Cá Nhân</h1>
            <p style="color:var(--text-secondary);margin-top:2px;">
                <span class="role-badge <?php echo $user['role']; ?>">
                    <?php if ($user['role']==='admin') echo 'Quản Trị Viên'; elseif ($user['role']==='pharmacist') echo 'Dược Sĩ'; else echo 'Khách Hàng'; ?>
                </span>
                &nbsp; Tham gia từ <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
            </p>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Cập nhật thông tin -->
    <div class="card" style="margin-bottom:24px;">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:24px;border-bottom:1px solid var(--border-color);padding-bottom:14px;">
            <i class="fa-solid fa-user-pen" style="color:var(--primary);font-size:1.3rem;"></i>
            <h2 style="font-size:1.2rem;font-weight:800;">Thông Tin Cá Nhân</h2>
        </div>
        <form action="profile.php" method="POST">
            <input type="hidden" name="action" value="update_profile">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Tên Đăng Nhập</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled style="opacity:0.7;background:#f8fafc;">
                    <small style="color:var(--text-secondary);font-size:0.8rem;">Tên đăng nhập không thể thay đổi</small>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Họ &amp; Tên</label>
                    <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" placeholder="Nhập họ và tên đầy đủ">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Địa Chỉ Email <span style="color:var(--danger)">*</span></label>
                    <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($user['email']); ?>">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Số Điện Thoại</label>
                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="VD: 0901234567">
                </div>
            </div>
            <button type="submit" class="btn btn-primary" style="margin-top:24px;">
                <i class="fa-solid fa-floppy-disk"></i> Lưu Thông Tin
            </button>
        </form>
    </div>

    <!-- Đổi mật khẩu -->
    <div class="card">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:24px;border-bottom:1px solid var(--border-color);padding-bottom:14px;">
            <i class="fa-solid fa-lock" style="color:var(--secondary);font-size:1.3rem;"></i>
            <h2 style="font-size:1.2rem;font-weight:800;">Đổi Mật Khẩu</h2>
        </div>
        <form action="profile.php" method="POST">
            <input type="hidden" name="action" value="change_password">
            <div class="form-group">
                <label class="form-label">Mật Khẩu Hiện Tại <span style="color:var(--danger)">*</span></label>
                <input type="password" name="current_password" class="form-control" required placeholder="Nhập mật khẩu hiện tại">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Mật Khẩu Mới <span style="color:var(--danger)">*</span></label>
                    <input type="password" name="new_password" class="form-control" required placeholder="Ít nhất 6 ký tự">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Xác Nhận Mật Khẩu Mới <span style="color:var(--danger)">*</span></label>
                    <input type="password" name="confirm_password" class="form-control" required placeholder="Nhập lại mật khẩu mới">
                </div>
            </div>
            <button type="submit" class="btn btn-secondary" style="margin-top:24px;">
                <i class="fa-solid fa-key"></i> Đổi Mật Khẩu
            </button>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>
