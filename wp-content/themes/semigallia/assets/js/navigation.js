(function () {
    const toggle = document.querySelector(".nav-toggle");
    const panel = document.getElementById("site-navigation");

    if (!toggle || !panel) {
        return;
    }

    const setOpen = function (open) {
        toggle.setAttribute("aria-expanded", open ? "true" : "false");
        panel.classList.toggle("is-open", open);
        document.body.classList.toggle("nav-open", open);
    };

    toggle.addEventListener("click", function () {
        setOpen(toggle.getAttribute("aria-expanded") !== "true");
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            setOpen(false);
        }
    });

    panel.querySelectorAll("a").forEach(function (link) {
        link.addEventListener("click", function () {
            if (window.matchMedia("(max-width: 1099px)").matches) {
                setOpen(false);
            }
        });
    });
}());
