<?php
require_once __DIR__ . '/includes/functions.php';

$user = require_login();

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$q = trim((string) ($_GET['q'] ?? ''));

if ($statusFilter !== '' && !in_array($statusFilter, STATUSES, true)) {
    $statusFilter = '';
}

$counts = [];
foreach (STATUSES as $s) {
    $counts[$s] = 0;
}
$total = 0;
foreach (db()->query('SELECT status, COUNT(*) AS c FROM deliveries GROUP BY status') as $row) {
    $counts[$row['status']] = (int) $row['c'];
    $total += (int) $row['c'];
}

$sql = 'SELECT d.id, d.tracking_id, d.recipient_name, d.pickup_location, d.delivery_location,
               d.status, d.requested_date, d.last_known_location, dr.name AS driver_name
        FROM deliveries d
        LEFT JOIN drivers dr ON dr.id = d.driver_id
        WHERE 1=1';
$params = [];

if ($statusFilter !== '') {
    $sql .= ' AND d.status = :status';
    $params[':status'] = $statusFilter;
}

if ($q !== '') {
    $sql .= ' AND (
        d.tracking_id LIKE :q1
        OR d.recipient_name LIKE :q2
        OR d.sender_name LIKE :q3
        OR dr.name LIKE :q4
    )';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}

$sql .= ' ORDER BY d.created_at DESC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$deliveries = $stmt->fetchAll();

$pageTitle = 'Dispatch dashboard';
$nav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head split">
        <div>
            <p class="eyebrow">Operations</p>
            <h1>Dispatch board</h1>
            <p>Filter by status or search tracking ID, recipient, or driver.</p>
        </div>
        <a class="btn btn-gold" href="<?= e(app_url('create_order.php')) ?>">New delivery</a>
    </div>

    <div class="stat-grid">
        <div class="stat">
            <a href="<?= e(app_url('dashboard.php')) ?>">
                <div class="num"><?= (int) $total ?></div>
                <div class="lbl">All</div>
            </a>
        </div>
        <?php foreach (STATUSES as $s): ?>
            <div class="stat">
                <a href="<?= e(app_url('dashboard.php?status=' . urlencode($s))) ?>">
                    <div class="num"><?= (int) $counts[$s] ?></div>
                    <div class="lbl"><?= e(status_label($s)) ?></div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

    <form class="toolbar" method="get" action="">
        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status" onchange="this.form.submit()">
                <option value="">All statuses</option>
                <?php foreach (STATUSES as $s): ?>
                    <option value="<?= e($s) ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="q">Search</label>
            <input id="q" name="q" type="text" placeholder="Tracking ID, recipient, driver" value="<?= e($q) ?>">
        </div>
        <button class="btn btn-navy" type="submit">Apply</button>
    </form>

    <div class="card table-wrap">
        <?php if (!$deliveries): ?>
            <p class="empty">No deliveries match those filters.</p>
        <?php else: ?>
            <table class="data">
                <thead>
                    <tr>
                        <th>Tracking ID</th>
                        <th>Recipient</th>
                        <th>Route</th>
                        <th>Driver</th>
                        <th>Status</th>
                        <th>Requested</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($deliveries as $row): ?>
                        <tr>
                            <td class="mono"><a href="<?= e(app_url('order_detail.php?id=' . (int) $row['id'])) ?>"><?= e($row['tracking_id']) ?></a></td>
                            <td><?= e($row['recipient_name']) ?></td>
                            <td><?= e($row['pickup_location']) ?> → <?= e($row['delivery_location']) ?></td>
                            <td><?= e($row['driver_name'] ?: 'Unassigned') ?></td>
                            <td><span class="badge badge-<?= e($row['status']) ?>"><?= e(status_label($row['status'])) ?></span></td>
                            <td><?= e($row['requested_date'] ?: '—') ?></td>
                            <td><a class="btn btn-outline btn-sm" href="<?= e(app_url('order_detail.php?id=' . (int) $row['id'])) ?>">Open</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
