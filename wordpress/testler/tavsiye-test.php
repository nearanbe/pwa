<?php
/* Tavsiye puanı (adacasa-core 1.42) — çalıştır: bash /home/user/adatest/w eval-file tavsiye-test.php */
global $wpdb, $T_OK, $T_BAD; $T_OK=0; $T_BAD=0;
function tt($c,$m){ global $T_OK,$T_BAD; if($c){$T_OK++;} else {$T_BAD++; echo "FAIL: $m\n";} }
$A=ec_table('agents'); $L=ec_table('listings'); $R=ec_table('referrals'); $P=ec_table('points');
tt($wpdb->get_var("SHOW TABLES LIKE '$R'")===$R, 'tablo var');
$now=ec_now(); $ago=fn($d)=>gmdate('Y-m-d H:i:s', time()-$d*86400);
$mk=function($f) use($wpdb,$A,$now){ $n=wp_rand(); $wpdb->insert($A, $f+['email'=>"rf$n@x.test",'phone'=>'+90533'.substr((string)$n,0,7),'slug'=>'rf-'.$n,'status'=>'active','created_at'=>$now,'updated_at'=>$now]); return (int)$wpdb->insert_id; };
$ls=function($aid,$f=[]) use($wpdb,$L,$ago){ $wpdb->insert($L, $f+['agent_id'=>$aid,'status'=>'published','mode'=>'sale','ptype'=>'apartment','city'=>'girne','created_at'=>$ago(20),'updated_at'=>$ago(20),'published_at'=>$ago(20),'source'=>'panel']); return (int)$wpdb->insert_id; };
$s=(array)get_option('ec_puan',[]); unset($s['ref_on'],$s['ref_pts'],$s['ref_min'],$s['ref_days'],$s['ref_cap']); $s['on']=1; update_option('ec_puan',$s,false);
$rs=ec_ref_settings(); tt($rs['pts']===500 && $rs['min']===5 && $rs['days']===14, 'varsayılanlar');
tt(abs(ec_points_gbp(500)-50.0)<0.001, '500 puan = £50');

$eden=$mk(['name'=>'Gold Mark Emlak','kind'=>'ofis','slug'=>'gold-mark-emlak-x']);
$code=ec_ref_code(ec_agent($eden));
tt($code==='GOLDMARKEM'.$eden, 'kod biçimi '.$code);
tt((int)(ec_ref_agent_by_code(strtolower($code))['id']??0)===$eden, 'kod küçük harfle de çözülür');
tt(ec_ref_agent_by_code('XYZ'.$eden)===null, 'yanlış harf kısmı reddedilir');
tt(str_contains(ec_ref_link(ec_agent($eden),'en'), 'davet='.$code), 'bağlantı');

// Kayıt formu ile
$in=['kind'=>'ofis','name'=>'Yeni Ofis RF','email'=>'yeni'.wp_rand().'@x.test','phone'=>'+905338887766','password'=>'abcdefgh1','consent'=>1,'davet'=>$code,'lang'=>'tr'];
add_filter('ec_turnstile_verify_override','__return_true');
$yeni=ec_member_register($in);
if (is_wp_error($yeni)) { echo 'register err: '.print_r($yeni->get_error_data(),true); }
tt(is_int($yeni) && $yeni>0, 'kayıt oldu');
$row=$wpdb->get_row($wpdb->prepare("SELECT * FROM $R WHERE referred_id=%d",$yeni),ARRAY_A);
tt($row && (int)$row['referrer_id']===$eden && $row['status']==='pending', 'tavsiye satırı pending');
tt(is_wp_error(ec_ref_link_members($eden,$yeni)), 'ikinci bağ reddedilir');

// Şartlar
$wpdb->update($A,['status'=>'pending'],['id'=>$yeni]);
ec_ref_award(); tt($wpdb->get_var("SELECT status FROM $R WHERE referred_id=$yeni")==='pending', 'onaysız üye: bekliyor');
tt(str_contains((string)$wpdb->get_var("SELECT note FROM $R WHERE referred_id=$yeni"),'onaylanmadı'), 'not: onay');
$wpdb->update($A,['status'=>'active'],['id'=>$yeni]);
ec_ref_award(); tt(str_contains((string)$wpdb->get_var("SELECT note FROM $R WHERE referred_id=$yeni"),'gün'), '14 gün dolmadı');
$wpdb->update($A,['created_at'=>$ago(15)],['id'=>$yeni]);
for($i=0;$i<4;$i++) $ls($yeni);
$ls($yeni,['source'=>'demo']); $ls($yeni,['status'=>'passive']); $ls($yeni,['dup_of'=>1]);
ec_ref_award(); tt(str_contains((string)$wpdb->get_var("SELECT note FROM $R WHERE referred_id=$yeni"),'4/5'), '4/5 gerçek ilan (demo/pasif/kopya sayılmaz)');
tt(ec_points_balance($eden)===0 && ec_points_balance($yeni)===0, 'henüz puan yok');
$ls($yeni);
tt(ec_ref_award()===1, 'şart doldu, ödül');
tt(ec_points_balance($eden)===500 && ec_points_balance($yeni)===500, 'iki tarafa 500 '.ec_points_balance($eden).'/'.ec_points_balance($yeni));
tt($wpdb->get_var("SELECT status FROM $R WHERE referred_id=$yeni")==='paid', 'paid');
tt(ec_ref_award()===0 && ec_points_balance($eden)===500, 'tekrar vermez');
tt((int)$wpdb->get_var("SELECT COUNT(*) FROM $P WHERE kind='referral' AND wallet_id IN ($eden,$yeni)")===2, 'iki defter satırı');

// Kilit: paket ödemesinde kullanılamaz, vitrinde kullanılır
tt(ec_ref_locked($eden)===500, 'kilitli 500');
$pkg=$wpdb->get_row("SELECT * FROM ".ec_table('packages')." WHERE (promos='' OR promos IS NULL) AND features<>'' AND amount>0 AND active=1 ORDER BY amount ASC LIMIT 1",ARRAY_A);
if(!$pkg) $pkg=$wpdb->get_row("SELECT * FROM ".ec_table('packages')." WHERE (promos='' OR promos IS NULL) AND amount>0 ORDER BY amount ASC LIMIT 1",ARRAY_A);
$q=ec_points_quote(ec_agent($eden),$pkg); tt($q[0]===0, 'pakete tavsiye puanı kullanılmaz ('.$pkg['name'].') '.$q[0]);
ec_points_admin_adjust($eden, 100, 'test ilan puanı', 1);
$q=ec_points_quote(ec_agent($eden),$pkg); tt($q[0]>0 && $q[0]<=100, 'ilan puanı pakette kullanılır '.$q[0]);
$promo=$wpdb->get_row("SELECT * FROM ".ec_table('packages')." WHERE promos<>'' AND (features='' OR features IS NULL) AND amount>0 ORDER BY amount ASC LIMIT 1",ARRAY_A);
$q=ec_points_quote(ec_agent($eden),$promo); tt($q[2]===true, 'vitrin puanla alınabilir');
$o=ec_order_create(ec_agent($eden),(int)$promo['id'],'points');
tt(!is_wp_error($o) && $o['status']==='paid', 'vitrin tavsiye puanıyla ödendi');
tt(ec_ref_locked($eden)===max(0,500-(int)$o['points']), 'vitrin harcaması kilidi azaltır '.ec_ref_locked($eden));

// Kötüye kullanım
$ekip=$mk(['name'=>'Ekip Danışmanı','kind'=>'danisman','parent_id'=>$eden,'created_at'=>$ago(20)]);
tt(ec_ref_link_members($eden,$ekip)===true, 'bağ kurulur');
for($i=0;$i<5;$i++) $ls($ekip);
ec_ref_award(); tt($wpdb->get_var("SELECT note FROM $R WHERE referred_id=$ekip")==='aynı ofis ekibi', 'aynı ekip sayılmaz');
$ikiz=$mk(['name'=>'İkiz','kind'=>'ofis','phone'=>ec_agent($eden)['phone']]);
tt(is_wp_error(ec_ref_link_members($eden,$ikiz)), 'aynı telefon reddedilir');
$sahibi=$mk(['name'=>'Ev Sahibi','kind'=>'sahibi','created_at'=>$ago(20)]);
ec_ref_link_members($eden,$sahibi); for($i=0;$i<5;$i++) $ls($sahibi);
ec_ref_award(); tt($wpdb->get_var("SELECT status FROM $R WHERE referred_id=$sahibi")==='pending', 'ev sahibi tavsiyesi puan almaz');
$wpdb->update($R,['created_at'=>$ago(181)],['referred_id'=>$sahibi]); ec_ref_award();
tt($wpdb->get_var("SELECT status FROM $R WHERE referred_id=$sahibi")==='void', '180 gün sonra düşer');
update_option('ec_paket_muaf', array_merge((array)get_option('ec_paket_muaf',[]),[]), false);
$muaf=(array)get_option('ec_paket_muaf',[]); $m0=(int)($muaf[0]??0);
if($m0) tt(is_wp_error(ec_ref_link_members($m0,$sahibi+999999)) , 'muaf hesap katılmaz');

// Yıllık sınır
$s=(array)get_option('ec_puan',[]); $s['ref_cap']=1; update_option('ec_puan',$s,false);
$y2=$mk(['name'=>'İkinci Ofis','kind'=>'insaat','created_at'=>$ago(20)]); ec_ref_link_members($eden,$y2); for($i=0;$i<5;$i++) $ls($y2);
$b=ec_points_balance($eden); ec_ref_award();
tt(ec_points_balance($eden)===$b && ec_points_balance($y2)===500, 'sınır dolunca tavsiye eden almaz, yeni üye alır');
unset($s['ref_cap']); update_option('ec_puan',$s,false);

// Şartlar metni, REST, Telegram
$docs=ec_legal_docs();
foreach(['tr','en','ru','de','ar'] as $lg){ $h=$docs['terms']['html'][$lg]??''; tt(str_contains($h,'id="ec-ref"') && strpos($h,'ec-ref')<strpos($h,'<h2>7.'), "şartlar $lg"); }
$sum=ec_ref_summary(ec_agent($eden)); tt($sum['code']===$code && count($sum['list'])>=4, 'özet');
$sent=[]; add_filter('pre_http_request', function($p,$a,$u) use(&$sent){ if(str_contains($u,'api.telegram.org')){ $sent[]=$a['body']; return ['response'=>['code'=>200],'body'=>'{"ok":true,"result":{"message_id":1}}']; } return $p; },10,3);
tt(ec_ref_tg_command('1', ec_agent($eden), '/davet')===true, '/davet komutu');
tt(!ec_ref_tg_command('1', ec_agent($eden), 'merhaba'), 'başka metin değil');
// ---- Doğrulanmış ofis ----
$sent=[];
$tmp=wp_tempnam('ov'); $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='); file_put_contents($tmp.'.png',$png);
$of=$mk(['name'=>'Doğrulama Ofisi','kind'=>'ofis','verified'=>0]);
$res=ec_verify_office_submit($of,$tmp.'.png','birlik'); tt(is_int($res), 'ofis belgesi alındı');
tt(ec_verify_office_pending($of), 'bekliyor');
$d=ec_verify_row($res); tt((int)$d['listing_id']===0 && $d['kind']==='birlik' && is_file(ec_verify_dir().'/'.$d['path']), 'satır ve dosya');
tt(count(array_filter($sent,fn($b)=>is_string($b)&&str_contains($b,'Ofis doğrulama belgesi')))>0 || !ec_tg_ready(), 'yöneticiye bildirim');
$res2=ec_verify_office_submit($of,$tmp.'.png','ruhsat'); tt(ec_verify_row($res)['status']==='replaced', 'yeni belge eskisini değiştirir');
tt(ec_verify_decide($res2,'approve'), 'onay');
tt((int)ec_agent($of)['verified']===1, 'agents.verified = 1');
tt(ec_verify_row($res2)['path']==='' , 'belge dosyası silindi');
tt(is_wp_error(ec_verify_office_submit($of,$tmp.'.png')), 'doğrulanmış hesap tekrar gönderemez');
$sh=$mk(['name'=>'Sahip','kind'=>'sahibi']); tt(is_wp_error(ec_verify_office_submit($sh,$tmp.'.png')), 'ev sahibi gönderemez');
$of2=$mk(['name'=>'Red Ofisi','kind'=>'insaat']); $r3=ec_verify_office_submit($of2,$tmp.'.png');
tt(ec_verify_decide($r3,'reject','Belge okunamadı ya da ilan bilgileriyle eşleşmedi.') && (int)ec_agent($of2)['verified']===0 && ec_verify_row($r3)['note']==='Belge okunamadı ya da hesap bilgileriyle eşleşmedi.', 'ret: rozet yok, not ofise uygun');
tt(!ec_verify_decide($r3,'approve'), 'karar verilmiş belge tekrar onaylanmaz');
@unlink($tmp); @unlink($tmp.'.png');
echo "TAVSİYE: $T_OK geçti, $T_BAD hata\n";
