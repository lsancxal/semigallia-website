(function () {
    const desktop = window.matchMedia("(min-width: 1100px)");
    const tablet = window.matchMedia("(min-width: 768px)");
    const section = document.querySelector(".gallery");
    if (!section) {
        return;
    }

    const cards = [...section.querySelectorAll(".album-card")];
    const toggle = section.querySelector(".gallery__toggle");
    const label = section.querySelector(".gallery__toggle-label");
    const more = section.querySelector(".gallery__more");
    let expanded = false;

    function initialCount() {
        if (desktop.matches) {
            return 3;
        }
        if (tablet.matches) {
            return 2;
        }
        return 1;
    }

    function loadCover(card) {
        const image = card.querySelector("img[data-src]");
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

    function render() {
        const shown = expanded ? cards.length : Math.min(cards.length, initialCount());
        section.classList.add("is-paged");
        section.classList.toggle("is-expanded", expanded);
        cards.forEach(function (card, index) {
            card.hidden = index >= shown;
            if (index < shown) {
                loadCover(card);
            }
        });
        if (toggle) {
            toggle.setAttribute("aria-expanded", expanded ? "true" : "false");
        }
        if (label && toggle) {
            label.textContent = expanded ? toggle.dataset.labelExpanded : toggle.dataset.labelCollapsed;
        }
        if (more) {
            more.hidden = cards.length <= initialCount();
        }
    }

    if (toggle) {
        toggle.addEventListener("click", function () {
            expanded = !expanded;
            render();
            if (!expanded) {
                const heading = section.querySelector("h2");
                if (heading) {
                    heading.setAttribute("tabindex", "-1");
                    heading.focus({ preventScroll: true });
                }
                section.scrollIntoView({ block: "start" });
            }
        });
    }

    desktop.addEventListener("change", render);
    tablet.addEventListener("change", render);
    render();
}());
