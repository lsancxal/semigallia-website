(function () {
    document.addEventListener("click", function (event) {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }
        const dismiss = target.closest("[data-semigallia-notice-dismiss]");
        if (!dismiss) {
            return;
        }
        const notice = dismiss.closest(".semigallia-admin-notice");
        if (notice) {
            notice.hidden = true;
        }
    });
})();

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

        function previewSource(attachment) {
            const preferred = picker.getAttribute("data-semigallia-media-preview-size") || "";
            if (!preferred) {
                const size = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium : null;
                return size ? size.url : attachment.url;
            }

            const sizes = attachment.sizes || {};
            const full = sizes.full || {
                url: attachment.url,
                width: attachment.width,
                height: attachment.height
            };
            const names = [preferred, "semigallia-sponsor-320", "semigallia-sponsor-240", "semigallia-sponsor-160", "medium", "large", "full"];
            for (let i = 0; i < names.length; i += 1) {
                const size = names[i] === "full" ? full : sizes[names[i]];
                if (!size || !size.url) {
                    continue;
                }
                if (full.width && full.height && size.width && size.height) {
                    const fullRatio = full.width / full.height;
                    const sizeRatio = size.width / size.height;
                    if (Math.abs(fullRatio - sizeRatio) > 0.03) {
                        continue;
                    }
                }
                return size.url;
            }

            return attachment.url;
        }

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
                    preview.src = previewSource(attachment);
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
