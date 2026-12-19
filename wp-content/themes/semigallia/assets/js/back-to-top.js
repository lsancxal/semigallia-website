(function () {
    const button = document.querySelector(".back-to-top");
    if (!button) {
        return;
    }

    const hero = document.querySelector(".hero");
    const sentinel = hero || document.querySelector(".site-header");
    const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    let pastHero = false;
    let hideTimer = 0;

    function setVisible(visible) {
        window.clearTimeout(hideTimer);

        if (visible) {
            button.hidden = false;
            button.removeAttribute("aria-hidden");
            window.requestAnimationFrame(function () {
                button.classList.add("is-visible");
            });
            return;
        }

        if (document.activeElement === button) {
            return;
        }

        button.classList.remove("is-visible");
        const finish = function () {
            if (!button.classList.contains("is-visible") && document.activeElement !== button) {
                button.hidden = true;
                button.setAttribute("aria-hidden", "true");
            }
        };

        if (reduceMotion.matches) {
            finish();
            return;
        }

        hideTimer = window.setTimeout(finish, 200);
    }

    function sync() {
        setVisible(pastHero || document.activeElement === button);
    }

    if (sentinel && "IntersectionObserver" in window) {
        const observer = new IntersectionObserver(function (entries) {
            const entry = entries[0];
            if (!entry) {
                return;
            }
            pastHero = !entry.isIntersecting && entry.boundingClientRect.bottom <= 0;
            sync();
        });
        observer.observe(sentinel);
    }

    button.addEventListener("click", function () {
        const top = document.getElementById("main") || document.querySelector(".skip-link");
        window.scrollTo({
            top: 0,
            behavior: reduceMotion.matches ? "auto" : "smooth",
        });
        if (top instanceof HTMLElement) {
            if (!top.hasAttribute("tabindex")) {
                top.setAttribute("tabindex", "-1");
            }
            top.focus({ preventScroll: true });
        }
    });

    button.addEventListener("blur", sync);
}());
