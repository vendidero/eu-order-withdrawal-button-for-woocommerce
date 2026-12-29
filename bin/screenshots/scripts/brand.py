"""brand.py <assets/brand dir>

Writes the logo master files (see README.md):
  badge.svg       circular EU star badge (also used as .wordpress-org/icon.svg)
  logo.svg        lockup for light grounds
  logo-dark.svg   lockup for dark grounds
  logo-blue.svg   lockup for EU-blue grounds (banner), badge one shade darker
Text is set in Public Sans (Bold + Medium), which must be installed (~/Library/Fonts) to render the lockups.
"""
import math
import os
import sys

BLUE = '#2a4ea3'
BLUE_DARK = '#1d3a82'
STAR = '#ffcf33'
SUBLINE = 'Orders &amp; Subscriptions in WooCommerce'


def star_path(cx, cy, r):
    pts = []
    for k in range(10):
        a = math.radians(-90 + k * 36)
        rr = r if k % 2 == 0 else r * 0.382
        pts.append('%.2f,%.2f' % (cx + rr * math.cos(a), cy + rr * math.sin(a)))
    return 'M' + ' L'.join(pts) + 'Z'


def badge_shapes(fill=BLUE):
    # 256x256 badge: 12 stars on a ring of 5/8 of the radius.
    stars = ''.join(
        '<path d="%s" fill="%s"/>' % (star_path(128 + 80 * math.cos(math.radians(-90 + i * 30)), 128 + 80 * math.sin(math.radians(-90 + i * 30)), 16), STAR)
        for i in range(12)
    )
    return '<circle cx="128" cy="128" r="128" fill="%s"/>%s' % (fill, stars)


def badge_svg():
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="256" height="256">%s</svg>\n' % badge_shapes()


def lockup_shapes(ground):
    # 740x200 lockup: badge 160px, split button 500x76 (two 250px halves), subline left-aligned to the button.
    if ground == 'light':
        btn, fill_txt, out_txt, sub, bfill = BLUE, '#ffffff', BLUE, BLUE, BLUE
    elif ground == 'dark':
        btn, fill_txt, out_txt, sub, bfill = '#ffffff', BLUE, '#ffffff', '#c3d0f2', BLUE
    else:
        btn, fill_txt, out_txt, sub, bfill = '#ffffff', BLUE, '#ffffff', '#dfe6fb', BLUE_DARK
    font = "font-family:'Public Sans',sans-serif"
    return (
        '<g transform="translate(20,20) scale(0.625)">%s</g>' % badge_shapes(bfill)
        + '<rect x="213" y="43" width="494" height="70" rx="14" fill="none" stroke="%s" stroke-width="6"/>' % btn
        + '<path d="M224,40 H460 V116 H224 A14,14 0 0 1 210,102 V54 A14,14 0 0 1 224,40 Z" fill="%s"/>' % btn
        + '<text x="335" y="90.5" text-anchor="middle" style="%s;font-weight:700;font-size:34px;letter-spacing:.02em" fill="%s">WITHDRAW</text>' % (font, fill_txt)
        + '<text x="585" y="90.5" text-anchor="middle" style="%s;font-weight:700;font-size:34px;letter-spacing:.02em" fill="%s">TERMINATE</text>' % (font, out_txt)
        + '<text x="212" y="154" style="%s;font-weight:500;font-size:24px" fill="%s">%s</text>' % (font, sub, SUBLINE)
    )


def lockup_svg(ground):
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 740 200" width="740" height="200">%s</svg>\n' % lockup_shapes(ground)


if __name__ == '__main__':
    out = sys.argv[1]
    os.makedirs(out, exist_ok=True)
    files = {
        'badge.svg': badge_svg(),
        'logo.svg': lockup_svg('light'),
        'logo-dark.svg': lockup_svg('dark'),
        'logo-blue.svg': lockup_svg('blue'),
    }
    for name, content in files.items():
        with open(os.path.join(out, name), 'w', encoding='utf-8') as f:
            f.write(content)
        print(os.path.join(out, name))
