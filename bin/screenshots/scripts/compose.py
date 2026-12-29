"""compose.py <raw.png> <title> <out.png>

Places a raw capture into the wp.org wrapper (4000x2200 canvas, scaled to 2000x1100).
assets/wrapper-bg.png  = background (light EU-tinted left panel with the logo, EU-blue title field)
assets/wrapper-card.png = rounded card mask the capture is clipped to
The background is built by wrapper.py (brand.sh) from the logo, the mask is a fixed asset (see README.md).
"""
import os
import sys
from PIL import Image, ImageDraw, ImageFont

ASSETS = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'assets')
FONT = os.environ.get('SHOT_FONT', os.path.expanduser('~/Library/Fonts/PublicSans-Bold.ttf'))
L, T, R = 508, 373, 3461  # card box on the 4000x2200 canvas
TITLE_X, TITLE_Y, TITLE_SIZE = 1269, 145, 71

bg = Image.open(os.path.join(ASSETS, 'wrapper-bg.png')).convert('RGBA')
card = Image.open(os.path.join(ASSETS, 'wrapper-card.png')).convert('RGBA')
mask = card.getchannel('A')

shot = Image.open(sys.argv[1]).convert('RGBA')
w = R - L
shot = shot.resize((w, round(shot.height * w / shot.width)), Image.LANCZOS)

layer = Image.new('RGBA', bg.size, (0, 0, 0, 0))
layer.paste(shot, (L, T))
layer.putalpha(Image.composite(layer.getchannel('A'), Image.new('L', bg.size, 0), mask))

out = Image.alpha_composite(bg, card)
out = Image.alpha_composite(out, layer)

font = ImageFont.truetype(FONT, TITLE_SIZE)
d = ImageDraw.Draw(out)
bb = d.textbbox((0, 0), sys.argv[2], font=font)
d.text((TITLE_X - bb[0], TITLE_Y - bb[1]), sys.argv[2], font=font, fill='white')

out.convert('RGB').resize((2000, 1100), Image.LANCZOS).save(sys.argv[3], optimize=True)
print(sys.argv[3])
