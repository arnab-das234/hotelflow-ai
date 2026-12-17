// HotelFlow AI — PRD & Architecture Blueprint v1.0
// Generator: cover (R4 / GO-1), front matter (TOC), body. English, Profile A formal.

const {
  Document, Packer, Paragraph, TextRun, Table, TableRow, TableCell,
  Header, Footer, PageNumber, NumberFormat, AlignmentType, HeadingLevel,
  WidthType, BorderStyle, ShadingType, PageOrientation, TableLayoutType,
  SectionType, TableOfContents,
} = require("docx");
const fs = require("fs");
const path = require("path");
const BLOCKS = require("./hotelflow_content.js");

// ── Palette (GO-1 Graphite Orange) ─────────────────────────────────────
const C = {
  graphite: "1A2330",   // headings, cover bg
  graphiteSoft: "33414F",
  body: "000000",
  accent: "D4875A",     // orange — table headers, accents, borders
  accentLine: "D4875A",
  surface: "F6F2EE",    // code block bg
  codeBorder: "E0D6CC",
  tableInner: "E2D2C8",
  zebra: "FBF7F2",
  muted: "5A6068",
  rule: "808890",
};
const FONT_BODY = { ascii: "Times New Roman", eastAsia: "Times New Roman" };
const FONT_HEAD = { ascii: "Arial", eastAsia: "Arial" };
const FONT_CODE = { ascii: "Consolas", eastAsia: "Consolas" };

// ── Cover helpers (from design-system.md) ─────────────────────────────
const NB = { style: BorderStyle.NONE, size: 0, color: "FFFFFF" };
const noBorders = { top: NB, bottom: NB, left: NB, right: NB };
const allNoBorders = { top: NB, bottom: NB, left: NB, right: NB, insideHorizontal: NB, insideVertical: NB };
function emptyPara() { return new Paragraph({}); }

function splitTitleLines(title, charsPerLine) {
  if (title.length <= charsPerLine) return [title];
  const breakAfter = new Set([...'，。、；：！？', ...'的与和及之在于为', ...'-_—–·/', ...' \t']);
  const lines = [];
  let remaining = title;
  while (remaining.length > charsPerLine) {
    let breakAt = -1;
    for (let i = charsPerLine; i >= Math.floor(charsPerLine * 0.6); i--) {
      if (i < remaining.length && breakAfter.has(remaining[i - 1])) { breakAt = i; break; }
    }
    if (breakAt === -1) {
      const limit = Math.min(remaining.length, Math.ceil(charsPerLine * 1.3));
      for (let i = charsPerLine + 1; i < limit; i++) {
        if (breakAfter.has(remaining[i - 1])) { breakAt = i; break; }
      }
    }
    if (breakAt === -1) breakAt = charsPerLine;
    lines.push(remaining.slice(0, breakAt).trim());
    remaining = remaining.slice(breakAt).trim();
  }
  if (remaining) lines.push(remaining);
  if (lines.length > 1 && lines[lines.length - 1].length <= 2) {
    const last = lines.pop();
    lines[lines.length - 1] += last;
  }
  return lines;
}
function calcTitleLayout(title, maxWidthTwips, preferredPt = 40, minPt = 24) {
  const charWidth = (pt) => pt * 20;
  const charsPerLine = (pt) => Math.floor(maxWidthTwips / charWidth(pt));
  let titlePt = preferredPt, lines;
  while (titlePt >= minPt) {
    const cpl = charsPerLine(titlePt);
    if (cpl < 2) { titlePt -= 2; continue; }
    lines = splitTitleLines(title, cpl);
    if (lines.length <= 3) break;
    titlePt -= 2;
  }
  if (!lines || lines.length > 3) {
    lines = splitTitleLines(title, charsPerLine(minPt));
    titlePt = minPt;
  }
  return { titlePt, titleLines: lines };
}

// ── Recipe R4: Top Color Block (GO-1) ─────────────────────────────────
function buildCoverR4(config) {
  const P = config.palette;
  const padL = 1200, padR = 800;
  const availableWidth = 11906 - padL - padR;
  const { titlePt, titleLines } = calcTitleLayout(config.title, availableWidth, 40, 26);
  const titleSize = titlePt * 2;

  const titleBlockHeight = titleLines.length * (titlePt * 23 + 200);
  const englishLabelH = config.englishLabel ? (9 * 23 + 500) : 0;
  const subtitleH = config.subtitle ? (12 * 23 + 200) : 0;
  const upperContentH = englishLabelH + titleBlockHeight + subtitleH;
  const UPPER_MIN = 7500;
  const UPPER_H = Math.max(UPPER_MIN, upperContentH + 1500 + 800);
  const DIVIDER_H = 60;

  const contentEstimate = englishLabelH + titleBlockHeight + subtitleH;
  const spacerIntrinsic = 280;
  const topSpacing = Math.max(UPPER_H - contentEstimate - spacerIntrinsic - 800, 400);

  const upperBlock = new Table({
    width: { size: 100, type: WidthType.PERCENTAGE },
    layout: TableLayoutType.FIXED,
    borders: allNoBorders,
    rows: [new TableRow({
      height: { value: UPPER_H, rule: "exact" },
      children: [new TableCell({
        shading: { type: ShadingType.CLEAR, fill: P.bg },
        borders: noBorders,
        verticalAlign: "top",
        margins: { left: padL, right: padR },
        children: [
          new Paragraph({ spacing: { before: topSpacing } }),
          config.englishLabel ? new Paragraph({
            spacing: { after: 500 },
            children: [new TextRun({
              text: config.englishLabel.split("").join(" "),
              size: 18, color: P.accent, font: FONT_HEAD, characterSpacing: 60,
            })],
          }) : null,
          ...titleLines.map((line, i) => new Paragraph({
            spacing: { after: i < titleLines.length - 1 ? 100 : 200, line: Math.ceil(titlePt * 23), lineRule: "atLeast" },
            children: [new TextRun({ text: line, size: titleSize, bold: true, color: P.titleColor, font: FONT_HEAD })],
          })),
          config.subtitle ? new Paragraph({
            spacing: { after: 100, line: 360, lineRule: "atLeast" },
            children: [new TextRun({ text: config.subtitle, size: 24, color: P.subtitleColor, font: FONT_HEAD })],
          }) : null,
        ].filter(Boolean),
      })],
    })],
  });

  const divider = new Table({
    width: { size: 100, type: WidthType.PERCENTAGE },
    borders: allNoBorders,
    rows: [new TableRow({
      height: { value: DIVIDER_H, rule: "exact" },
      children: [new TableCell({ borders: noBorders, shading: { type: ShadingType.CLEAR, fill: P.accent }, children: [emptyPara()] })],
    })],
  });

  const lowerContent = [
    new Paragraph({ spacing: { before: 800 } }),
    ...(config.metaLines || []).map(line => new Paragraph({
      indent: { left: padL }, spacing: { after: 120, line: 320 },
      children: [new TextRun({ text: line, size: 24, color: P.metaColor, font: FONT_BODY })],
    })),
    new Paragraph({ spacing: { before: 1800 } }),
    new Paragraph({
      indent: { left: padL },
      children: [
        new TextRun({ text: config.footerLeft || "", size: 22, color: "909090", font: FONT_HEAD }),
        new TextRun({ text: "          " }),
        new TextRun({ text: config.footerRight || "", size: 22, color: "909090", font: FONT_HEAD }),
      ],
    }),
  ];

  return [new Table({
    width: { size: 100, type: WidthType.PERCENTAGE },
    layout: TableLayoutType.FIXED,
    borders: allNoBorders,
    rows: [new TableRow({
      height: { value: 16838, rule: "exact" },
      children: [new TableCell({
        shading: { type: ShadingType.CLEAR, fill: "FFFFFF" },
        borders: noBorders, verticalAlign: "top",
        children: [upperBlock, divider, ...lowerContent],
      })],
    })],
  })];
}

// ── Inline rich text: **bold** and `code` ─────────────────────────────
function rich(text) {
  const runs = [];
  const re = /(\*\*[^*]+\*\*|`[^`]+`)/g;
  let last = 0, m;
  while ((m = re.exec(text)) !== null) {
    if (m.index > last) runs.push(new TextRun({ text: text.slice(last, m.index), size: 24, color: C.body, font: FONT_BODY }));
    const tok = m[0];
    if (tok.startsWith("**")) runs.push(new TextRun({ text: tok.slice(2, -2), bold: true, size: 24, color: C.body, font: FONT_BODY }));
    else runs.push(new TextRun({ text: tok.slice(1, -1), size: 22, color: C.graphite, font: FONT_CODE }));
    last = m.index + tok.length;
  }
  if (last < text.length) runs.push(new TextRun({ text: text.slice(last), size: 24, color: C.body, font: FONT_BODY }));
  if (runs.length === 0) runs.push(new TextRun({ text, size: 24, color: C.body, font: FONT_BODY }));
  return runs;
}

// ── Block renderers ───────────────────────────────────────────────────
function rH1(text) {
  return new Paragraph({
    heading: HeadingLevel.HEADING_1, alignment: AlignmentType.CENTER, keepNext: true,
    spacing: { before: 360, after: 180, line: 312 },
    border: { bottom: { style: BorderStyle.SINGLE, size: 8, color: C.accent, space: 6 } },
    children: [new TextRun({ text, bold: true, size: 32, color: C.graphite, font: FONT_HEAD })],
  });
}
function rH2(text) {
  return new Paragraph({
    heading: HeadingLevel.HEADING_2, keepNext: true,
    spacing: { before: 300, after: 120, line: 312 },
    children: [new TextRun({ text, bold: true, size: 28, color: C.graphite, font: FONT_HEAD })],
  });
}
function rH3(text) {
  return new Paragraph({
    heading: HeadingLevel.HEADING_3, keepNext: true,
    spacing: { before: 220, after: 100, line: 312 },
    children: [new TextRun({ text, bold: true, size: 24, color: C.graphiteSoft, font: FONT_HEAD })],
  });
}
function rP(text) {
  return new Paragraph({ alignment: AlignmentType.LEFT, spacing: { line: 312, after: 120 }, children: rich(text) });
}
function rLead(text) {
  return new Paragraph({ spacing: { line: 312, after: 60 }, children: [new TextRun({ text, bold: true, size: 24, color: C.graphite, font: FONT_HEAD })] });
}
function rQuote(text) {
  return new Paragraph({
    indent: { left: 480, right: 240 }, spacing: { line: 312, after: 140, before: 40 },
    border: { left: { style: BorderStyle.SINGLE, size: 12, color: C.accent, space: 12 } },
    children: [new TextRun({ text, italics: true, size: 24, color: "3A4250", font: FONT_BODY })],
  });
}
function rNote(text) {
  return new Paragraph({ spacing: { line: 312, after: 160, before: 40 }, children: [new TextRun({ text, italics: true, size: 21, color: C.muted, font: FONT_BODY })] });
}
function rEnd(text) {
  return new Paragraph({
    alignment: AlignmentType.CENTER, spacing: { line: 312, before: 360, after: 200 },
    border: { top: { style: BorderStyle.SINGLE, size: 8, color: C.accent, space: 8 } },
    children: [new TextRun({ text, bold: true, size: 24, color: C.graphite, font: FONT_HEAD })],
  });
}
function rBul(items) {
  return items.map(it => new Paragraph({ bullet: { level: 0 }, spacing: { line: 312, after: 40 }, children: rich(it) }));
}
function rNum(items) {
  return items.map((it, i) => new Paragraph({
    indent: { left: 540, hanging: 540 }, spacing: { line: 312, after: 40 },
    children: [new TextRun({ text: (i + 1) + ". ", bold: true, size: 24, color: C.graphite, font: FONT_BODY }), ...rich(it)],
  }));
}
function rCode(lines) {
  // Preserve alignment: replace spaces with non-breaking spaces (monospace, no wrap needed).
  const runs = [];
  lines.forEach((ln, i) => {
    if (i > 0) runs.push(new TextRun({ break: 1 }));
    const safe = ln.length === 0 ? "\u00A0" : ln.replace(/ /g, "\u00A0");
    runs.push(new TextRun({ text: safe, size: 18, color: "1F2A36", font: FONT_CODE }));
  });
  return new Table({
    width: { size: 100, type: WidthType.PERCENTAGE },
    layout: TableLayoutType.FIXED,
    borders: {
      top: { style: BorderStyle.SINGLE, size: 4, color: C.codeBorder },
      bottom: { style: BorderStyle.SINGLE, size: 4, color: C.codeBorder },
      left: { style: BorderStyle.SINGLE, size: 4, color: C.codeBorder },
      right: { style: BorderStyle.SINGLE, size: 4, color: C.codeBorder },
      insideHorizontal: NB, insideVertical: NB,
    },
    rows: [new TableRow({
      children: [new TableCell({
        shading: { type: ShadingType.CLEAR, fill: C.surface },
        margins: { top: 120, bottom: 120, left: 160, right: 160 },
        children: [new Paragraph({ spacing: { line: 240, after: 0 }, children: runs })],
      })],
    })],
  });
}
function rTable(header, rows, widths) {
  const cols = header.length;
  const wPct = widths || Array(cols).fill(Math.floor(100 / cols));
  const headerRow = new TableRow({
    tableHeader: true, cantSplit: true,
    children: header.map((h, i) => new TableCell({
      width: { size: wPct[i], type: WidthType.PERCENTAGE },
      shading: { type: ShadingType.CLEAR, fill: C.accent },
      margins: { top: 80, bottom: 80, left: 120, right: 120 },
      children: [new Paragraph({ spacing: { line: 276, after: 0 }, children: [new TextRun({ text: h, bold: true, size: 21, color: "FFFFFF", font: FONT_HEAD })] })],
    })),
  });
  const dataRows = rows.map((r, ri) => new TableRow({
    cantSplit: true,
    children: r.map((c, i) => new TableCell({
      width: { size: wPct[i], type: WidthType.PERCENTAGE },
      shading: { type: ShadingType.CLEAR, fill: ri % 2 === 0 ? "FFFFFF" : C.zebra },
      margins: { top: 70, bottom: 70, left: 120, right: 120 },
      children: [new Paragraph({ spacing: { line: 276, after: 0 }, children: [new TextRun({ text: c, size: 21, color: C.body, font: FONT_BODY })] })],
    })),
  }));
  return new Table({
    width: { size: 100, type: WidthType.PERCENTAGE },
    layout: TableLayoutType.FIXED,
    borders: {
      top: { style: BorderStyle.SINGLE, size: 4, color: C.accent },
      bottom: { style: BorderStyle.SINGLE, size: 4, color: C.accent },
      left: NB, right: NB,
      insideHorizontal: { style: BorderStyle.SINGLE, size: 1, color: C.tableInner },
      insideVertical: NB,
    },
    rows: [headerRow, ...dataRows],
  });
}

// ── Front matter (TOC) ────────────────────────────────────────────────
function tocChildren() {
  return [
    new Paragraph({
      alignment: AlignmentType.CENTER, spacing: { before: 240, after: 360 },
      children: [new TextRun({ text: "Table of Contents", bold: true, size: 32, color: C.graphite, font: FONT_HEAD })],
    }),
    new TableOfContents("Table of Contents", { hyperlink: true, headingStyleRange: "1-2" }),
    new Paragraph({
      spacing: { before: 200 },
      children: [new TextRun({
        text: "Note: This Table of Contents is generated via field codes. To refresh page numbers after editing, right-click the table and select \u201CUpdate Field\u201D.",
        italics: true, size: 18, color: "888888", font: FONT_BODY,
      })],
    }),
  ];
}

// ── Body header / footer ──────────────────────────────────────────────
function bodyHeader() {
  return new Header({
    children: [new Paragraph({
      alignment: AlignmentType.CENTER, spacing: { after: 0 },
      border: { bottom: { style: BorderStyle.SINGLE, size: 4, color: C.codeBorder, space: 4 } },
      children: [new TextRun({ text: "HotelFlow AI  \u00B7  PRD & Architecture Blueprint v1.0", size: 18, color: C.rule, font: FONT_HEAD })],
    })],
  });
}
function bodyFooter() {
  return new Footer({
    children: [new Paragraph({
      alignment: AlignmentType.CENTER,
      children: [new TextRun({ children: [PageNumber.CURRENT], size: 18, color: C.rule, font: FONT_HEAD })],
    })],
  });
}

// ── Cover config ──────────────────────────────────────────────────────
const coverP = {
  bg: C.graphite, accent: C.accent,
  titleColor: "FFFFFF", subtitleColor: "C8D0D8", metaColor: "4A5560", footerColor: "909090",
};
const coverConfig = {
  title: "HOTELFLOW AI",
  subtitle: "Product Requirements Document & Software Architecture Blueprint",
  englishLabel: "PROJECT BASELINE",
  metaLines: [
    "Document Version: 1.0",
    "Status: Initial Baseline \u2014 Approved Business Direction",
    "Product Type: Hotel Management & Guest Service Automation Platform",
    "Primary Market: India",
    "Architecture: API-first Modular Monolith",
    "Prepared For: HotelFlow AI Product Development",
  ],
  footerLeft: "HotelFlow AI",
  footerRight: "Version 1.0  \u00B7  December 2026",
  palette: coverP,
};

// ── Assemble body children from BLOCKS ────────────────────────────────
const bodyChildren = [];
for (const blk of BLOCKS) {
  switch (blk.t) {
    case "h1": bodyChildren.push(rH1(blk.text)); break;
    case "h2": bodyChildren.push(rH2(blk.text)); break;
    case "h3": bodyChildren.push(rH3(blk.text)); break;
    case "p": bodyChildren.push(rP(blk.text)); break;
    case "lead": bodyChildren.push(rLead(blk.text)); break;
    case "quote": bodyChildren.push(rQuote(blk.text)); break;
    case "note": bodyChildren.push(rNote(blk.text)); break;
    case "end": bodyChildren.push(rEnd(blk.text)); break;
    case "bul": bodyChildren.push(...rBul(blk.items)); break;
    case "num": bodyChildren.push(...rNum(blk.items)); break;
    case "code": bodyChildren.push(rCode(blk.lines)); break;
    case "table": bodyChildren.push(rTable(blk.header, blk.rows, blk.widths)); break;
    default: console.warn("Unknown block type:", blk.t);
  }
}

// ── Document ──────────────────────────────────────────────────────────
const pgSize = { width: 11906, height: 16838, orientation: PageOrientation.PORTRAIT };
const pgMargin = { top: 1440, bottom: 1440, left: 1701, right: 1417 };

const doc = new Document({
  styles: {
    default: {
      document: {
        run: { font: FONT_BODY, size: 24, color: C.body },
        paragraph: { spacing: { line: 312 } },
      },
      heading1: { run: { font: FONT_HEAD, size: 32, bold: true, color: C.graphite }, paragraph: { spacing: { before: 360, after: 180, line: 312 }, alignment: AlignmentType.CENTER, outlineLevel: 0 } },
      heading2: { run: { font: FONT_HEAD, size: 28, bold: true, color: C.graphite }, paragraph: { spacing: { before: 300, after: 120, line: 312 }, outlineLevel: 1 } },
      heading3: { run: { font: FONT_HEAD, size: 24, bold: true, color: C.graphiteSoft }, paragraph: { spacing: { before: 220, after: 100, line: 312 }, outlineLevel: 2 } },
    },
  },
  sections: [
    // 1. Cover
    {
      properties: { page: { size: pgSize, margin: { top: 0, bottom: 0, left: 0, right: 0 } } },
      children: buildCoverR4(coverConfig),
    },
    // 2. Front matter — TOC, unnumbered
    {
      properties: { type: SectionType.NEXT_PAGE, page: { size: pgSize, margin: pgMargin } },
      children: tocChildren(),
    },
    // 3. Body — Arabic, restart at 1
    {
      properties: {
        type: SectionType.NEXT_PAGE,
        page: { size: pgSize, margin: pgMargin, pageNumbers: { start: 1, formatType: NumberFormat.DECIMAL } },
      },
      headers: { default: bodyHeader() },
      footers: { default: bodyFooter() },
      children: bodyChildren,
    },
  ],
});

const outPath = "/home/z/my-project/download/HotelFlow_AI_PRD_v1.0.docx";
Packer.toBuffer(doc).then(buf => {
  fs.mkdirSync(path.dirname(outPath), { recursive: true });
  fs.writeFileSync(outPath, buf);
  console.log("Wrote", outPath, "(" + buf.length + " bytes), blocks:", BLOCKS.length);
}).catch(e => { console.error("FAIL:", e); process.exit(1); });
