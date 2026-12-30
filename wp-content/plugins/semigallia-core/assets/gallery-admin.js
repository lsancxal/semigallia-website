(function () {
    const root = document.querySelector("[data-semigallia-album]");
    if (!root || !window.wp || !wp.media) {
        return;
    }

    const input = root.querySelector("[data-semigallia-album-photos]");
    const list = root.querySelector("[data-semigallia-album-list]");
    const addButton = root.querySelector("[data-semigallia-album-add]");
    if (!input || !list || !addButton) {
        return;
    }

    let frame = null;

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

        const url = thumbnailUrl(attachment);
        if (url) {
            const image = document.createElement("img");
            image.src = url;
            image.alt = attachment.alt || "";
            item.appendChild(image);
        }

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
}());
