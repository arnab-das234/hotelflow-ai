// Build TOC entries with placeholder page "1" (pass 1 — stabilizes layout).
const fs = require("fs");
const h = JSON.parse(fs.readFileSync("/tmp/headings.json", "utf8"));
const e = h.map(x => ({ level: x.level, text: x.text, page: "1" }));
fs.writeFileSync("/tmp/toc_entries.json", JSON.stringify(e));
console.log("Wrote", e.length, "placeholder entries (page=1) to /tmp/toc_entries.json");
