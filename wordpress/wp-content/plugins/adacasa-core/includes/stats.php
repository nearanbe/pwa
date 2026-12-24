<?php
/**
 * İlan etkileşim istatistiği ve emlakçıya aylık rapor (1.19.0).
 *
 * - İlan sayfası tarayıcıdan bir "beacon" gönderir: POST /api/v1/stats {id, ev}
 *   ev: view (sayfa açıldı) · telshow (numara gösterildi) · telcall (arama başlatıldı) · wa (WhatsApp açıldı) · share (paylaş)
 *   AC-003: yalnız ilan sahibinin iletişim düğmeleri sayılır; site yöneticisi ve ilanın sahibi sayılmaz.
 *   tel = ESKİ ölçüm (1.71.0 öncesi): gösterme + arama + yardım hattı karışık, ayrılamaz. Yeni kod bu sütuna yazmaz;
 *   yalnız tarayıcısında eski main.js kalan ziyaretçiden gelebilir. Ekranda "eski ölçüm" diye ayrı gösterilir.
 *   Tıklama talep değildir; talep = leads tablosu.
 *   Sayfa önbellekten gelse de sayılır; robotlar (User-Agent) sayılmaz; aynı IP aynı ilanda
 *   aynı olayı 12 saatte bir kez sayar. IP saklanmaz (yalnız geçici, tuzlu özet).
 * - Günlük toplam wp_ec_stats tablosunda (listing_id, day). Talepler (form) leads tablosundan sayılır.
 * - Her ayın 1'inde (KKTC saati) önceki ayın raporu, o ay yayında ilanı olan her üyeye
 *   Telegram (bağlıysa) ve e-posta ile gider. Demo ilanlar rapora girmez. Yöneticiye kısa özet.
 *   Elle: wp emlak rapor [--ay=2026-11] [--uye=12] [--deneme]
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_STATS_EVENTS = ['view', 'telshow', 'telcall', 'tel', 'wa', 'share', 'fav'];
/** Projeler aynı tabloda bu taban + proje no ile tutulur (ilan numaralarıyla çakışmaz) */
const EC_PROJECT_STAT_BASE = 3000000000;

/** Proje toplamları: gösterim ve favori (tüm zamanlar) */
function ec_project_stat_totals(int $project_id): array
{
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT COALESCE(SUM(views),0) v, COALESCE(SUM(fav),0) f, COALESCE(SUM(telshow),0) ts, COALESCE(SUM(telcall),0) tc, COALESCE(SUM(tel),0) t, COALESCE(SUM(wa),0) w FROM ' . ec_table('stats') . ' WHERE listing_id = %d', EC_PROJECT_STAT_BASE + $project_id), ARRAY_A);
    return ['views' => (int) ($r['v'] ?? 0), 'fav' => (int) ($r['f'] ?? 0), 'telshow' => (int) ($r['ts'] ?? 0), 'telcall' => (int) ($r['tc'] ?? 0), 'tel' => (int) ($r['t'] ?? 0), 'wa' => (int) ($r['w'] ?? 0)];
}

/** Sayaç ziyaretçiye ancak bu gösterimden sonra gösterilir (küçük sayılar güven vermez) */
function ec_project_stat_min(): int
{
    return (int) apply_filters('ec_project_stat_min', 100);
}

function ec_stats_tz(): DateTimeZone
{
    return new DateTimeZone('Asia/Famagusta');
}

function ec_stats_is_bot(): bool
{
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    return $ua === '' || (bool) preg_match('~bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|headless|lighthouse|curl|wget|python|monitor~i', $ua);
}

/**
 * Tıklayan site yöneticisi/editör ya da bu ilanın (projenin) sahibi mi? Tarayıcı beacon'ı nonce taşımadığı için
 * oturum çerezi doğrudan doğrulanır; yalnız "sayma" kararı için kullanılır, yetki vermez.
 */
function ec_stats_is_insider(int $id): bool
{
    global $wpdb;
    $uid = (int) wp_validate_auth_cookie('', 'logged_in');
    if (!$uid) {
        return false;
    }
    if (user_can($uid, 'edit_posts')) {
        return true;
    }
    $me = ec_agent_by_user($uid);
    if (!$me) {
        return false;
    }
    if ($id >= EC_PROJECT_STAT_BASE) {
        return (int) $wpdb->get_var($wpdb->prepare('SELECT agent_id FROM ' . ec_table('projects') . ' WHERE id = %d', $id - EC_PROJECT_STAT_BASE)) === (int) $me['id'];
    }
    $r = $wpdb->get_row($wpdb->prepare('SELECT agent_id, office_id FROM ' . ec_table('listings') . ' WHERE id = %d', $id), ARRAY_A);
    return $r && in_array((int) $me['id'], [(int) $r['agent_id'], (int) $r['office_id']], true);
}

/** Ölçümdeki ilan türü: real | sample | copy (GA4 listing_kind) */
function ec_stats_listing_kind(int $id): string
{
    global $wpdb;
    if (ec_seo_real_listing_ids([$id])) {
        return 'real';
    }
    $l = $wpdb->get_row($wpdb->prepare('SELECT source, agent_id, dup_of FROM ' . ec_table('listings') . ' WHERE id = %d', $id), ARRAY_A);
    if (!$l || $l['source'] === 'demo' || $l['dup_of'] === null || in_array((int) $l['agent_id'], ec_seo_demo_agents(), true)) {
        return 'sample';
    }
    $titles = implode(' ', $wpdb->get_col($wpdb->prepare('SELECT title FROM ' . ec_table('listing_i18n') . ' WHERE listing_id = %d', $id)));
    return preg_match('/\((Deneme|Test|Тест)\)/iu', $titles) ? 'sample' : 'copy';
}

function ec_stats_add(int $id, string $ev): bool
{
    global $wpdb;
    if (!in_array($ev, EC_STATS_EVENTS, true) || $id <= 0) {
        return false;
    }
    $day = (new DateTime('now', ec_stats_tz()))->format('Y-m-d');
    $k = 'ec_st_' . substr(md5(ec_ip_hash() . '|' . $id . '|' . $ev), 0, 20);
    if (get_transient($k)) {
        return false;
    }
    // Aynı anda gelen iki istek: yalnız biri yazar. Kayıt başarısızsa tekrar kuralı işletilmez (olay kaybolmaz).
    if (!$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $k))) {
        return false;
    }
    try {
        if (get_transient($k)) {
            return false;
        }
        $t = ec_table('stats');
        $col = $ev === 'view' ? 'views' : $ev; // EC_STATS_EVENTS ile sınırlı
        if ($wpdb->query($wpdb->prepare("INSERT INTO $t (listing_id, day, $col) VALUES (%d, %s, 1) ON DUPLICATE KEY UPDATE $col = $col + 1", $id, $day)) === false) {
            return false;
        }
        set_transient($k, 1, 12 * HOUR_IN_SECONDS);
    } finally {
        $wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $k));
    }
    return true;
}

add_action('rest_api_init', function () {
    register_rest_route(EC_NS, '/stats', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $r) {
            $p = $r->get_json_params() ?: $r->get_body_params();
            $id = (int) ($p['id'] ?? 0);
            $ev = (string) ($p['ev'] ?? '');
            if (ec_stats_is_bot() || ec_rate_limited('stats', 120, HOUR_IN_SECONDS)) {
                return new WP_REST_Response(null, 204);
            }
            global $wpdb;
            $ok = $id >= EC_PROJECT_STAT_BASE
                ? (bool) $wpdb->get_var($wpdb->prepare('SELECT 1 FROM ' . ec_table('projects') . " WHERE id = %d AND status = 'published'", $id - EC_PROJECT_STAT_BASE))
                : ($id && (bool) $wpdb->get_var($wpdb->prepare('SELECT 1 FROM ' . ec_table('listings') . " WHERE id = %d AND status IN ('published','sold')", $id)));
            if ($ok && !ec_stats_is_insider($id)) {
                ec_stats_add($id, $ev);
            }
            return new WP_REST_Response(null, 204);
        },
    ]);
});

/**
 * Bir üyenin [başlangıç, bitiş) tarih aralığındaki toplamları (KKTC günleri, 'Y-m-d').
 * @return array{total: array, rows: array<int, array>}
 */
function ec_stats_for_agent(int $agent_id, string $from, string $to, bool $skip_demo = true): array
{
    global $wpdb;
    $L = ec_table('listings');
    $S = ec_table('stats');
    $Ld = ec_table('leads');
    $demo = $skip_demo ? " AND l.source <> 'demo'" : '';
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT l.id, COALESCE(SUM(s.views),0) views, COALESCE(SUM(s.telshow),0) telshow, COALESCE(SUM(s.telcall),0) telcall, COALESCE(SUM(s.tel),0) tel, COALESCE(SUM(s.wa),0) wa, COALESCE(SUM(s.share),0) share
         FROM $L l LEFT JOIN $S s ON s.listing_id = l.id AND s.day >= %s AND s.day < %s
         WHERE l.agent_id = %d$demo GROUP BY l.id",
        $from, $to, $agent_id
    ), ARRAY_A);
    // Talepler (UTC kayıtlı; ay sınırında birkaç saatlik kayma önemsiz)
    $leads = $wpdb->get_results($wpdb->prepare(
        "SELECT ld.listing_id id, COUNT(*) n FROM $Ld ld JOIN $L l ON l.id = ld.listing_id
         WHERE l.agent_id = %d$demo AND ld.created_at >= %s AND ld.created_at < %s GROUP BY ld.listing_id",
        $agent_id, $from . ' 00:00:00', $to . ' 00:00:00'
    ), OBJECT_K);
    $total = ['views' => 0, 'telshow' => 0, 'telcall' => 0, 'tel' => 0, 'wa' => 0, 'share' => 0, 'leads' => 0];
    $out = [];
    foreach ($rows as $r) {
        $r = array_map('intval', $r);
        $r['leads'] = (int) ($leads[$r['id']]->n ?? 0);
        foreach ($total as $k => $_) {
            $total[$k] += $r[$k];
        }
        $out[$r['id']] = $r;
    }
    return ['total' => $total, 'rows' => $out];
}

/** Panel için: son 30 gün (bugün dahil) */
function ec_stats_last30(int $agent_id): array
{
    $now = new DateTime('now', ec_stats_tz());
    $to = (clone $now)->modify('+1 day')->format('Y-m-d');
    $from = (clone $now)->modify('-29 days')->format('Y-m-d');
    return ec_stats_for_agent($agent_id, $from, $to, false);
}

/** Bir üyenin aylık rapor metni (Telegram HTML ve düz e-posta). null: raporlanacak ilan yok. */
function ec_stats_report_text(array $agent, string $month): ?array
{
    global $wpdb;
    $from = $month . '-01';
    $to = (new DateTime($from))->modify('+1 month')->format('Y-m-d');
    $L = ec_table('listings');
    // O ay yayında olmuş (ya da hâlâ yayında) gerçek ilan var mı?
    $live = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $L WHERE agent_id = %d AND source <> 'demo' AND status IN ('published','sold','mls') AND created_at < %s",
        $agent['id'], $to . ' 00:00:00'
    ));
    if (!$live) {
        return null;
    }
    $st = ec_stats_for_agent((int) $agent['id'], $from, $to);
    $t = $st['total'];
    $ay = ['01' => 'Ocak', '02' => 'Şubat', '03' => 'Mart', '04' => 'Nisan', '05' => 'Mayıs', '06' => 'Haziran', '07' => 'Temmuz', '08' => 'Ağustos', '09' => 'Eylül', '10' => 'Ekim', '11' => 'Kasım', '12' => 'Aralık'][substr($month, 5, 2)] . ' ' . substr($month, 0, 4);

    // En çok ilgi gören 3 ilan
    $rows = $st['rows'];
    uasort($rows, fn($a, $b) => ($b['telshow'] + $b['telcall'] + $b['tel'] + $b['wa'] + $b['leads']) * 100 + $b['views'] <=> ($a['telshow'] + $a['telcall'] + $a['tel'] + $a['wa'] + $a['leads']) * 100 + $a['views']);
    $top = array_slice(array_filter($rows, fn($r) => $r['views'] > 0), 0, 3, true);
    $titles = $top ? $wpdb->get_results('SELECT listing_id, title, slug FROM ' . ec_table('listing_i18n') . " WHERE lang = 'tr' AND listing_id IN (" . implode(',', array_map('intval', array_keys($top))) . ')', OBJECT_K) : [];

    $head = "📊 AdaCasa aylık raporu · $ay";
    $sum = "👁 İlan görüntülenme: {$t['views']}\n🔎 Numaranızı görme: {$t['telshow']}\n📞 Arama başlatma: {$t['telcall']}\n💬 WhatsApp'ı açma: {$t['wa']}\n✉️ Mesaj formu (talep): {$t['leads']}\n🔗 Paylaşım: {$t['share']}\n🏠 Yayındaki ilan: $live";
    if ($t['tel']) { // ölçümün değiştiği güne kadarki karışık sayı: yeni satırlara eklenmez
        $sum .= "\n☎️ Telefon etkileşimi (eski ölçüm, gösterme ve arama birlikte): {$t['tel']}";
    }
    // 1.40: ofisler arası havuz
    $mls = function_exists('ec_mls_month_stats') ? ec_mls_month_stats($agent, $from, $to) : null;
    if ($mls) {
        $sum .= "\n🤝 Ofisler arası havuz: {$mls['offices']} ofis ilanlarınızı inceledi · {$mls['in']} ortak çalışma teklifi geldi · {$mls['acc']} kabul · {$mls['out']} teklif gönderdiniz";
    } elseif (in_array($agent['kind'] ?? '', defined('EC_MLS_KINDS') ? EC_MLS_KINDS : [], true)) {
        $sum .= "\n🤝 Ofisler arası havuza henüz katılmadınız: portföyünüzü diğer ofislerle paylaşıp müşterilerinize uyan evleri bulabilirsiniz (Panelim → Ofisler Arası).";
    }
    $topTxt = '';
    $topHtml = '';
    foreach ($top as $id => $r) {
        $ti = $titles[$id]->title ?? ('#' . $id);
        $u = isset($titles[$id]) ? ec_url_listing((int) $id, $titles[$id]->slug, 'tr') : '';
        $s = "#$id $ti — 👁 {$r['views']} · 🔎 {$r['telshow']} · 📞 {$r['telcall']} · 💬 {$r['wa']} · ✉️ {$r['leads']}" . ($r['tel'] ? " · ☎️ {$r['tel']} (eski ölçüm)" : '');
        $topTxt .= "• $s\n  $u\n";
        $topHtml .= '• ' . ec_tg_esc($s) . ($u ? "\n  " . $u : '') . "\n";
    }
    $note = "Bilinen robotlar ve kendi ziyaretleriniz sayılmaz; aynı bağlantıdan 12 saat içinde gelen tekrarlar yaklaşık olarak ayıklanır. Numara görme, arama ve WhatsApp rakamları tıklamadır; görüşmenin gerçekleştiği anlamına gelmez. Facebook/Instagram paylaşımlarının erişimi bu rakamlara dahil değildir.";
    $tip = $t['views'] === 0
        ? 'İpucu: İlanlarınıza fotoğraf ve kısa bir video eklemek ilgiyi artırır. Yeni ilanı Telegram\'dan 1 dakikada gönderebilirsiniz.'
        : 'İpucu: En çok ilgi gören ilanınızın fiyatını ve fotoğraflarını güncel tutun; fiyat düşünce takip eden alıcılara otomatik bildirim gider.';
    $panel = ec_url_section('panel', 'tr');
    $hitap = trim((string) ($agent['contact_person'] ?: $agent['name']));

    $plain = "Merhaba $hitap,\n\n$head\n\n$sum\n\n" . ($topTxt ? "En çok ilgi gören ilanlarınız:\n$topTxt\n" : '') . "$tip\n\nAyrıntılar Panelim'de: $panel\n\n$note\n\nAdaCasa";
    $html = '<b>' . ec_tg_esc($head) . "</b>\n\n" . ec_tg_esc($sum) . "\n\n" . ($topHtml ? "<b>En çok ilgi gören ilanlarınız</b>\n" . $topHtml . "\n" : '') . ec_tg_esc($tip) . "\n\n<i>" . ec_tg_esc($note) . '</i>';
    return ['subject' => "Aylık raporunuz · $ay", 'plain' => $plain, 'html' => $html, 'total' => $t, 'live' => $live, 'panel' => $panel];
}

/**
 * Aylık raporları gönderir. $month 'Y-m' (boşsa önceki ay). $only: yalnız bu üye. $dry: göndermeden döndür.
 * @return array<int, array> üye no => rapor
 */
function ec_stats_send_reports(string $month = '', int $only = 0, bool $dry = false): array
{
    global $wpdb;
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        $month = (new DateTime('first day of last month', ec_stats_tz()))->format('Y-m');
    }
    $A = ec_table('agents');
    $ids = $only ? [$only] : array_map('intval', $wpdb->get_col("SELECT id FROM $A WHERE status = 'active'"));
    $sent = [];
    foreach ($ids as $id) {
        $agent = ec_agent($id);
        if (!$agent) {
            continue;
        }
        $rep = ec_stats_report_text($agent, $month);
        if (!$rep) {
            continue;
        }
        $sent[$id] = $rep;
        if ($dry) {
            continue;
        }
        if (!empty($agent['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
            ec_tg_send($agent['telegram_chat_id'], $rep['html'], [[['text' => '📋 Panelim', 'url' => $rep['panel']]]]);
        }
        ec_notify_push($agent, '📊 ' . $rep['subject'], $rep['total']['views'] . ' görüntülenme · ' . $rep['total']['wa'] . ' WhatsApp · ' . $rep['total']['telcall'] . ' arama · ' . $rep['total']['leads'] . ' talep', $rep['panel'], 'ec-rapor');
        if (ec_notify_mail_ok($agent)) {
            wp_mail($agent['email'], 'AdaCasa: ' . $rep['subject'], $rep['plain']);
        }
    }
    if (!$dry && !$only && $sent) {
        $t = ['views' => 0, 'telshow' => 0, 'telcall' => 0, 'tel' => 0, 'wa' => 0, 'leads' => 0];
        foreach ($sent as $r) {
            foreach ($t as $k => $_) {
                $t[$k] += $r['total'][$k];
            }
        }
        ec_notify_admin("📊 $month aylık raporları " . count($sent) . " üyeye gönderildi.\nToplam: 👁 {$t['views']} · 🔎 {$t['telshow']} · 📞 {$t['telcall']} · 💬 {$t['wa']} · ✉️ {$t['leads']}" . ($t['tel'] ? " · ☎️ {$t['tel']} (eski ölçüm)" : ''));
    }
    return $sent;
}

/** Günlük görevde: ayın 1'inde (KKTC) bir kez */
add_action('ec_daily', function () {
    $now = new DateTime('now', ec_stats_tz());
    $month = (new DateTime('first day of last month', ec_stats_tz()))->format('Y-m');
    if ((int) $now->format('j') <= 3 && get_option('ec_stats_report_month') !== $month) {
        update_option('ec_stats_report_month', $month, false);
        ec_stats_send_reports($month);
    }
}, 20);

/** 13 aydan eski günlük satırları temizle (rapor için yeterli) */
add_action('ec_daily', function () {
    global $wpdb;
    $wpdb->query($wpdb->prepare('DELETE FROM ' . ec_table('stats') . ' WHERE day < %s', (new DateTime('-13 months', ec_stats_tz()))->format('Y-m-01')));
}, 30);

/**
 * Profil sayfası özeti: yayındaki ilan sayısı (türe göre) ve tüm zamanların ilan görüntülenmesi.
 * Ofis için ekibin ofise ait ilanları da sayılır. 10 dk önbellek.
 */
function ec_profile_stats(int $agent_id): array
{
    $key = 'ec_pstat_' . $agent_id;
    $c = get_transient($key);
    if (is_array($c)) {
        return $c;
    }
    global $wpdb;
    $L = ec_table('listings');
    $S = ec_table('stats');
    $by = ['sale' => 0, 'rent' => 0, 'daily' => 0];
    foreach ($wpdb->get_results($wpdb->prepare("SELECT mode, COUNT(*) n FROM $L WHERE status = 'published' AND (agent_id = %d OR office_id = %d) GROUP BY mode", $agent_id, $agent_id), ARRAY_A) ?: [] as $r) {
        if (isset($by[$r['mode']])) {
            $by[$r['mode']] = (int) $r['n'];
        }
    }
    $views = (int) $wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(s.views),0) FROM $S s JOIN $L l ON l.id = s.listing_id WHERE (l.agent_id = %d OR l.office_id = %d) AND l.source <> 'demo'", $agent_id, $agent_id));
    $out = ['active' => array_sum($by), 'by' => $by, 'views' => $views];
    set_transient($key, $out, 10 * MINUTE_IN_SECONDS);
    return $out;
}

