set -e
# AdaCasa sunum dosyası — YALNIZ ÖN KAPAK, dikey: 230x310 mm kesim + 3 mm taşma = 236x316 mm
cd /home/user/pwa/docs/pazarlama/sunum-dosyasi
node -e "
const {chromium}=require('playwright');const path=require('path');
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:1762,height:1195},deviceScaleFactor:2});
await p.goto('file://'+path.resolve('kapak-46x31.html'));await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(500);
await p.pdf({path:'tmp.pdf',preferCSSPageSize:true,printBackground:true});
await (await p.\$('.sayfa')).screenshot({path:'onizleme-46x31.png'});
await p.evaluate(()=>document.body.classList.add('kilavuz'));
await (await p.\$('.sayfa')).screenshot({path:'onizleme-46x31-kilavuzlu.png'});
await b.close()})();"
python3 - <<'PY'
from pypdf import PdfReader,PdfWriter,Transformation
from pypdf.generic import RectangleObject
mm=72/25.4;W,H=466*mm,316*mm
p=PdfReader('tmp.pdf').pages[0];w0,h0=float(p.mediabox.width),float(p.mediabox.height)
p.add_transformation(Transformation().scale(W/w0,H/h0));p.mediabox=RectangleObject([0,0,W,H]);p.cropbox=p.mediabox
w=PdfWriter();w.add_page(p);w.write('tmp.pdf')
PY
gs -q -o tmp-c.pdf -sDEVICE=pdfwrite -dPDFSETTINGS=/prepress -sColorConversionStrategy=CMYK -sProcessColorModel=DeviceCMYK -dAutoRotatePages=/None tmp.pdf
python3 - <<'PY'
from pypdf import PdfReader,PdfWriter
from pypdf.generic import RectangleObject
mm=72/25.4;W,H=466*mm,316*mm;b=3*mm
p=PdfReader('tmp-c.pdf').pages[0]
t=RectangleObject([b,b,W-b,H-b]);p.trimbox=t;p.artbox=t;p.bleedbox=RectangleObject([0,0,W,H])
w=PdfWriter();w.add_page(p);w.write('AdaCasa-Sunum-Dosyasi-46x31-yatay-CMYK-baski.pdf')
PY
rm -f tmp.pdf tmp-c.pdf
pdfinfo -box AdaCasa-Sunum-Dosyasi-46x31-yatay-CMYK-baski.pdf | grep -E 'Pages|MediaBox|TrimBox'
pdffonts AdaCasa-Sunum-Dosyasi-46x31-yatay-CMYK-baski.pdf | grep -c 'Type 3' || true
