(function () {
    const desktop = window.matchMedia("(min-width: 1100px)");
    const tablet = window.matchMedia("(min-width: 768px)");
    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)");

    function bindSection(section, config) {
        const cards = [...section.querySelectorAll(config.cards)];
        const toggle = section.querySelector(config.toggle);
        const label = section.querySelector(config.label);
        const more = section.querySelector(config.more);
        let expanded = false;

        function render() {
            const total = cards.length;
            const limit = config.initialCount();
            const shown = expanded ? total : Math.min(total, limit);

            cards.forEach(function (card, index) {
                card.hidden = index >= shown;
            });
            section.classList.add("is-paged");
            section.classList.toggle("is-expanded", expanded);

            if (toggle) {
                toggle.setAttribute("aria-expanded", expanded ? "true" : "false");
            }
            if (label && toggle) {
                label.textContent = expanded
                    ? toggle.dataset.labelExpanded
                    : toggle.dataset.labelCollapsed;
            }
            if (more) {
                more.hidden = total <= limit;
            }
        }

        if (toggle) {
            toggle.addEventListener("click", function () {
                const wasExpanded = expanded;
                expanded = !expanded;
                render();
                if (wasExpanded) {
                    const heading = section.querySelector("h2");
                    if (heading) {
                        heading.setAttribute("tabindex", "-1");
                        heading.focus({ preventScroll: true });
                    }
                    section.scrollIntoView({
                        block: "start",
                        behavior: reduce.matches ? "auto" : "smooth"
                    });
                }
            });
        }

        if (config.watchViewport) {
            desktop.addEventListener("change", render);
            tablet.addEventListener("change", render);
        }

        render();
    }

    const members = document.querySelector(".members");
    if (members) {
        bindSection(members, {
            cards: ".member-card",
            toggle: ".members__toggle",
            label: ".members__toggle-label",
            more: ".members__more",
            watchViewport: true,
            initialCount: function () {
                const columns = desktop.matches ? 3 : (tablet.matches ? 2 : 1);
                return columns * 2;
            }
        });
    }

    const events = document.querySelector(".events");
    if (events) {
        bindSection(events, {
            cards: ".event-card",
            toggle: ".semigallia-toggle",
            label: ".semigallia-toggle__label",
            more: ".events__more",
            watchViewport: false,
            initialCount: function () {
                return 3;
            }
        });
    }
})();
