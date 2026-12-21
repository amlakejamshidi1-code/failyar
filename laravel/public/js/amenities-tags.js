/* ============================================================
   امکانات و برچسب‌ها — ورودی برچسب با پیشنهاد و فهرست محبوب‌سازی
   (بدون وابستگی خارجی؛ جای <datalist> گرفت)
   ============================================================ */
(function () {
    "use strict";

    var ZWNJ = /\u200c/g;

    function normalize(value) {
        return String(value || "").replace(ZWNJ, "").trim().toLowerCase();
    }

    function escapeHtml(value) {
        var div = document.createElement("div");
        div.textContent = value;
        return div.innerHTML;
    }

    document.querySelectorAll("[data-tag-field]").forEach(function (field) {
        var input = field.querySelector("[data-tag-input]");
        var selected = field.querySelector("[data-tag-selected]");
        var dataEl = field.querySelector("[data-tag-data]");
        var limitEl = field.querySelector("[data-tag-limit]");
        var optionsEl = field.querySelector("[data-tag-options]");
        var max = parseInt(field.getAttribute("data-tag-max") || "10", 10);
        var activeId = null;

        var items = [];

        try {
            items = JSON.parse(dataEl.textContent || "[]");
            if (!Array.isArray(items)) {
                items = [];
            }
        } catch (error) {
            items = [];
        }

        var byId = {};
        var byName = {};

        items.forEach(function (item) {
            byId[String(item.id)] = item;
            var name = normalize(item.name);
            if (name !== "") {
                byName[name] = item;
            }
        });

        var selectedIds = {};

        var syncSelectedIds = function () {
            selectedIds = {};
            selected.querySelectorAll("[data-tag-hidden]").forEach(function (hidden) {
                selectedIds[hidden.value] = true;
            });
        };

        syncSelectedIds();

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

            if (full) {
                closeOptions();
            }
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
            syncSelectedIds();
            updateLimit();
        };

        var removeChip = function (chip) {
            chip.remove();
            syncSelectedIds();
            updateLimit();
        };

        var closeOptions = function () {
            activeId = null;
            optionsEl.innerHTML = "";
            optionsEl.hidden = true;
            input.setAttribute("aria-expanded", "false");
            input.removeAttribute("aria-activedescendant");
        };

        var renderOptions = function (term) {
            var filter = normalize(term);
            var options = [];

            items.forEach(function (item) {
                var id = String(item.id);
                if (selectedIds[id]) {
                    return;
                }

                if (filter !== "" && normalize(item.name).indexOf(filter) === -1) {
                    return;
                }

                options.push(item);
            });

            if (options.length === 0) {
                closeOptions();
                return;
            }

            optionsEl.innerHTML = options.map(function (item) {
                var id = String(item.id);
                var active = activeId === id ? " aria-selected=\"true\"" : "";
                return "<li role=\"option\" id=\"tag-option-" + id + "\" data-tag-option=\"" + id + "\"" + active + ">" + escapeHtml(item.name) + "</li>";
            }).join("");

            optionsEl.hidden = false;
            input.setAttribute("aria-expanded", "true");
            input.setAttribute("aria-activedescendant", activeId ? "tag-option-" + activeId : "");
        };

        var setActive = function (id) {
            activeId = id;
            optionsEl.querySelectorAll("[role=option]").forEach(function (option) {
                option.setAttribute("aria-selected", String(option.getAttribute("data-tag-option") === id));
            });
            input.setAttribute("aria-activedescendant", activeId ? "tag-option-" + activeId : "");
        };

        var optionAt = function (offset) {
            var list = Array.prototype.slice.call(optionsEl.querySelectorAll("[role=option]"));

            if (!list.length) {
                return null;
            }

            var index = activeId ? list.findIndex(function (option) {
                return option.getAttribute("data-tag-option") === activeId;
            }) : -1;

            var next = (index + offset + list.length) % list.length;

            return list[next].getAttribute("data-tag-option");
        };

        var addOption = function (id) {
            var tag = byId[id];

            if (!tag || has(tag.id)) {
                return;
            }

            add(tag);
            closeOptions();
            input.value = "";
            input.focus();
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
                return normalize(item.name).indexOf(term) !== -1;
            });

            return matches.length === 1 ? matches[0] : null;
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

            closeOptions();
        };

        var flagInvalid = function () {
            input.classList.add("is-invalid");
            window.setTimeout(function () {
                input.classList.remove("is-invalid");
            }, 1200);
        };

        var closeOnOutside = function (event) {
            if (!field.contains(event.target)) {
                closeOptions();
            }
        };

        document.addEventListener("click", closeOnOutside);

        input.addEventListener("input", function () {
            if (count() >= max) {
                return;
            }

            renderOptions(input.value);
        });

        input.addEventListener("change", function () {
            var exact = byName[normalize(input.value)];

            if (exact) {
                input.value = "";
                add(exact);
            }

            closeOptions();
        });

        input.addEventListener("keydown", function (event) {
            if (event.key === "Enter") {
                if (activeId !== null) {
                    event.preventDefault();
                    addOption(activeId);
                    return;
                }

                event.preventDefault();
                commit();
                return;
            }

            if (event.key === "," || event.key === "،") {
                event.preventDefault();
                commit();
                return;
            }

            if (event.key === "Escape") {
                closeOptions();
                return;
            }

            if (event.key === "ArrowDown" || event.key === "ArrowUp") {
                event.preventDefault();

                if (count() >= max) {
                    return;
                }

                renderOptions(input.value);

                var nextId = optionAt(event.key === "ArrowDown" ? 1 : -1);

                if (nextId !== null) {
                    setActive(nextId);
                }

                return;
            }

            if (event.key === "Backspace" && input.value === "") {
                var chips = selected.querySelectorAll("[data-tag-chip]");

                if (chips.length > 0) {
                    removeChip(chips[chips.length - 1]);
                }
            }
        });

        input.addEventListener("blur", function () {
            window.setTimeout(closeOptions, 120);
        });

        optionsEl.addEventListener("mousedown", function (event) {
            var option = event.target.closest("[role=option]");

            if (option) {
                event.preventDefault();
                addOption(option.getAttribute("data-tag-option"));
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
