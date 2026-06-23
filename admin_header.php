<?php
require_once 'config.php';
$current_page = basename($_SERVER['PHP_SELF']);
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';
$role = isset($_SESSION['role']) ? $_SESSION['role'] : 'admin';
$avatar_letter = strtoupper(substr($username, 0, 1));
if ($role === 'admin') $role_label = 'Admin';
elseif ($role === 'pharmacist') $role_label = 'Pharmacist';
else $role_label = 'Customer';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartPharmacy - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
</head>
<body class="admin-body">

<aside class="admin-sidebar" id="adminSidebar">
    <a href="admin_dashboard.php" class="sidebar-logo">
        <div class="logo-icon"><i class="fa-solid fa-house-chimney-medical"></i></div>
        <span class="logo-text">SmartPharmacy</span>
    </a>
    <nav class="sidebar-nav">
        <a href="admin_dashboard.php" class="<?php echo $current_page === 'admin_dashboard.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-chart-line"></i> Dashboard
        </a>
        <?php if ($role === 'admin' || $role === 'pharmacist'): ?>
        <a href="manage_medicines.php" class="<?php echo $current_page === 'manage_medicines.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-pills"></i> Qu&#7843;n l&#253; thu&#7889;c
        </a>
        <a href="manage_symptoms.php" class="<?php echo $current_page === 'manage_symptoms.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-notes-medical"></i> Tri&#7879;u ch&#7913;ng &amp; B&#7879;nh
        </a>
        <a href="sales.php" class="<?php echo $current_page === 'sales.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-cash-register"></i> B&#225;n thu&#7889;c (POS)
        </a>
        <a href="orders.php" class="<?php echo $current_page === 'orders.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-receipt"></i> H&#243;a &#273;&#417;n
        </a>
        <?php endif; ?>
        <?php if ($role === 'admin'): ?>
        <a href="manage_users.php" class="<?php echo $current_page === 'manage_users.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-users"></i> Ng&#432;&#7901;i d&#249;ng
        </a>
        <?php endif; ?>
        <a href="index.php">
            <i class="fa-solid fa-magnifying-glass"></i> Tra c&#7913;u g&#7907;i &#253;
        </a>
    </nav>
    <div class="sidebar-bottom">
        <div class="sidebar-user">
            <div class="sidebar-user-avatar"><?php echo $avatar_letter; ?></div>
            <div class='sidebar-user-info'>
            <div class="sidebar-user-name"><?php echo htmlspecialchars($username); ?></div>
            <div class="sidebar-user-role"><?php echo $role_label; ?></div>
            </div>
        </div>
        <a href="logout.php" class="sidebar-logout">
            <i class="fa-solid fa-right-from-bracket"></i> &#272;&#259;ng xu&#7845;t
        </a>
    </div>
</aside>
<div class="admin-topbar">
    <a href="profile.php" class="topbar-user">
        <div class="topbar-user-avatar"><?php echo $avatar_letter; ?></div>
        <span class="topbar-user-name"><?php echo htmlspecialchars($username); ?> Admin</span>
        <span class="topbar-badge"><?php echo $role_label; ?></span>
    </a>
</div>

<div class="admin-content">
<?php
if (isset($_SESSION['error_message'])) {
    echo '<div class="flash-alert danger"><i class="fa-solid fa-circle-exclamation"></i> ' . htmlspecialchars($_SESSION['error_message']) . '</div>';
    unset($_SESSION['error_message']);
}
if (isset($_SESSION['success_message'])) {
    echo '<div class="flash-alert success"><i class="fa-solid fa-circle-check"></i> ' . htmlspecialchars($_SESSION['success_message']) . '</div>';
    unset($_SESSION['success_message']);
}
?>
