#!/bin/bash
# Stetosgop kartvizit 50x82 mm -> CMYK baski PDF (Playwright, Ghostscript, pypdf)
set -e
cd "$(dirname "$0")"
node ciz.js
python3 -c "
from pypdf import PdfReader,PdfWriter,Transformation
from pypdf.generic import RectangleObject
for y in ('on','arka'):
  p=PdfReader(f'tmp-{y}.pdf').pages[0];W,H=float(p.mediabox.width),float(p.mediabox.height)
  p.add_transformation(Transformation().scale(158.74/W,249.45/H));p.mediabox=RectangleObject([0,0,158.74,249.45]);p.cropbox=p.mediabox
  w=PdfWriter();w.add_page(p);w.write(f'tmp-{y}.pdf')
"
for y in on arka; do gs -q -o tmp-$y-c.pdf -sDEVICE=pdfwrite -dPDFSETTINGS=/prepress -sColorConversionStrategy=CMYK -sProcessColorModel=DeviceCMYK -dAutoRotatePages=/None tmp-$y.pdf; done
python3 - <<'PY'
from pypdf import PdfReader,PdfWriter
from pypdf.generic import RectangleObject
w=PdfWriter(); rgb=PdfWriter()
for y in ('on','arka'):
    p=PdfReader(f'tmp-{y}-c.pdf').pages[0]
    p.trimbox=RectangleObject([8.5,8.5,150.24,240.94]); p.artbox=RectangleObject([8.5,8.5,150.24,240.94]); p.bleedbox=RectangleObject([0,0,158.74,249.45])
    w.add_page(p); rgb.add_page(PdfReader(f'tmp-{y}.pdf').pages[0])
w.write('Stetosgop-Kartvizit-50x82-CMYK-baski.pdf'); rgb.write('Stetosgop-Kartvizit-RGB.pdf')
PY
rm -f tmp-on.pdf tmp-arka.pdf tmp-on-c.pdf tmp-arka-c.pdf
