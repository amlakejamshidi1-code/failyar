/* ============================================================
   تصاویر ملک — آپلود موقت، ترتیب، حذف و نمایش تمام‌صفحه
   ============================================================ */
(function () {
    "use strict";

    var PERSIAN_DIGITS = "۰۱۲۳۴۵۶۷۸۹";

    function toPersian(value) {
        return String(value).replace(/\d/g, function (digit) {
            return PERSIAN_DIGITS.charAt(Number(digit));
        });
    }

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute("content") : "";
    }

    /* ---------- نمایش تصویر تمام‌صفحه ---------- */

    var dialog = document.querySelector("[data-image-dialog]");
    var gallery = document.querySelector("[data-gallery]");

    if (dialog && gallery) {
        var dataNode = dialog.querySelector("[data-image-dialog-data]");
        var images = [];

        try {
            images = JSON.parse(dataNode ? dataNode.textContent : "[]");
        } catch (error) {
            images = [];
        }

        var imageElement = dialog.querySelector("[data-image-dialog-img]");
        var meta = dialog.querySelector("[data-image-dialog-meta]");
        var current = 0;
        var lastTrigger = null;

        var render = function () {
            var image = images[current];

            if (!image || !imageElement) {
                return;
            }

            imageElement.src = image.url;
            imageElement.alt = image.alt;

            if (meta) {
                meta.textContent = toPersian(current + 1) + " از " + toPersian(images.length);
            }
        };

        var open = function (index, trigger) {
            if (images.length === 0 || typeof dialog.showModal !== "function") {
                return;
            }

            current = Math.max(0, Math.min(index, images.length - 1));
            lastTrigger = trigger || null;
            render();

            dialog.showModal();
        };

        gallery.querySelectorAll("[data-image-open]").forEach(function (tile) {
            tile.addEventListener("click", function () {
                open(Number(tile.getAttribute("data-image-open")) || 0, tile);
            });
        });

        var step = function (direction) {
            if (images.length === 0) {
                return;
            }

            current = (current + direction + images.length) % images.length;
            render();
        };

        var prev = dialog.querySelector("[data-image-dialog-prev]");
        var next = dialog.querySelector("[data-image-dialog-next]");
        var closeButton = dialog.querySelector("[data-image-dialog-close]");

        if (images.length <= 1) {
            if (prev) {
                prev.hidden = true;
            }

            if (next) {
                next.hidden = true;
            }
        }

        if (prev) {
            prev.addEventListener("click", function () {
                step(-1);
            });
        }

        if (next) {
            next.addEventListener("click", function () {
                step(1);
            });
        }

        if (closeButton) {
            closeButton.addEventListener("click", function () {
                dialog.close();
            });
        }

        dialog.addEventListener("click", function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });

        dialog.addEventListener("keydown", function (event) {
            if (event.key === "ArrowLeft") {
                event.preventDefault();
                step(1);
            } else if (event.key === "ArrowRight") {
                event.preventDefault();
                step(-1);
            }
        });

        dialog.addEventListener("close", function () {
            if (lastTrigger && typeof lastTrigger.focus === "function") {
                lastTrigger.focus();
            }
        });
    }

    /* ---------- بخش تصاویر فرم ---------- */

    var section = document.querySelector("[data-image-section]");

    if (!section) {
        return;
    }

    var form = section.closest("form");
    var list = section.querySelector("[data-image-list]");
    var addTile = section.querySelector("[data-image-add]");
    var input = section.querySelector("[data-image-input]");
    var counter = section.querySelector("[data-image-counter]");
    var errorBox = section.querySelector("[data-image-error]");
    var max = Number(section.getAttribute("data-max-images")) || 10;
    var uploadUrl = section.getAttribute("data-upload-url") || "";
    var busy = 0;

    if (!form || !list || !addTile || !input) {
        return;
    }

    var tiles = function () {
        return Array.prototype.slice.call(list.querySelectorAll(".image-tile"));
    };

    var showError = function (message) {
        if (!errorBox) {
            return;
        }

        if (message) {
            errorBox.textContent = message;
            errorBox.hidden = false;
        } else {
            errorBox.textContent = "";
            errorBox.hidden = true;
        }
    };

    var title = function () {
        var titleInput = form.querySelector("#title");
        return (titleInput && titleInput.value.trim()) || section.getAttribute("data-property-title") || "ملک";
    };

    var refresh = function () {
        var items = tiles();

        items.forEach(function (tile, index) {
            var image = tile.querySelector(".image-tile__img");
            if (image) {
                image.alt = title() + " — تصویر " + toPersian(index + 1);
            }

            var badge = tile.querySelector(".image-tile__badge");
            if (index === 0 && !badge) {
                badge = document.createElement("span");
                badge.className = "image-tile__badge";
                badge.textContent = "کاور";
                tile.appendChild(badge);
            } else if (index > 0 && badge) {
                badge.remove();
            }
        });

        if (counter) {
            counter.textContent = toPersian(items.length) + " از " + toPersian(max) + " تصویر";
        }

        addTile.hidden = items.length >= max || busy > 0;
        addTile.classList.toggle("is-busy", busy > 0);
    };

    var buildTile = function (data) {
        var tile = document.createElement("div");
        tile.className = "image-tile";
        tile.setAttribute("data-kind", "pending");
        tile.setAttribute("data-token", data.token);
        tile.setAttribute("data-delete-url", data.delete_url || "");

        var image = document.createElement("img");
        image.className = "image-tile__img";
        image.src = data.preview_url;
        image.alt = "تصویر تازه";
        image.loading = "lazy";
        tile.appendChild(image);

        var order = document.createElement("input");
        order.type = "hidden";
        order.name = "image_order[]";
        order.value = "pending-" + data.token;
        tile.appendChild(order);

        var actions = document.createElement("div");
        actions.className = "image-tile__actions";
        actions.appendChild(actionButton("prev", "‹", "انتقال این تصویر به قبل"));
        actions.appendChild(actionButton("next", "›", "انتقال این تصویر به بعد"));
        actions.appendChild(actionButton("remove", "×", "حذف این تصویر", true));
        tile.appendChild(actions);

        return tile;
    };

    var actionButton = function (action, label, ariaLabel, remove) {
        var button = document.createElement("button");
        button.type = "button";
        button.className = "image-tile__action" + (remove ? " image-tile__action--remove" : "");
        button.textContent = label;
        button.setAttribute("aria-label", ariaLabel);

        if (remove) {
            button.setAttribute("data-image-remove", "");
        } else {
            button.setAttribute("data-image-move", action);
        }

        return button;
    };

    var removeTile = function (tile) {
        if (tile.getAttribute("data-kind") === "existing") {
            var removed = document.createElement("input");
            removed.type = "hidden";
            removed.name = "removed_images[]";
            removed.value = tile.getAttribute("data-id");
            form.appendChild(removed);
            tile.remove();
            refresh();

            return Promise.resolve();
        }

        var url = tile.getAttribute("data-delete-url");

        if (!url) {
            tile.remove();
            refresh();

            return Promise.resolve();
        }

        return fetch(url, {
            method: "DELETE",
            headers: {
                "X-CSRF-TOKEN": csrfToken(),
                Accept: "application/json"
            }
        }).then(function (response) {
            if (!response.ok) {
                throw new Error("delete failed");
            }

            tile.remove();
            refresh();
        }).catch(function () {
            showError("حذف تصویر ناموفق بود؛ دوباره تلاش کنید.");
        });
    };

    list.addEventListener("click", function (event) {
        var move = event.target.closest("[data-image-move]");
        var remove = event.target.closest("[data-image-remove]");
        var tile = event.target.closest(".image-tile");

        if (!tile) {
            return;
        }

        if (remove) {
            event.preventDefault();
            showError("");

            if (tile.getAttribute("data-kind") === "existing"
                && !window.confirm("این تصویر از ملک حذف شود؟")) {
                return;
            }

            removeTile(tile);

            return;
        }

        if (!move) {
            return;
        }

        event.preventDefault();

        if (move.getAttribute("data-image-move") === "prev") {
            var previous = tile.previousElementSibling;
            if (previous && previous.classList.contains("image-tile")) {
                list.insertBefore(tile, previous);
            }
        } else {
            var following = tile.nextElementSibling;
            if (following && following.classList.contains("image-tile")) {
                list.insertBefore(following, tile);
            }
        }

        refresh();
    });

    var upload = function (file) {
        if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
            showError("فقط تصویر JPG، PNG یا WebP مجاز است.");
            return Promise.resolve();
        }

        if (file.size > 3 * 1024 * 1024) {
            showError("حجم هر تصویر نباید بیشتر از ۳ مگابایت باشد.");
            return Promise.resolve();
        }

        if (tiles().length >= max) {
            showError("حداکثر " + toPersian(max) + " تصویر برای هر ملک مجاز است.");
            return Promise.resolve();
        }

        busy++;
        refresh();
        showError("");

        var body = new FormData();
        body.append("image", file);

        return fetch(uploadUrl, {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": csrfToken(),
                Accept: "application/json"
            },
            body: body
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (payload) {
                if (!response.ok) {
                    throw new Error(payload.message || "بارگذاری تصویر ناموفق بود.");
                }

                list.insertBefore(buildTile(payload), addTile);
            });
        }).catch(function (error) {
            showError(error.message || "بارگذاری تصویر ناموفق بود؛ دوباره تلاش کنید.");
        }).then(function () {
            busy--;
            refresh();
        });
    };

    input.addEventListener("change", function () {
        var files = Array.prototype.slice.call(input.files || []);
        input.value = "";

        files.reduce(function (chain, file) {
            return chain.then(function () {
                return upload(file);
            });
        }, Promise.resolve());
    });

    form.addEventListener("submit", function (event) {
        if (busy > 0) {
            event.preventDefault();
            showError("بارگذاری تصاویر هنوز تمام نشده است؛ چند لحظه صبر کنید.");
        }
    });

    refresh();
})();
