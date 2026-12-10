(function () {
    const selectButton = document.querySelector(".semigallia-member-select");
    const removeButton = document.querySelector(".semigallia-member-remove");
    const input = document.getElementById("semigallia-member-photo");
    const preview = document.getElementById("semigallia-member-preview");

    if (!selectButton || !input || !preview || !window.wp || !wp.media) {
        return;
    }

    let frame = null;

    selectButton.addEventListener("click", function (event) {
        event.preventDefault();
        if (!frame) {
            frame = wp.media({
                title: "Izvēlieties biedra fotogrāfiju",
                button: { text: "Izmantot šo fotogrāfiju" },
                library: { type: "image" },
                multiple: false
            });
            frame.on("select", function () {
                const attachment = frame.state().get("selection").first().toJSON();
                input.value = String(attachment.id);
                const size = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium : null;
                preview.src = size ? size.url : attachment.url;
                preview.hidden = false;
                if (removeButton) {
                    removeButton.hidden = false;
                }
            });
        }
        frame.open();
    });

    if (removeButton) {
        removeButton.addEventListener("click", function (event) {
            event.preventDefault();
            input.value = "0";
            preview.hidden = true;
            preview.removeAttribute("src");
            removeButton.hidden = true;
        });
    }
})();
