<?php
/** Ofis vitrini: /tr/ofis/{kisa-ad}/ veya ofis-adi.alanadi.com */
if (!defined('ABSPATH')) {
    exit;
}
$lang = ec_lang();
$o = ec_agent_public($GLOBALS['ec_current_office']);
$kind = ec_member_kinds()[$o['kind']]['name'][$lang] ?? '';
$alts = [];
foreach (EC_LANGS as $l) {
    $alts[$l] = ec_url_office($o['slug'], $l);
}
$ornek = function_exists('ec_seo_is_demo') && ec_seo_is_demo('office', (int) $o['id']);
ae_seo([
    'title' => $o['name'] . ' – ' . ($o['city'] ? ec_city_name($o['city'], $lang) . ' ' : '') . $kind,
    'description' => ($ornek ? ae_t('demo_firm') . ': ' : '') . ($o['bio'] ?: sprintf([
        'tr' => '%1$s – %2$s. Satılık ve kiralık ilanları, iletişim bilgileri ve ekibi AdaCasa\'da.',
        'en' => '%1$s – %2$s. Properties for sale and rent, contact details and team on AdaCasa.',
        'ru' => '%1$s – %2$s. Объекты на продажу и в аренду, контакты и команда на AdaCasa.',
        'de' => '%1$s – %2$s. Immobilien zum Kauf und zur Miete, Kontaktdaten und Team auf AdaCasa.',
        'ar' => '%1$s – %2$s. عقارات للبيع والإيجار وبيانات التواصل والفريق على AdaCasa.',
    ][$lang] ?? '%1$s – %2$s.', $o['name'], trim(($o['city'] ? ec_city_name($o['city'], $lang) . ' ' : '') . $kind))),
    'canonical' => $alts[$lang],
    'alternates' => $alts,
    'image' => $o['logo']['large'] ?? '',
    'noindex' => (bool) array_intersect(array_keys($_GET), ['t', 'tip', 'sehir', 'oda', 'sirala', 'sayfa']) ?: null,
    'jsonld' => $ornek ? null : array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'RealEstateAgent',
        'name' => $o['name'],
        'url' => $alts[$lang],
        'telephone' => $o['phone'] ? ae_tel_intl((string) $o['phone']) : null,
        'image' => $o['logo']['large'] ?? null,
        'address' => $o['city'] ? ['@type' => 'PostalAddress', 'addressLocality' => ec_city_name($o['city'], $lang), 'addressCountry' => 'CY'] : null,
        'sameAs' => array_values($o['socials']) ?: null,
        'jobTitle' => $o['title'] ?: null,
        'parentOrganization' => $o['team_of'] && $o['team_of']['url'] ? ['@type' => 'RealEstateAgent', 'name' => $o['team_of']['name'], 'url' => $o['team_of']['url']] : null,
    ]),
]);
$raw = $GLOBALS['ec_current_office'];
$st = function_exists('ec_profile_stats') ? ec_profile_stats((int) $o['id']) : ['active' => 0, 'by' => ['sale' => 0, 'rent' => 0, 'daily' => 0], 'views' => 0];
$isOffice = in_array($o['kind'], ['ofis', 'insaat'], true);
$team = [];
if ($isOffice && function_exists('ec_team_members')) {
    $team = array_values(array_filter(ec_team_members((int) $o['id']), fn($m) => $m['status'] === 'active' && !empty($m['slug'])));
}
$parent = (!$isOffice && !empty($raw['parent_id']) && function_exists('ec_team_parent')) ? ec_team_parent($raw) : null;

// Liste süzgeçleri (adres parametreleri)
$tab = in_array($_GET['t'] ?? '', ec_modes(), true) ? $_GET['t'] : '';
$ptypes = ec_property_types();
$tip = isset($ptypes[$_GET['tip'] ?? '']) ? $_GET['tip'] : '';
$sehir = isset(ec_cities()[$_GET['sehir'] ?? '']) ? $_GET['sehir'] : '';
$oda = preg_match('/^\d\+\d$|^studio$/', (string) ($_GET['oda'] ?? '')) ? $_GET['oda'] : '';
$sirala = in_array($_GET['sirala'] ?? '', ['new', 'price_asc', 'price_desc', 'area_desc'], true) ? $_GET['sirala'] : 'new';
$pg = max(1, (int) ($_GET['sayfa'] ?? 1));
$flt = array_filter(['owner_id' => $o['id'], 'mode' => $tab, 'ptype' => $tip, 'city' => $sehir, 'rooms' => $oda, 'sort' => $sirala]);
$res = ec_listing_search($flt, $lang, $pg, 24);
$projects = ec_projects($lang, 12, $o['id']);
$wa = ec_wa_num($o['whatsapp']);
$base = $alts[$lang];
$qs = array_filter(['t' => $tab, 'tip' => $tip, 'sehir' => $sehir, 'oda' => $oda, 'sirala' => $sirala === 'new' ? '' : $sirala]);
$link = fn(array $ch) => add_query_arg(array_filter(array_merge($qs, $ch)), $base) . '#ilanlar';
$filtersOn = $tip || $sehir || $oda;
$since = $o['created_at'] ? wp_date('Y', strtotime($o['created_at'] . ' UTC')) : '';
$sub = trim($o['title'] ?: $kind);
$GLOBALS['ae_eager_cards'] = 0;
get_header();
?>
<section class="pfhero">
  <div class="pfin">
    <div class="pfphoto"><?php echo $o['logo'] ? '<img src="' . esc_url($o['logo']['large']) . '" alt="' . esc_attr($o['name']) . '" width="220" height="220" fetchpriority="high">' : '<span>' . esc_html(mb_substr($o['name'], 0, 1)) . '</span>'; ?></div>
    <div class="pfmain">
      <p class="pfkind"><?php echo esc_html($kind); ?><?php if ($o['city']) : ?> · <?php echo esc_html(ec_city_name($o['city'], $lang)); ?><?php endif; ?></p>
      <h1><?php echo esc_html($o['name']); ?></h1>
      <?php if ($o['title'] && $o['title'] !== $kind) : ?><p class="pftitle"><?php echo esc_html($o['title']); ?></p><?php endif; ?>
      <p class="pfbadges">
        <?php if ($ornek) : ?><span class="vbadge"><?php ae_e('demo_firm'); ?></span><?php elseif ($o['verified']) : ?><span class="vbadge" title="<?php ae_e('of_verified_t'); ?>">✔ <?php ae_e('of_verified'); ?></span><?php endif; ?>
        <?php if (!empty($o['kurucu'])) : ?><span class="kbadge">🏅 <?php ae_e('kurucu_badge'); ?></span><?php endif; ?>
      </p>
      <?php if ($parent) : $pp = ec_agent_public($parent); ?>
        <a class="pforg" href="<?php echo esc_url((string) $pp['url']); ?>">
          <span class="pforg-l"><?php echo $pp['logo'] ? '<img src="' . esc_url($pp['logo']['small']) . '" alt="" width="40" height="40" loading="lazy">' : esc_html(mb_substr($pp['name'], 0, 1)); ?></span>
          <span><small><?php ae_e('pf_team_of'); ?></small><b><?php echo esc_html($pp['name']); ?></b><?php if ($pp['city']) : ?><small><?php echo ae_icon('pin', 13); ?> <?php echo esc_html(ec_city_name($pp['city'], $lang)); ?></small><?php endif; ?></span>
        </a>
      <?php endif; ?>
      <div class="pfact">
        <?php if ($wa) : ?><a class="pfb pf-wa" href="https://wa.me/<?php echo esc_attr($wa); ?>?text=<?php echo rawurlencode(ae_t('lead_default_agent', $o['name'])); ?>" target="_blank" rel="noopener" data-track="wa"><?php echo ae_icon('chat', 18); ?> WhatsApp</a><?php endif; ?>
        <?php if ($o['phone']) : ?><a class="pfb pf-tel" href="tel:<?php echo esc_attr(ae_tel_intl((string) $o['phone'])); ?>" data-track="tel"><?php echo ae_icon('phone', 18); ?> <?php ae_e('pf_call'); ?></a><?php endif; ?>
        <button type="button" class="pfb pf-msg" data-open="pfmsg"><?php echo ae_icon('mail', 18); ?> <?php ae_e('pf_msg'); ?></button>
      </div>
      <?php echo ae_social_icons(array_merge($o['socials'], $o['website'] ? ['website' => $o['website']] : []), 'socials pfsoc'); ?>
      <?php // 1.43: ekip daveti / katılma isteği — yalnız ilgili üyeye görünür (ec_rel ipucu çerezi, asıl denetim panelde)
      $pfRaw = $GLOBALS['ec_current_office'];
      $pfLead = function_exists('ec_team_can_lead') && ec_team_can_lead($pfRaw);
      $pfFree = $pfRaw['kind'] === 'danisman' && empty($pfRaw['parent_id']);
      if ($pfLead || $pfFree) : ?>
        <div class="pfteamcta" hidden data-id="<?php echo (int) $o['id']; ?>" data-mode="<?php echo $pfLead ? 'office' : 'agent'; ?>">
          <?php if ($pfLead) : ?><a class="pfb pf-join" href="<?php echo esc_url(add_query_arg('katil', (int) $o['id'], ec_url_section('panel', $lang))); ?>"><?php echo ae_icon('users', 18); ?> <?php ae_e('tm_join_btn'); ?></a>
          <?php else : ?><a class="pfb pf-join" href="<?php echo esc_url(add_query_arg(['bolum' => 'ekip', 'davet_uye' => (int) $o['id']], ec_url_section('panel', $lang))); ?>"><?php echo ae_icon('users', 18); ?> <?php ae_e('tm_invite_btn'); ?></a><?php endif; ?>
        </div>
        <script>(function(){var b=document.querySelector('.pfteamcta');if(!b)return;var m=(document.cookie.match(/(?:^|; )ec_rel=([^;]*)/)||[])[1]||'';m=decodeURIComponent(m);var t=m.charAt(0),id=+m.slice(2);if(!t||id===+b.dataset.id)return;if((b.dataset.mode==='office'&&t==='d')||(b.dataset.mode==='agent'&&t==='o'))b.hidden=false;})();</script>
      <?php endif; ?>
    </div>
  </div>
</section>
<main id="main" class="main pfpage">
  <?php if ($ornek) : ?><p class="demonote"><span class="xbadge st"><?php ae_e('demo_firm'); ?></span> <?php ae_e('demo_fnote'); ?></p><?php endif; ?>
  <div class="pfstats">
    <div class="pfstat"><span class="pfi pfi-g"><?php echo ae_icon('home', 26); ?></span><div><b><?php echo number_format_i18n($st['active']); ?></b><span><?php ae_e('pf_active'); ?></span></div></div>
    <?php if ($st['views'] >= 50) : ?>
      <div class="pfstat"><span class="pfi pfi-b"><?php echo ae_icon('eye', 26); ?></span><div><b><?php echo number_format_i18n($st['views']); ?></b><span><?php ae_e('pf_views'); ?></span></div></div>
    <?php else : ?>
      <div class="pfstat"><span class="pfi pfi-b"><?php echo ae_icon('grid', 26); ?></span><div><b class="pfmix"><?php foreach (['sale', 'rent', 'daily'] as $m) : ?><span><?php echo (int) $st['by'][$m]; ?> <small><?php ae_e($m); ?></small></span><?php endforeach; ?></b><span><?php ae_e('pf_mix'); ?></span></div></div>
    <?php endif; ?>
    <div class="pfstat"><span class="pfi pfi-y"><?php echo ae_icon('award', 26); ?></span><div>
      <b class="pfsm"><?php echo $ornek ? esc_html(ae_t('demo_firm')) : ($o['verified'] ? '✔ ' . esc_html(ae_t('of_verified')) : (!empty($o['kurucu']) ? '🏅 ' . esc_html(ae_t('kurucu_badge')) : esc_html(ae_t('pf_member')))); ?></b>
      <span><?php echo $since ? esc_html(ae_t('pf_since', $since)) : esc_html(ae_t('pf_member')); ?></span>
    </div></div>
  </div>

  <?php if ($o['bio']) : ?><section class="panel pfbio"><h2><?php ae_e('pr_bio'); ?></h2><div class="desc"><?php echo wpautop(esc_html($o['bio'])); ?></div></section><?php endif; ?>

  <?php if ($team) : ?>
    <h2 class="sec"><?php echo ae_icon('users', 22); ?> <?php ae_e('pf_team'); ?></h2>
    <div class="pfteam">
      <?php foreach ($team as $m) : $mp = ec_agent_public($m); ?>
        <a class="pfmem" href="<?php echo esc_url((string) $mp['url']); ?>">
          <span class="pfmem-p"><?php echo $mp['logo'] ? '<img src="' . esc_url($mp['logo']['small']) . '" alt="" width="64" height="64" loading="lazy">' : esc_html(mb_substr($mp['name'], 0, 1)); ?></span>
          <b><?php echo esc_html($mp['name']); ?></b>
          <small><?php echo esc_html($mp['title'] ?: (ec_member_kinds()[$mp['kind']]['name'][$lang] ?? '')); ?></small>
          <small class="pfmem-n"><?php echo esc_html(ae_t('pf_listings_n', (int) $m['live'])); ?></small>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($projects) : ?>
    <h2 class="sec"><?php ae_e('of_projects'); ?></h2>
    <div class="grid"><?php foreach ($projects as $p) {
        echo ae_project_card($p);
    } ?></div>
  <?php endif; ?>

  <h2 class="sec" id="ilanlar"><?php ae_e('pf_active_h'); ?> <span class="sub">(<?php echo (int) $st['active']; ?>)</span></h2>
  <nav class="pftabs" aria-label="<?php ae_e('pf_active_h'); ?>">
    <a href="<?php echo esc_url($link(['t' => '', 'sayfa' => ''])); ?>" class="<?php echo $tab === '' ? 'on' : ''; ?>"<?php echo $tab === '' ? ' aria-current="page"' : ''; ?>><?php ae_e('pf_all'); ?> <span><?php echo (int) $st['active']; ?></span></a>
    <?php foreach (['sale', 'rent', 'daily'] as $m) : if (!$st['by'][$m] && $tab !== $m) {
        continue;
    } ?>
      <a href="<?php echo esc_url($link(['t' => $m])); ?>" class="<?php echo $tab === $m ? 'on' : ''; ?>"<?php echo $tab === $m ? ' aria-current="page"' : ''; ?> rel="nofollow"><?php ae_e($m); ?> <span><?php echo (int) $st['by'][$m]; ?></span></a>
    <?php endforeach; ?>
  </nav>
  <form class="pftools" method="get" action="<?php echo esc_url($base); ?>#ilanlar">
    <?php if ($tab) : ?><input type="hidden" name="t" value="<?php echo esc_attr($tab); ?>"><?php endif; ?>
    <details class="pffilter"<?php echo $filtersOn ? ' open' : ''; ?>>
      <summary class="ghost"><?php echo ae_icon('sliders', 18); ?> <?php ae_e('pf_filter'); ?><?php if ($filtersOn) : ?> <span class="dot"></span><?php endif; ?></summary>
      <div class="pffg">
        <label><?php ae_e('property_type'); ?><select name="tip"><option value=""><?php ae_e('all'); ?></option><?php foreach ($ptypes as $pk => $pt) : ?><option value="<?php echo esc_attr($pk); ?>" <?php selected($tip, $pk); ?>><?php echo esc_html($pt['name'][$lang] ?? $pt['name']['tr']); ?></option><?php endforeach; ?></select></label>
        <label><?php ae_e('city'); ?><select name="sehir"><option value=""><?php ae_e('all'); ?></option><?php foreach (ec_cities() as $ck => $c) : ?><option value="<?php echo esc_attr($ck); ?>" <?php selected($sehir, $ck); ?>><?php echo esc_html($c['name'][$lang] ?? $c['name']['tr']); ?></option><?php endforeach; ?></select></label>
        <label><?php ae_e('rooms'); ?><select name="oda"><option value=""><?php ae_e('all'); ?></option><?php foreach (['1+0', '1+1', '2+1', '3+1', '4+1', '5+1'] as $r) : ?><option value="<?php echo esc_attr($r); ?>" <?php selected($oda, $r); ?>><?php echo esc_html(ae_ltr($r)); ?></option><?php endforeach; ?></select></label>
        <div class="pfbtns"><button class="btn" type="submit"><?php ae_e('pf_apply'); ?></button><?php if ($filtersOn) : ?><a class="ghost" href="<?php echo esc_url($link(['tip' => '', 'sehir' => '', 'oda' => '', 'sayfa' => ''])); ?>"><?php ae_e('pf_clear'); ?></a><?php endif; ?></div>
      </div>
    </details>
    <label class="pfsort"><?php echo ae_icon('sort', 18); ?><span class="vh"><?php ae_e('sort'); ?></span>
      <select name="sirala" onchange="this.form.submit()"><?php foreach (['new', 'price_asc', 'price_desc', 'area_desc'] as $so) : ?><option value="<?php echo $so; ?>" <?php selected($sirala, $so); ?>><?php ae_e('sort_' . $so); ?></option><?php endforeach; ?></select>
    </label>
  </form>
  <div class="grid">
    <?php foreach ($res['items'] as $a) {
        echo ae_card($a);
    } ?>
    <?php if (!$res['items']) : ?><div class="empty"><?php ae_e($st['active'] ? 'pf_none' : 'no_results'); ?></div><?php endif; ?>
  </div>
  <?php if ($res['pages'] > 1) : ?>
    <nav class="pager">
      <?php if ($pg > 1) : ?><a class="ghost" href="<?php echo esc_url($link(['sayfa' => $pg - 1 > 1 ? $pg - 1 : ''])); ?>">‹ <?php ae_e('prev'); ?></a><?php endif; ?>
      <span><?php echo (int) $pg; ?> / <?php echo (int) $res['pages']; ?></span>
      <?php if ($pg < $res['pages']) : ?><a class="ghost" href="<?php echo esc_url($link(['sayfa' => $pg + 1])); ?>"><?php ae_e('next'); ?> ›</a><?php endif; ?>
    </nav>
  <?php endif; ?>
</main>
<div class="ov" id="pfmsg" hidden role="dialog" aria-modal="true" aria-labelledby="pfmsg-h">
  <div class="sheet">
    <button class="ovx" type="button" data-close aria-label="<?php ae_e('close'); ?>">✕</button>
    <h2 id="pfmsg-h"><?php ae_e('pf_msg'); ?></h2>
    <p class="sub"><?php echo esc_html(ae_t('pf_msg_note', $o['name'])); ?></p>
    <?php echo ae_lead_form('agent', (int) $o['id'], $o['name']); ?>
  </div>
</div>
<?php
get_footer();
