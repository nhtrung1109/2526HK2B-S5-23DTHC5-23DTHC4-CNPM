<?php
/**
 * setup.php - Tạo lại mật khẩu đúng hash cho tài khoản thử nghiệm
 * Truy cập: http://localhost:8080/pharmacy/setup.php
 * XÓA FILE NÀY SAU KHI CHẠY XONG!
 */
require_once 'config.php';

$password = 'password123';
$hashed   = password_hash($password, PASSWORD_DEFAULT);

$accounts = [
    ['admin',      'admin@smartpharmacy.vn',      'admin',      'Quản Trị Viên', '0901234567'],
    ['pharmacist', 'pharmacist@smartpharmacy.vn', 'pharmacist', 'Nguyễn Thị Lan', '0912345678'],
    ['customer',   'customer@gmail.com',           'customer',   'Trần Văn Minh', '0923456789'],
];

$results = [];
foreach ($accounts as [$username, $email, $role, $full_name, $phone]) {
    // Kiểm tra xem user đã tồn tại chưa
    $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$username]);
    
    if ($check->rowCount() > 0) {
        // Cập nhật mật khẩu
        $stmt = $conn->prepare("UPDATE users SET password=?, email=?, role=?, full_name=?, phone=? WHERE username=?");
        $stmt->execute([$hashed, $email, $role, $full_name, $phone, $username]);
        $results[] = ['status' => 'updated', 'username' => $username];
    } else {
        // Chèn mới
        $stmt = $conn->prepare("INSERT INTO users (username, password, email, role, full_name, phone) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$username, $hashed, $email, $role, $full_name, $phone]);
        $results[] = ['status' => 'created', 'username' => $username];
    }
}

// Tự động import bảng Đơn hàng / Chi tiết đơn hàng từ pharmacy_db_sales.sql
$sql_file = __DIR__ . '/pharmacy_db_sales.sql';
$db_status = '';
$db_ok = false;
if (file_exists($sql_file)) {
    $sql_content = file_get_contents($sql_file);
    try {
        $conn->exec($sql_content);
        $db_status = "Đã thiết lập bảng hóa đơn/bán thuốc thành công!";
        $db_ok = true;
    } catch (PDOException $e) {
        $db_status = "Lỗi khi cập nhật cấu trúc database: " . $e->getMessage();
    }
} else {
    $db_status = "Không tìm thấy file cấu trúc pharmacy_db_sales.sql";
}

// Xác nhận hash đúng
$verify_ok = password_verify($password, $hashed);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Setup - SmartPharmacy</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f0f9ff; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .box { background: white; border-radius: 16px; padding: 40px; max-width: 520px; width: 100%; box-shadow: 0 8px 30px rgba(0,0,0,0.1); }
        h1 { font-size: 1.5rem; color: #0f172a; margin-bottom: 4px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 0.78rem; font-weight: 700; }
        .ok   { background: #d1fae5; color: #059669; }
        .new  { background: #dbeafe; color: #2563eb; }
        .row  { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #f1f5f9; }
        .row:last-child { border: none; }
        code  { background: #f1f5f9; padding: 2px 8px; border-radius: 6px; font-size: 0.9rem; }
        .warn { background: #fef9c3; border: 1px solid #fde047; border-radius: 10px; padding: 14px 18px; margin-top: 24px; font-size: 0.9rem; color: #92400e; }
        .btn  { display: block; background: linear-gradient(135deg, #0ea5e9, #10b981); color: white; text-align: center; padding: 14px; border-radius: 10px; text-decoration: none; font-weight: 700; margin-top: 20px; }
    </style>
</head>
<body>
<div class="box">
    <h1><i class="fa-solid fa-circle-check" style="color:#10b981;"></i> Setup Hoàn Tất!</h1>
    <p style="color:#64748b;margin-bottom:24px;">Mật khẩu các tài khoản đã được cập nhật đúng hash.</p>

    <div style="margin-bottom:20px;">
        <?php foreach ($results as $r): ?>
        <div class="row">
            <strong><?php echo $r['username']; ?></strong>
            <span class="badge <?php echo $r['status']==='updated'?'ok':'new'; ?>">
                <?php echo $r['status']==='updated' ? '✓ Đã cập nhật' : '+ Đã tạo mới'; ?>
            </span>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Trạng thái Cập nhật Cơ sở dữ liệu -->
    <div style="margin-bottom:20px; padding: 12px; border-radius: 8px; background: <?php echo $db_ok ? '#f0fdf4' : '#fef2f2'; ?>; border: 1px solid <?php echo $db_ok ? '#bbf7d0' : '#fecaca'; ?>; font-size: 0.9rem;">
        <strong style="color: <?php echo $db_ok ? '#166534' : '#991b1b'; ?>;">
            <i class="fa-solid <?php echo $db_ok ? 'fa-database' : 'fa-circle-exclamation'; ?>"></i> Cấu trúc database:
        </strong>
        <span style="color: #4b5563; display:block; margin-top:4px;"><?php echo $db_status; ?></span>
    </div>

    <table style="width:100%;font-size:0.9rem;border-collapse:collapse;">
        <tr style="background:#f8fafc;"><th style="padding:10px;text-align:left;">Tên đăng nhập</th><th style="padding:10px;text-align:left;">Mật khẩu</th><th style="padding:10px;text-align:left;">Vai trò</th></tr>
        <tr><td style="padding:10px;border-top:1px solid #f1f5f9;"><code>admin</code></td><td style="padding:10px;border-top:1px solid #f1f5f9;"><code>password123</code></td><td style="padding:10px;border-top:1px solid #f1f5f9;">Quản Trị Viên</td></tr>
        <tr><td style="padding:10px;border-top:1px solid #f1f5f9;"><code>pharmacist</code></td><td style="padding:10px;border-top:1px solid #f1f5f9;"><code>password123</code></td><td style="padding:10px;border-top:1px solid #f1f5f9;">Dược Sĩ</td></tr>
        <tr><td style="padding:10px;border-top:1px solid #f1f5f9;"><code>customer</code></td><td style="padding:10px;border-top:1px solid #f1f5f9;"><code>password123</code></td><td style="padding:10px;border-top:1px solid #f1f5f9;">Khách Hàng</td></tr>
    </table>

    <div class="warn">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <strong>Quan trọng:</strong> Hãy <strong>XÓA</strong> file <code>setup.php</code> sau khi đăng nhập thành công để bảo mật hệ thống!
    </div>

    <a href="login.php" class="btn"><i class="fa-solid fa-right-to-bracket"></i> Đăng Nhập Ngay</a>
</div>
</body>
</html>
