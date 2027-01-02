# python3 dep.py <alan> <instance> dosya… (wp-content'e göreli; çalışma dizini depodaki wp-content). Web dışı yedek + md5 doğrulama
import sys,json,base64,zlib,hashlib,subprocess
al,inst,fs=sys.argv[1],sys.argv[2],sys.argv[3:]
d={f:open(f,'rb').read() for f in fs}
b=base64.b64encode(zlib.compress(json.dumps({f:base64.b64encode(x).decode() for f,x in d.items()}).encode(),9)).decode()
php='$d=json_decode(gzuncompress(base64_decode("%s")),true);$t=gmdate("YmdHis");foreach($d as $f=>$c){$c=base64_decode($c);$p=WP_CONTENT_DIR."/".$f;$y="/var/www/vhosts/%s/dep-yedek/".$f.".".$t;@mkdir(dirname($y),0750,true);if(is_file($p)&&!copy($p,$y)){echo "YEDEK HATASI $f";exit(1);}$n=$p.".yeni";if(file_put_contents($n,$c)!==strlen($c)||!rename($n,$p)){echo "YAZMA HATASI $f";exit(1);}echo md5_file($p)." ".$f."\\n";}echo "yedek ".$t;'%(b,al)
print('boyut',len(php))
r=subprocess.run(['curl','-s','-m','100','-X','POST','https://mail.stetosgop.com/api/v2/cli/extension/call','-H','Content-Type: application/json','--data-binary','@-'],input=json.dumps({"params":["--call","wp-toolkit","--wp-cli","-instance-id",inst,"--","eval",php]}).encode(),capture_output=True).stdout.decode()
try:o=json.loads(r);out=o['stdout'];print(out,o['stderr'][-600:])
except Exception:print(r[:800]);sys.exit(1)
print('TAMAM' if all(hashlib.md5(x).hexdigest()+' '+f in out for f,x in d.items()) else 'EKSIK')
