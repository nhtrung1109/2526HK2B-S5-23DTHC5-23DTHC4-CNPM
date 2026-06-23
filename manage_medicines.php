<?php
require_once 'config.php';
checkAccess(['admin', 'pharmacist']);

$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);
$error = '';
$success = '';

// ===== XỬ LÝ THÊM / SỬA THUỐC =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name              = trim($_POST['name'] ?? '');
    $active_ingredient = trim($_POST['active_ingredient'] ?? '');
    $dosage            = trim($_POST['dosage'] ?? '');
    $usage_instruction = trim($_POST['usage_instruction'] ?? '');
    $side_effects      = trim($_POST['side_effects'] ?? '');
    $price             = floatval(str_replace(',', '', $_POST['price'] ?? 0));
    $stock_quantity    = intval($_POST['stock_quantity'] ?? 0);
    $manufacturer      = trim($_POST['manufacturer'] ?? '');
    $category          = trim($_POST['category'] ?? '');
    $disease_ids       = isset($_POST['disease_ids']) ? array_map('intval', $_POST['disease_ids']) : [];

    if (empty($name) || empty($active_ingredient) || $price <= 0) {
        $error = 'Vui lòng điền đầy đủ thông tin bắt buộc (Tên thuốc, Hoạt chất, Giá bán).';
    } else {
        try {
            if ($action === 'add') {
                $stmt = $conn->prepare("INSERT INTO medicines (name,active_ingredient,dosage,usage_instruction,side_effects,price,stock_quantity,manufacturer,category) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$name,$active_ingredient,$dosage,$usage_instruction,$side_effects,$price,$stock_quantity,$manufacturer,$category]);
                $new_id = $conn->lastInsertId();
                if (!empty($disease_ids)) {
                    $dm_stmt = $conn->prepare("INSERT IGNORE INTO disease_medicine (disease_id, medicine_id) VALUES (?,?)");
                    foreach ($disease_ids as $did) {
                        $dm_stmt->execute([$did, $new_id]);
                    }
                }
                $_SESSION['success_message'] = "Thêm thuốc \"$name\" thành công!";
                header("Location: manage_medicines.php");
                exit;
            } elseif ($action === 'edit' && $id > 0) {
                $stmt = $conn->prepare("UPDATE medicines SET name=?,active_ingredient=?,dosage=?,usage_instruction=?,side_effects=?,price=?,stock_quantity=?,manufacturer=?,category=? WHERE id=?");
                $stmt->execute([$name,$active_ingredient,$dosage,$usage_instruction,$side_effects,$price,$stock_quantity,$manufacturer,$category,$id]);
                $conn->prepare("DELETE FROM disease_medicine WHERE medicine_id=?")->execute([$id]);
                if (!empty($disease_ids)) {
                    $dm_stmt = $conn->prepare("INSERT IGNORE INTO disease_medicine (disease_id, medicine_id) VALUES (?,?)");
                    foreach ($disease_ids as $did) {
                        $dm_stmt->execute([$did, $id]);
                    }
                }
                $_SESSION['success_message'] = "Cập nhật thuốc \"$name\" thành công!";
                header("Location: manage_medicines.php");
                exit;
            }
        } catch (PDOException $e) {
            $error = "Lỗi cơ sở dữ liệu: " . $e->getMessage();
        }
    }
}

// ===== XỬ LÝ XÓA THUỐC =====
if ($action === 'delete' && $id > 0) {
    try {
        $stmt = $conn->prepare("DELETE FROM medicines WHERE id=?");
        $stmt->execute([$id]);
        $_SESSION['success_message'] = "Đã xóa thuốc thành công!";
        header("Location: manage_medicines.php");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Lỗi khi xóa: " . $e->getMessage();
        header("Location: manage_medicines.php");
        exit;
    }
}

// ===== LẤY DỮ LIỆU CHO FORM =====
$all_diseases = $conn->query("SELECT id, name FROM diseases ORDER BY name ASC")->fetchAll();
$medicine = null;
$selected_disease_ids = [];

if (($action === 'edit') && $id > 0) {
    $medicine = $conn->prepare("SELECT * FROM medicines WHERE id=?");
    $medicine->execute([$id]);
    $medicine = $medicine->fetch();
    if (!$medicine) {
        header("Location: manage_medicines.php");
        exit;
    }
    $dm_rows = $conn->prepare("SELECT disease_id FROM disease_medicine WHERE medicine_id=?");
    $dm_rows->execute([$id]);
    $selected_disease_ids = array_column($dm_rows->fetchAll(), 'disease_id');
}

// ===== LẤY DANH SÁCH THUỐC (có phân trang & tìm kiếm) =====
$search = trim($_GET['search'] ?? '');
$page   = max(1, intval($_GET['page'] ?? 1));
$limit  = 10;
$offset = ($page - 1) * $limit;

$where  = $search ? "WHERE name LIKE ? OR active_ingredient LIKE ? OR category LIKE ?" : "";
$params = $search ? ["%$search%", "%$search%", "%$search%"] : [];

$total_count = $conn->prepare("SELECT COUNT(*) FROM medicines $where");
$total_count->execute($params);
$total = $total_count->fetchColumn();
$total_pages = max(1, ceil($total / $limit));

$medicines_stmt = $conn->prepare("SELECT * FROM medicines $where ORDER BY id DESC LIMIT $limit OFFSET $offset");
$medicines_stmt->execute($params);
$medicines = $medicines_stmt->fetchAll();

include 'admin_header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- ===== FORM THÊM / SỬA THUỐC ===== -->
<div style="display:flex;align-items:center;gap:12px;margin-bottom:28px;">
    <a href="manage_medicines.php" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    <h1 style="font-size:1.8rem;font-weight:800;color:var(--dark);">
        <i class="fa-solid fa-<?php echo $action==='add'?'plus-circle':'pen-to-square'; ?>" style="color:var(--primary);"></i>
        <?php echo $action === 'add' ? 'Thêm Thuốc Mới' : 'Chỉnh Sửa Thuốc'; ?>
    </h1>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="card">
    <form action="manage_medicines.php?action=<?php echo $action; ?><?php echo $id ? "&id=$id" : ''; ?>" method="POST">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
            <div class="form-group" style="margin-bottom:0">
                <label class="form-label">Tên Thuốc <span style="color:var(--danger)">*</span></label>
                <input type="text" name="name" class="form-control" required placeholder="VD: Paracetamol 500mg Stada" value="<?php echo htmlspecialchars($medicine['name'] ?? ''); ?>">
            </div>
            <div class="form-group" style="margin-bottom:0">
                <label class="form-label">Hoạt Chất Chính <span style="color:var(--danger)">*</span></label>
                <input type="text" name="active_ingredient" class="form-control" required placeholder="VD: Paracetamol 500mg" value="<?php echo htmlspecialchars($medicine['active_ingredient'] ?? ''); ?>">
            </div>
            <div class="form-group" style="margin-bottom:0">
                <label class="form-label">Giá Bán (VNĐ/viên) <span style="color:var(--danger)">*</span></label>
                <input type="number" name="price" class="form-control" required min="0" step="500" placeholder="VD: 2500" value="<?php echo $medicine['price'] ?? ''; ?>">
            </div>
            <div class="form-group" style="margin-bottom:0">
                <label class="form-label">Tồn Kho (viên)</label>
                <input type="number" name="stock_quantity" class="form-control" min="0" placeholder="VD: 100" value="<?php echo $medicine['stock_quantity'] ?? 0; ?>">
            </div>
            <div class="form-group" style="margin-bottom:0">
                <label class="form-label">Liều Dùng</label>
                <input type="text" name="dosage" class="form-control" placeholder="VD: 1-2 viên/lần, 3 lần/ngày" value="<?php echo htmlspecialchars($medicine['dosage'] ?? ''); ?>">
            </div>
            <div class="form-group" style="margin-bottom:0">
                <label class="form-label">Nhà Sản Xuất</label>
                <input type="text" name="manufacturer" class="form-control" placeholder="VD: Stada VN" value="<?php echo htmlspecialchars($medicine['manufacturer'] ?? ''); ?>">
            </div>
            <div class="form-group" style="margin-bottom:0">
                <label class="form-label">Phân Loại</label>
                <input type="text" name="category" class="form-control" placeholder="VD: Hạ sốt - Giảm đau" value="<?php echo htmlspecialchars($medicine['category'] ?? ''); ?>">
            </div>
        </div>

        <div class="form-group" style="margin-top:24px;">
            <label class="form-label">Hướng Dẫn Sử Dụng</label>
            <textarea name="usage_instruction" class="form-control" rows="3" placeholder="Hướng dẫn cụ thể cách dùng thuốc..."><?php echo htmlspecialchars($medicine['usage_instruction'] ?? ''); ?></textarea>
        </div>
        <div class="form-group">
            <label class="form-label">Tác Dụng Phụ</label>
            <textarea name="side_effects" class="form-control" rows="2" placeholder="Liệt kê các tác dụng phụ có thể gặp..."><?php echo htmlspecialchars($medicine['side_effects'] ?? ''); ?></textarea>
        </div>

        <div class="form-group">
            <label class="form-label"><i class="fa-solid fa-virus" style="color:var(--primary)"></i> Áp dụng cho Bệnh lý</label>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;background:rgba(248,250,252,0.8);border:1px solid var(--border-color);border-radius:var(--radius-sm);padding:16px;">
                <?php foreach ($all_diseases as $d): ?>
                    <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-size:0.9rem;font-weight:600;">
                        <input type="checkbox" name="disease_ids[]" value="<?php echo $d['id']; ?>"
                            <?php echo in_array($d['id'], $selected_disease_ids) ? 'checked' : ''; ?>
                            style="width:18px;height:18px;accent-color:var(--primary);">
                        <?php echo htmlspecialchars($d['name']); ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div style="display:flex;gap:12px;margin-top:8px;">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> <?php echo $action==='add' ? 'Thêm Thuốc' : 'Lưu Thay Đổi'; ?>
            </button>
            <a href="manage_medicines.php" class="btn btn-light"><i class="fa-solid fa-xmark"></i> Hủy</a>
        </div>
    </form>
</div>

<?php else: ?>
<!-- ===== DANH SÁCH THUỐC ===== -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:28px;flex-wrap:wrap;gap:16px;">
    <div>
        <h1 style="font-size:2rem;font-weight:800;color:var(--dark);">
            <i class="fa-solid fa-pills" style="color:var(--primary);"></i> Quản Lý Thuốc
        </h1>
        <p style="color:var(--text-secondary);margin-top:4px;">Tổng: <strong><?php echo $total; ?></strong> loại thuốc trong hệ thống</p>
    </div>
    <div style="display:flex;gap:12px;flex-wrap:wrap;">
        <form action="" method="GET" style="display:flex;gap:8px;">
            <input type="text" name="search" class="form-control" placeholder="Tìm theo tên, hoạt chất..." value="<?php echo htmlspecialchars($search); ?>" style="width:260px;padding:10px 16px;">
            <button type="submit" class="btn btn-light btn-sm"><i class="fa-solid fa-search"></i></button>
            <?php if ($search): ?>
                <a href="manage_medicines.php" class="btn btn-light btn-sm"><i class="fa-solid fa-xmark"></i></a>
            <?php endif; ?>
        </form>
        <a href="manage_medicines.php?action=add" class="btn btn-primary">
            <i class="fa-solid fa-plus"></i> Thêm Thuốc Mới
        </a>
    </div>
</div>

<div class="card" style="padding:0;overflow:hidden;">
    <div class="table-responsive" style="margin:0;border:none;border-radius:0;">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tên Thuốc</th>
                    <th>Hoạt Chất</th>
                    <th>Phân Loại</th>
                    <th>Giá Bán</th>
                    <th>Tồn Kho</th>
                    <th style="text-align:center;">Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($medicines)): ?>
                    <?php foreach ($medicines as $i => $med): ?>
                        <tr>
                            <td style="color:var(--text-secondary);font-size:0.85rem;"><?php echo $offset + $i + 1; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($med['name']); ?></strong>
                                <?php if ($med['manufacturer']): ?>
                                    <div style="font-size:0.8rem;color:var(--text-secondary);margin-top:2px;"><?php echo htmlspecialchars($med['manufacturer']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:0.9rem;"><?php echo htmlspecialchars($med['active_ingredient']); ?></td>
                            <td>
                                <?php if ($med['category']): ?>
                                    <span style="background:rgba(14,165,233,0.1);color:var(--primary);padding:3px 10px;border-radius:20px;font-size:0.8rem;font-weight:700;">
                                        <?php echo htmlspecialchars($med['category']); ?>
                                    </span>
                                <?php else: echo '<span style="color:var(--text-secondary);font-size:0.85rem;">—</span>'; endif; ?>
                            </td>
                            <td style="font-weight:700;color:var(--secondary);"><?php echo number_format($med['price'],0,',','.'); ?> đ</td>
                            <td>
                                <span style="font-weight:700;color:<?php echo $med['stock_quantity'] > 10 ? 'var(--success)' : ($med['stock_quantity'] > 0 ? 'var(--warning)' : 'var(--danger)'); ?>">
                                    <?php echo $med['stock_quantity'] > 0 ? $med['stock_quantity'] . ' viên' : 'Hết hàng'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-btns" style="justify-content:center;">
                                    <a href="manage_medicines.php?action=edit&id=<?php echo $med['id']; ?>" class="btn btn-light btn-sm">
                                        <i class="fa-solid fa-pen-to-square"></i> Sửa
                                    </a>
                                    <a href="manage_medicines.php?action=delete&id=<?php echo $med['id']; ?>" class="btn btn-danger btn-sm"
                                       onclick="return confirm('Bạn chắc chắn muốn xóa thuốc \'<?php echo htmlspecialchars(addslashes($med['name'])); ?>\'?')">
                                        <i class="fa-solid fa-trash"></i> Xóa
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align:center;padding:60px 20px;color:var(--text-secondary);">
                            <i class="fa-solid fa-pills" style="font-size:3rem;margin-bottom:16px;display:block;opacity:0.3;"></i>
                            <?php echo $search ? "Không tìm thấy thuốc nào khớp với \"$search\"" : "Chưa có dữ liệu thuốc nào."; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Phân trang -->
    <?php if ($total_pages > 1): ?>
        <div style="display:flex;justify-content:center;align-items:center;gap:8px;padding:20px;border-top:1px solid var(--border-color);">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-light btn-sm"><i class="fa-solid fa-chevron-left"></i></a>
            <?php endif; ?>
            <?php for ($p = max(1,$page-2); $p <= min($total_pages,$page+2); $p++): ?>
                <a href="?page=<?php echo $p; ?>&search=<?php echo urlencode($search); ?>"
                   class="btn btn-sm <?php echo $p === $page ? 'btn-primary' : 'btn-light'; ?>"><?php echo $p; ?></a>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-light btn-sm"><i class="fa-solid fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php include 'admin_footer.php'; ?>
