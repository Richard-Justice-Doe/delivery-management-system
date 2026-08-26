<?php
require_once __DIR__ . '/includes/functions.php';

$user = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_string('action', 20);

    if ($action === 'create') {
        $name = post_string('name', 100);
        $phone = post_string('phone', 30);
        $email = post_string('email', 120);
        $vehicle = post_string('vehicle_info', 255);
        $active = isset($_POST['active_status']) ? 1 : 0;

        if ($name === '' || $phone === '') {
            $errors[] = 'Name and phone are required.';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Driver email is not valid.';
        } else {
            $stmt = db()->prepare(
                'INSERT INTO drivers (name, phone, email, vehicle_info, active_status)
                 VALUES (:name, :phone, :email, :vehicle, :active)'
            );
            $stmt->execute([
                ':name'    => $name,
                ':phone'   => $phone,
                ':email'   => $email !== '' ? $email : null,
                ':vehicle' => $vehicle !== '' ? $vehicle : null,
                ':active'  => $active,
            ]);
            flash('success', 'Driver added to the roster.');
            redirect('drivers.php');
        }
    }

    if ($action === 'toggle') {
        $driverId = filter_input(INPUT_POST, 'driver_id', FILTER_VALIDATE_INT);
        if ($driverId) {
            $stmt = db()->prepare('UPDATE drivers SET active_status = 1 - active_status WHERE id = :id');
            $stmt->execute([':id' => $driverId]);
            flash('success', 'Driver availability updated.');
        }
        redirect('drivers.php');
    }
}

$drivers = all_drivers();
$pageTitle = 'Drivers';
$nav = 'drivers';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head">
        <p class="eyebrow">Fleet</p>
        <h1>Drivers</h1>
        <p>Only active drivers can be assigned to a delivery.</p>
    </div>

    <?php foreach ($errors as $err): ?>
        <div class="flash flash-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <div class="detail-grid">
        <div class="card table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Vehicle</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($drivers as $dr): ?>
                        <tr>
                            <td><?= e($dr['name']) ?></td>
                            <td><?= e($dr['phone']) ?></td>
                            <td><?= e($dr['vehicle_info'] ?: '—') ?></td>
                            <td>
                                <span class="badge <?= $dr['active_status'] ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= $dr['active_status'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="driver_id" value="<?= (int) $dr['id'] ?>">
                                    <button class="btn btn-outline btn-sm" type="submit">
                                        <?= $dr['active_status'] ? 'Set inactive' : 'Set active' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <form class="card" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <h2>Add driver</h2>
            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" required maxlength="100">
            </div>
            <div class="field">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" type="tel" required maxlength="30">
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" maxlength="120">
            </div>
            <div class="field">
                <label for="vehicle_info">Vehicle info</label>
                <input id="vehicle_info" name="vehicle_info" type="text" maxlength="255" placeholder="Make, plate number">
            </div>
            <div class="field">
                <label>
                    <input type="checkbox" name="active_status" value="1" checked>
                    Active — available for assignment
                </label>
            </div>
            <button class="btn btn-gold" type="submit">Save driver</button>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
