<?php
/**
 * Chrome eklentisi (101evler ve hangiev modülleri) için API uçları. Eklenti üyenin API anahtarıyla çalışır.
 *   GET  /ext/config                site modüllerinin ayarları (adresler, alan eşleştirmeleri) — eklentiyi
 *                                   yeniden yüklemeden sunucudan güncellenebilir
 *   GET  /ext/listing/{id}          form doldurmak için ilanın tüm alanları + 3 dildeki metinler + fotoğraflar
 *   GET  /ext/syndication           üyenin diğer sitelere girdiği ilanlar
 *   POST /ext/syndication           {"listing_id", "site", "status": filled|published|failed, "remote_url", "remote_id", "note"}
 *   POST /ext/sms-request           {"site": "101evler"} → bot üyeye "SMS kodunu yazın" der
 *   GET  /ext/sms-code?site=...     kod geldiyse bir kez döndürür
 * Son "Yayınla" tıkı her zaman insandadır; captcha aşılmaz.
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_EXT_SITES = ['101evler', 'hangiev'];
/** Chrome Web Mağazası (liste dışı, yalnız bağlantıyla; 07.12.2026 yayınlandı) */
const EC_EXT_STORE_URL = 'https://chromewebstore.google.com/detail/dnopjplmckbadhnjonhbedgoiknealcj';

/** Varsayılan modül ayarları. Siteler formlarını değiştirirse Emlak → Ayarlar → Chrome eklentisi'nden JSON olarak güncellenir. */
function ec_ext_default_config(): array
{
    return [
        'version' => 1,
        'sites' => [
            '101evler' => [
                'name' => '101evler.com',
                'match' => ['https://www.101evler.com/*', 'https://101evler.com/*'],
                // Gerçek form (29.11.2026, giriş yapılmış "İlan ver" sayfasından): adım 2, emlak ana tipine göre ayrı adres
                'new_url' => 'https://www.101evler.com/hesabim/ilan-ver/adim2/1',
                'new_url_by' => ['ptype' => [
                    'konut' => 'https://www.101evler.com/hesabim/ilan-ver/adim2/1',
                    'arsa' => 'https://www.101evler.com/hesabim/ilan-ver/adim2/2',
                    'ticari' => 'https://www.101evler.com/hesabim/ilan-ver/adim2/3',
                ]],
                // 1. adım (kategori seçimi) açılırsa ilanın türüne göre bu bağlantıya geçilir
                'step_links' => ['ptype' => [
                    'konut' => 'a[href*="ilan-ver/adim2/1"]',
                    'arsa' => 'a[href*="ilan-ver/adim2/2"]',
                    'ticari' => 'a[href*="ilan-ver/adim2/3"]',
                ]],
                // Alan bulma: önce "selectors" (CSS, görünür olan tercih edilir), bulunamazsa etiket metnine göre ("labels").
                // "radio": değere göre tıklanacak seçenek. Sıra önemlidir: tip seçimleri bağlı listeleri değiştirir.
                'fields' => [
                    'mode' => ['radio' => ['sale' => '#optionSale', 'rent' => '#optionRent', 'daily' => '#optionDailyRent']],
                    'ptype' => ['selectors' => ['#propertyMainType'], 'map' => ['konut' => ['Konut'], 'arsa' => ['Arsa'], 'ticari' => ['Ticari Emlak', 'Ticari']]],
                    'subtype' => ['selectors' => ['#ptype'], 'after' => 'ptype', 'wait' => 600, 'map' => ['daire' => ['Daire'], 'villa' => ['Villa'], 'penthouse' => ['Penthouse'], 'mustakil' => ['Müstakil Ev'], 'ikiz' => ['İkiz Villa'], 'bungalow' => ['Bungalow'], 'studyo' => ['Daire'], 'konut-imarli' => ['Konut İmarlı Arsa'], 'ticari-imarli' => ['Ticari İmarlı Arsa'], 'tarla' => ['Tarla'], 'dukkan' => ['Dükkan'], 'ofis' => ['Ofis'], 'isyeri' => ['İş Yeri'], 'otel' => ['Hotel'], 'depo' => ['Depo'], 'devren' => ['Devren Satılık İşyeri']]],
                    // "Bu konut site veya proje içerisinde mi?" (konut ve ticari; arsada yok)
                    'in_site' => ['radio' => ['1' => '#isInSiteProjectYes']],
                    'price' => ['selectors' => ['#propertyPrice']],
                    'currency' => ['selectors' => ['#currency'], 'map' => ['GBP' => ['GBP'], 'EUR' => ['EUR'], 'USD' => ['USD'], 'TRY' => ['TRY']]],
                    'deed_type' => ['selectors' => ['#title-type'], 'map' => ['turk-kocani' => ['Türk Koçanlı'], 'esdeger' => ['Eşdeğer Koçanlı'], 'tahsis' => ['Tahsis']]],
                    'city' => ['selectors' => ['#city'], 'map' => ['lefkosa' => ['Lefkoşa'], 'girne' => ['Girne'], 'gazimagusa' => ['Gazimağusa'], 'iskele' => ['İskele'], 'guzelyurt' => ['Güzelyurt'], 'lefke' => ['Lefke']]],
                    'district' => ['selectors' => ['#district'], 'after' => 'city', 'wait' => 900],
                    'rooms' => ['selectors' => ['#proomtype']],
                    'bedrooms' => ['selectors' => ['#bed']],
                    'baths' => ['selectors' => ['#bath']],
                    'area_m2' => ['selectors' => ['#m2detay', '#m2']],
                    'floor' => ['selectors' => ['#floor']],
                    'total_floors' => ['selectors' => ['#apartmentfloor']],
                    'age' => ['selectors' => ['#propertyage']],
                    'furnished' => ['selectors' => ['#pfurnish'], 'map' => ['1' => ['Eşyalı'], '0' => ['Eşyasız']]],
                    'fee_amount' => ['selectors' => ['#siteFee']],
                    'fee_currency' => ['selectors' => ['#siteFeeCurrency'], 'map' => ['GBP' => ['GBP'], 'EUR' => ['EUR'], 'USD' => ['USD'], 'TRY' => ['TRY']]],
                    // Kiralık: minimum süre önce seçilmeli (site, ödeme aralığını minimum süreye göre açar). Aylıkta minimum süre bizde yok → kullanıcı seçer
                    'min_term' => ['selectors' => ['#pricefreq'], 'map' => ['6' => ['6 Ay'], '12' => ['1 Yıl']], 'ask' => 'Minimum kiralama süresini seçin', 'ask_modes' => ['rent']],
                    // Günlük: minimum süre = minimum konaklama; günlükte ödeme aralığı listesi boştur
                    'min_stay' => ['selectors' => ['#pricefreq'], 'map' => ['1' => ['Günlük'], '3' => ['3 Günlük'], '5' => ['5 Günlük'], '7' => ['Haftalık']]],
                    'rent_term' => ['selectors' => ['#payinterval'], 'map' => ['1' => ['Aylık Ödemeli'], '6' => ['6 Aylık Peşin'], '12' => ['12 Aylık Peşin']]],
                    // Arsa: kat karşılığı, imar oranı, kat izni (fiyat durumu varsayılan "Toplam Fiyat" kalır)
                    'kat_karsiligi' => ['selectors' => ['#flat_for_land'], 'map' => ['1' => ['Evet'], '0' => ['Hayır']]],
                    // Takasa açık (yalnız satılık formlarda görünür; uzantı 0.9.1+ değeri gönderir)
                    'swap' => ['selectors' => ['#swap'], 'map' => ['1' => ['Evet'], '0' => ['Hayır']]],
                    'zoning_ratio' => ['selectors' => ['#development_rate']],
                    'floor_permit' => ['selectors' => ['#floor_permission']],
                    'title' => ['selectors' => ['#propertyName_TR']],
                    'description' => ['selectors' => ['#desc-tr']],
                    'title_en' => ['selectors' => ['#propertyName_EN']],
                    'description_en' => ['selectors' => ['#desc-en']],
                    'title_ru' => ['selectors' => ['#propertyName_RU']],
                    'description_ru' => ['selectors' => ['#desc-ru']],
                    'title_de' => ['selectors' => ['#propertyName_DE']],
                    'description_de' => ['selectors' => ['#desc-de']],
                    // Adım 3 "Fotoğraflar": sürükle-bırak yükleyici (Dropzone), gizli dosya alanı; en fazla 40, JPEG/PNG
                    'photos' => ['selectors' => ['input.dz-hidden-input', 'input[type="file"][multiple]', 'input[type="file"][accept*="image"]', 'input[type="file"]']],
                ],
                // Kendiliğinden ilerleme: yalnızca form dolduktan ve fotoğraflar yüklendikten sonra; ödeme sayfasında hiçbir düğmeye basılmaz
                'next' => ['selectors' => ['#b-submit'], 'texts' => ['Kaydet ve Sonraki', 'Ödeme için devam et'], 'never' => ['satın al', 'öde ve', 'yayınla', 'onayla', 'kredi kartı'], 'wait' => 8],
                'features' => ['labels_from' => 'tr', 'map' => [
                    'deniz_manzarasi' => '#sea_view', 'dag_manzarasi' => '#mountain_view', 'denize_sifir' => '#sea_front',
                    'ozel_havuz' => '#private_pool', 'ortak_havuz' => '#public_pool', 'bahce' => '#garden', 'teras' => '#terrace',
                    'balkon' => '#balcony', 'asansor' => '#lift', 'otopark' => '#park', 'kapali_otopark' => '#closed_park',
                    'somine' => '#fireplace', 'jenerator' => '#generator', 'gunes_paneli' => '#solar_electric',
                    'yol' => '#road', 'elektrik_altyapi' => '#electrical_infrastructure', 'su_altyapi' => '#water_infrastructure', 'su_kuyusu' => '#su_kuyusu',
                ]],
                'sms' => ['selectors' => ['input[name*="sms"]', 'input[name*="code"]', 'input[autocomplete="one-time-code"]']],
                'success' => ['url_contains' => ['/ilan/', 'basarili', 'success'], 'id_regex' => '(\\d{5,})'],
            ],
            'hangiev' => [
                'name' => 'hangiev.com',
                'match' => ['https://www.hangiev.com/*', 'https://hangiev.com/*'],
                'new_url' => 'https://www.hangiev.com/kullanici/ilan-ver',
                // Tek sayfa: önce ilan tipi kartı (Satılık/Kiralık/Günlük). Satılıkta ardından ÜCRETLİ paket seçilir;
                // paketi eklenti asla seçmez, kullanıcı seçince form görünür ve doldurma başlar.
                'start' => [
                    'cards' => '.listing-type-personal.view-options',
                    'form' => 'form.add-listing-validate',
                    'click' => [
                        'sale' => '.view-options [data-val="1"] button, .view-options button[data-val="1"]',
                        'rent' => '.view-options [data-val="2"] button, .view-options button[data-val="2"]',
                        'daily' => '.view-options [data-val="5"] button, .view-options button[data-val="5"]',
                    ],
                    'hint' => ['sale' => 'Şimdi ilan paketini (Standart / Premium / Premium Plus) siz seçin. Paket ücretli olduğu için eklenti seçmez; seçtiğinizde form kendiliğinden doldurulacak.'],
                    'unsupported' => [
                        'rent/arsa' => 'hangiev’de kiralık arsa ilanı yok; bu ilan hangiev’e aktarılamaz.',
                        'daily/arsa' => 'hangiev’de günlük kiralık arsa yok; bu ilan hangiev’e aktarılamaz.',
                        'daily/ticari' => 'hangiev’de günlük kiralık ticari ilan yok; bu ilan hangiev’e aktarılamaz.',
                    ],
                ],
                'fields' => [
                    'ptype' => ['radio' => ['konut' => '#evler', 'arsa' => '#arsalar', 'ticari' => '#ticari'], 'settle' => 1000],
                    // Alt tip düğmeleri kategori seçilince sitenin betiğiyle eklenir (arsada alt tip yok)
                    'subtype' => ['after' => 'ptype', 'wait' => 900, 'radio' => [
                        'daire' => '#daire', 'studyo' => '#daire', 'villa' => '#villa', 'mustakil' => '#mustakil-ev', 'penthouse' => '#penthouse',
                        'ikiz' => '#ikiz-ev', 'bungalow' => '#bungalov',
                        'dukkan' => '#dukkan', 'isyeri' => '#is-yeri', 'devren' => '#is-yeri', 'otel' => '#otel', 'ofis' => '#ofis', 'depo' => '#depo',
                    ]],
                    'price' => ['selectors' => ['#item-price']],
                    'currency' => ['selectors' => ['#item-curr'], 'map' => ['GBP' => ['GBP', 'STG', 'Sterlin'], 'EUR' => ['EUR', 'Euro'], 'USD' => ['USD', 'Dolar'], 'TRY' => ['TRY', 'TL']]],
                    // Kapalı alan; arsada yalnız arsa büyüklüğü görünür (görünen kutu seçilir)
                    'area_m2' => ['selectors' => ['#sqm-indoor', '#sqm-area']],
                    'bedrooms' => ['selectors' => ['#item-rooms'], 'map' => ['0' => ['1']]],
                    'living' => ['selectors' => ['#item-living-room']],
                    'baths' => ['selectors' => ['#item-bathroom']],
                    'floor' => ['selectors' => ['#item-floor-loc']],
                    'age' => ['selectors' => ['#item-age']],
                    'deed_type' => ['radio' => ['turk-kocani' => '#stub-turk', 'esdeger' => '#stub-equiv', 'tahsis' => '#stub-alloc']],
                    'furnished' => ['radio' => ['1' => '#esya-var', '0' => '#esya-yok']],
                    // Kiralık: minimum kira süresi (varsayılan 1 Ay) ve ödeme aralığı
                    'min_term' => ['selectors' => ['#item-rent-time']],
                    'rent_term' => ['selectors' => ['#item-rent-paymentinterval']],
                    // Günlük: temizlik ücreti ve misafir sayısı zorunlu ama AdaCasa ilanında yok → kullanıcıya sorulur
                    'cleaning_fee' => ['selectors' => ['#item-cleaning'], 'ask' => 'Temizlik ücretini yazın', 'ask_modes' => ['daily']],
                    'guests' => ['selectors' => ['#item-person'], 'ask' => 'Misafir sayısını seçin', 'ask_modes' => ['daily']],
                    // Arsa: imar oranı değeri yüzde sayısıdır (%40 → 40); "kat karşılığı" kutusu fiyatı gizlediği için işaretlenmez
                    'zoning_ratio' => ['selectors' => ['#reconst-rate'], 'map' => ['0' => ['İmara kapalı']]],
                    'floor_permit' => ['selectors' => ['#floor-permit']],
                    'city' => ['selectors' => ['#item-city', 'select[name="listingcity"]'], 'map' => ['lefkosa' => ['Lefkoşa'], 'girne' => ['Girne'], 'gazimagusa' => ['Mağusa'], 'iskele' => ['İskele'], 'guzelyurt' => ['Güzelyurt'], 'lefke' => ['Lefke']]],
                    'district' => ['selectors' => ['#item-area', 'select[name="listingregion"]'], 'after' => 'city', 'wait' => 1200],
                    // Harita noktası (gizli alan "enlem,boylam"); şehir seçimi haritayı merkeze aldığı için en sonda
                    'latlon' => ['selectors' => ['input[name="latlon"]'], 'after' => 'city', 'wait' => 300],
                    'title' => ['selectors' => ['#titleTR']],
                    'description' => ['selectors' => ['#contentTR']],
                    'title_en' => ['selectors' => ['#titleEN']],
                    'description_en' => ['selectors' => ['#contentEN']],
                    'title_ru' => ['selectors' => ['#titleRU']],
                    'description_ru' => ['selectors' => ['#contentRU']],
                    'title_de' => ['selectors' => ['#titleDE']],
                    'description_de' => ['selectors' => ['#contentDE']],
                    // Fotoğraflar kayıttan sonraki sayfada. Açıklama editörünün (Summernote) resim kutusu hariç tutulur.
                    'photos' => ['selectors' => ['input.dz-hidden-input', 'input[type="file"][multiple]:not(.note-image-input)', 'input[type="file"]:not(.note-image-input)']],
                ],
                'features' => ['map' => [
                    'ozel_havuz' => '#feature-privatepool', 'ortak_havuz' => '#feature-sharedpool', 'somine' => '#feature-fireplace',
                    'asansor' => '#feature-elevator', 'bahce' => '#feature-garden',
                ]],
                // "Tek yetkili" kutusunun açtığı pencerenin düğmeleri formu gönderir: asla basılmaz
                // Sayfa bazı bölümleri (konum) geç oluşturuyor: bulunamayan alanlar birkaç kez yeniden aranır
                'retry_missing' => ['city', 'district', 'latlon'],
                // Canlı sitede: detay sayfası "Kaydet", fotoğraf sayfası "Fotoğrafları Yükle ve Devam Et" (30.11.2026); ödeme sayfasında hiçbir düğmeye basılmaz
                'next' => ['texts' => ['Kaydet ve Fotoğraf Yükle', 'Kaydet', 'Fotoğrafları Yükle ve Devam Et'], 'never' => ['Okudum', 'Kabul Etmiyorum', 'Öde', 'Satın Al', 'Yayınla'], 'wait' => 8],
                'sms' => ['selectors' => ['input[name*="sms"]', 'input[autocomplete="one-time-code"]']],
                'success' => ['url_contains' => ['tesekkur', 'basarili'], 'id_regex' => '(\\d{4,})'],
            ],
        ],
    ];
}

function ec_ext_config(): array
{
    $saved = get_option('ec_ext_config');
    $cfg = is_string($saved) ? json_decode($saved, true) : null;
    return is_array($cfg) && !empty($cfg['sites']) ? $cfg : ec_ext_default_config();
}

function ec_syndication_for(int $listing_id): array
{
    global $wpdb;
    $out = [];
    foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('syndication') . ' WHERE listing_id = %d', $listing_id), ARRAY_A) as $r) {
        $out[$r['site']] = ['status' => $r['status'], 'remote_url' => $r['remote_url'], 'remote_id' => $r['remote_id'], 'updated_at' => $r['updated_at']];
    }
    return $out;
}

add_action('rest_api_init', function () {
    register_rest_route(EC_NS, '/ext/config', [
        'methods' => 'GET',
        'permission_callback' => 'ec_rest_require_agent',
        'callback' => fn() => ec_ext_config(),
    ]);

    register_rest_route(EC_NS, '/ext/listing/(?P<id>\d+)', [
        'methods' => 'GET',
        'permission_callback' => 'ec_rest_own_listing',
        'callback' => function (WP_REST_Request $r) {
            global $wpdb;
            $id = (int) $r['id'];
            // Paket ve kota: aynı ilan aynı pakette bir kez sayılır (101evler + hangiev = 1 ilan)
            $owner = ec_agent((int) ec_listing_row($id)['agent_id']);
            if (!current_user_can('manage_options') && $owner) {
                $q = ec_quota_use($owner, $id, 'syndication');
                if (is_wp_error($q)) {
                    return $q;
                }
            }
            $it = ec_listings_present([ec_listing_row($id)], 'tr', true)[0];
            $it['i18n'] = [];
            foreach ($wpdb->get_results($wpdb->prepare('SELECT lang, title, description FROM ' . ec_table('listing_i18n') . ' WHERE listing_id = %d', $id), ARRAY_A) as $t) {
                $it['i18n'][$t['lang']] = ['title' => $t['title'], 'description' => $t['description']];
            }
            $it['feature_labels'] = [];
            foreach ($it['features'] as $k) {
                $it['feature_labels'][$k] = ec_features()[$k] ?? [];
            }
            // Diğer sitelere filigransız temiz kopya gönderilir
            $paths = $wpdb->get_results($wpdb->prepare('SELECT id, path FROM ' . ec_table('photos') . ' WHERE listing_id = %d', $id), OBJECT_K);
            foreach ($it['photos'] as &$ph) {
                if (isset($paths[$ph['id']])) {
                    $ph['large'] = ec_photo_clean_url($paths[$ph['id']]->path);
                }
            }
            unset($ph);
            $it['syndication'] = ec_syndication_for($id);
            return $it;
        },
    ]);

    register_rest_route(EC_NS, '/ext/syndication', [
        [
            'methods' => 'GET',
            'permission_callback' => 'ec_rest_require_agent',
            'callback' => function (WP_REST_Request $r) {
                global $wpdb;
                $a = ec_rest_agent($r);
                $rows = $a ? $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('syndication') . ' WHERE agent_id = %d ORDER BY updated_at DESC LIMIT 500', $a['id']), ARRAY_A) : [];
                return ['items' => $rows];
            },
        ],
        [
            'methods' => 'POST',
            'permission_callback' => 'ec_rest_require_agent',
            'callback' => function (WP_REST_Request $r) {
                global $wpdb;
                $a = ec_rest_agent($r);
                $b = $r->get_json_params() ?: [];
                $lid = (int) ($b['listing_id'] ?? 0);
                $row = ec_listing_row($lid);
                $site = (string) ($b['site'] ?? '');
                if (!$a || !$row || (int) $row['agent_id'] !== (int) $a['id'] || !in_array($site, EC_EXT_SITES, true)) {
                    return new WP_Error('ec_invalid', 'Geçersiz ilan veya site', ['status' => 400]);
                }
                $st = in_array($b['status'] ?? '', ['filled', 'published', 'failed', 'removed'], true) ? $b['status'] : 'filled';
                $t = ec_table('syndication');
                $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM $t WHERE listing_id = %d AND site = %s", $lid, $site));
                $d = [
                    'status' => $st,
                    'remote_url' => isset($b['remote_url']) ? (esc_url_raw((string) $b['remote_url']) ?: null) : null,
                    'remote_id' => isset($b['remote_id']) ? mb_substr(sanitize_text_field((string) $b['remote_id']), 0, 60) : null,
                    'note' => isset($b['note']) ? mb_substr(sanitize_text_field((string) $b['note']), 0, 255) : null,
                    'updated_at' => ec_now(),
                ];
                $d = array_filter($d, fn($v) => $v !== null) + ['status' => $st];
                if ($exists) {
                    $wpdb->update($t, $d, ['id' => $exists]);
                } else {
                    $wpdb->insert($t, $d + ['listing_id' => $lid, 'agent_id' => $a['id'], 'site' => $site, 'created_at' => ec_now()]);
                }
                return ['ok' => true, 'syndication' => ec_syndication_for($lid)];
            },
        ],
    ]);

    register_rest_route(EC_NS, '/ext/sms-request', [
        'methods' => 'POST',
        'permission_callback' => 'ec_rest_require_agent',
        'callback' => function (WP_REST_Request $r) {
            $a = ec_rest_agent($r);
            $site = (string) (($r->get_json_params() ?: [])['site'] ?? '');
            if (!$a || !in_array($site, EC_EXT_SITES, true)) {
                return new WP_Error('ec_invalid', 'Geçersiz site', ['status' => 400]);
            }
            if (empty($a['telegram_chat_id']) || !function_exists('ec_tg_send') || !ec_tg_ready()) {
                return new WP_Error('ec_no_telegram', 'Telegram bağlı değil; kodu eklentiye elle yazın', ['status' => 409]);
            }
            delete_transient('ec_sms_code_' . $a['id']);
            set_transient('ec_sms_wait_' . $a['id'], $site, 5 * MINUTE_IN_SECONDS);
            ec_tg_send($a['telegram_chat_id'], '🔐 <b>' . esc_html($site) . "</b> telefonunuza bir SMS kodu gönderdi.\nKodu buraya yazın (5 dakika geçerli), eklenti otomatik dolduracak.");
            return ['ok' => true, 'expires_in' => 300];
        },
    ]);

    register_rest_route(EC_NS, '/ext/sms-code', [
        'methods' => 'GET',
        'permission_callback' => 'ec_rest_require_agent',
        'callback' => function (WP_REST_Request $r) {
            $a = ec_rest_agent($r);
            $c = $a ? get_transient('ec_sms_code_' . $a['id']) : null;
            if (!is_array($c)) {
                return ['code' => null, 'waiting' => (bool) ($a && get_transient('ec_sms_wait_' . $a['id']))];
            }
            delete_transient('ec_sms_code_' . $a['id']);
            return ['code' => $c['code'], 'site' => $c['site']];
        },
    ]);
});

/** Kısa adres: /eklenti ve /extension → Chrome Web Mağazası (basılı rehber ve broşürde kullanılır) */
add_action('plugins_loaded', function () {
    $path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    if (in_array($path, ['eklenti', 'extension'], true)) {
        header('Cache-Control: public, max-age=3600');
        wp_redirect(EC_EXT_STORE_URL, 301);
        exit;
    }
}, 1);
