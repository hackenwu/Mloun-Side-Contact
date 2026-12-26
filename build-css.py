#!/usr/bin/env python3
"""Minify assets/css/frontend.css into assets/css/frontend.min.css.

Why: the stylesheet is small (about 37 KB raw, 20 KB minified, 3.6 KB gzipped).
When "Inline CSS" is enabled the plugin prints the minified copy in the page
head, so the whole thing paints with the first paint and there is no separate
render-blocking CSS request. The minified copy is also a valid standalone file
for the external-stylesheet mode.

Rules of the minifier (kept deliberately conservative):
  * strip /* ... */ comments (strings are respected)
  * collapse whitespace runs to one space
  * drop whitespace around { } ; , > and after :
  * never touch whitespace inside strings, around + - in calc(), before ( so
    `@media (max-width:768px)` and `and (...)` keep their token boundaries

Run it whenever frontend.css changes (build-zip.py calls it automatically):

    python build-css.py
"""

import re
import sys
from pathlib import Path

BASE = Path(__file__).resolve().parent
SRC = BASE / "assets" / "css" / "frontend.css"
OUT = BASE / "assets" / "css" / "frontend.min.css"


def minify(css: str) -> str:
    out = []
    i, n = 0, len(css)
    quote = None
    while i < n:
        ch = css[i]
        if quote:
            out.append(ch)
            if ch == "\\" and i + 1 < n:
                out.append(css[i + 1])
                i += 2
                continue
            if ch == quote:
                quote = None
            i += 1
            continue
        if ch in "\"'":
            quote = ch
            out.append(ch)
            i += 1
            continue
        if ch == "/" and i + 1 < n and css[i + 1] == "*":
            end = css.find("*/", i + 2)
            i = n if end < 0 else end + 2
            continue
        if ch in " \t\r\n":
            while i < n and css[i] in " \t\r\n":
                i += 1
            if i >= n:
                break
            nxt = css[i]
            last = out[-1] if out else ""
            if not out or last in "{};,>":
                continue
            if last == ":" and nxt != ":":
                continue
            if last == " ":
                continue
            out.append(" ")
            continue
        out.append(ch)
        i += 1
    text = "".join(out)
    text = re.sub(r"\s*([{};,])\s*", r"\1", text)
    return text.strip()


def main() -> int:
    css = SRC.read_text(encoding="utf-8")
    mini = minify(css)
    if mini.count("{") != css.count("{") or mini.count("}") != css.count("}"):
        print("refusing to write: brace count changed during minify", file=sys.stderr)
        return 1
    OUT.write_text(mini + "\n", encoding="utf-8", newline="\n")
    print(f"css-src : {SRC.name}  ({SRC.stat().st_size:,} bytes)")
    print(f"css-min : {OUT.name}  ({OUT.stat().st_size:,} bytes)")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
