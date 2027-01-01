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
        hidden: Boolean(attrs && Object.prototype.hasOwnProperty.call(attrs, "hidden")),
        value: attrs && attrs.value != null ? String(attrs.value) : "",
        textContent: attrs && attrs.textContent ? String(attrs.textContent) : "",
        src: attrs && attrs.src ? String(attrs.src) : "",
        addEventListener: function (type, handler) {
            this.listeners[type] = this.listeners[type] || [];
            this.listeners[type].push(handler);
        },
        dispatch: function (type) {
            const event = {
                type: type,
                target: this,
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
        dispatchEvent: function (event) {
            return this.dispatch(event && event.type ? event.type : event);
        },
        setAttribute: function (name, value) {
            this.attributes[name] = String(value);
        },
        hasAttribute: function (name) {
            return Object.prototype.hasOwnProperty.call(this.attributes, name);
        },
        removeAttribute: function (name) {
            delete this.attributes[name];
            if (name === "src") {
                this.src = "";
            }
            if (name === "hidden") {
                this.hidden = false;
            }
        },
        getAttribute: function (name) {
            return Object.prototype.hasOwnProperty.call(this.attributes, name) ? this.attributes[name] : null;
        },
        querySelector: function (selector) {
            return queryAll(this, selector)[0] || null;
        },
        querySelectorAll: function (selector) {
            return queryAll(this, selector);
        }
    };
    return node;
}

function matches(node, selector) {
    if (selector.includes(",")) {
        return selector.split(",").some(function (part) {
            return matches(node, part.trim());
        });
    }
    if (selector.startsWith("[") && selector.endsWith("]")) {
        return Object.prototype.hasOwnProperty.call(node.attributes, selector.slice(1, -1));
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

function createMediaApi() {
    const state = {
        opened: 0,
        created: 0,
        title: "",
        button: "",
        frame: null
    };

    function media(options) {
        state.created += 1;
        state.title = options && options.title ? options.title : "";
        state.button = options && options.button && options.button.text ? options.button.text : "";
        const handlers = {};
        const frame = {
            on: function (name, handler) {
                handlers[name] = handler;
            },
            open: function () {
                state.opened += 1;
            },
            state: function () {
                return {
                    get: function () {
                        return {
                            first: function () {
                                return {
                                    toJSON: function () {
                                        return state.selected;
                                    }
                                };
                            }
                        };
                    }
                };
            },
            choose: function (attachment) {
                state.selected = attachment;
                if (handlers.select) {
                    handlers.select();
                }
            }
        };
        state.frame = frame;
        return frame;
    }

    media.state = state;
    return media;
}

function loadPicker(withMedia) {
    const document = createNode("document");
    document.addEventListener = function () {};
    document.getElementById = function () {
        return null;
    };
    document.querySelectorAll = function (selector) {
        return queryAll(document, selector);
    };

    const picker = append(document, createNode("div", {
        "data-semigallia-media": "",
        "data-semigallia-media-title": "Izvēlieties kontaktu fotogrāfiju",
        "data-semigallia-media-button": "Izmantot šo attēlu"
    }));
    const selectButton = append(picker, createNode("button", {
        "data-semigallia-media-select": "",
        textContent: "Izvēlēties attēlu"
    }));
    const removeButton = append(picker, createNode("button", {
        "data-semigallia-media-remove": "",
        hidden: "hidden"
    }));
    const input = append(picker, createNode("input", {
        "data-semigallia-media-input": "",
        value: "0"
    }));
    const preview = append(picker, createNode("img", {
        "data-semigallia-media-preview": "",
        hidden: "hidden"
    }));

    const media = withMedia ? createMediaApi() : undefined;
    const window = { wp: media ? { media: media } : undefined };
    const context = {
        window: window,
        document: document,
        globalThis: window,
        wp: window.wp,
        CustomEvent: function (type, init) {
            this.type = type;
            this.bubbles = Boolean(init && init.bubbles);
        },
        Event: function (type, init) {
            this.type = type;
            this.bubbles = Boolean(init && init.bubbles);
        }
    };
    vm.runInContext(script, vm.createContext(context));

    return {
        window: window,
        context: context,
        selectButton: selectButton,
        removeButton: removeButton,
        input: input,
        preview: preview,
        media: media
    };
}

const delayed = loadPicker(false);
assertSame(1, (delayed.selectButton.listeners.click || []).length, "the Contacts select button is bound even when wp.media is missing at load");
delayed.selectButton.dispatch("click");
assertSame("0", delayed.input.value, "a click before the Media Library is ready does not change the stored image");

const readyMedia = createMediaApi();
delayed.window.wp = { media: readyMedia };
delayed.context.wp = delayed.window.wp;
delayed.context.window = delayed.window;
delayed.selectButton.dispatch("click");
assertSame(1, readyMedia.state.opened, "the later click opens the Media Library");
assertSame("Izvēlieties kontaktu fotogrāfiju", readyMedia.state.title, "the Contacts frame keeps the Latvian title");
assertSame("Izmantot šo attēlu", readyMedia.state.button, "the Contacts frame keeps the Latvian confirm button");
delayed.selectButton.dispatch("click");
assertSame(2, readyMedia.state.opened, "a second click reopens the same Media Library frame");
assertSame(1, readyMedia.state.created, "the Media Library frame is created once");

const selecting = loadPicker(true);
selecting.selectButton.dispatch("click");
assertSame(1, selecting.media.state.opened, "the select button opens the Media Library when wp.media is already available");
selecting.media.state.frame.choose({
    id: 42,
    url: "https://example.test/full.jpg",
    sizes: { medium: { url: "https://example.test/medium.jpg" } }
});
assertSame("42", selecting.input.value, "choosing an image stores the attachment id");
assertSame("https://example.test/medium.jpg", selecting.preview.src, "choosing an image shows the medium preview");
assertSame(false, selecting.preview.hidden, "choosing an image reveals the preview");
assertSame(false, selecting.removeButton.hidden, "choosing an image reveals the remove button");
selecting.removeButton.dispatch("click");
assertSame("0", selecting.input.value, "removing the image clears the stored id");
assertSame(true, selecting.preview.hidden, "removing the image hides the preview");
assertSame("Izvēlēties attēlu", selecting.selectButton.textContent, "the Contacts select label stays Latvian after removal");

if (failures > 0) {
    console.error(failures + " check(s) failed.");
    process.exit(1);
}

console.log("All admin media picker JavaScript checks passed.");
