/* ============================================================
   ماژول پیگیری و تقویم — رفتارهای صفحه (بدون وابستگی خارجی)
   ============================================================ */
(function () {
    "use strict";

    var PERSIAN_DIGITS = "۰۱۲۳۴۵۶۷۸۹";
    var ARABIC_DIGITS = "٠١٢٣٤٥٦٧٨٩";

    function toLatinDigits(value) {
        return String(value).replace(/[۰-۹٠-٩]/g, function (character) {
            var index = PERSIAN_DIGITS.indexOf(character);
            if (index === -1) {
                index = ARABIC_DIGITS.indexOf(character);
            }
            return String(index);
        });
    }

    function toPersianDigits(value) {
        return String(value).replace(/[0-9]/g, function (character) {
            return PERSIAN_DIGITS.charAt(Number(character));
        });
    }

    /* ---------- ماسک تاریخ شمسی ---------- */

    document.querySelectorAll("[data-jalali-date]").forEach(function (input) {
        input.addEventListener("input", function () {
            var digits = toLatinDigits(input.value).replace(/[^0-9]/g, "").slice(0, 8);
            var parts = [digits.slice(0, 4), digits.slice(4, 6), digits.slice(6, 8)].filter(function (part) {
                return part !== "";
            });

            input.value = toPersianDigits(parts.join("/"));
        });
    });

    /* ---------- ماسک ساعت ---------- */

    document.querySelectorAll("[data-time-mask]").forEach(function (input) {
        input.addEventListener("input", function () {
            var digits = toLatinDigits(input.value).replace(/[^0-9]/g, "").slice(0, 4);
            var value = digits;

            if (digits.length > 2) {
                value = digits.slice(0, 2) + ":" + digits.slice(2);
            }

            input.value = toPersianDigits(value);
        });
    });

    /* ---------- فیلتر تقاضا بر اساس مشتری ---------- */

    var customerSelect = document.querySelector("[data-follow-customer]");
    var demandSelect = document.querySelector("[data-follow-demand]");

    if (customerSelect && demandSelect) {
        var filterDemands = function () {
            var customerId = customerSelect.value;

            Array.prototype.forEach.call(demandSelect.options, function (option) {
                if (!option.value) {
                    return;
                }

                var belongs = customerId === "" || option.getAttribute("data-customer-id") === customerId;
                option.hidden = !belongs;
                option.disabled = !belongs;
            });

            var selected = demandSelect.options[demandSelect.selectedIndex];

            if (selected && selected.disabled) {
                demandSelect.value = "";
            }
        };

        customerSelect.addEventListener("change", filterDemands);
        filterDemands();
    }

    /* ---------- تأیید حذف ---------- */

    var dialog = document.querySelector("[data-confirm-dialog]");
    var pendingForm = null;

    if (dialog) {
        var text = dialog.querySelector("[data-confirm-text]");
        var cancel = dialog.querySelector("[data-confirm-cancel]");
        var accept = dialog.querySelector("[data-confirm-accept]");

        var close = function () {
            pendingForm = null;
            if (dialog.open) {
                dialog.close();
            }
        };

        document.querySelectorAll("form[data-confirm]").forEach(function (form) {
            form.addEventListener("submit", function (event) {
                if (form.dataset.confirmed === "1") {
                    return;
                }

                event.preventDefault();
                pendingForm = form;

                if (text) {
                    text.textContent = form.getAttribute("data-confirm") || "";
                }

                if (typeof dialog.showModal === "function") {
                    dialog.showModal();
                } else if (window.confirm(form.getAttribute("data-confirm") || "این عملیات انجام شود؟")) {
                    form.dataset.confirmed = "1";
                    form.submit();
                }
            });
        });

        if (cancel) {
            cancel.addEventListener("click", close);
        }

        if (accept) {
            accept.addEventListener("click", function () {
                if (!pendingForm) {
                    return;
                }

                var form = pendingForm;
                form.dataset.confirmed = "1";
                dialog.close();
                form.submit();
            });
        }

        dialog.addEventListener("click", function (event) {
            if (event.target === dialog) {
                close();
            }
        });
    }
})();
