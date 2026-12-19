set -e
# AdaCasa sunum dosyası: 460x310 mm açık ölçü + 3 mm taşma = 466x316 mm, tek yön (dış yüz)
cd /home/user/pwa/docs/pazarlama/sunum-dosyasi
node -e "
const {chromium}=require('playwright');const path=require('path');
(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:1762,height:1195},deviceScaleFactor:2});
await p.goto('file://'+path.resolve('dosya.html'));await p.evaluate(()=>document.fonts.ready);await p.waitForTimeout(500);
await p.pdf({path:'tmp.pdf',preferCSSPageSize:true,printBackground:true});
await p.evaluate(()=>document.body.classList.add('kilavuz'));
await (await p.\$('.sayfa')).screenshot({path:'onizleme-kilavuzlu.png'});
await p.evaluate(()=>document.body.classList.remove('kilavuz'));
await (await p.\$('.sayfa')).screenshot({path:'onizleme-acik.png'});
await b.close()})();"
python3 - <<'PY'
from pypdf import PdfReader,PdfWriter,Transformation
from pypdf.generic import RectangleObject
W,H=466/25.4*72,316/25.4*72
p=PdfReader('tmp.pdf').pages[0];w0,h0=float(p.mediabox.width),float(p.mediabox.height)
p.add_transformation(Transformation().scale(W/w0,H/h0));p.mediabox=RectangleObject([0,0,W,H]);p.cropbox=p.mediabox
w=PdfWriter();w.add_page(p);w.write('tmp.pdf')
PY
gs -q -o tmp-c.pdf -sDEVICE=pdfwrite -dPDFSETTINGS=/prepress -sColorConversionStrategy=CMYK -sProcessColorModel=DeviceCMYK -dAutoRotatePages=/None tmp.pdf
python3 - <<'PY'
from pypdf import PdfReader,PdfWriter
from pypdf.generic import RectangleObject
W,H=466/25.4*72,316/25.4*72;b=3/25.4*72
p=PdfReader('tmp-c.pdf').pages[0]
t=RectangleObject([b,b,W-b,H-b]);p.trimbox=t;p.artbox=t;p.bleedbox=RectangleObject([0,0,W,H])
w=PdfWriter();w.add_page(p);w.write('AdaCasa-Sunum-Dosyasi-46x31-CMYK-baski.pdf')
PY
rm -f tmp.pdf tmp-c.pdf
pdfinfo -box AdaCasa-Sunum-Dosyasi-46x31-CMYK-baski.pdf | grep -E 'Pages|MediaBox|TrimBox'
pdffonts AdaCasa-Sunum-Dosyasi-46x31-CMYK-baski.pdf
