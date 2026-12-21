/* ============================================================
   مرتب‌سازی کشیدنی فهرست‌های تنظیمات (بدون وابستگی خارجی)

   فقط دستهٔ کنار ردیف کشیده می‌شود (data-sort-handle) و ردیف‌ها هدف
   رهاکردن‌اند. پس از رهاکردن، ترتیب با ids[] به سرور می‌رود؛ اگر سرور
   نپذیرد صفحه بازخوانی می‌شود تا ترتیب ثبت‌شده برگردد.
   دکمه‌های بالا/پایین برای بدون جاوااسکریپت و صفحه‌کلید سر جای خود هستند.
   ============================================================ */
(function () {
    "use strict";

    var tokenMeta = document.querySelector('meta[name="csrf-token"]');

    document.querySelectorAll("[data-sortable]").forEach(function (list) {
        var endpoint = list.getAttribute("data-sort-endpoint");

        if (!endpoint) {
            return;
        }

        var hint = document.querySelector("[data-sort-hint]");
        var dragged = null;
        var savedOrder = null;

        var rows = function () {
            return Array.prototype.slice.call(list.querySelectorAll("[data-sort-id]"));
        };

        var orderOf = function (items) {
            return items.map(function (row) {
                return row.getAttribute("data-sort-id");
            });
        };

        savedOrder = orderOf(rows());

        if (hint) {
            hint.hidden = false;
        }

        var clearState = function () {
            rows().forEach(function (row) {
                row.classList.remove("is-dragging");
            });
            dragged = null;
        };

        var persist = function () {
            var ids = orderOf(rows());

            if (ids.join(",") === savedOrder.join(",")) {
                return;
            }

            var body = new URLSearchParams();
            ids.forEach(function (id) {
                body.append("ids[]", id);
            });

            list.classList.add("is-saving");

            fetch(endpoint, {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": tokenMeta ? tokenMeta.getAttribute("content") : ""
                },
                body: body.toString()
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error("sort request failed");
                    }

                    savedOrder = ids;
                    list.classList.remove("is-saving");
                })
                .catch(function () {
                    /* ترتیب سرور مرجع است؛ بازخوانی آن را برمی‌گرداند. */
                    window.location.reload();
                });
        };

        list.addEventListener("dragstart", function (event) {
            var handle = event.target.closest("[data-sort-handle]");
            var row = handle ? handle.closest("[data-sort-id]") : null;

            if (!row) {
                event.preventDefault();
                return;
            }

            dragged = row;
            row.classList.add("is-dragging");

            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = "move";

                try {
                    event.dataTransfer.setData("text/plain", row.getAttribute("data-sort-id"));
                } catch (error) {
                    /* بعضی مرورگرها setData را محدود می‌کنند؛ لازم نیست. */
                }
            }
        });

        list.addEventListener("dragover", function (event) {
            if (!dragged) {
                return;
            }

            event.preventDefault();

            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = "move";
            }

            var over = event.target.closest("[data-sort-id]");

            if (!over || over === dragged || over.parentNode !== list) {
                return;
            }

            var box = over.getBoundingClientRect();
            var after = event.clientY > box.top + box.height / 2;

            list.insertBefore(dragged, after ? over.nextSibling : over);
        });

        list.addEventListener("drop", function (event) {
            if (dragged) {
                event.preventDefault();
            }
        });

        list.addEventListener("dragend", function () {
            if (!dragged) {
                return;
            }

            clearState();
            persist();
        });
    });
})();
