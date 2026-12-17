// Dump the ordered heading list (level 1-2 only) from the content blocks.
const B = require("./hotelflow_content.js");
const out = B.filter(b => b.t === "h1" || b.t === "h2")
            .map(b => ({ level: b.t === "h1" ? 1 : 2, text: b.text }));
const fs = require("fs");
fs.writeFileSync("/tmp/headings.json", JSON.stringify(out));
console.log("Dumped", out.length, "headings (levels 1-2) to /tmp/headings.json");
