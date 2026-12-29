"""banner.py <out.html>

Writes the wp.org banner page (1544x500), rendered by render.mjs. Light EU-tinted ground with the light lockup on the
left, an EU-blue panel with the feature list and the plugin's two footer buttons (default labels) and the withdrawal
receipt notification (heading + order number) overlapping it. Texts are taken from the plugin (button labels, email heading).
"""
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import brand  # noqa: E402

LOGO = '<svg viewBox="0 0 740 200" class="logo">%s</svg>' % brand.lockup_shapes('light')

HTML = '''<!doctype html><meta charset="utf-8">
<style>
:root { --ground: #e9eefb; --curve: #d3ddf6; --blue: #2a4ea3; --navy: #17244a; --soft: #9fb3ee; --muted: #5d6a8c; }
* { box-sizing: border-box; }
html, body { margin: 0; width: 1544px; height: 500px; overflow: hidden; background: var(--ground); font-family: 'Public Sans', sans-serif; }
.a { position: absolute; }
.logo { display: block; width: 560px; height: auto; }
.panel { left: 700px; top: 56px; width: 610px; height: 388px; background: var(--blue); border-radius: 22px; }
.list { left: 740px; top: 94px; width: 300px; padding: 22px 26px; background: var(--navy); border-radius: 14px; color: var(--soft);
  font-weight: 700; font-size: 23px; line-height: 1.3; white-space: nowrap; }
.list .cur { color: #fff; }
.list .cur::before { content: "\\2192  "; }
.buttons { left: 740px; top: 330px; display: flex; gap: 12px; }
.btn { font-weight: 700; font-size: 18px; padding: 14px 20px; border-radius: 6px; white-space: nowrap; }
.btn.fill { background: #fff; color: var(--navy); }
.btn.line { border: 3px solid #fff; color: #fff; padding: 11px 17px; }
.cursor { left: 905px; top: 368px; width: 44px; }
.mail { left: 1080px; top: 140px; width: max-content; padding: 18px 22px; background: #fff; border-radius: 14px; box-shadow: 0 14px 30px rgba(10,25,70,.18);
  color: var(--navy); display: grid; grid-template-columns: 42px 1fr; gap: 3px 14px; }
.mail .ic { grid-row: span 2; width: 42px; height: 42px; border-radius: 50%; background: var(--blue); display: grid; place-items: center; }
.mail b { font-size: 18px; white-space: nowrap; }
.mail span { font-size: 14px; color: var(--muted); white-space: nowrap; }
</style>
<svg class="a" width="1544" height="500" style="left:0;top:0">
  <path d="M-40,420 C200,330 380,520 600,400" fill="none" stroke="#d3ddf6" stroke-width="10"/>
  <path d="M1200,540 C1260,380 1440,420 1520,240" fill="none" stroke="#d3ddf6" stroke-width="10"/>
</svg>
<div class="a" style="left:70px;top:150px">@@LOGO@@</div>
<div class="a panel"></div>
<div class="a list">
  <div class="cur">Withdrawal</div>
  <div>Partial withdrawal</div>
  <div>Keep order</div>
  <div>Contract termination</div>
  <div>Subscriptions</div>
</div>
<div class="a buttons"><span class="btn fill">Withdraw from contract</span><span class="btn line">Terminate the contract here</span></div>
<svg class="a cursor" viewBox="0 0 26 40"><path d="M2,2 L2,30 L9,23 L14,35 L19,33 L14,21 L24,21 Z" fill="#17244a" stroke="#fff" stroke-width="2.6" stroke-linejoin="round"/></svg>
<div class="a mail">
  <div class="ic"><svg width="22" height="16" viewBox="0 0 24 18"><rect x="1" y="1" width="22" height="16" rx="2" fill="none" stroke="#fff" stroke-width="2"/><path d="M2,2 L12,10 L22,2" fill="none" stroke="#fff" stroke-width="2"/></svg></div>
  <b>Your withdrawal has been received</b>
  <span>Order #1042</span>
</div>
'''

with open(sys.argv[1], 'w', encoding='utf-8') as f:
    f.write(HTML.replace('@@LOGO@@', LOGO))
print(sys.argv[1])
