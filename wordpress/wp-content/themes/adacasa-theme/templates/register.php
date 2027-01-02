<?php
/** Kayıt: /tr/kayit/  (?tur=ofis|insaat|danisman|sahibi) */
if (!defined('ABSPATH')) {
    exit;
}
$lang = ec_lang();
$st = ec_form_state();
$e = $st['errors'];
$old = $st['old'];
$kinds = ec_member_kinds();
$ekipCode = (string) ($old['ekip'] ?? ($_GET['ekip'] ?? ''));
$ekipOffice = $ekipCode !== '' && function_exists('ec_team_office_by_code') ? ec_team_office_by_code($ekipCode) : null;
// 1.43: hiçbir tür önceden seçili gelmez (yanlış "ofis" kayıtları); ekip bağlantısıyla gelen danışman seçili
$kind = $old['kind'] ?? ($ekipOffice ? 'danisman' : (isset($kinds[$_GET['tur'] ?? '']) ? $_GET['tur'] : ''));
$alts = [];
foreach (EC_LANGS as $l) {
    $alts[$l] = ec_url_section('register', $l);
}
ae_seo(['noindex' => true, 'title' => ae_t('register_title'), 'description' => ae_t('register_sub'), 'canonical' => $alts[$lang], 'alternates' => $alts]);
$sgTok = (string) ($old['sosyal_kayit'] ?? ($_GET['sosyal_kayit'] ?? ''));
$sg = $sgTok !== '' && function_exists('ec_sl_pending') ? ec_sl_pending($sgTok) : null;
if ($sg && empty($old['name'])) {
    $old['name'] = $sg['name'];
}
// Google/Facebook'tan gelmeyen zorunlu alanlar belirgin sorulur
$sgAd = $sg ? ($sg['p'] === 'google' ? 'Google' : 'Facebook') : '';
$need = fn(string $k) => $sg && trim((string) ($old[$k] ?? '')) === '' ? '<span class="sgneed">✍ ' . esc_html(ae_t('social_need_' . $k, $sgAd)) . '</span>' : '';
$v = fn(string $k) => esc_attr((string) ($old[$k] ?? ''));
get_header();
?>
<main id="main" class="main auth">
  <div class="panel authbox wide">
    <h1><?php ae_e('register_title'); ?></h1>
    <p class="sub"><?php ae_e('register_sub'); ?></p>
    <?php if (function_exists('ec_firma_lansman_left') && (ec_kurucu_left() > 0 || ec_firma_lansman_left() > 0)) : ?><p class="agp-promo kreg"><?php ae_e('pk_promo'); ?> <b><?php ae_e('kurucu_left', ec_kurucu_left()); ?> · <?php ae_e('firma_left', ec_firma_lansman_left()); ?></b> <a href="<?php echo esc_url(ec_url_section('agents')); ?>"><?php ae_e('agents_more'); ?> →</a></p><?php endif; ?>
    <?php echo ae_social_error(); ?>
    <?php if ($e) : ?><p class="errmsg" role="alert"><?php ae_e(isset($e['form']) && in_array($e['form'], ['expired', 'social_expired'], true) ? ($e['form'] === 'expired' ? 'err_expired' : 'err_social_expired') : 'err_form'); ?></p><?php endif; ?>
    <?php if ($sg) : ?><p class="okmsg" role="status"><?php echo esc_html(ae_t($sg['email'] !== '' ? 'social_reg_note' : 'social_reg_note_noemail', $sg['p'] === 'google' ? 'Google' : 'Facebook')); ?></p><?php else : echo ae_social_buttons('register'); endif; ?>
    <?php if ($sg && $sg['email'] === '' && function_exists('ec_sl_link_pending') && ec_sl_link_pending($sg['token'])) : ?><p class="sgmember"><b><?php ae_e('social_member_q'); ?></b> <?php echo esc_html(ae_t('social_member_t', $sgAd)); ?><br><a class="ghost" href="<?php echo esc_url(add_query_arg('bagla', $sg['token'], ec_url_section('login'))); ?>"><?php ae_e('social_member_b'); ?> →</a></p><?php endif; ?>
    <?php if ($sg) : ?><style>.sgmember{border:1px solid var(--gold);border-radius:12px;padding:12px;margin:12px 0}.sgmember a{display:inline-block;margin-top:10px}.sgneed{display:block;margin:6px 0 0;font-size:14px;line-height:1.4;font-weight:600;color:var(--gold)}#regform label:has(.sgneed) input{border-color:var(--gold);box-shadow:0 0 0 2px rgba(201,164,92,.25)}</style><?php endif; ?>
    <form method="post" class="form" id="regform" novalidate>
      <?php wp_nonce_field('ec_register', '_ecnonce'); ?>
      <?php if ($sg) : ?><input type="hidden" name="sosyal_kayit" value="<?php echo esc_attr($sg['token']); ?>"><?php endif; ?>
      <?php if ($ekipOffice) : ?>
        <input type="hidden" name="ekip" value="<?php echo esc_attr($ekipCode); ?>">
        <p class="okmsg tmjoin" role="status">👥 <?php echo esc_html(ae_t('tm_reg_note', $ekipOffice['name'])); ?></p>
      <?php endif; ?>
      <fieldset class="kinds">
        <legend><?php ae_e('account_type'); ?></legend>
        <?php foreach ($kinds as $k => $kd) : ?>
          <label class="kind<?php echo $k === $kind ? ' on' : ''; ?>">
            <input type="radio" name="kind" value="<?php echo esc_attr($k); ?>" required <?php checked($kind, $k); ?>>
            <b><?php echo esc_html($kd['name'][$lang]); ?></b>
            <span class="sub"><?php ae_e('kind_hint_' . $k); ?></span>
          </label>
        <?php endforeach; ?>
      </fieldset>
      <?php echo ae_field_error($e, 'kind'); ?>
      <div class="fg two">
        <label><span class="lbl-company"<?php echo in_array($kind, ['ofis', 'insaat'], true) ? '' : ' hidden'; ?>><?php ae_e('company_name'); ?></span><span class="lbl-person"<?php echo in_array($kind, ['ofis', 'insaat'], true) ? ' hidden' : ''; ?>><?php ae_e('full_name'); ?></span>
          <input name="name" required autocomplete="organization" value="<?php echo $v('name'); ?>"><?php echo ae_field_error($e, 'name'); ?></label>
        <label class="corp-only"<?php echo in_array($kind, ['ofis', 'insaat'], true) ? '' : ' hidden'; ?>><?php ae_e('reg_contact'); ?>
          <input name="contact_person" autocomplete="name" value="<?php echo $v('contact_person'); ?>"></label>
        <?php if ($sg && $sg['email'] !== '') : ?>
        <label><?php ae_e('reg_email'); ?><input type="email" value="<?php echo esc_attr($sg['email']); ?>" readonly><?php echo ae_field_error($e, 'email'); ?></label>
        <?php else : ?>
        <label><?php ae_e('reg_email'); ?><input name="email" type="email" required autocomplete="email" value="<?php echo $v('email'); ?>"><?php echo $need('email'); ?><?php echo ae_field_error($e, 'email'); ?></label>
        <?php endif; ?>
        <label><?php ae_e('reg_phone'); ?><input name="phone" type="tel" required autocomplete="tel" placeholder="+90 533 …" value="<?php echo $v('phone'); ?>"><?php echo $need('phone'); ?><?php echo ae_field_error($e, 'phone'); ?></label>
        <label><?php ae_e('city'); ?>
          <select name="city"><option value=""><?php ae_e('city'); ?></option>
            <?php foreach (ec_cities() as $ck => $c) : ?><option value="<?php echo esc_attr($ck); ?>" <?php selected($old['city'] ?? '', $ck); ?>><?php echo esc_html($c['name'][$lang]); ?></option><?php endforeach; ?>
          </select></label>
        <?php $refCode = (string) ($old['davet'] ?? ($_GET['davet'] ?? '')); $refBy = $refCode !== '' && function_exists('ec_ref_agent_by_code') ? ec_ref_agent_by_code($refCode) : null; ?>
        <?php if (!$sg) : ?>
        <label><?php ae_e('password'); ?> <span class="sub">(<?php ae_e('password_hint'); ?>)</span><input name="password" type="password" required minlength="8" autocomplete="new-password"><?php echo ae_field_error($e, 'password'); ?></label>
        <?php endif; ?>
        <?php if (function_exists('ec_ref_on') && ec_ref_on()) : ?>
        <label><?php ae_e('reg_ref'); ?><input name="davet" maxlength="30" autocomplete="off" value="<?php echo esc_attr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $refCode))); ?>"><?php if ($refBy) : ?><span class="sub ok">✔ <?php ae_e('reg_ref_ok', $refBy['name']); ?></span><?php endif; ?></label>
        <?php endif; ?>
      </div>
      <fieldset class="tgq">
        <legend><?php ae_e('tg_question'); ?></legend>
        <p class="sub"><?php ae_e('tg_question_hint'); ?></p>
        <label class="chk"><input type="radio" name="telegram_opt_in" value="1" <?php checked($old['telegram_opt_in'] ?? '', '1'); ?>> <?php ae_e('yes'); ?></label>
        <label class="chk"><input type="radio" name="telegram_opt_in" value="0" <?php checked($old['telegram_opt_in'] ?? '0', '0'); ?>> <?php ae_e('no'); ?></label>
      </fieldset>
      <label class="chk"><input type="checkbox" name="consent" value="1" <?php checked(!empty($old['consent'])); ?>> <?php printf(esc_html(ae_t('consent', '%1$s', '%2$s')), '<a href="' . esc_url(ec_url_legal('privacy')) . '" target="_blank">' . esc_html(ae_t('privacy')) . '</a>', '<a href="' . esc_url(ec_url_legal('terms')) . '" target="_blank">' . esc_html(ae_t('terms')) . '</a>'); ?></label>
      <?php echo ae_field_error($e, 'consent'); ?>
      <?php echo ae_turnstile(); ?><?php echo ae_field_error($e, 'captcha'); ?>
      <button class="btn wide" type="submit"><?php ae_e('create_account'); ?></button>
    </form>
    <hr><p class="authlinks"><?php ae_e('have_account'); ?> <a href="<?php echo esc_url(ec_url_section('login')); ?>"><b><?php ae_e('login'); ?></b></a></p>
  </div>
</main>
<script>
document.querySelectorAll('#regform input[name=kind]').forEach(function (r) {
  r.addEventListener('change', function () {
    var corp = r.value === 'ofis' || r.value === 'insaat';
    document.querySelectorAll('#regform .kind').forEach(function (k) { k.classList.toggle('on', k.contains(r)); });
    document.querySelectorAll('#regform .corp-only, #regform .lbl-company').forEach(function (el) { el.hidden = !corp; });
    document.querySelectorAll('#regform .lbl-person').forEach(function (el) { el.hidden = corp; });
  });
});
</script>
<?php
get_footer();
