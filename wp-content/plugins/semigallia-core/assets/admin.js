(function () {
    if (typeof document === "undefined") {
        return;
    }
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

(function (root) {
    const FOCAL_MESSAGES = {
        empty: "Ievadiet skaitli no 0 līdz 100.",
        invalid: "Ievadiet veselu skaitli.",
        range: "Vērtībai jābūt no 0 līdz 100."
    };
    const ZOOM_MESSAGES = {
        empty: "Ievadiet skaitli no 100 līdz 300.",
        invalid: "Ievadiet veselu skaitli.",
        range: "Vērtībai jābūt no 100 līdz 300."
    };

    function parseBoundedInput(raw, min, max) {
        const text = String(raw == null ? "" : raw).trim();
        if (text === "") {
            return { ok: false, reason: "empty", value: null };
        }
        if (!/^-?\d+$/.test(text)) {
            return { ok: false, reason: "invalid", value: null };
        }
        const value = Number(text);
        if (value < min || value > max) {
            return { ok: false, reason: "range", value: value };
        }
        return { ok: true, reason: "", value: value };
    }

    function parseFocalInput(raw) {
        return parseBoundedInput(raw, 0, 100);
    }

    function parseZoomInput(raw) {
        return parseBoundedInput(raw, 100, 300);
    }

    function focalMessage(reason) {
        return FOCAL_MESSAGES[reason] || FOCAL_MESSAGES.invalid;
    }

    function zoomMessage(reason) {
        return ZOOM_MESSAGES[reason] || ZOOM_MESSAGES.invalid;
    }

    function coverCropAxes(imageRatio, frameRatio) {
        const image = Number(imageRatio);
        const frame = Number(frameRatio);
        if (!isFinite(image) || !isFinite(frame) || image <= 0 || frame <= 0) {
            return { horizontal: false, vertical: false };
        }
        return {
            horizontal: image > frame,
            vertical: image < frame
        };
    }

    root.semigalliaFocalPoint = {
        parseFocalInput: parseFocalInput,
        parseZoomInput: parseZoomInput,
        focalMessage: focalMessage,
        zoomMessage: zoomMessage,
        coverCropAxes: coverCropAxes
    };

    if (typeof document === "undefined") {
        return;
    }

    function paintPreview(preview, x, y) {
        if (!preview) {
            return;
        }
        preview.style.objectPosition = String(x) + "% " + String(y) + "%";
    }

    function setFieldError(input, errorNode, reason, messageFor) {
        if (!input) {
            return;
        }
        if (!reason) {
            input.removeAttribute("aria-invalid");
            if (errorNode) {
                errorNode.hidden = true;
                errorNode.textContent = "";
            }
            return;
        }
        input.setAttribute("aria-invalid", "true");
        if (errorNode) {
            errorNode.hidden = false;
            errorNode.textContent = messageFor(reason);
        }
    }

    function currentFocalValue(slider, input, fallback) {
        if (input) {
            const parsed = parseFocalInput(input.value);
            if (parsed.ok) {
                return parsed.value;
            }
        }
        if (slider) {
            const parsedSlider = parseFocalInput(slider.value);
            if (parsedSlider.ok) {
                return parsedSlider.value;
            }
        }
        return fallback;
    }

    function currentZoomValue(slider, input, fallback) {
        if (input) {
            const parsed = parseZoomInput(input.value);
            if (parsed.ok) {
                return parsed.value;
            }
        }
        if (slider) {
            const parsedSlider = parseZoomInput(slider.value);
            if (parsedSlider.ok) {
                return parsedSlider.value;
            }
        }
        return fallback;
    }

    function positioningDefaults(focalRoot) {
        const editor = focalRoot.closest("[data-semigallia-positioning]");
        if (!editor) {
            return { fit: "cover", x: 50, y: 50, zoom: 100 };
        }
        try {
            const parsed = JSON.parse(editor.getAttribute("data-positioning-defaults") || "");
            if (parsed && typeof parsed === "object") {
                return {
                    fit: parsed.fit === "contain" ? "contain" : "cover",
                    x: Number(parsed.x) || 50,
                    y: Number(parsed.y) || 50,
                    zoom: Number(parsed.zoom) || 100
                };
            }
        } catch (error) {
            return { fit: "cover", x: 50, y: 50, zoom: 100 };
        }
        return { fit: "cover", x: 50, y: 50, zoom: 100 };
    }

    document.querySelectorAll("[data-semigallia-focal]").forEach(function (focalRoot) {
        if (focalRoot.getAttribute("data-semigallia-focal-bound") === "1") {
            return;
        }
        focalRoot.setAttribute("data-semigallia-focal-bound", "1");

        const picker = focalRoot.closest("[data-semigallia-media]") || document;
        const preview = focalRoot.querySelector("[data-crop-image]") || picker.querySelector("[data-semigallia-media-preview]");
        const sliderX = focalRoot.querySelector("[data-semigallia-focal-x]");
        const sliderY = focalRoot.querySelector("[data-semigallia-focal-y]");
        const inputX = focalRoot.querySelector("[data-semigallia-focal-x-input]");
        const inputY = focalRoot.querySelector("[data-semigallia-focal-y-input]");
        const errorX = focalRoot.querySelector("[data-semigallia-focal-x-error]");
        const errorY = focalRoot.querySelector("[data-semigallia-focal-y-error]");
        const resetButton = focalRoot.querySelector("[data-semigallia-focal-reset]");
        const form = focalRoot.closest("form");

        if (!sliderX || !sliderY || !inputX || !inputY) {
            return;
        }

        const fit = focalRoot.querySelector("[data-fit]");
        const zoom = focalRoot.querySelector("[data-semigallia-focal-zoom]");
        const zoomInput = focalRoot.querySelector("[data-semigallia-focal-zoom-input]");
        const zoomError = focalRoot.querySelector("[data-semigallia-focal-zoom-error]");

        function paintFromControls() {
            paintPreview(
                preview,
                currentFocalValue(sliderX, inputX, 50),
                currentFocalValue(sliderY, inputY, 50)
            );
            if (fit && preview) {
                preview.style.objectFit = fit.value;
                preview.style.transformOrigin = preview.style.objectPosition;
                preview.style.transform = "scale(" + currentZoomValue(zoom, zoomInput, 100) / 100 + ")";
                const fill = focalRoot.querySelector("[data-fill]");
                if (fill) {
                    fill.hidden = fit.value !== "contain";
                    fill.style.objectPosition = preview.style.objectPosition;
                }
            }
        }

        function applyPair(axis, value, source) {
            const slider = axis === "x" ? sliderX : axis === "y" ? sliderY : zoom;
            const input = axis === "x" ? inputX : axis === "y" ? inputY : zoomInput;
            const errorNode = axis === "x" ? errorX : axis === "y" ? errorY : zoomError;
            if (!slider || !input) {
                return;
            }
            slider.value = String(value);
            if (source !== "input") {
                input.value = String(value);
            }
            setFieldError(input, errorNode, "", axis === "zoom" ? zoomMessage : focalMessage);
            paintFromControls();
        }

        function syncSlider(axis) {
            const slider = axis === "x" ? sliderX : axis === "y" ? sliderY : zoom;
            const parsed = axis === "zoom" ? parseZoomInput(slider.value) : parseFocalInput(slider.value);
            if (!parsed.ok) {
                return;
            }
            applyPair(axis, parsed.value, "slider");
        }

        function syncInput(axis, finalize) {
            const input = axis === "x" ? inputX : axis === "y" ? inputY : zoomInput;
            const errorNode = axis === "x" ? errorX : axis === "y" ? errorY : zoomError;
            const parsed = axis === "zoom" ? parseZoomInput(input.value) : parseFocalInput(input.value);
            if (parsed.ok) {
                applyPair(axis, parsed.value, "input");
                if (finalize) {
                    input.value = String(parsed.value);
                }
                return true;
            }
            setFieldError(input, errorNode, parsed.reason, axis === "zoom" ? zoomMessage : focalMessage);
            return false;
        }

        sliderX.addEventListener("input", function () {
            syncSlider("x");
        });
        sliderY.addEventListener("input", function () {
            syncSlider("y");
        });
        inputX.addEventListener("input", function () {
            syncInput("x", false);
        });
        inputY.addEventListener("input", function () {
            syncInput("y", false);
        });
        inputX.addEventListener("blur", function () {
            syncInput("x", true);
        });
        inputY.addEventListener("blur", function () {
            syncInput("y", true);
        });

        if (resetButton) {
            resetButton.addEventListener("click", function (event) {
                event.preventDefault();
                applyPair("x", 50, "reset");
                applyPair("y", 50, "reset");
            });
        }

        if (fit && zoom && zoomInput) {
            fit.addEventListener("change", paintFromControls);
            zoom.addEventListener("input", function () {
                zoomInput.value = zoom.value;
                paintFromControls();
            });
            zoomInput.addEventListener("input", function () {
                syncInput("zoom", false);
            });
            zoomInput.addEventListener("blur", function () {
                syncInput("zoom", true);
            });
            const cropReset = focalRoot.querySelector("[data-crop-reset]");
            if (cropReset) {
                cropReset.addEventListener("click", function (event) {
                    event.preventDefault();
                    const defaults = positioningDefaults(focalRoot);
                    fit.value = defaults.fit;
                    applyPair("zoom", defaults.zoom, "reset");
                    applyPair("x", defaults.x, "reset");
                    applyPair("y", defaults.y, "reset");
                });
            }
        }

        if (preview && preview.parentElement) {
            const frame = preview.parentElement;
            frame.classList.add("semigallia-draggable");
            let drag;
            frame.addEventListener("pointerdown", function (event) {
                if (!event.isPrimary || event.button !== 0 || !preview.naturalWidth ||
                    preview.hidden || focalRoot.querySelector("fieldset[disabled]")) {
                    return;
                }
                const scale = fit && fit.value === "contain" ? Math.min : Math.max;
                const ratio = scale(frame.clientWidth / preview.naturalWidth, frame.clientHeight / preview.naturalHeight)
                    * (zoom ? currentZoomValue(zoom, zoomInput, 100) / 100 : 1);
                drag = {
                    id: event.pointerId, x: event.clientX, y: event.clientY,
                    startX: Number(sliderX.value), startY: Number(sliderY.value),
                    dx: frame.clientWidth - preview.naturalWidth * ratio,
                    dy: frame.clientHeight - preview.naturalHeight * ratio
                };
                event.preventDefault();
                frame.setPointerCapture(event.pointerId);
            });
            frame.addEventListener("pointermove", function (event) {
                if (!drag || drag.id !== event.pointerId) return;
                function move(axis, start, delta, space) {
                    if (Math.abs(space) < 1) return;
                    const value = Math.round(start + delta * 100 / space);
                    applyPair(axis, Math.max(0, Math.min(100, value)), "drag");
                }
                move("x", drag.startX, event.clientX - drag.x, drag.dx);
                move("y", drag.startY, event.clientY - drag.y, drag.dy);
            });
            frame.addEventListener("lostpointercapture", function () { drag = null; });
        }

        if (form) {
            form.addEventListener("submit", function (event) {
                if (fit && inputX.matches(":disabled")) return;
                const editor = focalRoot.closest("[data-semigallia-positioning]");
                if (editor && editor.hidden) return;
                const xOk = syncInput("x", true);
                const yOk = syncInput("y", true);
                const zoomOk = !zoomInput || syncInput("zoom", true);
                if (!xOk || !yOk || !zoomOk) {
                    event.preventDefault();
                    const details = editor ? editor.querySelector("details") : null;
                    if (details) {
                        details.open = true;
                    }
                    (!xOk ? inputX : !yOk ? inputY : zoomInput).focus();
                }
            });
        }

        focalRoot.semigalliaPaintFocal = paintFromControls;
        paintFromControls();
    });

    document.querySelectorAll("[data-semigallia-positioning]").forEach(function (editor) {
        if (editor.getAttribute("data-semigallia-positioning-bound") === "1") {
            return;
        }
        editor.setAttribute("data-semigallia-positioning-bound", "1");

        const picker = editor.closest("[data-semigallia-media]");
        const device = editor.querySelector("[data-crop-device]");
        const panels = editor.querySelectorAll("[data-crop]");
        const base = editor.querySelector('[data-crop="desktop"]');

        function previewSource() {
            const image = editor.querySelector("[data-semigallia-media-preview]") || (picker && picker.querySelector("[data-semigallia-media-preview]"));
            return image && !image.hidden ? image.getAttribute("src") || "" : "";
        }

        function refreshEditor() {
            const input = picker ? picker.querySelector("[data-semigallia-media-input]") : null;
            const hasImage = Boolean(input && Number(input.value) > 0 && previewSource());
            editor.hidden = !hasImage;
            const src = previewSource();
            editor.querySelectorAll("[data-crop-image], [data-fill]").forEach(function (image) {
                if (!src) {
                    image.removeAttribute("src");
                    if (image.hasAttribute("data-crop-image")) {
                        image.hidden = true;
                    }
                } else if (image.getAttribute("src") !== src) {
                    image.src = src;
                    image.hidden = false;
                }
            });
            if (!device || !base) {
                editor.querySelectorAll("[data-semigallia-focal]").forEach(function (panel) {
                    if (typeof panel.semigalliaPaintFocal === "function") {
                        panel.semigalliaPaintFocal();
                    }
                });
                return;
            }
            for (const panel of panels) {
                panel.hidden = panel.dataset.crop !== device.value;
                if (panel.hidden) continue;
                const override = panel.querySelector("[data-override]");
                const fields = panel.querySelector("fieldset");
                if (!fields) continue;
                fields.disabled = Boolean(override && !override.checked);
                if (fields.disabled) {
                    const originals = base.querySelectorAll("fieldset input, fieldset select");
                    fields.querySelectorAll("input, select").forEach(function (control, index) {
                        if (originals[index]) {
                            control.value = originals[index].value;
                        }
                    });
                }
                if (typeof panel.semigalliaPaintFocal === "function") {
                    panel.semigalliaPaintFocal();
                }
            }
        }

        if (picker) {
            picker.addEventListener("semigallia:media", refreshEditor);
        }
        editor.addEventListener("change", function (event) {
            if (event.target.matches("[data-crop-device], [data-override]")) {
                refreshEditor();
            }
        });
        editor.addEventListener("invalid", function (event) {
            const panel = event.target.closest("[data-crop]");
            const details = editor.querySelector("details");
            if (details) {
                details.open = true;
            }
            if (panel && panel.hidden && device) {
                device.value = panel.dataset.crop;
                refreshEditor();
            }
        }, true);
        refreshEditor();
    });

    document.querySelectorAll("[data-semigallia-media]").forEach(function (picker) {
        if (picker.getAttribute("data-semigallia-media-bound") === "1") {
            return;
        }
        picker.setAttribute("data-semigallia-media-bound", "1");

        const selectButton = picker.querySelector("[data-semigallia-media-select]");
        const removeButton = picker.querySelector("[data-semigallia-media-remove]");
        const input = picker.querySelector("[data-semigallia-media-input]");
        const preview = picker.querySelector("[data-semigallia-media-preview]");
        const focalRoot = picker.querySelector("[data-semigallia-focal]");

        if (!selectButton || !input || !preview) {
            return;
        }

        let frame = null;

        function notifyMediaChange(node) {
            if (typeof node.dispatchEvent !== "function") {
                return;
            }
            if (typeof CustomEvent === "function") {
                node.dispatchEvent(new CustomEvent("semigallia:media", { bubbles: true }));
                return;
            }
            if (typeof Event === "function") {
                node.dispatchEvent(new Event("semigallia:media", { bubbles: true }));
            }
        }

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
            const names = [preferred, "semigallia-album-banner-1280", "semigallia-hero-1280", "semigallia-album-banner-768", "semigallia-sponsor-320", "semigallia-sponsor-240", "semigallia-sponsor-160", "medium", "large", "full"];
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

        function paintPreviewImages(url, hidden) {
            picker.querySelectorAll("[data-semigallia-media-preview], [data-crop-image], [data-fill]").forEach(function (image) {
                if (hidden) {
                    image.hidden = image.hasAttribute("data-crop-image") || image.hasAttribute("data-semigallia-media-preview");
                    image.removeAttribute("src");
                    return;
                }
                image.src = url;
                image.hidden = false;
            });
        }

        function paintFocalPoint() {
            picker.querySelectorAll("[data-semigallia-focal]").forEach(function (rootNode) {
                if (typeof rootNode.semigalliaPaintFocal === "function") {
                    rootNode.semigalliaPaintFocal();
                }
            });
            if (focalRoot && typeof focalRoot.semigalliaPaintFocal === "function") {
                focalRoot.semigalliaPaintFocal();
            }
        }

        selectButton.addEventListener("click", function (event) {
            event.preventDefault();
            if (!window.wp || !wp.media) {
                return;
            }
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
                    paintPreviewImages(previewSource(attachment), false);
                    if (removeButton) {
                        removeButton.hidden = false;
                    }
                    if (picker.getAttribute("data-semigallia-media-select-label")) {
                        selectButton.textContent = picker.getAttribute("data-semigallia-media-select-label");
                    }
                    paintFocalPoint();
                    notifyMediaChange(picker);
                });
            }
            frame.open();
        });

        if (removeButton) {
            removeButton.addEventListener("click", function (event) {
                event.preventDefault();
                input.value = "0";
                paintPreviewImages("", true);
                notifyMediaChange(picker);
                removeButton.hidden = true;
                if (picker.getAttribute("data-semigallia-media-empty-label")) {
                    selectButton.textContent = picker.getAttribute("data-semigallia-media-empty-label");
                }
            });
        }
    });
})(typeof window !== "undefined" ? window : globalThis);

(function () {
    if (typeof document === "undefined") {
        return;
    }
    const toggle = document.getElementById("semigallia-loader-preview");
    const row = document.getElementById("semigallia-loader-duration-row");
    if (!toggle || !row) {
        return;
    }
    toggle.addEventListener("change", function () {
        row.hidden = !toggle.checked;
    });
})();

(function () {
    if (typeof document === "undefined") {
        return;
    }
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
