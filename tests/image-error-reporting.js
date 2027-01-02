/**
 * Standalone checks for diagnostics error rendering.
 *
 * Run with:
 * node tests/image-error-reporting.js
 */

const fs = require("fs");
const path = require("path");

const root = path.dirname(__dirname);
const js = fs.readFileSync(path.join(root, "wp-content/plugins/semigallia-core/assets/image-diagnostics.js"), "utf8");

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

assertSame(true, js.includes("Pēdējās kļūdas iemesls"), "the diagnostics panel shows the last failure reason");
assertSame(true, js.includes("Neveiksmīgais apstrādes posms"), "the diagnostics panel shows the failed processing stage");
assertSame(true, js.includes("Kļūdas rašanās laiks"), "the diagnostics panel shows the error time");
assertSame(true, js.includes("Atkārtotas optimizācijas pieejamība"), "the diagnostics panel shows retry availability");
assertSame(true, js.includes("Bloķēšanas iemesls"), "the diagnostics panel shows the blocking reason");
assertSame(true, js.includes("Ieteicamā darbība"), "the diagnostics panel shows the recommended action");
assertSame(true, js.includes("Tehniskā informācija"), "technical details stay collapsed behind the shared disclosure label");
assertSame(true, js.includes("data.descriptions"), "AJAX failures render the structured descriptions");
assertSame(true, js.includes("data.technical"), "AJAX failures can render technical details returned by the server");
assertSame(true, js.includes("Neizdevās saņemt atbildi no servera. Optimizācijas rezultātu nevar apstiprināt."), "a network failure uses the required Latvian sentence");
assertSame(false, js.includes("Tiek izmantota iepriekšējā attēla versija."), "a failed reoptimization no longer claims a previous version without verification");
assertSame(true, js.includes("renderDiagnostics(panel, data.diagnostics)"), "a failed reoptimization refreshes the diagnostics payload");
assertSame(true, js.includes("loadDiagnostics(panel)"), "a network failure reloads diagnostics without a page refresh");

if (failures > 0) {
    console.error(failures + " check(s) failed.");
    process.exit(1);
}

console.log("All image error reporting script checks passed.");
