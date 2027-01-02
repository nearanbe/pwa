<?php
/**
 * WP-CLI komutları:
 *   wp emlak seed      Demo veriyi ekler (kurgusal ilan, danışman, proje, blog, endeks geçmişi)
 *   wp emlak unseed    Demo veriyi siler
 *   wp emlak key <no>  Danışman için yeni API anahtarı üretir
 *   wp emlak rates     Döviz kurlarını şimdi günceller
 *   wp emlak index     Bu ayın fiyat endeksini şimdi hesaplar
 */

if (!defined('ABSPATH')) {
    exit;
}

class EC_CLI
{
    /** Demo verisi ekler. */
    public function seed(): void
    {
        $r = ec_demo_seed();
        is_wp_error($r) ? WP_CLI::error($r->get_error_message()) : WP_CLI::success($r);
    }

    /** Demo verisini siler. */
    public function unseed(): void
    {
        WP_CLI::success(ec_demo_unseed());
    }

    /**
     * Danışman için yeni API anahtarı üretir.
     * ## OPTIONS
     * <agent_id>
     * : Danışman numarası
     */
    public function key(array $args): void
    {
        $a = ec_agent((int) $args[0]);
        if (!$a) {
            WP_CLI::error('Danışman bulunamadı');
        }
        WP_CLI::line(ec_agent_issue_key((int) $a['id']));
    }

    /** Döviz kurlarını şimdi günceller. */
    public function rates(): void
    {
        $r = ec_rates_update();
        is_wp_error($r) ? WP_CLI::error($r->get_error_message()) : WP_CLI::success(wp_json_encode($r));
    }

    /** Bu ayın fiyat endeksini hesaplar. */
    public function index(): void
    {
        WP_CLI::success(ec_index_compute() . ' endeks satırı hesaplandı.');
    }
}

WP_CLI::add_command('emlak check', function () {
    $icons = ['ok' => 'TAMAM ', 'warn' => 'ÖNERİ ', 'fail' => 'EKSİK '];
    foreach (ec_launch_checks() as [$st, $t, $d]) {
        WP_CLI::line($icons[$st] . $t . ($st !== 'ok' ? ' — ' . wp_strip_all_tags($d) : ''));
    }
});
WP_CLI::add_command('emlak live-rates', function () {
    $r = ec_rates_live_update();
    is_wp_error($r) ? WP_CLI::warning($r->get_error_message()) : WP_CLI::success('1 GBP = ' . $r['rates']['TRY'] . ' TRY (' . $r['source'] . ', sapma %' . $r['deviation'] . ')');
});
/**
 * Aylık emlakçı raporu. wp emlak rapor [--ay=2026-11] [--uye=12] [--deneme]
 */
WP_CLI::add_command('emlak rapor', function ($args, $assoc) {
    $r = ec_stats_send_reports((string) ($assoc['ay'] ?? ''), (int) ($assoc['uye'] ?? 0), !empty($assoc['deneme']));
    foreach ($r as $id => $rep) {
        WP_CLI::log("--- Üye $id ---\n" . $rep['plain']);
    }
    WP_CLI::success(count($r) . ' rapor' . (!empty($assoc['deneme']) ? ' (deneme, gönderilmedi)' : ' gönderildi'));
});
/**
 * İlan fotoğraflarına filigran: wp emlak filigran [--ilan=<no>] [--geri] [--deneme]
 * --geri filigranı kaldırır (temiz kopyayı geri koyar).
 */
WP_CLI::add_command('emlak filigran', function ($args, $assoc) {
    global $wpdb;
    $where = !empty($assoc['ilan']) ? $wpdb->prepare(' WHERE listing_id = %d', (int) $assoc['ilan']) : '';
    $rows = $wpdb->get_col('SELECT path FROM ' . ec_table('photos') . $where . ' ORDER BY id');
    $n = ['tamam' => 0, 'atla' => 0, 'hata' => 0];
    foreach ($rows as $rel) {
        if (!empty($assoc['deneme'])) {
            $n['tamam']++;
            continue;
        }
        $r = !empty($assoc['geri']) ? (ec_wm_remove($rel) ?: 'atla') : ec_wm_apply($rel);
        $n[$r === true ? 'tamam' : ($r === 'atla' ? 'atla' : 'hata')]++;
    }
    WP_CLI::success(count($rows) . ' fotoğraf · ' . json_encode($n));
});

WP_CLI::add_command('emlak', 'EC_CLI');
