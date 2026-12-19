(function () {
    document.querySelectorAll("[data-semigallia-media]").forEach(function (picker) {
        const selectButton = picker.querySelector("[data-semigallia-media-select]");
        const removeButton = picker.querySelector("[data-semigallia-media-remove]");
        const input = picker.querySelector("[data-semigallia-media-input]");
        const preview = picker.querySelector("[data-semigallia-media-preview]");
        const focalX = picker.querySelector("[data-semigallia-focal-x]");
        const focalY = picker.querySelector("[data-semigallia-focal-y]");

        if (!selectButton || !input || !preview || !window.wp || !wp.media) {
            return;
        }

        let frame = null;

        function paintFocalPoint() {
            if (!focalX || !focalY) {
                return;
            }
            preview.style.objectPosition = focalX.value + "% " + focalY.value + "%";
            const xLabel = picker.querySelector("[data-semigallia-focal-x-label]");
            const yLabel = picker.querySelector("[data-semigallia-focal-y-label]");
            if (xLabel) {
                xLabel.textContent = focalX.value;
            }
            if (yLabel) {
                yLabel.textContent = focalY.value;
            }
        }

        selectButton.addEventListener("click", function (event) {
            event.preventDefault();
            if (!frame) {
                frame = wp.media({
                    title: picker.getAttribute("data-semigallia-media-title") || "Izvēlieties attēlu",
                    button: { text: picker.getAttribute("data-semigallia-media-button") || "Izmantot šo attēlu" },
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
                    if (picker.getAttribute("data-semigallia-media-select-label")) {
                        selectButton.textContent = picker.getAttribute("data-semigallia-media-select-label");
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
                if (picker.getAttribute("data-semigallia-media-empty-label")) {
                    selectButton.textContent = picker.getAttribute("data-semigallia-media-empty-label");
                }
            });
        }

        if (focalX) {
            focalX.addEventListener("input", paintFocalPoint);
        }
        if (focalY) {
            focalY.addEventListener("input", paintFocalPoint);
        }
    });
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
