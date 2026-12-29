"""wrapper.py <logo.png> <assets dir> [panel hex]

Rebuilds assets/wrapper-bg.png (4000x2200) for compose.py from the brand: light left panel (default #e9eefb) with the
logo, EU-blue field on the right. The rounded card mask assets/wrapper-card.png (card box 510,374 - 3459,2200) is kept
as is. The logo PNG is rendered from assets/brand/logo.svg by brand.sh (render.mjs).
"""
import sys
from PIL import Image

logo_path, out = sys.argv[1:3]
panel = sys.argv[3] if len(sys.argv) > 3 else 'e9eefb'
panel = tuple(int(panel[i:i + 2], 16) for i in (0, 2, 4))
BLUE = (0x2a, 0x4e, 0xa3)
W, H, SPLIT = 4000, 2200, 1131  # the left panel ends where the title field starts

bg = Image.new('RGBA', (W, H), BLUE + (255,))
bg.paste(Image.new('RGBA', (SPLIT, H), panel + (255,)), (0, 0))

# Logo in the left panel, next to the title (compose.py draws the title at 1269,145).
logo = Image.open(logo_path).convert('RGBA')
target_w = 880
logo = logo.resize((target_w, round(logo.height * target_w / logo.width)), Image.LANCZOS)
bg.alpha_composite(logo, (110, 70))
bg.save(out + '/wrapper-bg.png', optimize=True)
print(out + '/wrapper-bg.png')
