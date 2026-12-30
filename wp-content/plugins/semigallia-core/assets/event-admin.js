(function () {
    const form = document.getElementById("post");
    if (!form || !form.querySelector("[data-semigallia-event-dates]")) {
        return;
    }

    const nativeTitle = document.getElementById("title");
    const latvianName = document.getElementById("semigallia-event-name-lv");
    if (nativeTitle && latvianName) {
        nativeTitle.value = latvianName.value;
        nativeTitle.removeAttribute("name");
        latvianName.addEventListener("input", function () {
            nativeTitle.value = latvianName.value;
        });
    }

    const errorBox = document.getElementById("semigallia-event-errors");

    function parseDate(value) {
        const trimmed = value.trim();
        if (trimmed === "") {
            return { empty: true, valid: true, key: "" };
        }
        const match = /^(\d{2}):(\d{2}):(\d{4})$/.exec(trimmed);
        if (!match) {
            return { empty: false, valid: false, reason: "format", key: "" };
        }
        const day = Number(match[1]);
        const month = Number(match[2]);
        const year = Number(match[3]);
        const date = new Date(year, month - 1, day);
        const exists = date.getFullYear() === year && date.getMonth() === month - 1 && date.getDate() === day;
        if (!exists) {
            return { empty: false, valid: false, reason: "calendar", key: "" };
        }
        return {
            empty: false,
            valid: true,
            key: String(year).padStart(4, "0") + "-" + String(month).padStart(2, "0") + "-" + String(day).padStart(2, "0")
        };
    }

    function showErrors(messages) {
        if (!errorBox) {
            window.alert(messages.join(" "));
            return;
        }
        const title = errorBox.querySelector(".semigallia-admin-notice__title");
        const content = errorBox.querySelector(".semigallia-admin-notice__content");
        if (!title || !content) {
            window.alert(messages.join(" "));
            return;
        }
        title.textContent = messages[0] || "";
        content.querySelectorAll(".semigallia-admin-notice__description").forEach(function (line) {
            line.remove();
        });
        messages.slice(1).forEach(function (message) {
            const line = document.createElement("p");
            line.className = "semigallia-admin-notice__description";
            line.textContent = message;
            content.appendChild(line);
        });
        errorBox.hidden = false;
        errorBox.scrollIntoView({ block: "nearest" });
    }

    form.addEventListener("submit", function (event) {
        const startInput = document.getElementById("semigallia-event-start");
        const endInput = document.getElementById("semigallia-event-end");
        if (!startInput || !endInput) {
            return;
        }

        const start = parseDate(startInput.value);
        const end = parseDate(endInput.value);
        const messages = [];

        if (!start.valid && start.reason === "format") {
            messages.push("Sākuma datums nav formātā DD:MM:GGGG.");
        } else if (!start.valid) {
            messages.push("Sākuma datums kalendārā neeksistē.");
        }
        if (!end.valid && end.reason === "format") {
            messages.push("Beigu datums nav formātā DD:MM:GGGG.");
        } else if (!end.valid) {
            messages.push("Beigu datums kalendārā neeksistē.");
        }
        if (start.valid && !start.empty && end.valid && !end.empty && end.key < start.key) {
            messages.push("Beigu datums nevar būt agrāks par sākuma datumu.");
        }

        const submitter = event.submitter;
        const status = document.getElementById("hidden_post_status");
        const publishing = Boolean(
            submitter
            && submitter.id === "publish"
            && (submitter.name === "publish" || (status && status.value === "publish"))
        );
        if (publishing) {
            const title = document.getElementById("semigallia-event-name-lv");
            const nameEn = document.getElementById("semigallia-event-name-en");
            const placeLv = document.getElementById("semigallia-event-place-lv");
            const placeEn = document.getElementById("semigallia-event-place-en");
            const missing = [title, nameEn, placeLv, placeEn].some(function (field) {
                return !field || field.value.trim() === "";
            }) || start.empty || !start.valid;
            if (missing) {
                messages.push("Pasākums netika publicēts, jo nav aizpildīti visi obligātie lauki.");
            }
        }

        if (messages.length) {
            event.preventDefault();
            showErrors(messages);
        } else if (errorBox) {
            errorBox.hidden = true;
        }
    });
}());
