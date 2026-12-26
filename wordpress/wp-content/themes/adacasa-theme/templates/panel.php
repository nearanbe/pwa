<?php
/**
 * Panelim: /tr/panelim/?bolum=ozet|ilanlar|ilan|projeler|proje|profil|telegram[&id=..]
 * Formlar assets/js/panel.js ile çalışır ve /api/v1 uçlarına (oturum + nonce) kaydeder.
 */
if (!defined('ABSPATH')) {
    exit;
}
global $wpdb;
$lang = ec_lang();
$agent = ec_current_agent();
ae_seo(['title' => ae_t('my_panel')]);
add_action('wp_head', fn() => print('<meta name="robots" content="noindex">' . "\n"));

if (!$agent) {
    // Yönetici ya da üye kaydı olmayan kullanıcı
    get_header();
    if (current_user_can('manage_options')) {
        $cu = wp_get_current_user();
        $cityOpts = '';
        foreach (ec_cities() as $ck => $c) {
            $cityOpts .= '<option value="' . esc_attr($ck) . '">' . esc_html($c['name'][$lang]) . '</option>';
        }
        echo '<main id="main" class="main auth"><div class="panel authbox"><h1>' . esc_html(ae_t('self_title')) . '</h1><p class="sub">' . esc_html(ae_t('self_sub')) . '</p>'
            . '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="fg two">' . wp_nonce_field('ec_self_profile', '_wpnonce', true, false)
            . '<input type="hidden" name="action" value="ec_self_profile">'
            . '<label class="wide">' . esc_html(ae_t('company_name')) . '<input name="name" required value="' . esc_attr(get_bloginfo('name')) . '"></label>'
            . '<label>' . esc_html(ae_t('email')) . '<input name="email" type="email" value="' . esc_attr($cu->user_email) . '"></label>'
            . '<label>' . esc_html(ae_t('reg_phone')) . '<input name="phone" inputmode="tel" placeholder="+90 533 …"></label>'
            . '<label class="wide">' . esc_html(ae_t('city')) . '<select name="city"><option value="">—</option>' . $cityOpts . '</select></label>'
            . '<button class="btn wide" type="submit">' . esc_html(ae_t('self_btn')) . '</button></form>'
            . '<p class="center"><a class="ghost" href="' . esc_url(ec_url_section('review')) . '">' . esc_html(ae_t('rv_title')) . ' →</a></p></div></main>';
    } else {
        echo '<main id="main" class="main auth"><div class="panel authbox"><p>' . esc_html(ae_t('not_found')) . '</p></div></main>';
    }
    get_footer();
    return;
}

$kind = ec_member_kinds()[$agent['kind']] ?? ec_member_kinds()['danisman'];
$canProjects = !empty($kind['projects']);
$tab = sanitize_key($_GET['bolum'] ?? 'ozet');
$id = (int) ($_GET['id'] ?? 0);
$base = ec_url_section('panel');
$url = fn(string $t, array $q = []) => esc_url(add_query_arg(['bolum' => $t] + $q, $base));

$tabs = ['ozet' => 'p_overview', 'ilanlar' => 'p_listings'] + (function_exists('ec_la_state') ? ['asistan' => 'la_tab'] : []) + ['ilan' => 'p_new_listing'];
if ($canProjects) {
    $tabs += ['projeler' => 'p_projects', 'proje' => 'p_new_project'];
}
$unread = ec_leads_unread((int) $agent['id']);
$canSocial = ec_member_can($agent, 'social');
$tabs += ['talepler' => 'p_leads', 'crm' => 'crm_tab'] + (in_array($agent['kind'], ['ofis', 'insaat', 'danisman'], true) && function_exists('ec_mls_dataset') ? ['mls' => 'mls_tab'] : []) + ['rezervasyon' => 'sy_tab', 'mulk' => 'pm_tab', 'paket' => 'p_package', 'sosyal' => 'p_social', 'sitem' => 'p_site', 'profil' => 'p_profile'] + (function_exists('ec_notify_devices') ? ['bildirim' => 'nt_tab'] : []) + ['telegram' => 'p_telegram'];
if (function_exists('ec_team_can_lead') && ec_team_can_lead($agent)) {
    $tabs = array_slice($tabs, 0, array_search('paket', array_keys($tabs), true), true) + ['ekip' => 'team_tab'] + array_slice($tabs, array_search('paket', array_keys($tabs), true), null, true);
}
if (!isset($tabs[$tab])) {
    $tab = 'ozet';
}

$counts = $wpdb->get_results($wpdb->prepare('SELECT status, COUNT(*) n, SUM(views) v FROM ' . ec_table('listings') . ' WHERE agent_id = %d GROUP BY status', $agent['id']), OBJECT_K);
$cnt = fn(string $s) => (int) ($counts[$s]->n ?? 0);
$views = array_sum(array_map(fn($c) => (int) $c->v, $counts));

/* Düzenlenen ilan / proje (sahiplik kontrolü) */
$editListing = null;
if ($tab === 'ilan' && $id) {
    $row = ec_listing_row($id);
    if ($row && (int) $row['agent_id'] === (int) $agent['id'] && empty($row['hold_office_id'])) { // kilitli ofis portföyü düzenlenemez
        $editListing = ec_listings_present([$row], $lang, true)[0];
        $editListing['i18n'] = [];
        foreach ($wpdb->get_results($wpdb->prepare('SELECT lang, title, description FROM ' . ec_table('listing_i18n') . ' WHERE listing_id = %d', $id), ARRAY_A) as $t) {
            $editListing['i18n'][$t['lang']] = ['title' => $t['title'], 'description' => $t['description']];
        }
        $editListing += ['price_raw' => (float) $row['price'], 'lat' => $row['lat'], 'lng' => $row['lng']];
        $editListing['parcel'] = function_exists('ec_parcel_get') ? ec_parcel_get($id) : null; // gizli; yalnız sahibine
    }
}
$editProject = null;
if ($tab === 'proje' && $id && $canProjects) {
    $prow = ec_project_row($id);
    if ($prow && (int) $prow['agent_id'] === (int) $agent['id']) {
        $editProject = ec_project_present($prow, $lang, true);
    }
}

/* panel.js için veri */
$cityCoords = ['lefkosa' => [35.185, 33.38], 'girne' => [35.335, 33.32], 'gazimagusa' => [35.125, 33.94], 'iskele' => [35.29, 33.89], 'guzelyurt' => [35.20, 32.99], 'lefke' => [35.11, 32.85]];
$types = [];
foreach (ec_property_types() as $k => $t) {
    $types[$k] = ['name' => $t['name'][$lang], 'sub' => array_map(fn($n) => $n[$lang], $t['sub'])];
}
$data = [
    'lang' => $lang,
    'tab' => $tab,
    'api' => home_url('/api/v1/'),
    'nonce' => wp_create_nonce('wp_rest'),
    'panel' => $base,
    'rates' => ec_rates(),
    'sym' => AE_SYM,
    'types' => $types,
    'cities' => array_map(fn($c) => ['name' => $c['name'][$lang], 'districts' => $c['districts']], ec_cities()),
    'coords' => $cityCoords,
    'deeds' => array_map(fn($k) => ['name' => ec_deed_types()[$k][$lang], 'desc' => ec_deed_desc($k, $lang)], array_combine(array_keys(ec_deed_types()), array_keys(ec_deed_types()))),
    'listing' => $editListing,
    'kind' => $agent['kind'] ?? '',
    'project' => $editProject,
    'nt' => ['aid' => (int) $agent['id'], 'on' => ae_t('nt_dev_on'), 'off' => ae_t('nt_dev_off'), 'denied' => ae_t('nt_denied'), 'nosup' => ae_t('nt_nosup'), 'testOk' => ae_t('nt_test_ok'), 'testNo' => ae_t('nt_test_no'), 'devs' => ae_t('nt_ch_devs', '%s'), 'none' => ae_t('nt_ch_none'), 'err' => ae_t('al_err')],
    't' => [
        'required' => ae_t('f_required'), 'f_dist_other' => ae_t('f_dist_other'), 'deedRequired' => ae_t('f_deed_required'), 'rentTermRequired' => ae_t('rt_term_required'), 'minStayRequired' => ae_t('ms_required'), 'saved' => ae_t('f_saved'), 'errSave' => ae_t('f_err_save'), 'getPkg' => ae_t('pk_get'), 'stockAdded' => ae_t('pf_stock_added', '%s'),
        'pendingAfter' => ae_t('f_status_pending_after'), 'liveAfter' => ae_t('f_status_live_after'), 'mlsAfter' => ae_t('f_status_mls_after'), 'pPendingAfter' => ae_t('pf_status_pending_after'), 'pLiveAfter' => ae_t('pf_status_live_after'), 'photoTypes' => ae_t('fh_types'), 'uploading' => ae_t('f_uploading'), 'teamInvited' => ae_t('team_invited_ok', '%s'), 'prDone' => ae_t('pr_done'), 'payRef' => ae_t('pay_ref'), 'payAmount' => ae_t('pay_amount'), 'payIban' => ae_t('pay_iban'), 'payHolder' => ae_t('pay_holder'), 'payBankHint' => ae_t('pay_bank_hint2'), 'paySend' => ae_t('pay_send'), 'payRate' => ae_t('pay_rate', '%1$s', '%2$s'), 'payRefCode' => ae_t('pay_ref_code'), 'payRefHint' => ae_t('pay_ref_hint'), 'payCopied' => ae_t('pay_copied'), 'payRedirect' => ae_t('pay_redirect'), 'payReceiptOk' => ae_t('pay_receipt_ok'), 'ptDone' => ae_t('pt_done'), 'videoDone' => ae_t('f_video_done'), 'videoBig' => ae_t('f_video_big', size_format(wp_max_upload_size())), 'videoMax' => wp_max_upload_size(),
        'below' => ae_t('idx_compare_below', '%c', '%p'), 'above' => ae_t('idx_compare_above', '%c', '%p'), 'equal' => ae_t('idx_compare_equal', '%c'),
        'perMonth' => ae_t('per_month'), 'perNight' => ae_t('per_night'), 'confirm' => ae_t('act_delete_confirm'),
        'paWait' => ae_t('pa_wait'), 'paNone' => ae_t('pa_none'), 'paDone' => ae_t('pa_done'),
        'calc' => ae_t('pf_calc', '%1', '%2', '%3'), 'saveFirst' => ae_t('pf_save_first'), 'tgSoon' => ae_t('tg_bot_soon'), 'tgHint' => ae_t('tg_code_hint'),
        'mode' => ['sale' => ae_t('sale'), 'rent' => ae_t('rent'), 'daily' => ae_t('daily')],
        'cover' => ae_t('pf_cover'), 'panoRoom' => ae_t('pano_room', '%s'),
    ],
];

wp_enqueue_style('leaflet', get_theme_file_uri('assets/vendor/leaflet/leaflet.css'), [], '1.9.4');
wp_enqueue_script('leaflet', get_theme_file_uri('assets/vendor/leaflet/leaflet.js'), [], '1.9.4', ['in_footer' => true]);
wp_enqueue_script('ae-panel', get_theme_file_uri('assets/js/panel.js'), ['leaflet'], AE_VER, ['in_footer' => true]);
get_header();
$statusLabel = fn(string $s) => '<span class="st st-' . esc_attr($s) . '">' . esc_html(ae_t('st_' . $s)) . '</span>';
?>
<script type="application/json" id="ec-data"><?php echo wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?></script>
<main id="main" class="main panelpage">
  <?php if (($_GET['kayit'] ?? '') === 'sosyal') : ?><p class="okmsg" role="status"><?php ae_e('reg_done_social'); ?></p><?php endif; ?>
  <?php if (in_array($_GET['baglandi'] ?? '', ['google', 'facebook'], true)) : ?><p class="okmsg" role="status"><?php echo esc_html(ae_t('social_linked', $_GET['baglandi'] === 'google' ? 'Google' : 'Facebook')); ?></p><?php endif; ?>
  <div class="phead<?php echo in_array($tab, ['ilan', 'asistan'], true) ? ' dar' : ''; ?>">
    <div class="pwho">
      <?php if (!empty($agent['logo_path'])) : ?><img class="plogo" src="<?php echo esc_url(ec_image_urls($agent['logo_path'])['small']); ?>" alt=""><?php else : ?><div class="av"><?php echo esc_html(mb_substr($agent['name'], 0, 1)); ?></div><?php endif; ?>
      <div><h1><?php ae_e('p_hello', $agent['name']); ?></h1><div class="sub"><?php echo esc_html($kind['name'][$lang]); ?><?php if ($agent['verified']) : ?> · ✔ <?php ae_e('of_verified'); ?><?php endif; ?></div></div>
    </div>
    <a class="ghost" href="<?php echo esc_url(wp_logout_url(ec_url_home())); ?>"><?php ae_e('logout'); ?></a>
  </div>
  <?php if ($agent['status'] === 'pending') : ?><p class="note warn"><?php ae_e('p_pending_account'); ?></p><?php elseif (!empty($kind['needs_review'])) : ?><p class="note"><?php ae_e('p_review_note'); ?></p><?php endif; ?>

  <nav class="ptabs" aria-label="<?php ae_e('my_panel'); ?>">
    <?php foreach ($tabs as $t => $label) : ?>
      <a href="<?php echo $url($t); ?>" class="<?php echo $t === $tab ? 'on' : ''; ?>"><?php ae_e($t === 'ilan' && $editListing ? 'p_edit_listing' : ($t === 'proje' && $editProject ? 'p_edit_project' : $label)); ?><?php if ($t === 'talepler' && $unread) : ?> <span class="count"><?php echo (int) $unread; ?></span><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>

  <?php if (function_exists('ec_notify_devices') && in_array($tab, ['ozet', 'talepler', 'crm', 'mulk', 'rezervasyon'], true)) : // JS yalnız bu cihazda kapalıysa gösterir ?>
    <div class="note ntban" id="ntban" hidden>
      <span class="ntbt"><b>🔔 <?php ae_e('nt_ban_h'); ?></b> <?php ae_e('nt_ban_p'); ?></span>
      <span class="row"><button type="button" class="btn sm" data-nt="on"><?php ae_e('nt_on_btn'); ?></button><a class="btn sm" data-nt="how" href="<?php echo $url('bildirim'); ?>" hidden><?php ae_e('nt_how'); ?></a><button type="button" class="ghost sm" data-nt="later"><?php ae_e('nt_later'); ?></button></span>
    </div>
  <?php endif; ?>

  <?php if (function_exists('ec_team_parent')) :
      $tInv = !empty($agent['team_invite']) ? ec_agent((int) $agent['team_invite']) : null;
      $tPar = ec_team_parent($agent);
      if ($tInv) : ?>
        <div class="note teamnote">👥 <?php ae_e('team_invited', $tInv['name']); ?>
          <span class="row"><button type="button" class="btn sm" data-team="accept"><?php ae_e('team_accept'); ?></button><button type="button" class="ghost sm" data-team="decline"><?php ae_e('team_decline'); ?></button></span></div>
      <?php elseif ($tPar && $tab === 'ozet') : ?>
        <div class="note teamnote">👥 <?php ae_e('team_member_of', $tPar['name']); ?> <?php if (!empty($agent['team_share'])) : $tl = ec_team_left((int) $agent['id'], 'listings'); $tpm = ec_team_left((int) $agent['id'], 'promos'); ?><b><?php ae_e('team_shared_on'); ?></b><?php if ($tl !== null || $tpm !== null) : ?> <span class="sub">(<?php ae_e('team_left', $tl === null ? '∞' : $tl, $tpm === null ? '∞' : $tpm); ?>)</span><?php endif; ?><?php else : ?><span class="sub"><?php ae_e('team_shared_off'); ?></span><?php endif; ?> <button type="button" class="linkbtn" data-team="leave" data-confirm="<?php echo esc_attr(ae_t('team_leave_q')); ?>"><?php ae_e('team_leave'); ?></button></div>
      <?php endif;
  endif; ?>

  <?php // 1.43: profilden "Bu ofisin ekibine katıl" ile gelindi (?katil=OFİS) ya da bekleyen katılma isteği
  if (function_exists('ec_team_request')) :
      $kOff = !empty($_GET['katil']) ? ec_agent((int) $_GET['katil']) : null;
      $myReq = !empty($agent['team_request']) ? ec_agent((int) $agent['team_request']) : null;
      if ($kOff && ec_team_can_lead($kOff) && (int) $kOff['id'] !== (int) $agent['id']) :
          if ($agent['kind'] !== 'danisman') : ?>
            <div class="note teamnote">👥 <?php ae_e('tm_only_agents'); ?></div>
          <?php elseif (!empty($agent['parent_id'])) : $curP = ec_agent((int) $agent['parent_id']); ?>
            <div class="note teamnote">👥 <?php echo esc_html(ae_t('tm_already_in', $curP['name'] ?? '')); ?></div>
          <?php elseif ((int) ($agent['team_request'] ?? 0) !== (int) $kOff['id']) : ?>
            <div class="note teamnote tmask">👥 <?php echo esc_html(ae_t('tm_join_q', $kOff['name'])); ?>
              <span class="row"><button type="button" class="btn sm" data-team="request" data-member="<?php echo (int) $kOff['id']; ?>"><?php ae_e('tm_join_send'); ?></button></span>
              <span class="sub"><?php ae_e('tm_join_info'); ?></span></div>
          <?php endif;
      endif;
      if ($myReq && empty($agent['parent_id'])) : ?>
        <div class="note teamnote">⏳ <?php echo esc_html(ae_t('tm_req_waiting', $myReq['name'])); ?> <button type="button" class="linkbtn" data-team="reqcancel"><?php ae_e('tm_req_cancel'); ?></button></div>
      <?php endif;
  endif; ?>

  <?php if ($tab === 'ozet') : ?>
    <div class="stats">
      <div class="stat"><b><?php echo $cnt('published'); ?></b><span><?php ae_e('p_stat_published'); ?></span></div>
      <div class="stat"><b><?php echo $cnt('pending'); ?></b><span><?php ae_e('p_stat_pending'); ?></span></div>
      <div class="stat"><b><?php echo $cnt('draft') + $cnt('rejected'); ?></b><span><?php ae_e('p_stat_draft'); ?></span></div>
      <div class="stat"><b><?php echo number_format_i18n($views); ?></b><span><?php ae_e('p_stat_views'); ?></span></div>
    </div>
    <?php if (function_exists('ec_stats_last30')) : $s30 = ec_stats_last30((int) $agent['id'])['total']; ?>
      <h3 class="st30h"><?php ae_e('st30_title'); ?></h3>
      <div class="stats st30">
        <div class="stat"><b><?php echo number_format_i18n($s30['views']); ?></b><span>👁 <?php ae_e('st_views'); ?></span></div>
        <div class="stat"><b><?php echo number_format_i18n($s30['telshow']); ?></b><span>🔎 <?php ae_e('st_telshow'); ?></span></div>
        <div class="stat"><b><?php echo number_format_i18n($s30['telcall']); ?></b><span>📞 <?php ae_e('st_tel'); ?></span></div>
        <div class="stat"><b><?php echo number_format_i18n($s30['wa']); ?></b><span>💬 WhatsApp</span></div>
        <div class="stat"><b><?php echo number_format_i18n($s30['leads']); ?></b><span>✉️ <?php ae_e('st_leads'); ?></span></div>
      </div>
      <?php if ($s30['tel']) : ?><p class="sub">☎️ <?php echo esc_html(ae_t('st_telold') . ': ' . number_format_i18n($s30['tel'])); ?></p><?php endif; ?>
      <p class="sub"><?php ae_e('st_note'); ?></p>
    <?php endif; ?>
    <?php // 1.41: ana sayfa şeridindeki sıra (teşvik)
    if (function_exists('ec_agents_recent_rank') && $agent['kind'] !== 'sahibi' && ($agent['status'] ?? '') === 'active'
        && !in_array((int) $agent['id'], array_map('intval', array_merge((array) get_option('ec_demo_agents', []), (array) get_option('ec_kurucu_haric', []), (array) get_option('ec_paket_muaf', []))), true)) :
        $rk = ec_agents_recent_rank((int) $agent['id']); ?>
      <div class="note agrnote">🏠 <?php echo esc_html($rk === 1 ? ae_t('agr_rank1') : ($rk ? ae_t('agr_rank', $rk) : ae_t('agr_rank0'))); ?></div>
    <?php endif; ?>
    <div class="quick">
      <a class="btn" href="<?php echo $url('ilan'); ?>">＋ <?php ae_e('p_new_listing'); ?></a>
      <?php if (function_exists('ec_la_state')) : ?><a class="btn" href="<?php echo $url('asistan'); ?>"><?php ae_e('la_tab'); ?></a><?php endif; ?>
      <?php if ($canProjects) : ?><a class="ghost" href="<?php echo $url('proje'); ?>">＋ <?php ae_e('p_new_project'); ?></a><?php endif; ?>
      <?php if (!empty($agent['slug'])) : ?><a class="ghost" href="<?php echo esc_url(ec_url_office($agent['slug'])); ?>" target="_blank"><?php ae_e('pr_view_showcase'); ?> ↗</a><?php endif; ?>
      <a class="ghost" href="<?php echo $url('telegram'); ?>">✈ <?php ae_e('p_telegram'); ?></a>
    </div>
    <p class="sub memno"><?php ae_e('tm_member_no'); ?>: <b><?php echo (int) $agent['id']; ?></b><?php if ($agent['kind'] === 'danisman' && empty($agent['parent_id'])) : ?> · <?php ae_e('tm_member_no_hint'); ?><?php endif; ?></p>
  <?php endif; ?>

  <?php if ($tab === 'ilanlar') :
      $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('listings') . ' WHERE agent_id = %d ORDER BY FIELD(status,"rejected","pending","draft","published","mls","sold","passive"), id DESC LIMIT 500', $agent['id']), ARRAY_A);
      $items = ec_listings_present($rows, $lang, true);
      $dupOf = array_column($rows, 'dup_of', 'id');
      $rowById = array_column($rows, null, 'id');
      $credits = function_exists('ec_promo_credits') ? ec_promo_credits((int) $agent['id']) : [];
      $kinds = function_exists('ec_promo_kinds') ? ec_promo_kinds() : [];
      $s30rows = function_exists('ec_stats_last30') ? ec_stats_last30((int) $agent['id'])['rows'] : []; ?>
    <?php if ($kinds) : ?>
      <div class="note promobar"><b><?php ae_e('pr_credits'); ?>:</b>
        <?php foreach ($kinds as $k => $d) : ?><span class="pcred" data-k="<?php echo esc_attr($k); ?>"><?php echo esc_html($d['icon'] . ' ' . $d['name'][$lang]); ?> <b><?php echo (int) ($credits[$k] ?? 0); ?></b></span><?php endforeach; ?>
        <a href="<?php echo $url('paket'); ?>"><?php ae_e('pr_buy'); ?> →</a>
      </div>
    <?php endif; ?>
    <div class="mylist">
      <?php foreach ($items as $a) : ?>
        <article class="myrow" data-id="<?php echo (int) $a['id']; ?>">
          <div class="mythumb"><?php echo $a['cover'] ? '<img src="' . esc_url($a['cover']['small']) . '" alt="" loading="lazy">' : AE_ICON; ?></div>
          <div class="myinfo">
            <div><?php echo $statusLabel($a['status']); ?> <span class="sub">#<?php echo (int) $a['id']; ?> · <?php echo (int) $a['views']; ?> <?php ae_e('views'); ?></span></div>
            <?php $r30 = $s30rows[$a['id']] ?? null; if ($r30 && ($r30['views'] || $r30['telshow'] || $r30['telcall'] || $r30['tel'] || $r30['wa'] || $r30['leads'])) : ?><div class="sub st30row" title="<?php ae_e('st30_title'); ?>"><?php ae_e('st30_short'); ?>: 👁 <?php echo (int) $r30['views']; ?> · 🔎 <?php echo (int) $r30['telshow']; ?> · 📞 <?php echo (int) $r30['telcall']; ?> · 💬 <?php echo (int) $r30['wa']; ?> · ✉️ <?php echo (int) $r30['leads']; ?><?php if ($r30['tel']) : ?> · ☎️ <?php echo (int) $r30['tel']; ?> (<?php ae_e('st_old'); ?>)<?php endif; ?></div><?php endif; ?>
            <h3><?php echo esc_html($a['title']); ?></h3>
            <div class="sub"><?php echo esc_html($a['subtype_name'] . ' · ' . trim(($a['district'] ? $a['district'] . ', ' : '') . $a['city_name'])); ?> · <b><?php echo ae_price($a['price_gbp'], $a['mode'], false); ?></b></div>
            <?php $held = !empty($rowById[$a['id']]['hold_office_id']); if ($held) : ?><p class="ferr"><?php ae_e('hold_note'); ?></p><?php endif; ?>
            <?php if ($a['status'] === 'rejected' && $a['reject_reason']) : ?><p class="ferr"><?php ae_e('reject_reason'); ?>: <?php echo esc_html($a['reject_reason']); ?></p><?php endif; ?>
            <?php if (!empty($dupOf[$a['id']]) && in_array($a['status'], ['published', 'pending'], true)) : ?><p class="ferr">⚠️ <?php ae_e('dup_badge', (int) $dupOf[$a['id']]); ?> <a href="<?php echo $url('ilan', ['id' => $a['id']]); ?>"><?php ae_e('act_edit'); ?> →</a></p><?php endif; ?>
            <?php $syn = ec_syndication_for((int) $a['id']); if ($syn) : ?><div class="synd"><?php foreach ($syn as $site => $sy) : ?><a class="st st-<?php echo $sy['status'] === 'published' ? 'published' : 'draft'; ?>" <?php echo $sy['remote_url'] ? 'href="' . esc_url($sy['remote_url']) . '" target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html($site); ?> <?php echo $sy['status'] === 'published' ? '✓' : '…'; ?></a><?php endforeach; ?></div><?php endif; ?>
          </div>
          <div class="myact">
            <?php if ($held) : ?>
            <?php else : ?>
            <a class="ghost sm" href="<?php echo $url('ilan', ['id' => $a['id']]); ?>"><?php ae_e('act_edit'); ?></a>
            <?php if (function_exists('ec_la_state')) : ?><a class="ghost sm" href="<?php echo $url('asistan', ['ilan' => $a['id']]); ?>"><?php ae_e('la_edit'); ?></a><?php endif; ?>
            <a class="ghost sm" href="<?php echo esc_url($a['url']); ?>" target="_blank"><?php ae_e('act_view'); ?></a>
            <?php if ($a['mode'] === 'daily' && $a['status'] !== 'sold' && function_exists('ec_stay_state')) : $abs = ec_stay_state((int) $a['id']); // 1.38.4 AdaBook kısayolu ?>
              <a class="<?php echo $abs === 'off' ? 'btn sm gold' : 'ghost sm'; ?>" href="<?php echo esc_url($url('rezervasyon') . '#l' . (int) $a['id']); ?>">⚡ <?php ae_e($abs === 'off' ? 'ab_add' : ($abs === 'on' ? 'ab_on_short' : 'ab_set_short')); ?></a>
            <?php endif; ?>
            <?php if ($a['status'] === 'published') : ?>
              <?php if ($canSocial) : ?><button class="ghost sm" data-share="<?php echo (int) $a['id']; ?>">📣 <?php ae_e('act_share'); ?></button><?php endif; ?>
              <?php if ($kinds) : $st = ec_promo_state($rowById[$a['id']] ?? []); ?>
                <details class="promo">
                  <summary class="btn sm gold">✦ <?php ae_e('pr_showcase'); ?><?php if ($st) : ?> <span class="count"><?php echo count($st); ?></span><?php endif; ?></summary>
                  <div class="promo-menu">
                    <?php foreach ($kinds as $k => $d) : $on = $st[$k] ?? null; ?>
                      <button type="button" class="promo-it" data-promo="<?php echo esc_attr($k); ?>" data-id="<?php echo (int) $a['id']; ?>" <?php disabled(empty($credits[$k])); ?>>
                        <span><?php echo esc_html($d['icon'] . ' ' . $d['name'][$lang]); ?></span>
                        <small><?php echo $on ? esc_html(ae_t('pr_until', wp_date('d.m.Y', strtotime($on . ' UTC')))) : esc_html(ae_t('pr_left', (int) ($credits[$k] ?? 0))); ?></small>
                      </button>
                    <?php endforeach; ?>
                    <a class="sub" href="<?php echo $url('paket'); ?>"><?php ae_e('pr_buy'); ?> →</a>
                  </div>
                </details>
              <?php endif; ?>
              <?php $cfd = !empty($rowById[$a['id']]['confirmed_at']) ? (int) floor((time() - strtotime($rowById[$a['id']]['confirmed_at'] . ' UTC')) / DAY_IN_SECONDS) : 99; ?>
              <button class="ghost sm<?php echo !empty($rowById[$a['id']]['confirm_asked_at']) ? ' gold' : ''; ?>" data-confirm title="<?php echo esc_attr(ae_t('cf_days', $cfd)); ?>">✓ <?php ae_e('p_still'); ?><?php if ($cfd >= 25) : ?> (<?php echo esc_html(ae_t('cf_days', $cfd)); ?>)<?php endif; ?></button>
              <?php if (empty($rowById[$a['id']]['verified_at'])) : ?><label class="ghost sm vfup" title="<?php ae_e('vf_desc'); ?>">📄 <?php ae_e('p_verify'); ?><input type="file" accept="image/*,application/pdf" data-verify hidden></label><?php else : ?><span class="vfbadge">✔ <?php ae_e('vf_badge'); ?></span><?php endif; ?>
              <button class="ghost sm" data-status="sold"><?php ae_e('act_sold'); ?></button>
              <button class="ghost sm" data-status="passive"><?php ae_e('act_passive'); ?></button>
            <?php elseif ($a['status'] === 'mls') : ?>
              <button class="ghost sm" data-confirm>✓ <?php ae_e('p_still'); ?></button>
              <button class="ghost sm" data-status="sold"><?php ae_e('act_sold'); ?></button>
              <button class="ghost sm" data-status="passive"><?php ae_e('act_passive'); ?></button>
            <?php elseif (in_array($a['status'], ['draft', 'rejected', 'sold', 'passive'], true)) : ?>
              <button class="btn sm" data-status="published"><?php ae_e('act_republish'); ?></button>
            <?php endif; ?>
            <button class="ghost sm danger" data-purge="<?php echo esc_attr(ae_t('act_purge_q', (string) (int) $a['id'])); ?>">🗑 <?php ae_e('act_purge'); ?></button>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
      <?php if (!$items) : ?><p class="empty"><?php ae_e('p_empty'); ?> <a href="<?php echo $url('ilan'); ?>"><?php ae_e('p_new_listing'); ?> →</a></p><?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($tab === 'ilan' && !$editListing && function_exists('ec_la_state')) : ?>
    <div class="la-promo"><p><?php ae_e('la_try'); ?></p><a class="btn sm" href="<?php echo $url('asistan'); ?>"><?php ae_e('la_tab'); ?> →</a></div>
  <?php endif; ?>
  <?php if ($tab === 'ilan') : include __DIR__ . '/parts/listing-form.php'; endif; ?>
  <?php if ($tab === 'asistan') : include __DIR__ . '/parts/asistan.php'; endif; ?>

  <?php if ($tab === 'talepler') : $leads = ec_leads_for_agent((int) $agent['id']); $stages = function_exists('ec_crm_stages') ? ec_crm_stages() : []; ?>
    <div class="crmbar">
      <button type="button" class="ghost sm" data-crm-push>🔔 <?php ae_e('crm_push'); ?></button>
      <details class="crmadd"><summary class="btn sm">＋ <?php ae_e('crm_add'); ?></summary>
        <form class="crmaddf fg" novalidate>
          <label><span class="vh"><?php ae_e('lead_name'); ?></span><input name="name" placeholder="<?php ae_e('lead_name'); ?> *" required></label>
          <label><span class="vh"><?php ae_e('reg_phone'); ?></span><input name="phone" type="tel" placeholder="<?php ae_e('reg_phone'); ?>"></label>
          <label><span class="vh"><?php ae_e('email'); ?></span><input name="email" type="email" placeholder="<?php ae_e('email'); ?>"></label>
          <label><?php ae_e('crm_follow'); ?><input name="follow_at" type="datetime-local"></label>
          <label class="wide"><?php ae_e('crm_notes'); ?><textarea name="notes" rows="2"></textarea></label>
          <button class="btn" type="submit"><?php ae_e('save'); ?></button>
        </form>
      </details>
    </div>
    <p class="sub"><?php ae_e('crm_hint'); ?></p>
    <?php if (function_exists('ec_crm_pro') && ec_crm_pro($agent)) : ?><p><a class="btn sm" href="<?php echo $url('crm'); ?>">📋 <?php ae_e('crm_open_pro'); ?></a></p><?php endif; ?>
    <div class="mylist leads">
      <?php foreach ($leads as $ld) : ?>
        <article class="myrow lead st-<?php echo esc_attr($ld['status']); ?>" data-lead="<?php echo (int) $ld['id']; ?>">
          <div class="myinfo">
            <div><?php echo $ld['status'] === 'new' ? '<span class="st st-pending">' . esc_html(ae_t('lead_new')) . '</span>' : ''; ?> <span class="sub"><?php echo esc_html(get_date_from_gmt($ld['created_at'], 'd.m.Y H:i')); ?> · <?php echo esc_html(strtoupper($ld['lang'])); ?></span></div>
            <h3><?php echo esc_html($ld['name']); ?></h3>
            <?php if ($ld['kind'] === 'request') : ?><div><span class="lkind">🏠 <?php ae_e('rq_badge'); ?></span> <span class="sub"><?php ae_e('rq_badge_p'); ?></span></div><?php endif; ?>
            <div class="sub"><?php if ($ld['phone']) : ?><a href="tel:<?php echo esc_attr($ld['phone']); ?>">📞 <?php echo esc_html($ld['phone']); ?></a> · <a href="https://wa.me/<?php echo esc_attr(ec_wa_num($ld['phone'])); ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?><?php if ($ld['email']) : ?> · <a href="mailto:<?php echo esc_attr($ld['email']); ?>">✉ <?php echo esc_html($ld['email']); ?></a><?php endif; ?></div>
            <?php if ($ld['about']) : ?><div class="sub"><a href="<?php echo esc_url($ld['about']['url']); ?>" target="_blank"><?php echo esc_html(($ld['about']['type'] === 'listing' ? '#' . $ld['about']['id'] . ' ' : '') . $ld['about']['title']); ?></a></div><?php endif; ?>
            <?php if ($ld['message']) : ?><p class="rvdesc"><?php echo nl2br(esc_html((string) $ld['message'])); ?></p><?php endif; ?>
            <?php if ($stages) : ?>
            <form class="crmf" data-crm="<?php echo (int) $ld['id']; ?>">
              <label><?php ae_e('crm_stage'); ?><select name="stage"><?php foreach ($stages as $sk => $sn) : ?><option value="<?php echo esc_attr($sk); ?>" <?php selected($ld['stage'], $sk); ?>><?php echo esc_html(ec_i18n_pick($sn, $lang)); ?></option><?php endforeach; ?></select></label>
              <label><?php ae_e('crm_follow'); ?><input name="follow_at" type="datetime-local" value="<?php echo $ld['follow_at'] ? esc_attr(get_date_from_gmt($ld['follow_at'], 'Y-m-d\TH:i')) : ''; ?>"></label>
              <label class="wide"><?php ae_e('crm_notes'); ?><textarea name="notes" rows="2"><?php echo esc_textarea((string) $ld['notes']); ?></textarea></label>
              <button class="ghost sm" type="submit"><?php ae_e('save'); ?></button> <span class="sub crmmsg" role="status"></span>
            </form>
            <?php endif; ?>
          </div>
          <div class="myact">
            <?php if ($ld['status'] === 'new') : ?><button class="ghost sm" data-lead-st="read"><?php ae_e('lead_mark_read'); ?></button><?php endif; ?>
            <?php if ($ld['status'] !== 'done') : ?><button class="ghost sm" data-lead-st="done">✓ <?php ae_e('lead_done'); ?></button><?php endif; ?>
            <button class="ghost sm" data-lead-st="spam"><?php ae_e('lead_spam'); ?></button>
          </div>
        </article>
      <?php endforeach; ?>
      <?php if (!$leads) : ?><p class="empty"><?php ae_e('lead_empty'); ?></p><?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($tab === 'crm') : include __DIR__ . '/parts/crm.php'; endif; ?>
  <?php if ($tab === 'mulk') : include __DIR__ . '/parts/pm.php'; endif; ?>
  <?php if ($tab === 'rezervasyon') : include __DIR__ . '/parts/stays.php'; endif; ?>
  <?php if ($tab === 'mls') : include __DIR__ . '/parts/mls.php'; endif; ?>

  <?php if ($tab === 'projeler' && $canProjects) :
      $prows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('projects') . ' WHERE agent_id = %d ORDER BY id DESC', $agent['id']), ARRAY_A); ?>
    <section class="panel pabox" id="pabox">
      <h2>🤖 <?php ae_e('pa_h'); ?></h2>
      <p class="sub"><?php ae_e('pa_sub'); ?></p>
      <form id="paform" novalidate>
        <label class="pafiles"><?php ae_e('pa_files'); ?><input type="file" name="files[]" multiple accept="application/pdf,image/*,.xlsx,.csv"></label>
        <label><?php ae_e('pa_text'); ?><textarea name="text" rows="3" placeholder="<?php ae_e('pa_text_ph'); ?>"></textarea></label>
        <button class="btn" type="submit"><?php ae_e('pa_go'); ?></button>
        <p class="formmsg" aria-live="polite"></p>
      </form>
      <div id="paresult" hidden>
        <h3><?php ae_e('pa_understood'); ?></h3>
        <pre class="pasum"></pre>
        <p class="sub"><?php ae_e('pa_confirm'); ?></p>
        <label><span class="vh"><?php ae_e('pa_fix'); ?></span><textarea name="fix" rows="2" placeholder="<?php ae_e('pa_fix'); ?>"></textarea></label>
        <div class="pabtns"><button class="ghost" type="button" data-pa="fix"><?php ae_e('pa_fix_btn'); ?></button><button class="btn" type="button" data-pa="save"><?php ae_e('pa_save'); ?></button></div>
        <p class="formmsg" aria-live="polite"></p>
      </div>
    </section>
    <div class="mylist">
      <?php foreach ($prows as $pr) : $p = ec_project_present($pr, $lang); ?>
        <article class="myrow">
          <div class="mythumb"><?php echo $p['cover'] ? '<img src="' . esc_url($p['cover']['small']) . '" alt="" loading="lazy">' : AE_ICON; ?></div>
          <div class="myinfo"><div><?php echo $statusLabel($p['status']); ?></div><h3><?php echo esc_html($p['name']); ?></h3><div class="sub"><?php echo esc_html($p['city_name'] . ($p['district'] ? ' / ' . $p['district'] : '')); ?></div></div>
          <div class="myact"><a class="ghost sm" href="<?php echo $url('proje', ['id' => $p['id']]); ?>"><?php ae_e('act_edit'); ?></a><a class="ghost sm" href="<?php echo esc_url($p['url']); ?>" target="_blank"><?php ae_e('act_view'); ?></a></div>
        </article>
      <?php endforeach; ?>
      <?php if (!$prows) : ?><p class="empty"><a href="<?php echo $url('proje'); ?>">＋ <?php ae_e('p_new_project'); ?></a></p><?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($tab === 'proje') : ?>
    <?php if ($canProjects && $editProject) : ?>
    <section class="panel pabox" id="paupd" data-project="<?php echo (int) $editProject['id']; ?>">
      <h2>🤖 <?php ae_e('pa_upd_h'); ?></h2>
      <p class="sub"><?php ae_e('pa_upd_sub'); ?></p>
      <label><span class="vh"><?php ae_e('pa_upd_h'); ?></span><textarea name="text" rows="2" placeholder="<?php ae_e('pa_upd_ph'); ?>"></textarea></label>
      <button class="ghost" type="button" data-pa="upd"><?php ae_e('pa_go'); ?></button>
      <div class="paupdres" hidden><pre class="pasum"></pre><button class="btn" type="button" data-pa="apply"><?php ae_e('pa_apply'); ?></button></div>
      <p class="formmsg" aria-live="polite"></p>
    </section>
    <?php endif; ?>
    <?php if ($canProjects) : include __DIR__ . '/parts/project-form.php'; else : ?><p class="note"><?php ae_e('pf_only_company'); ?></p><?php endif; ?>
  <?php endif; ?>

  <?php if ($tab === 'ekip' && function_exists('ec_team_can_lead') && ec_team_can_lead($agent)) : $tm = ec_team_members((int) $agent['id']); $tp = ec_team_pending((int) $agent['id']); ?>
    <div class="panel">
      <h2><?php ae_e('team_tab'); ?></h2>
      <p class="sub"><?php ae_e('team_sub'); ?></p>
      <?php $tLink = ec_team_link_url((int) $agent['id']); $tReq = ec_team_requests((int) $agent['id']); ?>
      <div class="tmlink">
        <b>🔗 <?php ae_e('tm_link_h'); ?></b>
        <p class="sub"><?php ae_e('tm_link_p'); ?></p>
        <div class="row"><input id="tm-link" type="text" readonly value="<?php echo esc_attr($tLink); ?>" onclick="this.select()">
          <button type="button" class="btn sm" data-copy="#tm-link" data-copied="<?php echo esc_attr(ae_t('pay_copied')); ?>"><?php ae_e('tm_copy'); ?></button>
          <a class="ghost sm" target="_blank" rel="noopener" href="https://wa.me/?text=<?php echo rawurlencode(ae_t('tm_wa_text', $agent['name']) . ' ' . $tLink); ?>">WhatsApp</a></div>
      </div>
      <?php $dv = !empty($_GET['davet_uye']) ? ec_agent((int) $_GET['davet_uye']) : null;
      if ($dv) : $dvOk = ec_team_member_ok($agent, $dv); ?>
        <div class="note teamnote tmask"><?php if (is_wp_error($dvOk)) : ?>⚠️ <?php echo esc_html($dvOk->get_error_message()); ?><?php elseif ((int) $dv['team_invite'] === (int) $agent['id']) : ?>⏳ <?php echo esc_html(ae_t('tm_inv_waiting', $dv['name'])); ?><?php else : ?>👥 <?php echo esc_html(ae_t('tm_invite_q', $dv['name'])); ?>
          <span class="row"><button type="button" class="btn sm" data-team="invite" data-member="<?php echo (int) $dv['id']; ?>"><?php ae_e('team_invite'); ?></button></span><?php endif; ?></div>
      <?php endif; ?>
      <?php if ($tReq) : ?>
        <h3><?php ae_e('tm_req_h'); ?></h3>
        <ul class="pklist tmreq"><?php foreach ($tReq as $m) : ?><li><b><?php echo esc_html($m['name']); ?></b> <span class="sub"><?php echo esc_html($m['email'] . ' · ' . ae_t('tm_member_no') . ' ' . $m['id']); ?></span>
          <span class="row"><button type="button" class="btn sm" data-team="reqaccept" data-member="<?php echo (int) $m['id']; ?>"><?php ae_e('tm_req_ok'); ?></button><button type="button" class="ghost sm" data-team="reqdecline" data-member="<?php echo (int) $m['id']; ?>" data-confirm="<?php echo esc_attr(ae_t('tm_req_no_q', $m['name'])); ?>"><?php ae_e('team_decline'); ?></button></span></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <form class="teaminv" id="teaminv">
        <label class="vh" for="tm-email"><?php ae_e('email'); ?></label>
        <input id="tm-email" type="text" required placeholder="<?php ae_e('tm_who_ph'); ?>">
        <button class="btn" type="submit"><?php ae_e('team_invite'); ?></button>
      </form>
      <p class="formmsg" id="teammsg" role="status"></p>
      <?php if ($tm) : ?>
        <table class="ordtable"><tbody>
          <?php foreach ($tm as $m) : ?>
            <?php $mu = ec_team_month_usage((int) $m['id']); ?>
            <tr><td><b><?php echo esc_html($m['name']); ?></b><br><span class="sub"><?php echo esc_html($m['email']); ?> · <?php ae_e('team_live', (int) $m['live']); ?></span></td>
              <td><form class="teamshare" data-member="<?php echo (int) $m['id']; ?>">
                <label class="chk"><input type="checkbox" name="share" value="1" <?php checked((int) $m['team_share'], 1); ?>> <?php ae_e('team_share'); ?></label>
                <span class="tlims"><label><?php ae_e('team_lim_l'); ?> <input type="number" name="lim_listings" min="0" value="<?php echo (int) $m['team_lim_listings']; ?>"></label>
                <label><?php ae_e('team_lim_p'); ?> <input type="number" name="lim_promos" min="0" value="<?php echo (int) $m['team_lim_promos']; ?>"></label></span>
                <span class="sub"><?php ae_e('team_used', $mu['listings'], $mu['promos']); ?></span>
                <button class="ghost sm" type="submit"><?php ae_e('pr_save'); ?></button>
              </form></td>
              <td><button type="button" class="ghost sm" data-team="remove" data-member="<?php echo (int) $m['id']; ?>" data-confirm="<?php echo esc_attr(ae_t('team_remove_q', $m['name'])); ?>"><?php ae_e('team_remove'); ?></button></td></tr>
          <?php endforeach; ?>
        </tbody></table>
      <?php else : ?><p class="note"><?php ae_e('team_empty'); ?></p><?php endif; ?>
      <?php if ($tp) : ?>
        <h3><?php ae_e('team_pending'); ?></h3>
        <ul class="pklist"><?php foreach ($tp as $m) : ?><li><?php echo esc_html($m['name'] . ' · ' . $m['email']); ?> <button type="button" class="linkbtn" data-team="cancel" data-member="<?php echo (int) $m['id']; ?>"><?php ae_e('team_cancel'); ?></button></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <p class="sub"><?php ae_e('team_note'); ?></p>
    </div>
  <?php endif; ?>

  <?php if ($tab === 'paket') : $subs = ec_subscriptions_summary((int) $agent['id']); $fn = ['listing' => ae_t('pk_f_listing'), 'syndication' => ae_t('pk_f_syndication'), 'social' => ae_t('pk_f_social'), 'telegram' => ae_t('pk_f_telegram'), 'pm' => ae_t('pm_tab')]; ?>
    <div class="panel">
      <h2><?php ae_e('p_package'); ?></h2>
      <?php foreach ($subs as $s) : ?>
        <div class="pkcard">
          <h3><?php echo esc_html($s['name']); ?></h3>
          <p class="sub"><?php echo esc_html(implode(' · ', array_map(fn($f) => $fn[$f] ?? $f, $s['features']))); ?></p>
          <?php if ($s['features'] === ['pm'] && function_exists('ec_pm_count')) : $pmN = ec_pm_count((int) $agent['id']); ?>
            <?php if ($s['quota']) : ?><div class="pbar"><span style="width:<?php echo (int) min(100, $pmN / max(1, $s['quota']) * 100); ?>%"></span></div><?php endif; ?>
            <p><a href="<?php echo $url('mulk'); ?>"><?php echo esc_html($pmN . ' / ' . ($s['quota'] ?: '∞')); ?> · <?php ae_e('pm_open'); ?> →</a></p>
          <?php elseif ($s['quota']) : ?>
            <div class="pbar"><span style="width:<?php echo (int) min(100, $s['used'] / max(1, $s['quota']) * 100); ?>%"></span></div>
            <p><?php ae_e('pk_used', $s['used'], $s['quota']); ?></p>
          <?php else : ?><p><?php ae_e('pk_unlimited', $s['used']); ?></p><?php endif; ?>
          <?php $pl = array_filter($s['promos'] ?? [], fn($x) => $x['total'] > 0); if ($pl) : ?>
            <p class="sub">✦ <?php ae_e('pr_showcase'); ?> (<?php ae_e('pr_days', (int) $s['promo_days']); ?>): <?php echo esc_html(implode(' · ', array_map(fn($k, $x) => ec_promo_name($k, $lang) . ' ' . $x['left'] . '/' . $x['total'], array_keys($pl), $pl))); ?></p>
          <?php endif; ?>
          <p class="sub"><?php ae_e('pk_ends', wp_date('d.m.Y', strtotime($s['ends_at'] . ' UTC')), $s['days_left']); ?></p>
        </div>
      <?php endforeach; ?>
      <?php if (!$subs) : ?><p class="note"><?php ae_e('pk_none'); ?></p><?php endif; ?>
      <?php if (function_exists('ec_points_on') && ec_points_on()) :
        $ptS = ec_points_settings(); $ptW = ec_points_wallet($agent); $ptBal = ec_points_balance($ptW); $ptCan = ec_points_can_spend($agent); $ptGift = function_exists('ec_points_gift_balance') ? ec_points_gift_balance($agent) : 0; $ptOff = $ptW === (int) $agent['id'] ? null : ec_agent($ptW); $ptH = ec_points_history($ptW, 15); $ptC = $ptCan && ($agent['kind'] ?? '') !== 'sahibi' ? ec_points_contrib($ptW) : []; ?>
        <div class="pkcard ptbox" id="puan">
          <h3><?php ae_e('pt_h'); ?></h3>
          <p class="ptbal"><b><?php echo esc_html(ae_t('pt_bal', number_format_i18n($ptBal), ec_plan_money(ec_points_gbp($ptBal)))); ?></b></p>
          <?php if ($ptOff) : ?><p class="note"><?php ae_e('pt_office', $ptOff['name']); ?></p><?php endif; ?>
          <?php if ($ptGift > 0) : ?><p class="note ok">🎁 <?php echo esc_html(ae_t('pt_gift', number_format_i18n($ptGift), ec_plan_money(ec_points_gbp($ptGift)))); ?></p><?php endif; ?>
          <p class="sub"><?php ae_e('pt_how', (int) $ptS['days'], (int) $ptS['earn'], (int) $ptS['bonus'], (int) $ptS['cap'], (int) $ptS['pkg_pct']); ?></p>
          <?php if (count($ptC) > 1) : ?>
            <details><summary><?php ae_e('pt_team'); ?></summary><table class="ordtable"><tbody><?php foreach ($ptC as $c) : ?><tr><td><?php echo esc_html((string) ($c['name'] ?: '—')); ?></td><td><?php echo (int) $c['n']; ?></td><td><b><?php echo (int) $c['pts']; ?></b></td></tr><?php endforeach; ?></tbody></table></details>
          <?php endif; ?>
          <?php if ($ptH) : ?>
            <details><summary><?php ae_e('pt_hist'); ?></summary><table class="ordtable"><tbody><?php foreach ($ptH as $h) : ?>
              <tr><td><?php echo esc_html(wp_date('d.m.Y', strtotime($h['created_at'] . ' UTC'))); ?></td><td><?php ae_e('pt_k_' . $h['kind']); ?><?php if ($h['listing_id']) : ?> #<?php echo (int) $h['listing_id']; ?><?php endif; ?><?php if ($h['kind'] === 'admin' && $h['note']) : ?> — <?php echo esc_html($h['note']); ?><?php endif; ?><?php if ($h['member_name'] && (int) $h['member_id'] !== (int) $agent['id']) : ?> · <?php echo esc_html($h['member_name']); ?><?php endif; ?></td><td><b class="<?php echo (int) $h['delta'] > 0 ? 'ok' : 'warn'; ?>"><?php echo ((int) $h['delta'] > 0 ? '+' : '') . (int) $h['delta']; ?></b></td></tr>
            <?php endforeach; ?></tbody></table></details>
          <?php else : ?><p class="sub"><?php ae_e('pt_none', (int) $ptS['days']); ?></p><?php endif; ?>
          <?php $ptLock = function_exists('ec_ref_locked') ? ec_ref_locked($ptW) : 0; if ($ptLock > 0) : ?><p class="sub"><?php ae_e('pt_ref_locked', number_format_i18n($ptLock)); ?></p><?php endif; ?>
          <?php if ($ptCan && ($ptOff ? $ptGift : $ptBal) > 0) : ?><label class="chk ptuse"><input type="checkbox" id="usepts"> <?php ae_e('pt_use', (int) $ptS['pkg_pct']); ?></label><?php endif; ?>
        </div>
        <?php if (function_exists('ec_ref_on') && ec_ref_on() && ($agent['kind'] ?? '') !== 'sahibi') :
          $rf = ec_ref_summary($agent, $lang); $rs = $rf['settings']; ?>
        <div class="pkcard refbox" id="davet">
          <h3><?php ae_e('ref_h'); ?></h3>
          <p class="sub"><?php ae_e('ref_how', (int) $rs['min'], (int) $rs['days'], number_format_i18n((int) $rs['pts']), ec_plan_money(ec_points_gbp((int) $rs['pts']))); ?></p>
          <p><span class="sub"><?php ae_e('ref_code'); ?></span><br><b class="copy reftxt" data-copy><?php echo esc_html($rf['code']); ?></b></p>
          <p><span class="sub"><?php ae_e('ref_link'); ?></span><br><b class="copy" data-copy style="overflow-wrap:anywhere"><?php echo esc_html($rf['url']); ?></b></p>
          <p><a class="btn sm" target="_blank" rel="noopener" href="https://wa.me/?text=<?php echo rawurlencode(ae_t('ref_wa_text', $rf['url'])); ?>"><?php ae_e('ref_wa'); ?></a></p>
          <?php if ($rf['list']) : ?>
            <details><summary><?php ae_e('ref_list'); ?> (<?php echo count($rf['list']); ?>)</summary><table class="ordtable"><tbody><?php foreach ($rf['list'] as $x) : ?><tr><td><?php echo esc_html($x['name']); ?></td><td><?php ae_e('ref_st_' . $x['status']); ?></td></tr><?php endforeach; ?></tbody></table></details>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      <?php endif; ?>
      <?php if (isset($_GET['odeme'])) : ?><p class="note <?php echo $_GET['odeme'] === 'ok' ? 'ok' : 'warn'; ?>"><?php echo $_GET['odeme'] === 'ok' ? esc_html(ae_t('pay_ok', sanitize_text_field($_GET['sip'] ?? ''))) : esc_html(ae_t('pay_fail') . (isset($_GET['mesaj']) ? ' (' . sanitize_text_field(wp_unslash($_GET['mesaj'])) . ')' : '')); ?></p><?php endif; ?>
      <?php
      $methods = function_exists('ec_payment_methods') ? ec_payment_methods() : [];
      $curCodes = array_values(array_filter(array_map(fn($x) => function_exists('ec_package_code') ? (ec_package_code((int) ($x['package_id'] ?? 0)) ?: (in_array('listing', $x['features'], true) && in_array('social', $x['features'], true) ? 'premium' : '')) : '', $subs)));
      $showcase = array_filter(ec_packages(true), fn($pk) => !empty($pk['promos']) && (float) ($pk['amount'] ?? 0) > 0);
      ?>
      <h3><?php ae_e('pk_available'); ?></h3>
      <?php if (!empty($agent['kind']) && $agent['kind'] !== 'sahibi' && function_exists('ec_launch_member') && !ec_launch_member((int) $agent['id']) && ec_launch_left_for($agent) > 0 && !$subs) : ?>
        <p class="note"><?php ae_e('pk_kurucu_wait'); ?></p>
      <?php endif; ?>
      <?php echo ae_plans_html(['mode' => 'buy', 'methods' => $methods, 'current' => $curCodes, 'who' => ($agent['kind'] ?? '') === 'sahibi' ? 'owner' : 'agent', 'upgrade' => function_exists('ec_upgrade_eligible') && ec_upgrade_eligible($agent)]); ?>
      <?php if ($canProjects) : ?>
        <h3 class="sec" id="proje-paketleri"><?php ae_e('pp_h'); ?></h3>
        <p class="sub"><?php ae_e('pp_p'); ?></p>
        <?php echo ae_plans_html(['mode' => 'buy', 'methods' => $methods, 'current' => $curCodes, 'set' => 'project']); ?>
      <?php endif; ?>
      <?php if ($showcase) : ?>
        <h3><?php ae_e('pr_showcase'); ?></h3>
        <div class="buygrid" id="buygrid" data-methods="<?php echo esc_attr(implode(',', $methods)); ?>">
          <?php foreach ($showcase as $pk) : $pr = ec_promos_parse($pk['promos'] ?? ''); ?>
            <div class="buycard">
              <b><?php echo esc_html($pk['name']); ?></b>
              <span class="sub"><?php echo (int) $pk['days']; ?> <?php ae_e('pk_days'); ?></span>
              <?php if ($pr) : ?><span class="sub">✦ <?php echo esc_html(implode(' · ', array_map(fn($k, $n) => $n . '× ' . ec_promo_name($k, $lang), array_keys($pr), $pr))); ?></span><?php endif; ?>
              <span class="price"><?php echo esc_html(ec_plan_money((float) $pk['amount'])); ?></span>
              <?php if (in_array('bank', $methods, true) && function_exists('ec_try_equiv') && ($t = ec_try_equiv((float) $pk['amount'], $pk['currency'] ?? 'GBP')[0]) > 0) : ?><small class="pltl"><?php echo esc_html(ae_t('pay_tl_eq', ec_tl_money($t))); ?></small><?php endif; ?>
              <div class="row">
                <?php if (in_array('card', $methods, true)) : ?><button type="button" class="btn sm" data-buy="<?php echo (int) $pk['id']; ?>" data-method="card">💳 <?php ae_e('pay_card'); ?></button><?php endif; ?>
                <?php if (in_array('bank', $methods, true)) : ?><button type="button" class="ghost sm" data-buy="<?php echo (int) $pk['id']; ?>" data-method="bank">🏦 <?php ae_e('pay_bank'); ?></button><?php endif; ?>
                <?php if (!empty($ptCan) && function_exists('ec_points_quote') && ($q = ec_points_quote($agent, $pk)) && $q[2]) : ?><button type="button" class="btn sm" data-buy="<?php echo (int) $pk['id']; ?>" data-method="points"><?php ae_e('pt_buy', number_format_i18n($q[0])); ?></button><?php endif; ?>
                <?php $cw = preg_replace('/\D/', '', (string) (get_option('ec_contact')['whatsapp'] ?? '')); if (!$methods && $cw) : ?><a class="ghost sm" href="https://wa.me/<?php echo esc_attr($cw); ?>?text=<?php echo esc_attr(rawurlencode(ae_t('pk_want', $pk['name']))); ?>" target="_blank" rel="noopener"><?php ae_e('pk_buy'); ?></a><?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div class="bankbox panel" id="bankbox" hidden></div>
      <?php $orders = function_exists('ec_orders_for') ? ec_orders_for((int) $agent['id']) : []; if ($orders) : ?>
        <h3><?php ae_e('pay_orders'); ?></h3>
        <?php $bi = function_exists('ec_bank_info') ? ec_bank_info() : []; ?>
        <table class="ordtable"><tbody>
          <?php foreach ($orders as $o) : $open = $o['method'] === 'bank' && in_array($o['status'], ['pending', 'review'], true); ?>
            <tr><td><code><?php echo esc_html($o['ref']); ?></code></td><td><?php echo esc_html((string) $o['package']); ?></td><td><?php echo esc_html(number_format($o['amount'], 2, ',', '.') . ' ' . $o['currency']); ?><?php if (!empty($o['amount_try'])) : ?><br><b><?php echo esc_html(ec_tl_money((float) $o['amount_try'])); ?></b><?php endif; ?></td><td><?php ae_e('pay_st_' . $o['status']); ?></td>
              <td><?php if ($open) : ?><label class="ghost sm filebtn">📎 <?php ae_e($o['receipt'] ? 'pay_receipt_again' : 'pay_receipt'); ?><input type="file" accept="image/*,application/pdf" data-receipt="<?php echo (int) $o['id']; ?>" hidden></label><?php endif; ?></td></tr>
            <?php if ($open && $o['status'] === 'pending' && !empty($bi['iban'])) : ?>
              <tr class="ordbank"><td colspan="5"><details><summary>🏦 <?php ae_e('pay_bank_info'); ?></summary>
                <div class="bankgrid">
                  <?php if ($bi['bank']) : ?><p><span class="sub"><?php echo esc_html($bi['bank']); ?></span></p><?php endif; ?>
                  <p><span class="sub"><?php ae_e('pay_holder'); ?></span><br><b class="copy"><?php echo esc_html($bi['holder']); ?></b></p>
                  <p><span class="sub"><?php ae_e('pay_iban'); ?></span><br><b class="copy" data-copy><?php echo esc_html($bi['iban']); ?></b></p>
                  <p><span class="sub"><?php ae_e('pay_send'); ?></span><br><b class="copy"><?php echo esc_html(!empty($o['amount_try']) ? ec_tl_money((float) $o['amount_try']) : number_format($o['amount'], 2, ',', '.') . ' ' . $o['currency']); ?></b></p>
                  <p class="refbox"><span class="sub"><?php ae_e('pay_ref_code'); ?></span><br><b class="copy reftxt" data-copy><?php echo esc_html($o['ref']); ?></b><br><span class="sub"><?php ae_e('pay_ref_hint'); ?></span></p>
                </div></details></td></tr>
            <?php endif; ?>
          <?php endforeach; ?>
        </tbody></table>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($tab === 'sosyal') : $accs = ec_social_accounts((int) $agent['id']); $recent = ec_social_recent((int) $agent['id'], 20); ?>
    <div class="panel form" id="socialbox">
      <h2><?php ae_e('p_social'); ?></h2>
      <?php if (!$canSocial) : ?>
        <p class="note"><?php ae_e('so_locked'); ?> <a href="<?php echo $url('paket'); ?>"><?php ae_e('p_package'); ?> →</a></p>
      <?php endif; ?>
      <h3><?php ae_e('so_accounts'); ?></h3>
      <?php if ($accs) : ?>
        <ul class="soacc"><?php foreach ($accs as $ac) : ?><li><?php echo $ac['status'] === 'ok' ? '✅' : '⛔'; ?> <b>Facebook:</b> <?php echo esc_html($ac['page_name']); ?><?php if ($ac['ig_username']) : ?> · <b>Instagram:</b> @<?php echo esc_html($ac['ig_username']); ?><?php endif; ?><?php if ($ac['status'] !== 'ok') : ?> <span class="sub">— <?php ae_e('so_broken'); ?></span><?php endif; ?></li><?php endforeach; ?></ul>
      <?php else : ?>
        <p class="sub"><?php ae_e('so_none'); ?></p>
        <ol class="tgsteps"><li><?php ae_e('so_step1'); ?></li><li><?php ae_e('so_step2'); ?></li><li><?php ae_e('so_step3'); ?></li></ol>
      <?php endif; ?>
      <h3><?php ae_e('so_settings'); ?></h3>
      <label class="chk"><input type="checkbox" name="auto" <?php checked((int) $agent['social_auto'], 1); ?>> <?php ae_e('so_auto'); ?></label>
      <label><?php ae_e('so_lang'); ?>
        <select name="lang"><?php foreach (['tr' => 'Türkçe', 'en' => 'English', 'ru' => 'Русский', 'tr+en' => 'Türkçe + English', 'all' => 'TR + EN + RU'] as $k => $n) : ?><option value="<?php echo $k; ?>" <?php selected($agent['social_lang'], $k); ?>><?php echo esc_html($n); ?></option><?php endforeach; ?></select></label>
      <label><?php ae_e('so_sign'); ?><input name="sign" maxlength="200" value="<?php echo esc_attr((string) $agent['social_sign']); ?>" placeholder="<?php echo esc_attr($agent['name'] . ($agent['phone'] ? ' · 📞 ' . $agent['phone'] : '')); ?>"></label>
      <p class="formmsg" role="status"></p>
      <button class="btn" type="button" id="sosave"><?php ae_e('pr_save'); ?></button>
      <?php if ($recent) : ?>
        <h3><?php ae_e('so_recent'); ?></h3>
        <ul class="sorecent"><?php foreach ($recent as $r) : ?><li><span class="st st-<?php echo $r['status'] === 'done' ? 'published' : ($r['status'] === 'queued' ? 'pending' : 'rejected'); ?>"><?php echo esc_html(ae_t('so_st_' . $r['status'])); ?></span> #<?php echo (int) $r['listing_id']; ?> · <?php echo $r['network'] === 'instagram' ? 'Instagram' : 'Facebook'; ?> · <span class="sub"><?php echo esc_html(get_date_from_gmt($r['updated_at'], 'd.m H:i')); ?></span><?php if ($r['permalink']) : ?> · <a href="<?php echo esc_url($r['permalink']); ?>" target="_blank" rel="noopener"><?php ae_e('act_view'); ?> ↗</a><?php endif; ?><?php if ($r['error'] && $r['status'] !== 'done') : ?><div class="sub"><?php echo esc_html($r['error']); ?></div><?php endif; ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($tab === 'sitem') :
      $wcode = function_exists('ec_widget_code') ? ec_widget_code($agent, $lang) : '';
      $xs = function_exists('ec_xml_get') ? ec_xml_public(ec_xml_get((int) $agent['id'])) : null; ?>
    <div class="panel form" id="sitebox">
      <h2><?php ae_e('st_title'); ?></h2>
      <p><?php ae_e('st_intro'); ?></p>
      <?php if (empty($agent['slug'])) : ?><p class="note"><?php ae_e('st_noslug'); ?> <a href="<?php echo $url('profil'); ?>"><?php ae_e('p_profile'); ?> →</a></p><?php endif; ?>
      <label><?php ae_e('st_code'); ?><textarea id="wcode" rows="3" readonly spellcheck="false" style="font-family:monospace;font-size:13px"><?php echo esc_textarea($wcode); ?></textarea></label>
      <div class="row"><button class="btn" type="button" id="wcopy" data-ok="<?php echo esc_attr(ae_t('st_copied')); ?>"><?php ae_e('st_copy'); ?></button></div>
      <ul class="sub stopts"><li><code>data-dil="en"</code> — <?php ae_e('st_opt_lang'); ?></li><li><code>data-tur="sale"</code> / <code>"rent"</code> / <code>"daily"</code> — <?php ae_e('st_opt_mode'); ?></li><li><code>data-para="EUR"</code> — <?php ae_e('st_opt_cur'); ?></li><li><code>data-adet="6"</code> — <?php ae_e('st_opt_n'); ?></li></ul>
      <p class="sub"><?php ae_e('st_how'); ?></p>
      <h3><?php ae_e('st_preview'); ?></h3>
      <div class="wprev"><?php echo $wcode; // phpcs:ignore -- kendi kodumuz ?></div>

      <h2 style="margin-top:28px"><?php ae_e('xm_title'); ?></h2>
      <p><?php ae_e('xm_intro'); ?></p>
      <form id="xmlform">
        <label><?php ae_e('xm_url'); ?><input name="url" type="url" placeholder="https://.../ilanlar.xml" value="<?php echo esc_attr($xs['url'] ?? ''); ?>"></label>
        <label class="chk"><input type="checkbox" name="consent" <?php checked(!empty($xs['on'])); ?>> <?php ae_e('xm_consent'); ?></label>
        <p class="formmsg" role="status"></p>
        <div class="row"><button class="btn" type="submit"><?php ae_e('pr_save'); ?></button><?php if (!empty($xs['on'])) : ?> <button class="ghost" type="button" id="xmcheck"><?php ae_e('xm_check'); ?></button><?php endif; ?></div>
      </form>
      <?php if ($xs && $xs['on']) : ?>
        <ul class="xmstat">
          <li><?php ae_e('xm_last'); ?>: <b><?php echo $xs['last_fetch'] ? esc_html(get_date_from_gmt($xs['last_fetch'], 'd.m.Y H:i')) : '—'; ?></b></li>
          <li><?php ae_e('xm_found'); ?>: <b><?php echo (int) $xs['found']; ?></b> · <?php ae_e('xm_imported'); ?>: <b><?php echo (int) $xs['imported']; ?></b> · <?php ae_e('xm_queue'); ?>: <b><?php echo (int) $xs['queue']; ?></b></li>
          <?php if ($xs['last_error']) : ?><li class="err">⚠ <?php echo esc_html($xs['last_error']); ?></li><?php endif; ?>
          <?php foreach (array_slice($xs['failed'], 0, 10) as $f) : ?><li class="sub">#<?php echo esc_html($f['ref']); ?>: <?php echo esc_html($f['error']); ?><?php if ($f['listing']) : ?> · <a href="<?php echo $url('ilan', ['id' => (int) $f['listing']]); ?>"><?php ae_e('act_edit'); ?></a><?php endif; ?></li><?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <p class="sub"><?php ae_e('xm_rules'); ?></p>
    </div>
  <?php endif; ?>

  <?php if ($tab === 'profil') :
      $soc = $agent['socials'] ? (array) json_decode($agent['socials'], true) : []; ?>
    <?php if (in_array($agent['kind'], ['ofis', 'insaat', 'danisman'], true) && empty($agent['parent_id']) && function_exists('ec_verify_office_kinds')) : ?>
    <div class="panel ovbox" id="dogrulama">
      <h2>✔ <?php ae_e('ov_h'); ?></h2>
      <?php if (!empty($agent['verified'])) : ?><p class="note ok"><?php ae_e('ov_done'); ?></p>
      <?php elseif (ec_verify_office_pending((int) $agent['id'])) : ?><p class="note"><?php ae_e('ov_pending'); ?></p>
      <?php else : ?>
        <p class="sub"><?php ae_e('ov_how'); ?></p>
        <div class="fg two">
          <label><?php ae_e('ov_kind'); ?><select id="ovkind"><?php foreach (['ruhsat', 'birlik', 'sirket'] as $k) : ?><option value="<?php echo $k; ?>"><?php ae_e('ov_k_' . $k); ?></option><?php endforeach; ?></select></label>
          <label class="ghost filebtn"><?php ae_e('ov_upload'); ?><input type="file" id="ovfile" accept="image/jpeg,image/png,image/webp,application/pdf" hidden></label>
        </div>
        <p class="sub"><?php ae_e('ov_privacy'); ?></p>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <form class="panel form" id="profileform">
      <div class="logorow">
        <div class="logoprev" id="logoprev"><?php echo !empty($agent['logo_path']) ? '<img src="' . esc_url(ec_image_urls($agent['logo_path'])['small']) . '" alt="">' : AE_ICON; ?></div>
        <label class="ghost filebtn"><?php ae_e('pr_logo'); ?><input type="file" id="logofile" accept="image/jpeg,image/png,image/webp" hidden></label>
      </div>
      <div class="fg two">
        <label><?php ae_e(in_array($agent['kind'], ['ofis', 'insaat'], true) ? 'company_name' : 'full_name'); ?><input name="name" required value="<?php echo esc_attr($agent['name']); ?>"></label>
        <?php if ($agent['kind'] !== 'sahibi') : ?><label><?php ae_e('pf_title'); ?><input name="title" maxlength="80" placeholder="<?php ae_e('pf_title_ph'); ?>" value="<?php echo esc_attr((string) ($agent['title'] ?? '')); ?>"></label><?php endif; ?>
        <?php if (in_array($agent['kind'], ['ofis', 'insaat'], true)) : ?><label><?php ae_e('reg_contact'); ?><input name="contact_person" value="<?php echo esc_attr((string) $agent['contact_person']); ?>"></label><?php endif; ?>
        <label><?php ae_e('reg_phone'); ?><input name="phone" type="tel" value="<?php echo esc_attr((string) $agent['phone']); ?>"></label>
        <label>WhatsApp<input name="whatsapp" type="tel" value="<?php echo esc_attr((string) $agent['whatsapp']); ?>"></label>
        <label><?php ae_e('city'); ?><select name="city"><option value=""></option><?php foreach (ec_cities() as $ck => $c) : ?><option value="<?php echo esc_attr($ck); ?>" <?php selected($agent['city'], $ck); ?>><?php echo esc_html($c['name'][$lang]); ?></option><?php endforeach; ?></select></label>
        <label><?php ae_e('pr_address'); ?><input name="address" value="<?php echo esc_attr((string) $agent['address']); ?>"></label>
        <label><?php ae_e('pr_website'); ?><input name="website" type="url" placeholder="https://" value="<?php echo esc_attr((string) $agent['website']); ?>"></label>
        <label><?php ae_e('pr_license'); ?><input name="license_no" value="<?php echo esc_attr((string) $agent['license_no']); ?>"></label>
        <label class="wide"><?php ae_e('pr_bio'); ?><textarea name="bio" rows="4"><?php echo esc_textarea((string) $agent['bio']); ?></textarea></label>
        <label class="wide"><?php ae_e('pr_slug'); ?>
          <span class="slugrow"><span class="sub"><?php echo esc_html(get_option('ec_subdomains') ? '' : trailingslashit(home_url('/' . $lang . '/' . ec_sections()['office'][$lang]))); ?></span><input name="slug" pattern="[a-z0-9-]{2,40}" value="<?php echo esc_attr((string) $agent['slug']); ?>"><span class="sub"><?php echo esc_html(get_option('ec_subdomains') ? '.' . preg_replace('/^www\./', '', (string) wp_parse_url(home_url('/'), PHP_URL_HOST)) : '/'); ?></span></span></label>
      </div>
      <h3><?php ae_e('pr_socials'); ?></h3>
      <div class="fg two">
        <?php foreach (ec_social_networks() as $k => [$n, $ph]) : ?>
          <label><?php echo esc_html($n); ?><input name="socials[<?php echo esc_attr($k); ?>]" placeholder="<?php echo esc_attr($ph); ?>" value="<?php echo esc_attr($soc[$k] ?? ''); ?>"></label>
        <?php endforeach; ?>
      </div>
      <p class="formmsg" role="status"></p>
      <div class="row"><button class="btn" type="submit"><?php ae_e('pr_save'); ?></button><?php if (!empty($agent['slug'])) : ?><a class="ghost" target="_blank" href="<?php echo esc_url(ec_url_office($agent['slug'])); ?>"><?php ae_e('pr_view_showcase'); ?> ↗</a><?php endif; ?></div>
    </form>
  <?php endif; ?>

  <?php if ($tab === 'bildirim') : $ntDev = ec_notify_devices((int) $agent['id']); ?>
    <div class="panel form ntbox" id="ntbox">
      <h2>🔔 <?php ae_e('nt_tab'); ?></h2>
      <p><?php ae_e('nt_intro'); ?></p>
      <h3><?php ae_e('nt_dev_h'); ?></h3>
      <p class="ntstate" id="ntstate" role="status"></p>
      <div class="ntact">
        <button type="button" class="btn" data-nt="on" hidden>🔔 <?php ae_e('nt_on_btn'); ?></button>
        <button type="button" class="btn" data-nt="test" hidden><?php ae_e('nt_test'); ?></button>
        <button type="button" class="ghost" data-nt="off" hidden><?php ae_e('nt_off_btn'); ?></button>
      </div>
      <p class="formmsg" id="ntmsg" role="status"></p>
      <div id="ntios" hidden>
        <h3><?php ae_e('nt_ios_h'); ?></h3>
        <ol class="tgsteps"><li><?php ae_e('nt_ios1'); ?></li><li><?php ae_e('nt_ios2'); ?></li><li><?php ae_e('nt_ios3'); ?></li></ol>
      </div>
      <h3><?php ae_e('nt_ch_h'); ?></h3>
      <ul class="ntch">
        <li><span>📱 <?php ae_e('nt_ch_app'); ?></span><b id="ntdev"><?php echo esc_html($ntDev ? ae_t('nt_ch_devs', (string) $ntDev) : ae_t('nt_ch_none')); ?></b></li>
        <li><span>✉️ <?php ae_e('nt_ch_mail'); ?></span><b dir="ltr"><?php echo esc_html($agent['email'] ?: '—'); ?></b></li>
        <li><span>✈ <?php ae_e('nt_ch_tg'); ?></span><?php if (!empty($agent['telegram_chat_id'])) : ?><b><?php ae_e('nt_ch_tgon'); ?></b><?php else : ?><a href="<?php echo $url('telegram'); ?>"><?php ae_e('tg_connect'); ?></a><?php endif; ?></li>
      </ul>
      <h3><?php ae_e('nt_what_h'); ?></h3>
      <ul class="ntwhat"><?php foreach (explode(' · ', ae_t('nt_what')) as $w) : ?><li><?php echo esc_html($w); ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <?php if ($tab === 'telegram') :
      $bot = (string) (get_option('ec_telegram')['bot'] ?? ''); ?>
    <div class="panel form" id="tgbox" data-bot="<?php echo esc_attr($bot); ?>">
      <h2><?php ae_e('tg_title'); ?></h2>
      <p><?php ae_e('tg_how'); ?></p>
      <fieldset class="tgq">
        <legend><?php ae_e('tg_question'); ?></legend>
        <label class="chk"><input type="radio" name="telegram_opt_in" value="1" <?php checked((int) $agent['telegram_opt_in'], 1); ?>> <?php ae_e('yes'); ?></label>
        <label class="chk"><input type="radio" name="telegram_opt_in" value="0" <?php checked((int) $agent['telegram_opt_in'], 0); ?>> <?php ae_e('no'); ?></label>
      </fieldset>
      <div id="tgmore" <?php echo $agent['telegram_opt_in'] ? '' : 'hidden'; ?>>
        <?php if ($agent['telegram_chat_id']) : ?>
          <p class="okmsg"><?php ae_e('tg_connected', $agent['telegram_username'] ? '@' . $agent['telegram_username'] : '✔'); ?></p>
          <ol class="tgsteps"><li><?php ae_e('tg_step1'); ?></li><li><?php ae_e('tg_step2'); ?></li><li><?php ae_e('tg_step3'); ?></li></ol>
          <?php if ($bot) : ?><p><a class="btn" href="https://t.me/<?php echo esc_attr($bot); ?>" target="_blank" rel="noopener">✈ @<?php echo esc_html($bot); ?></a> <button class="ghost" type="button" id="tgrelink"><?php ae_e('tg_relink'); ?></button></p><p class="sub" id="tgout"></p><?php endif; ?>
        <?php elseif ($bot) : ?>
          <button class="btn" type="button" id="tgconnect">✈ <?php ae_e('tg_connect'); ?></button>
          <p class="sub" id="tgout"></p>
        <?php else : ?>
          <p class="note"><?php ae_e('tg_bot_soon'); ?></p>
        <?php endif; ?>
      </div>
      <p class="formmsg" role="status"></p>
    </div>
  <?php endif; ?>
</main>
<?php
get_footer();
