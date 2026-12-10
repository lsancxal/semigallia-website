(function () {
    const section = document.querySelector(".events");
    if (!section) {
        return;
    }

    const cards = [...section.querySelectorAll(".event-card")];
    const toggle = section.querySelector(".semigallia-toggle");
    const label = section.querySelector(".semigallia-toggle__label");
    const more = section.querySelector(".events__more");
    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)");
    const initialCount = 3;
    let expanded = false;

    function render() {
        const total = cards.length;
        const shown = expanded ? total : Math.min(total, initialCount);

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
            more.hidden = total <= initialCount;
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

    render();
}());
