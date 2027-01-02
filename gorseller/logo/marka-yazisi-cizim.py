import uharfbuzz as hb,io,sys
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
f=TTFont(sys.argv[1]);upm=f['head'].unitsPerEm
o=io.BytesIO();f.flavor=None;f.save(o);face=hb.Face(o.getvalue());font=hb.Font(face)
print(upm,f['hhea'].ascent,f['hhea'].descent,f['hhea'].lineGap,f['OS/2'].sTypoAscender,f['OS/2'].usWinAscent,file=sys.stderr)
A,D=f['hhea'].ascent/upm,-f['hhea'].descent/upm
base=(1-(A+D))/2+A
S=1000;k=S/upm;ls=.3/32*S;x=0;gs=f.getGlyphSet();out=[]
for t in('Ada','Casa'):   # tarayıcıda <em> sınırında kerning yok
    b=hb.Buffer();b.add_str(t);b.guess_segment_properties();hb.shape(font,b,{});p=SVGPathPen(gs,ntos=lambda v:str(int(round(v))))
    for i,g in zip(b.glyph_infos,b.glyph_positions):
        n=f.getGlyphOrder()[i.codepoint];gs[n].draw(TransformPen(p,(k,0,0,-k,x+g.x_offset*k,base*S)));x+=g.x_advance*k+ls
    out.append(p.getCommands())
print(round(x));print(out[0]);print(out[1])
