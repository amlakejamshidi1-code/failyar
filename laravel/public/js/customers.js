/* ============================================================
   ماژول مشتریان — هشدار شمارهٔ تکراری و ادغام با مشتری موجود
   ============================================================ */
(function () {
    "use strict";

    /* ---------- فرم ادغام کامل (TASK-018) ---------- */
    var mergeForm = document.querySelector("[data-merge-form]");

    if (mergeForm) {
        var otherNames = mergeForm.querySelectorAll("[data-other-name]");

        var syncOtherName = function (name) {
            otherNames.forEach(function (el) {
                el.textContent = name;
            });
        };

        mergeForm.querySelectorAll("[data-candidate]").forEach(function (radio) {
            radio.addEventListener("change", function () {
                syncOtherName(radio.getAttribute("data-candidate-name") || "—");
            });

            if (radio.checked) {
                syncOtherName(radio.getAttribute("data-candidate-name") || "—");
            }
        });
    }

    /* ---------- پنجرهٔ تأیید فرم‌های merge ([data-confirm]) ---------- */
    var confirmDialog = document.querySelector("[data-confirm-dialog]");

    if (confirmDialog) {
        var confirmText = confirmDialog.querySelector("[data-confirm-text]");
        var confirmAccept = confirmDialog.querySelector("[data-confirm-accept]");
        var confirmCancel = confirmDialog.querySelector("[data-confirm-cancel]");
        var pendingForm = null;

        document.querySelectorAll("form[data-confirm]").forEach(function (form) {
            form.addEventListener("submit", function (event) {
                if (form.dataset.confirmed === "1") {
                    return;
                }

                event.preventDefault();
                pendingForm = form;

                if (confirmText) {
                    confirmText.textContent = form.getAttribute("data-confirm") || "";
                }

                if (typeof confirmDialog.showModal === "function") {
                    confirmDialog.showModal();
                } else if (window.confirm(form.getAttribute("data-confirm") || "")) {
                    form.dataset.confirmed = "1";
                    form.submit();
                }
            });
        });

        var closeConfirm = function () {
            pendingForm = null;

            if (confirmDialog.open) {
                confirmDialog.close();
            }
        };

        if (confirmCancel) {
            confirmCancel.addEventListener("click", closeConfirm);
        }

        if (confirmAccept) {
            confirmAccept.addEventListener("click", function () {
                if (!pendingForm) {
                    return;
                }

                var form = pendingForm;
                form.dataset.confirmed = "1";
                confirmDialog.close();
                form.submit();
            });
        }
    }

    var dialog = document.querySelector("[data-duplicate-dialog]");

    if (!dialog || typeof dialog.showModal !== "function") {
        return;
    }

    var formEl = dialog.closest("form");
    var phoneInput = formEl ? formEl.querySelector("#phone") : null;

    if (!formEl || !phoneInput) {
        return;
    }

    var checkUrl = dialog.getAttribute("data-check-url") || "/customers/check-phone";
    var skipCheck = false;
    var lastChecked = "";

    var nameEl = dialog.querySelector("[data-duplicate-name]");
    var subEl = dialog.querySelector("[data-duplicate-sub]");
    var initialEl = dialog.querySelector("[data-duplicate-initial]");
    var cardEl = dialog.querySelector("[data-duplicate-card]");
    var noteEl = dialog.querySelector("[data-duplicate-note]");
    var viewLink = dialog.querySelector("[data-duplicate-view]");
    var acceptBtn = dialog.querySelector("[data-duplicate-accept]");
    var dismissBtn = dialog.querySelector("[data-duplicate-dismiss]");
    var cancelBtn = dialog.querySelector("[data-duplicate-cancel]");
    var targetInput = dialog.querySelector("[data-duplicate-target]");

    function toggle(element, visible) {
        if (element) {
            element.hidden = !visible;
        }
    }

    var PERSIAN = "۰۱۲۳۴۵۶۷۸۹";
    var ARABIC = "٠١٢٣٤٥٦٧٨٩";

    function toLatinDigits(value) {
        return String(value).replace(/[۰-۹٠-٩]/g, function (character) {
            var index = PERSIAN.indexOf(character);
            return String(index === -1 ? ARABIC.indexOf(character) : index);
        });
    }

    function normalized(value) {
        return toLatinDigits(value).replace(/[^0-9]/g, "");
    }

    function close() {
        if (typeof dialog.close === "function") {
            dialog.close();
        }
    }

    phoneInput.addEventListener("input", function () {
        skipCheck = false;
        lastChecked = "";

        // شماره عوض شد: دیگر هدف ادغام معتبر نیست.
        if (targetInput) {
            targetInput.value = "";
        }
    });

    phoneInput.addEventListener("blur", function () {
        var phone = normalized(phoneInput.value);

        if (skipCheck || phone.length !== 11 || phone.charAt(0) !== "0") {
            return;
        }

        if (phone === lastChecked) {
            return;
        }

        lastChecked = phone;

        fetch(checkUrl + "?phone=" + encodeURIComponent(phone), {
            headers: { Accept: "application/json" },
            credentials: "same-origin"
        })
            .then(function (response) {
                return response.ok ? response.json() : null;
            })
            .then(function (payload) {
                if (!payload || !payload.customer) {
                    if (targetInput) {
                        targetInput.value = "";
                    }

                    return;
                }

                var customer = payload.customer;
                var canMerge = customer.can_merge === true;

                // هویت مشتری فقط وقتی نمایش داده می‌شود که کاربر مجاز به دیدنش باشد
                // (تصمیم ۱۰ و ۱۵). در غیر این صورت فقط پیام صادقانه می‌بینید.
                toggle(cardEl, Boolean(customer.name));
                toggle(viewLink, Boolean(customer.url));
                toggle(acceptBtn, canMerge);
                toggle(noteEl, Boolean(customer.archived) || !canMerge);

                if (customer.name && nameEl) {
                    nameEl.textContent = customer.name;
                    if (subEl) { subEl.textContent = [customer.type_label, customer.phone].filter(Boolean).join(" · "); }
                    if (initialEl) { initialEl.textContent = customer.name.trim().charAt(0); }
                }

                if (viewLink && customer.url) { viewLink.setAttribute("href", customer.url); }

                if (noteEl) {
                    if (customer.archived) {
                        noteEl.textContent = "این شماره برای مشتری آرشیوشده ثبت شده است. برای استفادهٔ دوباره از این شماره، مدیر آژانس باید آن مشتری را بازگرداند.";
                    } else if (!canMerge) {
                        noteEl.textContent = "این مشتری در دسترس شما نیست؛ برای ثبت این شماره با مدیر آژانس هماهنگ کنید.";
                    }
                }

                if (targetInput) {
                    targetInput.value = canMerge ? String(customer.id) : "";
                }

                dialog.showModal();
            })
            .catch(function () {
                /* بی‌صدا: این بررسی فقط راهنماست، اعتبارسنجی سرور حرف آخر را می‌زند */
            });
    });

    if (acceptBtn) {
        // نوع submit است؛ مقدار مخفی را تضمین می‌کنیم و می‌گذاریم فرم عادی ارسال شود.
        acceptBtn.addEventListener("click", function () {
            if (targetInput && !targetInput.value) {
                acceptBtn.disabled = true;
                return;
            }

            skipCheck = true;
            close();
        });
    }

    if (cancelBtn) {
        cancelBtn.addEventListener("click", function () {
            if (targetInput) {
                targetInput.value = "";
            }

            close();
        });
    }

    if (dismissBtn) {
        dismissBtn.addEventListener("click", function () {
            if (targetInput) {
                targetInput.value = "";
            }

            // بستن بدون ادغام: مقدار شماره دست نمی‌خورد؛ اعتبارسنجی سرور
            // همچنان ثبت تکراری را رد می‌کند.
            skipCheck = true;

            close();
            phoneInput.focus();
        });
    }

    dialog.addEventListener("cancel", function (event) {
        event.preventDefault();

        if (targetInput) {
            targetInput.value = "";
        }

        close();
    });

    // اگر با خطای اعتبارسنجی برگشتیم، هدف ادغام پاک می‌شود تا کاربر دوباره
    // شماره را وارد کند و پنجره با نام درست مشتری باز شود.
    if (targetInput) {
        targetInput.value = "";
    }
})();
