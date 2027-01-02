<?php
/* Gizli tapu konumu (adacasa-core 1.43) — çalıştır: bash /home/user/adatest/w eval-file parsel-test.php */
global $wpdb, $T_OK, $T_BAD; $T_OK=0; $T_BAD=0;
function tt($c,$m){ global $T_OK,$T_BAD; if($c){$T_OK++;} else {$T_BAD++; echo "FAIL: $m\n";} }
do_action('admin_init');
$PC=ec_table('parcels'); $A=ec_table('agents'); $now=ec_now();
tt($wpdb->get_var("SHOW TABLES LIKE '$PC'")===$PC, 'tablo var');
tt((int) get_option('ec_db_version') >= 32, 'db 32+');

// temizleme
$c=ec_parcel_clean(['village'=>' <b>Alsancak</b> ','sheet'=>'XII/7','block'=>'12','parcel'=>"345;DROP",'x'=>'y']);
tt($c==['village'=>'Alsancak','sheet'=>'XII/7','block'=>'12','parcel'=>'345DROP'], 'temizleme '.json_encode($c));
tt(ec_parcel_clean(['village'=>'  ','parcel'=>''])===[], 'boş → boş dizi');
tt(ec_parcel_clean('metin')===[], 'dizi değilse boş');
tt(mb_strlen(ec_parcel_clean(['village'=>str_repeat('ğ',200)])['village'])===80, 'uzunluk sınırı');

// ilan oluştur (gövdede parcel anahtarı ilanı bozmamalı)
$n=wp_rand(); $wpdb->insert($A,['name'=>'Parsel Test Ofis','kind'=>'ofis','email'=>"pc$n@x.test",'phone'=>'+90533'.substr((string)$n,0,7),'slug'=>'pc-'.$n,'status'=>'active','created_at'=>$now,'updated_at'=>$now]);
$aid=(int)$wpdb->insert_id;
$id=ec_listing_create(['mode'=>'sale','ptype'=>'konut','city'=>'girne','price'=>150000,'currency'=>'GBP','deed_type'=>'esdeger','status'=>'draft','parcel'=>['block'=>'1'],'i18n'=>['tr'=>['title'=>'Parsel deneme dairesi','description'=>'Deneme açıklaması']]],$aid,'panel');
tt(is_int($id) && $id>0, 'ilan oluştu '.(is_wp_error($id)?json_encode($id->get_error_data()):''));
tt(ec_parcel_get($id)===null, 'ec_listing_create parcel yazmaz (yalnız REST kancası)');

// REST kancası: POST
$req=new WP_REST_Request('POST','/'.EC_NS.'/listings');
$req->set_header('content-type','application/json');
$req->set_body(wp_json_encode(['parcel'=>['village'=>'Alsancak','sheet'=>'XII/7','block'=>'12','parcel'=>'345']]));
$res=new WP_REST_Response(['id'=>$id],201);
apply_filters('rest_post_dispatch',$res,rest_get_server(),$req);
tt(ec_parcel_get($id)==['village'=>'Alsancak','sheet'=>'XII/7','block'=>'12','parcel'=>'345'], 'POST sonrası kaydedildi');
tt(ec_parcel_line($id)==='Alsancak · Pafta XII/7 · Ada 12 · Parsel 345', 'özet satırı '.ec_parcel_line($id));

// PATCH: url id kullanılır, gövdedeki id ezmez
$other=ec_listing_create(['mode'=>'sale','ptype'=>'konut','city'=>'girne','price'=>1,'currency'=>'GBP','status'=>'draft','i18n'=>['tr'=>['title'=>'Diğer','description'=>'x']]],$aid,'panel');
$req=new WP_REST_Request('PATCH','/'.EC_NS.'/listings/'.$id);
$req->set_url_params(['id'=>(string)$id]);
$req->set_header('content-type','application/json');
$req->set_body(wp_json_encode(['id'=>$other,'parcel'=>['village'=>'Lapta','block'=>'7','parcel'=>'88']]));
apply_filters('rest_post_dispatch',new WP_REST_Response(['id'=>$id]),rest_get_server(),$req);
tt((ec_parcel_get($id)['village']??'')==='Lapta', 'PATCH güncelledi');
tt(ec_parcel_get($other)===null, 'gövdedeki id başka ilana yazdırmaz');

// parcel anahtarı yoksa dokunmaz
$req=new WP_REST_Request('PATCH','/'.EC_NS.'/listings/'.$id); $req->set_url_params(['id'=>(string)$id]);
$req->set_header('content-type','application/json'); $req->set_body(wp_json_encode(['price'=>160000]));
apply_filters('rest_post_dispatch',new WP_REST_Response(['id'=>$id]),rest_get_server(),$req);
tt((ec_parcel_get($id)['village']??'')==='Lapta', 'parcel gönderilmezse korunur');

// hata yanıtında yazmaz
$req=new WP_REST_Request('PATCH','/'.EC_NS.'/listings/'.$id); $req->set_url_params(['id'=>(string)$id]);
$req->set_header('content-type','application/json'); $req->set_body(wp_json_encode(['parcel'=>['village'=>'Hata']]));
$err=new WP_REST_Response(['code'=>'x'],400);
apply_filters('rest_post_dispatch',$err,rest_get_server(),$req);
tt((ec_parcel_get($id)['village']??'')==='Lapta', 'hatalı yanıtta yazılmaz');

// başka rota etkilenmez
$req=new WP_REST_Request('POST','/'.EC_NS.'/listings/'.$id.'/lead'); $req->set_header('content-type','application/json'); $req->set_body(wp_json_encode(['parcel'=>['village'=>'Lead']]));
apply_filters('rest_post_dispatch',new WP_REST_Response(['id'=>$id]),rest_get_server(),$req);
tt((ec_parcel_get($id)['village']??'')==='Lapta', 'lead rotası yazamaz');

// Herkese açık çıktılarda yok
$wpdb->update(ec_table('listings'),['status'=>'published','published_at'=>$now],['id'=>$id]);
foreach (['tr','en','ar'] as $lg) {
    $pub=wp_json_encode(ec_listing_get($id,$lg,true));
    tt(!str_contains($pub,'Lapta') && !str_contains($pub,'"parcel"'), "ilan çıktısında yok ($lg)");
}
$s=wp_json_encode(ec_listing_search(['q'=>'Parsel deneme'],'tr',1,24));
tt(!str_contains($s,'Lapta'), 'arama çıktısında yok');
$own=wp_json_encode(ec_listings_present([ec_listing_row($id)],'tr',true));
tt(!str_contains($own,'Lapta'), 'present() içinde yok (yalnız panel ekler)');

// Doğrulama bildirimi metni
$vt=ec_table('verify_docs');
$wpdb->insert($vt,['listing_id'=>$id,'agent_id'=>$aid,'kind'=>'tapu','path'=>'yok.jpg','mime'=>'image/jpeg','status'=>'pending','created_at'=>$now]);
$vid=(int)$wpdb->insert_id;
$sent=[]; add_filter('pre_wp_mail',function($n,$a) use(&$sent){ $sent[]=$a['message']; return true; },10,2);
add_filter('pre_http_request',function($p,$args,$url) use(&$sent){ if(str_contains($url,'telegram')){ $sent[]=is_string($args['body']??'')?$args['body']:wp_json_encode($args['body']); return ['headers'=>[],'body'=>'{"ok":true}','response'=>['code'=>200,'message'=>'OK'],'cookies'=>[],'filename'=>null]; } return $p; },10,3);
ec_verify_notify_admin($vid);
$msg=implode("\n",$sent);
tt(str_contains($msg,'Tapu konumu (gizli): Lapta · Ada 7 · Parsel 88') || str_contains($msg,'Lapta'), 'yönetici bildiriminde konum var');

// silme
do_action('ec_listing_deleted',$id);
tt(ec_parcel_get($id)===null, 'ilan silinince konum silinir');
ec_parcel_set($other,['village'=>'X']); ec_parcel_set($other,['village'=>'']); tt(ec_parcel_get($other)===null, 'boş kayıt siler');

// temizlik
$wpdb->delete($vt,['id'=>$vid]); $wpdb->query($wpdb->prepare('DELETE FROM '.ec_table('listings').' WHERE id IN (%d,%d)',$id,$other)); $wpdb->delete($A,['id'=>$aid]);
echo "\nSonuç: $T_OK başarılı, $T_BAD başarısız\n";
