/**
 * EmailJS integration
 *
 * Keys live in config.php (injected as window.EMAILJS_CONFIG).
 * Replace YOUR_EMAILJS_* placeholders before emails will send.
 *
 * Confirmation template fields:
 *   to_email, to_name, tracking_id, recipient_name,
 *   delivery_location, requested_date, package_desc, from_name
 *
 * Status template fields:
 *   to_email, to_name, tracking_id, status_label, location,
 *   recipient_name, from_name
 */
(function () {
    const cfg = window.EMAILJS_CONFIG || {};

    function ready() {
        return typeof emailjs !== "undefined" && cfg.configured && cfg.publicKey && cfg.serviceId;
    }

    function init() {
        if (!ready()) {
            return false;
        }
        emailjs.init({ publicKey: cfg.publicKey });
        return true;
    }

    function send(templateId, params, statusEl) {
        if (!init()) {
            if (statusEl) {
                statusEl.textContent = "EmailJS is not configured yet. Add your keys in config.php.";
            }
            return;
        }
        return emailjs
            .send(cfg.serviceId, templateId, Object.assign({ from_name: cfg.fromName || "SwiftRoute" }, params))
            .then(function () {
                if (statusEl) {
                    statusEl.textContent = "Confirmation email sent.";
                }
            })
            .catch(function (err) {
                if (statusEl) {
                    statusEl.textContent = "Email could not be sent. Check your EmailJS template IDs and keys.";
                }
                console.warn("EmailJS error", err);
            });
    }

    function readJsonAttr(el, name) {
        if (!el) {
            return null;
        }
        const raw = el.getAttribute(name);
        if (!raw) {
            return null;
        }
        try {
            return JSON.parse(raw);
        } catch (e) {
            return null;
        }
    }

    document.addEventListener("DOMContentLoaded", function () {
        const confirmPanel = document.querySelector("[data-email-confirmation]");
        if (confirmPanel) {
            const payload = readJsonAttr(confirmPanel, "data-email-confirmation");
            const statusEl = document.querySelector("[data-email-status]");
            if (payload && payload.to_email) {
                send(cfg.templateConfirmation, payload, statusEl);
            }
        }

        const statusNode = document.querySelector("[data-email-status-event]");
        if (statusNode) {
            const payload = readJsonAttr(statusNode, "data-email-status-event");
            if (payload && payload.to_email) {
                send(cfg.templateStatus, payload, null);
            }
        }
    });
})();
