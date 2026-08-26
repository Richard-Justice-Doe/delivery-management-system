/**
 * html2pdf.js waybill export + JsBarcode CODE128 for the tracking ID
 */
(function () {
    function drawBarcode() {
        const svg = document.getElementById("waybill-barcode");
        const id = window.WAYBILL_TRACKING_ID;
        if (!svg || !id || typeof JsBarcode === "undefined") {
            return;
        }
        JsBarcode(svg, id, {
            format: "CODE128",
            displayValue: false,
            height: 56,
            margin: 0,
            background: "#ffffff",
            lineColor: "#0d1b2a",
        });
    }

    function downloadPdf() {
        const source = document.getElementById("waybill");
        if (!source || typeof html2pdf === "undefined") {
            window.alert("PDF library did not load. Check your network connection and try again.");
            return;
        }
        const tracking = window.WAYBILL_TRACKING_ID || "waybill";
        const opt = {
            margin: 10,
            filename: "waybill-" + tracking + ".pdf",
            image: { type: "jpeg", quality: 0.98 },
            html2canvas: { scale: 2, useCORS: true, backgroundColor: "#ffffff" },
            jsPDF: { unit: "mm", format: "a4", orientation: "portrait" },
        };
        html2pdf().set(opt).from(source).save();
    }

    document.addEventListener("DOMContentLoaded", function () {
        drawBarcode();
        document.querySelectorAll("[data-print-waybill]").forEach(function (btn) {
            btn.addEventListener("click", downloadPdf);
        });
    });
})();
