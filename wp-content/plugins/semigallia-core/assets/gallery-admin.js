(function () {
    const root = document.querySelector("[data-semigallia-album]");
    if (!root) {
        return;
    }

    const titleInput = document.getElementById("semigallia-album-title-lv");
    const yearInput = document.getElementById("semigallia-album-year");
    const slugInput = root.querySelector("[data-semigallia-album-slug]");
    let slugCustom = root.dataset.slugCustom === "1";
    const slugPublished = root.dataset.slugPublished === "1";

    function generatedSlug() {
        const title = titleInput ? titleInput.value : "";
        const year = yearInput ? yearInput.value : "";
        const base = title
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, "");
        const yearPart = /^\d{4}$/.test(year) ? year : "";
        return base + yearPart;
    }

    function syncSuggestedSlug() {
        if (!slugInput || slugPublished || slugCustom) {
            return;
        }
        slugInput.value = generatedSlug();
    }

    if (slugInput) {
        slugInput.addEventListener("input", function () {
            const generated = generatedSlug();
            slugCustom = slugInput.value !== "" && slugInput.value !== generated;
            root.dataset.slugCustom = slugCustom ? "1" : "0";
        });
    }
    if (titleInput) {
        titleInput.addEventListener("input", syncSuggestedSlug);
    }
    if (yearInput) {
        yearInput.addEventListener("input", syncSuggestedSlug);
    }
    syncSuggestedSlug();

    if (!window.wp || !wp.media) {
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

    function writeIds(ids) {
        input.value = ids.join(",");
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
