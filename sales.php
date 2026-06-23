<?php
require_once 'config.php';
checkAccess(['admin', 'pharmacist']);

/* ─────────────────────────────────────────────
   XỬ LÝ AJAX: thêm / cập nhật giỏ hàng (session)
───────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');

    if ($_POST['ajax_action'] === 'add_to_cart') {
        $med_id  = intval($_POST['medicine_id']);
        $qty     = max(1, intval($_POST['quantity'] ?? 1));
        $stmt = $conn->prepare("SELECT id, name, price, stock_quantity FROM medicines WHERE id=?");
        $stmt->execute([$med_id]);
        $med = $stmt->fetch();
        if (!$med) { echo json_encode(['success'=>false,'msg'=>'Không tìm thấy thuốc.']); exit; }
        if ($med['stock_quantity'] < 1) { echo json_encode(['success'=>false,'msg'=>'Thuốc này đã hết hàng!']); exit; }

        if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
        if (isset($_SESSION['cart'][$med_id])) {
            $new_qty = $_SESSION['cart'][$med_id]['quantity'] + $qty;
            if ($new_qty > $med['stock_quantity']) {
                echo json_encode(['success'=>false,'msg'=>"Kho chỉ còn {$med['stock_quantity']} viên!"]); exit;
            }
            $_SESSION['cart'][$med_id]['quantity'] = $new_qty;
            $_SESSION['cart'][$med_id]['subtotal']  = $new_qty * $med['price'];
        } else {
            $_SESSION['cart'][$med_id] = [
                'medicine_id' => $med_id,
                'name'        => $med['name'],
                'price'       => $med['price'],
                'quantity'    => $qty,
                'subtotal'    => $qty * $med['price'],
                'stock'       => $med['stock_quantity'],
            ];
        }
        echo json_encode(['success'=>true, 'cart_count'=>count($_SESSION['cart'])]);
        exit;
    }

    if ($_POST['ajax_action'] === 'update_cart') {
        $med_id = intval($_POST['medicine_id']);
        $qty    = intval($_POST['quantity']);
        if ($qty <= 0) {
            unset($_SESSION['cart'][$med_id]);
        } else {
            $stmt = $conn->prepare("SELECT stock_quantity, price FROM medicines WHERE id=?");
            $stmt->execute([$med_id]);
            $med = $stmt->fetch();
            if ($qty > $med['stock_quantity']) {
                echo json_encode(['success'=>false,'msg'=>"Kho chỉ còn {$med['stock_quantity']} viên!"]); exit;
            }
            $_SESSION['cart'][$med_id]['quantity'] = $qty;
            $_SESSION['cart'][$med_id]['subtotal']  = $qty * $med['price'];
        }
        $total = array_sum(array_column($_SESSION['cart'] ?? [], 'subtotal'));
        echo json_encode(['success'=>true, 'cart_count'=>count($_SESSION['cart'] ?? []), 'total'=>$total]);
        exit;
    }

    if ($_POST['ajax_action'] === 'clear_cart') {
        unset($_SESSION['cart']);
        echo json_encode(['success'=>true]);
        exit;
    }

    if ($_POST['ajax_action'] === 'get_cart') {
        echo json_encode(['success'=>true, 'cart'=>$_SESSION['cart'] ?? [], 'cart_count'=>count($_SESSION['cart'] ?? [])]);
        exit;
    }
}

/* ─────────────────────────────────────────────
   XỬ LÝ TẠO HÓA ĐƠN
───────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $cart           = $_SESSION['cart'] ?? [];
    $customer_name  = trim($_POST['customer_name'] ?? 'Khách lẻ') ?: 'Khách lẻ';
    $customer_phone = trim($_POST['customer_phone'] ?? '');
    $symptoms_note  = trim($_POST['symptoms_note'] ?? '');
    $disease_note   = trim($_POST['disease_note'] ?? '');
    $discount       = max(0, floatval($_POST['discount'] ?? 0));
    $payment_method = in_array($_POST['payment_method'] ?? '', ['cash','transfer']) ? $_POST['payment_method'] : 'cash';
    $note           = trim($_POST['note'] ?? '');

    if (empty($cart)) {
        $_SESSION['error_message'] = "Giỏ hàng trống, chưa thể xuất hóa đơn!";
        header("Location: sales.php"); exit;
    }

    try {
        $conn->beginTransaction();

        // Tạo mã hóa đơn: HD + date + random
        $invoice_code = 'HD' . date('ymd') . strtoupper(substr(uniqid(), -4));
        $total = array_sum(array_column($cart, 'subtotal'));
        $final = max(0, $total - $discount);

        $stmt = $conn->prepare("INSERT INTO orders (invoice_code,pharmacist_id,customer_name,customer_phone,symptoms_note,disease_note,total_amount,discount_amount,final_amount,payment_method,note) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$invoice_code, $_SESSION['user_id'], $customer_name, $customer_phone, $symptoms_note, $disease_note, $total, $discount, $final, $payment_method, $note]);
        $order_id = $conn->lastInsertId();

        foreach ($cart as $item) {
            // Trừ tồn kho
            $upd = $conn->prepare("UPDATE medicines SET stock_quantity = stock_quantity - ? WHERE id = ? AND stock_quantity >= ?");
            $upd->execute([$item['quantity'], $item['medicine_id'], $item['quantity']]);
            if ($upd->rowCount() === 0) {
                throw new Exception("Thuốc \"{$item['name']}\" không đủ số lượng trong kho!");
            }
            // Lưu chi tiết đơn hàng
            $ins = $conn->prepare("INSERT INTO order_items (order_id,medicine_id,medicine_name,unit_price,quantity,subtotal) VALUES (?,?,?,?,?,?)");
            $ins->execute([$order_id, $item['medicine_id'], $item['name'], $item['price'], $item['quantity'], $item['subtotal']]);
        }

        $conn->commit();
        unset($_SESSION['cart']);
        $_SESSION['success_message'] = "✓ Xuất hóa đơn $invoice_code thành công!";
        header("Location: orders.php?view=$order_id"); exit;

    } catch (Exception $e) {
        $conn->rollBack();
        $_SESSION['error_message'] = "Lỗi khi tạo hóa đơn: " . $e->getMessage();
        header("Location: sales.php"); exit;
    }
}

/* ─────────────────────────────────────────────
   LOAD DỮ LIỆU TRANG
───────────────────────────────────────────── */
$selected_symptoms = isset($_GET['symptoms']) && is_array($_GET['symptoms'])
    ? array_map('intval', $_GET['symptoms']) : [];

$all_symptoms = $conn->query("SELECT * FROM symptoms ORDER BY name ASC")->fetchAll();
$suggested_diseases  = [];
$suggested_medicines = [];

if (!empty($selected_symptoms)) {
    $ph = implode(',', array_fill(0, count($selected_symptoms), '?'));
    $dq = $conn->prepare("SELECT d.*, COUNT(sd.symptom_id) as match_count FROM diseases d JOIN symptom_disease sd ON d.id=sd.disease_id WHERE sd.symptom_id IN($ph) GROUP BY d.id ORDER BY match_count DESC, d.name ASC");
    $dq->execute($selected_symptoms);
    $suggested_diseases = $dq->fetchAll();

    if (!empty($suggested_diseases)) {
        $dids = array_column($suggested_diseases, 'id');
        $dp   = implode(',', array_fill(0, count($dids), '?'));
        $mq   = $conn->prepare("SELECT m.*, d.name as disease_name, d.id as disease_id FROM medicines m JOIN disease_medicine dm ON m.id=dm.medicine_id JOIN diseases d ON dm.disease_id=d.id WHERE dm.disease_id IN($dp) ORDER BY d.name, m.name");
        $mq->execute($dids);
        while ($row = $mq->fetch()) {
            $suggested_medicines[$row['disease_id']][] = $row;
        }
    }
}

// Tất cả thuốc để tìm kiếm thủ công
$all_medicines_search = $conn->query("SELECT id, name, price, stock_quantity, category FROM medicines WHERE stock_quantity > 0 ORDER BY name ASC")->fetchAll();

$cart = $_SESSION['cart'] ?? [];
$cart_total = array_sum(array_column($cart, 'subtotal'));

include 'admin_header.php';
?>

<!-- ────── CSS riêng cho trang Sales ────── -->
<style>
.sales-layout { display: grid; grid-template-columns: 1fr 380px; gap: 24px; align-items: start; }
@media(max-width:1024px){ .sales-layout{grid-template-columns:1fr;} }
.cart-panel { position: sticky; top: 80px; }
.cart-item  { display:flex; align-items:center; gap:12px; padding:12px 0; border-bottom:1px solid var(--border-color); }
.cart-item:last-child{border:none;}
.qty-control { display:flex; align-items:center; gap:6px; }
.qty-btn { width:28px;height:28px;border:1px solid var(--border-color);border-radius:6px;background:white;cursor:pointer;font-weight:700;font-size:1rem;display:flex;align-items:center;justify-content:center;transition:var(--transition); }
.qty-btn:hover{background:var(--primary);color:white;border-color:var(--primary);}
.qty-input { width:48px;text-align:center;border:1px solid var(--border-color);border-radius:6px;padding:4px;font-size:0.9rem;font-weight:700; }
.med-suggest-card{background:white;border:1.5px solid var(--border-color);border-radius:10px;padding:16px;transition:var(--transition);cursor:pointer;}
.med-suggest-card:hover{border-color:var(--secondary);box-shadow:0 4px 16px rgba(16,185,129,0.15);}
.med-suggest-card.out-of-stock{opacity:0.5;cursor:not-allowed;}
.tab-btn{padding:10px 22px;border:none;background:transparent;cursor:pointer;font-weight:700;font-size:0.9rem;color:var(--text-secondary);border-bottom:2px solid transparent;transition:var(--transition);}
.tab-btn.active{color:var(--primary);border-bottom-color:var(--primary);}
.badge-cart{position:absolute;top:-6px;right:-6px;background:var(--danger);color:white;width:20px;height:20px;border-radius:50%;font-size:0.7rem;font-weight:800;display:flex;align-items:center;justify-content:center;}
</style>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
    <div>
        <h1 style="font-size:1.9rem;font-weight:800;color:var(--dark);">
            <i class="fa-solid fa-cash-register" style="color:var(--secondary);"></i> Bán Thuốc
        </h1>
        <p style="color:var(--text-secondary);margin-top:2px;">Chọn triệu chứng → Gợi ý thuốc → Thêm vào giỏ → Xuất hóa đơn</p>
    </div>
    <a href="orders.php" class="btn btn-light btn-sm"><i class="fa-solid fa-clock-rotate-left"></i> Lịch Sử Hóa Đơn</a>
</div>

<div class="sales-layout">
<!-- ══════ CỘT TRÁI: Chọn triệu chứng + Thuốc gợi ý ══════ -->
<div>
    <!-- Tab control -->
    <div style="display:flex;border-bottom:2px solid var(--border-color);margin-bottom:20px;gap:0;">
        <button class="tab-btn active" onclick="switchTab('tab-symptom',this)" id="btn-symptom"><i class="fa-solid fa-head-side-cough"></i> Theo Triệu Chứng</button>
        <button class="tab-btn" onclick="switchTab('tab-search',this)" id="btn-search"><i class="fa-solid fa-magnifying-glass"></i> Tìm Thuốc Thẳng</button>
    </div>

    <!-- TAB 1: THEO TRIỆU CHỨNG -->
    <div id="tab-symptom">
        <form action="sales.php" method="GET" id="symptomForm">
            <div class="card" style="margin-bottom:20px;">
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
                    <i class="fa-solid fa-hand-holding-medical" style="color:var(--primary);font-size:1.4rem;"></i>
                    <h2 style="font-size:1.1rem;font-weight:800;">Chọn Triệu Chứng Của Khách</h2>
                </div>
                <div class="symptom-grid" style="grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px;">
                    <?php foreach ($all_symptoms as $s): ?>
                        <label class="symptom-checkbox-card" style="padding:10px 14px;">
                            <input type="checkbox" name="symptoms[]" value="<?php echo $s['id']; ?>"
                                <?php echo in_array($s['id'], $selected_symptoms) ? 'checked' : ''; ?>>
                            <span style="font-size:0.88rem;"><?php echo htmlspecialchars($s['name']); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div style="display:flex;gap:10px;margin-top:18px;">
                    <button type="submit" class="btn btn-primary" style="padding:10px 22px;font-size:0.9rem;">
                        <i class="fa-solid fa-microscope"></i> Phân Tích & Gợi Ý
                    </button>
                    <?php if (!empty($selected_symptoms)): ?>
                        <a href="sales.php" class="btn btn-light" style="padding:10px 18px;font-size:0.9rem;"><i class="fa-solid fa-arrows-rotate"></i> Reset</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <?php if (!empty($selected_symptoms)): ?>
            <?php
            // Gom tên triệu chứng & bệnh để tự động điền vào hóa đơn
            $symptom_names_sel = array_filter($all_symptoms, fn($s) => in_array($s['id'], $selected_symptoms));
            $symptom_note_auto = implode(', ', array_column(array_values($symptom_names_sel), 'name'));
            $disease_note_auto = implode(', ', array_column($suggested_diseases, 'name'));
            ?>

            <?php if (!empty($suggested_diseases)): ?>
                <?php foreach ($suggested_diseases as $disease): ?>
                    <div class="card" style="margin-bottom:20px;padding:20px 24px;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px;">
                            <div>
                                <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                                    <i class="fa-solid fa-virus" style="color:var(--primary);"></i>
                                    <h3 style="font-size:1.05rem;font-weight:800;"><?php echo htmlspecialchars($disease['name']); ?></h3>
                                </div>
                                <span style="font-size:0.78rem;background:rgba(14,165,233,0.1);color:var(--primary);padding:2px 10px;border-radius:20px;font-weight:700;">
                                    Khớp <?php echo $disease['match_count']; ?>/<?php echo count($selected_symptoms); ?> triệu chứng
                                </span>
                            </div>
                        </div>

                        <?php if (isset($suggested_medicines[$disease['id']])): ?>
                            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px;">
                                <?php foreach ($suggested_medicines[$disease['id']] as $med): ?>
                                    <div class="med-suggest-card <?php echo $med['stock_quantity'] <= 0 ? 'out-of-stock' : ''; ?>"
                                         onclick="<?php echo $med['stock_quantity'] > 0 ? "addToCart({$med['id']}, 1)" : 'showOutOfStock()'; ?>">
                                        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px;">
                                            <strong style="font-size:0.92rem;color:var(--dark);flex:1;line-height:1.3;"><?php echo htmlspecialchars($med['name']); ?></strong>
                                            <span style="color:var(--secondary);font-weight:800;font-size:0.9rem;white-space:nowrap;margin-left:8px;"><?php echo number_format($med['price'],0,',','.'); ?>đ</span>
                                        </div>
                                        <div style="font-size:0.78rem;color:var(--text-secondary);margin-bottom:8px;"><?php echo htmlspecialchars($med['active_ingredient']); ?></div>
                                        <div style="display:flex;justify-content:space-between;align-items:center;">
                                            <span style="font-size:0.78rem;font-weight:700;color:<?php echo $med['stock_quantity'] > 0 ? 'var(--success)' : 'var(--danger)'; ?>">
                                                <?php echo $med['stock_quantity'] > 0 ? 'Còn '.$med['stock_quantity'].' viên' : 'Hết hàng'; ?>
                                            </span>
                                            <?php if ($med['stock_quantity'] > 0): ?>
                                                <span style="font-size:0.75rem;color:var(--primary);font-weight:700;"><i class="fa-solid fa-plus"></i> Thêm vào giỏ</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="color:var(--text-secondary);font-size:0.88rem;">Chưa có thuốc nào được cấu hình cho bệnh lý này.</p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card" style="text-align:center;padding:40px;">
                    <i class="fa-regular fa-face-frown" style="font-size:2.5rem;color:var(--text-secondary);margin-bottom:12px;display:block;"></i>
                    <p style="color:var(--text-secondary);font-weight:600;">Không tìm thấy bệnh lý nào khớp với triệu chứng đã chọn.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- TAB 2: TÌM THUỐC THẲNG -->
    <div id="tab-search" style="display:none;">
        <div class="card">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
                <i class="fa-solid fa-search" style="color:var(--primary);font-size:1.3rem;"></i>
                <h2 style="font-size:1.1rem;font-weight:800;">Tìm & Thêm Thuốc Thủ Công</h2>
            </div>
            <input type="text" id="searchMedInput" class="form-control" placeholder="Nhập tên thuốc, hoạt chất..." style="margin-bottom:16px;" oninput="filterMedicines(this.value)">
            <div id="med-search-list" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px;max-height:500px;overflow-y:auto;">
                <?php foreach ($all_medicines_search as $med): ?>
                    <div class="med-suggest-card" data-name="<?php echo strtolower(htmlspecialchars($med['name'].' '.$med['category'])); ?>"
                         onclick="addToCart(<?php echo $med['id']; ?>, 1)">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:6px;">
                            <strong style="font-size:0.88rem;color:var(--dark);flex:1;line-height:1.3;"><?php echo htmlspecialchars($med['name']); ?></strong>
                            <span style="color:var(--secondary);font-weight:800;font-size:0.88rem;white-space:nowrap;margin-left:8px;"><?php echo number_format($med['price'],0,',','.'); ?>đ</span>
                        </div>
                        <?php if ($med['category']): ?>
                            <div style="font-size:0.75rem;background:rgba(14,165,233,0.08);color:var(--primary);padding:2px 8px;border-radius:12px;display:inline-block;margin-bottom:6px;font-weight:700;"><?php echo htmlspecialchars($med['category']); ?></div>
                        <?php endif; ?>
                        <div style="font-size:0.78rem;color:var(--success);font-weight:700;">Còn <?php echo $med['stock_quantity']; ?> viên &nbsp;<span style="color:var(--primary);"><i class="fa-solid fa-plus"></i> Thêm vào giỏ</span></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- ══════ CỘT PHẢI: GIỎ HÀNG + HÓA ĐƠN ══════ -->
<div class="cart-panel">
    <div class="card" style="padding:0;overflow:hidden;">
        <!-- Header giỏ hàng -->
        <div style="background:linear-gradient(135deg,var(--secondary),var(--secondary-hover));padding:16px 20px;display:flex;justify-content:space-between;align-items:center;">
            <div style="display:flex;align-items:center;gap:10px;color:white;">
                <i class="fa-solid fa-cart-shopping" style="font-size:1.2rem;"></i>
                <strong style="font-size:1rem;">Giỏ Hàng</strong>
                <span id="cart-count-badge" style="background:rgba(255,255,255,0.25);padding:2px 10px;border-radius:20px;font-size:0.8rem;font-weight:800;">
                    <?php echo count($cart); ?> mặt hàng
                </span>
            </div>
            <button onclick="clearCart()" style="background:rgba(255,255,255,0.15);border:none;color:white;padding:4px 12px;border-radius:8px;cursor:pointer;font-size:0.8rem;font-weight:700;" title="Xóa giỏ hàng">
                <i class="fa-solid fa-trash"></i>
            </button>
        </div>

        <!-- Danh sách giỏ hàng -->
        <div id="cart-items-container" style="padding:16px 20px;max-height:320px;overflow-y:auto;">
            <?php if (empty($cart)): ?>
                <div id="cart-empty-msg" style="text-align:center;padding:30px 10px;color:var(--text-secondary);">
                    <i class="fa-solid fa-cart-shopping" style="font-size:2.5rem;opacity:0.2;margin-bottom:10px;display:block;"></i>
                    <p style="font-size:0.88rem;font-weight:600;">Giỏ hàng trống<br><small>Click vào thuốc để thêm vào giỏ</small></p>
                </div>
            <?php else: ?>
                <?php foreach ($cart as $item): ?>
                    <div class="cart-item" id="cart-row-<?php echo $item['medicine_id']; ?>">
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:700;font-size:0.85rem;color:var(--dark);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?php echo htmlspecialchars($item['name']); ?>">
                                <?php echo htmlspecialchars($item['name']); ?>
                            </div>
                            <div style="font-size:0.78rem;color:var(--text-secondary);"><?php echo number_format($item['price'],0,',','.'); ?>đ/viên</div>
                        </div>
                        <div class="qty-control">
                            <button class="qty-btn" onclick="updateQty(<?php echo $item['medicine_id']; ?>, -1)">−</button>
                            <input type="number" class="qty-input" id="qty-<?php echo $item['medicine_id']; ?>"
                                value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock']; ?>"
                                onchange="updateQtyDirect(<?php echo $item['medicine_id']; ?>, this.value)">
                            <button class="qty-btn" onclick="updateQty(<?php echo $item['medicine_id']; ?>, 1)">+</button>
                        </div>
                        <div style="text-align:right;min-width:80px;">
                            <div style="font-weight:800;color:var(--secondary);font-size:0.88rem;" id="sub-<?php echo $item['medicine_id']; ?>">
                                <?php echo number_format($item['subtotal'],0,',','.'); ?>đ
                            </div>
                            <button onclick="updateQty(<?php echo $item['medicine_id']; ?>, -999)" style="background:none;border:none;color:var(--danger);cursor:pointer;font-size:0.75rem;margin-top:2px;">
                                <i class="fa-solid fa-xmark"></i> Xóa
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Tổng tiền -->
        <div style="border-top:2px solid var(--border-color);padding:16px 20px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <span style="color:var(--text-secondary);font-weight:600;font-size:0.9rem;">Tổng hàng:</span>
                <span id="cart-total" style="font-size:1rem;font-weight:800;color:var(--dark);"><?php echo number_format($cart_total,0,',','.'); ?>đ</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                <label style="color:var(--text-secondary);font-weight:600;font-size:0.9rem;">Giảm giá (đ):</label>
                <input type="number" id="discount-input" min="0" step="1000" placeholder="0"
                    style="width:120px;padding:6px 10px;border:1px solid var(--border-color);border-radius:8px;text-align:right;font-weight:700;font-size:0.88rem;"
                    oninput="recalcFinal()">
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;padding-top:10px;border-top:1px solid var(--border-color);">
                <span style="font-weight:800;color:var(--dark);">Thành tiền:</span>
                <span id="final-total" style="font-size:1.2rem;font-weight:800;color:var(--secondary);"><?php echo number_format($cart_total,0,',','.'); ?>đ</span>
            </div>
        </div>

        <!-- Form xuất hóa đơn -->
        <div style="padding:16px 20px;border-top:1px solid var(--border-color);background:rgba(248,250,252,0.7);">
            <form action="sales.php" method="POST" id="checkoutForm">
                <input type="hidden" name="checkout" value="1">
                <input type="hidden" name="symptoms_note" value="<?php echo htmlspecialchars($symptom_note_auto ?? ''); ?>">
                <input type="hidden" name="disease_note" value="<?php echo htmlspecialchars($disease_note_auto ?? ''); ?>">
                <input type="hidden" name="discount" id="discount-hidden" value="0">

                <div style="margin-bottom:10px;">
                    <label style="font-size:0.82rem;font-weight:700;color:var(--text-secondary);margin-bottom:4px;display:block;">Tên Khách Hàng</label>
                    <input type="text" name="customer_name" class="form-control" placeholder="Để trống = Khách lẻ" style="padding:8px 12px;font-size:0.88rem;">
                </div>
                <div style="margin-bottom:10px;">
                    <label style="font-size:0.82rem;font-weight:700;color:var(--text-secondary);margin-bottom:4px;display:block;">Số Điện Thoại</label>
                    <input type="text" name="customer_phone" class="form-control" placeholder="Tùy chọn" style="padding:8px 12px;font-size:0.88rem;">
                </div>
                <div style="margin-bottom:10px;">
                    <label style="font-size:0.82rem;font-weight:700;color:var(--text-secondary);margin-bottom:4px;display:block;">Hình Thức Thanh Toán</label>
                    <select name="payment_method" class="form-control" style="padding:8px 12px;font-size:0.88rem;">
                        <option value="cash">💵 Tiền mặt</option>
                        <option value="transfer">🏦 Chuyển khoản</option>
                    </select>
                </div>
                <div style="margin-bottom:14px;">
                    <label style="font-size:0.82rem;font-weight:700;color:var(--text-secondary);margin-bottom:4px;display:block;">Ghi Chú</label>
                    <textarea name="note" class="form-control" rows="2" placeholder="Ghi chú thêm..." style="padding:8px 12px;font-size:0.88rem;min-height:60px;"></textarea>
                </div>

                <button type="submit" class="btn btn-secondary" style="width:100%;font-size:0.95rem;" id="checkout-btn"
                    <?php echo empty($cart) ? 'disabled style="width:100%;font-size:0.95rem;opacity:0.5;cursor:not-allowed;"' : ''; ?>>
                    <i class="fa-solid fa-receipt"></i> Xuất Hóa Đơn
                </button>
            </form>
        </div>
    </div>
</div>
</div>

<!-- Toast thông báo -->
<div id="toast" style="position:fixed;bottom:24px;right:24px;background:#1e293b;color:white;padding:14px 20px;border-radius:12px;font-weight:700;font-size:0.9rem;display:none;z-index:9999;box-shadow:0 8px 30px rgba(0,0,0,0.2);min-width:240px;">
    <i class="fa-solid fa-check-circle" style="color:#10b981;margin-right:8px;"></i>
    <span id="toast-msg"></span>
</div>

<script>
const cartData = <?php echo json_encode($cart); ?>;

function showToast(msg, isError = false) {
    const t = document.getElementById('toast');
    const icon = t.querySelector('i');
    t.querySelector('#toast-msg').textContent = msg;
    icon.className = isError ? 'fa-solid fa-circle-exclamation' : 'fa-solid fa-check-circle';
    icon.style.color = isError ? '#ef4444' : '#10b981';
    t.style.display = 'block';
    setTimeout(() => { t.style.display = 'none'; }, 3000);
}

function showOutOfStock() { showToast('Thuốc này đã hết hàng!', true); }

function switchTab(tabId, btn) {
    document.getElementById('tab-symptom').style.display = 'none';
    document.getElementById('tab-search').style.display = 'none';
    document.getElementById(tabId).style.display = 'block';
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}

function filterMedicines(q) {
    const query = q.toLowerCase();
    document.querySelectorAll('#med-search-list .med-suggest-card').forEach(card => {
        card.style.display = card.dataset.name.includes(query) ? '' : 'none';
    });
}

function addToCart(medId, qty) {
    const formData = new FormData();
    formData.append('ajax_action', 'add_to_cart');
    formData.append('medicine_id', medId);
    formData.append('quantity', qty);
    fetch('sales.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('Đã thêm vào giỏ hàng!');
                document.getElementById('cart-count-badge').textContent = data.cart_count + ' mặt hàng';
                document.getElementById('checkout-btn').disabled = false;
                document.getElementById('checkout-btn').style.opacity = '1';
                document.getElementById('checkout-btn').style.cursor = 'pointer';
                // Reload trang để cập nhật giỏ hàng
                setTimeout(() => location.reload(), 600);
            } else {
                showToast(data.msg, true);
            }
        });
}

function updateQty(medId, delta) {
    const input = document.getElementById('qty-' + medId);
    let newQty = parseInt(input.value) + delta;
    updateQtyDirect(medId, newQty);
}

function updateQtyDirect(medId, qty) {
    const formData = new FormData();
    formData.append('ajax_action', 'update_cart');
    formData.append('medicine_id', medId);
    formData.append('quantity', qty);
    fetch('sales.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                if (qty <= 0) {
                    const row = document.getElementById('cart-row-' + medId);
                    if (row) row.remove();
                    if (data.cart_count === 0) {
                        document.getElementById('cart-items-container').innerHTML = `
                            <div id="cart-empty-msg" style="text-align:center;padding:30px 10px;color:var(--text-secondary);">
                                <i class="fa-solid fa-cart-shopping" style="font-size:2.5rem;opacity:0.2;margin-bottom:10px;display:block;"></i>
                                <p style="font-size:0.88rem;font-weight:600;">Giỏ hàng trống</p>
                            </div>`;
                        document.getElementById('checkout-btn').disabled = true;
                        document.getElementById('checkout-btn').style.opacity = '0.5';
                    }
                } else {
                    const input = document.getElementById('qty-' + medId);
                    if (input) input.value = qty;
                    // Tính subtotal
                    const priceEl = document.querySelector(`#cart-row-${medId} div[style*="text-secondary"]`);
                    // Reload để cập nhật chính xác
                    setTimeout(() => location.reload(), 400);
                }
                document.getElementById('cart-count-badge').textContent = data.cart_count + ' mặt hàng';
                document.getElementById('cart-total').textContent = formatVND(data.total);
                recalcFinal(data.total);
            } else {
                showToast(data.msg, true);
            }
        });
}

function clearCart() {
    if (!confirm('Xóa toàn bộ giỏ hàng?')) return;
    const formData = new FormData();
    formData.append('ajax_action', 'clear_cart');
    fetch('sales.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(() => location.reload());
}

function formatVND(amount) {
    return new Intl.NumberFormat('vi-VN').format(amount) + 'đ';
}

function recalcFinal(rawTotal) {
    const total = rawTotal || parseFloat('<?php echo $cart_total; ?>');
    const discount = parseFloat(document.getElementById('discount-input').value) || 0;
    const final = Math.max(0, total - discount);
    document.getElementById('final-total').textContent = formatVND(final);
    document.getElementById('discount-hidden').value = discount;
}
</script>

<?php include 'admin_footer.php'; ?>
