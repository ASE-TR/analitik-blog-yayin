"""Analitik blog kapağı. Kullanım:
python3 kapak.py FOTO_ID "Kapak başlığı" "Etiket" cikti.jpg
FOTO_ID: assets/fotolar/<ID>.jpg (WordPress medya ID'si ile aynı).
İsteğe bağlı 5. argüman (v5): başlıkta lacivert vurgulanacak kilit ifade, ör. "Süre Uzatımı"."""
import sys, os
from PIL import Image, ImageDraw, ImageFont, ImageFilter, ImageOps
H0 = os.path.dirname(os.path.abspath(__file__))
A = os.path.join(H0, "assets")
W, H = 1440, 810
C1, C2 = (92, 222, 229), (2, 78, 174)
FONT = os.path.join(A, "Barlow-BoldItalic.ttf")

def grad(w, h):
    g = Image.linear_gradient("L").rotate(90).resize((w, h))
    return Image.composite(Image.new("RGB", (w, h), C2), Image.new("RGB", (w, h), C1), g)

def rmask(w, h, r, square_left=False):
    m = Image.new("L", (w * 4, h * 4), 0); d = ImageDraw.Draw(m)
    d.rounded_rectangle([0, 0, w * 4 - 1, h * 4 - 1], r * 4, fill=255)
    if square_left: d.rectangle([0, 0, r * 4, h * 4], fill=255)
    return m.resize((w, h), Image.LANCZOS)

def wrap(d, text, f, maxw):
    out, cur = [], ""
    for w in text.split():
        t = (cur + " " + w).strip()
        if d.textlength(t, font=f) <= maxw or not cur: cur = t
        else: out.append(cur); cur = w
    out.append(cur); return out

def balance(d, lines, f):
    """v3: aynı satır sayısında en dengeli bölünme (son satır tek kelime kalmaz, sayı satır başına düşmez)."""
    from itertools import combinations
    ws = " ".join(lines).split(); n = len(lines)
    if n < 2 or len(ws) > 18: return lines
    best = None
    for cuts in combinations(range(1, len(ws)), n - 1):
        b = (0,) + cuts + (len(ws),)
        ls = [" ".join(ws[b[i]:b[i + 1]]) for i in range(n)]
        wmax = max(d.textlength(l, font=f) for l in ls)
        if wmax > 1200: continue
        score = wmax + 400 * sum(l[0].isdigit() for l in ls[1:])  # "Law / 4734" gibi kopukluk olmasın
        if best is None or score < best[0]: best = (score, ls)
    return best[1] if best else lines

def shadow(bg, mask, xy, blur=10, dy=5, alpha=0.28):
    """v4: logo kutusu ve etiket altına çok ince, yumuşak lacivert gölge (zeminden hafifçe ayrılsın)."""
    pad = blur * 3
    m = Image.new("L", (mask.width + 2 * pad, mask.height + 2 * pad), 0)
    m.paste(mask, (pad, pad))
    m = m.filter(ImageFilter.GaussianBlur(blur)).point(lambda v: int(v * alpha))
    bg.paste(Image.new("RGB", m.size, (10, 35, 80)), (xy[0] - pad, xy[1] - pad + dy), m)

def make(foto, title, label, out, accent=None):
    bg = ImageOps.fit(Image.open(os.path.join(A, "fotolar", f"{foto}.jpg")).convert("RGB"), (W, H), Image.LANCZOS)
    bg = ImageOps.autocontrast(bg.filter(ImageFilter.GaussianBlur(1.2)), cutoff=1)
    bg = Image.blend(bg, Image.new("RGB", (W, H), (255, 255, 255)), 0.72)
    lw, lh = 568, 160; lx = (W - lw) // 2
    pill = grad(lw, lh).convert("RGBA")
    logo = Image.open(os.path.join(A, "logo_rgba.png")).convert("RGBA")
    s = min((lw - 100) / logo.width, (lh - 56) / logo.height)
    logo = logo.resize((int(logo.width * s), int(logo.height * s)), Image.LANCZOS)
    pill.alpha_composite(logo, ((lw - logo.width) // 2, (lh - logo.height) // 2))
    pm = rmask(lw, lh, 32)
    shadow(bg, pm, (lx, 35))
    bg.paste(pill.convert("RGB"), (lx, 35), pm)
    d = ImageDraw.Draw(bg)
    size = 84
    while True:
        f = ImageFont.truetype(FONT, size); lines = wrap(d, title, f, 1120)
        if (len(lines) <= 4 and all(d.textlength(l, font=f) <= 1200 for l in lines)) or size <= 50: break
        size -= 4
    # v3: başlık "A: B" ise iki parçayı ayrı satır öbekleri olarak dengele; olmazsa tüm başlığı dengele
    parts = [s.strip() for s in title.replace(": ", ":\n").split("\n")]
    seg = [balance(d, wrap(d, s, f, 1120), f) for s in parts]
    lines = [l for s in seg for l in s] if len(parts) > 1 and sum(map(len, seg)) <= 4 else balance(d, lines, f)
    lhh = int(size * 1.25); top = 245 + (480 - lhh * len(lines)) // 2
    # v2: başlığın arkasına geniş, yumuşak beyaz parıltı (fotoğraf dokusu harflerle yarışmasın)
    glow = Image.new("L", (W, H), 0); gd = ImageDraw.Draw(glow)
    for i, l in enumerate(lines):
        gd.text(((W - d.textlength(l, font=f)) / 2, top + i * lhh), l, font=f, fill=255)
    glow = glow.filter(ImageFilter.MaxFilter(31)).filter(ImageFilter.GaussianBlur(28)).point(lambda v: int(v * 0.6))
    bg.paste(Image.new("RGB", (W, H), (255, 255, 255)), (0, 0), glow)
    d = ImageDraw.Draw(bg)
    # v5: kilit ifade lacivert (#024EAE), geri kalan siyah; kelime kelime çizilir, satır ortası aynı kalır
    acc = set(accent.lower().split()) if accent else set()
    for i, l in enumerate(lines):
        x = (W - d.textlength(l, font=f)) / 2; sp = d.textlength(" ", font=f)
        for j, w in enumerate(l.split()):
            col = C2 if w.lower().strip("?:,.") in acc else (0, 0, 0)
            d.text((x, top + i * lhh), w, font=f, fill=col)
            x += d.textlength(w, font=f) + sp
    cf = ImageFont.truetype(FONT, 34)
    bb = d.textbbox((0, 0), label, font=cf)
    cw, ch = (bb[2] - bb[0]) + 96, 60
    cp = grad(cw, ch)
    ImageDraw.Draw(cp).text((44 - bb[0], (ch - (bb[3] - bb[1])) // 2 - bb[1]), label, font=cf, fill="white")
    cm = rmask(cw, ch, 30, square_left=True)
    shadow(bg, cm, (0, H - ch), blur=8, dy=-3, alpha=0.24)
    bg.paste(cp, (0, H - ch), cm)
    bg.save(out, "JPEG", quality=88, optimize=True, progressive=True)

if __name__ == "__main__":
    make(sys.argv[1], sys.argv[2], sys.argv[3], sys.argv[4], sys.argv[5] if len(sys.argv) > 5 else None)
