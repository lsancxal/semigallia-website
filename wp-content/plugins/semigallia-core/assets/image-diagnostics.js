(function () {
    if (typeof document === "undefined" || typeof semigalliaImageDiagnostics === "undefined") {
        return;
    }

    function noticeMarkup(type, message, descriptions, technical) {
        const title = document.createElement("p");
        title.className = "semigallia-admin-notice__title";
        title.textContent = message;
        const content = document.createElement("div");
        content.className = "semigallia-admin-notice__content";
        content.appendChild(title);
        (descriptions || []).forEach(function (description) {
            if (!description) {
                return;
            }
            const line = document.createElement("p");
            line.className = "semigallia-admin-notice__description";
            line.textContent = description;
            content.appendChild(line);
        });
        if (technical && typeof technical === "object" && Object.keys(technical).length > 0) {
            const details = document.createElement("details");
            details.className = "semigallia-admin-notice__technical";
            const summary = document.createElement("summary");
            summary.textContent = "Tehniskā informācija";
            details.appendChild(summary);
            const fields = document.createElement("dl");
            fields.className = "semigallia-admin-notice__technical-fields";
            Object.keys(technical).forEach(function (label) {
                const term = document.createElement("dt");
                term.textContent = label;
                const detail = document.createElement("dd");
                detail.textContent = technical[label] == null || technical[label] === "" ? "Nav zināms" : String(technical[label]);
                fields.appendChild(term);
                fields.appendChild(detail);
            });
            details.appendChild(fields);
            content.appendChild(details);
        }
        const notice = document.createElement("div");
        notice.className = "semigallia-admin-notice semigallia-admin-notice--" + (type === "error" ? "error" : "success") + " notice";
        notice.setAttribute("role", type === "error" ? "alert" : "status");
        notice.appendChild(content);
        return notice;
    }

    function showNotice(panel, type, message, descriptions, technical) {
        const host = panel.querySelector("[data-semigallia-image-diagnostics-notice]");
        if (!host) {
            return;
        }
        host.hidden = false;
        host.replaceChildren(noticeMarkup(type, message, descriptions, technical));
    }

    function textCell(value) {
        const cell = document.createElement("td");
        cell.textContent = value == null || value === "" ? "Nav zināms" : String(value);
        return cell;
    }

    function renderDiagnostics(panel, data) {
        const body = panel.querySelector("[data-semigallia-image-diagnostics-body]");
        if (!body || !data) {
            return;
        }

        const summary = document.createElement("dl");
        summary.className = "semigallia-image-diagnostics__summary";
        const fields = [
            ["Faila nosaukums", data.filename],
            ["Attēla ID", data.attachment_id],
            ["Oriģināla izmēri", data.original_dimensions],
            ["Oriģināla formāts", data.original_format],
            ["Oriģināla faila apjoms", data.original_filesize],
            ["Optimizācijas statuss", data.status],
            ["Pēdējā veiksmīgā optimizācija", data.optimized_at],
            ["Izmantotais kompresijas profils", data.profile],
            ["Kompresijas profila versija", data.profile_version],
            ["Pieejamie formāti", data.formats]
        ];
        fields.forEach(function (field) {
            const term = document.createElement("dt");
            term.textContent = field[0];
            const detail = document.createElement("dd");
            detail.textContent = field[1] == null || field[1] === "" ? "Nav zināms" : String(field[1]);
            summary.appendChild(term);
            summary.appendChild(detail);
        });

        body.replaceChildren(summary);

        if (data.failure && data.failure.reason) {
            const failure = document.createElement("dl");
            failure.className = "semigallia-image-diagnostics__failure-fields";
            [
                ["Pēdējās kļūdas iemesls", data.failure.reason],
                ["Neveiksmīgais apstrādes posms", data.failure.stage],
                ["Kļūdas rašanās laiks", data.failure.timestamp],
                ["Atkārtotas optimizācijas pieejamība", data.failure.retry_available ? "Pieejama" : "Nav pieejama"],
                ["Bloķēšanas iemesls", data.failure.blocking_reason],
                ["Ieteicamā darbība", data.failure.action]
            ].forEach(function (field) {
                const term = document.createElement("dt");
                term.textContent = field[0];
                const detail = document.createElement("dd");
                detail.textContent = field[1] == null || field[1] === "" ? "Nav zināms" : String(field[1]);
                failure.appendChild(term);
                failure.appendChild(detail);
            });
            body.appendChild(failure);
            if (data.failure.technical && Object.keys(data.failure.technical).length > 0) {
                const details = document.createElement("details");
                details.className = "semigallia-image-diagnostics__failure";
                const summaryLabel = document.createElement("summary");
                summaryLabel.textContent = "Tehniskā informācija";
                details.appendChild(summaryLabel);
                const technical = document.createElement("dl");
                technical.className = "semigallia-image-diagnostics__failure-fields";
                Object.keys(data.failure.technical).forEach(function (label) {
                    const term = document.createElement("dt");
                    term.textContent = label;
                    const detail = document.createElement("dd");
                    detail.textContent = data.failure.technical[label] == null || data.failure.technical[label] === "" ? "Nav zināms" : String(data.failure.technical[label]);
                    technical.appendChild(term);
                    technical.appendChild(detail);
                });
                details.appendChild(technical);
                body.appendChild(details);
            }
        }

        (data.groups || []).forEach(function (group) {
            const heading = document.createElement("h3");
            heading.textContent = group.label;
            body.appendChild(heading);
            const table = document.createElement("table");
            table.className = "semigallia-image-diagnostics__table widefat striped";
            const head = document.createElement("thead");
            const headRow = document.createElement("tr");
            ["Izmērs", "Formāts", "Kvalitāte", "Faila apjoms", "Statuss"].forEach(function (label) {
                const cell = document.createElement("th");
                cell.scope = "col";
                cell.textContent = label;
                headRow.appendChild(cell);
            });
            head.appendChild(headRow);
            table.appendChild(head);
            const bodyRows = document.createElement("tbody");
            (group.rows || []).forEach(function (row) {
                const tr = document.createElement("tr");
                const size = row.size + (row.filename && row.filename !== "Nav zināms" ? " · " + row.filename : "");
                tr.appendChild(textCell(size));
                tr.appendChild(textCell(row.format));
                tr.appendChild(textCell(row.quality));
                tr.appendChild(textCell(row.filesize));
                let status = row.status || "Nav zināms";
                if (row.shared) {
                    status += ". " + row.shared;
                }
                if (row.retain_reason) {
                    status += " " + row.retain_reason;
                }
                if (row.dimensions && row.dimensions !== "Nav zināms") {
                    status += " (" + row.dimensions + ")";
                }
                tr.appendChild(textCell(status));
                bodyRows.appendChild(tr);
            });
            table.appendChild(bodyRows);
            body.appendChild(table);
        });

        const compareButton = panel.querySelector("[data-semigallia-compare-formats]");
        const compareHelp = panel.querySelector("[data-semigallia-compare-unavailable]");
        if (compareButton) {
            compareButton.hidden = !data.can_compare;
            compareButton.disabled = !data.can_compare;
        }
        if (compareHelp) {
            compareHelp.hidden = !data.compare_unavailable;
            compareHelp.textContent = data.compare_unavailable || "";
        }
    }

    function request(action, panel, extra) {
        const params = new URLSearchParams();
        params.set("action", action);
        params.set("nonce", semigalliaImageDiagnostics.nonce);
        params.set("attachment_id", panel.getAttribute("data-attachment-id") || "0");
        params.set("context", panel.getAttribute("data-context") || "");
        Object.keys(extra || {}).forEach(function (key) {
            params.set(key, extra[key]);
        });
        return fetch(semigalliaImageDiagnostics.ajaxUrl, {
            method: "POST",
            credentials: "same-origin",
            headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
            body: params.toString()
        }).then(function (response) {
            return response.json();
        });
    }

    function loadDiagnostics(panel) {
        const attachmentId = Number(panel.getAttribute("data-attachment-id") || "0");
        if (attachmentId < 1) {
            return;
        }
        request("semigallia_image_diagnostics", panel).then(function (payload) {
            if (payload && payload.success) {
                renderDiagnostics(panel, payload.data);
            } else {
                showNotice(panel, "error", (payload && payload.data && payload.data.message) || "Optimizācijas informāciju neizdevās ielādēt.");
            }
        }).catch(function () {
            showNotice(panel, "error", "Optimizācijas informāciju neizdevās ielādēt.");
        });
    }

    function bindPanel(panel) {
        if (panel.getAttribute("data-semigallia-image-diagnostics-bound") === "1") {
            return;
        }
        panel.setAttribute("data-semigallia-image-diagnostics-bound", "1");
        const details = panel.querySelector("details");
        if (details) {
            details.addEventListener("toggle", function () {
                if (details.open) {
                    loadDiagnostics(panel);
                }
            });
        }

        const reoptimize = panel.querySelector("[data-semigallia-reoptimize]");
        if (reoptimize) {
            reoptimize.addEventListener("click", function () {
                if (reoptimize.disabled) {
                    return;
                }
                reoptimize.disabled = true;
                const original = reoptimize.textContent;
                reoptimize.textContent = "Notiek optimizācija…";
                request("semigallia_reoptimize_image", panel, { operation: "reoptimize" }).then(function (payload) {
                    const data = payload && payload.data ? payload.data : {};
                    if (payload && payload.success) {
                        showNotice(panel, "success", data.message || "Attēls veiksmīgi optimizēts.");
                        if (data.diagnostics) {
                            renderDiagnostics(panel, data.diagnostics);
                        }
                    } else {
                        showNotice(
                            panel,
                            "error",
                            data.title || data.message || "Attēla optimizācija neizdevās. Precīzu kļūdas iemeslu neizdevās noteikt.",
                            data.descriptions || [],
                            data.technical || {}
                        );
                        if (data.diagnostics) {
                            renderDiagnostics(panel, data.diagnostics);
                        }
                    }
                }).catch(function () {
                    showNotice(panel, "error", "Neizdevās saņemt atbildi no servera. Optimizācijas rezultātu nevar apstiprināt.");
                    loadDiagnostics(panel);
                }).finally(function () {
                    reoptimize.disabled = false;
                    reoptimize.textContent = original;
                });
            });
        }

        const compare = panel.querySelector("[data-semigallia-compare-formats]");
        if (compare) {
            compare.addEventListener("click", function () {
                if (compare.disabled) {
                    return;
                }
                compare.disabled = true;
                request("semigallia_compare_image_formats", panel, { width: "768" }).then(function (payload) {
                    const host = panel.querySelector("[data-semigallia-image-compare]");
                    const data = payload && payload.data ? payload.data : {};
                    if (!host) {
                        return;
                    }
                    host.hidden = false;
                    host.replaceChildren();
                    if (!payload || !payload.success) {
                        showNotice(panel, "error", data.message || "Formātu salīdzināšana nav pieejama.");
                        return;
                    }
                    const table = document.createElement("table");
                    table.className = "semigallia-image-diagnostics__table widefat striped";
                    const head = document.createElement("tr");
                    ["Formāts", "Izmēri", "Faila apjoms", "Ietaupījums", "Apstrādes laiks"].forEach(function (label) {
                        const cell = document.createElement("th");
                        cell.textContent = label;
                        head.appendChild(cell);
                    });
                    table.appendChild(head);
                    (data.rows || []).forEach(function (row) {
                        const tr = document.createElement("tr");
                        tr.appendChild(textCell(row.format));
                        tr.appendChild(textCell(row.dimensions));
                        tr.appendChild(textCell(row.filesize));
                        tr.appendChild(textCell(row.savings));
                        tr.appendChild(textCell(row.duration));
                        table.appendChild(tr);
                        if (row.preview) {
                            const preview = document.createElement("img");
                            preview.src = row.preview;
                            preview.alt = row.format + " priekšskatījums";
                            preview.className = "semigallia-image-diagnostics__preview";
                            host.appendChild(preview);
                        }
                    });
                    host.appendChild(table);
                    if (data.message) {
                        const help = document.createElement("p");
                        help.className = "description";
                        help.textContent = data.message;
                        host.appendChild(help);
                    }
                }).finally(function () {
                    compare.disabled = false;
                });
            });
        }
    }

    function syncFromPicker(panel) {
        const picker = panel.closest("[data-semigallia-media]") || panel.parentElement;
        const input = picker ? picker.querySelector("[data-semigallia-media-input]") : null;
        if (!input) {
            return;
        }
        const update = function () {
            const id = Number(input.value || "0");
            panel.setAttribute("data-attachment-id", String(id > 0 ? id : 0));
            panel.hidden = id < 1;
        };
        input.addEventListener("change", update);
        update();
    }

    document.querySelectorAll("[data-semigallia-image-diagnostics]").forEach(function (panel) {
        bindPanel(panel);
        syncFromPicker(panel);
    });

    const photoSelect = document.querySelector("[data-semigallia-album-photo-diagnostics-select]");
    const photoPanel = document.querySelector("[data-semigallia-album-photo-diagnostics] [data-semigallia-image-diagnostics]");
    if (photoSelect && photoPanel) {
        photoSelect.addEventListener("change", function () {
            const id = Number(photoSelect.value || "0");
            photoPanel.setAttribute("data-attachment-id", String(id > 0 ? id : 0));
            photoPanel.hidden = id < 1;
            const details = photoPanel.querySelector("details");
            if (details) {
                details.open = false;
            }
        });
    }
})();
