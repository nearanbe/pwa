#!/bin/bash
# Stetosgop A5 tek kırım broşür → CMYK baskı PDF'i (açık ebat 297x210 + 3 mm taşma)
# Kullanım: bash baski-pdf.sh   (Playwright, Ghostscript ve pypdf gerekir)
set -e
cd "$(dirname "$0")"
node ciz.js /tmp/claude-0/sg
python3 - <<'PY'
from pypdf import PdfReader,PdfWriter,Transformation
from pypdf.generic import RectangleObject
MM=72/25.4; W,H=303*MM,216*MM; T=3*MM
w=PdfWriter()
for y in ('dis','ic'):
    p=PdfReader(f'tmp-{y}.pdf').pages[0]
    pw,ph=float(p.mediabox.width),float(p.mediabox.height)
    p.add_transformation(Transformation().scale(W/pw,H/ph))
    p.mediabox=RectangleObject([0,0,W,H]); p.cropbox=p.mediabox
    o=PdfWriter(); o.add_page(p); o.write(f'tmp-{y}-o.pdf')
PY
for y in dis ic; do gs -q -o tmp-$y-c.pdf -sDEVICE=pdfwrite -dPDFSETTINGS=/prepress -sColorConversionStrategy=CMYK -sProcessColorModel=DeviceCMYK -dAutoRotatePages=/None tmp-$y-o.pdf; done
python3 - <<'PY'
from pypdf import PdfReader,PdfWriter
from pypdf.generic import RectangleObject
MM=72/25.4; W,H=303*MM,216*MM; T=3*MM
w=PdfWriter()
for y in ('dis','ic'):
    p=PdfReader(f'tmp-{y}-c.pdf').pages[0]
    p.trimbox=RectangleObject([T,T,W-T,H-T]); p.artbox=p.trimbox; p.bleedbox=RectangleObject([0,0,W,H])
    w.add_page(p)
w.write('Stetosgop-Brosur-A5-tek-kirim-CMYK-baski.pdf')
PY
rm -f tmp-dis.pdf tmp-ic.pdf tmp-dis-o.pdf tmp-ic-o.pdf tmp-dis-c.pdf tmp-ic-c.pdf
echo tamam
