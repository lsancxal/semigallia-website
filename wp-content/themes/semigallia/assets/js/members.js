(function () {
    const section = document.querySelector(".members");
    if (!section) {
        return;
    }

    const cards = [...section.querySelectorAll(".member-card")];
    const toggle = section.querySelector(".members__toggle");
    const label = section.querySelector(".members__toggle-label");
    const more = section.querySelector(".members__more");
    const desktop = window.matchMedia("(min-width: 1100px)");
    const tablet = window.matchMedia("(min-width: 768px)");
    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)");
    let expanded = false;

    function initialCount() {
        const columns = desktop.matches ? 3 : (tablet.matches ? 2 : 1);
        return columns * 2;
    }

    function render() {
        const total = cards.length;
        const shown = expanded ? total : Math.min(total, initialCount());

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
            more.hidden = total <= initialCount();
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

    desktop.addEventListener("change", render);
    tablet.addEventListener("change", render);
    render();
})();
