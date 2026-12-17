#!/usr/bin/env python3
"""Post-process HotelFlow AI docx for cross-engine page-number compatibility.

1. Remove empty <w:pgNumType/> elements (emitted by docx-js for sections
   without pageNumbers — confuses WPS).
2. Patch the body footer's PAGE field instruction to include the
   '\\* arabic \\* MERGEFORMAT' switch (WPS ignores pgNumType fmt).
"""
import sys, zipfile, shutil, os, re

def patch(zip_path):
    tmp = zip_path + ".tmp"
    with zipfile.ZipFile(zip_path, "r") as zin:
        names = zin.namelist()
        # Read document.xml
        doc_xml = zin.read("word/document.xml").decode("utf-8")
        # Remove empty pgNumType (self-closing or empty pair)
        before = len(re.findall(r"<w:pgNumType\s*/?>", doc_xml))
        doc_xml = re.sub(r"<w:pgNumType\s*/>", "", doc_xml)
        doc_xml = re.sub(r"<w:pgNumType\s*>\s*</w:pgNumType>", "", doc_xml)
        after = 0  # recompute below
        after = len(re.findall(r"<w:pgNumType\b[^>]*/?>", doc_xml))
        print(f"document.xml: removed {before - max(after,0)} empty pgNumType; remaining pgNumType elements: {after}")

        # Patch every footer part
        footer_patches = 0
        with zipfile.ZipFile(tmp, "w", zipfile.ZIP_DEFLATED) as zout:
            for item in zin.infolist():
                data = zin.read(item.filename)
                if item.filename.startswith("word/footer") and item.filename.endswith(".xml"):
                    txt = data.decode("utf-8")
                    # Replace bare PAGE or PAGE \\* MERGEFORMAT with arabic switch version
                    new_txt = re.sub(
                        r'(<w:instrText[^>]*>)\s*PAGE(?:\s*\\\*\s*MERGEFORMAT)?\s*(</w:instrText>)',
                        r'\1 PAGE \\* arabic \\* MERGEFORMAT \2',
                        txt,
                    )
                    if new_txt != txt:
                        footer_patches += 1
                        print(f"patched {item.filename}: PAGE -> arabic switch")
                    data = new_txt.encode("utf-8")
                elif item.filename == "word/document.xml":
                    data = doc_xml.encode("utf-8")
                zout.writestr(item, data)
    print(f"footer parts patched: {footer_patches}")
    shutil.move(tmp, zip_path)

if __name__ == "__main__":
    if len(sys.argv) != 2:
        print("usage: post_patch.py <file.docx>")
        sys.exit(2)
    patch(sys.argv[1])
    print("done")
