(function () {
    const desktop = window.matchMedia("(min-width: 1100px)");
    const tablet = window.matchMedia("(min-width: 768px)");
    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)");

    function bindSection(section, config) {
        const cards = [...section.querySelectorAll(config.cards)];
        const toggle = section.querySelector(config.toggle);
        const label = section.querySelector(config.label);
        const more = section.querySelector(config.more);
        const grid = config.animate ? section.querySelector(config.grid) : null;
        let expanded = false;
        let motionId = 0;
        let motionTimer = 0;
        let motions = [];

        function loadCardImage(card) {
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

        function shownCount() {
            return expanded ? cards.length : Math.min(cards.length, config.initialCount());
        }

        function updateChrome() {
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
                more.hidden = cards.length <= config.initialCount();
            }
        }

        function resetCards() {
            const shown = shownCount();
            cards.forEach(function (card, index) {
                card.hidden = index >= shown;
                card.inert = false;
                card.style.opacity = "";
                card.style.height = "";
                card.removeAttribute("aria-hidden");
                if (index < shown) {
                    loadCardImage(card);
                }
            });
        }

        function clearGrid() {
            if (!grid) {
                return;
            }
            grid.style.height = "";
            grid.style.overflow = "";
            grid.style.alignContent = "";
        }

        function stopMotions() {
            motions.forEach(function (animation) {
                animation.cancel();
            });
            motions = [];
        }

        function clearTimer() {
            window.clearTimeout(motionTimer);
            motionTimer = 0;
        }

        function render() {
            motionId += 1;
            clearTimer();
            stopMotions();
            clearGrid();
            resetCards();
            updateChrome();
        }

        function restoreSectionScroll() {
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

        function finish(id) {
            if (id !== motionId) {
                return;
            }
            clearTimer();
            motionId += 1;
            resetCards();
            clearGrid();
            stopMotions();
        }

        function holdFrame() {
            if (!grid || motions.length === 0) {
                return;
            }
            const limit = config.initialCount();
            grid.style.height = grid.getBoundingClientRect().height + "px";
            grid.style.overflow = "hidden";
            grid.style.alignContent = "start";
            cards.forEach(function (card, index) {
                if (index >= limit && !card.hidden) {
                    card.style.opacity = getComputedStyle(card).opacity;
                }
            });
            stopMotions();
        }

        function extraCards() {
            const limit = config.initialCount();
            return cards.filter(function (card, index) {
                return index >= limit;
            });
        }

        function lockInitialCards() {
            const limit = config.initialCount();
            cards.forEach(function (card, index) {
                if (index < limit && !card.hidden) {
                    card.style.height = card.getBoundingClientRect().height + "px";
                }
            });
        }

        function play(nextExpanded) {
            holdFrame();
            clearTimer();
            const id = ++motionId;
            expanded = nextExpanded;
            updateChrome();

            if (!nextExpanded) {
                restoreSectionScroll();
            }

            const extras = extraCards();
            if (nextExpanded) {
                extras.forEach(loadCardImage);
            }
            const canAnimate = grid && extras.length > 0 && !reduce.matches && typeof grid.animate === "function";
            if (!canAnimate) {
                finish(id);
                return;
            }

            lockInitialCards();
            const from = grid.getBoundingClientRect().height;
            grid.style.overflow = "hidden";
            grid.style.alignContent = "start";
            grid.style.height = from + "px";

            extras.forEach(function (card) {
                if (card.hidden) {
                    card.style.opacity = "0";
                } else if (card.style.opacity === "") {
                    card.style.opacity = "1";
                }
                card.hidden = false;
                card.inert = true;
                card.setAttribute("aria-hidden", "true");
            });

            grid.style.height = "auto";
            if (!nextExpanded) {
                extras.forEach(function (card) {
                    card.hidden = true;
                });
            }
            const target = grid.getBoundingClientRect().height;
            if (!nextExpanded) {
                extras.forEach(function (card) {
                    card.hidden = false;
                });
            }
            grid.style.height = from + "px";
            void grid.offsetHeight;

            const heightMs = nextExpanded ? 450 : 350;
            const fadeMs = nextExpanded ? 350 : 300;
            const heightAnimation = grid.animate(
                [
                    { height: from + "px" },
                    { height: target + "px" }
                ],
                { duration: heightMs, easing: "ease-in-out", fill: "forwards" }
            );
            motions.push(heightAnimation);
            extras.forEach(function (card) {
                motions.push(card.animate(
                    [
                        { opacity: Number(card.style.opacity) },
                        { opacity: nextExpanded ? 1 : 0 }
                    ],
                    { duration: fadeMs, easing: "ease-in-out", fill: "forwards" }
                ));
            });

            heightAnimation.onfinish = function () {
                finish(id);
            };
            motionTimer = window.setTimeout(function () {
                finish(id);
            }, heightMs + 80);
        }

        if (toggle) {
            toggle.addEventListener("click", function () {
                play(!expanded);
            });
        }

        if (config.watchViewport) {
            desktop.addEventListener("change", render);
            tablet.addEventListener("change", render);
        }

        if (config.animate) {
            reduce.addEventListener("change", function () {
                if (reduce.matches) {
                    render();
                }
            });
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
            grid: ".members__grid",
            animate: true,
            watchViewport: true,
            initialCount: function () {
                return desktop.matches ? 3 : 2;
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
            grid: ".events__list",
            animate: true,
            watchViewport: false,
            initialCount: function () {
                return 3;
            }
        });
    }

    const gallery = document.querySelector(".gallery");
    if (gallery) {
        bindSection(gallery, {
            cards: ".album-card",
            toggle: ".gallery__toggle",
            label: ".gallery__toggle-label",
            more: ".gallery__more",
            grid: ".gallery__grid",
            animate: true,
            watchViewport: true,
            initialCount: function () {
                if (desktop.matches) {
                    return 3;
                }
                if (tablet.matches) {
                    return 2;
                }
                return 1;
            }
        });
    }
})();
