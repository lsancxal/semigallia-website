(function () {
    const page = document.querySelector("[data-album-page]");
    if (!page) {
        return;
    }

    const desktop = window.matchMedia("(min-width: 1100px)");
    const tablet = window.matchMedia("(min-width: 768px)");
    const photos = [...page.querySelectorAll("[data-album-photo]")];
    const grid = page.querySelector(".album-page__grid");
    const moreWrap = page.querySelector(".album-page__more");
    const moreButton = page.querySelector("[data-album-more]");
    const progress = page.querySelector("[data-album-progress]");
    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)");
    const lightbox = page.querySelector("[data-album-lightbox]");
    const lightboxImage = page.querySelector("[data-album-lightbox-image]");
    const lightboxStatus = page.querySelector("[data-album-lightbox-status]");
    const lightboxCounter = page.querySelector("[data-album-lightbox-counter]");
    const lightboxRetry = page.querySelector("[data-album-lightbox-retry]");
    const lightboxStage = page.querySelector("[data-album-lightbox-stage]");
    const lightboxThumbs = page.querySelector("[data-album-lightbox-thumbs]");
    const zoomButton = page.querySelector("[data-album-lightbox-zoom]");
    const zoomLabel = page.querySelector("[data-album-lightbox-zoom-label]");
    const photoShareButton = page.querySelector("[data-photo-share]");
    const photoShareStatus = page.querySelector("[data-photo-share-status]");
    const shareButton = page.querySelector("[data-album-share]");
    const shareStatus = page.querySelector("[data-album-share-status]");
    const progressTemplate = page.dataset.progressTemplate || "";
    const loadingLabel = page.dataset.loadingLabel || "";
    const errorLabel = page.dataset.errorLabel || "";
    const zoomInLabel = page.dataset.zoomLabel || "";
    const zoomOutLabel = page.dataset.zoomOutLabel || "";
    const photoIdPattern = /^[a-z0-9]{8}$/;
    let shown = 0;
    let current = 0;
    let loadToken = 0;
    let motionId = 0;
    let motionTimer = 0;
    let motions = [];
    let lightboxHistoryPushed = false;
    let closingFromHistory = false;
    let deferGridImages = page.dataset.directPhoto === "1";
    let thumbsBuilt = false;
    let chromeTimer = 0;
    let lastLightboxFocus = null;
    let scale = 1;
    let panX = 0;
    let panY = 0;
    let pointers = new Map();
    let pinchStart = 0;
    let pinchScale = 1;
    let panStartX = 0;
    let panStartY = 0;
    let panOriginX = 0;
    let panOriginY = 0;
    let swipeStartX = 0;
    let swipeStartY = 0;
    let gestureMoved = false;
    let lastTap = 0;
    const neighborCache = [];
    const thumbPreloadMargin = 128;
    let thumbObserver = null;

    const rows = 3;

    function columnCount() {
        if (desktop.matches) {
            return 4;
        }
        if (tablet.matches) {
            return 3;
        }
        return 2;
    }

    function batchSize() {
        return columnCount() * rows;
    }

    function fillProgress(shownCount, total) {
        return progressTemplate
            .replace("{shown}", String(shownCount))
            .replace("{total}", String(total));
    }

    function loadPreview(photo) {
        const image = photo.querySelector("img[data-src]");
        if (!image || image.getAttribute("src")) {
            return;
        }
        image.decoding = "async";
        image.loading = "lazy";
        if (image.dataset.srcset) {
            image.srcset = image.dataset.srcset;
        }
        if (image.dataset.sizes) {
            image.sizes = image.dataset.sizes;
        }
        image.src = image.dataset.src;
    }

    function stopMotions() {
        motions.forEach(function (animation) {
            animation.cancel();
        });
        motions = [];
        window.clearTimeout(motionTimer);
        motionTimer = 0;
        if (grid) {
            grid.style.height = "";
            grid.style.overflow = "";
            grid.style.alignContent = "";
        }
    }

    function renderPhotos() {
        stopMotions();
        if (shown < batchSize()) {
            shown = Math.min(photos.length, batchSize());
        }
        page.classList.add("is-paged");
        photos.forEach(function (photo, index) {
            photo.hidden = index >= shown;
            photo.style.opacity = "";
            photo.inert = false;
            photo.removeAttribute("aria-hidden");
            if (index < shown && !deferGridImages) {
                loadPreview(photo);
            }
        });
        if (moreWrap) {
            moreWrap.hidden = shown >= photos.length;
        }
        if (progress) {
            progress.textContent = fillProgress(shown, photos.length);
        }
    }

    function loadMore() {
        const previous = shown;
        const nextShown = Math.min(photos.length, shown + batchSize());
        const extras = photos.filter(function (photo, index) {
            return index >= previous && index < nextShown;
        });
        shown = nextShown;
        extras.forEach(loadPreview);

        const canAnimate = grid && extras.length > 0 && !reduce.matches && typeof grid.animate === "function";
        if (!canAnimate) {
            renderPhotos();
            return;
        }

        stopMotions();
        const id = ++motionId;
        const from = grid.getBoundingClientRect().height;
        grid.style.overflow = "hidden";
        grid.style.alignContent = "start";
        grid.style.height = from + "px";
        extras.forEach(function (photo) {
            photo.hidden = false;
            photo.inert = true;
            photo.setAttribute("aria-hidden", "true");
            photo.style.opacity = "0";
        });
        if (moreWrap) {
            moreWrap.hidden = shown >= photos.length;
        }
        if (progress) {
            progress.textContent = fillProgress(shown, photos.length);
        }
        grid.style.height = "auto";
        const target = grid.getBoundingClientRect().height;
        grid.style.height = from + "px";
        void grid.offsetHeight;

        const heightAnimation = grid.animate(
            [
                { height: from + "px" },
                { height: target + "px" }
            ],
            { duration: 450, easing: "ease-in-out", fill: "forwards" }
        );
        motions.push(heightAnimation);
        extras.forEach(function (photo) {
            motions.push(photo.animate(
                [
                    { opacity: 0 },
                    { opacity: 1 }
                ],
                { duration: 350, easing: "ease-in-out", fill: "forwards" }
            ));
        });

        function finish() {
            if (id !== motionId) {
                return;
            }
            stopMotions();
            renderPhotos();
        }

        heightAnimation.onfinish = finish;
        motionTimer = window.setTimeout(finish, 530);
    }

    function setLightboxStatus(message) {
        if (lightboxStatus) {
            lightboxStatus.textContent = message;
        }
    }

    function setRetryVisible(visible) {
        if (lightboxRetry) {
            lightboxRetry.hidden = !visible;
        }
    }

    function setLightboxCounter(index) {
        if (!lightboxCounter) {
            return;
        }
        lightboxCounter.textContent = photos.length > 0
            ? String(index + 1) + " / " + String(photos.length)
            : "";
    }

    function sanitizePhotoId(value) {
        const photoId = String(value || "").trim().toLowerCase();
        return photoIdPattern.test(photoId) ? photoId : "";
    }

    function currentUrl() {
        return new URL(window.location.href);
    }

    function albumUrl() {
        const url = currentUrl();
        url.searchParams.delete("photo");
        return url.pathname + url.search + url.hash;
    }

    function photoUrl(photoId) {
        const url = currentUrl();
        url.searchParams.set("photo", photoId);
        return url.pathname + url.search + url.hash;
    }

    function requestedPhotoId() {
        return sanitizePhotoId(currentUrl().searchParams.get("photo") || "");
    }

    function photoIndexById(photoId) {
        if (!photoId) {
            return -1;
        }
        return photos.findIndex(function (photo) {
            return photo.dataset.photoId === photoId;
        });
    }

    function currentPhotoId() {
        return photos[current] ? sanitizePhotoId(photos[current].dataset.photoId || "") : "";
    }

    function revealThrough(index) {
        if (index < shown) {
            return;
        }
        const size = batchSize();
        shown = Math.min(photos.length, Math.ceil((index + 1) / size) * size);
        renderPhotos();
    }

    function writePhotoUrl(photoId, mode) {
        if (!photoId || !window.history || typeof window.history.replaceState !== "function") {
            return;
        }
        const next = photoUrl(photoId);
        if (mode === "push" && typeof window.history.pushState === "function") {
            window.history.pushState({ semigalliaPhoto: photoId }, "", next);
            lightboxHistoryPushed = true;
            return;
        }
        window.history.replaceState({ semigalliaPhoto: photoId }, "", next);
    }

    function restoreAlbumUrl() {
        if (!window.history || typeof window.history.replaceState !== "function") {
            return;
        }
        if (lightboxHistoryPushed && typeof window.history.back === "function") {
            lightboxHistoryPushed = false;
            closingFromHistory = true;
            window.history.back();
            return;
        }
        lightboxHistoryPushed = false;
        window.history.replaceState({}, "", albumUrl());
    }

    function lightboxIsOpen() {
        return Boolean(lightbox && !lightbox.hidden);
    }

    function applyTransform() {
        if (!lightboxImage) {
            return;
        }
        lightboxImage.style.transform = "translate(" + panX + "px, " + panY + "px) scale(" + scale + ")";
        if (lightbox) {
            lightbox.classList.toggle("is-zoomed", scale > 1.01);
        }
        if (zoomButton) {
            zoomButton.setAttribute("aria-pressed", scale > 1.01 ? "true" : "false");
        }
        if (zoomLabel) {
            zoomLabel.textContent = scale > 1.01 ? zoomOutLabel : zoomInLabel;
        }
    }

    function resetZoom() {
        scale = 1;
        panX = 0;
        panY = 0;
        applyTransform();
    }

    function clampPan() {
        if (!lightboxImage || !lightboxStage || scale <= 1.01) {
            panX = 0;
            panY = 0;
            return;
        }
        const stage = lightboxStage.getBoundingClientRect();
        const width = lightboxImage.clientWidth * scale;
        const height = lightboxImage.clientHeight * scale;
        const maxX = Math.max(0, (width - stage.width) / 2);
        const maxY = Math.max(0, (height - stage.height) / 2);
        panX = Math.min(maxX, Math.max(-maxX, panX));
        panY = Math.min(maxY, Math.max(-maxY, panY));
    }

    function setZoom(nextScale) {
        scale = Math.min(4, Math.max(1, nextScale));
        if (scale <= 1.01) {
            resetZoom();
            return;
        }
        clampPan();
        applyTransform();
    }

    function showChrome() {
        if (!lightbox) {
            return;
        }
        lightbox.classList.remove("is-chrome-hidden");
        window.clearTimeout(chromeTimer);
        if (lightboxRetry && !lightboxRetry.hidden) {
            return;
        }
        chromeTimer = window.setTimeout(function () {
            if (!lightboxIsOpen() || (lightboxRetry && !lightboxRetry.hidden)) {
                return;
            }
            if (lightbox.contains(document.activeElement) && document.activeElement !== lightboxImage) {
                return;
            }
            lightbox.classList.add("is-chrome-hidden");
        }, 2800);
    }

    function thumbsShouldShow() {
        return desktop.matches;
    }

    function loadThumb(button) {
        const image = button.querySelector("img");
        if (!image || image.getAttribute("src") || !image.dataset.src) {
            return;
        }
        if (image.dataset.srcset) {
            image.srcset = image.dataset.srcset;
        }
        if (image.dataset.sizes) {
            image.sizes = image.dataset.sizes;
        }
        image.src = image.dataset.src;
    }

    function disconnectThumbObserver() {
        if (thumbObserver) {
            thumbObserver.disconnect();
        }
    }

    function ensureThumbObserver() {
        if (thumbObserver || typeof IntersectionObserver !== "function" || !lightboxThumbs) {
            return;
        }
        thumbObserver = new IntersectionObserver(function (entries) {
            if (!desktop.matches || !lightboxIsOpen()) {
                return;
            }
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    loadThumb(entry.target);
                }
            });
        }, {
            root: lightboxThumbs,
            rootMargin: "0px " + String(thumbPreloadMargin) + "px",
            threshold: 0
        });
    }

    function thumbNearStrip(button) {
        const stripRect = lightboxThumbs.getBoundingClientRect();
        const rect = button.getBoundingClientRect();
        return rect.right >= stripRect.left - thumbPreloadMargin
            && rect.left <= stripRect.right + thumbPreloadMargin;
    }

    function loadVisibleThumbs() {
        if (!lightboxThumbs || !desktop.matches || !lightboxIsOpen()) {
            disconnectThumbObserver();
            return;
        }
        const buttons = [...lightboxThumbs.children];
        const active = buttons[current];
        if (active) {
            loadThumb(active);
        }
        if (typeof IntersectionObserver === "function") {
            ensureThumbObserver();
            buttons.forEach(function (button) {
                thumbObserver.observe(button);
            });
            return;
        }
        buttons.forEach(function (button) {
            if (thumbNearStrip(button)) {
                loadThumb(button);
            }
        });
    }

    function syncThumbs() {
        if (!lightboxThumbs) {
            return;
        }
        const visible = thumbsShouldShow();
        lightboxThumbs.hidden = !visible;
        if (!visible || !lightboxIsOpen()) {
            disconnectThumbObserver();
            return;
        }
        if (!thumbsBuilt) {
            photos.forEach(function (photo, index) {
                const button = document.createElement("button");
                button.type = "button";
                button.className = "album-lightbox__thumb";
                button.setAttribute("data-album-lightbox-thumb", String(index));
                const image = document.createElement("img");
                image.alt = "";
                image.decoding = "async";
                image.loading = "lazy";
                image.dataset.src = photo.dataset.thumb || "";
                if (photo.dataset.thumbSrcset) {
                    image.dataset.srcset = photo.dataset.thumbSrcset;
                }
                if (photo.dataset.thumbSizes) {
                    image.dataset.sizes = photo.dataset.thumbSizes;
                }
                button.appendChild(image);
                button.addEventListener("click", function () {
                    openPhoto(index, "replace");
                });
                lightboxThumbs.appendChild(button);
            });
            thumbsBuilt = true;
        }
        [...lightboxThumbs.children].forEach(function (button, index) {
            button.classList.toggle("is-current", index === current);
        });
        const active = lightboxThumbs.children[current];
        if (active && typeof active.scrollIntoView === "function") {
            active.scrollIntoView({
                inline: "center",
                block: "nearest",
                behavior: reduce.matches ? "auto" : "smooth"
            });
        }
        loadVisibleThumbs();
    }

    function preloadNeighbors() {
        if (!lightboxIsOpen() || photos.length < 2) {
            return;
        }
        [current - 1, current + 1].forEach(function (index) {
            const photo = photos[(index + photos.length) % photos.length];
            if (!photo || !photo.dataset.full) {
                return;
            }
            const loader = new Image();
            loader.decoding = "async";
            if (photo.dataset.fullSrcset) {
                loader.srcset = photo.dataset.fullSrcset;
                loader.sizes = photo.dataset.fullSizes || "100vw";
            }
            loader.src = photo.dataset.full;
            neighborCache.push(loader);
            if (neighborCache.length > 4) {
                neighborCache.shift();
            }
        });
    }

    function applyLightboxImage(photo, opening) {
        lightboxImage.alt = photo.dataset.alt || "";
        if (photo.dataset.fullWidth) {
            lightboxImage.width = Number(photo.dataset.fullWidth) || lightboxImage.width;
        }
        if (photo.dataset.fullHeight) {
            lightboxImage.height = Number(photo.dataset.fullHeight) || lightboxImage.height;
        }
        if (photo.dataset.fullSrcset) {
            lightboxImage.srcset = photo.dataset.fullSrcset;
            lightboxImage.sizes = photo.dataset.fullSizes || "100vw";
        } else {
            lightboxImage.removeAttribute("srcset");
            lightboxImage.removeAttribute("sizes");
        }
        lightboxImage.src = photo.dataset.full;
        if (page.dataset.directPhoto === "1" && opening) {
            lightboxImage.fetchPriority = "high";
        } else {
            lightboxImage.fetchPriority = "auto";
        }
    }

    function showPhoto(index, options) {
        if (!lightbox || !lightboxImage || photos.length === 0) {
            return;
        }
        const opening = !lightboxIsOpen();
        current = (index + photos.length) % photos.length;
        const photo = photos[current];
        const token = ++loadToken;
        lightbox.hidden = false;
        document.body.classList.add("album-lightbox-open");
        setLightboxCounter(current);
        const dialog = lightbox.querySelector("[data-album-lightbox-dialog]");
        if (dialog) {
            dialog.setAttribute("aria-label", photo.dataset.alt || dialog.getAttribute("aria-label") || "");
        }
        resetZoom();
        setRetryVisible(false);
        showChrome();
        syncThumbs();

        if (!photo.dataset.full) {
            setLightboxStatus(errorLabel);
            setRetryVisible(true);
            return;
        }

        const keepCurrent = Boolean(lightboxImage.getAttribute("src")) && !opening;
        if (!keepCurrent) {
            setLightboxStatus(loadingLabel);
        }

        const pending = new Image();
        pending.decoding = "async";
        pending.fetchPriority = page.dataset.directPhoto === "1" && opening ? "high" : "auto";
        if (photo.dataset.fullSrcset) {
            pending.srcset = photo.dataset.fullSrcset;
            pending.sizes = photo.dataset.fullSizes || "100vw";
        }
        let settled = false;
        const finishLoad = function () {
            if (settled || token !== loadToken) {
                return;
            }
            settled = true;
            const finish = function () {
                if (token !== loadToken) {
                    return;
                }
                applyLightboxImage(photo, opening);
                setLightboxStatus("");
                setRetryVisible(false);
                preloadNeighbors();
            };
            if (typeof pending.decode === "function") {
                pending.decode().then(finish).catch(finish);
                return;
            }
            finish();
        };
        pending.onload = finishLoad;
        pending.onerror = function () {
            if (settled || token !== loadToken) {
                return;
            }
            settled = true;
            setLightboxStatus(errorLabel);
            setRetryVisible(true);
            showChrome();
        };
        pending.src = photo.dataset.full;
        if (pending.complete && pending.naturalWidth > 0) {
            finishLoad();
        }

        if (opening && (!options || options.focus !== false)) {
            const closeButton = lightbox.querySelector(".album-lightbox__close");
            if (closeButton) {
                closeButton.focus();
                lastLightboxFocus = closeButton;
            }
        }
    }

    function openPhoto(index, mode) {
        const lightboxWasOpen = lightboxIsOpen();
        if (!deferGridImages) {
            revealThrough((index + photos.length) % photos.length);
        }
        showPhoto(index, { focus: !lightboxWasOpen });
        const photoId = currentPhotoId();
        if (!photoId) {
            return;
        }
        writePhotoUrl(photoId, mode || (lightboxWasOpen ? "replace" : "push"));
    }

    function closeLightbox() {
        if (!lightbox || !lightboxImage) {
            return;
        }
        const wasOpen = !lightbox.hidden;
        lightbox.hidden = true;
        document.body.classList.remove("album-lightbox-open");
        lightbox.classList.remove("is-chrome-hidden", "is-zoomed", "is-panning");
        disconnectThumbObserver();
        window.clearTimeout(chromeTimer);
        lightboxImage.removeAttribute("src");
        lightboxImage.removeAttribute("srcset");
        resetZoom();
        setLightboxStatus("");
        setRetryVisible(false);
        if (lightboxCounter) {
            lightboxCounter.textContent = "";
        }
        deferGridImages = false;
        if (wasOpen && photos[current]) {
            revealThrough(current);
            renderPhotos();
            photos[current].focus();
        }
        if (wasOpen && !closingFromHistory) {
            restoreAlbumUrl();
        }
        closingFromHistory = false;
    }

    function syncLightboxFromUrl() {
        const raw = currentUrl().searchParams.get("photo");
        const photoId = sanitizePhotoId(raw || "");
        const index = photoIndexById(photoId);
        if (raw && index < 0) {
            if (lightboxIsOpen()) {
                closingFromHistory = true;
                closeLightbox();
            }
            lightboxHistoryPushed = false;
            if (window.history && typeof window.history.replaceState === "function") {
                window.history.replaceState({}, "", albumUrl());
            }
            return;
        }
        if (index < 0) {
            if (lightboxIsOpen()) {
                closingFromHistory = true;
                closeLightbox();
            }
            lightboxHistoryPushed = false;
            return;
        }
        showPhoto(index, { focus: !lightboxIsOpen() });
        lightboxHistoryPushed = true;
    }

    function shareUrl(url, title, statusNode, copied) {
        const announce = function () {
            if (statusNode) {
                statusNode.textContent = copied;
            }
        };
        if (navigator.share) {
            navigator.share({ title: title, url: url }).catch(function () {});
            return;
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(announce).catch(function () {
                window.prompt(title, url);
            });
            return;
        }
        window.prompt(title, url);
    }

    function pointerDistance() {
        const points = [...pointers.values()];
        if (points.length < 2) {
            return 0;
        }
        const dx = points[0].x - points[1].x;
        const dy = points[0].y - points[1].y;
        return Math.hypot(dx, dy);
    }

    if (moreButton) {
        moreButton.addEventListener("click", loadMore);
    }

    photos.forEach(function (photo, index) {
        photo.addEventListener("click", function () {
            openPhoto(index, "push");
        });
    });

    if (lightbox) {
        lightbox.querySelectorAll("[data-album-lightbox-close]").forEach(function (control) {
            control.addEventListener("click", closeLightbox);
        });
        lightbox.querySelectorAll("[data-album-lightbox-prev]").forEach(function (control) {
            control.addEventListener("click", function () {
                openPhoto(current - 1, "replace");
            });
        });
        lightbox.querySelectorAll("[data-album-lightbox-next]").forEach(function (control) {
            control.addEventListener("click", function () {
                openPhoto(current + 1, "replace");
            });
        });
        if (zoomButton) {
            zoomButton.addEventListener("click", function () {
                setZoom(scale > 1.01 ? 1 : 2);
                showChrome();
            });
        }
        if (lightboxRetry) {
            lightboxRetry.addEventListener("click", function () {
                showPhoto(current, { focus: false });
            });
        }
        if (photoShareButton) {
            photoShareButton.addEventListener("click", function () {
                const photoId = currentPhotoId();
                const url = photoId ? window.location.origin + photoUrl(photoId) : window.location.href;
                const title = photos[current] ? (photos[current].dataset.alt || document.title) : document.title;
                shareUrl(url, title, photoShareStatus, photoShareButton.dataset.copiedLabel || "");
            });
        }
        lightbox.addEventListener("pointermove", showChrome);
        lightbox.addEventListener("focusin", showChrome);

        if (lightboxStage) {
            lightboxStage.addEventListener("pointerdown", function (event) {
                lightboxStage.setPointerCapture(event.pointerId);
                pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
                gestureMoved = false;
                swipeStartX = event.clientX;
                swipeStartY = event.clientY;
                panStartX = event.clientX;
                panStartY = event.clientY;
                panOriginX = panX;
                panOriginY = panY;
                if (pointers.size === 2) {
                    pinchStart = pointerDistance();
                    pinchScale = scale;
                }
                showChrome();
            });
            lightboxStage.addEventListener("pointermove", function (event) {
                if (!pointers.has(event.pointerId)) {
                    return;
                }
                pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
                if (pointers.size === 2 && pinchStart > 0) {
                    const distance = pointerDistance();
                    if (distance > 0) {
                        setZoom(pinchScale * (distance / pinchStart));
                        gestureMoved = true;
                    }
                    return;
                }
                const dx = event.clientX - panStartX;
                const dy = event.clientY - panStartY;
                if (Math.abs(dx) > 6 || Math.abs(dy) > 6) {
                    gestureMoved = true;
                }
                if (scale > 1.01) {
                    panX = panOriginX + dx;
                    panY = panOriginY + dy;
                    clampPan();
                    applyTransform();
                    lightbox.classList.add("is-panning");
                }
            });
            function endPointer(event) {
                if (!pointers.has(event.pointerId)) {
                    return;
                }
                pointers.delete(event.pointerId);
                lightbox.classList.remove("is-panning");
                if (pointers.size < 2) {
                    pinchStart = 0;
                }
                if (pointers.size > 0) {
                    return;
                }
                const dx = event.clientX - swipeStartX;
                const dy = event.clientY - swipeStartY;
                if (scale <= 1.01 && Math.abs(dx) >= 40 && Math.abs(dx) > Math.abs(dy)) {
                    openPhoto(dx < 0 ? current + 1 : current - 1, "replace");
                    return;
                }
                if (!gestureMoved) {
                    const now = Date.now();
                    if (now - lastTap < 280) {
                        setZoom(scale > 1.01 ? 1 : 2);
                        lastTap = 0;
                    } else {
                        lastTap = now;
                        if (lightbox.classList.contains("is-chrome-hidden")) {
                            showChrome();
                        } else if (event.target === lightboxImage || event.target === lightboxStage) {
                            lightbox.classList.add("is-chrome-hidden");
                        }
                    }
                }
            }
            lightboxStage.addEventListener("pointerup", endPointer);
            lightboxStage.addEventListener("pointercancel", endPointer);
            lightboxStage.addEventListener("wheel", function (event) {
                if (!event.ctrlKey && Math.abs(event.deltaY) < 1) {
                    return;
                }
                event.preventDefault();
                setZoom(scale + (event.deltaY < 0 ? 0.2 : -0.2));
                showChrome();
            }, { passive: false });
        }
    }

    function lightboxDialog() {
        return lightbox ? lightbox.querySelector("[data-album-lightbox-dialog]") : null;
    }

    function isFocusableControl(control) {
        if (!control || control.disabled || control.hidden) {
            return false;
        }
        if (control.closest("[hidden]")) {
            return false;
        }
        const style = window.getComputedStyle(control);
        if (style.visibility === "hidden" || style.display === "none") {
            return false;
        }
        return control.getClientRects().length > 0;
    }

    function lightboxFocusable() {
        const dialog = lightboxDialog();
        if (!dialog) {
            return [];
        }
        return [...dialog.querySelectorAll("button, [href], [tabindex]:not([tabindex='-1'])")].filter(isFocusableControl);
    }

    function keepFocusInLightbox() {
        const dialog = lightboxDialog();
        if (!dialog || dialog.contains(document.activeElement)) {
            if (dialog && dialog.contains(document.activeElement)) {
                lastLightboxFocus = document.activeElement;
            }
            return;
        }
        const controls = lightboxFocusable();
        const fallback = (lastLightboxFocus && controls.indexOf(lastLightboxFocus) >= 0)
            ? lastLightboxFocus
            : (controls[0] || lightbox.querySelector(".album-lightbox__close"));
        if (fallback) {
            fallback.focus();
        }
    }

    document.addEventListener("keydown", function (event) {
        if (!lightboxIsOpen()) {
            if (event.key !== "ArrowLeft" && event.key !== "ArrowRight") {
                return;
            }
            const index = photos.indexOf(document.activeElement);
            if (index < 0) {
                return;
            }
            const next = event.key === "ArrowRight" ? index + 1 : index - 1;
            if (next < 0 || next >= photos.length) {
                return;
            }
            event.preventDefault();
            revealThrough(next);
            photos[next].focus();
            return;
        }
        showChrome();
        if (event.key === "Escape") {
            closeLightbox();
        } else if (event.key === "ArrowLeft") {
            event.preventDefault();
            if (scale > 1.01) {
                panX += 40;
                clampPan();
                applyTransform();
            } else {
                openPhoto(current - 1, "replace");
            }
        } else if (event.key === "ArrowRight") {
            event.preventDefault();
            if (scale > 1.01) {
                panX -= 40;
                clampPan();
                applyTransform();
            } else {
                openPhoto(current + 1, "replace");
            }
        } else if (event.key === "+" || event.key === "=") {
            event.preventDefault();
            setZoom(scale + 0.25);
        } else if (event.key === "-" || event.key === "_") {
            event.preventDefault();
            setZoom(scale - 0.25);
        } else if (event.key === "Tab") {
            const dialog = lightboxDialog();
            const controls = lightboxFocusable();
            if (controls.length === 0) {
                event.preventDefault();
                return;
            }
            const first = controls[0];
            const last = controls[controls.length - 1];
            const active = document.activeElement;
            if (!dialog || !dialog.contains(active) || controls.indexOf(active) < 0) {
                event.preventDefault();
                (event.shiftKey ? last : first).focus();
            } else if (event.shiftKey && active === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && active === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    document.addEventListener("focusin", function () {
        if (!lightboxIsOpen()) {
            return;
        }
        keepFocusInLightbox();
    });

    window.addEventListener("popstate", syncLightboxFromUrl);

    if (shareButton) {
        shareButton.addEventListener("click", function () {
            const url = shareButton.dataset.shareUrl || window.location.href;
            const title = shareButton.dataset.shareTitle || document.title;
            shareUrl(url, title, shareStatus, shareButton.dataset.copiedLabel || "");
        });
    }

    function syncViewerLayout() {
        if (lightboxIsOpen()) {
            syncThumbs();
        }
        renderPhotos();
    }

    if (lightboxThumbs) {
        lightboxThumbs.addEventListener("scroll", function () {
            if (typeof IntersectionObserver === "function") {
                return;
            }
            loadVisibleThumbs();
        }, { passive: true });
    }

    desktop.addEventListener("change", syncViewerLayout);
    tablet.addEventListener("change", syncViewerLayout);
    window.addEventListener("resize", function () {
        if (lightboxIsOpen() && desktop.matches) {
            loadVisibleThumbs();
        }
    });
    renderPhotos();

    const initialPhotoId = requestedPhotoId();
    const initialIndex = photoIndexById(initialPhotoId);
    if (currentUrl().searchParams.get("photo") && initialIndex < 0) {
        if (window.history && typeof window.history.replaceState === "function") {
            window.history.replaceState({}, "", albumUrl());
        }
    } else if (initialIndex >= 0) {
        showPhoto(initialIndex, { focus: true });
        writePhotoUrl(initialPhotoId, "replace");
    }
}());
