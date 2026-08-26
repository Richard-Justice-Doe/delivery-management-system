<?php
require_once __DIR__ . '/includes/functions.php';

$trackingId = strtoupper(trim((string) ($_GET['id'] ?? $_POST['id'] ?? '')));
$delivery = $trackingId !== '' ? get_delivery_by_tracking($trackingId) : null;
$history = $delivery ? get_status_history((int) $delivery['id']) : [];
$lookedUp = $trackingId !== '';

$pageTitle = 'Track a package';
$nav = 'track';
require __DIR__ . '/includes/header.php';
?>

<div class="container container-narrow">
    <div class="page-head">
        <p class="eyebrow">Public tracking</p>
        <h1>Where is my package?</h1>
        <p>Enter the tracking ID from your booking confirmation. No login required.</p>
    </div>

    <form class="card" method="get" action="">
        <div class="field">
            <label for="id">Tracking ID</label>
            <input id="id" name="id" type="text" required placeholder="SR-20260825-H7R3" value="<?= e($trackingId) ?>">
        </div>
        <button class="btn btn-gold" type="submit">Track</button>
    </form>

    <?php if ($lookedUp && !$delivery): ?>
        <div class="flash flash-error">No shipment found for <?= e($trackingId) ?>.</div>
    <?php elseif ($delivery): ?>
        <div class="card">
            <div class="split">
                <div>
                    <p class="eyebrow">Current status</p>
                    <h2 class="mono"><?= e($delivery['tracking_id']) ?></h2>
                </div>
                <span class="badge badge-<?= e($delivery['status']) ?>"><?= e(status_label($delivery['status'])) ?></span>
            </div>
            <dl class="kv" style="margin-top:16px">
                <dt>Recipient</dt>
                <dd><?= e($delivery['recipient_name']) ?></dd>
                <dt>Route</dt>
                <dd><?= e($delivery['pickup_location']) ?> → <?= e($delivery['delivery_location']) ?></dd>
                <dt>Requested date</dt>
                <dd><?= e($delivery['requested_date'] ?: '—') ?></dd>
                <dt>Last known location</dt>
                <dd><?= e($delivery['last_known_location'] ?: 'Not recorded yet') ?></dd>
                <dt>Driver</dt>
                <dd>
                    <?php if ($delivery['driver_name']): ?>
                        <?= e($delivery['driver_name']) ?> · <?= e($delivery['driver_phone']) ?>
                    <?php else: ?>
                        Not assigned yet
                    <?php endif; ?>
                </dd>
            </dl>
        </div>

        <div class="card">
            <h2>Timeline</h2>
            <ol class="timeline">
                <?php foreach ($history as $event): ?>
                    <li>
                        <strong><?= e(status_label($event['status'])) ?></strong>
                        <time datetime="<?= e($event['created_at']) ?>"><?= e($event['created_at']) ?></time>
                        <?php if ($event['location']): ?><div class="meta"><?= e($event['location']) ?></div><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
