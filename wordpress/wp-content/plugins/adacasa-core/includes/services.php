<?php
/**
 * Hizmetler (1.23.0): yerinde fotoğraf, drone, tanıtım videosu, 360° tur, kat planı, tam paket, proje ilerleme çekimi,
 * web sitesi ve reklam yönetimi. Sayfa: /tr/hizmetler/ (tema templates/services.php).
 * - Fiyatlar "başlangıç" fiyatıdır; Emlak → Hizmetler ekranından değiştirilir (ec_hizmetler seçeneği: kod => tutar, 0 = teklif ile).
 * - Talep formu: REST POST /services/request (KVKK onayı, tuzak alan, Turnstile, IP başına günde 3, site geneli günde 40).
 *   Talep yöneticiye e-posta + Telegram ile gider, ec_hizmet_talepleri seçeneğinde saklanır (en çok 300, 1 yıldan eski silinir).
 * - Premium paket sahiplerine %10 indirim (ec_hizmet_indirim).
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_services(): array
{
    $prices = (array) get_option('ec_hizmetler', []);
    $s = [
        'foto' => ['icon' => '📷', 'from' => 50,
            'name' => ['Profesyonel ilan fotoğrafı', 'Professional listing photos', 'Профессиональная фотосъёмка', 'Professionelle Inseratsfotos', 'تصوير احترافي للإعلان'],
            'desc' => ['Geniş açı, doğal ışık ve HDR ile 20–30 düzenlenmiş fotoğraf; aynı gün ya da ertesi gün teslim.', '20–30 edited wide-angle HDR photos in natural light, delivered the same or next day.', '20–30 обработанных широкоугольных HDR-фото при естественном свете; сдача в тот же или на следующий день.', '20–30 bearbeitete Weitwinkel-HDR-Fotos bei Tageslicht, Lieferung am selben oder nächsten Tag.', '20–30 صورة معدّلة بعدسة واسعة وتقنية HDR في ضوء طبيعي، تُسلَّم في اليوم نفسه أو التالي.']],
        'drone' => ['icon' => '🚁', 'from' => 75,
            'name' => ['Drone fotoğraf ve video', 'Drone photos and video', 'Съёмка с дрона', 'Drohnenfotos und -video', 'تصوير جوي بالدرون'],
            'desc' => ['Mülkün, arsanın ve çevresinin havadan 10–15 fotoğrafı ve kısa video; denize ve merkeze uzaklık işaretli.', '10–15 aerial photos and a short video of the property, plot and surroundings, with distances to the sea and centre marked.', '10–15 аэрофото и короткое видео объекта, участка и окрестностей с отметкой расстояния до моря и центра.', '10–15 Luftaufnahmen und ein kurzes Video von Immobilie, Grundstück und Umgebung, mit markierten Entfernungen zu Meer und Zentrum.', '10–15 صورة جوية وفيديو قصير للعقار والأرض والمحيط مع تحديد المسافة إلى البحر والمركز.']],
        'video' => ['icon' => '🎬', 'from' => 90,
            'name' => ['Tanıtım videosu (Reels + yatay)', 'Promo video (Reels + landscape)', 'Промо-видео (Reels + горизонтальное)', 'Werbevideo (Reels + Querformat)', 'فيديو ترويجي (ريلز + أفقي)'],
            'desc' => ['Instagram/TikTok için 30–60 sn dikey video ve sitede/YouTube’da kullanılacak yatay video; müzik lisanslı, altyazılı.', 'A 30–60 s vertical video for Instagram/TikTok and a landscape version for your site/YouTube; licensed music, subtitles.', 'Вертикальное видео 30–60 с для Instagram/TikTok и горизонтальное для сайта/YouTube; лицензионная музыка, субтитры.', 'Ein 30–60 s Hochformat-Video für Instagram/TikTok und eine Querformat-Version für Website/YouTube; lizenzierte Musik, Untertitel.', 'فيديو عمودي 30–60 ثانية لإنستغرام وتيك توك ونسخة أفقية لموقعك ويوتيوب؛ موسيقى مرخّصة وترجمة.']],
        'tur360' => ['icon' => '🌐', 'from' => 80,
            'name' => ['360° sanal tur', '360° virtual tour', 'Виртуальный тур 360°', '360°-Rundgang', 'جولة افتراضية 360°'],
            'desc' => ['Her odanın 360° fotoğrafı; ilanınızda gezilebilir tur olarak yayınlanır. Yurt dışındaki alıcı için en etkili araç.', '360° photos of every room, published as a walkable tour on your listing. The most effective tool for buyers abroad.', '360°-фото каждой комнаты, публикуются как тур в объявлении. Лучший инструмент для покупателей из-за рубежа.', '360°-Fotos jedes Raums, als begehbarer Rundgang im Inserat veröffentlicht. Das wirksamste Werkzeug für Käufer im Ausland.', 'صور 360° لكل غرفة تُنشر كجولة قابلة للتجول في إعلانك. أفضل أداة للمشترين من الخارج.']],
        'plan' => ['icon' => '📐', 'from' => 30,
            'name' => ['2D kat planı', '2D floor plan', '2D-планировка', '2D-Grundriss', 'مخطط طابق ثنائي الأبعاد'],
            'desc' => ['Yerinde ölçüyle çizilmiş, m² yazılı, beş dilde etiketli temiz kat planı.', 'A clean floor plan drawn from on-site measurements, with m² and labels in five languages.', 'Чистая планировка по замерам на месте, с м² и подписями на пяти языках.', 'Ein sauberer Grundriss nach Vor-Ort-Aufmaß, mit m² und Beschriftung in fünf Sprachen.', 'مخطط واضح مرسوم من قياسات في الموقع مع المساحات وتسميات بخمس لغات.']],
        'paket' => ['icon' => '⭐', 'from' => 160, 'hl' => true,
            'name' => ['Tam tanıtım paketi', 'Complete marketing pack', 'Полный пакет продвижения', 'Komplettpaket', 'باقة التسويق الكاملة'],
            'desc' => ['Fotoğraf + drone + tanıtım videosu + 360° tur + kat planı, tek ziyarette. Ayrı ayrı alınana göre yarı fiyatına yakın.', 'Photos + drone + promo video + 360° tour + floor plan in one visit. Close to half the price of buying them separately.', 'Фото + дрон + промо-видео + тур 360° + планировка за один визит. Почти вдвое дешевле, чем по отдельности.', 'Fotos + Drohne + Werbevideo + 360°-Rundgang + Grundriss bei einem Termin. Fast zum halben Preis gegenüber Einzelbuchung.', 'صور + درون + فيديو ترويجي + جولة 360° + مخطط في زيارة واحدة. بنحو نصف سعر الخدمات منفردة.']],
        'proje' => ['icon' => '🏗', 'from' => 120, 'unit' => 'month',
            'name' => ['Proje inşaat ilerleme çekimi', 'Construction progress filming', 'Съёмка хода строительства', 'Baufortschritts-Dokumentation', 'تصوير تقدم البناء'],
            'desc' => ['İnşaat firmaları için ayda bir drone + yer çekimi; proje sayfanızda tarihli ilerleme kaydı olarak yayınlanır, yatırımcıya güven verir.', 'For developers: monthly drone and ground filming, published as dated progress updates on your project page to reassure investors.', 'Для застройщиков: ежемесячная съёмка с дрона и с земли, публикуется как датированный отчёт на странице проекта.', 'Für Bauträger: monatliche Drohnen- und Bodenaufnahmen, als datierte Fortschrittsberichte auf Ihrer Projektseite veröffentlicht.', 'لشركات الإنشاء: تصوير شهري جوي وأرضي يُنشر كتحديثات مؤرخة في صفحة مشروعك لطمأنة المستثمرين.']],
        'web' => ['icon' => '💻', 'from' => 0,
            'name' => ['Web sitesi ve reklam yönetimi', 'Website and ad management', 'Сайт и управление рекламой', 'Website und Anzeigenverwaltung', 'موقع إلكتروني وإدارة الإعلانات'],
            'desc' => ['Ofisinize ya da projenize özel web sitesi, Google ve Meta reklam kampanyaları; AdaCasa ilanlarınız sitenize otomatik akar.', 'A website for your agency or project and Google/Meta ad campaigns; your AdaCasa listings flow to your site automatically.', 'Сайт для агентства или проекта и реклама в Google/Meta; ваши объявления AdaCasa автоматически появляются на сайте.', 'Eine Website für Ihr Büro oder Projekt sowie Google-/Meta-Kampagnen; Ihre AdaCasa-Inserate erscheinen automatisch auf Ihrer Website.', 'موقع لمكتبك أو مشروعك وحملات إعلانية على Google وMeta؛ تظهر إعلاناتك في AdaCasa تلقائياً على موقعك.']],
    ];
    foreach ($s as $k => &$v) {
        if (isset($prices[$k]) && $prices[$k] !== '') {
            $v['from'] = max(0, (float) $prices[$k]);
        }
    }
    return $s;
}

function ec_service_discount(): int
{
    return (int) get_option('ec_hizmet_indirim', 10);
}

function ec_service_requests(): array
{
    $all = (array) get_option('ec_hizmet_talepleri', []);
    $cut = time() - YEAR_IN_SECONDS;
    return array_values(array_filter($all, fn($r) => strtotime($r['t'] . ' UTC') > $cut));
}

/** @return array|WP_Error */
function ec_service_request_create(array $in)
{
    if (!empty($in['website'])) {
        return ['ok' => true]; // tuzak alan: robot
    }
    $svc = ec_services();
    $codes = array_values(array_intersect(array_map('strval', (array) ($in['services'] ?? [])), array_keys($svc)));
    $name = mb_substr(sanitize_text_field($in['name'] ?? ''), 0, 120);
    $phone = mb_substr(sanitize_text_field($in['phone'] ?? ''), 0, 40);
    $email = sanitize_email($in['email'] ?? '');
    $place = mb_substr(sanitize_text_field($in['place'] ?? ''), 0, 160);
    $when = mb_substr(sanitize_text_field($in['when'] ?? ''), 0, 60);
    $ref = mb_substr(sanitize_text_field($in['ref'] ?? ''), 0, 120);
    $note = mb_substr(sanitize_textarea_field($in['note'] ?? ''), 0, 1500);
    $err = [];
    if (!$codes) {
        $err['services'] = 'zorunlu';
    }
    if ($name === '') {
        $err['name'] = 'zorunlu';
    }
    if (strlen(preg_replace('/\D/', '', $phone)) < 7) {
        $err['phone'] = 'zorunlu';
    }
    if (!empty($in['email']) && !is_email($email)) {
        $err['email'] = 'geçersiz';
    }
    if (empty($in['consent'])) {
        $err['consent'] = 'zorunlu';
    }
    if ($err) {
        return new WP_Error('ec_invalid', 'Eksik bilgi', ['status' => 400, 'fields' => $err]);
    }
    if (function_exists('ec_turnstile_keys') && ec_turnstile_keys()['site'] && !ec_turnstile_verify($in['cf-turnstile-response'] ?? null)) {
        return new WP_Error('ec_captcha', 'Doğrulama başarısız', ['status' => 400, 'fields' => ['captcha' => 'captcha']]);
    }
    if (ec_rate_limited('srv', 3, DAY_IN_SECONDS)) {
        return new WP_Error('ec_too_many', 'too_many', ['status' => 429]);
    }
    $day = 'ec_srv_day_' . gmdate('Ymd');
    if ((int) get_transient($day) >= 40) {
        return new WP_Error('ec_too_many', 'too_many', ['status' => 429]);
    }
    set_transient($day, (int) get_transient($day) + 1, DAY_IN_SECONDS);
    $agent = function_exists('ec_current_agent') ? ec_current_agent() : null;
    $premium = $agent && function_exists('ec_subscription_for') && ec_subscription_for((int) $agent['id'], 'social');
    $lang = in_array($in['lang'] ?? '', EC_LANGS, true) ? $in['lang'] : 'tr';
    $r = ['id' => wp_generate_password(8, false), 't' => gmdate('Y-m-d H:i:s'), 'services' => $codes, 'name' => $name, 'phone' => $phone, 'email' => $email,
        'place' => $place, 'when' => $when, 'ref' => $ref, 'note' => $note, 'lang' => $lang, 'agent' => $agent ? (int) $agent['id'] : 0, 'premium' => $premium ? 1 : 0, 'status' => 'yeni'];
    $all = ec_service_requests();
    array_unshift($all, $r);
    update_option('ec_hizmet_talepleri', array_slice($all, 0, 300), false);
    $names = implode(', ', array_map(fn($c) => $svc[$c]['name'][0], $codes));
    ec_notify_admin("📸 Yeni hizmet talebi: $names\n"
        . "Ad: $name\nTelefon: $phone" . ($email ? "\nE-posta: $email" : '')
        . ($place ? "\nYer: $place" : '') . ($when ? "\nNe zaman: $when" : '') . ($ref ? "\nİlan/proje: $ref" : '')
        . ($agent ? "\nÜye: {$agent['name']} (#{$agent['id']})" . ($premium ? ' · Premium, %' . ec_service_discount() . ' indirim' : '') : '')
        . ($note ? "\nNot: $note" : '') . "\nDil: " . strtoupper($lang), admin_url('admin.php?page=ec-services'));
    return ['ok' => true];
}

add_action('rest_api_init', function () {
    register_rest_route(EC_NS, '/services/request', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $req) {
            $r = ec_service_request_create((array) ($req->get_json_params() ?: $req->get_body_params()));
            return is_wp_error($r) ? $r : new WP_REST_Response($r, 201);
        },
    ]);
});

add_action('admin_menu', function () {
    add_submenu_page('ec-listings', 'Hizmetler', 'Hizmetler', 'manage_options', 'ec-services', 'ec_admin_services');
}, 30);

function ec_admin_services(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    if (isset($_POST['ec_srv_nonce']) && wp_verify_nonce($_POST['ec_srv_nonce'], 'ec_srv')) {
        if (isset($_POST['price'])) {
            $p = [];
            foreach (array_keys(ec_services()) as $k) {
                $v = trim((string) wp_unslash($_POST['price'][$k] ?? ''));
                if ($v !== '') {
                    $p[$k] = max(0, (float) str_replace(',', '.', $v));
                }
            }
            update_option('ec_hizmetler', $p, false);
            update_option('ec_hizmet_indirim', max(0, min(50, (int) ($_POST['discount'] ?? 10))), false);
            echo '<div class="notice notice-success"><p>Kaydedildi.</p></div>';
        }
        if (!empty($_POST['done'])) {
            $all = ec_service_requests();
            foreach ($all as &$r) {
                if ($r['id'] === sanitize_key($_POST['done'])) {
                    $r['status'] = $r['status'] === 'yeni' ? 'tamam' : 'yeni';
                }
            }
            update_option('ec_hizmet_talepleri', $all, false);
        }
    }
    $svc = ec_services();
    echo '<div class="wrap"><h1>Hizmetler</h1><p>Fiyatlar sitede “başlangıç” fiyatı olarak görünür (£). 0 yazarsanız “Teklif ile” görünür. Sayfa: <a href="' . esc_url(ec_url_section('services', 'tr')) . '" target="_blank">' . esc_html(ec_url_section('services', 'tr')) . '</a></p>';
    echo '<form method="post">' . wp_nonce_field('ec_srv', 'ec_srv_nonce', true, false) . '<table class="widefat striped" style="max-width:640px"><tbody>';
    foreach ($svc as $k => $s) {
        echo '<tr><td>' . esc_html($s['icon'] . ' ' . $s['name'][0]) . (!empty($s['unit']) ? ' (aylık)' : '') . '</td><td>£ <input name="price[' . esc_attr($k) . ']" value="' . esc_attr((string) $s['from']) . '" size="6"></td></tr>';
    }
    echo '<tr><td>Premium üyelere indirim (%)</td><td><input name="discount" value="' . ec_service_discount() . '" size="4"></td></tr></tbody></table><p><button class="button button-primary">Kaydet</button></p></form>';
    echo '<h2>Talepler</h2><table class="widefat striped"><thead><tr><th>Tarih</th><th>Hizmet</th><th>Kişi</th><th>Yer / zaman</th><th>Not</th><th></th></tr></thead><tbody>';
    foreach (ec_service_requests() as $r) {
        echo '<tr' . ($r['status'] === 'yeni' ? ' style="font-weight:600"' : '') . '><td>' . esc_html(wp_date('d.m.Y H:i', strtotime($r['t'] . ' UTC'))) . '</td><td>' . esc_html(implode(', ', array_map(fn($c) => $svc[$c]['name'][0] ?? $c, $r['services']))) . '</td>'
            . '<td>' . esc_html($r['name']) . '<br><a href="tel:' . esc_attr($r['phone']) . '">' . esc_html($r['phone']) . '</a>' . ($r['email'] ? '<br>' . esc_html($r['email']) : '') . ($r['premium'] ? '<br>⭐ Premium' : '') . '</td>'
            . '<td>' . esc_html($r['place']) . '<br>' . esc_html($r['when']) . ($r['ref'] ? '<br>' . esc_html($r['ref']) : '') . '</td><td>' . nl2br(esc_html($r['note'])) . '</td>'
            . '<td><form method="post">' . wp_nonce_field('ec_srv', 'ec_srv_nonce', true, false) . '<button class="button" name="done" value="' . esc_attr($r['id']) . '">' . ($r['status'] === 'yeni' ? 'Tamamlandı' : 'Yeniye al') . '</button></form></td></tr>';
    }
    echo '</tbody></table><p class="description">Talepler 1 yıl sonra kendiliğinden silinir.</p></div>';
}
