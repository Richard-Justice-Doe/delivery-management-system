</main>
<footer class="site-footer">
    <div class="container footer-inner">
        <p>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Internal dispatch tools require a staff account.</p>
        <p class="footer-links">
            <a href="<?= e(app_url('track.php')) ?>">Track a shipment</a>
            <a href="<?= e(app_url('create_order.php')) ?>">Book a delivery</a>
            <a href="<?= e(app_url('login.php')) ?>">Dispatcher login</a>
        </p>
    </div>
</footer>
<script>window.EMAILJS_CONFIG = <?= emailjs_config_json() ?>;</script>
<script src="https://cdn.jsdelivr.net/npm/@emailjs/browser@4/dist/email.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.2/html2pdf.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script src="<?= e(app_url('assets/js/email.js')) ?>"></script>
<script src="<?= e(app_url('assets/js/waybill.js')) ?>"></script>
<script src="<?= e(app_url('assets/js/app.js')) ?>"></script>
</body>
</html>
