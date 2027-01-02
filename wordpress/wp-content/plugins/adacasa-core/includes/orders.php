<?php
/**
 * Paket satın alma ve ödeme (1.1).
 *
 * Yöntemler:
 *   bank  Havale / EFT: üye siparişi açar, IBAN + sipariş kodu görür, dekont yükler; yönetici onaylayınca paket tanımlanır.
 *   card  Kartla ödeme: KKTC bankalarının NestPay / Cardplus (Payten) sanal POS'u, "3D Pay Hosting" modeli, hash ver3 (SHA-512).
 *         Kart bilgisi bu siteye hiç gelmez; üye bankanın 3D Secure sayfasında öder. Banka sonucu imzalı döndürür,
 *         imza ve onay kodu doğrulanınca paket kendiliğinden tanımlanır.
 *
 * Ayarlar: ec_payment = [bank_name, holder, iban, bank_note, pos_on, pos_client, pos_key(şifreli), pos_url, pos_test]
 * Havale: tutar sipariş anında güncel kurla TL'ye çevrilip siparişe sabitlenir (amount_try, fx_rate);
 *         üye EFT açıklamasına yalnızca sıra numaralı sipariş kodunu (AdaCasa01, AdaCasa02 …) yazar.
 * Sipariş durumu: pending (yeni) → review (dekont yüklendi) → paid (ödendi, paket verildi) | cancelled | failed
 *
 * REST:
 *   GET  /api/v1/me/orders                     üyenin siparişleri + satın alınabilir paketler + ödeme yöntemleri
 *   POST /api/v1/me/orders {package_id, method} sipariş açar; card ise banka formunun alanlarını döner
 *   POST /api/v1/me/orders/{id}/receipt        dekont (jpg/png/pdf)
 *   POST /api/v1/pay/nestpay                   bankanın dönüş adresi (okUrl / failUrl)
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_CUR_ISO = ['TRY' => '949', 'USD' => '840', 'EUR' => '978', 'GBP' => '826'];

function ec_payment_settings(): array
{
    return array_merge(['bank_name' => '', 'holder' => '', 'iban' => '', 'bank_note' => '', 'pos_on' => 0, 'pos_client' => '', 'pos_key' => '', 'pos_url' => '', 'pos_test' => 1],
        (array) get_option('ec_payment', []));
}

function ec_payment_methods(): array
{
    $s = ec_payment_settings();
    $m = [];
    if ($s['iban']) {
        $m[] = 'bank';
    }
    if ($s['pos_on'] && $s['pos_client'] && $s['pos_key'] && $s['pos_url']) {
        $m[] = 'card';
    }
    return $m;
}

/** Sıra numaralı, yazması kolay sipariş kodu: AdaCasa01, AdaCasa02, … (99'dan sonra AdaCasa100) */
function ec_order_new_ref(): string
{
    global $wpdb;
    $t = ec_table('orders');
    $max = (int) $wpdb->get_var("SELECT MAX(CAST(SUBSTRING(ref, 8) AS UNSIGNED)) FROM $t WHERE ref REGEXP '^AdaCasa[0-9]+$'");
    $n = max($max, (int) get_option('ec_order_seq', 0)) + 1;
    for ($i = 0; $i < 50; $i++, $n++) {
        $ref = 'AdaCasa' . str_pad((string) $n, 2, '0', STR_PAD_LEFT);
        if (!$wpdb->get_var($wpdb->prepare("SELECT id FROM $t WHERE ref = %s", $ref))) {
            update_option('ec_order_seq', $n, false);
            return $ref;
        }
    }
    return 'AdaCasa' . gmdate('ymdHis');
}

/** Açıklamaya yazılan metinden sipariş kodunu bulur: "adacasa 7", "ADACASA07", "AdaCasa-07" → AdaCasa07 */
function ec_order_ref_normalize(string $q): string
{
    if (preg_match('/ada\s*-?\s*casa\s*[-#:]?\s*0*(\d+)/i', $q, $m)) {
        return 'AdaCasa' . str_pad($m[1], 2, '0', STR_PAD_LEFT);
    }
    return '';
}

/** Güncel kurla TL karşılığı (yukarı yuvarlanmış tam TL). @return array [tl, kur (1 birim = ? TL)] */
function ec_try_equiv(float $amount, string $cur = 'GBP'): array
{
    $r = ec_rates();
    $try = (float) ($r['TRY'] ?? 0);
    $base = $cur === 'GBP' ? 1.0 : (float) ($r[$cur] ?? 0);
    if ($try <= 0 || $base <= 0 || $cur === 'TRY') {
        return [$cur === 'TRY' ? $amount : 0.0, $cur === 'TRY' ? 1.0 : 0.0];
    }
    $rate = $try / $base;
    return [(float) ceil(round($amount * $rate, 2)), round($rate, 4)];
}

function ec_tl_money(float $v): string
{
    return number_format($v, 0, ',', '.') . ' TL';
}

function ec_order_row(int $id): ?array
{
    global $wpdb;
    return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('orders') . ' WHERE id = %d', $id), ARRAY_A) ?: null;
}

function ec_order_by_ref(string $ref): ?array
{
    global $wpdb;
    return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('orders') . ' WHERE ref = %s', $ref), ARRAY_A) ?: null;
}

/** @return array|WP_Error */
function ec_order_create(array $agent, int $package_id, string $method, bool $use_points = false)
{
    global $wpdb;
    $pkg = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('packages') . ' WHERE id = %d AND active = 1', $package_id), ARRAY_A);
    if (!$pkg || $pkg['amount'] === null || (float) $pkg['amount'] <= 0) {
        return new WP_Error('ec_invalid', 'Bu paket online satın alınamıyor.', ['status' => 400]);
    }
    // 1.39: Tek İlan yalnız ev sahiplerine (emlakçılar Basic / Standart / Premium alır)
    if (function_exists('ec_package_code') && ec_package_code((int) $package_id) === 'tek' && ($agent['kind'] ?? '') !== 'sahibi') {
        return new WP_Error('ec_invalid', 'Tek İlan paketi yalnız mülk sahipleri içindir; emlakçılar Basic, Standart ya da Premium paket alabilir.', ['status' => 400]);
    }
    // 1.40: Basic'ten geçene Standart/Premium ilk ay indirimi
    $upg = function_exists('ec_upgrade_applies') && ec_upgrade_applies($agent, $package_id);
    if ($upg) {
        $pkg['amount'] = ec_upgrade_price((float) $pkg['amount']);
    }
    // 1.33: puanla ödeme (vitrin tamamen, paket kısmen)
    $pts = 0;
    $ptsGbp = 0.0;
    $cur = $pkg['currency'] ?: 'EUR';
    $amount = (float) $pkg['amount'];
    if (($use_points || $method === 'points') && function_exists('ec_points_quote')) {
        if (!ec_points_can_spend($agent)) {
            return new WP_Error('ec_points', 'Puanlarınız ofisinizin hesabında toplanıyor; puanı ofis hesabı kullanır.', ['status' => 400]);
        }
        [$pts, $ptsGbp, $full] = ec_points_quote($agent, $pkg);
        if ($method === 'points' && !$full) {
            return new WP_Error('ec_points', 'Puanınız bu ürün için yetmiyor.', ['status' => 400]);
        }
        if ($pts > 0) {
            $amount = $full ? 0.0 : max(0.0, round($amount - ($cur === 'GBP' ? $ptsGbp : $ptsGbp * ((ec_rates()[$cur] ?? 1) ?: 1)), 2));
            if ($amount < 0.01) {
                $method = 'points';
                $amount = 0.0;
            }
        }
    }
    if ($method !== 'points' && !in_array($method, ec_payment_methods(), true)) {
        return new WP_Error('ec_invalid', 'Bu ödeme yöntemi şu an kullanılamıyor.', ['status' => 400]);
    }
    $ref = ec_order_new_ref();
    $row = [
        'agent_id' => (int) $agent['id'], 'package_id' => $package_id, 'amount' => $amount, 'currency' => $cur,
        'method' => $method, 'status' => 'pending', 'ref' => $ref, 'created_at' => ec_now(),
        'points' => $pts, 'points_value' => $pts ? $ptsGbp : null,
    ];
    if ($upg) {
        $row['note'] = 'Basic geçiş: ilk ay %' . EC_UPGRADE_PCT . ' indirim';
    }
    if ($pts > 0) {
        $wpdb->insert(ec_table('orders'), $row);
        $oid = (int) $wpdb->insert_id;
        if (!$oid || !ec_points_spend((int) $agent['id'], $pts, $oid, 'Sipariş ' . $ref . ' — ' . $pkg['name'])) {
            $oid && $wpdb->delete(ec_table('orders'), ['id' => $oid]);
            return new WP_Error('ec_points', 'Puan düşülemedi, lütfen tekrar deneyin.', ['status' => 409]);
        }
        if ($method === 'points') {
            $o = ec_order_row($oid);
            ec_order_mark_paid($o, '', $pts . ' puan');
            return ec_order_row($oid);
        }
        $wpdb->delete(ec_table('orders'), ['id' => $oid]); // aşağıda havale bilgisiyle yeniden yazılır (aynı kod)
        $row['id'] = $oid;
    }
    if ($method === 'bank') {
        [$tl, $rate] = ec_try_equiv($amount, $cur);
        if ($tl > 0) {
            $row['amount_try'] = $tl;
            $row['fx_rate'] = $rate;
        }
    }
    $wpdb->insert(ec_table('orders'), $row);
    $o = ec_order_row((int) $wpdb->insert_id);
    if ($method === 'bank') {
        $tlTxt = !empty($o['amount_try']) ? ' = ' . ec_tl_money((float) $o['amount_try']) : '';
        ec_notify_admin(sprintf("🧾 Yeni havale siparişi %s: %s — %s (%s %s%s%s)\nEFT açıklamasında bu kodu arayın: %s", $ref, $agent['name'], $pkg['name'], number_format((float) $o['amount'], 2, ',', '.'), $o['currency'], $tlTxt, $pts ? ' + ' . $pts . ' puan' : '', $ref), admin_url('admin.php?page=ec-packages&ara=' . $ref . '#siparisler'), true);
        $b = ec_bank_info();
        ec_notify_member($agent, 'Havale bilgileri — sipariş ' . $ref,
            "Merhaba,\n\n" . $pkg['name'] . " için siparişiniz açıldı.\n\n"
            . 'Gönderilecek tutar: ' . ($tlTxt ? ec_tl_money((float) $o['amount_try']) . ' (' . number_format((float) $o['amount'], 2, ',', '.') . ' ' . $cur . ', kur ' . number_format((float) $o['fx_rate'], 4, ',', '.') . ')' : number_format((float) $o['amount'], 2, ',', '.') . ' ' . $cur) . "\n"
            . ($b['bank'] ? 'Banka: ' . $b['bank'] . "\n" : '') . 'Alıcı: ' . $b['holder'] . "\nIBAN: " . $b['iban'] . "\n\n"
            . "EFT / havale AÇIKLAMASINA yalnızca şu kodu yazın: " . $ref . "\n\n"
            . "Ödemeden sonra Panelim → Paketim → Siparişlerim bölümünden dekontu yükleyebilirsiniz. Ödeme hesabımıza geçince paketiniz tanımlanır.\n\n"
            . add_query_arg('bolum', 'paket', ec_url_section('panel', ec_member_lang((int) ($agent['wp_user_id'] ?? 0)))), false); // banka bilgisi telefon ekranına düşmesin
    }
    return $o;
}

/** Siparişi ödenmiş yapar ve paketi tanımlar (tek sefer) */
function ec_order_mark_paid(array $o, string $bankRef = '', string $note = ''): void
{
    global $wpdb;
    if ($o['status'] === 'paid') {
        return;
    }
    $sub = ec_subscription_grant((int) $o['agent_id'], ['package_id' => (int) $o['package_id'], 'note' => 'Sipariş ' . $o['ref']]);
    $wpdb->update(ec_table('orders'), [
        'status' => 'paid', 'paid_at' => ec_now(), 'bank_ref' => $bankRef ?: $o['bank_ref'], 'note' => $note ?: $o['note'],
        'subscription_id' => is_wp_error($sub) ? null : (int) $sub,
    ], ['id' => $o['id']]);
    $a = ec_agent((int) $o['agent_id']);
    ec_notify_admin(sprintf("✅ Ödeme alındı %s: %s — %s %s (%s)", $o['ref'], $a['name'] ?? '?', number_format((float) $o['amount'], 2, ',', '.'), $o['currency'], ['card' => 'kart', 'bank' => 'havale', 'points' => 'puan'][$o['method']] ?? $o['method']) . (!empty($o['points']) && $o['method'] !== 'points' ? ' + ' . (int) $o['points'] . ' puan' : ''), admin_url('admin.php?page=ec-packages#siparisler'), true);
}

/* ---------------- NestPay / Cardplus 3D Pay Hosting (hash ver3) ---------------- */

function ec_nestpay_hash(array $params, string $storeKey): string
{
    foreach (array_keys($params) as $k) {
        if (in_array(strtolower((string) $k), ['hash', 'encoding'], true)) {
            unset($params[$k]);
        }
    }
    $keys = array_keys($params);
    natcasesort($keys);
    $esc = fn($v) => str_replace(['\\', '|'], ['\\\\', '\\|'], (string) $v);
    $plain = '';
    foreach ($keys as $k) {
        $plain .= $esc($params[$k]) . '|';
    }
    $plain .= $esc($storeKey);
    return base64_encode(hash('sha512', $plain, true));
}

/** Banka ödeme sayfasına gidecek form: ['action' => url, 'fields' => [...]] */
function ec_nestpay_form(array $o, string $lang): array
{
    $s = ec_payment_settings();
    $ret = home_url('/api/v1/pay/nestpay');
    $f = [
        'clientid' => $s['pos_client'],
        'storetype' => '3d_pay_hosting',
        'hashAlgorithm' => 'ver3',
        'TranType' => 'Auth',
        'amount' => number_format((float) $o['amount'], 2, '.', ''),
        'currency' => EC_CUR_ISO[$o['currency']] ?? '978',
        'oid' => $o['ref'],
        'okUrl' => $ret,
        'failUrl' => $ret,
        'callbackUrl' => $ret,
        'lang' => $lang === 'tr' ? 'tr' : 'en',
        'rnd' => wp_generate_password(20, false, false),
        'Instalment' => '',
        'refreshtime' => '5',
    ];
    $f['hash'] = ec_nestpay_hash($f, ec_decrypt($s['pos_key']));
    $f['encoding'] = 'utf-8';
    return ['action' => $s['pos_url'], 'fields' => $f];
}

/** Bankanın dönüşünü doğrular. @return array [ok(bool), order|null, mesaj] */
function ec_nestpay_verify(array $post): array
{
    $s = ec_payment_settings();
    $o = ec_order_by_ref((string) ($post['oid'] ?? ''));
    if (!$o) {
        return [false, null, 'Sipariş bulunamadı'];
    }
    $given = (string) ($post['HASH'] ?? $post['hash'] ?? '');
    if (!$given || !hash_equals(ec_nestpay_hash($post, ec_decrypt($s['pos_key'])), $given)) {
        return [false, $o, 'Banka yanıtının imzası doğrulanamadı'];
    }
    $md = (string) ($post['mdStatus'] ?? '');
    $okAuth = in_array($md, ['1', '2', '3', '4'], true);
    $approved = ($post['Response'] ?? '') === 'Approved' && ($post['ProcReturnCode'] ?? '') === '00';
    $amountOk = abs((float) ($post['amount'] ?? 0) - (float) $o['amount']) < 0.01;
    if ($okAuth && $approved && $amountOk) {
        return [true, $o, ''];
    }
    return [false, $o, (string) ($post['ErrMsg'] ?? $post['mdErrorMsg'] ?? 'Ödeme onaylanmadı')];
}

/* ---------------- Dekont (özel klasör) ---------------- */

function ec_receipt_dir(): string
{
    $up = wp_upload_dir();
    $dir = $up['basedir'] . '/ec-ozel';
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
        @file_put_contents($dir . '/index.php', "<?php // sessizlik\n");
        @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    return $dir;
}

/* ---------------- REST ---------------- */

function ec_orders_for(int $agent_id): array
{
    global $wpdb;
    return array_map(fn($o) => [
        'id' => (int) $o['id'], 'ref' => $o['ref'], 'package' => $o['pkg_name'], 'amount' => (float) $o['amount'], 'currency' => $o['currency'],
        'method' => $o['method'], 'status' => $o['status'], 'receipt' => (bool) $o['receipt_path'], 'created_at' => $o['created_at'],
        'amount_try' => $o['amount_try'] !== null ? (float) $o['amount_try'] : null, 'fx_rate' => $o['fx_rate'] !== null ? (float) $o['fx_rate'] : null,
        'points' => (int) ($o['points'] ?? 0),
    ], $wpdb->get_results($wpdb->prepare(
        'SELECT o.*, p.name pkg_name FROM ' . ec_table('orders') . ' o LEFT JOIN ' . ec_table('packages') . ' p ON p.id = o.package_id WHERE o.agent_id = %d ORDER BY o.id DESC LIMIT 30',
        $agent_id
    ), ARRAY_A) ?: []);
}

function ec_bank_info(): array
{
    $s = ec_payment_settings();
    return ['bank' => $s['bank_name'], 'holder' => $s['holder'], 'iban' => $s['iban'], 'note' => $s['bank_note']];
}

add_action('rest_api_init', function () {
    register_rest_route(EC_NS, '/me/orders', [
        [
            'methods' => 'GET',
            'permission_callback' => 'ec_rest_require_agent',
            'callback' => function (WP_REST_Request $r) {
                $a = ec_rest_agent($r);
                return ['orders' => $a ? ec_orders_for((int) $a['id']) : [], 'methods' => ec_payment_methods(), 'bank' => ec_bank_info()];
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
                $o = ec_order_create($a, (int) $r->get_param('package_id'), sanitize_key((string) $r->get_param('method')), (bool) $r->get_param('use_points'));
                if (is_wp_error($o)) {
                    return $o;
                }
                $out = ['id' => (int) $o['id'], 'ref' => $o['ref'], 'amount' => (float) $o['amount'], 'currency' => $o['currency'], 'method' => $o['method'],
                    'amount_try' => $o['amount_try'] !== null ? (float) $o['amount_try'] : null, 'fx_rate' => $o['fx_rate'] !== null ? (float) $o['fx_rate'] : null,
                    'points' => (int) $o['points'], 'status' => $o['status']];
                if ($o['method'] === 'points') {
                    return $out;
                }
                if ($o['method'] === 'card') {
                    $out['pay'] = ec_nestpay_form($o, ec_rest_lang($r));
                } else {
                    $out['bank'] = ec_bank_info();
                }
                return $out;
            },
        ],
    ]);

    register_rest_route(EC_NS, '/me/orders/(?P<id>\d+)/receipt', [
        'methods' => 'POST',
        'permission_callback' => 'ec_rest_require_agent',
        'callback' => function (WP_REST_Request $r) {
            global $wpdb;
            $a = ec_rest_agent($r);
            $o = ec_order_row((int) $r['id']);
            if (!$a || !$o || (int) $o['agent_id'] !== (int) $a['id'] || !in_array($o['status'], ['pending', 'review'], true)) {
                return new WP_Error('ec_not_found', 'Sipariş bulunamadı', ['status' => 404]);
            }
            $f = $r->get_file_params()['receipt'] ?? null;
            if (!$f || is_array($f['tmp_name']) || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
                return new WP_Error('ec_no_file', 'Dekont yüklenemedi', ['status' => 400]);
            }
            $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true) || $f['size'] > 10 * MB_IN_BYTES) {
                return new WP_Error('ec_bad_type', 'Dekont JPG, PNG ya da PDF olmalı (en çok 10 MB).', ['status' => 400]);
            }
            $name = 'dekont-' . $o['ref'] . '-' . strtolower(wp_generate_password(16, false, false)) . '.' . $ext;
            if (!@move_uploaded_file($f['tmp_name'], ec_receipt_dir() . '/' . $name)) {
                return new WP_Error('ec_io', 'Dekont kaydedilemedi', ['status' => 500]);
            }
            $wpdb->update(ec_table('orders'), ['receipt_path' => $name, 'status' => 'review'], ['id' => $o['id']]);
            ec_notify_admin("🧾 Dekont yüklendi {$o['ref']}: {$a['name']} — onay bekliyor", admin_url('admin.php?page=ec-packages#siparisler'), true);
            return ['ok' => true, 'status' => 'review'];
        },
    ]);

    // Bankanın dönüşü (okUrl/failUrl/callbackUrl): tarayıcı POST eder; doğrulanınca panele yönlendirir
    register_rest_route(EC_NS, '/pay/nestpay', [
        'methods' => ['POST', 'GET'],
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $r) {
            global $wpdb;
            $post = $r->get_body_params() ?: $r->get_params();
            [$ok, $o, $msg] = ec_nestpay_verify((array) $post);
            if ($o && $ok) {
                ec_order_mark_paid($o, (string) ($post['AuthCode'] ?? $post['TransId'] ?? ''), 'Kart: ' . substr((string) ($post['MaskedPan'] ?? ''), -4));
            } elseif ($o && $o['status'] === 'pending') {
                $wpdb->update(ec_table('orders'), ['status' => 'failed', 'note' => mb_substr($msg, 0, 250)], ['id' => $o['id']]);
                do_action('ec_order_status_changed', (int) $o['id'], 'failed');
            }
            $a = $o ? ec_agent((int) $o['agent_id']) : null;
            $lang = $a ? ec_member_lang((int) $a['wp_user_id']) : 'tr';
            $to = add_query_arg(['bolum' => 'paket', 'odeme' => $ok ? 'ok' : 'hata', 'sip' => $o['ref'] ?? ''], ec_url_section('panel', $lang));
            if (!$ok && $msg) {
                $to = add_query_arg('mesaj', rawurlencode(mb_substr($msg, 0, 120)), $to);
            }
            // Bankanın sunucudan sunucuya çağrısına düz yanıt, tarayıcıya yönlendirme
            if (($post['callbackCall'] ?? '') === 'true') {
                return new WP_REST_Response($ok ? 'Approved' : 'Declined', 200);
            }
            $res = new WP_REST_Response(null, 303);
            $res->header('Location', $to);
            return $res;
        },
    ]);
});

/* ---------------- Yönetici: siparişler ve ödeme ayarları (Paketler sayfasında) ---------------- */

function ec_admin_orders_html(): string
{
    global $wpdb;
    $ara = trim(sanitize_text_field(wp_unslash($_GET['ara'] ?? '')));
    $kod = ec_order_ref_normalize($ara);
    $where = $ara === '' ? '' : ($kod ? $wpdb->prepare(' WHERE o.ref = %s', $kod)
        : $wpdb->prepare(' WHERE o.ref LIKE %s OR a.name LIKE %s', '%' . $wpdb->esc_like($ara) . '%', '%' . $wpdb->esc_like($ara) . '%'));
    $rows = $wpdb->get_results('SELECT o.*, a.name agent_name, p.name pkg_name FROM ' . ec_table('orders') . ' o LEFT JOIN ' . ec_table('agents') . ' a ON a.id = o.agent_id LEFT JOIN '
        . ec_table('packages') . ' p ON p.id = o.package_id' . $where . ' ORDER BY (o.status = \'review\') DESC, o.id DESC LIMIT 100', ARRAY_A) ?: [];
    $lbl = ['pending' => 'Ödeme bekleniyor', 'review' => '🧾 Dekont geldi — onay bekliyor', 'paid' => '✅ Ödendi', 'cancelled' => 'İptal', 'failed' => '✗ Başarısız'];
    $h = '<h2 id="siparisler">Siparişler</h2>'
        . '<form method="get" style="margin:0 0 10px"><input type="hidden" name="page" value="ec-packages"><input name="ara" value="' . esc_attr($ara) . '" placeholder="EFT açıklamasındaki kod ya da üye adı" class="regular-text"> <button class="button">Bul</button>'
        . ($ara !== '' ? ' <a class="button-link" href="' . esc_url(admin_url('admin.php?page=ec-packages#siparisler')) . '">Tümünü göster</a>' : '') . '</form>'
        . '<p class="description">Havale gelince Enpara’daki açıklamada yazan kodu (ör. AdaCasa07; “adacasa 7” gibi yazılmışsa da bulunur) buraya yazın; sipariş bulunur, tutarı karşılaştırıp “Ödendi — paketi ver”e basın.</p><table class="widefat striped"><thead><tr><th>Kod</th><th>Üye</th><th>Paket</th><th>Tutar</th><th>Yöntem</th><th>Durum</th><th>Tarih</th><th></th></tr></thead><tbody>';
    if (!$rows) {
        $h .= '<tr><td colspan="8">Henüz sipariş yok.</td></tr>';
    }
    foreach ($rows as $o) {
        $acts = [];
        if (in_array($o['status'], ['pending', 'review', 'failed'], true)) {
            $acts[] = ec_admin_form('ec_order_paid', '<input type="hidden" name="id" value="' . (int) $o['id'] . '">', 'Ödendi — paketi ver', 'button button-primary');
            $acts[] = ec_admin_form('ec_order_cancel', '<input type="hidden" name="id" value="' . (int) $o['id'] . '">', 'İptal', 'button');
        }
        if ($o['receipt_path']) {
            $acts[] = '<a class="button" target="_blank" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=ec_receipt&id=' . (int) $o['id']), 'ec_receipt_' . $o['id'])) . '">Dekontu aç</a>';
        }
        $h .= '<tr><td><code>' . esc_html($o['ref']) . '</code></td><td>' . esc_html((string) $o['agent_name']) . '</td><td>' . esc_html((string) $o['pkg_name']) . '</td><td>'
            . esc_html(number_format((float) $o['amount'], 2, ',', '.') . ' ' . $o['currency']) . ($o['amount_try'] !== null ? '<br><b>' . esc_html(ec_tl_money((float) $o['amount_try'])) . '</b><br><small>kur ' . esc_html(number_format((float) $o['fx_rate'], 4, ',', '.')) . '</small>' : '') . '</td><td>' . (['card' => 'Kart', 'bank' => 'Havale/EFT', 'points' => '⭐ Puan'][$o['method']] ?? $o['method']) . (!empty($o['points']) && $o['method'] !== 'points' ? '<br><small>+ ' . (int) $o['points'] . ' puan</small>' : '') . '</td><td>'
            . esc_html($lbl[$o['status']] ?? $o['status']) . ($o['note'] ? '<br><small>' . esc_html($o['note']) . '</small>' : '') . '</td><td>' . esc_html(get_date_from_gmt($o['created_at'], 'd.m.Y H:i')) . '</td><td>' . implode(' ', $acts) . '</td></tr>';
    }
    $h .= '</tbody></table>';

    $s = ec_payment_settings();
    $h .= '<h2>Ödeme ayarları</h2>' . ec_admin_form('ec_payment_save',
        '<table class="form-table">'
        . '<tr><th colspan="2"><h3 style="margin:0">Havale / EFT</h3></th></tr>'
        . '<tr><th>Banka</th><td><input name="bank_name" class="regular-text" value="' . esc_attr($s['bank_name']) . '" placeholder="ör. Near East Bank"></td></tr>'
        . '<tr><th>Hesap sahibi</th><td><input name="holder" class="regular-text" value="' . esc_attr($s['holder']) . '"></td></tr>'
        . '<tr><th>IBAN</th><td><input name="iban" class="regular-text" value="' . esc_attr($s['iban']) . '" placeholder="TR.. ya da KKTC hesap no"><p class="description">Doluysa üyeler Panelim → Paketim’den havaleyle paket satın alabilir.</p></td></tr>'
        . '<tr><th>Not</th><td><input name="bank_note" class="large-text" value="' . esc_attr($s['bank_note']) . '" placeholder="ör. Açıklamaya sipariş kodunu yazın. EUR hesabı."></td></tr>'
        . '<tr><th colspan="2"><h3 style="margin:0">Kartla ödeme — sanal POS (NestPay / Cardplus, 3D Pay Hosting)</h3><p class="description" style="font-weight:normal">KKTC bankalarının (ör. Near East Bank, Creditwest, Koopbank) sanal POS’u. Bankadan: mağaza numarası (Client ID), mağaza anahtarı (Store Key) ve 3D ödeme adresi (ör. https://…/fim/est3Dgate). Bankaya dönüş adresi olarak <code>' . esc_html(home_url('/api/v1/pay/nestpay')) . '</code> verin.</p></th></tr>'
        . '<tr><th>Kartla ödeme</th><td><label><input type="checkbox" name="pos_on" value="1"' . checked((int) $s['pos_on'], 1, false) . '> Açık</label></td></tr>'
        . '<tr><th>Client ID</th><td><input name="pos_client" class="regular-text" value="' . esc_attr($s['pos_client']) . '"></td></tr>'
        . '<tr><th>Store Key</th><td><input name="pos_key" type="password" class="regular-text" autocomplete="new-password" placeholder="' . ($s['pos_key'] ? '•••••••• (kayıtlı)' : '') . '"></td></tr>'
        . '<tr><th>3D ödeme adresi</th><td><input name="pos_url" class="large-text" value="' . esc_attr($s['pos_url']) . '" placeholder="https://…/fim/est3Dgate"></td></tr>'
        . '</table>');
    return $h;
}

add_action('admin_post_ec_payment_save', function () {
    $p = ec_admin_check('ec_payment_save');
    $s = ec_payment_settings();
    $url = esc_url_raw(trim((string) ($p['pos_url'] ?? '')), ['https']);
    update_option('ec_payment', [
        'bank_name' => sanitize_text_field($p['bank_name'] ?? ''), 'holder' => sanitize_text_field($p['holder'] ?? ''),
        'iban' => strtoupper(preg_replace('/[^A-Za-z0-9 ]/', '', (string) ($p['iban'] ?? ''))), 'bank_note' => sanitize_text_field($p['bank_note'] ?? ''),
        'pos_on' => !empty($p['pos_on']) ? 1 : 0, 'pos_client' => sanitize_text_field($p['pos_client'] ?? ''),
        'pos_key' => trim((string) ($p['pos_key'] ?? '')) !== '' ? ec_encrypt(trim((string) $p['pos_key'])) : $s['pos_key'],
        'pos_url' => $url, 'pos_test' => 0,
    ]);
    ec_admin_back('ec-packages', 'Ödeme ayarları kaydedildi.');
});

add_action('admin_post_ec_order_paid', function () {
    $p = ec_admin_check('ec_order_paid');
    $o = ec_order_row((int) $p['id']);
    if ($o) {
        ec_order_mark_paid($o, '', 'Yönetici onayı');
    }
    ec_admin_back('ec-packages', 'Sipariş ödendi olarak işaretlendi; paket üyeye tanımlandı.');
});

add_action('admin_post_ec_order_cancel', function () {
    global $wpdb;
    $p = ec_admin_check('ec_order_cancel');
    $wpdb->update(ec_table('orders'), ['status' => 'cancelled'], ['id' => (int) $p['id']]);
    do_action('ec_order_status_changed', (int) $p['id'], 'cancelled');
    ec_admin_back('ec-packages', 'Sipariş iptal edildi.');
});

add_action('admin_post_ec_receipt', function () {
    $id = (int) ($_GET['id'] ?? 0);
    if (!current_user_can('manage_options') || !wp_verify_nonce($_GET['_wpnonce'] ?? '', 'ec_receipt_' . $id)) {
        wp_die('Yetkisiz');
    }
    $o = ec_order_row($id);
    $file = $o && $o['receipt_path'] ? ec_receipt_dir() . '/' . basename($o['receipt_path']) : '';
    if (!$file || !is_file($file)) {
        wp_die('Dekont bulunamadı');
    }
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    header('Content-Type: ' . (['pdf' => 'application/pdf', 'png' => 'image/png', 'webp' => 'image/webp'][$ext] ?? 'image/jpeg'));
    header('Content-Disposition: inline; filename="' . basename($file) . '"');
    header('X-Robots-Tag: noindex');
    readfile($file);
    exit;
});
