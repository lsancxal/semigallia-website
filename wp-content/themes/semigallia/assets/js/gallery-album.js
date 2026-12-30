(function () {
    const page = document.querySelector("[data-album-page]");
    if (!page) {
        return;
    }

    const desktop = window.matchMedia("(min-width: 1100px)");
    const tablet = window.matchMedia("(min-width: 768px)");
    const photos = [...page.querySelectorAll("[data-album-photo]")];
    const moreWrap = page.querySelector(".album-page__more");
    const moreButton = page.querySelector("[data-album-more]");
    const progress = page.querySelector("[data-album-progress]");
    const lightbox = page.querySelector("[data-album-lightbox]");
    const lightboxImage = page.querySelector("[data-album-lightbox-image]");
    const lightboxStatus = page.querySelector("[data-album-lightbox-status]");
    const shareButton = page.querySelector("[data-album-share]");
    const shareStatus = page.querySelector("[data-album-share-status]");
    const progressTemplate = page.dataset.progressTemplate || "";
    const loadingLabel = page.dataset.loadingLabel || "";
    const errorLabel = page.dataset.errorLabel || "";
    let shown = 0;
    let current = 0;
    let touchStartX = 0;
    let loadToken = 0;

    function batchSize() {
        if (desktop.matches) {
            return 9;
        }
        if (tablet.matches) {
            return 6;
        }
        return 3;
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

    function renderPhotos() {
        if (shown < batchSize()) {
            shown = Math.min(photos.length, batchSize());
        }
        page.classList.add("is-paged");
        photos.forEach(function (photo, index) {
            photo.hidden = index >= shown;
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

    function setLightboxStatus(message) {
        if (lightboxStatus) {
            lightboxStatus.textContent = message;
        }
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

    function closeLightbox() {
        if (!lightbox || !lightboxImage) {
            return;
        }
        lightbox.hidden = true;
        document.body.classList.remove("album-lightbox-open");
        lightboxImage.removeAttribute("src");
        setLightboxStatus("");
        if (photos[current]) {
            photos[current].focus();
        }
    }

    if (moreButton) {
        moreButton.addEventListener("click", function () {
            shown = Math.min(photos.length, shown + batchSize());
            renderPhotos();
        });
    }

    photos.forEach(function (photo, index) {
        photo.addEventListener("click", function () {
            showPhoto(index);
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
                showPhoto(current - 1);
            });
        }
        if (next) {
            next.addEventListener("click", function () {
                showPhoto(current + 1);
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
            showPhoto(delta < 0 ? current + 1 : current - 1);
        }, { passive: true });
    }

    document.addEventListener("keydown", function (event) {
        if (!lightbox || lightbox.hidden) {
            return;
        }
        if (event.key === "Escape") {
            closeLightbox();
        } else if (event.key === "ArrowLeft") {
            showPhoto(current - 1);
        } else if (event.key === "ArrowRight") {
            showPhoto(current + 1);
        }
    });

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
}());
