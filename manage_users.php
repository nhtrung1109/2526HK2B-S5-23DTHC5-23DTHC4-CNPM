<?php
require_once 'config.php';
checkAccess(['admin']); // Chỉ Admin mới được quản lý users

$action = $_GET['action'] ?? 'list';
$id     = intval($_GET['id'] ?? 0);
$error  = '';

// ===== THÊM / SỬA USER =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $role      = $_POST['role'] ?? 'customer';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';

    if (empty($username) || empty($email)) {
        $error = 'Tên đăng nhập và email không được để trống.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Địa chỉ email không đúng định dạng.';
    } else {
        try {
            if ($action === 'add') {
                if (empty($password) || strlen($password) < 6) {
                    $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
                } else {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("INSERT INTO users (username,email,password,role,full_name,phone) VALUES (?,?,?,?,?,?)");
                    $stmt->execute([$username,$email,$hashed,$role,$full_name,$phone]);
                    $_SESSION['success_message'] = "Tạo tài khoản \"$username\" thành công!";
                    header("Location: manage_users.php"); exit;
                }
            } elseif ($action === 'edit' && $id > 0) {
                if (!empty($password)) {
                    if (strlen($password) < 6) { $error = 'Mật khẩu mới phải có ít nhất 6 ký tự.'; }
                    else {
                        $hashed = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare("UPDATE users SET username=?,email=?,password=?,role=?,full_name=?,phone=? WHERE id=?");
                        $stmt->execute([$username,$email,$hashed,$role,$full_name,$phone,$id]);
                    }
                } else {
                    $stmt = $conn->prepare("UPDATE users SET username=?,email=?,role=?,full_name=?,phone=? WHERE id=?");
                    $stmt->execute([$username,$email,$role,$full_name,$phone,$id]);
                }
                if (empty($error)) {
                    $_SESSION['success_message'] = "Cập nhật tài khoản \"$username\" thành công!";
                    header("Location: manage_users.php"); exit;
                }
            }
        } catch (PDOException $e) {
            $error = "Lỗi: " . $e->getMessage();
        }
    }
}

// ===== XÓA USER =====
if ($action === 'delete' && $id > 0) {
    if ($id === intval($_SESSION['user_id'])) {
        $_SESSION['error_message'] = "Không thể xóa tài khoản của chính mình!";
    } else {
        $conn->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
        $_SESSION['success_message'] = "Đã xóa tài khoản!";
    }
    header("Location: manage_users.php"); exit;
}

// ===== LẤY DỮ LIỆU EDIT =====
$user_edit = null;
if ($action === 'edit' && $id > 0) {
    $s = $conn->prepare("SELECT * FROM users WHERE id=?");
    $s->execute([$id]);
    $user_edit = $s->fetch();
    if (!$user_edit) { header("Location: manage_users.php"); exit; }
}

// ===== DANH SÁCH =====
$search = trim($_GET['search'] ?? '');
$where  = $search ? "WHERE username LIKE ? OR email LIKE ? OR full_name LIKE ?" : "";
$params = $search ? ["%$search%","%$search%","%$search%"] : [];

$all_users_stmt = $conn->prepare("SELECT * FROM users $where ORDER BY role ASC, id ASC");
$all_users_stmt->execute($params);
$all_users = $all_users_stmt->fetchAll();

include 'admin_header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div style="display:flex;align-items:center;gap:12px;margin-bottom:28px;">
    <a href="manage_users.php" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    <h1 style="font-size:1.8rem;font-weight:800;color:var(--dark);">
        <i class="fa-solid fa-user-<?php echo $action==='add'?'plus':'pen-to-square'; ?>" style="color:var(--primary);"></i>
        <?php echo $action === 'add' ? 'Thêm Tài Khoản Mới' : 'Chỉnh Sửa Tài Khoản'; ?>
    </h1>
</div>
<?php if ($error): ?><div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="card" style="max-width:640px;">
    <form action="manage_users.php?action=<?php echo $action; ?><?php echo $id?"&id=$id":''; ?>" method="POST">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Tên Đăng Nhập <span style="color:var(--danger)">*</span></label>
                <input type="text" name="username" class="form-control" required value="<?php echo htmlspecialchars($user_edit['username'] ?? ''); ?>">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Email <span style="color:var(--danger)">*</span></label>
                <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($user_edit['email'] ?? ''); ?>">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Họ &amp; Tên</label>
                <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user_edit['full_name'] ?? ''); ?>">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Số Điện Thoại</label>
                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user_edit['phone'] ?? ''); ?>">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Phân Quyền</label>
                <select name="role" class="form-control">
                    <option value="customer" <?php echo ($user_edit['role'] ?? '') === 'customer' ? 'selected' : ''; ?>>Khách hàng</option>
                    <option value="pharmacist" <?php echo ($user_edit['role'] ?? '') === 'pharmacist' ? 'selected' : ''; ?>>Dược Sĩ</option>
                    <option value="admin" <?php echo ($user_edit['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Quản Trị Viên</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Mật Khẩu <?php echo $action==='add' ? '<span style="color:var(--danger)">*</span>' : '<small style="color:var(--text-secondary)">(để trống = không đổi)</small>'; ?></label>
                <input type="password" name="password" class="form-control" <?php echo $action==='add' ? 'required' : ''; ?> placeholder="<?php echo $action==='add' ? 'Ít nhất 6 ký tự' : 'Để trống nếu không đổi mật khẩu'; ?>">
            </div>
        </div>
        <div style="display:flex;gap:12px;margin-top:28px;">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
            <a href="manage_users.php" class="btn btn-light"><i class="fa-solid fa-xmark"></i> Hủy</a>
        </div>
    </form>
</div>

<?php else: ?>
<!-- DANH SÁCH USERS -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:28px;flex-wrap:wrap;gap:16px;">
    <div>
        <h1 style="font-size:2rem;font-weight:800;color:var(--dark);">
            <i class="fa-solid fa-users" style="color:var(--primary);"></i> Quản Lý Người Dùng
        </h1>
        <p style="color:var(--text-secondary);margin-top:4px;">Tổng: <strong><?php echo count($all_users); ?></strong> tài khoản</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <form action="" method="GET" style="display:flex;gap:8px;">
            <input type="text" name="search" class="form-control" placeholder="Tìm tên, email..." value="<?php echo htmlspecialchars($search); ?>" style="width:220px;padding:10px 16px;">
            <button type="submit" class="btn btn-light btn-sm"><i class="fa-solid fa-search"></i></button>
            <?php if ($search): ?><a href="manage_users.php" class="btn btn-light btn-sm"><i class="fa-solid fa-xmark"></i></a><?php endif; ?>
        </form>
        <a href="manage_users.php?action=add" class="btn btn-primary"><i class="fa-solid fa-user-plus"></i> Thêm Tài Khoản</a>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-responsive" style="margin:0;border:none;border-radius:0;">
        <table>
            <thead>
                <tr>
                    <th>#</th><th>Tên Đăng Nhập</th><th>Họ &amp; Tên</th><th>Email</th><th>Điện Thoại</th><th>Phân Quyền</th><th>Ngày Tạo</th><th style="text-align:center">Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all_users as $i => $u): ?>
                    <tr <?php echo $u['id'] == $_SESSION['user_id'] ? 'style="background:rgba(14,165,233,0.05);"' : ''; ?>>
                        <td style="color:var(--text-secondary);font-size:0.85rem;"><?php echo $i+1; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($u['username']); ?></strong>
                            <?php if ($u['id'] == $_SESSION['user_id']): ?>
                                <span style="font-size:0.75rem;color:var(--primary);font-weight:700;margin-left:6px;">(Bạn)</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($u['full_name'] ?: '—'); ?></td>
                        <td style="font-size:0.9rem;"><?php echo htmlspecialchars($u['email']); ?></td>
                        <td style="font-size:0.9rem;"><?php echo htmlspecialchars($u['phone'] ?: '—'); ?></td>
                        <td>
                            <span class="role-badge <?php echo $u['role']; ?>">
                                <?php
                                    if ($u['role']==='admin') echo 'Quản Trị Viên';
                                    elseif ($u['role']==='pharmacist') echo 'Dược Sĩ';
                                    else echo 'Khách Hàng';
                                ?>
                            </span>
                        </td>
                        <td style="font-size:0.85rem;color:var(--text-secondary);"><?php echo date('d/m/Y', strtotime($u['created_at'])); ?></td>
                        <td>
                            <div class="action-btns" style="justify-content:center;">
                                <a href="manage_users.php?action=edit&id=<?php echo $u['id']; ?>" class="btn btn-light btn-sm"><i class="fa-solid fa-pen-to-square"></i> Sửa</a>
                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                    <a href="manage_users.php?action=delete&id=<?php echo $u['id']; ?>" class="btn btn-danger btn-sm"
                                       onclick="return confirm('Xóa tài khoản \'<?php echo htmlspecialchars(addslashes($u['username'])); ?>\'?')">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include 'admin_footer.php'; ?>
