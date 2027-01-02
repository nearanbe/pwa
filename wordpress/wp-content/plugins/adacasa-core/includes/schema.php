<?php
/**
 * Veri tabloları. WordPress'in posts/postmeta yapısı KULLANILMAZ:
 * tablolar ileride PostgreSQL'e (Supabase) birebir taşınacak şekilde tasarlandı.
 * Alan adları docs/veri-modeli.md ile aynıdır; değişiklik yaparken ikisini birlikte güncelle.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_table(string $name): string
{
    global $wpdb;
    return $wpdb->prefix . 'ec_' . $name;
}

function ec_install_schema(): void
{
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $c = $wpdb->get_charset_collate();

    $agents = ec_table('agents');
    $listings = ec_table('listings');
    $i18n = ec_table('listing_i18n');
    $photos = ec_table('photos');
    $projects = ec_table('projects');

    dbDelta("CREATE TABLE $agents (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  wp_user_id bigint(20) unsigned DEFAULT NULL,
  kind varchar(20) NOT NULL DEFAULT 'danisman',
  company_type varchar(40) DEFAULT NULL,
  name varchar(190) NOT NULL,
  slug varchar(60) DEFAULT NULL,
  logo_path varchar(255) DEFAULT NULL,
  bio text,
  license_no varchar(60) DEFAULT NULL,
  title varchar(80) DEFAULT NULL,
  parent_id bigint(20) unsigned DEFAULT NULL,
  team_invite bigint(20) unsigned DEFAULT NULL,
  team_request bigint(20) unsigned DEFAULT NULL,
  team_via bigint(20) unsigned DEFAULT NULL,
  team_share tinyint(1) NOT NULL DEFAULT 0,
  team_lim_listings int(10) unsigned NOT NULL DEFAULT 0,
  team_lim_promos int(10) unsigned NOT NULL DEFAULT 0,
  verified tinyint(1) NOT NULL DEFAULT 0,
  address varchar(255) DEFAULT NULL,
  website varchar(190) DEFAULT NULL,
  socials text,
  email_verified tinyint(1) NOT NULL DEFAULT 0,
  verify_token char(40) DEFAULT NULL,
  consent_at datetime DEFAULT NULL,
  telegram_opt_in tinyint(1) NOT NULL DEFAULT 0,
  telegram_username varchar(64) DEFAULT NULL,
  telegram_link_code char(12) DEFAULT NULL,
  telegram_link_expires datetime DEFAULT NULL,
  office varchar(190) DEFAULT NULL,
  contact_person varchar(190) DEFAULT NULL,
  email varchar(190) NOT NULL,
  phone varchar(40) DEFAULT NULL,
  whatsapp varchar(40) DEFAULT NULL,
  city varchar(40) DEFAULT NULL,
  telegram_chat_id varchar(40) DEFAULT NULL,
  social_auto tinyint(1) NOT NULL DEFAULT 1,
  social_lang varchar(10) NOT NULL DEFAULT 'tr+en',
  social_sign varchar(255) DEFAULT NULL,
  api_key_hash char(64) DEFAULT NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY status (status),
  KEY api_key_hash (api_key_hash),
  KEY email (email),
  KEY slug (slug),
  KEY parent_id (parent_id),
  KEY wp_user_id (wp_user_id),
  KEY telegram_chat_id (telegram_chat_id)
) $c;");

    dbDelta("CREATE TABLE $listings (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  agent_id bigint(20) unsigned DEFAULT NULL,
  office_id bigint(20) unsigned DEFAULT NULL,
  hold_office_id bigint(20) unsigned DEFAULT NULL,
  hold_prev_status varchar(20) DEFAULT NULL,
  confirmed_at datetime DEFAULT NULL,
  confirm_asked_at datetime DEFAULT NULL,
  verified_at datetime DEFAULT NULL,
  status varchar(20) NOT NULL DEFAULT 'draft',
  mode varchar(10) NOT NULL,
  ptype varchar(20) NOT NULL,
  subtype varchar(40) DEFAULT NULL,
  city varchar(40) NOT NULL,
  district varchar(80) DEFAULT NULL,
  price decimal(14,2) NOT NULL DEFAULT 0,
  currency char(3) NOT NULL DEFAULT 'GBP',
  price_gbp decimal(14,2) NOT NULL DEFAULT 0,
  area_m2 int(10) unsigned DEFAULT NULL,
  rooms varchar(10) DEFAULT NULL,
  baths tinyint(3) unsigned DEFAULT NULL,
  deed_type varchar(30) DEFAULT NULL,
  rent_term tinyint(3) unsigned DEFAULT NULL,
  deposit_months decimal(3,1) DEFAULT NULL,
  commission varchar(10) DEFAULT NULL,
  commission_amount decimal(12,2) DEFAULT NULL,
  fee_type varchar(10) DEFAULT NULL,
  min_nights tinyint(3) unsigned DEFAULT NULL,
  zoning_ratio decimal(5,1) DEFAULT NULL,
  floor_permit tinyint(3) unsigned DEFAULT NULL,
  fee_amount decimal(12,2) DEFAULT NULL,
  furnished tinyint(1) DEFAULT NULL,
  features text,
  vat_paid tinyint(1) DEFAULT NULL,
  transformer_paid tinyint(1) DEFAULT NULL,
  sea_distance_m int(10) unsigned DEFAULT NULL,
  floor varchar(10) DEFAULT NULL,
  total_floors tinyint(3) unsigned DEFAULT NULL,
  year_built smallint(5) unsigned DEFAULT NULL,
  payment_plan varchar(190) DEFAULT NULL,
  video_url varchar(255) DEFAULT NULL,
  tour_url varchar(255) DEFAULT NULL,
  project_id bigint(20) unsigned DEFAULT NULL,
  reject_reason varchar(255) DEFAULT NULL,
  lat decimal(9,6) DEFAULT NULL,
  lng decimal(9,6) DEFAULT NULL,
  featured_until datetime DEFAULT NULL,
  home_until datetime DEFAULT NULL,
  cat_until datetime DEFAULT NULL,
  urgent_until datetime DEFAULT NULL,
  bumped_at datetime DEFAULT NULL,
  source varchar(20) NOT NULL DEFAULT 'panel',
  views int(10) unsigned NOT NULL DEFAULT 0,
  text_md5 char(32) DEFAULT NULL,
  text_hash bigint(20) DEFAULT NULL,
  dup_of bigint(20) unsigned DEFAULT NULL,
  dup_checked datetime DEFAULT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  published_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY text_md5 (text_md5),
  KEY search (status,mode,ptype,city),
  KEY price_gbp (price_gbp),
  KEY agent_id (agent_id),
  KEY office_id (office_id),
  KEY hold_office_id (hold_office_id),
  KEY featured_until (featured_until),
  KEY home_until (home_until),
  KEY cat_until (cat_until)
) $c;");

    dbDelta("CREATE TABLE $i18n (
  listing_id bigint(20) unsigned NOT NULL,
  lang char(2) NOT NULL,
  title varchar(200) NOT NULL,
  slug varchar(200) NOT NULL,
  description text,
  PRIMARY KEY  (listing_id,lang)
) $c;");

    dbDelta("CREATE TABLE $photos (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  listing_id bigint(20) unsigned NOT NULL,
  sort smallint(5) unsigned NOT NULL DEFAULT 0,
  path varchar(255) NOT NULL,
  width int(10) unsigned DEFAULT NULL,
  height int(10) unsigned DEFAULT NULL,
  phash bigint(20) DEFAULT NULL,
  phash2 bigint(20) DEFAULT NULL,
  staged tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY listing_id (listing_id,sort),
  KEY phash (phash)
) $c;");

    dbDelta("CREATE TABLE $projects (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  agent_id bigint(20) unsigned DEFAULT NULL,
  status varchar(20) NOT NULL DEFAULT 'published',
  name varchar(190) NOT NULL,
  slug varchar(190) NOT NULL DEFAULT '',
  developer varchar(190) DEFAULT NULL,
  city varchar(40) NOT NULL,
  district varchar(80) DEFAULT NULL,
  units int(10) unsigned DEFAULT NULL,
  delivery_date date DEFAULT NULL,
  price_min_gbp decimal(14,2) DEFAULT NULL,
  price_max_gbp decimal(14,2) DEFAULT NULL,
  payment_plan varchar(190) DEFAULT NULL,
  desc_tr text,
  desc_en text,
  desc_ru text,
  desc_de text,
  desc_ar text,
  cover_path varchar(255) DEFAULT NULL,
  cover_ai tinyint(1) NOT NULL DEFAULT 0,
  unit_types text,
  amenities text,
  progress tinyint(3) unsigned DEFAULT NULL,
  down_payment_pct tinyint(3) unsigned DEFAULT NULL,
  installments smallint(5) unsigned DEFAULT NULL,
  video_url varchar(255) DEFAULT NULL,
  lat decimal(9,6) DEFAULT NULL,
  lng decimal(9,6) DEFAULT NULL,
  project_type varchar(20) DEFAULT NULL,
  build_status varchar(20) DEFAULT NULL,
  land_m2 int(10) unsigned DEFAULT NULL,
  key_pct tinyint(3) unsigned DEFAULT NULL,
  post_months smallint(5) unsigned DEFAULT NULL,
  interest_free tinyint(1) DEFAULT NULL,
  stock mediumtext,
  updates mediumtext,
  nearby text,
  places mediumtext,
  permit_no varchar(80) DEFAULT NULL,
  dev_since smallint(5) unsigned DEFAULT NULL,
  dev_delivered smallint(5) unsigned DEFAULT NULL,
  plan_tier varchar(10) DEFAULT NULL,
  plan_until datetime DEFAULT NULL,
  reject_reason varchar(255) DEFAULT NULL,
  source varchar(20) NOT NULL DEFAULT 'panel',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY city (city),
  KEY agent_id (agent_id)
) $c;");

    // Fiyat endeksi: her ay, şehir, ilan türü ve emlak tipi için m² medyanı (ilan fiyatlarından)
    $index = ec_table('price_index');
    dbDelta("CREATE TABLE $index (
  period char(7) NOT NULL,
  city varchar(40) NOT NULL,
  mode varchar(10) NOT NULL,
  ptype varchar(20) NOT NULL,
  median_m2_gbp decimal(12,2) NOT NULL DEFAULT 0,
  avg_price_gbp decimal(14,2) NOT NULL DEFAULT 0,
  n int(10) unsigned NOT NULL DEFAULT 0,
  is_demo tinyint(1) NOT NULL DEFAULT 0,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (period,city,mode,ptype)
) $c;");

    // Proje medyası: galeri fotoğrafları, kat planları, broşür (PDF)
    $media = ec_table('project_media');
    dbDelta("CREATE TABLE $media (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  project_id bigint(20) unsigned NOT NULL,
  kind varchar(12) NOT NULL DEFAULT 'photo',
  path varchar(255) NOT NULL,
  title varchar(190) DEFAULT NULL,
  width int(10) unsigned DEFAULT NULL,
  height int(10) unsigned DEFAULT NULL,
  sort smallint(5) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY project_id (project_id,kind,sort)
) $c;");

    // Talepler: ilan / proje sayfasındaki "Mesaj gönder" formu
    $leads = ec_table('leads');
    dbDelta("CREATE TABLE $leads (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  agent_id bigint(20) unsigned DEFAULT NULL,
  listing_id bigint(20) unsigned DEFAULT NULL,
  project_id bigint(20) unsigned DEFAULT NULL,
  name varchar(120) NOT NULL,
  email varchar(190) DEFAULT NULL,
  phone varchar(40) DEFAULT NULL,
  message text,
  lang char(2) NOT NULL DEFAULT 'tr',
  status varchar(12) NOT NULL DEFAULT 'new',
  kind varchar(12) NOT NULL DEFAULT 'message',
  stage varchar(16) NOT NULL DEFAULT 'new',
  notes text,
  follow_at datetime DEFAULT NULL,
  rem_sent varchar(10) NOT NULL DEFAULT '',
  source varchar(12) NOT NULL DEFAULT 'site',
  ip_hash char(40) DEFAULT NULL,
  value decimal(14,2) DEFAULT NULL,
  currency char(3) DEFAULT NULL,
  commission_pct decimal(5,2) DEFAULT NULL,
  criteria text,
  tags varchar(190) DEFAULT NULL,
  last_contact datetime DEFAULT NULL,
  first_contact datetime DEFAULT NULL,
  stage_at datetime DEFAULT NULL,
  assigned_at datetime DEFAULT NULL,
  match_at datetime DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY agent_id (agent_id,status),
  KEY follow_at (follow_at),
  KEY listing_id (listing_id)
) $c;");

    // 1.28 (db 25): CRM Pro — müşteri geçmişi / görevler, eşleşen ilanlar, kira sözleşmeleri, günlük kiralık takvimi
    $ce = ec_table('crm_events');
    dbDelta("CREATE TABLE $ce (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  lead_id bigint(20) unsigned NOT NULL,
  agent_id bigint(20) unsigned NOT NULL,
  type varchar(12) NOT NULL DEFAULT 'note',
  body text,
  due_at datetime DEFAULT NULL,
  done_at datetime DEFAULT NULL,
  rem_sent tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY lead_id (lead_id,created_at),
  KEY due (type,done_at,due_at)
) $c;");
    $cm = ec_table('crm_matches');
    dbDelta("CREATE TABLE $cm (
  lead_id bigint(20) unsigned NOT NULL,
  listing_id bigint(20) unsigned NOT NULL,
  created_at datetime NOT NULL,
  sent_at datetime DEFAULT NULL,
  hidden tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY  (lead_id,listing_id),
  KEY created_at (created_at)
) $c;");
    $rn = ec_table('rentals');
    dbDelta("CREATE TABLE $rn (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  agent_id bigint(20) unsigned NOT NULL,
  listing_id bigint(20) unsigned DEFAULT NULL,
  title varchar(190) NOT NULL,
  tenant_name varchar(120) DEFAULT NULL,
  tenant_phone varchar(40) DEFAULT NULL,
  tenant_lang char(2) NOT NULL DEFAULT 'tr',
  owner_name varchar(120) DEFAULT NULL,
  owner_phone varchar(40) DEFAULT NULL,
  amount decimal(14,2) NOT NULL DEFAULT 0,
  currency char(3) NOT NULL DEFAULT 'GBP',
  due_day tinyint(2) unsigned NOT NULL DEFAULT 1,
  start_date date DEFAULT NULL,
  end_date date DEFAULT NULL,
  deposit decimal(14,2) DEFAULT NULL,
  deposit_status varchar(10) NOT NULL DEFAULT 'held',
  fee_pct decimal(5,2) DEFAULT NULL,
  status varchar(10) NOT NULL DEFAULT 'active',
  notes text,
  rem_sent varchar(40) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY agent_id (agent_id,status)
) $c;");
    $rp = ec_table('rent_payments');
    dbDelta("CREATE TABLE $rp (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  rental_id bigint(20) unsigned NOT NULL,
  period char(7) NOT NULL,
  amount decimal(14,2) NOT NULL DEFAULT 0,
  paid_on date DEFAULT NULL,
  method varchar(12) DEFAULT NULL,
  note varchar(255) DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY one_period (rental_id,period)
) $c;");
    $un = ec_table('units');
    dbDelta("CREATE TABLE $un (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  agent_id bigint(20) unsigned NOT NULL,
  listing_id bigint(20) unsigned DEFAULT NULL,
  name varchar(120) NOT NULL,
  ical_in text,
  token char(24) NOT NULL,
  ical_at datetime DEFAULT NULL,
  ical_err varchar(255) DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY agent_id (agent_id),
  KEY token (token)
) $c;");
    $bk = ec_table('bookings');
    dbDelta("CREATE TABLE $bk (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  unit_id bigint(20) unsigned NOT NULL,
  guest_name varchar(120) DEFAULT NULL,
  guest_phone varchar(40) DEFAULT NULL,
  check_in date NOT NULL,
  check_out date NOT NULL,
  price decimal(14,2) DEFAULT NULL,
  currency char(3) DEFAULT NULL,
  source varchar(12) NOT NULL DEFAULT 'direct',
  ext_uid varchar(190) DEFAULT NULL,
  note varchar(500) DEFAULT NULL,
  rem_sent tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY unit_id (unit_id,check_in),
  KEY ext_uid (unit_id,ext_uid)
) $c;");

    // 1.19: ilan etkileşim istatistiği (günlük, KKTC günü)
    $stats = ec_table('stats');
    dbDelta("CREATE TABLE $stats (
  listing_id bigint(20) unsigned NOT NULL,
  day date NOT NULL,
  views int(10) unsigned NOT NULL DEFAULT 0,
  telshow int(10) unsigned NOT NULL DEFAULT 0,
  telcall int(10) unsigned NOT NULL DEFAULT 0,
  tel int(10) unsigned NOT NULL DEFAULT 0,
  wa int(10) unsigned NOT NULL DEFAULT 0,
  share int(10) unsigned NOT NULL DEFAULT 0,
  fav int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (listing_id,day),
  KEY day (day)
) $c;");

    // Hatalı ilan bildirimleri
    $reports = ec_table('reports');
    dbDelta("CREATE TABLE $reports (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  listing_id bigint(20) unsigned NOT NULL,
  reason varchar(30) NOT NULL,
  note text,
  email varchar(190) DEFAULT NULL,
  status varchar(12) NOT NULL DEFAULT 'open',
  ip_hash char(40) DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY listing_id (listing_id),
  KEY status (status)
) $c;");

    // 1.4: tarayıcı bildirim abonelikleri, ziyaretçi uyarıları, fiyat geçmişi
    $ps = ec_table('push_subs');
    dbDelta("CREATE TABLE $ps (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  ep_hash char(40) NOT NULL,
  endpoint varchar(700) NOT NULL,
  p256dh varchar(120) NOT NULL,
  auth varchar(40) NOT NULL,
  lang varchar(5) NOT NULL DEFAULT 'tr',
  agent_id bigint(20) unsigned DEFAULT NULL,
  created_at datetime NOT NULL,
  seen_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY ep_hash (ep_hash),
  KEY agent_id (agent_id)
) $c;");
    $al = ec_table('alerts');
    dbDelta("CREATE TABLE $al (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  kind varchar(10) NOT NULL,
  token char(32) NOT NULL,
  sub_id bigint(20) unsigned DEFAULT NULL,
  email varchar(190) DEFAULT NULL,
  confirmed tinyint(1) NOT NULL DEFAULT 0,
  lang varchar(5) NOT NULL DEFAULT 'tr',
  listing_id bigint(20) unsigned DEFAULT NULL,
  query text,
  label varchar(190) DEFAULT NULL,
  last_value decimal(14,2) DEFAULT NULL,
  last_check datetime DEFAULT NULL,
  last_sent datetime DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY token (token),
  KEY kind_listing (kind,listing_id),
  KEY sub_id (sub_id),
  KEY email (email)
) $c;");
    $vd = ec_table('verify_docs');
    dbDelta("CREATE TABLE $vd (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  listing_id bigint(20) unsigned NOT NULL,
  agent_id bigint(20) unsigned NOT NULL,
  kind varchar(12) NOT NULL DEFAULT 'tapu',
  path varchar(80) NOT NULL DEFAULT '',
  mime varchar(40) NOT NULL DEFAULT '',
  status varchar(12) NOT NULL DEFAULT 'pending',
  note varchar(255) DEFAULT NULL,
  created_at datetime NOT NULL,
  reviewed_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  KEY listing_id (listing_id),
  KEY status (status)
) $c;");
    $ph = ec_table('price_history');
    dbDelta("CREATE TABLE $ph (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  listing_id bigint(20) unsigned NOT NULL,
  price decimal(14,2) NOT NULL,
  currency char(3) NOT NULL,
  price_gbp decimal(14,2) NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY listing_id (listing_id)
) $c;");
    // Mevcut ilanların ilk fiyatı geçmişe yazılsın; teyit tarihi yayın tarihinden başlasın
    $wpdb->query("INSERT INTO $ph (listing_id, price, currency, price_gbp, created_at) SELECT id, price, currency, price_gbp, COALESCE(published_at, created_at) FROM $listings l WHERE NOT EXISTS (SELECT 1 FROM $ph x WHERE x.listing_id = l.id)");
    $wpdb->query("UPDATE $listings SET confirmed_at = COALESCE(published_at, created_at) WHERE confirmed_at IS NULL");

    // Telegram botu: sohbet başına açık taslak (gelen fotoğraf ve metinler tek ilanda toplanır)
    $tg = ec_table('tg_drafts');
    dbDelta("CREATE TABLE $tg (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  chat_id varchar(40) NOT NULL,
  agent_id bigint(20) unsigned DEFAULT NULL,
  state varchar(16) NOT NULL DEFAULT 'collecting',
  texts mediumtext,
  photos text,
  data mediumtext,
  listing_id bigint(20) unsigned DEFAULT NULL,
  preview_msg_id bigint(20) DEFAULT NULL,
  error varchar(255) DEFAULT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY chat_state (chat_id,state)
) $c;");

    // Diğer sitelere (101evler, hangiev) girilen ilanlar: Chrome eklentisi kaydeder
    $syn = ec_table('syndication');
    dbDelta("CREATE TABLE $syn (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  listing_id bigint(20) unsigned NOT NULL,
  agent_id bigint(20) unsigned DEFAULT NULL,
  site varchar(20) NOT NULL,
  status varchar(16) NOT NULL DEFAULT 'filled',
  remote_url varchar(255) DEFAULT NULL,
  remote_id varchar(60) DEFAULT NULL,
  note varchar(255) DEFAULT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY listing_site (listing_id,site),
  KEY agent_id (agent_id)
) $c;");

    // Paketler (0.5): tanımlar, üyeye verilen paketler, kullanım (kota)
    $pk = ec_table('packages');
    dbDelta("CREATE TABLE $pk (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(120) NOT NULL,
  days smallint(5) unsigned NOT NULL DEFAULT 30,
  quota int(10) unsigned NOT NULL DEFAULT 0,
  features varchar(255) NOT NULL DEFAULT '',
  price varchar(40) DEFAULT NULL,
  amount decimal(10,2) DEFAULT NULL,
  currency char(3) NOT NULL DEFAULT 'EUR',
  promos varchar(255) NOT NULL DEFAULT '',
  promo_days smallint(5) unsigned NOT NULL DEFAULT 7,
  active tinyint(1) NOT NULL DEFAULT 1,
  sort smallint(5) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id)
) $c;");
    $sub = ec_table('subscriptions');
    dbDelta("CREATE TABLE $sub (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  agent_id bigint(20) unsigned NOT NULL,
  package_id bigint(20) unsigned DEFAULT NULL,
  name varchar(120) NOT NULL,
  features varchar(255) NOT NULL DEFAULT '',
  quota int(10) unsigned NOT NULL DEFAULT 0,
  promos varchar(255) NOT NULL DEFAULT '',
  promo_days smallint(5) unsigned NOT NULL DEFAULT 7,
  starts_at datetime NOT NULL,
  ends_at datetime NOT NULL,
  status varchar(12) NOT NULL DEFAULT 'active',
  note varchar(255) DEFAULT NULL,
  warned tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY agent (agent_id,status,ends_at)
) $c;");
    $use = ec_table('usage');
    dbDelta("CREATE TABLE $use (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  subscription_id bigint(20) unsigned NOT NULL,
  agent_id bigint(20) unsigned NOT NULL,
  listing_id bigint(20) unsigned NOT NULL,
  feature varchar(20) NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY sub_listing (subscription_id,listing_id)
) $c;");

    // Vitrin (1.1): paketteki vitrin kredilerinin kullanımı
    $pu = ec_table('promo_usage');
    dbDelta("CREATE TABLE $pu (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  subscription_id bigint(20) unsigned DEFAULT NULL,
  agent_id bigint(20) unsigned DEFAULT NULL,
  listing_id bigint(20) unsigned NOT NULL,
  kind varchar(12) NOT NULL,
  until datetime DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY sub_kind (subscription_id,kind),
  KEY listing_id (listing_id)
) $c;");

    // Siparişler (1.1): paket satın alma — havale/EFT ya da kartla (sanal POS)
    $or = ec_table('orders');
    dbDelta("CREATE TABLE $or (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  agent_id bigint(20) unsigned NOT NULL,
  package_id bigint(20) unsigned NOT NULL,
  amount decimal(10,2) NOT NULL,
  currency char(3) NOT NULL,
  method varchar(12) NOT NULL,
  status varchar(12) NOT NULL DEFAULT 'pending',
  ref varchar(40) NOT NULL,
  receipt_path varchar(255) DEFAULT NULL,
  bank_ref varchar(80) DEFAULT NULL,
  note varchar(255) DEFAULT NULL,
  amount_try decimal(12,2) DEFAULT NULL,
  fx_rate decimal(10,4) DEFAULT NULL,
  points int(10) unsigned NOT NULL DEFAULT 0,
  points_value decimal(10,2) DEFAULT NULL,
  subscription_id bigint(20) unsigned DEFAULT NULL,
  created_at datetime NOT NULL,
  paid_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY ref (ref),
  KEY agent (agent_id,status)
) $c;");

    // Puan defteri (1.33): her satır bir hareket; bakiye = SUM(delta). wallet_id = puanın yazıldığı hesap (ofis ya da üye)
    $pt = ec_table('points');
    dbDelta("CREATE TABLE $pt (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  wallet_id bigint(20) unsigned NOT NULL,
  member_id bigint(20) unsigned DEFAULT NULL,
  listing_id bigint(20) unsigned DEFAULT NULL,
  order_id bigint(20) unsigned DEFAULT NULL,
  delta int(11) NOT NULL,
  kind varchar(16) NOT NULL,
  note varchar(255) DEFAULT NULL,
  by_user bigint(20) unsigned DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY lk (listing_id,kind),
  KEY wallet (wallet_id,created_at),
  KEY order_id (order_id)
) $c;");

    // Sosyal medya hesapları (agent_id 0 = sitenin kendi hesabı) ve paylaşım kayıtları
    $so = ec_table('social_accounts');
    dbDelta("CREATE TABLE $so (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  agent_id bigint(20) DEFAULT NULL,
  page_id varchar(40) NOT NULL,
  page_name varchar(190) DEFAULT NULL,
  ig_user_id varchar(40) DEFAULT NULL,
  ig_username varchar(100) DEFAULT NULL,
  token_enc text,
  fb_on tinyint(1) NOT NULL DEFAULT 1,
  ig_on tinyint(1) NOT NULL DEFAULT 1,
  status varchar(12) NOT NULL DEFAULT 'ok',
  last_error varchar(255) DEFAULT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY page_id (page_id),
  KEY agent_id (agent_id)
) $c;");
    $sp = ec_table('social_posts');
    dbDelta("CREATE TABLE $sp (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  listing_id bigint(20) unsigned NOT NULL,
  account_id bigint(20) unsigned NOT NULL,
  network varchar(10) NOT NULL,
  status varchar(12) NOT NULL DEFAULT 'queued',
  attempts tinyint(3) unsigned NOT NULL DEFAULT 0,
  remote_id varchar(80) DEFAULT NULL,
  permalink varchar(255) DEFAULT NULL,
  error varchar(255) DEFAULT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY one_post (listing_id,account_id,network),
  KEY status (status)
) $c;");

    // 360° fotoğraflar (0.6)
    $pn = ec_table('panos');
    dbDelta("CREATE TABLE $pn (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  listing_id bigint(20) unsigned NOT NULL,
  title varchar(60) DEFAULT NULL,
  path varchar(255) NOT NULL,
  width int(10) unsigned DEFAULT NULL,
  height int(10) unsigned DEFAULT NULL,
  sort smallint(5) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY listing_id (listing_id,sort)
) $c;");

    // 1.12: kiralık koşulları yalnız kiralıkta; örnek (demo) kiralık ilanlara gerçekçi değerler
    $wpdb->query("UPDATE $listings SET rent_term = NULL, deposit_months = NULL, commission = NULL, commission_amount = NULL WHERE mode <> 'rent' AND (rent_term IS NOT NULL OR deposit_months IS NOT NULL OR commission IS NOT NULL)");
    $wpdb->query("UPDATE $listings SET fee_type = NULL, fee_amount = NULL WHERE mode = 'daily' AND fee_type IS NOT NULL");
    // 1.16: imar oranı ve kat izni yalnız arsada
    $wpdb->query("UPDATE $listings SET zoning_ratio = NULL, floor_permit = NULL WHERE ptype <> 'arsa' AND (zoning_ratio IS NOT NULL OR floor_permit IS NOT NULL)");
    // 1.15: minimum konaklama yalnız günlükte; örnek (demo) günlüklere 1 / 3 / 5 / 7 gece
    $wpdb->query("UPDATE $listings SET min_nights = NULL WHERE mode <> 'daily' AND min_nights IS NOT NULL");
    $wpdb->query("UPDATE $listings SET min_nights = ELT(1 + (id % 4), 1, 3, 5, 7) WHERE mode = 'daily' AND source = 'demo' AND min_nights IS NULL");
    // 1.14: satılıkta aidat; örnek (demo) satılıklarda site içi / ortak havuzlu olanlara aylık tutar
    $wpdb->query("UPDATE $listings SET fee_type = IF(features LIKE '%site_icinde%' OR features LIKE '%ortak_havuz%', 'amount', 'none'), fee_amount = IF(features LIKE '%site_icinde%' OR features LIKE '%ortak_havuz%', IF(currency = 'TRY', 2500, 40), NULL) WHERE mode = 'sale' AND ptype = 'konut' AND source = 'demo' AND fee_type IS NULL");
    // 1.13: örnek (demo) kiralıklara aidat (site içindekilerde aylık tutar, diğerlerinde yok)
    $wpdb->query("UPDATE $listings SET fee_type = IF(features LIKE '%site_icinde%' OR features LIKE '%ortak_havuz%', 'amount', 'none'), fee_amount = IF(features LIKE '%site_icinde%' OR features LIKE '%ortak_havuz%', IF(currency = 'TRY', 2500, 40), NULL) WHERE mode = 'rent' AND source = 'demo' AND fee_type IS NULL");
    $wpdb->query("UPDATE $listings SET rent_term = IF(id % 3 = 0, 12, IF(id % 3 = 1, 6, 1)), deposit_months = IF(id % 2 = 0, 1, 2), commission = 'one' WHERE mode = 'rent' AND source = 'demo' AND rent_term IS NULL");
    // 0.6: tapu türü sadece satılık ilanlarda (kiracıyı ilgilendirmez)
    $wpdb->query("UPDATE $listings SET deed_type = NULL WHERE mode <> 'sale' AND deed_type IS NOT NULL");

    // v1 → v3: eski hesap türlerini yeni adlara çevir
    $wpdb->query("UPDATE $agents SET kind = 'ofis' WHERE kind = 'kurumsal'");
    $wpdb->query("UPDATE $agents SET kind = 'danisman' WHERE kind = 'bireysel'");
    $wpdb->query("UPDATE $agents SET email_verified = 1 WHERE status = 'active' AND email_verified = 0 AND wp_user_id IS NULL");
    // Vitrin adresi olmayan eski üyelere kısa ad ver
    if (function_exists('ec_agent_unique_slug')) {
        foreach ($wpdb->get_results("SELECT id, name FROM $agents WHERE slug IS NULL OR slug = ''", ARRAY_A) as $a) {
            $wpdb->update($agents, ['slug' => ec_agent_unique_slug($a['name'], (int) $a['id'])], ['id' => $a['id']]);
        }
    }

    // İlan numaraları 10001'den başlasın (ilk ilanlar "#1" gibi görünmesin).
    $max = (int) $wpdb->get_var("SELECT IFNULL(MAX(id),0) FROM $listings");
    if ($max < 10000) {
        $wpdb->query("ALTER TABLE $listings AUTO_INCREMENT = 10001");
    }

    // 1.3 (db 12): ofis portföyü. Ekipteki danışmanın mevcut ilanları şu anki ofisine yazılır.
    $wpdb->query("UPDATE $listings l JOIN $agents a ON a.id = l.agent_id SET l.office_id = a.parent_id WHERE a.parent_id IS NOT NULL AND l.office_id IS NULL");

    // 0.7: eski fotoğrafların görsel parmak izlerini arka planda hesapla
    if (!wp_next_scheduled('ec_dup_backfill')) {
        wp_schedule_single_event(time() + 30, 'ec_dup_backfill');
    }


    // 1.36 (db 27): Mülk Yönetimi — ev sahibi / yatırımcı / emlakçı için ayrı hizmet (includes/pm.php)
    $pmp = ec_table('pm_props');
    dbDelta("CREATE TABLE $pmp (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  account_id bigint(20) unsigned NOT NULL,
  code varchar(40) DEFAULT NULL,
  name varchar(190) NOT NULL,
  group_name varchar(120) DEFAULT NULL,
  kind varchar(10) NOT NULL DEFAULT 'long',
  city varchar(40) DEFAULT NULL,
  address varchar(255) DEFAULT NULL,
  listing_id bigint(20) unsigned DEFAULT NULL,
  owner_id bigint(20) unsigned DEFAULT NULL,
  fee_pct decimal(5,2) DEFAULT NULL,
  aidat decimal(12,2) DEFAULT NULL,
  aidat_cur char(3) NOT NULL DEFAULT 'GBP',
  aidat_payer varchar(8) NOT NULL DEFAULT 'owner',
  aidat_day tinyint(2) unsigned NOT NULL DEFAULT 1,
  aidat_to varchar(190) DEFAULT NULL,
  unit_id bigint(20) unsigned DEFAULT NULL,
  cleaner_id bigint(20) unsigned DEFAULT NULL,
  clean_status varchar(10) NOT NULL DEFAULT 'ready',
  clean_name varchar(120) DEFAULT NULL,
  clean_phone varchar(40) DEFAULT NULL,
  repair_name varchar(120) DEFAULT NULL,
  repair_phone varchar(40) DEFAULT NULL,
  svc_lang char(2) NOT NULL DEFAULT 'tr',
  checkin_time varchar(5) DEFAULT NULL,
  access_info text,
  meters varchar(255) DEFAULT NULL,
  notes text,
  archived tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY account_id (account_id,archived),
  KEY unit_id (unit_id)
) $c;");
    $pml = ec_table('pm_leases');
    dbDelta("CREATE TABLE $pml (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  account_id bigint(20) unsigned NOT NULL,
  prop_id bigint(20) unsigned NOT NULL,
  tenant_name varchar(120) DEFAULT NULL,
  tenant_phone varchar(40) DEFAULT NULL,
  tenant_email varchar(190) DEFAULT NULL,
  tenant_lang char(2) NOT NULL DEFAULT 'tr',
  tenant_idno varchar(60) DEFAULT NULL,
  tenant_nat varchar(60) DEFAULT NULL,
  emergency varchar(190) DEFAULT NULL,
  rent decimal(14,2) NOT NULL DEFAULT 0,
  currency char(3) NOT NULL DEFAULT 'GBP',
  every tinyint(2) unsigned NOT NULL DEFAULT 1,
  due_day tinyint(2) unsigned NOT NULL DEFAULT 1,
  start_date date DEFAULT NULL,
  end_date date DEFAULT NULL,
  track_from char(7) DEFAULT NULL,
  deposit decimal(14,2) DEFAULT NULL,
  deposit_status varchar(10) NOT NULL DEFAULT 'held',
  deposit_note varchar(255) DEFAULT NULL,
  bills_payer varchar(8) NOT NULL DEFAULT 'tenant',
  token char(24) NOT NULL,
  status varchar(10) NOT NULL DEFAULT 'active',
  rem_sent varchar(255) NOT NULL DEFAULT '',
  notes text,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY account_id (account_id,status),
  KEY prop_id (prop_id),
  KEY token (token)
) $c;");
    $pmc = ec_table('pm_charges');
    dbDelta("CREATE TABLE $pmc (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  account_id bigint(20) unsigned NOT NULL,
  prop_id bigint(20) unsigned NOT NULL,
  lease_id bigint(20) unsigned NOT NULL DEFAULT 0,
  kind varchar(10) NOT NULL DEFAULT 'rent',
  period char(7) NOT NULL,
  due_date date NOT NULL,
  amount decimal(14,2) NOT NULL DEFAULT 0,
  paid decimal(14,2) NOT NULL DEFAULT 0,
  currency char(3) NOT NULL DEFAULT 'GBP',
  paid_on date DEFAULT NULL,
  method varchar(12) DEFAULT NULL,
  note varchar(255) DEFAULT NULL,
  notified varchar(20) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY account_id (account_id,due_date),
  KEY prop_kind (prop_id,kind,period),
  KEY lease_id (lease_id)
) $c;");
    $pme = ec_table('pm_expenses');
    dbDelta("CREATE TABLE $pme (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  account_id bigint(20) unsigned NOT NULL,
  prop_id bigint(20) unsigned NOT NULL,
  date date NOT NULL,
  category varchar(12) NOT NULL DEFAULT 'other',
  amount decimal(14,2) NOT NULL DEFAULT 0,
  currency char(3) NOT NULL DEFAULT 'GBP',
  note varchar(255) DEFAULT NULL,
  file_id bigint(20) unsigned DEFAULT NULL,
  task_id bigint(20) unsigned DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY account_id (account_id,date),
  KEY prop_id (prop_id)
) $c;");
    $pmpe = ec_table('pm_people');
    dbDelta("CREATE TABLE $pmpe (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  account_id bigint(20) unsigned NOT NULL,
  role varchar(10) NOT NULL DEFAULT 'cleaner',
  name varchar(120) NOT NULL,
  company varchar(120) DEFAULT NULL,
  phone varchar(40) DEFAULT NULL,
  email varchar(190) DEFAULT NULL,
  lang char(2) NOT NULL DEFAULT 'tr',
  token char(24) NOT NULL,
  tg_code char(10) DEFAULT NULL,
  tg_chat varchar(40) DEFAULT NULL,
  active tinyint(1) NOT NULL DEFAULT 1,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY account_id (account_id),
  KEY token (token),
  KEY tg_code (tg_code),
  KEY tg_chat (tg_chat)
) $c;");
    $pmt = ec_table('pm_tasks');
    dbDelta("CREATE TABLE $pmt (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  account_id bigint(20) unsigned NOT NULL,
  prop_id bigint(20) unsigned NOT NULL,
  kind varchar(10) NOT NULL DEFAULT 'clean',
  title varchar(190) DEFAULT NULL,
  body text,
  due_date date DEFAULT NULL,
  person_id bigint(20) unsigned DEFAULT NULL,
  status varchar(10) NOT NULL DEFAULT 'open',
  source varchar(10) NOT NULL DEFAULT 'manual',
  booking_id bigint(20) unsigned DEFAULT NULL,
  lease_id bigint(20) unsigned DEFAULT NULL,
  cost decimal(14,2) DEFAULT NULL,
  currency char(3) DEFAULT NULL,
  files varchar(255) NOT NULL DEFAULT '',
  done_note varchar(255) DEFAULT NULL,
  done_at datetime DEFAULT NULL,
  notified tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY account_id (account_id,status),
  KEY person_id (person_id,status),
  KEY booking_id (booking_id)
) $c;");
    $pmk = ec_table('pm_checks');
    dbDelta("CREATE TABLE $pmk (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  account_id bigint(20) unsigned NOT NULL,
  prop_id bigint(20) unsigned NOT NULL,
  lease_id bigint(20) unsigned DEFAULT NULL,
  kind varchar(4) NOT NULL DEFAULT 'in',
  date date NOT NULL,
  items mediumtext,
  note text,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY prop_id (prop_id)
) $c;");
    $pmf = ec_table('pm_files');
    dbDelta("CREATE TABLE $pmf (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  account_id bigint(20) unsigned NOT NULL,
  prop_id bigint(20) unsigned DEFAULT NULL,
  path varchar(255) NOT NULL,
  name varchar(190) DEFAULT NULL,
  mime varchar(60) NOT NULL,
  size int(10) unsigned NOT NULL DEFAULT 0,
  person_id bigint(20) unsigned DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY account_id (account_id),
  KEY prop_id (prop_id)
) $c;");
    // Günlük kiralık rezervasyonlarına misafir dili ve kişi sayısı (Mülk Yönetimi misafir mesajı)
    $bkx = ec_table('bookings');
    if (!$wpdb->get_var("SHOW COLUMNS FROM $bkx LIKE 'guest_lang'")) {
        $wpdb->query("ALTER TABLE $bkx ADD guest_lang char(2) DEFAULT NULL, ADD guests tinyint(3) unsigned DEFAULT NULL, ADD checkin_time varchar(5) DEFAULT NULL");
    }

    // 1.38 (db 28): Ofisler Arası Paylaşım (MLS) — includes/mls.php
    $ag = ec_table('agents');
    if (!$wpdb->get_var("SHOW COLUMNS FROM $ag LIKE 'mls_at'")) {
        $wpdb->query("ALTER TABLE $ag ADD mls_at datetime DEFAULT NULL, ADD mls_pct decimal(5,2) DEFAULT NULL");
    }
    $msh = ec_table('mls_shares');
    dbDelta("CREATE TABLE $msh (
  listing_id bigint(20) unsigned NOT NULL,
  agent_id bigint(20) unsigned NOT NULL,
  pct decimal(5,2) NOT NULL DEFAULT 50.00,
  note varchar(255) DEFAULT NULL,
  private tinyint(1) NOT NULL DEFAULT 0,
  owner_ok_at datetime DEFAULT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (listing_id),
  KEY agent_id (agent_id)
) $c;");
    $mrq = ec_table('mls_reqs');
    dbDelta("CREATE TABLE $mrq (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  agent_id bigint(20) unsigned NOT NULL,
  lead_id bigint(20) unsigned DEFAULT NULL,
  mode varchar(10) NOT NULL DEFAULT 'sale',
  criteria text NOT NULL,
  note varchar(500) DEFAULT NULL,
  status varchar(10) NOT NULL DEFAULT 'open',
  expires_at datetime NOT NULL,
  match_at datetime DEFAULT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY agent_id (agent_id,status),
  KEY status (status)
) $c;");
    $mma = ec_table('mls_matches');
    dbDelta("CREATE TABLE $mma (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  req_id bigint(20) unsigned NOT NULL,
  listing_id bigint(20) unsigned NOT NULL,
  notified tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY req_listing (req_id,listing_id),
  KEY listing_id (listing_id)
) $c;");
    $mof = ec_table('mls_offers');
    dbDelta("CREATE TABLE $mof (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  kind varchar(10) NOT NULL DEFAULT 'buyer',
  listing_id bigint(20) unsigned NOT NULL,
  req_id bigint(20) unsigned DEFAULT NULL,
  from_id bigint(20) unsigned NOT NULL,
  to_id bigint(20) unsigned NOT NULL,
  pct decimal(5,2) NOT NULL DEFAULT 50.00,
  message varchar(600) DEFAULT NULL,
  status varchar(10) NOT NULL DEFAULT 'pending',
  accepted_at datetime DEFAULT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY from_id (from_id,status),
  KEY to_id (to_id,status),
  KEY listing_id (listing_id)
) $c;");

    // 1.40: havuzdaki ilanı inceleyen ofisler (aylık rapor için; ofis başına günde bir)
    $mvw = ec_table('mls_views');
    dbDelta("CREATE TABLE $mvw (
  listing_id bigint(20) unsigned NOT NULL,
  viewer_id bigint(20) unsigned NOT NULL,
  day date NOT NULL,
  PRIMARY KEY  (listing_id,viewer_id,day),
  KEY day (day)
) $c;");

    // 1.42: tavsiye (bir üye başka bir üyeyi getirdi; şart dolunca iki tarafa puan)
    $rf = ec_table('referrals');
    dbDelta("CREATE TABLE $rf (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  referrer_id bigint(20) unsigned NOT NULL,
  referred_id bigint(20) unsigned NOT NULL,
  status varchar(10) NOT NULL DEFAULT 'pending',
  source varchar(10) NOT NULL DEFAULT 'form',
  note varchar(255) DEFAULT NULL,
  created_at datetime NOT NULL,
  paid_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY referred_id (referred_id),
  KEY referrer_id (referrer_id,status)
) $c;");

    // 1.43: gizli tapu konumu (ada/parsel) — sitede hiç gösterilmez, yalnız doğrulamada kullanılır
    $pc = ec_table('parcels');
    dbDelta("CREATE TABLE $pc (
  listing_id bigint(20) unsigned NOT NULL,
  village varchar(80) DEFAULT NULL,
  sheet varchar(30) DEFAULT NULL,
  block varchar(30) DEFAULT NULL,
  parcel varchar(30) DEFAULT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (listing_id)
) $c;");

    // 1.49 (db 33): günlük kiralık doğrudan rezervasyon (includes/stays.php)
    $scf = ec_table('stay_cfg');
    dbDelta("CREATE TABLE $scf (
  listing_id bigint(20) unsigned NOT NULL,
  enabled tinyint(1) NOT NULL DEFAULT 0,
  unit_id bigint(20) unsigned DEFAULT NULL,
  max_guests tinyint(3) unsigned DEFAULT NULL,
  cleaning_fee decimal(10,2) DEFAULT NULL,
  weekly_pct tinyint(3) unsigned DEFAULT NULL,
  monthly_pct tinyint(3) unsigned DEFAULT NULL,
  seasons text,
  deposit_pct tinyint(3) unsigned NOT NULL DEFAULT 30,
  pay_hours smallint(5) unsigned NOT NULL DEFAULT 48,
  pay_info text,
  policy varchar(10) NOT NULL DEFAULT 'moderate',
  checkin_time varchar(5) DEFAULT NULL,
  checkout_time varchar(5) DEFAULT NULL,
  rules text,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (listing_id)
) $c;");
    $sty = ec_table('stays');
    dbDelta("CREATE TABLE $sty (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  ref varchar(16) NOT NULL,
  listing_id bigint(20) unsigned NOT NULL,
  unit_id bigint(20) unsigned DEFAULT NULL,
  agent_id bigint(20) unsigned NOT NULL,
  check_in date NOT NULL,
  check_out date NOT NULL,
  nights smallint(5) unsigned NOT NULL,
  guests tinyint(3) unsigned NOT NULL DEFAULT 1,
  guest_name varchar(120) NOT NULL,
  guest_phone varchar(40) DEFAULT NULL,
  guest_email varchar(190) DEFAULT NULL,
  lang char(2) NOT NULL DEFAULT 'en',
  message text,
  currency char(3) NOT NULL DEFAULT 'GBP',
  nightly_total decimal(12,2) NOT NULL DEFAULT 0,
  cleaning decimal(12,2) NOT NULL DEFAULT 0,
  discount decimal(12,2) NOT NULL DEFAULT 0,
  total decimal(12,2) NOT NULL DEFAULT 0,
  deposit decimal(12,2) NOT NULL DEFAULT 0,
  paid decimal(12,2) NOT NULL DEFAULT 0,
  refund decimal(12,2) DEFAULT NULL,
  commission_pct decimal(5,2) NOT NULL DEFAULT 0,
  commission decimal(12,2) NOT NULL DEFAULT 0,
  pay_method varchar(12) NOT NULL DEFAULT 'transfer',
  policy varchar(10) NOT NULL DEFAULT 'moderate',
  status varchar(12) NOT NULL DEFAULT 'pending',
  booking_id bigint(20) unsigned DEFAULT NULL,
  token char(32) NOT NULL,
  note varchar(500) DEFAULT NULL,
  flags varchar(190) NOT NULL DEFAULT '',
  ip_hash char(40) DEFAULT NULL,
  created_at datetime NOT NULL,
  decided_at datetime DEFAULT NULL,
  paid_at datetime DEFAULT NULL,
  cancelled_at datetime DEFAULT NULL,
  cancelled_by varchar(8) DEFAULT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY ref (ref),
  KEY listing_id (listing_id,status),
  KEY agent_id (agent_id,status),
  KEY status (status,check_in)
) $c;");
    $srv = ec_table('stay_reviews');
    dbDelta("CREATE TABLE $srv (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  stay_id bigint(20) unsigned NOT NULL,
  listing_id bigint(20) unsigned NOT NULL,
  agent_id bigint(20) unsigned NOT NULL,
  rating tinyint(1) unsigned NOT NULL,
  text text,
  lang char(2) NOT NULL DEFAULT 'en',
  name varchar(60) NOT NULL,
  status varchar(10) NOT NULL DEFAULT 'pending',
  reply text,
  created_at datetime NOT NULL,
  decided_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY stay_id (stay_id),
  KEY listing_id (listing_id,status)
) $c;");

    update_option('ec_db_version', EC_DB_VERSION);
}
