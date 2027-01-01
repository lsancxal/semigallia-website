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
        value: attrs && attrs.value != null ? String(attrs.value) : "",
        textContent: "",
        type: attrs && attrs.type ? attrs.type : "",
        addEventListener: function (type, handler) {
            this.listeners[type] = this.listeners[type] || [];
            this.listeners[type].push(handler);
        },
        dispatch: function (type) {
            const event = {
                type: type,
                preventDefault: function () {
                    event.defaultPrevented = true;
                },
                defaultPrevented: false
            };
            (this.listeners[type] || []).forEach(function (handler) {
                handler(event);
            });
            return event;
        },
        setAttribute: function (name, value) {
            this.attributes[name] = String(value);
        },
        removeAttribute: function (name) {
            delete this.attributes[name];
            if (name === "hidden") {
                this.hidden = false;
            }
        },
        getAttribute: function (name) {
            return Object.prototype.hasOwnProperty.call(this.attributes, name) ? this.attributes[name] : null;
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
        }
    };
    return node;
}

function matches(node, selector) {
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

function loadAdmin(document) {
    const window = { wp: undefined };
    const context = {
        window: window,
        document: document,
        globalThis: window
    };
    vm.createContext(context);
    vm.runInContext(script, context);
    return window;
}

const helperWindow = loadAdmin(undefined);
const focal = helperWindow.semigalliaFocalPoint;

assertSame(true, focal.parseFocalInput("50").ok, "a center numeric value is valid");
assertSame(0, focal.parseFocalInput("0").value, "the minimum numeric value is accepted");
assertSame(100, focal.parseFocalInput("100").value, "the maximum numeric value is accepted");
assertSame("empty", focal.parseFocalInput("").reason, "an empty numeric value is rejected");
assertSame("empty", focal.parseFocalInput("   ").reason, "a blank numeric value is rejected");
assertSame("invalid", focal.parseFocalInput("12.5").reason, "a decimal numeric value is rejected");
assertSame("invalid", focal.parseFocalInput("abc").reason, "a non-numeric value is rejected");
assertSame("range", focal.parseFocalInput("-1").reason, "a value below 0 is rejected");
assertSame("range", focal.parseFocalInput("101").reason, "a value above 100 is rejected");
assertSame("Ievadiet skaitli no 0 līdz 100.", focal.focalMessage("empty"), "the empty validation message is Latvian");
assertSame("Ievadiet veselu skaitli.", focal.focalMessage("invalid"), "the invalid validation message is Latvian");
assertSame("Vērtībai jābūt no 0 līdz 100.", focal.focalMessage("range"), "the out-of-range validation message is Latvian");
assertSame(false, focal.coverCropAxes(3600 / 2400, 3).horizontal, "a 3:2 photo has no horizontal crop in the 3:1 preview");
assertSame(true, focal.coverCropAxes(3600 / 2400, 3).vertical, "a 3:2 photo is cropped vertically in the 3:1 preview");
assertSame(true, focal.coverCropAxes(16 / 9, 1.5).horizontal, "a 16:9 photo is cropped horizontally in the 3:2 mobile frame");
assertSame(true, focal.coverCropAxes(3.5, 3).horizontal, "an ultrawide photo is cropped horizontally in the admin preview");

const document = createNode("document");
const form = append(document, createNode("form"));
const picker = append(form, createNode("div", { "data-semigallia-media": "" }));
const preview = append(picker, createNode("img", { "data-semigallia-media-preview": "" }));
const focalRoot = append(picker, createNode("div", { "data-semigallia-focal": "" }));
const sliderX = append(focalRoot, createNode("input", { type: "range", value: "40", "data-semigallia-focal-x": "" }));
const sliderY = append(focalRoot, createNode("input", { type: "range", value: "60", "data-semigallia-focal-y": "" }));
const inputX = append(focalRoot, createNode("input", { type: "number", value: "40", "data-semigallia-focal-x-input": "" }));
const inputY = append(focalRoot, createNode("input", { type: "number", value: "60", "data-semigallia-focal-y-input": "" }));
const errorX = append(focalRoot, createNode("p", { "data-semigallia-focal-x-error": "", hidden: "hidden" }));
const errorY = append(focalRoot, createNode("p", { "data-semigallia-focal-y-error": "", hidden: "hidden" }));
const reset = append(focalRoot, createNode("button", { type: "button", "data-semigallia-focal-reset": "" }));

document.querySelectorAll = function (selector) {
    return queryAll(document, selector);
};
document.getElementById = function () {
    return null;
};
document.addEventListener = function () {};

loadAdmin(document);

assertSame("40% 60%", preview.style.objectPosition, "the preview starts from the saved focal point");

sliderX.value = "15";
sliderX.dispatch("input");
assertSame("15", inputX.value, "moving the horizontal slider updates the numeric input");
assertSame("15% 60%", preview.style.objectPosition, "moving the horizontal slider updates the preview position");

sliderY.value = "85";
sliderY.dispatch("input");
assertSame("85", inputY.value, "moving the vertical slider updates the numeric input");
assertSame("15% 85%", preview.style.objectPosition, "moving the vertical slider updates the preview position");

inputX.value = "1";
inputX.dispatch("input");
assertSame("1", sliderX.value, "typing a valid horizontal value updates the slider immediately");
inputX.value = "10";
inputX.dispatch("input");
assertSame("10", sliderX.value, "continued typing is not rewritten and still syncs a valid value");
assertSame("10% 85%", preview.style.objectPosition, "a valid typed value updates the preview immediately");

inputX.value = "";
inputX.dispatch("input");
assertSame("10", sliderX.value, "an empty numeric value does not change the slider");
assertSame("10% 85%", preview.style.objectPosition, "an empty numeric value does not change the preview");
assertSame("true", inputX.getAttribute("aria-invalid"), "an empty numeric value is marked invalid");
assertSame("Ievadiet skaitli no 0 līdz 100.", errorX.textContent, "an empty numeric value shows the Latvian message");

inputX.value = "abc";
inputX.dispatch("input");
assertSame("Ievadiet veselu skaitli.", errorX.textContent, "an invalid numeric value shows the Latvian message");
assertSame("10", sliderX.value, "an invalid numeric value leaves the last valid slider value");

inputX.value = "140";
inputX.dispatch("input");
assertSame("Vērtībai jābūt no 0 līdz 100.", errorX.textContent, "an out-of-range numeric value shows the Latvian message");
assertSame("10% 85%", preview.style.objectPosition, "an out-of-range numeric value does not change the preview");

inputY.value = "0";
inputY.dispatch("input");
assertSame("0", sliderY.value, "the minimum typed value is accepted");
inputY.value = "100";
inputY.dispatch("input");
assertSame("100", sliderY.value, "the maximum typed value is accepted");

inputX.value = "25";
inputX.dispatch("input");
reset.dispatch("click");
assertSame("50", sliderX.value, "reset restores the horizontal slider to 50");
assertSame("50", sliderY.value, "reset restores the vertical slider to 50");
assertSame("50", inputX.value, "reset restores the horizontal numeric input to 50");
assertSame("50", inputY.value, "reset restores the vertical numeric input to 50");
assertSame("50% 50%", preview.style.objectPosition, "reset updates the preview immediately");

inputX.value = "";
const submitEvent = form.dispatch("submit");
assertSame(true, submitEvent.defaultPrevented, "saving is blocked while a focal value is empty");
assertSame(true, inputX.focused, "the empty focal field receives keyboard focus");

inputX.value = "50";
inputX.dispatch("input");
inputY.value = "50";
inputY.dispatch("input");
const validSubmit = form.dispatch("submit");
assertSame(false, validSubmit.defaultPrevented, "saving continues when both focal values are valid");
assertSame(0, (reset.listeners.submit || []).length, "reset does not register a form submit handler");

if (failures > 0) {
    console.error(failures + " check(s) failed.");
    process.exit(1);
}

console.log("All Hero focal JavaScript checks passed.");
