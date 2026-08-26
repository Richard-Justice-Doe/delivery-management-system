<?php
require_once __DIR__ . '/includes/functions.php';

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$delivery = null;

if ($token !== '' && preg_match('/^[a-f0-9]{64}$/', $token)) {
    $stmt = db()->prepare(
        'SELECT d.*, dr.name AS driver_name, dr.phone AS driver_phone, dr.vehicle_info
         FROM deliveries d
         LEFT JOIN drivers dr ON dr.id = d.driver_id
         WHERE d.driver_token = :t
         LIMIT 1'
    );
    $stmt->execute([':t' => $token]);
    $delivery = $stmt->fetch() ?: null;
}

$emailEvent = null;
$errors = [];

if ($delivery && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $next = post_string('status', 20);
    $location = post_string('location', 255);
    $notes = post_string('notes', 500);
    $allowed = allowed_next_statuses($delivery['status']);

    if (!in_array($next, $allowed, true)) {
        $errors[] = 'That stage is not available from the current status.';
    } else {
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
            ':id'        => $delivery['id'],
        ]);
        log_status_change((int) $delivery['id'], $next, $location, $notes);
        $delivery = get_delivery_by_id((int) $delivery['id']);
        $emailEvent = [
            'to_email'       => $delivery['sender_email'] ?? '',
            'to_name'        => $delivery['sender_name'],
            'tracking_id'    => $delivery['tracking_id'],
            'status_label'   => status_label($next),
            'location'       => $location !== '' ? $location : ($delivery['last_known_location'] ?? ''),
            'recipient_name' => $delivery['recipient_name'],
        ];
        flash('success', 'Status updated to ' . status_label($next) . '.');
    }
}

$nextStatuses = $delivery ? allowed_next_statuses($delivery['status']) : [];
$history = $delivery ? get_status_history((int) $delivery['id']) : [];

$pageTitle = 'Driver status update';
$nav = '';
require __DIR__ . '/includes/header.php';
?>

<div class="container container-narrow">
    <div class="page-head">
        <p class="eyebrow">Driver link</p>
        <h1>Update shipment status</h1>
        <p>No login required. Use only the private link from dispatch.</p>
    </div>

    <?php if (!$delivery): ?>
        <div class="flash flash-error">This driver link is invalid or expired.</div>
    <?php else: ?>
        <?php if ($emailEvent): ?>
            <div hidden data-email-status-event="<?= e(json_encode($emailEvent, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP)) ?>"></div>
        <?php endif; ?>

        <?php foreach ($errors as $err): ?>
            <div class="flash flash-error"><?= e($err) ?></div>
        <?php endforeach; ?>

        <div class="card">
            <p class="mono"><?= e($delivery['tracking_id']) ?></p>
            <p>
                <span class="badge badge-<?= e($delivery['status']) ?>"><?= e(status_label($delivery['status'])) ?></span>
                · <?= e($delivery['recipient_name']) ?>
            </p>
            <p class="muted"><?= e($delivery['pickup_location']) ?> → <?= e($delivery['delivery_location']) ?></p>
            <?php if ($delivery['driver_name']): ?>
                <p>Assigned to <strong><?= e($delivery['driver_name']) ?></strong> (<?= e($delivery['driver_phone']) ?>)</p>
            <?php endif; ?>
        </div>

        <?php if ($nextStatuses): ?>
            <form class="card" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <h2>Record the next stage</h2>
                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <?php foreach ($nextStatuses as $s): ?>
                            <option value="<?= e($s) ?>"><?= e(status_label($s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="location">Last known location (GPS or text)</label>
                    <input id="location" name="location" type="text" maxlength="255" placeholder="Coordinates or landmark">
                </div>
                <div class="field">
                    <label for="notes">Notes</label>
                    <input id="notes" name="notes" type="text" maxlength="500">
                </div>
                <button class="btn btn-gold" type="submit">Save update</button>
            </form>
        <?php else: ?>
            <div class="card"><p class="muted">This shipment has no further stages.</p></div>
        <?php endif; ?>

        <div class="card">
            <h2>Timeline</h2>
            <ol class="timeline">
                <?php foreach ($history as $event): ?>
                    <li>
                        <strong><?= e(status_label($event['status'])) ?></strong>
                        <time><?= e($event['created_at']) ?></time>
                        <?php if ($event['location']): ?><div class="meta"><?= e($event['location']) ?></div><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
