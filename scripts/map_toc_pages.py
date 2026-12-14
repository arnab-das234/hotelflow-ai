#!/usr/bin/env python3
"""Map each heading to its real body page number in the rendered PDF.

Body page numbering restarts at 1 (cover + TOC are front matter).
We locate the first body page (the page containing the first body paragraph),
then for each heading (in document order) find the next body page containing
that heading text (monotonic search). body_page = pdf_page - body_offset.
Writes /tmp/toc_entries.json for add_toc_placeholders.py --entries.
"""
import json, subprocess, sys, re, unicodedata

PDF = sys.argv[1] if len(sys.argv) > 1 else "/home/z/my-project/download/HotelFlow_AI_PRD_v1.0.pdf"

# Per-page text via pdftotext -layout (pages separated by \f)
txt = subprocess.check_output(["pdftotext", "-layout", PDF, "-"], text=True)
pages = txt.split("\f")
pages = [p for p in pages]  # keep indexing aligned with page numbers (1-based via index+1)

def norm(s):
    s = unicodedata.normalize("NFKC", s)
    s = s.replace("\u00a0", " ")
    return re.sub(r"\s+", " ", s).strip()

npages = [norm(p) for p in pages]

# Locate body start: first page containing the opening body sentence
body_marker = "HotelFlow AI is a centralized hotel management"
body_start = None
for i, p in enumerate(npages):
    if body_marker in p:
        body_start = i + 1  # 1-based pdf page
        break
if body_start is None:
    print("ERROR: could not locate body start marker", file=sys.stderr)
    sys.exit(2)
body_offset = body_start - 1  # body page 1 == pdf page body_start
print(f"Body starts at PDF page {body_start} -> body page 1; offset={body_offset}")

headings = json.load(open("/tmp/headings.json"))

def find_heading(text_norm, from_pdf_page):
    """Return body page number (1-based) of the first page >= from_pdf_page
    whose normalized text contains text_norm as a standalone-ish token."""
    # try exact, then with dashes normalized
    candidates = [text_norm]
    candidates.append(text_norm.replace("\u2014", "-").replace("\u2013", "-"))
    for cand in candidates:
        for pi in range(from_pdf_page - 1, len(npages)):
            pgtxt = npages[pi]
            if not pgtxt:
                continue
            # Require the heading to appear as its own segment (surrounded by space/start/end)
            if cand in pgtxt:
                return pi + 1  # pdf page (1-based)
    return None

entries = []
cursor = body_start  # monotonic: search forward only
missing = []
for h in headings:
    t = norm(h["text"])
    pdf_pg = find_heading(t, cursor)
    if pdf_pg is None:
        # relax: search whole body
        pdf_pg = find_heading(t, body_start)
    if pdf_pg is None:
        missing.append(h["text"])
        body_pg = "?"
    else:
        body_pg = str(pdf_pg - body_offset)
        cursor = pdf_pg  # advance
    entries.append({"level": h["level"], "text": h["text"], "page": body_pg})

print(f"Mapped {len(entries)} headings; missing: {len(missing)}")
for m in missing:
    print("  MISSING:", m)

json.dump(entries, open("/tmp/toc_entries.json", "w"))
print("Wrote /tmp/toc_entries.json")
