<?php
global $wpdb, $PT_OK, $PT_BAD; $PT_OK=0; $PT_BAD=0;
function pt($c,$m){ global $PT_OK,$PT_BAD; if($c){$PT_OK++;} else {$PT_BAD++; echo "FAIL: $m\n";} }
$A=ec_table('agents'); $L=ec_table('listings'); $P=ec_table('points'); $Ph=ec_table('photos'); $I=ec_table('listing_i18n');
$now=ec_now(); $ago=fn($d)=>gmdate('Y-m-d H:i:s', time()-$d*86400);
$mk=function($f) use($wpdb,$A,$now){ $wpdb->insert($A, $f+['email'=>'pt'.wp_rand().'@x.test','status'=>'active','created_at'=>$now,'updated_at'=>$now]); return (int)$wpdb->insert_id; };
$off=$mk(['name'=>'PT Ofis','kind'=>'ofis']);
$dan=$mk(['name'=>'PT Danışman','kind'=>'danisman','parent_id'=>$off]);
$ind=$mk(['name'=>'PT Bağımsız','kind'=>'danisman']);
update_option('ec_puan', ['start'=>$ago(30)], false);
$s=ec_points_settings(); pt($s['earn']==10 && $s['bonus']==5 && $s['cap']==30,'defaults');
$ls=function($f) use($wpdb,$L,$ago){ $wpdb->insert($L, $f+['status'=>'published','mode'=>'sale','ptype'=>'apartment','city'=>'girne','created_at'=>$ago(25),'updated_at'=>$ago(20),'published_at'=>$ago(20),'source'=>'panel']); return (int)$wpdb->insert_id; };
$l1=$ls(['agent_id'=>$dan,'office_id'=>$off]);                 // ofise yazılır, bonus yok
$l2=$ls(['agent_id'=>$dan,'office_id'=>$off,'video_url'=>'https://youtu.be/x']); // bonus (8 foto)
for($i=0;$i<8;$i++) $wpdb->insert($Ph,['listing_id'=>$l2,'sort'=>$i,'path'=>"x$i.webp",'created_at'=>$now]);
$l3=$ls(['agent_id'=>$ind]);                                     // bağımsız
$l4=$ls(['agent_id'=>$ind,'published_at'=>$ago(5)]);             // 14 gün dolmadı
$l5=$ls(['agent_id'=>$ind,'source'=>'demo']);                    // demo
$l6=$ls(['agent_id'=>$ind,'source'=>'xml']);                     // xml 3
$l7=$ls(['agent_id'=>$ind,'created_at'=>$ago(60)]);              // eski ilan
$l8=$ls(['agent_id'=>$ind,'dup_of'=>$l3]);                       // kopya
$l9=$ls(['agent_id'=>$ind,'status'=>'passive']);                 // yayında değil
$won=ec_points_award();
pt(ec_points_balance($off)===25, 'ofis 10+15='.ec_points_balance($off));
pt(ec_points_balance($dan)===0, 'danışmanın kendi bakiyesi 0');
pt(ec_points_balance($ind)===13, 'bağımsız 10+3='.ec_points_balance($ind));
pt(count($won[$off]??[])===2 && count($won[$ind]??[])===2, 'kazanç listesi');
pt(ec_points_award()===[], 'ikinci tarama tekrar vermez');
pt((int)$wpdb->get_var("SELECT member_id FROM $P WHERE listing_id=$l1 AND kind='earn'")===$dan, 'katkı danışmana kayıtlı');
pt(count(ec_points_contrib($off))===1, 'katkı tablosu');
// kopya sonradan
$wpdb->update($L,['dup_of'=>$l1],['id'=>$l3]); ec_points_revoke_dups(); ec_points_revoke_dups();
pt(ec_points_balance($ind)===3, 'kopya geri alındı (bir kez) '.ec_points_balance($ind));
// aylık sınır
$s=get_option('ec_puan'); $s['cap']=1; update_option('ec_puan',$s,false);
$la=$ls(['agent_id'=>$ind]); $lb=$ls(['agent_id'=>$ind]);
ec_points_award();
pt(ec_points_balance($ind)===3, 'sınır dolu: yeni kazanç yok (xml bu ay sayıldı) '.ec_points_balance($ind));
$s['cap']=30; update_option('ec_puan',$s,false);
ec_points_award(); pt(ec_points_balance($ind)===23, 'sınır açılınca '.ec_points_balance($ind));
// harcama yetkisi
pt(!ec_points_can_spend(ec_agent($dan)) && ec_points_can_spend(ec_agent($off)), 'yalnız ofis harcar');
// sipariş: vitrin paketi (£3, 30 puan) — ofiste 25 puan var → yetmez
$promo=$wpdb->get_row("SELECT * FROM ".ec_table('packages')." WHERE promos<>'' AND (features='' OR features IS NULL) AND amount>0 ORDER BY amount ASC LIMIT 1",ARRAY_A);
pt((bool)$promo,'vitrin paketi var');
echo "promo {$promo['name']} {$promo['amount']} {$promo['currency']}\n";
$gbp=($promo['currency']==='GBP')?(float)$promo['amount']:ec_to_gbp((float)$promo['amount'],$promo['currency']);
$need=(int)ceil(round($gbp/0.10,6));
ec_points_admin_adjust($off, -ec_points_balance($off), 'sıfırla', 1);
pt(ec_points_balance($off)===0,'sıfırlandı');
ec_points_admin_adjust($off, $need-1, 'test', 1);
$q=ec_points_quote(ec_agent($off),$promo); pt($q[0]===0,'puan yetmezse vitrin teklif yok');
$r=ec_order_create(ec_agent($off),(int)$promo['id'],'points'); pt(is_wp_error($r),'yetmeyen puanla sipariş reddedilir');
ec_points_admin_adjust($off, 1, 'test', 1);
$bal=ec_points_balance($off); pt($bal===$need,'yönetici ekledi');
$o=ec_order_create(ec_agent($off),(int)$promo['id'],'points');
pt(!is_wp_error($o) && $o['status']==='paid' && $o['method']==='points' && (int)$o['points']===$need, 'vitrin puanla ödendi '.(is_wp_error($o)?$o->get_error_message():$o['status'].' '.$o['points']));
pt(ec_points_balance($off)===$bal-$need,'puan düştü');
pt((bool)$wpdb->get_var($wpdb->prepare("SELECT id FROM ".ec_table('subscriptions')." WHERE agent_id=%d AND package_id=%d",$off,$promo['id'])),'vitrin hakkı tanımlandı');
// danışman harcayamaz
$r=ec_order_create(ec_agent($dan),(int)$promo['id'],'points'); pt(is_wp_error($r),'danışman puanla alamaz');
// paket %50 havale
$pk=$wpdb->get_row("SELECT * FROM ".ec_table('packages')." WHERE (promos='' OR promos IS NULL) AND amount>=30 AND active=1 ORDER BY amount ASC LIMIT 1",ARRAY_A);
echo "pkg {$pk['name']} {$pk['amount']} {$pk['currency']}\n";
ec_points_admin_adjust($off, 1000, 'test', 1);
$b0=ec_points_balance($off);
$o2=ec_order_create(ec_agent($off),(int)$pk['id'],'bank',true);
$half=round($pk['amount']/2,2);
pt(!is_wp_error($o2) && abs((float)$o2['amount']-$half)<0.01 && (int)$o2['points']===(int)round($pk['amount']*0.5/0.10), 'paket yarısı puanla: '.(is_wp_error($o2)?$o2->get_error_message():$o2['amount'].' + '.$o2['points']));
pt($o2['status']==='pending' && $o2['method']==='bank' && $o2['amount_try']>0, 'kalan havale TL ile');
pt(ec_points_balance($off)===$b0-(int)$o2['points'],'paket puanı düştü');
// iptal → iade (bir kez)
$wpdb->update(ec_table('orders'),['status'=>'cancelled'],['id'=>$o2['id']]); do_action('ec_order_status_changed',(int)$o2['id'],'cancelled'); do_action('ec_order_status_changed',(int)$o2['id'],'cancelled');
pt(ec_points_balance($off)===$b0,'iptalde iade (tek)');
// puansız normal sipariş değişmedi
$o3=ec_order_create(ec_agent($ind),(int)$pk['id'],'bank'); pt(!is_wp_error($o3) && abs($o3['amount']-$pk['amount'])<0.01 && (int)$o3['points']===0,'puansız sipariş aynı');
// süre dolumu
$wpdb->query($wpdb->prepare("UPDATE $P SET created_at=%s WHERE wallet_id=%d AND kind IN ('earn','bonus')", $ago(400), $ind));
$bi=ec_points_balance($ind); ec_points_expire(); ec_points_expire();
pt(ec_points_balance($ind)===0 && $bi>0,'12 ay dolan silindi '.$bi.'→'.ec_points_balance($ind));
// yasal metin
$d=ec_legal_docs(); foreach(['tr','en','ru','de','ar'] as $l) pt(substr_count($d['terms']['html'][$l]??'','id="ec-pts"')===1,"şartlar $l");
pt(strpos($d['terms']['html']['tr'],'id="ec-pts"') < strpos($d['terms']['html']['tr'],'<h2>7.'),'madde 6 ile 7 arasında');
// telegram filtresi
pt(apply_filters('ec_tga_command_extra',false,'0','/puan','')===true,'tg /puan');
pt(apply_filters('ec_tga_command_extra',false,'0','/son','')===false,'tg başka komut');
// temizlik
foreach([$off,$dan,$ind] as $id){ $wpdb->delete($A,['id'=>$id]); $wpdb->delete($P,['wallet_id'=>$id]); $wpdb->delete(ec_table('orders'),['agent_id'=>$id]); $wpdb->delete(ec_table('subscriptions'),['agent_id'=>$id]); }
$wpdb->query("DELETE FROM $L WHERE agent_id IN ($dan,$ind)"); $wpdb->query("DELETE FROM $Ph WHERE listing_id=$l2");
delete_option('ec_puan');
echo "OK $PT_OK / BAD $PT_BAD\n";
