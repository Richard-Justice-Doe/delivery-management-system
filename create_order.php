<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Book a delivery';
$nav = 'create';
$errors = [];
$created = null;
$old = [
    'sender_name' => '',
    'sender_phone' => '',
    'sender_email' => '',
    'recipient_name' => '',
    'recipient_address' => '',
    'recipient_phone' => '',
    'recipient_email' => '',
    'package_desc' => '',
    'weight' => '',
    'package_size' => 'Medium',
    'pickup_location' => '',
    'delivery_location' => '',
    'requested_date' => date('Y-m-d', strtotime('+1 day')),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach ($old as $key => $_) {
        $old[$key] = post_string($key, $key === 'package_desc' || $key === 'recipient_address' ? 1000 : 255);
    }

    if ($old['sender_name'] === '') {
        $errors[] = 'Sender name is required.';
    }
    if ($old['sender_email'] !== '' && !filter_var($old['sender_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Sender email is not valid.';
    }
    if ($old['recipient_name'] === '') {
        $errors[] = 'Recipient name is required.';
    }
    if ($old['recipient_address'] === '') {
        $errors[] = 'Recipient address is required.';
    }
    if ($old['recipient_phone'] === '') {
        $errors[] = 'Recipient phone is required.';
    }
    if ($old['pickup_location'] === '') {
        $errors[] = 'Pickup location is required.';
    }
    if ($old['delivery_location'] === '') {
        $errors[] = 'Delivery location is required.';
    }
    if ($old['package_size'] !== '' && !in_array($old['package_size'], PACKAGE_SIZES, true)) {
        $errors[] = 'Invalid package size.';
    }

    $weight = $old['weight'] === '' ? null : filter_var($old['weight'], FILTER_VALIDATE_FLOAT);
    if ($old['weight'] !== '' && $weight === false) {
        $errors[] = 'Weight must be a number (kg).';
    }

    $requested = $old['requested_date'];
    if ($requested !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $requested)) {
        $errors[] = 'Requested date is invalid.';
    }

    if (!$errors) {
        $trackingId = generate_tracking_id();
        $token = generate_driver_token();

        $sql = 'INSERT INTO deliveries (
                    tracking_id, sender_name, sender_phone, sender_email,
                    recipient_name, recipient_address, recipient_phone, recipient_email,
                    package_desc, weight, package_size, pickup_location, delivery_location,
                    status, requested_date, driver_token
                ) VALUES (
                    :tracking_id, :sender_name, :sender_phone, :sender_email,
                    :recipient_name, :recipient_address, :recipient_phone, :recipient_email,
                    :package_desc, :weight, :package_size, :pickup_location, :delivery_location,
                    :status, :requested_date, :driver_token
                )';

        $stmt = db()->prepare($sql);
        $stmt->execute([
            ':tracking_id'       => $trackingId,
            ':sender_name'       => $old['sender_name'],
            ':sender_phone'      => $old['sender_phone'] !== '' ? $old['sender_phone'] : null,
            ':sender_email'      => $old['sender_email'] !== '' ? $old['sender_email'] : null,
            ':recipient_name'    => $old['recipient_name'],
            ':recipient_address' => $old['recipient_address'],
            ':recipient_phone'   => $old['recipient_phone'],
            ':recipient_email'   => $old['recipient_email'] !== '' ? $old['recipient_email'] : null,
            ':package_desc'      => $old['package_desc'] !== '' ? $old['package_desc'] : null,
            ':weight'            => $weight,
            ':package_size'      => $old['package_size'] !== '' ? $old['package_size'] : null,
            ':pickup_location'   => $old['pickup_location'],
            ':delivery_location' => $old['delivery_location'],
            ':status'            => 'pending',
            ':requested_date'    => $requested !== '' ? $requested : null,
            ':driver_token'      => $token,
        ]);

        $deliveryId = (int) db()->lastInsertId();
        log_status_change($deliveryId, 'pending', $old['pickup_location'], 'Order created');

        $created = get_delivery_by_id($deliveryId);
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head">
        <p class="eyebrow">New shipment</p>
        <h1>Delivery request</h1>
        <p>Customers and staff can book a pickup. A tracking ID is issued immediately.</p>
    </div>

    <?php if ($created): ?>
        <div class="card success-panel" data-email-confirmation="<?= e(json_encode([
            'to_email' => $created['sender_email'] ?? '',
            'to_name' => $created['sender_name'],
            'tracking_id' => $created['tracking_id'],
            'recipient_name' => $created['recipient_name'],
            'delivery_location' => $created['delivery_location'],
            'requested_date' => $created['requested_date'] ?? '',
            'package_desc' => $created['package_desc'] ?? '',
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP)) ?>">
            <p class="eyebrow">Request received</p>
            <h2>Your tracking ID</h2>
            <p class="tracking mono"><?= e($created['tracking_id']) ?></p>
            <p class="muted">Share this ID with the recipient. Status starts at <strong>Pending</strong>.</p>
            <?php if (empty($created['sender_email'])): ?>
                <p class="muted">No sender email was provided, so a confirmation message was not queued.</p>
            <?php elseif (!emailjs_configured()): ?>
                <p class="muted">EmailJS placeholders are still in <code>config.php</code> — confirmation will send once you add your keys.</p>
            <?php else: ?>
                <p class="muted" data-email-status>Sending confirmation email…</p>
            <?php endif; ?>
            <div class="hero-actions" style="justify-content:center">
                <a class="btn btn-gold" href="<?= e(app_url('track.php?id=' . urlencode($created['tracking_id']))) ?>">Track this shipment</a>
                <?php if (current_user()): ?>
                    <a class="btn btn-navy" href="<?= e(app_url('order_detail.php?id=' . (int) $created['id'])) ?>">Open in dispatch</a>
                <?php endif; ?>
                <a class="btn btn-outline" href="<?= e(app_url('create_order.php')) ?>">Book another</a>
            </div>
        </div>
    <?php else: ?>
        <?php if ($errors): ?>
            <div class="flash flash-error">
                <?php foreach ($errors as $err): ?>
                    <div><?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form class="card" method="post" action="" novalidate>
            <?= csrf_field() ?>

            <h2>Sender</h2>
            <div class="form-row">
                <div class="field">
                    <label for="sender_name">Sender name</label>
                    <input id="sender_name" name="sender_name" type="text" required maxlength="100" value="<?= e($old['sender_name']) ?>">
                </div>
                <div class="field">
                    <label for="sender_phone">Sender phone</label>
                    <input id="sender_phone" name="sender_phone" type="tel" maxlength="30" value="<?= e($old['sender_phone']) ?>">
                </div>
                <div class="field full">
                    <label for="sender_email">Sender email <span class="hint">used for confirmation and status emails</span></label>
                    <input id="sender_email" name="sender_email" type="email" maxlength="120" value="<?= e($old['sender_email']) ?>">
                </div>
            </div>

            <h2>Recipient</h2>
            <div class="form-row">
                <div class="field">
                    <label for="recipient_name">Recipient name</label>
                    <input id="recipient_name" name="recipient_name" type="text" required maxlength="100" value="<?= e($old['recipient_name']) ?>">
                </div>
                <div class="field">
                    <label for="recipient_phone">Recipient phone</label>
                    <input id="recipient_phone" name="recipient_phone" type="tel" required maxlength="30" value="<?= e($old['recipient_phone']) ?>">
                </div>
                <div class="field">
                    <label for="recipient_email">Recipient email</label>
                    <input id="recipient_email" name="recipient_email" type="email" maxlength="120" value="<?= e($old['recipient_email']) ?>">
                </div>
                <div class="field full">
                    <label for="recipient_address">Recipient address</label>
                    <textarea id="recipient_address" name="recipient_address" required><?= e($old['recipient_address']) ?></textarea>
                </div>
            </div>

            <h2>Package</h2>
            <div class="form-row">
                <div class="field full">
                    <label for="package_desc">Description</label>
                    <textarea id="package_desc" name="package_desc" placeholder="e.g. Sealed carton, keep dry"><?= e($old['package_desc']) ?></textarea>
                </div>
                <div class="field">
                    <label for="weight">Weight (kg)</label>
                    <input id="weight" name="weight" type="number" min="0" step="0.01" value="<?= e($old['weight']) ?>">
                </div>
                <div class="field">
                    <label for="package_size">Size</label>
                    <select id="package_size" name="package_size">
                        <?php foreach (PACKAGE_SIZES as $size): ?>
                            <option value="<?= e($size) ?>" <?= $old['package_size'] === $size ? 'selected' : '' ?>><?= e($size) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <h2>Route</h2>
            <div class="form-row">
                <div class="field">
                    <label for="pickup_location">Pickup location</label>
                    <input id="pickup_location" name="pickup_location" type="text" required maxlength="255" value="<?= e($old['pickup_location']) ?>">
                </div>
                <div class="field">
                    <label for="delivery_location">Delivery location</label>
                    <input id="delivery_location" name="delivery_location" type="text" required maxlength="255" value="<?= e($old['delivery_location']) ?>">
                </div>
                <div class="field">
                    <label for="requested_date">Requested delivery date</label>
                    <input id="requested_date" name="requested_date" type="date" value="<?= e($old['requested_date']) ?>">
                </div>
            </div>

            <button class="btn btn-gold" type="submit">Create delivery request</button>
        </form>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
