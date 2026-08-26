<?php
require_once __DIR__ . '/includes/functions.php';

$user = require_login();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$delivery = $id ? get_delivery_by_id($id) : null;

if (!$delivery) {
    flash('error', 'Delivery not found.');
    redirect('dashboard.php');
}

$emailEvent = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_string('action', 40);

    if ($action === 'assign_driver') {
        $driverId = filter_input(INPUT_POST, 'driver_id', FILTER_VALIDATE_INT);
        if ($driverId) {
            $check = db()->prepare('SELECT id FROM drivers WHERE id = :id AND active_status = 1 LIMIT 1');
            $check->execute([':id' => $driverId]);
            if (!$check->fetch()) {
                flash('error', 'That driver is not available.');
                redirect('order_detail.php?id=' . $id);
            }
        }
        $stmt = db()->prepare('UPDATE deliveries SET driver_id = :did WHERE id = :id');
        $stmt->execute([
            ':did' => $driverId ?: null,
            ':id'  => $id,
        ]);
        flash('success', $driverId ? 'Driver assigned.' : 'Driver cleared.');
        redirect('order_detail.php?id=' . $id);
    }

    if ($action === 'update_status') {
        $next = post_string('status', 20);
        $location = post_string('location', 255);
        $notes = post_string('notes', 500);
        $allowed = allowed_next_statuses($delivery['status']);

        if (!in_array($next, $allowed, true)) {
            flash('error', 'That status change is not allowed from ' . status_label($delivery['status']) . '.');
            redirect('order_detail.php?id=' . $id);
        }

        $deliveredDate = $next === 'delivered' ? date('Y-m-d H:i:s') : null;
        $stmt = db()->prepare(
            'UPDATE deliveries
             SET status = :status,
                 last_known_location = :loc,
                 delivered_date = COALESCE(:delivered, delivered_date)
             WHERE id = :id'
        );
        $stmt->execute([
            ':status'    => $next,
            ':loc'       => $location !== '' ? $location : $delivery['last_known_location'],
            ':delivered' => $deliveredDate,
            ':id'        => $id,
        ]);
        log_status_change($id, $next, $location, $notes);

        $delivery = get_delivery_by_id($id);
        $emailEvent = [
            'to_email'        => $delivery['sender_email'] ?? '',
            'to_name'         => $delivery['sender_name'],
            'tracking_id'     => $delivery['tracking_id'],
            'status_label'    => status_label($next),
            'location'        => $location !== '' ? $location : ($delivery['last_known_location'] ?? ''),
            'recipient_name'  => $delivery['recipient_name'],
        ];
        flash('success', 'Status updated to ' . status_label($next) . '.');
    }
}

$history = get_status_history((int) $delivery['id']);
$drivers = db()->prepare(
    'SELECT id, name, phone, vehicle_info, active_status
     FROM drivers
     WHERE active_status = 1 OR id = :current
     ORDER BY name'
);
$drivers->execute([':current' => $delivery['driver_id'] ?: 0]);
$drivers = $drivers->fetchAll();
$nextStatuses = allowed_next_statuses($delivery['status']);
$driverLink = app_url('driver_update.php?token=' . urlencode($delivery['driver_token']));

$pageTitle = $delivery['tracking_id'];
$nav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head split">
        <div>
            <p class="eyebrow">Shipment</p>
            <h1 class="mono"><?= e($delivery['tracking_id']) ?></h1>
            <p>
                <span class="badge badge-<?= e($delivery['status']) ?>"><?= e(status_label($delivery['status'])) ?></span>
                <?php if ($delivery['last_known_location']): ?>
                    · Last known: <?= e($delivery['last_known_location']) ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="hero-actions">
            <button class="btn btn-gold" type="button" data-print-waybill>Download waybill PDF</button>
            <a class="btn btn-outline" href="<?= e(app_url('track.php?id=' . urlencode($delivery['tracking_id']))) ?>">Public tracking</a>
        </div>
    </div>

    <?php if ($emailEvent): ?>
        <div hidden data-email-status-event="<?= e(json_encode($emailEvent, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP)) ?>"></div>
    <?php endif; ?>

    <div class="detail-grid">
        <div class="card">
            <h2>Order details</h2>
            <dl class="kv">
                <dt>Sender</dt>
                <dd><?= e($delivery['sender_name']) ?><?php if ($delivery['sender_phone']): ?><br><span class="muted"><?= e($delivery['sender_phone']) ?></span><?php endif; ?><?php if ($delivery['sender_email']): ?><br><span class="muted"><?= e($delivery['sender_email']) ?></span><?php endif; ?></dd>
                <dt>Recipient</dt>
                <dd><?= e($delivery['recipient_name']) ?><br><?= e($delivery['recipient_address']) ?><br><span class="muted"><?= e($delivery['recipient_phone']) ?></span></dd>
                <dt>Package</dt>
                <dd><?= e($delivery['package_desc'] ?: '—') ?><br><span class="muted"><?= e($delivery['package_size'] ?: 'Size n/a') ?> · <?= $delivery['weight'] !== null ? e($delivery['weight']) . ' kg' : 'Weight n/a' ?></span></dd>
                <dt>Pickup</dt>
                <dd><?= e($delivery['pickup_location']) ?></dd>
                <dt>Deliver to</dt>
                <dd><?= e($delivery['delivery_location']) ?></dd>
                <dt>Requested</dt>
                <dd><?= e($delivery['requested_date'] ?: '—') ?></dd>
                <dt>Delivered</dt>
                <dd><?= e($delivery['delivered_date'] ?: '—') ?></dd>
            </dl>
        </div>

        <div>
            <div class="card">
                <h2>Assigned driver</h2>
                <?php if ($delivery['driver_name']): ?>
                    <p><strong><?= e($delivery['driver_name']) ?></strong><br>
                    <?= e($delivery['driver_phone']) ?><br>
                    <span class="muted"><?= e($delivery['vehicle_info'] ?: '') ?></span></p>
                <?php else: ?>
                    <p class="muted">No driver assigned yet.</p>
                <?php endif; ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="assign_driver">
                    <div class="field">
                        <label for="driver_id">Assign from active roster</label>
                        <select id="driver_id" name="driver_id">
                            <option value="">— Unassigned —</option>
                            <?php foreach ($drivers as $dr): ?>
                                <option value="<?= (int) $dr['id'] ?>" <?= (int) $delivery['driver_id'] === (int) $dr['id'] ? 'selected' : '' ?>>
                                    <?= e($dr['name']) ?> · <?= e($dr['phone']) ?><?= empty($dr['active_status']) ? ' (inactive)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn-navy btn-sm" type="submit">Save assignment</button>
                </form>
                <p class="muted" style="margin-top:12px">Driver update link (no login):<br>
                    <a href="<?= e($driverLink) ?>"><?= e($driverLink) ?></a>
                </p>
            </div>

            <div class="card">
                <h2>Update status</h2>
                <?php if (!$nextStatuses): ?>
                    <p class="muted">This shipment is complete. No further stage changes are allowed.</p>
                <?php else: ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_status">
                        <div class="field">
                            <label for="status">Next stage</label>
                            <select id="status" name="status" required>
                                <?php foreach ($nextStatuses as $s): ?>
                                    <option value="<?= e($s) ?>"><?= e(status_label($s)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="location">Last known location <span class="hint">GPS or landmark</span></label>
                            <input id="location" name="location" type="text" maxlength="255" placeholder="e.g. 5.6037,-0.1870 or Kasoa Junction">
                        </div>
                        <div class="field">
                            <label for="notes">Notes</label>
                            <input id="notes" name="notes" type="text" maxlength="500">
                        </div>
                        <button class="btn btn-gold btn-sm" type="submit">Record update</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>Status timeline</h2>
        <ol class="timeline">
            <?php foreach ($history as $event): ?>
                <li>
                    <strong><?= e(status_label($event['status'])) ?></strong>
                    <time datetime="<?= e($event['created_at']) ?>"><?= e($event['created_at']) ?></time>
                    <?php if ($event['location']): ?><div class="meta"><?= e($event['location']) ?></div><?php endif; ?>
                    <?php if ($event['notes']): ?><div class="meta"><?= e($event['notes']) ?></div><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>

    <div class="card" id="waybill-source">
        <article class="waybill" id="waybill">
            <div class="waybill-top">
                <div>
                    <strong><?= e(APP_NAME) ?></strong>
                    <div class="muted">Delivery waybill / receipt</div>
                </div>
                <div style="text-align:right">
                    <div class="mono"><?= e($delivery['tracking_id']) ?></div>
                    <div class="muted">Requested <?= e($delivery['requested_date'] ?: 'n/a') ?></div>
                </div>
            </div>
            <div class="barcode-wrap">
                <svg id="waybill-barcode" role="img" aria-label="Tracking barcode"></svg>
                <div class="mono"><?= e($delivery['tracking_id']) ?></div>
            </div>
            <div class="waybill-cols">
                <div class="waybill-box">
                    <h3>From (sender)</h3>
                    <strong><?= e($delivery['sender_name']) ?></strong>
                    <div><?= e($delivery['sender_phone'] ?: '') ?></div>
                    <div><?= e($delivery['pickup_location']) ?></div>
                </div>
                <div class="waybill-box">
                    <h3>To (recipient)</h3>
                    <strong><?= e($delivery['recipient_name']) ?></strong>
                    <div><?= e($delivery['recipient_phone']) ?></div>
                    <div><?= nl2br(e($delivery['recipient_address'])) ?></div>
                    <div><?= e($delivery['delivery_location']) ?></div>
                </div>
            </div>
            <div class="waybill-meta">
                <div class="waybill-box">
                    <h3>Package</h3>
                    <?= e($delivery['package_desc'] ?: '—') ?><br>
                    <?= e($delivery['package_size'] ?: '') ?>
                    <?= $delivery['weight'] !== null ? ' · ' . e($delivery['weight']) . ' kg' : '' ?>
                </div>
                <div class="waybill-box">
                    <h3>Driver</h3>
                    <?= e($delivery['driver_name'] ?: 'Unassigned') ?><br>
                    <?= e($delivery['driver_phone'] ?: '') ?><br>
                    <?= e($delivery['vehicle_info'] ?: '') ?>
                </div>
                <div class="waybill-box">
                    <h3>Status / signature</h3>
                    <?= e(status_label($delivery['status'])) ?><br>
                    Received by: ________________<br>
                    Date: ________________
                </div>
            </div>
        </article>
    </div>
</div>

<script>
window.WAYBILL_TRACKING_ID = <?= json_encode($delivery['tracking_id']) ?>;
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
