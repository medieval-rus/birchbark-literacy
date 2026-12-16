"""Convert the supplied 2026 bibliography PDF to linkable HTML.

Run with the project Python environment containing pdfplumber:
    python tools/import_full_bibliography.py
"""

from __future__ import annotations

import html
import re
from dataclasses import dataclass
from pathlib import Path

import pdfplumber


ROOT = Path(__file__).resolve().parents[1]
SOURCE = ROOT / "resources/bibliography/full_bibliography.pdf"
OUTPUT = ROOT / "templates/site/bibliography/full_content.html"
HEADING_IDS = {
    "Публикации грамот": "publications",
    "Обзоры": "overviews",
    "Поправки и интерпретации": "interpretations",
    "Филология": "philology",
    "История и археология": "history",
    "Типологические параллели": "parallels",
    "Прочее": "other",
    "Древненовгородский диалект": "old-novgorod",
    "Сокращения": "references",
    "История версий": "versions",
}
BLOCKED_HOSTS = ("facebook.com", "novmemorial.wordpress.com")
HIGHLIGHT_COLORS = {
    (0.773, 0.878, 0.702),  # green
    (1.0, 0.898, 0.6),     # yellow
    (0.969, 0.792, 0.675),  # red
}


@dataclass
class Glyph:
    text: str
    uri: str | None = None
    script: str | None = None
    bold: bool = False


@dataclass
class Line:
    glyphs: list[Glyph]
    text: str
    x0: float
    top: float
    kind: str
    paragraph: int | None


def paragraph_tags(elements):
    for element in elements:
        if element["type"] == "Note":
            continue
        for mcid in element.get("mcids", []):
            yield element["page_number"], mcid
        yield from paragraph_tags(element.get("children", []))


def page_lines(page, page_number: int, paragraphs_by_tag: dict[int, int]) -> list[Line]:
    raw = [line for line in page.extract_text_lines(layout=False, strip=True)
           if line["top"] < 780 and line["chars"]]
    regular = []
    small = []
    for line in raw:
        sizes = sorted(char["size"] for char in line["chars"] if char["text"].strip())
        if not sizes:
            continue
        median = sizes[len(sizes) // 2]
        (small if median < 8 else regular).append((line, list(line["chars"]), median))

    # Word places some superscript references on a separate PDF text line.
    for line, chars, _ in small:
        previous = [entry for entry in regular if 0 <= line["top"] - entry[0]["top"] <= 8]
        if previous:
            nearest = min(previous, key=lambda entry: line["top"] - entry[0]["top"])
            nearest[1].extend(chars)

    annotations = [a for a in page.annots or [] if a.get("uri")]
    highlights = [rect for rect in page.rects
                  if rect["height"] > 3 and isinstance(rect.get("non_stroking_color"), tuple)
                  and tuple(rect["non_stroking_color"]) in HIGHLIGHT_COLORS]
    result = []
    for line, chars, median in regular:
        chars.sort(key=lambda char: (char["x0"], char["top"]))
        glyphs = []
        previous = None
        for char in chars:
            if previous is not None and char["x0"] - previous["x1"] > 1:
                glyphs.append(Glyph(" "))
            xmid = (char["x0"] + char["x1"]) / 2
            ymid = (char["top"] + char["bottom"]) / 2
            uri = next((a["uri"] for a in annotations
                        if a["x0"] - 1 <= xmid <= a["x1"] + 1
                        and a["top"] - 1 <= ymid <= a["bottom"] + 1), None)
            script = ("sub" if char["top"] - line["top"] > 2.5 else "sup") if char["size"] < 8 else None
            bold = any(rect["x0"] - 0.5 <= xmid <= rect["x1"] + 0.5
                       and rect["top"] - 1 <= ymid <= rect["bottom"] + 1
                       for rect in highlights)
            glyphs.append(Glyph(char["text"], uri, script, bold))
            previous = char
        for index in range(1, len(glyphs) - 1):
            if glyphs[index].text == " " and glyphs[index - 1].bold and glyphs[index + 1].bold:
                glyphs[index].bold = True
        text = "".join(g.text for g in glyphs).strip()
        if not text:
            continue
        kind = "heading" if text in HEADING_IDS else "note" if page_number <= 18 and median < 10.5 else "body"
        paragraph = next((paragraphs_by_tag[char["mcid"]] for char in chars
                          if char["mcid"] in paragraphs_by_tag), None)
        result.append(Line(glyphs, text, line["x0"], line["top"], kind, paragraph))
    return result


def append_line(paragraph: list[Glyph], line: Line) -> None:
    content = list(line.glyphs)
    while content and content[0].text.isspace():
        content.pop(0)
    while paragraph and paragraph[-1].text.isspace():
        paragraph.pop()
    if paragraph:
        # A final hyphen followed by a lowercase letter is a Word line break.
        if paragraph[-1].text in ("-", "\u00ad"):
            preceding = "".join(g.text for g in paragraph)
            word = re.search(r"([^\s]+)-$", preceding)
            prefixes = ("историко", "научно", "культурно", "северо", "юго", "церковно", "социально")
            if (paragraph[-1].text == "\u00ad" or
                    (content and content[0].text.islower() and word and
                     not word.group(1).lower().endswith(prefixes))):
                paragraph.pop()
        else:
            paragraph.append(Glyph(" ", bold=paragraph[-1].bold and bool(content) and content[0].bold))
    paragraph.extend(content)


def clean(glyphs: list[Glyph]) -> list[Glyph]:
    # Preserve the earlier request to omit Facebook and Memorial text and URLs.
    for glyph in glyphs:
        if glyph.uri and any(host in glyph.uri.lower() for host in BLOCKED_HOSTS):
            glyph.uri = None
    text = "".join(g.text for g in glyphs)
    for pattern in (r"заметки Т\. Бобровского и П\. Нечитайло на Facebook-е — 1, 2, 3; ?",):
        match = re.search(pattern, text)
        if match:
            del glyphs[match.start():match.end()]
            text = "".join(g.text for g in glyphs)
    # The Memorial link has the visible label '1' after 'ГУЛАГ: ...;'.
    match = re.search(r"(ГУЛАГ:.*?; )1, 2\.", text)
    if match:
        start = match.start(0) + len(match.group(1))
        del glyphs[start:start + 3]
    return glyphs


def render(glyphs: list[Glyph]) -> str:
    out = []
    active = (False, None, None)

    def close() -> None:
        bold, uri, script = active
        if script:
            out.append(f"</{script}>")
        if uri:
            out.append("</a>")
        if bold:
            out.append("</strong>")

    for glyph in glyphs:
        uri = glyph.uri
        if uri and not uri.startswith(("https://", "http://", "mailto:")):
            uri = None
        state = (glyph.bold, uri, glyph.script)
        if state != active:
            close()
            bold, uri, script = state
            if bold:
                out.append("<strong>")
            if uri:
                out.append(f'<a href="{html.escape(uri, quote=True)}" rel="noopener noreferrer">')
            if script:
                out.append(f"<{script}>")
            active = state
        out.append(html.escape(glyph.text))
    close()
    return "".join(out)


def build(source: Path = SOURCE) -> tuple[str, dict[str, int]]:
    paragraphs: list[tuple[str, list[Glyph], tuple[str, ...]]] = []
    footnotes: list[tuple[int, list[Glyph]]] = []
    current: list[Glyph] = []
    classes: tuple[str, ...] = ()
    note_current: list[Glyph] = []
    previous_body_line: Line | None = None
    previous_body_page: int | None = None
    section = "thematic"

    def finish() -> None:
        nonlocal current
        if current:
            paragraphs.append((section, clean(current), classes))
            current = []

    def finish_note() -> None:
        nonlocal note_current
        if note_current:
            label = "".join(g.text for g in note_current)
            match = re.match(r"(\d{1,2})\s+", label)
            if match:
                footnotes.append((int(match.group(1)), clean(note_current)))
            note_current = []

    with pdfplumber.open(source) as pdf:
        paragraphs_by_page: dict[int, dict[int, int]] = {}
        blocks = pdf.structure_tree[0]["children"]
        for index, block in enumerate(blocks):
            if block["type"] == "P":
                for page_number, tag in paragraph_tags([block]):
                    paragraphs_by_page.setdefault(page_number, {})[tag] = index
        for page_number, page in enumerate(pdf.pages, 1):
            if page_number == 1:
                continue  # Prior request: remove the explanatory introduction, retain email separately.
            for line in page_lines(page, page_number, paragraphs_by_page.get(page_number, {})):
                if line.kind == "heading":
                    finish()
                    previous_body_line = None
                    if line.text == "Сокращения":
                        section = "alphabetical"
                    paragraphs.append(("heading", line.glyphs, ()))
                elif line.kind == "note":
                    if re.match(r"^\d{1,2} ", line.text):
                        finish_note()
                    append_line(note_current, line)
                else:
                    same_page = previous_body_line is not None and previous_body_page == page_number
                    gap = line.top - previous_body_line.top if same_page else 0
                    indented = line.x0 > 93
                    # Reference entries use a hanging indent. A separate tagged URL
                    # on a hanging line still belongs to the preceding entry.
                    if section == "alphabetical":
                        starts_paragraph = not indented or gap > 18
                    elif line.paragraph is not None and previous_body_line is not None:
                        starts_paragraph = line.paragraph != previous_body_line.paragraph
                    else:
                        starts_paragraph = indented or gap > 18
                    if not current or starts_paragraph:
                        finish()
                        layout = []
                        if section == "thematic" and not indented:
                            layout.append("eomr-bibliography-flush")
                        if gap > 30:
                            layout.append("eomr-bibliography-gap-large")
                        elif gap > 18:
                            layout.append("eomr-bibliography-gap")
                        classes = tuple(layout)
                    append_line(current, line)
                    previous_body_line = line
                    previous_body_page = page_number
            finish_note()
        finish()

    headings = ["".join(g.text for g in glyphs).strip()
                for kind, glyphs, _ in paragraphs if kind == "heading"]
    expected_headings = list(HEADING_IDS)
    if headings not in (expected_headings, expected_headings[:-1]):
        raise ValueError(f"Unexpected bibliography headings: {headings}")

    output = ['<div class="eomr-bibliography-content">']
    counts = {"thematic": 0, "alphabetical": 0, "headings": 0, "notes": len(footnotes)}
    for kind, glyphs, classes in paragraphs:
        text = "".join(g.text for g in glyphs).strip()
        if kind == "heading":
            counts["headings"] += 1
            output.append(f'<h2 id="bibliography-{HEADING_IDS[text]}">{html.escape(text)}</h2>')
            if text == "Сокращения":
                output.append('<div class="eomr-bibliography-references">')
            continue
        if text.startswith(("Базы данных:", "Базы данных и корпуса:")):
            continue
        counts[kind] += 1
        rendered = render(glyphs)
        if kind == "thematic":
            rendered = re.sub(r"<sup>([1-9]|[12]\d|30)</sup>",
                              lambda match: f'<sup id="bibliography-ref-{match.group(1)}"><a href="#bibliography-note-{match.group(1)}">{match.group(1)}</a></sup>',
                              rendered)
        attributes = f' class="{" ".join(classes)}"' if classes else ""
        output.append(f"<p{attributes}>{rendered}</p>")
    output.append("</div>")  # Alphabetical references.
    if footnotes:
        output.append('<section class="eomr-bibliography-footnotes" aria-label="Сноски"><h2>Сноски</h2><ol>')
        for number, glyphs in footnotes:
            text = "".join(g.text for g in glyphs)
            content = glyphs[len(str(number)) + 1:] if text.startswith(f"{number} ") else glyphs
            output.append(f'<li id="bibliography-note-{number}" value="{number}">{render(content)} '
                          f'<a class="eomr-bibliography-footnote-back" href="#bibliography-ref-{number}" '
                          f'aria-label="Вернуться к сноске {number}">↩</a></li>')
        output.append("</ol></section>")
    output.append("</div>")
    return "\n".join(output) + "\n", counts


if __name__ == "__main__":
    content, counts = build()
    OUTPUT.parent.mkdir(parents=True, exist_ok=True)
    OUTPUT.write_text(content, encoding="utf-8")
    print(f"Wrote {OUTPUT}: {counts}")
