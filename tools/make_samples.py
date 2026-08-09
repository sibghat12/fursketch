#!/usr/bin/env python3
"""
Generates the placeholder artwork used by the demo products.
Replace assets/img/samples/*.svg with your real illustrations when ready
(or just upload real images through the admin panel).
"""
import os

OUT = os.path.join(os.path.dirname(__file__), "..", "assets", "img", "samples")
os.makedirs(OUT, exist_ok=True)

PALETTES = [
    ("#F1ECE4", "#2B2724", "#C08552"),
    ("#E9EDE8", "#25302A", "#7E9B76"),
    ("#F4ECE4", "#32241B", "#B4643A"),
    ("#EBEDF1", "#222A33", "#6B7F99"),
    ("#F5EFE6", "#2E2620", "#A8763E"),
    ("#EEEBEC", "#2B2429", "#8E6B7E"),
    ("#EDF0EE", "#212B28", "#4F7A6B"),
    ("#F2EEE7", "#2A2622", "#9A5B3C"),
]


def head(cx, cy, s, ink, accent, ink_op=1.0):
    """One minimal geometric dog head. s = scale (1.0 => ~360px wide)."""
    def p(v):
        return round(v * s, 1)

    g = []
    # ears
    g.append(f'<path d="M{cx-p(118)} {cy-p(78)} C{cx-p(178)} {cy-p(196)} {cx-p(150)} {cy-p(250)} '
             f'{cx-p(96)} {cy-p(196)} C{cx-p(72)} {cy-p(160)} {cx-p(78)} {cy-p(112)} {cx-p(118)} {cy-p(78)} Z" '
             f'fill="{ink}" opacity="{ink_op}"/>')
    g.append(f'<path d="M{cx+p(118)} {cy-p(78)} C{cx+p(178)} {cy-p(196)} {cx+p(150)} {cy-p(250)} '
             f'{cx+p(96)} {cy-p(196)} C{cx+p(72)} {cy-p(160)} {cx+p(78)} {cy-p(112)} {cx+p(118)} {cy-p(78)} Z" '
             f'fill="{ink}" opacity="{ink_op}"/>')
    # head
    g.append(f'<ellipse cx="{cx}" cy="{cy}" rx="{p(150)}" ry="{p(162)}" fill="{ink}" opacity="{ink_op}"/>')
    # muzzle
    g.append(f'<ellipse cx="{cx}" cy="{cy+p(88)}" rx="{p(84)}" ry="{p(64)}" fill="{accent}"/>')
    # nose
    g.append(f'<path d="M{cx-p(26)} {cy+p(52)} h{p(52)} a{p(16)} {p(16)} 0 0 1 -{p(26)} {p(30)} '
             f'a{p(16)} {p(16)} 0 0 1 -{p(26)} -{p(30)} Z" fill="#FFFFFF" opacity=".92"/>')
    # eyes
    g.append(f'<circle cx="{cx-p(62)}" cy="{cy-p(26)}" r="{p(13)}" fill="#FFFFFF" opacity=".92"/>')
    g.append(f'<circle cx="{cx+p(62)}" cy="{cy-p(26)}" r="{p(13)}" fill="#FFFFFF" opacity=".92"/>')
    # mouth
    g.append(f'<path d="M{cx} {cy+p(84)} q-{p(20)} {p(24)} -{p(40)} {p(4)}" fill="none" '
             f'stroke="#FFFFFF" stroke-opacity=".75" stroke-width="{p(5)}" stroke-linecap="round"/>')
    g.append(f'<path d="M{cx} {cy+p(84)} q{p(20)} {p(24)} {p(40)} {p(4)}" fill="none" '
             f'stroke="#FFFFFF" stroke-opacity=".75" stroke-width="{p(5)}" stroke-linecap="round"/>')
    return "\n  ".join(g)


def body(cx, cy, s, ink, ink_op=1.0):
    def p(v):
        return round(v * s, 1)
    return (f'<path d="M{cx-p(150)} {cy+p(300)} C{cx-p(140)} {cy+p(150)} {cx-p(80)} {cy+p(96)} '
            f'{cx} {cy+p(96)} C{cx+p(80)} {cy+p(96)} {cx+p(140)} {cy+p(150)} {cx+p(150)} {cy+p(300)} Z" '
            f'fill="{ink}" opacity="{ink_op}"/>')


def wrap(inner, w=800, h=1000, bg="#F1ECE4"):
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" width="{w}" height="{h}" '
            f'role="img" aria-label="Fursketch illustration">\n'
            f'  <rect width="{w}" height="{h}" fill="{bg}"/>\n  {inner}\n</svg>\n')


def build():
    files = []

    # 1–4, 6–7 : single portrait
    for idx in [1, 2, 3, 6, 7, 8]:
        bg, ink, accent = PALETTES[(idx - 1) % len(PALETTES)]
        inner = (f'<circle cx="400" cy="430" r="290" fill="{accent}" opacity=".16"/>\n  '
                 + body(400, 430, 1.0, ink, 0.92) + "\n  "
                 + head(400, 430, 1.0, ink, accent))
        files.append((f"sample-{idx}.svg", wrap(inner, bg=bg)))

    # 4 : two dogs
    bg, ink, accent = PALETTES[3]
    inner = (f'<circle cx="400" cy="470" r="300" fill="{accent}" opacity=".14"/>\n  '
             + head(272, 470, 0.62, ink, accent) + "\n  "
             + head(536, 520, 0.62, ink, accent, 0.85))
    files.append(("sample-4.svg", wrap(inner, bg=bg)))

    # 5 : printable set of six
    bg, ink, accent = PALETTES[4]
    parts = []
    for i in range(6):
        col, row = i % 3, i // 3
        cx = 180 + col * 220
        cy = 340 + row * 320
        pbg, pink, pacc = PALETTES[i]
        parts.append(f'<rect x="{cx-96}" y="{cy-150}" width="192" height="300" fill="{pbg}" '
                     f'stroke="#00000012"/>')
        parts.append(head(cx, cy - 10, 0.42, pink, pacc))
    files.append(("sample-5.svg", wrap("\n  ".join(parts), bg=bg)))

    for name, svg in files:
        with open(os.path.join(OUT, name), "w", encoding="utf-8") as fh:
            fh.write(svg)
        print("wrote", name)

    # hero (wider crop)
    bg, ink, accent = PALETTES[0]
    hero = (f'<circle cx="400" cy="430" r="300" fill="{accent}" opacity=".18"/>\n  '
            + body(400, 430, 1.05, ink, 0.92) + "\n  "
            + head(400, 430, 1.05, ink, accent))
    with open(os.path.join(OUT, "..", "hero.svg"), "w", encoding="utf-8") as fh:
        fh.write(wrap(hero, bg=bg))
    print("wrote hero.svg")

    # neutral placeholder
    ph = ('<rect width="800" height="1000" fill="#F2F0EC"/>'
          '<g fill="none" stroke="#C9C3BA" stroke-width="6" stroke-linecap="round">'
          '<circle cx="400" cy="470" r="130"/>'
          '<path d="M310 380 L285 288 L370 350"/><path d="M490 380 L515 288 L430 350"/>'
          '<circle cx="360" cy="450" r="9" fill="#C9C3BA" stroke="none"/>'
          '<circle cx="440" cy="450" r="9" fill="#C9C3BA" stroke="none"/>'
          '<path d="M400 500 q-28 34 -54 10"/><path d="M400 500 q28 34 54 10"/></g>'
          '<text x="400" y="700" text-anchor="middle" font-family="Helvetica,Arial" font-size="30" '
          'letter-spacing="6" fill="#B4ADA4">NO IMAGE YET</text>')
    with open(os.path.join(OUT, "..", "placeholder.svg"), "w", encoding="utf-8") as fh:
        fh.write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 1000" width="800" height="1000">{ph}</svg>\n')
    print("wrote placeholder.svg")

    # favicon
    fav = ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="64" height="64">'
           '<rect width="64" height="64" rx="12" fill="#14110F"/>'
           '<path d="M20 26 C14 14 18 9 24 16 C27 20 27 25 24 28 Z" fill="#F1ECE4"/>'
           '<path d="M44 26 C50 14 46 9 40 16 C37 20 37 25 40 28 Z" fill="#F1ECE4"/>'
           '<ellipse cx="32" cy="36" rx="15" ry="16" fill="#F1ECE4"/>'
           '<ellipse cx="32" cy="44" rx="8" ry="6" fill="#A8502A"/>'
           '<circle cx="26" cy="33" r="2" fill="#14110F"/><circle cx="38" cy="33" r="2" fill="#14110F"/>'
           '</svg>\n')
    with open(os.path.join(OUT, "..", "favicon.svg"), "w", encoding="utf-8") as fh:
        fh.write(fav)
    print("wrote favicon.svg")


if __name__ == "__main__":
    build()
