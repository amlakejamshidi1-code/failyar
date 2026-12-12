/* ============================================================
   ماژول فایل‌ها — رفتارهای صفحه (بدون وابستگی خارجی)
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

    /* ---------- ارسال خودکار فیلترها ---------- */

    document.querySelectorAll("[data-auto-submit]").forEach(function (control) {
        control.addEventListener("change", function () {
            if (control.form) {
                control.form.requestSubmit ? control.form.requestSubmit() : control.form.submit();
            }
        });
    });

    /* ---------- ماسک مبلغ ---------- */

    document.querySelectorAll("[data-money]").forEach(function (input) {
        input.addEventListener("input", function () {
            var negative = input.value.trim().indexOf("-") === 0;
            var digits = toLatinDigits(input.value).replace(/[^\d]/g, "");

            if (digits === "") {
                input.value = negative ? "-" : "";
                return;
            }

            input.value = (negative ? "-" : "") + digits.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        });
    });

    /* ---------- نوع معامله و فیلدهای قیمت ---------- */

    document.querySelectorAll("[data-deal-toggle]").forEach(function (group) {
        var form = group.closest("form");
        if (!form) {
            return;
        }

        var update = function () {
            var selected = form.querySelector('input[name="deal_type"]:checked');
            var deal = selected ? selected.value : "sale";

            form.querySelectorAll("[data-price-group]").forEach(function (panel) {
                panel.hidden = panel.getAttribute("data-price-group") !== deal;
            });
        };

        group.addEventListener("change", update);
        update();
    });

    /* ---------- تب‌های صفحهٔ جزئیات ---------- */

    document.querySelectorAll('[role="tablist"]').forEach(function (tablist) {
        var tabs = Array.prototype.slice.call(tablist.querySelectorAll('[role="tab"][aria-controls]'));

        if (tabs.length === 0) {
            return;
        }

        var panelFor = function (tab) {
            return document.getElementById(tab.getAttribute("aria-controls"));
        };

        var select = function (tab, focus) {
            tabs.forEach(function (other) {
                var selected = other === tab;
                other.setAttribute("aria-selected", selected ? "true" : "false");
                other.tabIndex = selected ? 0 : -1;
                other.classList.toggle("is-active", selected);

                var panel = panelFor(other);
                if (panel) {
                    panel.hidden = !selected;
                }
            });

            if (focus) {
                tab.focus();
            }
        };

        tabs.forEach(function (tab) {
            tab.addEventListener("click", function () {
                select(tab, false);
            });

            tab.addEventListener("keydown", function (event) {
                var index = tabs.indexOf(tab);
                var target = null;

                if (event.key === "ArrowLeft") {
                    target = tabs[index + 1] || tabs[0];
                } else if (event.key === "ArrowRight") {
                    target = tabs[index - 1] || tabs[tabs.length - 1];
                } else if (event.key === "Home") {
                    target = tabs[0];
                } else if (event.key === "End") {
                    target = tabs[tabs.length - 1];
                }

                if (target) {
                    event.preventDefault();
                    select(target, true);
                }
            });
        });
    });

    /* ---------- پنجرهٔ تأیید ---------- */

    var dialog = document.querySelector("[data-confirm-dialog]");
    var pendingForm = null;

    if (dialog) {
        var text = dialog.querySelector("[data-confirm-text]");
        var accept = dialog.querySelector("[data-confirm-accept]");
        var cancel = dialog.querySelector("[data-confirm-cancel]");

        document.querySelectorAll("form[data-confirm]").forEach(function (form) {
            form.addEventListener("submit", function (event) {
                if (form.dataset.confirmed === "1") {
                    return;
                }

                event.preventDefault();
                pendingForm = form;

                if (text) {
                    text.textContent = form.getAttribute("data-confirm") || "این عملیات انجام شود؟";
                }

                if (typeof dialog.showModal === "function") {
                    dialog.showModal();
                } else if (window.confirm(form.getAttribute("data-confirm") || "این عملیات انجام شود؟")) {
                    form.dataset.confirmed = "1";
                    form.submit();
                }
            });
        });

        var close = function () {
            pendingForm = null;
            if (dialog.open) {
                dialog.close();
            }
        };

        if (cancel) {
            cancel.addEventListener("click", close);
        }

        dialog.addEventListener("click", function (event) {
            if (event.target === dialog) {
                close();
            }
        });

        dialog.addEventListener("close", function () {
            if (!dialog.open) {
                pendingForm = null;
            }
        });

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
    }

    /* ---------- حالت ارسال فرم ---------- */

    document.querySelectorAll("form[data-property-form]").forEach(function (form) {
        form.addEventListener("submit", function () {
            var submit = form.querySelector("[data-submit]");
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