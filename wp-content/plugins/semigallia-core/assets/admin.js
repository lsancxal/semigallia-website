(function () {
    const selectButton = document.querySelector(".semigallia-media-select");
    const removeButton = document.querySelector(".semigallia-media-remove");
    const input = document.getElementById("semigallia-hero-image");
    const preview = document.getElementById("semigallia-hero-preview");
    const focalX = document.getElementById("semigallia-focal-x");
    const focalY = document.getElementById("semigallia-focal-y");

    if (!selectButton || !input || !preview || !window.wp || !wp.media) {
        return;
    }

    let frame = null;

    function paintFocalPoint() {
        const x = focalX ? focalX.value : "50";
        const y = focalY ? focalY.value : "50";
        preview.style.objectPosition = x + "% " + y + "%";
        const xLabel = document.getElementById("semigallia-focal-x-label");
        const yLabel = document.getElementById("semigallia-focal-y-label");
        if (xLabel) {
            xLabel.textContent = x;
        }
        if (yLabel) {
            yLabel.textContent = y;
        }
    }

    selectButton.addEventListener("click", function (event) {
        event.preventDefault();
        if (!frame) {
            frame = wp.media({
                title: "Izvēlieties titulbildi",
                button: { text: "Izmantot šo attēlu" },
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
                paintFocalPoint();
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

    if (focalX) {
        focalX.addEventListener("input", paintFocalPoint);
    }
    if (focalY) {
        focalY.addEventListener("input", paintFocalPoint);
    }
})();

(function () {
    const selectButton = document.querySelector(".semigallia-contact-select");
    const removeButton = document.querySelector(".semigallia-contact-remove");
    const input = document.getElementById("semigallia-contact-image");
    const preview = document.getElementById("semigallia-contact-preview");

    if (!selectButton || !input || !preview || !window.wp || !wp.media) {
        return;
    }

    let frame = null;

    selectButton.addEventListener("click", function (event) {
        event.preventDefault();
        if (!frame) {
            frame = wp.media({
                title: "Izvēlieties kontaktu fotogrāfiju",
                button: { text: "Izmantot šo attēlu" },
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

(function () {
    const selectButton = document.querySelector(".semigallia-seo-select");
    const removeButton = document.querySelector(".semigallia-seo-remove");
    const input = document.getElementById("semigallia-seo-image");
    const preview = document.getElementById("semigallia-seo-preview");

    if (!selectButton || !input || !preview || !window.wp || !wp.media) {
        return;
    }

    let frame = null;

    selectButton.addEventListener("click", function (event) {
        event.preventDefault();
        if (!frame) {
            frame = wp.media({
                title: "Izvēlieties sociālo tīklu attēlu",
                button: { text: "Izmantot šo attēlu" },
                library: { type: "image" },
                multiple: false
            });
            frame.on("select", function () {
                const attachment = frame.state().get("selection").first().toJSON();
                input.value = String(attachment.id);
                const size = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium : null;
                preview.src = size ? size.url : attachment.url;
                preview.hidden = false;
                selectButton.textContent = "Nomainīt attēlu";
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
            selectButton.textContent = "Izvēlēties attēlu";
        });
    }
})();

(function () {
    document.querySelectorAll("[data-semigallia-count]").forEach(function (field) {
        const output = document.getElementById(field.getAttribute("data-semigallia-count"));
        if (!output) {
            return;
        }
        const update = function () {
            output.textContent = String(Array.from(field.value).length);
        };
        field.addEventListener("input", update);
        update();
    });
})();
