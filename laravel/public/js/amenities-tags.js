/* ============================================================
   امکانات و برچسب‌ها — ورودی برچسب با پیشنهاد (بدون وابستگی)
   ============================================================ */
(function () {
    "use strict";

    var ZWNJ = /\u200c/g;

    function normalize(value) {
        return String(value || "").replace(ZWNJ, "").trim().toLowerCase();
    }

    document.querySelectorAll("[data-tag-field]").forEach(function (field) {
        var input = field.querySelector("[data-tag-input]");
        var selected = field.querySelector("[data-tag-selected]");
        var dataEl = field.querySelector("[data-tag-data]");
        var limitEl = field.querySelector("[data-tag-limit]");
        var max = parseInt(field.getAttribute("data-tag-max") || "10", 10);

        if (!input || !selected || !dataEl) {
            return;
        }

        var items = [];

        try {
            items = JSON.parse(dataEl.textContent || "[]");
            if (!Array.isArray(items)) {
                items = [];
            }
        } catch (error) {
            items = [];
        }

        var byName = {};
        var byId = {};

        items.forEach(function (item) {
            var name = normalize(item.name);
            if (name !== "") {
                byName[name] = item;
            }
            byId[String(item.id)] = item;
        });

        var count = function () {
            return selected.querySelectorAll("[data-tag-hidden]").length;
        };

        var has = function (id) {
            return selected.querySelector('[data-tag-chip="' + id + '"]') !== null;
        };

        var updateLimit = function () {
            var full = count() >= max;

            if (limitEl) {
                limitEl.hidden = !full;
            }

            input.disabled = full;
        };

        var add = function (tag) {
            if (!tag || has(tag.id) || count() >= max) {
                updateLimit();
                return;
            }

            var chip = document.createElement("span");
            chip.className = "tag-chip";
            chip.setAttribute("data-tag-chip", String(tag.id));
            chip.appendChild(document.createTextNode(tag.name));

            var remove = document.createElement("button");
            remove.type = "button";
            remove.className = "tag-chip__remove";
            remove.setAttribute("data-tag-remove", "");
            remove.setAttribute("aria-label", "حذف برچسب " + tag.name);
            remove.textContent = "×";
            chip.appendChild(remove);

            var hidden = document.createElement("input");
            hidden.type = "hidden";
            hidden.name = "tags[]";
            hidden.value = String(tag.id);
            hidden.setAttribute("data-tag-hidden", "");
            chip.appendChild(hidden);

            selected.appendChild(chip);
            updateLimit();
        };

        var removeChip = function (chip) {
            chip.remove();
            updateLimit();
        };

        var resolve = function (text) {
            var term = normalize(text);

            if (term === "") {
                return null;
            }

            if (byName[term]) {
                return byName[term];
            }

            var matches = items.filter(function (item) {
                return normalize(item.name).indexOf(term) === 0;
            });

            return matches.length === 1 ? matches[0] : null;
        };

        var flagInvalid = function () {
            input.classList.add("is-invalid");
            window.setTimeout(function () {
                input.classList.remove("is-invalid");
            }, 1200);
        };

        var commit = function () {
            var value = input.value;

            if (normalize(value) === "") {
                input.value = "";
                return;
            }

            var tag = resolve(value);
            input.value = "";

            if (tag) {
                add(tag);
            } else {
                flagInvalid();
            }
        };

        input.addEventListener("keydown", function (event) {
            if (event.key === "Enter" || event.key === "," || event.key === "،") {
                event.preventDefault();
                commit();
                return;
            }

            if (event.key === "Backspace" && input.value === "") {
                var chips = selected.querySelectorAll("[data-tag-chip]");

                if (chips.length > 0) {
                    removeChip(chips[chips.length - 1]);
                }
            }
        });

        input.addEventListener("change", function () {
            var exact = byName[normalize(input.value)];

            if (exact) {
                input.value = "";
                add(exact);
            }
        });

        selected.addEventListener("click", function (event) {
            var button = event.target.closest("[data-tag-remove]");

            if (!button) {
                return;
            }

            var chip = button.closest("[data-tag-chip]");

            if (chip) {
                removeChip(chip);
            }
        });

        updateLimit();
    });
})();
