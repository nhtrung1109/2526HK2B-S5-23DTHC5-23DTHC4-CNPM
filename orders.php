<?php
require_once 'config.php';
checkAccess(['admin', 'pharmacist']);

$action = $_POST['action'] ?? '';

// Xử lý hủy đơn hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'cancel') {
    $order_id = intval($_POST['order_id'] ?? 0);
    if ($order_id > 0) {
        try {
            $conn->beginTransaction();

            // Kiểm tra trạng thái đơn hàng hiện tại
            $stmt = $conn->prepare("SELECT status, invoice_code FROM orders WHERE id = ? FOR UPDATE");
            $stmt->execute([$order_id]);
            $order = $stmt->fetch();

            if (!$order) {
                throw new Exception("Không tìm thấy hóa đơn!");
            }
            if ($order['status'] !== 'completed') {
                throw new Exception("Chỉ có thể hủy hóa đơn đang ở trạng thái 'Hoàn thành'!");
            }

            // Lấy danh sách thuốc trong đơn để trả lại kho
            $items_stmt = $conn->prepare("SELECT medicine_id, quantity, medicine_name FROM order_items WHERE order_id = ?");
            $items_stmt->execute([$order_id]);
            $items = $items_stmt->fetchAll();

            foreach ($items as $item) {
                // Cộng lại kho
                $upd = $conn->prepare("UPDATE medicines SET stock_quantity = stock_quantity + ? WHERE id = ?");
                $upd->execute([$item['quantity'], $item['medicine_id']]);
            }

            // Cập nhật trạng thái hóa đơn thành 'cancelled'
            $upd_order = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
            $upd_order->execute([$order_id]);

            $conn->commit();
            $_SESSION['success_message'] = "✓ Hủy hóa đơn {$order['invoice_code']} thành công! Đã hoàn lại số lượng thuốc vào kho.";
        } catch (Exception $e) {
            $conn->rollBack();
            $_SESSION['error_message'] = "Lỗi khi hủy hóa đơn: " . $e->getMessage();
        }
    }
    header("Location: orders.php" . (isset($_GET['view']) ? "?view=$order_id" : ""));
    exit;
}

// Xử lý xem chi tiết hóa đơn
$view_id = intval($_GET['view'] ?? 0);
if ($view_id > 0) {
    // Lấy thông tin hóa đơn
    $stmt = $conn->prepare("
        SELECT o.*, u.username as pharmacist_name 
        FROM orders o 
        JOIN users u ON o.pharmacist_id = u.id 
        WHERE o.id = ?
    ");
    $stmt->execute([$view_id]);
    $order = $stmt->fetch();

    if (!$order) {
        $_SESSION['error_message'] = "Không tìm thấy hóa đơn yêu cầu.";
        header("Location: orders.php");
        exit;
    }

    // Lấy danh sách chi tiết thuốc
    $items_stmt = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $items_stmt->execute([$view_id]);
    $order_items = $items_stmt->fetchAll();

    include 'admin_header.php';
    ?>
    
    <style>
        .invoice-card {
            background: var(--card-bg);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 32px;
            max-width: 800px;
            margin: 0 auto 30px;
            box-shadow: var(--shadow-lg);
            position: relative;
        }
        .invoice-header {
            display: flex;
            justify-content: space-between;
            border-bottom: 2px dashed #cbd5e1;
            padding-bottom: 24px;
            margin-bottom: 24px;
        }
        .invoice-title {
            font-size: 1.8rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .invoice-meta {
            text-align: right;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }
        .invoice-section {
            margin-bottom: 24px;
        }
        .invoice-section-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 6px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .info-item {
            font-size: 0.92rem;
        }
        .info-label {
            color: var(--text-secondary);
            font-weight: 500;
        }
        .info-value {
            color: var(--text-primary);
            font-weight: 700;
        }
        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .invoice-table th {
            text-align: left;
            padding: 10px;
            background: rgba(14, 165, 233, 0.05);
            color: var(--primary);
            font-weight: 700;
            font-size: 0.88rem;
            border-bottom: 2px solid var(--border-color);
        }
        .invoice-table td {
            padding: 12px 10px;
            border-bottom: 1px solid var(--border-color);
            font-size: 0.92rem;
        }
        .invoice-total-section {
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
            border-top: 2px dashed #cbd5e1;
            padding-top: 16px;
        }
        .total-row {
            display: flex;
            width: 300px;
            justify-content: space-between;
            font-size: 0.95rem;
        }
        .total-row.grand {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--dark);
            margin-top: 6px;
            border-top: 1px solid var(--border-color);
            padding-top: 6px;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 5rem;
            font-weight: 900;
            opacity: 0.08;
            pointer-events: none;
            text-transform: uppercase;
            letter-spacing: 5px;
            white-space: nowrap;
        }
        .watermark.completed { color: var(--success); }
        .watermark.cancelled { color: var(--danger); opacity: 0.12; }
        
        /* CSS Hỗ trợ in ấn chuyên nghiệp */
        @media print {
            header, footer, .btn, .no-print, .alert {
                display: none !important;
            }
            body {
                background: white !important;
                color: black !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .invoice-card {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                max-width: 100% !important;
                background: white !important;
            }
            .invoice-table th {
                background: #f1f5f9 !important;
                color: black !important;
                border-bottom: 2px solid black !important;
            }
            .invoice-table td {
                border-bottom: 1px solid #e2e8f0 !important;
            }
            .invoice-total-section {
                border-top: 2px dashed black !important;
            }
        }
    </style>

    <div class="no-print" style="max-width:800px; margin:0 auto 16px; display:flex; justify-content:space-between; align-items:center;">
        <a href="orders.php" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Quay lại danh sách</a>
        <div style="display:flex; gap:10px;">
            <button onclick="window.print()" class="btn btn-primary"><i class="fa-solid fa-print"></i> In hóa đơn (Ctrl+P)</button>
            <?php if ($order['status'] === 'completed'): ?>
                <form action="orders.php?view=<?php echo $view_id; ?>" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn HỦY hóa đơn này? Thao tác này sẽ hoàn lại thuốc vào kho và không thể khôi phục.');" style="display:inline;">
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="order_id" value="<?php echo $view_id; ?>">
                    <button type="submit" class="btn btn-danger"><i class="fa-solid fa-ban"></i> Hủy hóa đơn</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="invoice-card">
        <!-- Watermark trạng thái -->
        <?php if ($order['status'] === 'completed'): ?>
            <div class="watermark completed">ĐÃ THANH TOÁN</div>
        <?php else: ?>
            <div class="watermark cancelled">ĐÃ HỦY ĐƠN</div>
        <?php endif; ?>

        <div class="invoice-header">
            <div>
                <div class="invoice-title"><i class="fa-solid fa-house-chimney-medical"></i> SmartPharmacy</div>
                <div style="font-size:0.85rem; color:var(--text-secondary); margin-top:4px;">
                    Địa chỉ: Số 123 Đường Y Học, TP. Hà Nội<br>
                    Điện thoại: 0123.456.789
                </div>
            </div>
            <div class="invoice-meta">
                <div style="font-size:1.1rem; font-weight:800; color:var(--dark);">HÓA ĐƠN BÁN THUỐC</div>
                <div style="font-weight:700; margin-top:2px; color:var(--primary);"><?php echo htmlspecialchars($order['invoice_code']); ?></div>
                <div style="margin-top:6px;">Ngày bán: <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></div>
            </div>
        </div>

        <div class="invoice-section">
            <div class="invoice-section-title"><i class="fa-solid fa-user-doctor"></i> Thông tin bán hàng</div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Dược sĩ lập đơn:</span>
                    <span class="info-value"><?php echo htmlspecialchars($order['pharmacist_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Phương thức thanh toán:</span>
                    <span class="info-value">
                        <?php echo $order['payment_method'] === 'cash' ? 'Tiền mặt' : 'Chuyển khoản'; ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Khách hàng:</span>
                    <span class="info-value"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Số điện thoại:</span>
                    <span class="info-value"><?php echo $order['customer_phone'] ? htmlspecialchars($order['customer_phone']) : 'N/A'; ?></span>
                </div>
            </div>
        </div>

        <?php if ($order['symptoms_note'] || $order['disease_note']): ?>
        <div class="invoice-section">
            <div class="invoice-section-title"><i class="fa-solid fa-notes-medical"></i> Chẩn đoán triệu chứng &amp; gợi ý</div>
            <div class="info-grid" style="grid-template-columns: 1fr;">
                <?php if ($order['symptoms_note']): ?>
                <div class="info-item">
                    <span class="info-label">Triệu chứng khai báo:</span>
                    <span class="info-value" style="font-weight:500; font-style:italic;"><?php echo htmlspecialchars($order['symptoms_note']); ?></span>
                </div>
                <?php endif; ?>
                <?php if ($order['disease_note']): ?>
                <div class="info-item" style="margin-top:4px;">
                    <span class="info-label">Bệnh lý gợi ý:</span>
                    <span class="info-value" style="font-weight:600; color:var(--secondary);"><?php echo htmlspecialchars($order['disease_note']); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="invoice-section">
            <div class="invoice-section-title"><i class="fa-solid fa-capsules"></i> Danh sách thuốc kê đơn</div>
            <table class="invoice-table">
                <thead>
                    <tr>
                        <th style="width: 5%;">STT</th>
                        <th>Tên Thuốc</th>
                        <th style="text-align: right; width: 18%;">Đơn Giá</th>
                        <th style="text-align: center; width: 12%;">SL</th>
                        <th style="text-align: right; width: 22%;">Thành Tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $stt = 1;
                    foreach ($order_items as $item): 
                    ?>
                        <tr>
                            <td><?php echo $stt++; ?></td>
                            <td><strong><?php echo htmlspecialchars($item['medicine_name']); ?></strong></td>
                            <td style="text-align: right;"><?php echo number_format($item['unit_price'], 0, ',', '.'); ?> đ</td>
                            <td style="text-align: center; font-weight:700;"><?php echo $item['quantity']; ?></td>
                            <td style="text-align: right; font-weight:700; color:var(--dark);"><?php echo number_format($item['subtotal'], 0, ',', '.'); ?> đ</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="invoice-total-section">
            <div class="total-row">
                <span class="info-label">Tổng tiền hàng:</span>
                <span style="font-weight:700;"><?php echo number_format($order['total_amount'], 0, ',', '.'); ?> đ</span>
            </div>
            <?php if ($order['discount_amount'] > 0): ?>
            <div class="total-row" style="color: var(--danger);">
                <span class="info-label">Giảm giá:</span>
                <span>-<?php echo number_format($order['discount_amount'], 0, ',', '.'); ?> đ</span>
            </div>
            <?php endif; ?>
            <div class="total-row grand">
                <span class="info-label" style="color:var(--dark);">Thực nhận (Tổng cộng):</span>
                <span style="color:var(--secondary);"><?php echo number_format($order['final_amount'], 0, ',', '.'); ?> đ</span>
            </div>
        </div>

        <?php if ($order['note']): ?>
        <div class="invoice-section" style="margin-top: 24px; border-top: 1px solid var(--border-color); padding-top: 12px;">
            <div style="font-size:0.85rem; font-weight:700; color:var(--text-secondary);"><i class="fa-regular fa-comment-dots"></i> Ghi chú đơn hàng:</div>
            <p style="font-size:0.88rem; color:var(--text-primary); font-style:italic; margin-top:4px;"><?php echo nl2br(htmlspecialchars($order['note'])); ?></p>
        </div>
        <?php endif; ?>

        <div style="margin-top:40px; text-align:center; font-size:0.85rem; color:var(--text-secondary);">
            Cảm ơn quý khách đã tin tưởng và sử dụng dịch vụ của SmartPharmacy!<br>
            <em>Chúc quý khách luôn mạnh khỏe!</em>
        </div>
    </div>

    <?php
    include 'admin_footer.php';
    exit;
}

// ────────────────────────────────────────────────────────
// TRANG LIỆT KÊ DANH SÁCH HÓA ĐƠN
// ────────────────────────────────────────────────────────

// Tìm kiếm và Lọc
$search = trim($_GET['search'] ?? '');
$date = trim($_GET['date'] ?? '');
$pharmacist_id = intval($_GET['pharmacist_id'] ?? 0);
$status = trim($_GET['status'] ?? '');

$where_clauses = [];
$params = [];

if ($search !== '') {
    $where_clauses[] = "(o.invoice_code LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($date !== '') {
    $where_clauses[] = "DATE(o.created_at) = ?";
    $params[] = $date;
}

if ($pharmacist_id > 0) {
    $where_clauses[] = "o.pharmacist_id = ?";
    $params[] = $pharmacist_id;
}

if ($status !== '') {
    $where_clauses[] = "o.status = ?";
    $params[] = $status;
}

$where_sql = '';
if (!empty($where_clauses)) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

// Lấy danh sách hóa đơn
$query = "
    SELECT o.*, u.username as pharmacist_name 
    FROM orders o 
    JOIN users u ON o.pharmacist_id = u.id 
    $where_sql 
    ORDER BY o.created_at DESC
";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Lấy danh sách dược sĩ để tạo dropdown filter
$pharmacists = $conn->query("SELECT id, username FROM users WHERE role IN ('admin', 'pharmacist') ORDER BY username ASC")->fetchAll();

include 'admin_header.php';
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
    <div>
        <h1 style="font-size:1.9rem; font-weight:800; color:var(--dark);">
            <i class="fa-solid fa-receipt" style="color:var(--primary);"></i> Lịch Sử Hóa Đơn
        </h1>
        <p style="color:var(--text-secondary); margin-top:2px;">Tra cứu, xem chi tiết và quản lý các hóa đơn bán hàng</p>
    </div>
    <a href="sales.php" class="btn btn-primary"><i class="fa-solid fa-cash-register"></i> Tạo Đơn Hàng Mới</a>
</div>

<!-- Lọc / Tìm kiếm -->
<div class="card" style="margin-bottom:24px; padding:20px;">
    <form action="orders.php" method="GET" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)) 120px; gap:12px; align-items:end;">
        <div>
            <label style="display:block; font-size:0.8rem; font-weight:700; color:var(--text-secondary); margin-bottom:6px;">Từ khóa</label>
            <div style="position:relative;">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Mã đơn, tên, sđt..." style="width:100%; padding:10px 10px 10px 32px; border:1px solid var(--border-color); border-radius:var(--radius-sm); font-size:0.9rem;">
                <i class="fa-solid fa-magnifying-glass" style="position:absolute; left:12px; top:13px; color:var(--text-secondary); font-size:0.85rem;"></i>
            </div>
        </div>
        
        <div>
            <label style="display:block; font-size:0.8rem; font-weight:700; color:var(--text-secondary); margin-bottom:6px;">Ngày bán</label>
            <input type="date" name="date" value="<?php echo htmlspecialchars($date); ?>" style="width:100%; padding:9px 10px; border:1px solid var(--border-color); border-radius:var(--radius-sm); font-size:0.9rem;">
        </div>

        <div>
            <label style="display:block; font-size:0.8rem; font-weight:700; color:var(--text-secondary); margin-bottom:6px;">Dược sĩ lập</label>
            <select name="pharmacist_id" style="width:100%; padding:9px 10px; border:1px solid var(--border-color); border-radius:var(--radius-sm); font-size:0.9rem; background:white;">
                <option value="">Tất cả</option>
                <?php foreach ($pharmacists as $p): ?>
                    <option value="<?php echo $p['id']; ?>" <?php echo $pharmacist_id === intval($p['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($p['username']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label style="display:block; font-size:0.8rem; font-weight:700; color:var(--text-secondary); margin-bottom:6px;">Trạng thái</label>
            <select name="status" style="width:100%; padding:9px 10px; border:1px solid var(--border-color); border-radius:var(--radius-sm); font-size:0.9rem; background:white;">
                <option value="">Tất cả</option>
                <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Hoàn thành</option>
                <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Đã hủy</option>
            </select>
        </div>

        <div style="display:flex; gap:6px;">
            <button type="submit" class="btn btn-primary" style="width:100%; padding:10px; text-align:center; font-size:0.9rem;">
                Lọc
            </button>
            <?php if ($search !== '' || $date !== '' || $pharmacist_id > 0 || $status !== ''): ?>
                <a href="orders.php" class="btn btn-light" style="padding:10px; display:flex; align-items:center; justify-content:center;" title="Xóa bộ lọc">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Bảng hiển thị danh sách hóa đơn -->
<div class="card" style="padding:0; overflow:hidden;">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Mã Hóa Đơn</th>
                    <th>Ngày Bán</th>
                    <th>Dược Sĩ</th>
                    <th>Khách Hàng</th>
                    <th style="text-align: right;">Tổng Tiền</th>
                    <th style="text-align: center;">Phương Thức</th>
                    <th style="text-align: center;">Trạng Thái</th>
                    <th style="text-align: center; width: 160px;">Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $o): ?>
                        <tr style="<?php echo $o['status'] === 'cancelled' ? 'opacity: 0.65; background: rgba(239, 68, 68, 0.02);' : ''; ?>">
                            <td>
                                <strong style="color:var(--primary); font-family:monospace; font-size:0.95rem;">
                                    <?php echo htmlspecialchars($o['invoice_code']); ?>
                                </strong>
                            </td>
                            <td style="font-size:0.85rem; color:var(--text-secondary);">
                                <?php echo date('d/m/Y H:i', strtotime($o['created_at'])); ?>
                            </td>
                            <td>
                                <span style="font-weight:600; font-size:0.9rem;"><?php echo htmlspecialchars($o['pharmacist_name']); ?></span>
                            </td>
                            <td>
                                <div style="font-weight:700; font-size:0.9rem;"><?php echo htmlspecialchars($o['customer_name']); ?></div>
                                <?php if ($o['customer_phone']): ?>
                                    <span style="font-size:0.78rem; color:var(--text-secondary);"><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($o['customer_phone']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right; font-weight:800; color:var(--dark);">
                                <?php echo number_format($o['final_amount'], 0, ',', '.'); ?> đ
                            </td>
                            <td style="text-align: center; font-size: 0.88rem;">
                                <?php if ($o['payment_method'] === 'cash'): ?>
                                    <span style="background:rgba(245, 158, 11, 0.1); color:var(--warning); padding:3px 8px; border-radius:12px; font-weight:700; font-size:0.75rem;">Tiền mặt</span>
                                <?php else: ?>
                                    <span style="background:rgba(14, 165, 233, 0.1); color:var(--primary); padding:3px 8px; border-radius:12px; font-weight:700; font-size:0.75rem;">Chuyển khoản</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <?php if ($o['status'] === 'completed'): ?>
                                    <span style="background:rgba(16, 185, 129, 0.1); color:var(--success); padding:4px 10px; border-radius:20px; font-weight:700; font-size:0.78rem; display:inline-block;">Hoàn thành</span>
                                <?php else: ?>
                                    <span style="background:rgba(239, 68, 68, 0.1); color:var(--danger); padding:4px 10px; border-radius:20px; font-weight:700; font-size:0.78rem; display:inline-block;">Đã hủy</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center;">
                                <div style="display:flex; justify-content:center; gap:6px;">
                                    <a href="orders.php?view=<?php echo $o['id']; ?>" class="btn btn-secondary btn-sm" style="padding:6px 10px; font-size:0.8rem;" title="Xem chi tiết">
                                        <i class="fa-solid fa-eye"></i> Xem Chi Tiết
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; color: var(--text-secondary); padding: 40px 20px;">
                            <i class="fa-solid fa-inbox" style="font-size: 2.5rem; color: var(--border-color); margin-bottom: 12px; display:block;"></i>
                            Không tìm thấy hóa đơn nào khớp với bộ lọc.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
include 'admin_footer.php';
?>
