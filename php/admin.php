<?php
/**
 * Staff page: log in to view reservations and contact messages,
 * and confirm or cancel bookings.
 * Open at http://localhost/restaurant/php/admin.php
 */
require_once __DIR__ . '/db.php';
session_start();

// ---------- Login / logout ----------
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

$loginError = '';
if (isset($_POST['login'])) {
    if (hash_equals(ADMIN_USER, post('username')) && hash_equals(ADMIN_PASS, post('password'))) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
        header('Location: admin.php');
        exit;
    }
    $loginError = 'Wrong username or password.';
}

$loggedIn = !empty($_SESSION['admin']);

// ---------- Update reservation status ----------
if ($loggedIn && isset($_POST['update_status'])) {
    $allowed = ['Pending', 'Confirmed', 'Cancelled', 'Completed'];
    if (hash_equals($_SESSION['csrf'], post('csrf')) && in_array(post('status'), $allowed, true)) {
        $stmt = db()->prepare('UPDATE reservations SET status = ? WHERE id = ?');
        $stmt->execute([post('status'), (int) post('id')]);
    }
    header('Location: admin.php');
    exit;
}

$reservations = $messages = [];
$dbError = '';
if ($loggedIn) {
    try {
        $reservations = db()->query('SELECT * FROM reservations ORDER BY reservation_date DESC, reservation_time DESC')->fetchAll();
        $messages = db()->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
    } catch (PDOException $ex) {
        $dbError = 'Could not connect to the database. Is MySQL running in XAMPP and was database/restaurant_db.sql imported?';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff Area | Mama Njeri Kitchen</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { background: var(--light); }
        .admin-bar { background: var(--dark); padding: 16px 0; }
        .admin-bar .container { display: flex; justify-content: space-between; align-items: center; }
        .admin-bar a.out { color: #fff; }
        .admin-wrap { padding: 40px 0; }
        .table-wrap { overflow-x: auto; background: #fff; border-radius: var(--radius); box-shadow: var(--shadow); margin-bottom: 40px; }
        table.admin { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        table.admin th, table.admin td { padding: 12px 14px; border-bottom: 1px solid #eee; text-align: left; vertical-align: top; }
        table.admin th { background: var(--primary); color: #fff; font-weight: 500; white-space: nowrap; }
        .status { padding: 3px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; }
        .status.Pending { background: #fff3cd; color: #8a6d00; }
        .status.Confirmed { background: #e8f5e9; color: #2e7d32; }
        .status.Cancelled { background: #ffebee; color: #c62828; }
        .status.Completed { background: #e3f2fd; color: #1565c0; }
        form.inline { display: flex; gap: 6px; }
        form.inline select, form.inline button { padding: 4px 8px; font-size: 0.82rem; }
        .login-box { max-width: 400px; margin: 80px auto; }
        .stats { display: flex; gap: 20px; margin-bottom: 30px; flex-wrap: wrap; }
        .stat { background: #fff; padding: 18px 26px; border-radius: var(--radius); box-shadow: var(--shadow); }
        .stat strong { display: block; font-size: 1.8rem; color: var(--primary); }
    </style>
</head>
<body>
<div class="admin-bar">
    <div class="container">
        <a href="../html/index.html" class="logo">Mama Njeri<span>Kitchen</span></a>
        <?php if ($loggedIn): ?><a class="out" href="?logout=1">Log out</a><?php endif; ?>
    </div>
</div>

<div class="container admin-wrap">
<?php if (!$loggedIn): ?>
    <form method="POST" class="reservation-form login-box">
        <h2 class="section-title">Staff Login</h2>
        <div class="form-group"><label for="u">Username</label><input id="u" name="username" required></div>
        <div class="form-group"><label for="p">Password</label><input id="p" type="password" name="password" required></div>
        <button class="btn btn-primary btn-block" name="login" value="1">Log In</button>
        <?php if ($loginError): ?><div class="form-alert error"><?= e($loginError) ?></div><?php endif; ?>
    </form>
<?php elseif ($dbError): ?>
    <div class="form-alert error"><?= e($dbError) ?></div>
<?php else: ?>
    <?php
        $todayCount = count(array_filter($reservations, fn($r) => $r['reservation_date'] === date('Y-m-d') && $r['status'] !== 'Cancelled'));
        $pending = count(array_filter($reservations, fn($r) => $r['status'] === 'Pending'));
    ?>
    <div class="stats">
        <div class="stat"><strong><?= count($reservations) ?></strong>Total reservations</div>
        <div class="stat"><strong><?= $todayCount ?></strong>Today</div>
        <div class="stat"><strong><?= $pending ?></strong>Pending</div>
        <div class="stat"><strong><?= count($messages) ?></strong>Messages</div>
    </div>

    <h2 class="section-title">Reservations</h2>
    <div class="table-wrap">
        <table class="admin">
            <thead><tr><th>Ref</th><th>Name</th><th>Contact</th><th>Date</th><th>Time</th><th>Guests</th><th>Occasion</th><th>Requests</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php if (!$reservations): ?>
                <tr><td colspan="10">No reservations yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($reservations as $r): ?>
                <tr>
                    <td><?= e($r['reference']) ?></td>
                    <td><?= e($r['full_name']) ?></td>
                    <td><?= e($r['email']) ?><br><?= e($r['phone']) ?></td>
                    <td><?= e(date('D j M Y', strtotime($r['reservation_date']))) ?></td>
                    <td><?= e(date('g:i A', strtotime($r['reservation_time']))) ?></td>
                    <td><?= (int) $r['guests'] ?></td>
                    <td><?= e($r['occasion'] ?? '-') ?></td>
                    <td><?= nl2br(e($r['special_requests'] ?? '-')) ?></td>
                    <td><span class="status <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
                    <td>
                        <form method="POST" class="inline">
                            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <select name="status" aria-label="New status">
                                <?php foreach (['Pending', 'Confirmed', 'Cancelled', 'Completed'] as $s): ?>
                                    <option <?= $s === $r['status'] ? 'selected' : '' ?>><?= $s ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button name="update_status" value="1">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h2 class="section-title">Contact Messages</h2>
    <div class="table-wrap">
        <table class="admin">
            <thead><tr><th>Received</th><th>Name</th><th>Email</th><th>Subject</th><th>Message</th></tr></thead>
            <tbody>
            <?php if (!$messages): ?>
                <tr><td colspan="5">No messages yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($messages as $m): ?>
                <tr>
                    <td><?= e(date('j M Y, g:i A', strtotime($m['created_at']))) ?></td>
                    <td><?= e($m['name']) ?></td>
                    <td><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></td>
                    <td><?= e($m['subject']) ?></td>
                    <td><?= nl2br(e($m['message'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</div>
</body>
</html>
