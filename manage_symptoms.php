<?php
require_once 'config.php';
checkAccess(['admin', 'pharmacist']);

$action = $_GET['action'] ?? 'list';
$id     = intval($_GET['id'] ?? 0);
$error  = '';

// ===== XỬ LÝ THÊM / SỬA TRIỆU CHỨNG =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_type  = $_POST['post_type'] ?? '';
    
    if ($post_type === 'symptom') {
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        if (empty($name)) {
            $error = 'Tên triệu chứng không được để trống.';
        } else {
            try {
                if ($action === 'add_symptom') {
                    $stmt = $conn->prepare("INSERT INTO symptoms (name, description) VALUES (?,?)");
                    $stmt->execute([$name, $description]);
                    $_SESSION['success_message'] = "Thêm triệu chứng \"$name\" thành công!";
                } elseif ($action === 'edit_symptom' && $id > 0) {
                    $stmt = $conn->prepare("UPDATE symptoms SET name=?, description=? WHERE id=?");
                    $stmt->execute([$name, $description, $id]);
                    $_SESSION['success_message'] = "Cập nhật triệu chứng \"$name\" thành công!";
                }
                header("Location: manage_symptoms.php");
                exit;
            } catch (PDOException $e) {
                $error = "Lỗi: " . $e->getMessage();
            }
        }
    }

    if ($post_type === 'disease') {
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $severity    = $_POST['severity'] ?? 'nhẹ';
        $symptom_ids = isset($_POST['symptom_ids']) ? array_map('intval', $_POST['symptom_ids']) : [];
        $medicine_ids= isset($_POST['medicine_ids']) ? array_map('intval', $_POST['medicine_ids']) : [];
        if (empty($name)) {
            $error = 'Tên bệnh lý không được để trống.';
        } else {
            try {
                if ($action === 'add_disease') {
                    $stmt = $conn->prepare("INSERT INTO diseases (name, description, severity) VALUES (?,?,?)");
                    $stmt->execute([$name, $description, $severity]);
                    $new_id = $conn->lastInsertId();
                    if (!empty($symptom_ids)) {
                        $s = $conn->prepare("INSERT IGNORE INTO symptom_disease (symptom_id, disease_id) VALUES (?,?)");
                        foreach ($symptom_ids as $sid) { $s->execute([$sid, $new_id]); }
                    }
                    if (!empty($medicine_ids)) {
                        $m = $conn->prepare("INSERT IGNORE INTO disease_medicine (disease_id, medicine_id) VALUES (?,?)");
                        foreach ($medicine_ids as $mid) { $m->execute([$new_id, $mid]); }
                    }
                    $_SESSION['success_message'] = "Thêm bệnh lý \"$name\" thành công!";
                } elseif ($action === 'edit_disease' && $id > 0) {
                    $stmt = $conn->prepare("UPDATE diseases SET name=?, description=?, severity=? WHERE id=?");
                    $stmt->execute([$name, $description, $severity, $id]);
                    $conn->prepare("DELETE FROM symptom_disease WHERE disease_id=?")->execute([$id]);
                    $conn->prepare("DELETE FROM disease_medicine WHERE disease_id=?")->execute([$id]);
                    if (!empty($symptom_ids)) {
                        $s = $conn->prepare("INSERT IGNORE INTO symptom_disease (symptom_id, disease_id) VALUES (?,?)");
                        foreach ($symptom_ids as $sid) { $s->execute([$sid, $id]); }
                    }
                    if (!empty($medicine_ids)) {
                        $m = $conn->prepare("INSERT IGNORE INTO disease_medicine (disease_id, medicine_id) VALUES (?,?)");
                        foreach ($medicine_ids as $mid) { $m->execute([$id, $mid]); }
                    }
                    $_SESSION['success_message'] = "Cập nhật bệnh lý \"$name\" thành công!";
                }
                header("Location: manage_symptoms.php");
                exit;
            } catch (PDOException $e) {
                $error = "Lỗi: " . $e->getMessage();
            }
        }
    }
}

// ===== XỬ LÝ XÓA =====
if ($action === 'delete_symptom' && $id > 0) {
    $conn->prepare("DELETE FROM symptoms WHERE id=?")->execute([$id]);
    $_SESSION['success_message'] = "Đã xóa triệu chứng.";
    header("Location: manage_symptoms.php"); exit;
}
if ($action === 'delete_disease' && $id > 0) {
    $conn->prepare("DELETE FROM diseases WHERE id=?")->execute([$id]);
    $_SESSION['success_message'] = "Đã xóa bệnh lý.";
    header("Location: manage_symptoms.php"); exit;
}

// ===== LẤY DỮ LIỆU CHỈNH SỬA =====
$symptom_edit = null;
$disease_edit = null;
$selected_symptom_ids = [];
$selected_medicine_ids = [];

if ($action === 'edit_symptom' && $id > 0) {
    $s = $conn->prepare("SELECT * FROM symptoms WHERE id=?");
    $s->execute([$id]);
    $symptom_edit = $s->fetch();
}
if ($action === 'edit_disease' && $id > 0) {
    $d = $conn->prepare("SELECT * FROM diseases WHERE id=?");
    $d->execute([$id]);
    $disease_edit = $d->fetch();
    $sr = $conn->prepare("SELECT symptom_id FROM symptom_disease WHERE disease_id=?");
    $sr->execute([$id]);
    $selected_symptom_ids = array_column($sr->fetchAll(), 'symptom_id');
    $mr = $conn->prepare("SELECT medicine_id FROM disease_medicine WHERE disease_id=?");
    $mr->execute([$id]);
    $selected_medicine_ids = array_column($mr->fetchAll(), 'medicine_id');
}

// ===== LẤY DANH SÁCH =====
$all_symptoms = $conn->query("SELECT * FROM symptoms ORDER BY name ASC")->fetchAll();
$all_medicines = $conn->query("SELECT id, name FROM medicines ORDER BY name ASC")->fetchAll();

$diseases_stmt = $conn->query("
    SELECT d.*, COUNT(DISTINCT sd.symptom_id) as symptom_count, COUNT(DISTINCT dm.medicine_id) as medicine_count
    FROM diseases d
    LEFT JOIN symptom_disease sd ON d.id = sd.disease_id
    LEFT JOIN disease_medicine dm ON d.id = dm.disease_id
    GROUP BY d.id ORDER BY d.name ASC
");
$all_diseases = $diseases_stmt->fetchAll();

include 'admin_header.php';
?>

<?php if (in_array($action, ['add_symptom','edit_symptom'])): ?>
<!-- ===== FORM TRIỆU CHỨNG ===== -->
<div style="display:flex;align-items:center;gap:12px;margin-bottom:28px;">
    <a href="manage_symptoms.php" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    <h1 style="font-size:1.8rem;font-weight:800;color:var(--dark);">
        <i class="fa-solid fa-<?php echo $action==='add_symptom'?'plus-circle':'pen-to-square'; ?>" style="color:var(--primary);"></i>
        <?php echo $action === 'add_symptom' ? 'Thêm Triệu Chứng Mới' : 'Chỉnh Sửa Triệu Chứng'; ?>
    </h1>
</div>
<?php if ($error): ?><div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<div class="card" style="max-width:600px;">
    <form action="manage_symptoms.php?action=<?php echo $action; ?><?php echo $id?"&id=$id":''; ?>" method="POST">
        <input type="hidden" name="post_type" value="symptom">
        <div class="form-group">
            <label class="form-label">Tên Triệu Chứng <span style="color:var(--danger)">*</span></label>
            <input type="text" name="name" class="form-control" required placeholder="VD: Sốt cao" value="<?php echo htmlspecialchars($symptom_edit['name'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Mô Tả</label>
            <textarea name="description" class="form-control" rows="3" placeholder="Mô tả chi tiết về triệu chứng..."><?php echo htmlspecialchars($symptom_edit['description'] ?? ''); ?></textarea>
        </div>
        <div style="display:flex;gap:12px;">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
            <a href="manage_symptoms.php" class="btn btn-light"><i class="fa-solid fa-xmark"></i> Hủy</a>
        </div>
    </form>
</div>

<?php elseif (in_array($action, ['add_disease','edit_disease'])): ?>
<!-- ===== FORM BỆNH LÝ ===== -->
<div style="display:flex;align-items:center;gap:12px;margin-bottom:28px;">
    <a href="manage_symptoms.php" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    <h1 style="font-size:1.8rem;font-weight:800;color:var(--dark);">
        <i class="fa-solid fa-<?php echo $action==='add_disease'?'plus-circle':'pen-to-square'; ?>" style="color:var(--secondary);"></i>
        <?php echo $action === 'add_disease' ? 'Thêm Bệnh Lý Mới' : 'Chỉnh Sửa Bệnh Lý'; ?>
    </h1>
</div>
<?php if ($error): ?><div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>
<div class="card">
    <form action="manage_symptoms.php?action=<?php echo $action; ?><?php echo $id?"&id=$id":''; ?>" method="POST">
        <input type="hidden" name="post_type" value="disease">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;">
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Tên Bệnh Lý <span style="color:var(--danger)">*</span></label>
                <input type="text" name="name" class="form-control" required placeholder="VD: Cảm lạnh thông thường" value="<?php echo htmlspecialchars($disease_edit['name'] ?? ''); ?>">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Mức Độ Nặng</label>
                <select name="severity" class="form-control">
                    <option value="nhẹ" <?php echo ($disease_edit['severity'] ?? '') === 'nhẹ' ? 'selected' : ''; ?>>Nhẹ</option>
                    <option value="trung bình" <?php echo ($disease_edit['severity'] ?? '') === 'trung bình' ? 'selected' : ''; ?>>Trung Bình</option>
                    <option value="nặng" <?php echo ($disease_edit['severity'] ?? '') === 'nặng' ? 'selected' : ''; ?>>Nặng</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Mô Tả Bệnh Lý</label>
            <textarea name="description" class="form-control" rows="3" placeholder="Mô tả về bệnh lý, nguyên nhân, đặc điểm..."><?php echo htmlspecialchars($disease_edit['description'] ?? ''); ?></textarea>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
            <div class="form-group">
                <label class="form-label"><i class="fa-solid fa-head-side-cough" style="color:var(--primary)"></i> Triệu Chứng Liên Quan</label>
                <div style="max-height:250px;overflow-y:auto;border:1px solid var(--border-color);border-radius:var(--radius-sm);padding:14px;background:rgba(248,250,252,0.8);">
                    <?php foreach ($all_symptoms as $s): ?>
                        <label style="display:flex;align-items:center;gap:8px;padding:6px 0;cursor:pointer;font-size:0.88rem;font-weight:600;">
                            <input type="checkbox" name="symptom_ids[]" value="<?php echo $s['id']; ?>"
                                <?php echo in_array($s['id'], $selected_symptom_ids) ? 'checked' : ''; ?>
                                style="width:16px;height:16px;accent-color:var(--primary);">
                            <?php echo htmlspecialchars($s['name']); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label"><i class="fa-solid fa-pills" style="color:var(--secondary)"></i> Thuốc Gợi Ý</label>
                <div style="max-height:250px;overflow-y:auto;border:1px solid var(--border-color);border-radius:var(--radius-sm);padding:14px;background:rgba(248,250,252,0.8);">
                    <?php foreach ($all_medicines as $m): ?>
                        <label style="display:flex;align-items:center;gap:8px;padding:6px 0;cursor:pointer;font-size:0.88rem;font-weight:600;">
                            <input type="checkbox" name="medicine_ids[]" value="<?php echo $m['id']; ?>"
                                <?php echo in_array($m['id'], $selected_medicine_ids) ? 'checked' : ''; ?>
                                style="width:16px;height:16px;accent-color:var(--secondary);">
                            <?php echo htmlspecialchars($m['name']); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div style="display:flex;gap:12px;margin-top:8px;">
            <button type="submit" class="btn btn-secondary"><i class="fa-solid fa-floppy-disk"></i> Lưu Bệnh Lý</button>
            <a href="manage_symptoms.php" class="btn btn-light"><i class="fa-solid fa-xmark"></i> Hủy</a>
        </div>
    </form>
</div>

<?php else: ?>
<!-- ===== TRANG DANH SÁCH CHÍNH ===== -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:28px;flex-wrap:wrap;gap:16px;">
    <h1 style="font-size:2rem;font-weight:800;color:var(--dark);">
        <i class="fa-solid fa-notes-medical" style="color:var(--secondary);"></i> Triệu Chứng &amp; Bệnh Lý
    </h1>
    <div style="display:flex;gap:12px;">
        <a href="manage_symptoms.php?action=add_symptom" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Thêm Triệu Chứng</a>
        <a href="manage_symptoms.php?action=add_disease" class="btn btn-secondary btn-sm"><i class="fa-solid fa-plus"></i> Thêm Bệnh Lý</a>
    </div>
</div>

<div class="results-section">
    <!-- CỘT TRÁI: Triệu chứng -->
    <div class="card" style="padding:0;overflow:hidden;">
        <div style="padding:20px 24px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
            <h3 style="font-weight:800;font-size:1.1rem;"><i class="fa-solid fa-head-side-cough" style="color:var(--primary)"></i> Danh Sách Triệu Chứng (<?php echo count($all_symptoms); ?>)</h3>
        </div>
        <div style="max-height:600px;overflow-y:auto;">
            <table>
                <thead><tr><th>#</th><th>Tên Triệu Chứng</th><th style="text-align:center">Thao Tác</th></tr></thead>
                <tbody>
                    <?php foreach ($all_symptoms as $i => $s): ?>
                        <tr>
                            <td style="color:var(--text-secondary);font-size:0.85rem;"><?php echo $i+1; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($s['name']); ?></strong>
                                <?php if ($s['description']): ?>
                                    <div style="font-size:0.78rem;color:var(--text-secondary);margin-top:2px;"><?php echo htmlspecialchars($s['description']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-btns" style="justify-content:center;">
                                    <a href="manage_symptoms.php?action=edit_symptom&id=<?php echo $s['id']; ?>" class="btn btn-light btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>
                                    <a href="manage_symptoms.php?action=delete_symptom&id=<?php echo $s['id']; ?>" class="btn btn-danger btn-sm"
                                       onclick="return confirm('Xóa triệu chứng \'<?php echo htmlspecialchars(addslashes($s['name'])); ?>\'?')">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- CỘT PHẢI: Bệnh lý -->
    <div class="card" style="padding:0;overflow:hidden;">
        <div style="padding:20px 24px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
            <h3 style="font-weight:800;font-size:1.1rem;"><i class="fa-solid fa-virus" style="color:var(--secondary)"></i> Danh Sách Bệnh Lý (<?php echo count($all_diseases); ?>)</h3>
        </div>
        <div style="max-height:600px;overflow-y:auto;">
            <table>
                <thead><tr><th>Tên Bệnh Lý</th><th>Mức Độ</th><th style="text-align:center;">TC / Thuốc</th><th style="text-align:center">Thao Tác</th></tr></thead>
                <tbody>
                    <?php foreach ($all_diseases as $d): ?>
                        <?php
                            $sev_color = $d['severity']==='nặng' ? 'var(--danger)' : ($d['severity']==='trung bình' ? 'var(--warning)' : 'var(--success)');
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($d['name']); ?></strong>
                                <?php if ($d['description']): ?>
                                    <div style="font-size:0.78rem;color:var(--text-secondary);margin-top:2px;"><?php echo mb_substr(htmlspecialchars($d['description']),0,60); ?>...</div>
                                <?php endif; ?>
                            </td>
                            <td><span style="font-size:0.78rem;font-weight:700;padding:3px 8px;border-radius:20px;background:rgba(0,0,0,0.06);color:<?php echo $sev_color; ?>"><?php echo ucfirst($d['severity']); ?></span></td>
                            <td style="text-align:center;font-size:0.88rem;">
                                <span title="Triệu chứng" style="color:var(--primary);font-weight:700;"><?php echo $d['symptom_count']; ?> TC</span>
                                / <span title="Thuốc" style="color:var(--secondary);font-weight:700;"><?php echo $d['medicine_count']; ?> thuốc</span>
                            </td>
                            <td>
                                <div class="action-btns" style="justify-content:center;">
                                    <a href="manage_symptoms.php?action=edit_disease&id=<?php echo $d['id']; ?>" class="btn btn-light btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>
                                    <a href="manage_symptoms.php?action=delete_disease&id=<?php echo $d['id']; ?>" class="btn btn-danger btn-sm"
                                       onclick="return confirm('Xóa bệnh lý \'<?php echo htmlspecialchars(addslashes($d['name'])); ?>\'?')">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include 'admin_footer.php'; ?>
