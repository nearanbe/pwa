#!/usr/bin/env python3
"""Büyük ikili dosyalar (PDF vb.): python3 buyuk-yukle.py <alan> <instance> dosya… (wp-content'e göreli).
Komut satırı sınırı (~128 KB) yüzünden 70 KB'lık parçalar web dışındaki klasöre yazılır, birleştirilip md5 ile doğrulanır.
Var olan dosyanın üzerine YAZMAZ (içerik aynıysa geçer)."""
import sys,json,base64,hashlib,subprocess
from concurrent.futures import ThreadPoolExecutor
al,inst,fs=sys.argv[1],sys.argv[2],sys.argv[3:]
T=f'/var/www/vhosts/{al}/dep-yedek/parca'
def ev(php):
    r=subprocess.run(['curl','-s','-m','90','-X','POST','https://mail.stetosgop.com/api/v2/cli/extension/call','-H','Content-Type: application/json','--data-binary','@-'],input=json.dumps({"params":["--call","wp-toolkit","--wp-cli","-instance-id",inst,"--","eval",php]}).encode(),capture_output=True).stdout.decode()
    try:o=json.loads(r);return o['stdout']+o['stderr'][-300:]
    except Exception:return r[:300]
def yolla(f):
    b=open(f,'rb').read();m=hashlib.md5(b).hexdigest();N=70000;p=[b[i:i+N] for i in range(0,len(b),N)]
    for i,c in enumerate(p):
        for _ in range(3):
            if hashlib.md5(c).hexdigest() in ev('@mkdir("%s",0750,true);$p="%s/%s.%d";file_put_contents($p,base64_decode("%s"));echo md5_file($p);'%(T,T,m,i,base64.b64encode(c).decode())):break
        else:return f+' PARCA HATASI'
    o=ev('$h="%s";$t="%s/%s";$s="";for($i=0;$i<%d;$i++)$s.=file_get_contents("$t.$i");$p=WP_CONTENT_DIR."/%s";if(md5($s)!==$h){echo "BOZUK";return;}if(is_file($p)&&md5_file($p)!==$h){echo "VAR, FARKLI";return;}file_put_contents($p.".yeni",$s);rename($p.".yeni",$p);if(md5_file($p)===$h){for($i=0;$i<%d;$i++)unlink("$t.$i");echo "TAMAM";}'%(m,T,m,len(p),f,len(p)))
    return f+' '+o.strip()
with ThreadPoolExecutor(4) as e:
    for x in e.map(yolla,fs):print(x,flush=True)
