"use strict";

const fs = require("fs");
const path = require("path");
const vm = require("vm");

const root = path.join(__dirname, "..");
const script = fs.readFileSync(path.join(root, "wp-content/plugins/semigallia-core/assets/admin.js"), "utf8");

let failures = 0;

function assertSame(expected, actual, label) {
    if (expected === actual) {
        console.log("ok  " + label);
        return;
    }
    failures += 1;
    console.log("fail  " + label);
    console.log("  expected " + JSON.stringify(expected));
    console.log("  actual   " + JSON.stringify(actual));
}

function createNode(tag, attrs) {
    const node = {
        tagName: String(tag || "div").toUpperCase(),
        attributes: Object.assign({}, attrs || {}),
        children: [],
        parentNode: null,
        listeners: {},
        style: {},
        hidden: Boolean(attrs && Object.prototype.hasOwnProperty.call(attrs, "hidden")),
        disabled: Boolean(attrs && Object.prototype.hasOwnProperty.call(attrs, "disabled")),
        open: Boolean(attrs && Object.prototype.hasOwnProperty.call(attrs, "open")),
        value: attrs && attrs.value != null ? String(attrs.value) : "",
        textContent: "",
        type: attrs && attrs.type ? attrs.type : "",
        checked: Boolean(attrs && Object.prototype.hasOwnProperty.call(attrs, "checked")),
        dataset: {},
        classList: {
            add: function () {}
        },
        addEventListener: function (type, handler) {
            this.listeners[type] = this.listeners[type] || [];
            this.listeners[type].push(handler);
        },
        dispatch: function (type, extra) {
            const event = Object.assign({
                type: type,
                target: this,
                preventDefault: function () {
                    event.defaultPrevented = true;
                },
                defaultPrevented: false
            }, extra || {});
            (this.listeners[type] || []).forEach(function (handler) {
                handler(event);
            });
            return event;
        },
        dispatchEvent: function (event) {
            return this.dispatch(event && event.type ? event.type : event, event);
        },
        setAttribute: function (name, value) {
            this.attributes[name] = String(value);
            if (name === "hidden") {
                this.hidden = true;
            }
        },
        removeAttribute: function (name) {
            delete this.attributes[name];
            if (name === "src") {
                this.src = "";
            }
            if (name === "hidden") {
                this.hidden = false;
            }
            if (name === "aria-invalid") {
                delete this.attributes[name];
            }
        },
        getAttribute: function (name) {
            return Object.prototype.hasOwnProperty.call(this.attributes, name) ? this.attributes[name] : null;
        },
        hasAttribute: function (name) {
            return Object.prototype.hasOwnProperty.call(this.attributes, name);
        },
        closest: function (selector) {
            let current = this;
            while (current) {
                if (matches(current, selector)) {
                    return current;
                }
                current = current.parentNode;
            }
            return null;
        },
        querySelector: function (selector) {
            return queryAll(this, selector)[0] || null;
        },
        querySelectorAll: function (selector) {
            return queryAll(this, selector);
        },
        focus: function () {
            this.focused = true;
        },
        matches: function (selector) {
            return matches(this, selector);
        }
    };
    Object.defineProperty(node, "parentElement", {
        get: function () {
            return node.parentNode;
        }
    });
    if (attrs && attrs.id) {
        node.id = attrs.id;
    }
    if (attrs && attrs["data-crop"]) {
        node.dataset.crop = attrs["data-crop"];
    }
    return node;
}

function matches(node, selector) {
    if (selector.includes(",")) {
        return selector.split(",").some(function (part) {
            return matches(node, part.trim());
        });
    }
    if (selector === "fieldset[disabled]") {
        return node.tagName === "FIELDSET" && node.disabled;
    }
    if (selector === "fieldset input, fieldset select" || selector === "input, select") {
        return node.tagName === "INPUT" || node.tagName === "SELECT";
    }
    if (selector.startsWith("[") && selector.endsWith("]")) {
        const body = selector.slice(1, -1);
        const parts = body.split("=");
        const name = parts[0];
        if (parts.length === 1) {
            return Object.prototype.hasOwnProperty.call(node.attributes, name);
        }
        const expected = parts[1].replace(/"/g, "");
        return node.attributes[name] === expected;
    }
    return node.tagName === selector.toUpperCase();
}

function queryAll(rootNode, selector) {
    const found = [];
    function walk(node) {
        node.children.forEach(function (child) {
            if (matches(child, selector)) {
                found.push(child);
            }
            walk(child);
        });
    }
    walk(rootNode);
    return found;
}

function append(parent, child) {
    child.parentNode = parent;
    parent.children.push(child);
    return child;
}

function addFocalControls(panel, values) {
    const sliderX = append(panel, createNode("input", { type: "range", value: String(values.x), "data-semigallia-focal-x": "" }));
    const sliderY = append(panel, createNode("input", { type: "range", value: String(values.y), "data-semigallia-focal-y": "" }));
    const inputX = append(panel, createNode("input", { type: "number", value: String(values.x), "data-semigallia-focal-x-input": "" }));
    const inputY = append(panel, createNode("input", { type: "number", value: String(values.y), "data-semigallia-focal-y-input": "" }));
    append(panel, createNode("p", { "data-semigallia-focal-x-error": "", hidden: "hidden" }));
    append(panel, createNode("p", { "data-semigallia-focal-y-error": "", hidden: "hidden" }));
    const reset = append(panel, createNode("button", { type: "button", "data-semigallia-focal-reset": "" }));
    const cropReset = append(panel, createNode("button", { type: "button", "data-crop-reset": "" }));
    const fit = append(panel, createNode("select", { "data-fit": "", value: values.fit || "cover" }));
    const zoom = append(panel, createNode("input", { type: "range", value: String(values.zoom || 100), "data-semigallia-focal-zoom": "" }));
    const zoomInput = append(panel, createNode("input", { type: "number", value: String(values.zoom || 100), "data-semigallia-focal-zoom-input": "" }));
    append(panel, createNode("p", { "data-semigallia-focal-zoom-error": "", hidden: "hidden" }));
    const fieldset = append(panel, createNode("fieldset"));
    return { sliderX, sliderY, inputX, inputY, reset, cropReset, fit, zoom, zoomInput, fieldset };
}

function addEditor(form, options) {
    const picker = append(form, createNode("div", { "data-semigallia-media": "" }));
    const input = append(picker, createNode("input", {
        "data-semigallia-media-input": "",
        value: options.hasImage ? "9" : "0"
    }));
    const editor = append(picker, createNode("div", {
        "data-semigallia-positioning": "",
        "data-positioning-defaults": JSON.stringify(options.defaults),
        hidden: options.hasImage ? undefined : "hidden"
    }));
    if (!options.hasImage) {
        editor.hidden = true;
    }
    const details = append(editor, createNode("details", { class: "semigallia-positioning__details" }));
    const panel = append(details, createNode("div", { "data-semigallia-focal": "" }));
    const preview = append(panel, createNode("img", {
        "data-crop-image": "",
        "data-semigallia-media-preview": "",
        src: options.hasImage ? "https://example.test/one.jpg" : ""
    }));
    const controls = addFocalControls(panel, options.values);
    return { picker, input, editor, details, panel, preview, controls };
}

function loadAdmin(document) {
    const window = { wp: undefined };
    const context = {
        window: window,
        document: document,
        globalThis: window,
        CustomEvent: function (type, init) {
            this.type = type;
            this.bubbles = Boolean(init && init.bubbles);
        }
    };
    vm.createContext(context);
    vm.runInContext(script, context);
    return window;
}

const document = createNode("document");
document.querySelectorAll = function (selector) {
    return queryAll(document, selector);
};
document.getElementById = function () {
    return null;
};
document.addEventListener = function () {};

const form = append(document, createNode("form"));
const member = addEditor(form, {
    hasImage: true,
    defaults: { fit: "cover", x: 50, y: 18, zoom: 100 },
    values: { x: 30, y: 22, zoom: 120, fit: "cover" }
});
const contacts = addEditor(form, {
    hasImage: true,
    defaults: { fit: "cover", x: 50, y: 50, zoom: 100 },
    values: { x: 40, y: 60, zoom: 110, fit: "cover" }
});
const empty = addEditor(form, {
    hasImage: false,
    defaults: { fit: "cover", x: 50, y: 18, zoom: 100 },
    values: { x: 50, y: 18, zoom: 100, fit: "cover" }
});

const deviceEditor = append(form, createNode("div", {
    "data-semigallia-positioning": "",
    "data-positioning-defaults": JSON.stringify({ fit: "cover", x: 50, y: 50, zoom: 100 })
}));
const deviceSelect = append(deviceEditor, createNode("select", { "data-crop-device": "", value: "desktop" }));
const desktopPanel = append(deviceEditor, createNode("div", {
    "data-semigallia-focal": "",
    "data-crop": "desktop"
}));
append(desktopPanel, createNode("img", { "data-crop-image": "", src: "https://example.test/hero.jpg" }));
const desktopControls = addFocalControls(desktopPanel, { x: 44, y: 55, zoom: 100, fit: "cover" });
const tabletPanel = append(deviceEditor, createNode("div", {
    "data-semigallia-focal": "",
    "data-crop": "tablet",
    hidden: "hidden"
}));
tabletPanel.hidden = true;
const override = append(tabletPanel, createNode("input", { type: "checkbox", "data-override": "" }));
append(tabletPanel, createNode("img", { "data-crop-image": "", src: "https://example.test/hero.jpg" }));
const tabletControls = addFocalControls(tabletPanel, { x: 44, y: 55, zoom: 100, fit: "cover" });
tabletControls.fieldset.disabled = true;
tabletControls.fieldset.setAttribute("disabled", "disabled");

loadAdmin(document);

assertSame(false, member.details.open, "advanced positioning stays collapsed by default");
member.controls.inputX.value = "33";
member.controls.inputX.dispatch("input");
member.details.open = false;
assertSame("33", member.controls.inputX.value, "collapsing the editor keeps unsaved horizontal changes");
assertSame("22", member.controls.inputY.value, "collapsing the editor keeps unsaved vertical changes");

assertSame(true, empty.editor.hidden, "the editor stays hidden when no photograph is selected");
assertSame(false, member.editor.hidden, "the editor is shown when a photograph is selected");

member.controls.reset.dispatch("click");
assertSame("50", member.controls.sliderX.value, "Atjaunot centru sets the member horizontal position to 50");
assertSame("50", member.controls.sliderY.value, "Atjaunot centru sets the member vertical position to 50");

member.controls.cropReset.dispatch("click");
assertSame("50", member.controls.sliderX.value, "member default reset restores 50 percent horizontally");
assertSame("18", member.controls.sliderY.value, "member default reset restores 18 percent vertically");
assertSame("100", member.controls.zoom.value, "member default reset restores 100 percent zoom");

contacts.controls.cropReset.dispatch("click");
assertSame("50", contacts.controls.sliderY.value, "Contacts default reset restores the centered crop");
assertSame("50", member.controls.sliderX.value, "resetting Contacts does not change the member editor");
assertSame("18", member.controls.sliderY.value, "the member editor keeps its own values after another instance resets");

member.preview.src = "https://example.test/two.jpg";
member.picker.dispatchEvent({ type: "semigallia:media" });
assertSame("https://example.test/two.jpg", member.preview.src, "replacing a photograph updates the existing preview");
assertSame("18", member.controls.sliderY.value, "replacing a photograph keeps the unsaved member crop");

deviceSelect.value = "tablet";
deviceEditor.dispatch("change", { target: deviceSelect });
assertSame(true, tabletPanel.hidden === false, "switching to tablet shows the tablet panel");
assertSame(true, desktopPanel.hidden, "switching to tablet hides the desktop panel");
assertSame(true, tabletControls.fieldset.disabled, "tablet controls stay disabled until the device override is enabled");
assertSame("44", tabletControls.sliderX.value, "an inherited tablet crop starts from the desktop values");
desktopControls.inputX.value = "61";
desktopControls.inputX.dispatch("input");
deviceSelect.value = "desktop";
deviceEditor.dispatch("change", { target: deviceSelect });
assertSame("61", desktopControls.sliderX.value, "switching devices preserves unsaved desktop changes");
deviceSelect.value = "tablet";
deviceEditor.dispatch("change", { target: deviceSelect });
override.checked = true;
deviceEditor.dispatch("change", { target: override });
assertSame(false, tabletControls.fieldset.disabled, "enabling the device override unlocks the tablet controls");
tabletControls.inputY.value = "12";
tabletControls.inputY.dispatch("input");
deviceSelect.value = "desktop";
deviceEditor.dispatch("change", { target: deviceSelect });
deviceSelect.value = "tablet";
deviceEditor.dispatch("change", { target: deviceSelect });
assertSame("12", tabletControls.sliderY.value, "switching devices preserves an unsaved tablet override");
assertSame("61", desktopControls.sliderX.value, "a tablet override does not change the desktop crop");

const membersPhp = fs.readFileSync(path.join(root, "wp-content/plugins/semigallia-core/includes/members.php"), "utf8");
const contactsPhp = fs.readFileSync(path.join(root, "wp-content/plugins/semigallia-core/includes/contacts.php"), "utf8");
const heroPhp = fs.readFileSync(path.join(root, "wp-content/plugins/semigallia-core/includes/admin-hero.php"), "utf8");
const albumPhp = fs.readFileSync(path.join(root, "wp-content/plugins/semigallia-core/includes/admin-gallery.php"), "utf8");
const editorPhp = fs.readFileSync(path.join(root, "wp-content/plugins/semigallia-core/includes/image-positioning.php"), "utf8");
assertSame(true, membersPhp.includes("'devices' => true"), "the member editor enables the shared device selector");
assertSame(true, contactsPhp.includes("'devices' => true"), "the Contacts editor enables the shared device selector");
assertSame(true, heroPhp.includes("'devices' => true"), "the Hero editor keeps the shared device selector");
assertSame(true, albumPhp.includes("'devices' => true"), "the album editor keeps the shared device selector");
assertSame(true, editorPhp.includes("Dators (1440 px)"), "the shared selector keeps the desktop preview label");
assertSame(true, editorPhp.includes("Planšete (900 px)"), "the shared selector keeps the tablet preview label");
assertSame(true, editorPhp.includes("Telefons (390 px)"), "the shared selector keeps the mobile preview label");

if (failures > 0) {
    console.error(failures + " check(s) failed.");
    process.exit(1);
}

console.log("All image positioning JavaScript checks passed.");
