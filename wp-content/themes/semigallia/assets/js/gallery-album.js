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
    const shareButton = page.querySelector("[data-album-share]");
    const shareStatus = page.querySelector("[data-album-share-status]");
    const progressTemplate = page.dataset.progressTemplate || "";
    const loadingLabel = page.dataset.loadingLabel || "";
    const errorLabel = page.dataset.errorLabel || "";
    const photoIdPattern = /^[a-z0-9]{8}$/;
    let shown = 0;
    let current = 0;
    let touchStartX = 0;
    let loadToken = 0;
    let motionId = 0;
    let motionTimer = 0;
    let motions = [];
    let lightboxHistoryPushed = false;
    let closingFromHistory = false;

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
            if (index < shown) {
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

    function showPhoto(index) {
        if (!lightbox || !lightboxImage || photos.length === 0) {
            return;
        }
        current = (index + photos.length) % photos.length;
        const photo = photos[current];
        const token = ++loadToken;
        lightbox.hidden = false;
        document.body.classList.add("album-lightbox-open");
        lightboxImage.alt = photo.dataset.alt || "";
        setLightboxCounter(current);
        const dialog = lightbox.querySelector("[data-album-lightbox-dialog]");
        if (dialog) {
            dialog.setAttribute("aria-label", photo.dataset.alt || dialog.getAttribute("aria-label") || "");
        }
        lightboxImage.removeAttribute("src");
        setLightboxStatus(loadingLabel);
        lightboxImage.onload = function () {
            if (token !== loadToken) {
                return;
            }
            setLightboxStatus("");
        };
        lightboxImage.onerror = function () {
            if (token !== loadToken) {
                return;
            }
            setLightboxStatus(errorLabel);
        };
        if (photo.dataset.full) {
            lightboxImage.src = photo.dataset.full;
            if (lightboxImage.complete && lightboxImage.naturalWidth > 0) {
                setLightboxStatus("");
            }
        } else {
            setLightboxStatus(errorLabel);
        }
        const closeButton = lightbox.querySelector(".album-lightbox__close");
        if (closeButton) {
            closeButton.focus();
        }
    }

    function openPhoto(index, mode) {
        const lightboxWasOpen = Boolean(lightbox && !lightbox.hidden);
        revealThrough((index + photos.length) % photos.length);
        showPhoto(index);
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
        lightboxImage.removeAttribute("src");
        setLightboxStatus("");
        if (lightboxCounter) {
            lightboxCounter.textContent = "";
        }
        if (wasOpen && photos[current]) {
            revealThrough(current);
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
            if (lightbox && !lightbox.hidden) {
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
            if (lightbox && !lightbox.hidden) {
                closingFromHistory = true;
                closeLightbox();
            }
            lightboxHistoryPushed = false;
            return;
        }
        revealThrough(index);
        showPhoto(index);
        lightboxHistoryPushed = true;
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
        const prev = lightbox.querySelector("[data-album-lightbox-prev]");
        const next = lightbox.querySelector("[data-album-lightbox-next]");
        if (prev) {
            prev.addEventListener("click", function () {
                openPhoto(current - 1, "replace");
            });
        }
        if (next) {
            next.addEventListener("click", function () {
                openPhoto(current + 1, "replace");
            });
        }
        lightbox.addEventListener("touchstart", function (event) {
            touchStartX = event.changedTouches[0] ? event.changedTouches[0].clientX : 0;
        }, { passive: true });
        lightbox.addEventListener("touchend", function (event) {
            const endX = event.changedTouches[0] ? event.changedTouches[0].clientX : 0;
            const delta = endX - touchStartX;
            if (Math.abs(delta) < 40) {
                return;
            }
            openPhoto(delta < 0 ? current + 1 : current - 1, "replace");
        }, { passive: true });
    }

    function lightboxFocusable() {
        if (!lightbox) {
            return [];
        }
        return [...lightbox.querySelectorAll("button")].filter(function (control) {
            return !control.disabled && control.offsetParent !== null;
        });
    }

    function lightboxDialog() {
        return lightbox ? lightbox.querySelector("[data-album-lightbox-dialog]") : null;
    }

    function keepFocusInLightbox() {
        const dialog = lightboxDialog();
        const closeButton = lightbox ? lightbox.querySelector(".album-lightbox__close") : null;
        if (dialog && closeButton && !dialog.contains(document.activeElement)) {
            closeButton.focus();
        }
    }

    document.addEventListener("keydown", function (event) {
        if (!lightbox || lightbox.hidden) {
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
        if (event.key === "Escape") {
            closeLightbox();
        } else if (event.key === "ArrowLeft") {
            event.preventDefault();
            openPhoto(current - 1, "replace");
        } else if (event.key === "ArrowRight") {
            event.preventDefault();
            openPhoto(current + 1, "replace");
        } else if (event.key === "Tab") {
            const dialog = lightboxDialog();
            const controls = lightboxFocusable();
            if (controls.length === 0) {
                return;
            }
            const first = controls[0];
            const last = controls[controls.length - 1];
            if (!dialog || !dialog.contains(document.activeElement)) {
                event.preventDefault();
                (event.shiftKey ? last : first).focus();
            } else if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    document.addEventListener("focusin", function () {
        if (!lightbox || lightbox.hidden) {
            return;
        }
        keepFocusInLightbox();
    });

    window.addEventListener("popstate", syncLightboxFromUrl);

    if (shareButton) {
        shareButton.addEventListener("click", function () {
            const url = shareButton.dataset.shareUrl || window.location.href;
            const title = shareButton.dataset.shareTitle || document.title;
            const copied = shareButton.dataset.copiedLabel || "";
            const announce = function () {
                if (shareStatus) {
                    shareStatus.textContent = copied;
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
        });
    }

    desktop.addEventListener("change", renderPhotos);
    tablet.addEventListener("change", renderPhotos);
    renderPhotos();

    const initialPhotoId = requestedPhotoId();
    const initialIndex = photoIndexById(initialPhotoId);
    if (currentUrl().searchParams.get("photo") && initialIndex < 0) {
        if (window.history && typeof window.history.replaceState === "function") {
            window.history.replaceState({}, "", albumUrl());
        }
    } else if (initialIndex >= 0) {
        revealThrough(initialIndex);
        showPhoto(initialIndex);
        writePhotoUrl(initialPhotoId, "replace");
    }
}());
