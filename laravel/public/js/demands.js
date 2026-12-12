/* ============================================================
   ماژول تقاضاها — رفتارهای صفحه (بدون وابستگی خارجی)
   ============================================================ */
(function () {
    "use strict";

    /* ---------- نوع معامله: برچسب بودجه و گروه اجاره ---------- */

    document.querySelectorAll("[data-demand-deal-toggle]").forEach(function (group) {
        var form = group.closest("form");
        if (!form) {
            return;
        }

        var update = function () {
            var selected = form.querySelector('input[name="deal_type"]:checked');
            var deal = selected ? selected.value : "sale";
            var rent = deal === "rent";

            form.querySelectorAll("[data-rent-group]").forEach(function (panel) {
                panel.hidden = !rent;
            });

            form.querySelectorAll("[data-price-label]").forEach(function (label) {
                label.textContent = rent ? "ودیعه" : "بودجه";
            });
        };

        group.addEventListener("change", update);
        update();
    });

    /* ---------- راهنمای نوع مشتری ---------- */

    var customerSelect = document.querySelector("[data-customer-select]");

    if (customerSelect) {
        var hint = document.querySelector("[data-customer-hint]");
        var hintLink = document.querySelector("[data-customer-hint-link]");

        var updateHint = function () {
            if (!hint) {
                return;
            }

            var option = customerSelect.options[customerSelect.selectedIndex];
            var type = option ? option.getAttribute("data-type") : null;
            var editUrl = option ? option.getAttribute("data-edit-url") : null;

            // فقط «مالک» راهنما می‌گیرد؛ ثبت تقاضا نوع مشتری را تغییر نمی‌دهد.
            hint.hidden = type !== "owner";

            if (hintLink && editUrl) {
                hintLink.setAttribute("href", editUrl);
            }
        };

        customerSelect.addEventListener("change", updateHint);
        updateHint();
    }

    /* ---------- حالت ارسال فرم تقاضا ---------- */

    document.querySelectorAll("form[data-demand-form]").forEach(function (form) {
        form.addEventListener("submit", function () {
            var submit = form.querySelector('button[type="submit"]');
            if (!submit) {
                return;
            }

            window.setTimeout(function () {
                submit.disabled = true;
                submit.textContent = "در حال ذخیره…";
            }, 0);
        });
    });
})();
