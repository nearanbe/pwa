<?php
/**
 * Satılık şehir rehberi (tema 1.57.1, 02.01.2027): /tr/satilik/{şehir}/ ve /tr/satilik/{şehir}/?ptype=konut&subtype=daire
 * sayfalarının altında rehber metni + SSS (FAQPage). Yalnız Türkçe, yalnız ilk sayfa ve süzgeçsiz sayfa.
 * Görünüm kiralık rehberiyle aynı (.rent-guide). Uydurma fiyat, oran, mesafe yazılmaz. Şimdilik yalnız Girne.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** @return array{key:string,h:string,intro:string,areas:array<string,string>,tips:string[],faq:array<int,array{0:string,1:string}>}|null */
function ae_sale_guide(string $city, string $ptype = '', string $subtype = ''): ?array
{
    $key = $ptype === '' ? 'all' : ($ptype === 'konut' && $subtype === 'daire' ? 'daire' : '');
    if ($city !== 'girne' || $key === '') {
        return null;
    }
    $areas = [
        'Merkez' => 'çarşıya ve limana yakın, apartman dairelerinin yoğun olduğu kesim; araçsız yaşama en uygun yer',
        'Karaoğlanoğlu' => 'sahil şeridi ve üniversite çevresi; küçük daireler ve site içi konutlar',
        'Alsancak' => 'daha sakin, bahçeli evler ve havuzlu siteler; aileler ve yıl boyu oturanlar',
        'Lapta' => 'batıda, deniz ile dağ arasında; site daireleri ve müstakil evler bir arada',
        'Çatalköy' => 'doğuda, villa ve site ağırlıklı; merkeze araçla ulaşılır',
        'Doğanköy' => 'merkeze yakın, sakin bir konut bölgesi',
    ];
    $costs = ['Fiyatın üstüne hangi masraflar eklenir?', 'Satış fiyatına ek olarak tapu devir harcı, KDV, damga vergisi, avukat ücreti ve yeni yapılarda trafo ile abonelik bedelleri gündeme gelir. Oranlar ve kimin ödeyeceği mülke ve alıcıya göre değişir. Her ilan sayfasındaki masraf hesaplayıcı yaklaşık toplamı gösterir; kesin tutarı avukatınıza teyit ettirin.'];
    if ($key === 'daire') {
        return [
            'key' => 'daire',
            'h' => 'Girne’de satılık daire ararken',
            'intro' => 'Girne’de satılık daireler iki ana grupta toplanır: çarşı ve liman çevresindeki apartman daireleri ile Alsancak, Lapta, Çatalköy ve Karaoğlanoğlu gibi bölgelerdeki havuzlu site daireleri. İlki günlük yaşama ve kiraya vermeye, ikincisi tatil ve aile kullanımına daha uygundur. Aynı metrekaredeki iki dairenin fiyatını en çok tapu türü, binanın yaşı, denize uzaklık ve sitenin aidatı ayırır; karşılaştırırken bu dört bilgiye birlikte bakın.',
            'areas' => $areas,
            'tips' => [
                'Tapu türünü ilk mesajda sorun. Her satılık ilanda tapu türü yazar; koçanın daireye ait ayrı bir koçan mı, yoksa henüz arsa koçanı mı olduğunu da öğrenin.',
                'Kapalı alanı ve balkon ya da terası ayrı ayrı isteyin. İlanlardaki metrekare bazen ortak alan payını da içerir.',
                'Aidatı ve neyi kapsadığını sorun. Havuzlu ve güvenlikli sitelerde aylık gider, kullanılmayan aylarda da ödenir.',
                'İnşaatı süren projede teslim tarihini, gecikme hâlinde ne olacağını ve ödeme planını sözleşmede görün. Sözleşmenin Tapu Dairesi’ne kaydedilmesi alıcıyı korur.',
                'İmzadan ve ödemeden önce satıcıdan bağımsız bir avukata danışın; tapu kaydındaki ipotek ve şerhleri o kontrol eder.',
            ],
            'faq' => [
                ['Girne’de satılık daire için hangi bölgeye bakmalıyım?', 'Yürüyerek yaşamak ve kiraya vermek istiyorsanız Girne merkez ve Karaoğlanoğlu; havuzlu site ve daha sakin bir çevre istiyorsanız Alsancak, Lapta ve Çatalköy uygundur. Bölge rehberlerimizde her birinin genel özelliklerini anlattık.'],
                ['Girne’deki satılık dairelerde hangi tapu türleri görülür?', 'En sık Türk koçanı ve eşdeğer koçan, daha az tahsis koçanı görülür. Tapu türü fiyatı ve yeniden satışı doğrudan etkiler. AdaCasa’daki her satılık ilanda tapu türü ayrıca yazar; satın almadan önce kaydı bir avukata kontrol ettirin.'],
                ['Yabancılar Girne’de daire satın alabilir mi?', 'Evet. Yabancı alıcılar satın alma izni sürecinden geçer ve alabilecekleri mülk konusunda sınırlar vardır. Kurallar değişebildiği için güncel durumu satın alma rehberimizden okuyun ve avukatınıza sorun.'],
                $costs,
            ],
        ];
    }
    return [
        'key' => 'all',
        'h' => 'Girne’de satılık ev ararken',
        'intro' => 'Girne, KKTC’de satılık ev aramasının en yoğun olduğu şehirdir. Seçenekler liman ve çarşı çevresindeki apartman dairelerinden Alsancak, Lapta ve Çatalköy’deki havuzlu sitelere ve müstakil villalara kadar uzanır. Daire mi villa mı sorusunun cevabı çoğu zaman bölgeyle birlikte verilir: merkez daire ağırlıklıdır, batı ve doğu yakası ise bahçeli ev ve villa sunar. Fiyatı en çok tapu türü, denize uzaklık ve yapının yaşı belirler.',
        'areas' => $areas,
        'tips' => [
            'Tapu türünü ilk mesajda sorun. Her satılık ilanda tapu türü yazar; yeni yapılarda ayrı koçanın çıkıp çıkmadığını da öğrenin.',
            'Kapalı alanı, arsa payını ve teras ya da bahçeyi ayrı ayrı isteyin.',
            'Site içindeyse aidatı, müstakilse su, yol ve elektrik bağlantısının durumunu sorun.',
            'İnşaatı süren projede teslim tarihini ve ödeme planını sözleşmede görün. Sözleşmenin Tapu Dairesi’ne kaydedilmesi alıcıyı korur.',
            'İmzadan ve ödemeden önce satıcıdan bağımsız bir avukata danışın.',
        ],
        'faq' => [
            ['Girne’de satılık ev için hangi bölgeye bakmalıyım?', 'Şehir yaşamı ve yürüme mesafesi için Girne merkez ve Karaoğlanoğlu; bahçeli ev ve sakin bir çevre için Alsancak, Lapta ve Çatalköy; merkeze yakın sakin bir konut bölgesi için Doğanköy uygundur.'],
            ['Girne’de daire mi, villa mı almalıyım?', 'Kiraya vermek ya da yıl boyu merkezde yaşamak isteyenler çoğunlukla daireyi, bahçe ve özel alan isteyen aileler villayı seçer. Villada bakım ve bahçe gideri, sitedeki dairede ise aidat hesaba katılmalıdır.'],
            ['Girne’deki satılık evlerde hangi tapu türleri görülür?', 'En sık Türk koçanı ve eşdeğer koçan, daha az tahsis koçanı görülür. AdaCasa’daki her satılık ilanda tapu türü ayrıca yazar; satın almadan önce kaydı bir avukata kontrol ettirin.'],
            $costs,
        ],
    ];
}

/** SSS JSON-LD (FAQPage) */
function ae_sale_guide_ld(array $gd): array
{
    return ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($q) => ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], $gd['faq'])];
}

/** Sayfa altındaki rehber bölümü (kiralık rehberiyle aynı görünüm) */
function ae_sale_guide_html(string $city, array $gd): string
{
    $name = ec_city_name($city, 'tr');
    $daire = $gd['key'] === 'daire';
    $keep = $daire ? ['ptype' => 'konut', 'subtype' => 'daire'] : [];
    $guides = function_exists('ec_areas_all') ? ec_areas_all() : [];
    $slugs = ['Alsancak' => 'alsancak', 'Lapta' => 'lapta', 'Çatalköy' => 'catalkoy', 'Karaoğlanoğlu' => 'karaoglanoglu', 'Doğanköy' => 'dogankoy'];
    ob_start(); ?>
<section class="rent-guide">
  <h2><?php echo esc_html($gd['h']); ?></h2>
  <p><?php echo esc_html($gd['intro']); ?></p>
  <h3>Bölgeler</h3>
  <ul>
    <?php foreach ($gd['areas'] as $d => $txt) : ?>
      <li><a href="<?php echo esc_url(ec_url_section('sale', 'tr', $city, ['district' => $d] + $keep)); ?>"><?php echo esc_html(($d === 'Merkez' ? $name . ' merkez' : $d) . ($daire ? ' satılık daire' : ' satılık')); ?></a>: <?php echo esc_html($txt); ?><?php if (isset($slugs[$d]) && !empty($guides[$slugs[$d]])) : ?> (<a href="<?php echo esc_url(ec_url_area($slugs[$d], 'tr')); ?>"><?php echo esc_html($d); ?> rehberi</a>)<?php endif; ?></li>
    <?php endforeach; ?>
  </ul>
  <h3>Satın almadan önce 5 kontrol</h3>
  <ol><?php foreach ($gd['tips'] as $tp) : ?><li><?php echo esc_html($tp); ?></li><?php endforeach; ?></ol>
  <p><?php if ($daire) : ?>Villa ve müstakil evler dahil tüm seçenekler için <a href="<?php echo esc_url(ec_url_section('sale', 'tr', $city)); ?>"><?php echo esc_html($name); ?> satılık ev</a> sayfasına bakın. <?php else : ?>Yalnız dairelere bakmak için <a href="<?php echo esc_url(ec_url_section('sale', 'tr', $city, ['ptype' => 'konut', 'subtype' => 'daire'])); ?>"><?php echo esc_html($name); ?> satılık daire</a>, yalnız villalar için <a href="<?php echo esc_url(ec_url_section('sale', 'tr', $city, ['ptype' => 'konut', 'subtype' => 'villa'])); ?>"><?php echo esc_html($name); ?> satılık villa</a> sayfasını açın. <?php endif; ?>Fiyatların neye göre değiştiğini <a href="<?php echo esc_url(home_url('/girne-ev-fiyatlari/')); ?>">Girne ev fiyatları</a> yazısında, alım sürecini <a href="<?php echo esc_url(home_url('/tr/satin-alma-rehberi/')); ?>">KKTC satın alma rehberinde</a> anlattık. Önce kiralayıp bölgeyi tanımak isterseniz <a href="<?php echo esc_url(ec_url_section('rent', 'tr', $city)); ?>"><?php echo esc_html($name); ?> kiralık</a> ilanlarına bakabilirsiniz.</p>
  <h2>Sık sorulan sorular</h2>
  <?php foreach ($gd['faq'] as $q) : ?><h3><?php echo esc_html($q[0]); ?></h3><p><?php echo esc_html($q[1]); ?></p><?php endforeach; ?>
</section>
<?php
    return (string) ob_get_clean();
}
