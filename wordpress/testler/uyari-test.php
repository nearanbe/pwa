<?php // yerel: wp eval-file uyari-test.php — PHP uyarıları (REST taslak) ve ec_page sorgu alanları
$ok=0;$no=0;$k=function($a,$b)use(&$ok,&$no){$b?$ok++:$no++;echo $b?'OK   ':'HATA ',$a,"\n";};
$uy=[];set_error_handler(function($n,$m)use(&$uy){$uy[]=$m;return true;});
wp_set_current_user((int)get_users(['role'=>'administrator','fields'=>'ID','number'=>1])[0]);
$yap=function($yol,$v){$r=new WP_REST_Request('POST',$yol);$r->set_body_params($v);return rest_do_request($r);};
$a=$yap('/wp/v2/posts',['title'=>'Uyarı denemesi','slug'=>'uyari-denemesi-x','status'=>'draft','content'=>'x']);
$id=(int)$a->get_data()['id'];$k('taslak oluştu',$a->get_status()===201&&$id>0);$k('taslakta uyarı yok',!$uy);
$k('kısa ad doğru',get_post($id)->post_name==='uyari-denemesi-x'&&get_post($id)->post_parent===0);
$b=$yap('/wp/v2/posts',['title'=>'İki','slug'=>'uyari-denemesi-x','status'=>'draft','content'=>'x']);$id2=(int)$b->get_data()['id'];
$k('ikinci taslak ayrı kayıt',$id2>0&&$id2!==$id);
$uy=[];$c=$yap("/wp/v2/posts/$id",['title'=>'Değişti','slug'=>'uyari-denemesi-y']);
$k('güncelleme aynı yazıda, uyarısız',$c->get_status()===200&&(int)$c->get_data()['id']===$id&&get_post($id)->post_title==='Değişti'&&!$uy);
$d=$yap('/wp/v2/posts',['title'=>'Kısa','status'=>'publish','content'=>'kısa']);$k('kalite kapısı hâlâ durduruyor',$d->get_status()===400);
foreach([$id,$id2] as $x)wp_delete_post($x,true);
$f=fn($v)=>apply_filters('request',$v);
$k('ec sayfasında name/p/s atılır',$f(['ec_page'=>'services','ec_lang'=>'ru','name'=>'x','p'=>'5','s'=>'q'])===['ec_page'=>'services','ec_lang'=>'ru']);
$k('blog yazısı sorgusu değişmez',$f(['name'=>'yazi','ec_lang'=>'ru'])===['name'=>'yazi','ec_lang'=>'ru']);
$k('blog listesi sorgusu değişmez',$f(['paged'=>'2','ec_lang'=>'en'])===['paged'=>'2','ec_lang'=>'en']);
echo "$ok OK, $no HATA\n";
