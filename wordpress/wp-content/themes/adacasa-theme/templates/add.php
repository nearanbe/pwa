<?php
/** İlan ver: nasıl çalışır + paketler ve fiyatlar (ae_plans_html) */
if (!defined('ABSPATH')) {
    exit;
}
$lang = ec_lang();
$alts = [];
foreach (EC_LANGS as $l) {
    $alts[$l] = ec_url_section('add', $l);
}
ae_seo(['title' => ae_t('add_title'), 'description' => ae_t('add_sub'), 'canonical' => $alts[$lang], 'alternates' => $alts]);
$contact = get_option('ec_contact', []);
$bot = $contact['telegram_bot'] ?? '';
$wa = $contact['whatsapp'] ?? '';
get_header();
?>
<div class="pagehead"><div class="in"><h1><?php ae_e('add_title'); ?></h1><p><?php ae_e('add_sub'); ?></p></div></div>
<main id="main" class="main">
  <ol class="steps">
    <li><b>1</b><span><?php ae_e('add_step1'); ?></span><a class="btn" href="<?php echo esc_url(ec_url_section('register')); ?>"><?php ae_e('register'); ?></a></li>
    <li><b>2</b><span><?php ae_e('add_step2'); ?></span>
      <?php if ($bot) : ?><a class="btn" href="https://t.me/<?php echo esc_attr($bot); ?>" target="_blank" rel="noopener">✈ Telegram</a><?php else : ?><a class="ghost" href="<?php echo esc_url(ec_url_section('panel')); ?>"><?php ae_e('my_panel'); ?></a><?php endif; ?>
    </li>
    <li><b>3</b><span><?php ae_e('add_step3'); ?></span></li>
  </ol>
  <p class="center"><a class="ghost" href="<?php echo esc_url(ec_url_section('agents')); ?>"><?php ae_e('agents_more'); ?> →</a></p>

  <h2 class="sec" id="paketler"><?php ae_e('packages'); ?></h2>
  <p class="lead"><?php ae_e('packages_sub'); ?></p>
  <?php echo ae_plans_html(['mode' => 'info', 'kurucu' => true]); ?>
  <p class="center"><a class="ghost" href="<?php echo esc_url(ec_url_section('agents')); ?>"><?php ae_e('agents_more'); ?> →</a></p>
  <p class="center"><a class="ghost" href="<?php echo esc_url(ec_url_section('faq') . '#agents'); ?>"><?php ae_e('faq_title'); ?> →</a></p>
  <?php if ($wa) : ?><p style="text-align:center;margin-top:24px"><a class="wa" href="https://wa.me/<?php echo esc_attr($wa); ?>" target="_blank" rel="noopener"><?php ae_e('contact_us'); ?> (WhatsApp)</a></p><?php endif; ?>
</main>
<?php
get_footer();
