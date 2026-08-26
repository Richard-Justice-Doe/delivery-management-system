<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Home';
$nav = 'home';
$bodyClass = '';

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-grid">
        <div>
            <p class="eyebrow">Courier operations</p>
            <h1>Move parcels with a clear trail from pickup to doorstep.</h1>
            <p class="lead">Book a delivery, assign a driver, and let senders follow every status change — pending, picked up, in transit, delivered, or failed.</p>
            <div class="hero-actions">
                <a class="btn btn-gold" href="<?= e(app_url('create_order.php')) ?>">Book a delivery</a>
                <a class="btn btn-ghost" href="<?= e(app_url('dashboard.php')) ?>">Open dispatch board</a>
            </div>
        </div>
        <form class="track-card" method="get" action="<?= e(app_url('track.php')) ?>">
            <h2>Track a package</h2>
            <p>No account needed. Enter the tracking ID from your confirmation.</p>
            <div class="field">
                <label for="home_id">Tracking ID</label>
                <input id="home_id" name="id" type="text" placeholder="SR-20260825-H7R3" required>
            </div>
            <button class="btn btn-navy btn-block" type="submit">Look up status</button>
        </form>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2>How a shipment moves</h2>
        <div class="feature-grid">
            <article class="feature">
                <h3>1. Request</h3>
                <p>Capture sender, recipient, package, pickup, and the requested delivery date. A unique tracking ID is issued at once.</p>
            </article>
            <article class="feature">
                <h3>2. Dispatch</h3>
                <p>Assign an active driver. Their name and phone appear on the order and on the public tracking page.</p>
            </article>
            <article class="feature">
                <h3>3. Track</h3>
                <p>Status steps are time-stamped. Optional last-known location (GPS or landmark) is stored with each update.</p>
            </article>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
