(function () {
    const root = document.querySelector("[data-semigallia-album]");
    if (!root) {
        return;
    }

    const input = root.querySelector("[data-semigallia-album-photos]");
    const list = root.querySelector("[data-semigallia-album-list]");
    const addButton = root.querySelector("[data-semigallia-album-add]");
    if (!input || !list || !addButton) {
        return;
    }

    let frame = null;
    let dragged = null;

    function currentIds() {
        return String(input.value || "")
            .split(",")
            .map(function (value) {
                return parseInt(value, 10);
            })
            .filter(function (value) {
                return value > 0;
            });
    }

    const device = root.querySelector("[data-banner-device]");
    if (device) {
        const panels = root.querySelectorAll("[data-crop]");
        const base = root.querySelector('[data-crop="desktop"]');
        const cover = root.querySelector('[data-banner-source="cover"]');
        const banner = root.querySelector('[data-banner-source="banner"]');
        const field = name => root.querySelector("#semigallia-album-" + name).value.trim();

        function refreshPreview() {
            const src = (banner.hidden ? cover : banner).getAttribute("src");
            const count = currentIds().length;
            const meta = [field("year") && field("year") + ". gads", "Foto skaits: " + count];
            for (const panel of panels) {
                panel.hidden = panel.dataset.crop !== device.value;
                if (panel.hidden) continue;
                const override = panel.querySelector("[data-override]");
                const fields = panel.querySelector("fieldset");
                fields.disabled = Boolean(override && !override.checked);
                if (fields.disabled) {
                    const originals = base.querySelectorAll("fieldset input, fieldset select");
                    fields.querySelectorAll("input, select").forEach((control, index) => {
                        control.value = originals[index].value;
                    });
                }
                panel.querySelectorAll("img").forEach(image => {
                    if (!src) image.removeAttribute("src");
                    else if (image.getAttribute("src") !== src) image.src = src;
                });
                panel.querySelector("[data-title]").textContent = field("title-lv");
                panel.querySelector("[data-description]").textContent = field("description-lv");
                panel.querySelector("[data-meta]").textContent = meta.filter(Boolean).join("  •  ");
                panel.querySelector("[data-credit]").textContent = field("photographer") ? "Foto: " + field("photographer") : "";
                panel.semigalliaPaintFocal();
            }
        }

        root.addEventListener("semigallia:media", refreshPreview);
        root.addEventListener("input", event => {
            if (event.target.matches('[id^="semigallia-album-"]')) refreshPreview();
        });
        root.addEventListener("change", event => {
            if (event.target.matches("[data-banner-device], [data-override]")) refreshPreview();
        });
        root.addEventListener("invalid", event => {
            const panel = event.target.closest("[data-crop]");
            if (panel && panel.hidden) {
                device.value = panel.dataset.crop;
                refreshPreview();
            }
        }, true);
        refreshPreview();
    }

    function writeIds(ids) {
        input.value = ids.join(",");
        input.dispatchEvent(new Event("input", { bubbles: true }));
    }

    function thumbnailUrl(attachment) {
        if (attachment.sizes && attachment.sizes.thumbnail && attachment.sizes.thumbnail.url) {
            return attachment.sizes.thumbnail.url;
        }
        return attachment.url || "";
    }

    function photoItem(attachment) {
        const item = document.createElement("li");
        item.className = "semigallia-album-photo";
        item.setAttribute("data-id", String(attachment.id));
        item.draggable = true;

        const url = thumbnailUrl(attachment);
        if (url) {
            const image = document.createElement("img");
            image.src = url;
            image.alt = attachment.alt || "";
            item.appendChild(image);
        }

        const altWrap = document.createElement("p");
        const altLabel = document.createElement("label");
        const altId = "semigallia-album-photo-alt-" + String(attachment.id);
        altLabel.setAttribute("for", altId);
        altLabel.textContent = "Alternatīvais teksts";
        const altInput = document.createElement("input");
        altInput.type = "text";
        altInput.className = "widefat";
        altInput.id = altId;
        altInput.name = "semigallia_album_photo_alt[" + String(attachment.id) + "]";
        altInput.value = attachment.alt || "";
        altInput.setAttribute("data-semigallia-album-alt", "");
        altWrap.appendChild(altLabel);
        altWrap.appendChild(document.createElement("br"));
        altWrap.appendChild(altInput);
        item.appendChild(altWrap);

        const actions = document.createElement("span");
        actions.className = "semigallia-album-photo__actions";
        [
            ["data-semigallia-album-up", "Uz augšu"],
            ["data-semigallia-album-down", "Uz leju"],
            ["data-semigallia-album-remove", "Noņemt"]
        ].forEach(function (pair) {
            const button = document.createElement("button");
            button.type = "button";
            button.className = "button";
            button.setAttribute(pair[0], "");
            button.textContent = pair[1];
            actions.appendChild(button);
        });
        item.appendChild(actions);

        return item;
    }

    function syncFromList() {
        const ids = [];
        list.querySelectorAll("[data-id]").forEach(function (item) {
            const id = parseInt(item.getAttribute("data-id"), 10);
            if (id > 0 && ids.indexOf(id) === -1) {
                ids.push(id);
            }
        });
        writeIds(ids);
    }

    addButton.addEventListener("click", function (event) {
        event.preventDefault();
        if (!window.wp || !wp.media) {
            return;
        }
        if (!frame) {
            frame = wp.media({
                title: "Izvēlieties albuma fotogrāfijas",
                button: { text: "Pievienot albumam" },
                library: { type: "image" },
                multiple: true
            });
            frame.on("select", function () {
                const ids = currentIds();
                frame.state().get("selection").each(function (model) {
                    const attachment = model.toJSON();
                    if (!attachment.id || ids.indexOf(attachment.id) !== -1) {
                        return;
                    }
                    ids.push(attachment.id);
                    list.appendChild(photoItem(attachment));
                });
                writeIds(ids);
            });
        }
        frame.open();
    });

    list.addEventListener("click", function (event) {
        const button = event.target.closest("button");
        if (!button) {
            return;
        }
        const item = button.closest("[data-id]");
        if (!item) {
            return;
        }
        event.preventDefault();

        if (button.hasAttribute("data-semigallia-album-remove")) {
            item.remove();
            syncFromList();
            return;
        }

        if (button.hasAttribute("data-semigallia-album-up") && item.previousElementSibling) {
            list.insertBefore(item, item.previousElementSibling);
            syncFromList();
            return;
        }

        if (button.hasAttribute("data-semigallia-album-down") && item.nextElementSibling) {
            list.insertBefore(item.nextElementSibling, item);
            syncFromList();
        }
    });

    list.addEventListener("dragstart", function (event) {
        const item = event.target.closest("[data-id]");
        if (!item || event.target.closest("input, button, label")) {
            event.preventDefault();
            return;
        }
        dragged = item;
        item.classList.add("is-dragging");
        if (event.dataTransfer) {
            event.dataTransfer.effectAllowed = "move";
            event.dataTransfer.setData("text/plain", item.getAttribute("data-id") || "");
        }
    });

    list.addEventListener("dragend", function () {
        if (dragged) {
            dragged.classList.remove("is-dragging");
        }
        dragged = null;
        list.querySelectorAll(".is-drop-target").forEach(function (item) {
            item.classList.remove("is-drop-target");
        });
        syncFromList();
    });

    list.addEventListener("dragover", function (event) {
        if (!dragged) {
            return;
        }
        event.preventDefault();
        const target = event.target.closest("[data-id]");
        list.querySelectorAll(".is-drop-target").forEach(function (item) {
            item.classList.remove("is-drop-target");
        });
        if (!target || target === dragged) {
            return;
        }
        target.classList.add("is-drop-target");
        const rect = target.getBoundingClientRect();
        const before = event.clientY < rect.top + rect.height / 2;
        list.insertBefore(dragged, before ? target : target.nextElementSibling);
    });

    list.addEventListener("drop", function (event) {
        event.preventDefault();
        syncFromList();
    });
}());
