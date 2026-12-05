<?php
/**
 * XML ile ilan aktarma (1.22.0).
 *
 * Üye, kendi ilan yazılımının / sitesinin XML akış adresini Panelim → Sitem ve XML'e yazar ve
 * "bu ilanlar benim, aktarılmasına izin veriyorum" onayını verir. Biçim bağımsızdır (Kyero, genel emlak
 * XML'leri vb.): tekrar eden ilan öğesi (property, listing, ilan, item, ad...) bulunur, her ilanın alanları
 * düz metne çevrilip ilan yapay zekâsına (ec_ai_extract) verilir → alanlar + 5 dilde metin. Fotoğraflar
 * akıştaki görsel adreslerinden indirilir (en çok 15).
 *
 * - Yeni ilan: kuyruğa girer, ec_five görevinde sırayla oluşturulur (tur başına 2 ilan).
 * - Değişen ilan (içerik özeti farklı): yeniden çözümlenir, alanlar ve metin güncellenir (fotoğraflar değişmez).
 * - Akıştan çıkan ilan: yayındaysa "passive" yapılır (silinmez); akışa geri dönerse yeniden yayına alınır.
 * - Akış günde bir kez ve kayıtta/elle "Şimdi kontrol et" ile okunur. En çok 300 ilan.
 * Güvenlik: wp_safe_remote_get (yerel ağ adresleri engelli), 15 MB sınırı, harici varlık yükleme kapalı.
 * Seçenekler: ec_xml_agents [üye no], ec_xml_{üye no} = durum (aşağıda ec_xml_get).
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_XML_MAX = 300;

function ec_xml_get(int $agent_id): array
{
    return array_merge(['url' => '', 'on' => 0, 'consent' => null, 'last_fetch' => null, 'last_error' => '', 'found' => 0,
        'map' => [], 'queue' => [], 'done_new' => 0, 'done_upd' => 0, 'done_off' => 0, 'failed' => []], (array) get_option('ec_xml_' . $agent_id, []));
}

function ec_xml_put(int $agent_id, array $s): void
{
    update_option('ec_xml_' . $agent_id, $s, false);
    $all = array_map('intval', (array) get_option('ec_xml_agents', []));
    if ($s['on'] && !in_array($agent_id, $all, true)) {
        $all[] = $agent_id;
    } elseif (!$s['on']) {
        $all = array_values(array_diff($all, [$agent_id]));
    }
    update_option('ec_xml_agents', $all, false);
}

/** Ayar kaydı (panel). @return array|WP_Error */
function ec_xml_save(int $agent_id, string $url, bool $consent)
{
    $s = ec_xml_get($agent_id);
    $url = trim($url);
    if ($url === '') {
        $s['on'] = 0;
        $s['url'] = '';
        $s['queue'] = [];
        ec_xml_put($agent_id, $s);
        return $s;
    }
    if (!wp_http_validate_url($url) || !preg_match('#^https?://#i', $url)) {
        return new WP_Error('ec_xml_url', 'Geçerli bir http(s) adresi yazın', ['status' => 400]);
    }
    if (!$consent) {
        return new WP_Error('ec_xml_consent', 'Aktarım için onay kutusunu işaretleyin', ['status' => 400]);
    }
    $s['url'] = esc_url_raw($url, ['http', 'https']);
    $s['on'] = 1;
    $s['consent'] = $s['consent'] ?: ec_now();
    ec_xml_put($agent_id, $s);
    return ec_xml_fetch($agent_id);
}

/** XML'den ilan öğelerini çıkarır: [[ext, text, images, hash], ...] @return array|WP_Error */
function ec_xml_parse(string $body)
{
    if (stripos(substr($body, 0, 2000), '<!ENTITY') !== false) {
        return new WP_Error('ec_xml_entity', 'XML içinde ENTITY tanımı kabul edilmiyor');
    }
    // Gerçek akışlarda sık görülen bozukluklar: kaçışsız "&" ve kontrol karakterleri (1.26.2)
    $body = preg_replace('/&(?!(?:[a-zA-Z][a-zA-Z0-9]{1,31}|#[0-9]{1,7}|#x[0-9a-fA-F]{1,6});)/', '&amp;', $body);
    $body = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $body);
    $prev = libxml_use_internal_errors(true);
    $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    if (!$xml) {
        return new WP_Error('ec_xml_parse', 'XML okunamadı (dosya bozuk ya da XML değil)');
    }
    $names = ['property', 'listing', 'ilan', 'item', 'ad', 'advert', 'emlak', 'estate', 'realty', 'offer', 'object', 'unit'];
    $best = [];
    foreach ($names as $n) {
        $nodes = $xml->xpath('//*[translate(local-name(),"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="' . $n . '"][*]');
        if ($nodes && count($nodes) > count($best)) {
            $best = $nodes;
        }
    }
    if (!$best) {
        return new WP_Error('ec_xml_items', 'XML içinde ilan öğesi bulunamadı (property / listing / ilan / item)');
    }
    $nss = array_values(array_unique(array_merge([''], array_values((array) $xml->getDocNamespaces(true)))));
    $isImg = function (string $v): string {
        $v = trim($v);
        if (preg_match('#^(?:https?:)?//\S+\.(jpe?g|png|webp)(\?\S*)?$#i', $v)) {
            return str_starts_with($v, '//') ? 'https:' . $v : $v;
        }
        if (preg_match('#^www\.[a-z0-9.-]+/\S+\.(jpe?g|png|webp)(\?\S*)?$#i', $v)) {
            return 'https://' . $v; // şemasız adres (ör. www.site.com/uploads/a.jpg)
        }
        return '';
    };
    $out = [];
    foreach (array_slice($best, 0, EC_XML_MAX) as $node) {
        $lines = [];
        $imgs = [];
        $walk = function (SimpleXMLElement $e, string $path) use (&$walk, &$lines, &$imgs, $nss, $isImg) {
            foreach ($nss as $ns) {
                foreach ($e->attributes($ns) as $k => $v) {
                    $v = trim((string) $v);
                    if ($u = $isImg($v)) {
                        $imgs[] = $u;
                    } elseif ($v !== '' && mb_strlen($v) < 200 && !preg_match('#^https?://#i', $v)) {
                        $lines[] = $path . '@' . $k . ': ' . $v;
                    }
                }
            }
            $kids = [];
            foreach ($nss as $ns) {
                foreach ($e->children($ns) as $k => $c) {
                    $kids[] = [$k, $c];
                }
            }
            if (!$kids) {
                $raw = (string) $e;
                // HTML içindeki görseller (RSS content:encoded, açıklama): src / data-src / srcset ilk adres
                if (stripos($raw, '<img') !== false && preg_match_all('#<img[^>]+?(?:data-src|data-lazy-src|src)=["\']([^"\']+)#i', $raw, $m)) {
                    foreach ($m[1] as $u) {
                        if (($u = $isImg(html_entity_decode($u))) && !preg_match('#(logo|icon|avatar|emoji|-\d{2,3}x\d{2,3}\.)#i', $u)) {
                            $imgs[] = $u;
                        }
                    }
                }
                $v = trim(wp_strip_all_tags(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                if ($v === '') {
                    return;
                }
                if ($u = $isImg($v)) {
                    $imgs[] = $u;
                } elseif (!preg_match('#^https?://#i', $v)) {
                    $lines[] = $path . ': ' . mb_substr(preg_replace('/\s+/u', ' ', $v), 0, 2500);
                }
                return;
            }
            foreach ($kids as [$k, $c]) {
                $walk($c, $path === '' ? $k : $path . '.' . $k);
            }
        };
        $walk($node, '');
        $imgs = array_values(array_unique($imgs));
        $ext = '';
        foreach (['id', 'ref', 'reference', 'reference_no', 'ilan_no', 'ilanno', 'code', 'listing_id', 'property_id', 'ilanid', 'no', 'guid', 'link'] as $k) {
            foreach ([$node->{$k} ?? null, $node[$k] ?? null] as $v) {
                if ($v !== null && trim((string) $v) !== '') {
                    $ext = trim((string) $v);
                    break 2;
                }
            }
        }
        $text = implode("\n", $lines);
        if ($text === '') {
            continue;
        }
        $ext = $ext !== '' ? mb_substr($ext, 0, 80) : 'h' . substr(md5(($imgs[0] ?? '') . $text), 0, 16);
        $out[$ext] = [$ext, mb_substr($text, 0, 12000), array_slice($imgs, 0, 15), md5($text . implode('|', $imgs))];
    }
    return array_values($out);
}

/** Akışı okur, kuyruğu günceller. @return array|WP_Error durum */
function ec_xml_fetch(int $agent_id)
{
    $s = ec_xml_get($agent_id);
    if (!$s['on'] || !$s['url']) {
        return $s;
    }
    $res = wp_safe_remote_get($s['url'], ['timeout' => 30, 'redirection' => 3, 'limit_response_size' => 15 * MB_IN_BYTES, 'user-agent' => 'AdaCasa-XML/1.0 (+https://adacasa.com)']);
    $s['last_fetch'] = ec_now();
    if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) {
        $s['last_error'] = is_wp_error($res) ? $res->get_error_message() : 'Sunucu yanıtı: ' . wp_remote_retrieve_response_code($res);
        ec_xml_put($agent_id, $s);
        return new WP_Error('ec_xml_fetch', 'Akış okunamadı: ' . $s['last_error'], ['status' => 400]);
    }
    $items = ec_xml_parse((string) wp_remote_retrieve_body($res));
    if (is_wp_error($items)) {
        $s['last_error'] = $items->get_error_message();
        ec_xml_put($agent_id, $s);
        return new WP_Error('ec_xml_parse', $s['last_error'], ['status' => 400]);
    }
    $s['last_error'] = '';
    $s['found'] = count($items);
    $seen = [];
    $queue = [];
    foreach ($items as [$ext, $text, $imgs, $hash]) {
        $seen[$ext] = 1;
        $m = $s['map'][$ext] ?? null;
        $row = $m ? ec_listing_row((int) $m['lid']) : null;
        if (!$row) {
            if (!isset($s['failed'][$ext]) || $s['failed'][$ext]['h'] !== $hash) {
                $queue[$ext] = ['ext' => $ext, 'text' => $text, 'imgs' => $imgs, 'h' => $hash, 'new' => 1];
            }
        } elseif ($m['h'] !== $hash) {
            $queue[$ext] = ['ext' => $ext, 'text' => $text, 'imgs' => $imgs, 'h' => $hash, 'new' => 0];
        } elseif ($row['status'] === 'passive' && !empty($m['off'])) {
            // Akışa geri döndü: yeniden yayına
            $st = ec_listing_target_status(ec_agent($agent_id), 'published');
            if (!is_wp_error(ec_listing_update((int) $m['lid'], ['status' => $st]))) {
                unset($s['map'][$ext]['off']);
            }
        }
    }
    // Akıştan çıkanlar: yayındaysa pasif (silinmez)
    foreach ($s['map'] as $ext => $m) {
        if (isset($seen[$ext])) {
            continue;
        }
        $row = ec_listing_row((int) $m['lid']);
        if ($row && in_array($row['status'], ['published', 'pending'], true)) {
            ec_listing_update((int) $m['lid'], ['status' => 'passive']);
            $s['map'][$ext]['off'] = 1;
            $s['done_off']++;
        }
    }
    $s['queue'] = array_values($queue);
    ec_xml_put($agent_id, $s);
    return $s;
}

function ec_xml_download_photos(int $lid, array $urls): int
{
    if (!function_exists('download_url')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    $n = 0;
    foreach (array_slice($urls, 0, 15) as $u) {
        $tmp = download_url($u, 30);
        if (is_wp_error($tmp)) {
            continue;
        }
        if (!is_wp_error(ec_photo_add($lid, $tmp))) {
            $n++;
        }
        @unlink($tmp);
    }
    return $n;
}

/** Kuyruktan bir ilanı işler. @return string sonuç */
function ec_xml_process_one(int $agent_id): string
{
    $s = ec_xml_get($agent_id);
    $job = array_shift($s['queue']);
    if (!$job) {
        return 'bos';
    }
    ec_xml_put($agent_id, $s); // önce kuyruktan düş: hata olsa da sonsuz döngü olmasın
    $agent = ec_agent($agent_id);
    if (!$agent || $agent['status'] === 'suspended') {
        return 'uye-yok';
    }
    $ai = ec_ai_extract("Listing exported from the agency's own website feed (XML fields as path: value). Use only these facts.\n\n" . $job['text']);
    $s = ec_xml_get($agent_id);
    if (is_wp_error($ai)) {
        if (!empty($ai->get_error_data()['retry'])) {
            array_unshift($s['queue'], $job); // geçici API hatası: sonra yeniden dene
        } else {
            $s['failed'][$job['ext']] = ['h' => $job['h'], 'e' => $ai->get_error_message(), 't' => ec_now()];
        }
        ec_xml_put($agent_id, $s);
        return 'yz-hata';
    }
    $missing = (array) ($ai['missing'] ?? []);
    unset($ai['missing']);
    foreach (['rent_term' => 0, 'deposit_months' => -1, 'commission' => '', 'commission_amount' => 0, 'min_nights' => 0, 'zoning_ratio' => 0, 'floor_permit' => 0, 'fee_type' => '', 'fee_amount' => 0] as $k => $empty) {
        if (($ai[$k] ?? null) === $empty) {
            $ai[$k] = null;
        }
    }
    $m = $s['map'][$job['ext']] ?? null;
    if (!$job['new'] && $m && ec_listing_row((int) $m['lid'])) {
        $upd = $ai;
        unset($upd['status']);
        $r = ec_listing_update((int) $m['lid'], $upd);
        $s = ec_xml_get($agent_id);
        if (is_wp_error($r)) {
            $s['failed'][$job['ext']] = ['h' => $job['h'], 'e' => $r->get_error_message(), 't' => ec_now()];
        } else {
            $s['map'][$job['ext']]['h'] = $job['h'];
            $s['done_upd']++;
        }
        ec_xml_put($agent_id, $s);
        return is_wp_error($r) ? 'guncelleme-hata' : 'guncellendi';
    }
    $ai['status'] = 'draft';
    $lid = ec_listing_create($ai, $agent_id, 'xml');
    $s = ec_xml_get($agent_id);
    if (is_wp_error($lid)) {
        $s['failed'][$job['ext']] = ['h' => $job['h'], 'e' => $lid->get_error_message() . ' ' . wp_json_encode($lid->get_error_data()['fields'] ?? []), 't' => ec_now()];
        ec_xml_put($agent_id, $s);
        return 'olusturma-hata';
    }
    $s['map'][$job['ext']] = ['lid' => $lid, 'h' => $job['h']];
    ec_xml_put($agent_id, $s);
    ec_xml_download_photos($lid, $job['imgs']);
    // Eksik zorunlu bilgi yoksa yayına (ya da onaya); varsa taslak kalır, üye panelden tamamlar
    $st = ec_listing_target_status($agent, 'published');
    $r = ec_listing_update($lid, ['status' => $st]);
    $s = ec_xml_get($agent_id);
    if (is_wp_error($r)) {
        $s['failed'][$job['ext']] = ['h' => $job['h'], 'e' => 'Taslak kaldı: ' . implode(', ', array_keys($r->get_error_data()['fields'] ?? [])) . ($missing ? ' (' . implode(', ', $missing) . ')' : ''), 't' => ec_now(), 'lid' => $lid];
    }
    $s['done_new']++;
    ec_xml_put($agent_id, $s);
    return is_wp_error($r) ? 'taslak' : 'yeni';
}

/** Görev: her turda en çok 2 ilan (tüm üyeler arasında sırayla). Kuyruk biten üyeye özet bildirim. */
function ec_xml_tick(): void
{
    if (get_transient('ec_xml_kilit')) {
        return;
    }
    set_transient('ec_xml_kilit', 1, 4 * MINUTE_IN_SECONDS);
    $budget = 2;
    foreach (array_map('intval', (array) get_option('ec_xml_agents', [])) as $aid) {
        while ($budget > 0 && ec_xml_get($aid)['queue']) {
            ec_xml_process_one($aid);
            $budget--;
            $s = ec_xml_get($aid);
            if (!$s['queue'] && ($s['done_new'] || $s['done_upd'] || $s['done_off'])) {
                ec_xml_notify($aid, $s);
                $s['done_new'] = $s['done_upd'] = $s['done_off'] = 0;
                ec_xml_put($aid, $s);
            }
        }
        if ($budget <= 0) {
            break;
        }
    }
    delete_transient('ec_xml_kilit');
}

function ec_xml_notify(int $aid, array $s): void
{
    $a = ec_agent($aid);
    if (!$a) {
        return;
    }
    $drafts = count(array_filter($s['failed'], fn($f) => !empty($f['lid'])));
    $msg = "📥 XML aktarımı tamamlandı\nYeni: {$s['done_new']} · Güncellenen: {$s['done_upd']} · Akıştan çıktığı için pasif: {$s['done_off']}"
        . ($drafts ? "\nEksik bilgi nedeniyle taslakta: $drafts (Panelim → İlanlarım)" : '');
    if (!empty($a['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
        ec_tg_send($a['telegram_chat_id'], $msg);
    }
    if (function_exists('ec_notify_admin')) {
        ec_notify_admin('📥 XML (' . $a['name'] . '): ' . str_replace("\n", ' · ', $msg), '', false);
    }
}

add_action('ec_crm_tick', 'ec_xml_tick', 20);
add_action('ec_daily', function () {
    foreach (array_map('intval', (array) get_option('ec_xml_agents', [])) as $aid) {
        ec_xml_fetch($aid);
    }
});

add_action('rest_api_init', function () {
    register_rest_route(EC_NS, '/me/xml', [
        [
            'methods' => 'GET',
            'permission_callback' => 'ec_rest_require_agent',
            'callback' => function (WP_REST_Request $r) {
                $a = ec_rest_agent($r);
                return $a ? ec_xml_public(ec_xml_get((int) $a['id'])) : new WP_Error('ec_no_agent', 'Üye hesabı gerekli', ['status' => 400]);
            },
        ],
        [
            'methods' => 'POST',
            'permission_callback' => 'ec_rest_require_agent',
            'callback' => function (WP_REST_Request $r) {
                $a = ec_rest_agent($r);
                if (!$a) {
                    return new WP_Error('ec_no_agent', 'Üye hesabı gerekli', ['status' => 400]);
                }
                if ($r['action'] === 'check') {
                    if (get_transient('ec_xml_chk_' . $a['id'])) {
                        return new WP_Error('ec_xml_wait', 'Lütfen birkaç dakika sonra tekrar deneyin', ['status' => 429]);
                    }
                    set_transient('ec_xml_chk_' . $a['id'], 1, 3 * MINUTE_IN_SECONDS);
                    $s = ec_xml_fetch((int) $a['id']);
                } else {
                    $s = ec_xml_save((int) $a['id'], (string) $r['url'], !empty($r['consent']));
                }
                return is_wp_error($s) ? $s : ec_xml_public($s);
            },
        ],
    ]);
});

function ec_xml_public(array $s): array
{
    return ['url' => $s['url'], 'on' => (bool) $s['on'], 'last_fetch' => $s['last_fetch'], 'last_error' => $s['last_error'],
        'found' => (int) $s['found'], 'imported' => count($s['map']), 'queue' => count($s['queue']),
        'failed' => array_values(array_map(fn($k, $f) => ['ref' => $k, 'error' => $f['e'], 'listing' => $f['lid'] ?? null], array_keys($s['failed']), $s['failed']))];
}
