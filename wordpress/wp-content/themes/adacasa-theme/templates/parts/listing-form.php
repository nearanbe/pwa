<?php
/** Panelim → İlan ekle / düzenle (tek sayfa, 1.49). Değerler panel.js tarafından doldurulur ve kaydedilir. */
if (!defined('ABSPATH')) {
    exit;
}
$L = $editListing ?? null;
$wsn = 0; $no = function () use (&$wsn) { return '<span class="wno">' . (++$wsn) . '</span>'; };
?>
<form class="wizard tek" id="lform" novalidate data-id="<?php echo (int) ($L['id'] ?? 0); ?>">

  <?php /* 1.53: telefonda fotoğraf ekleme en üstte; aşağıdaki 3. bölümle aynı listeyi kullanır */ ?>
  <section class="panel fhizli" id="fhizli">
    <h2>📷 <?php ae_e('fh_title'); ?> <span class="fhsay" id="fhsay" hidden></span></h2>
    <p class="sub"><?php ae_e('fh_hint'); ?></p>
    <ul class="fhkucuk" id="fhkucuk" hidden></ul>
    <div class="fhbtn">
      <label class="btn filebtn" for="photofiles">🖼️ <?php ae_e('fh_gallery'); ?></label>
      <label class="ghost filebtn">📷 <?php ae_e('fh_camera'); ?><input type="file" class="photocam" accept="image/*" capture="environment" hidden></label>
    </div>
    <p class="formmsg" role="status" id="fhmsg"></p>
    <a class="fhgit" id="fhgit" href="#fotobolum" hidden><?php ae_e('fh_order'); ?> ↓</a>
  </section>

  <section class="wstep panel on" data-step="basics">
    <h2><?php echo $no(); ae_e('f_step_basics'); ?></h2>
    <div class="segs" role="radiogroup">
      <?php foreach (['sale', 'rent', 'daily'] as $m) : ?>
        <label class="segbtn"><input type="radio" name="mode" value="<?php echo $m; ?>"> <?php ae_e($m); ?></label>
      <?php endforeach; ?>
    </div>
    <div class="fg">
      <label><?php ae_e('property_type'); ?><select name="ptype" required></select></label>
      <label><?php ae_e('f_subtype'); ?><select name="subtype"></select></label>
      <label><?php ae_e('f_price'); ?> *<input name="price" inputmode="decimal" required></label>
      <label><?php ae_e('f_currency'); ?><select name="currency"><?php foreach (EC_CURRENCIES as $c) : ?><option><?php echo $c; ?></option><?php endforeach; ?></select></label>
      <label><?php ae_e('f_area'); ?><input name="area_m2" inputmode="numeric"></label>
      <label class="no-land"><?php ae_e('bedrooms'); ?><select name="rooms"><option value=""></option><?php foreach (ec_room_options() as $r) : ?><option><?php echo esc_html($r); ?></option><?php endforeach; ?></select></label>
      <label class="no-land"><?php ae_e('baths'); ?><input name="baths" inputmode="numeric"></label>
    </div>
    <div class="live" id="live"><span class="sub"><?php ae_e('f_equivalents'); ?>:</span> <span id="equiv">—</span><div id="cmp" class="sub"></div></div>
  </section>

  <section class="wstep panel on" data-step="text">
    <h2><?php echo $no(); ae_e('f_step_text'); ?></h2>
    <p class="sub"><?php ae_e('f_lang_hint'); ?> <em><?php ae_e('f_ai_soon'); ?></em></p>
    <div class="ltabs" role="tablist">
      <?php foreach (['tr' => 'Türkçe', 'en' => 'English', 'ru' => 'Русский'] as $l => $n) : ?><button type="button" data-l="<?php echo $l; ?>" class="<?php echo $l === 'tr' ? 'on' : ''; ?>"><?php echo $n; ?></button><?php endforeach; ?>
    </div>
    <?php foreach (EC_LANGS as $l) : ?>
      <div class="lpane" data-l="<?php echo $l; ?>" <?php echo $l === 'tr' ? '' : 'hidden'; ?>>
        <label><?php ae_e('f_title'); ?><?php echo $l === 'tr' ? ' *' : ''; ?><input name="title_<?php echo $l; ?>" maxlength="200"></label>
        <label><?php ae_e('f_desc'); ?><textarea name="desc_<?php echo $l; ?>" rows="8"></textarea></label>
      </div>
    <?php endforeach; ?>
  </section>

  <section class="wstep panel on" data-step="photos" id="fotobolum">
    <h2><?php echo $no(); ae_e('f_step_media'); ?></h2>
    <div class="drop" id="drop">
      <p class="fmasa"><?php ae_e('f_photos_hint'); ?></p>
      <p class="ftel"><?php ae_e('fh_hint2'); ?></p>
      <label class="btn filebtn"><?php ae_e('f_choose_photos'); ?><input type="file" id="photofiles" accept="image/jpeg,image/png,image/webp" multiple hidden></label>
      <label class="ghost filebtn ftel">📷 <?php ae_e('fh_camera'); ?><input type="file" class="photocam" accept="image/*" capture="environment" hidden></label>
    </div>
    <ul class="photos" id="photos"></ul>
    <p class="note qnote" id="qnote" hidden><?php ae_e('f_photos_queued'); ?></p>
    <h3>🎬 <?php ae_e('f_video'); ?> <span class="sub">(<?php ae_e('optional'); ?>)</span></h3>
    <div class="fg two">
      <label><?php ae_e('f_video'); ?><input name="video_url" type="url" placeholder="https://youtube.com/watch?v=…"></label>
      <label><?php ae_e('f_tour'); ?><input name="tour_url" type="url" placeholder="https://"></label>
    </div>
    <div class="vidup">
      <label class="ghost sm filebtn">🎬 <?php ae_e('f_video_up'); ?><input type="file" id="vidfile" accept="video/mp4,video/webm,video/quicktime,.mp4,.m4v,.webm,.mov" hidden></label>
      <button type="button" class="ghost sm" id="viddel" hidden><?php ae_e('f_video_del'); ?></button>
      <span class="sub" id="vidmsg"><?php ae_e('f_video_hint', size_format(wp_max_upload_size())); ?></span>
      <progress id="vidprog" max="100" value="0" hidden></progress>
    </div>
    <div class="panoup" id="panoup">
      <h3>🌐 <?php ae_e('pano_tour'); ?> <span class="sub">(<?php ae_e('optional'); ?>, <?php echo (int) EC_PANO_MAX; ?>)</span></h3>
      <p class="sub"><?php ae_e('pano_upload_hint', size_format(wp_max_upload_size())); ?></p>
      <label class="ghost filebtn sm">＋ <?php ae_e('pano_add'); ?><input type="file" id="panofiles" accept="image/jpeg,image/png,image/webp" multiple hidden></label>
      <ul class="panolist" id="panolist"></ul>
    </div>
  </section>

  <section class="wstep panel on" data-step="location">
    <h2><?php echo $no(); ae_e('f_step_location'); ?></h2>
    <div class="fg two">
      <label><?php ae_e('city'); ?> *<select name="city" required></select></label>
      <label><?php ae_e('district'); ?><select name="district" class="dsel"></select><input name="district_x" class="dsel-x" hidden maxlength="80" placeholder="<?php echo esc_attr(ae_t('f_dist_write')); ?>"></label>
    </div>
    <p class="sub"><?php ae_e('f_map'); ?> · <?php ae_e('f_map_hint'); ?></p>
    <div id="map" class="map"></div>
    <input type="hidden" name="lat"><input type="hidden" name="lng">
  </section>

  <section class="wstep panel on" data-step="details">
    <h2><?php echo $no(); ae_e('f_step_details'); ?></h2>
    <fieldset class="deedbox sale-only">
      <legend><?php ae_e('deed'); ?> <span class="req-sale">*</span></legend>
      <p class="sub"><?php ae_e('f_deed_required'); ?></p>
      <div class="deeds">
        <?php foreach (ec_deed_types() as $dk => $dn) : ?>
          <label class="deed"><input type="radio" name="deed_type" value="<?php echo esc_attr($dk); ?>"> <b><?php echo esc_html($dn[ec_lang()]); ?></b><span class="sub"><?php echo esc_html(ec_deed_desc($dk, ec_lang())); ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <fieldset class="pcbox sale-only">
      <legend>🔒 <?php ae_e('pc_h'); ?></legend>
      <p class="sub"><?php ae_e('pc_hint'); ?></p>
      <div class="fg">
        <label><?php ae_e('pc_village'); ?><input name="pc_village" maxlength="80" autocomplete="off"></label>
        <label><?php ae_e('pc_sheet'); ?><input name="pc_sheet" maxlength="30" autocomplete="off"></label>
        <label><?php ae_e('pc_block'); ?><input name="pc_block" maxlength="30" autocomplete="off"></label>
        <label><?php ae_e('pc_parcel'); ?><input name="pc_parcel" maxlength="30" autocomplete="off"></label>
      </div>
    </fieldset>
    <fieldset class="rentbox rent-only">
      <legend><?php ae_e('rt_title'); ?></legend>
      <p class="sub"><?php ae_e('rt_term_hint'); ?></p>
      <div class="rterm segs" role="radiogroup" aria-label="<?php ae_e('rt_term'); ?>">
        <span class="rlabel"><?php ae_e('rt_term'); ?> *</span>
        <?php foreach (ec_rent_terms() as $tk => $tn) : ?>
          <label class="segbtn"><input type="radio" name="rent_term" value="<?php echo (int) $tk; ?>"> <?php echo esc_html(ec_i18n_pick($tn, ec_lang())); ?></label>
        <?php endforeach; ?>
      </div>
      <div class="fg">
        <label><?php ae_e('rt_deposit'); ?> *<select name="deposit_months"><option value=""><?php ae_e('rt_choose'); ?></option><?php foreach (ec_deposit_options() as $dk => $dn) : ?><option value="<?php echo esc_attr($dk); ?>"><?php echo esc_html(ec_i18n_pick($dn, ec_lang())); ?></option><?php endforeach; ?></select></label>
        <label class="com-only"><?php ae_e('rt_commission'); ?> *<select name="commission"><option value=""><?php ae_e('rt_choose'); ?></option><?php foreach (ec_commission_options() as $ck => $cn) : ?><option value="<?php echo esc_attr($ck); ?>"><?php echo esc_html(ec_i18n_pick($cn, ec_lang())); ?></option><?php endforeach; ?></select></label>
        <label class="com-only com-fixed" hidden><?php ae_e('rt_com_amount'); ?><input name="commission_amount" inputmode="decimal"></label>
      </div>
    </fieldset>
    <fieldset class="rentbox staybox daily-only">
      <legend><?php ae_e('ms_title'); ?> *</legend>
      <div class="rterm segs" role="radiogroup" aria-label="<?php ae_e('ms_title'); ?>">
        <?php foreach (ec_min_stay_options() as $nk => $nn) : ?>
          <label class="segbtn"><input type="radio" name="min_nights" value="<?php echo (int) $nk; ?>"> <?php echo esc_html(ec_i18n_pick($nn, ec_lang())); ?></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <div class="fg landbox land-only" hidden>
      <label><?php ae_e('ld_zoning'); ?><input name="zoning_ratio" inputmode="decimal" placeholder="40"></label>
      <label><?php ae_e('ld_floors'); ?><input name="floor_permit" inputmode="numeric" placeholder="2"></label>
    </div>
    <div class="fg feebox no-daily">
      <label><?php ae_e('rt_fee'); ?><select name="fee_type"><option value=""><?php ae_e('rt_choose'); ?></option><?php foreach (ec_fee_options() as $fk => $fn) : ?><option value="<?php echo esc_attr($fk); ?>"><?php echo esc_html(ec_i18n_pick($fn, ec_lang())); ?></option><?php endforeach; ?></select></label>
      <label class="fee-amount" hidden><?php ae_e('rt_fee_amount'); ?> *<input name="fee_amount" inputmode="decimal"></label>
    </div>
    <div class="fg">
      <label class="no-land"><?php ae_e('furnished'); ?><select name="furnished"><option value=""><?php ae_e('f_unknown'); ?></option><option value="1"><?php ae_e('furnished_yes'); ?></option><option value="0"><?php ae_e('furnished_no'); ?></option></select></label>
      <label class="sale-only"><?php ae_e('f_vat'); ?><select name="vat_paid"><option value=""><?php ae_e('f_unknown'); ?></option><option value="1"><?php ae_e('yes'); ?></option><option value="0"><?php ae_e('no'); ?></option></select></label>
      <label class="sale-only"><?php ae_e('f_transformer'); ?><select name="transformer_paid"><option value=""><?php ae_e('f_unknown'); ?></option><option value="1"><?php ae_e('yes'); ?></option><option value="0"><?php ae_e('no'); ?></option></select></label>
      <label class="no-land"><?php ae_e('f_floor'); ?><input name="floor" placeholder="2, Zemin, Bahçe"></label>
      <label class="no-land"><?php ae_e('f_total_floors'); ?><input name="total_floors" inputmode="numeric"></label>
      <label class="no-land"><?php ae_e('f_year'); ?><input name="year_built" inputmode="numeric" placeholder="2024"></label>
      <label><?php ae_e('f_sea'); ?><input name="sea_distance_m" inputmode="numeric"></label>
    </div>
    <label class="sale-only"><?php ae_e('f_payment_plan'); ?><input name="payment_plan" placeholder="%35 peşin, 36 ay taksit"></label>
    <h3><?php ae_e('f_features'); ?></h3>
    <div class="checks">
      <?php $landKeys = ec_feature_groups()['land']['keys']; foreach (ec_features() as $fk => $fn) : ?><label class="chip<?php echo in_array($fk, $landKeys, true) ? ' land-chip' : ($fk === 'takas' ? ' sale-only' : ''); ?>"><input type="checkbox" name="features" value="<?php echo esc_attr($fk); ?>"> <?php echo esc_html($fn[ec_lang()]); ?></label><?php endforeach; ?>
    </div>
  </section>


  <?php
  // 1.49: vitrin (doping) — paketteki krediyle, ilan yayına girince uygulanır
  $pkinds = function_exists('ec_promo_kinds') ? ec_promo_kinds() : [];
  $pcred = ($pkinds && !empty($agent['id'])) ? ec_promo_credits((int) $agent['id']) : [];
  if ($pkinds) :
      $pstate = (!empty($L['id']) && function_exists('ec_promo_state')) ? ec_promo_state(ec_listing_row((int) $L['id']) ?: []) : [];
      ?>
  <section class="wstep panel on promobox" data-step="promo">
    <h2><?php echo $no(); ?>✦ <?php ae_e('f_promo_h'); ?> <span class="sub">(<?php ae_e('optional'); ?>)</span></h2>
    <p class="sub"><?php ae_e('f_promo_hint'); ?></p>
    <div class="promopick">
      <?php foreach ($pkinds as $k => $d) : $left = (int) ($pcred[$k] ?? 0); $on = $pstate[$k] ?? null; ?>
        <label class="pp<?php echo $left ? '' : ' off'; ?>"><input type="checkbox" name="promo" value="<?php echo esc_attr($k); ?>" <?php disabled(!$left); ?>>
          <b><?php echo esc_html($d['icon'] . ' ' . ($d['name'][ec_lang()] ?? $d['name']['tr'])); ?></b>
          <small><?php echo $on ? esc_html(ae_t('pr_until', wp_date('d.m.Y', strtotime($on . ' UTC')))) : esc_html(ae_t('pr_left', $left)); ?></small></label>
      <?php endforeach; ?>
    </div>
    <p class="sub"><a href="<?php echo esc_url(add_query_arg('bolum', 'paket', ec_url_section('panel', ec_lang()))); ?>" target="_blank" rel="noopener"><?php ae_e('pr_buy'); ?> ↗</a></p>
  </section>
  <?php endif; ?>

  <?php
  // 1.29: yalnız ofisler arası havuzda (MLS) — emlak ofisi, inşaat firması ve danışman
  $mlsKind = function_exists('ec_mls_member') && defined('EC_MLS_KINDS') && in_array($agent['kind'] ?? '', EC_MLS_KINDS, true);
  if ($mlsKind) :
      $mlsMember = ec_mls_member($agent);
      $mlsOn = !empty($L['id']) && ec_mls_private((int) $L['id']);
      $mlsOk = $mlsOn && $GLOBALS['wpdb']->get_var($GLOBALS['wpdb']->prepare('SELECT owner_ok_at FROM ' . ec_table('mls_shares') . ' WHERE listing_id = %d', (int) $L['id']));
      ?>
    <div class="note mlsonly">
      <label class="chk"><input type="checkbox" name="mls_only" value="1" <?php checked($mlsOn); ?> <?php disabled(!$mlsMember && !$mlsOn); ?>> <b><?php ae_e('f_mls_only'); ?></b></label>
      <p class="sub"><?php ae_e('f_mls_only_h'); ?></p>
      <label class="chk mlsowner"<?php echo $mlsOn ? '' : ' hidden'; ?>><input type="checkbox" name="mls_owner_ok" value="1" <?php checked((bool) $mlsOk); ?>> <?php ae_e('f_mls_owner'); ?></label>
      <?php if (!$mlsMember) : ?><p class="sub"><a href="<?php echo esc_url(add_query_arg('bolum', 'mls', ec_url_section('panel', ec_lang()))); ?>"><?php ae_e('f_mls_join'); ?> →</a></p><?php endif; ?>
    </div>
  <?php endif; ?>
  <p class="note warn dupwarn" id="dupwarn" role="alert" hidden></p>
  <p class="formmsg" role="status" id="lmsg"></p>
  <div class="wnav tekbar">
    <button class="ghost" type="button" id="wdraft"><?php ae_e('f_save_draft'); ?></button>
    <button class="btn" type="button" id="wpublish"><?php ae_e('f_publish'); ?></button>
  </div>
</form>
