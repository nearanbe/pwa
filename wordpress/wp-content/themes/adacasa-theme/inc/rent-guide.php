<?php
/**
 * Kiralık şehir rehberi (tema 1.35.0, 09.12.2026): /tr/kiralik/{şehir}/ sayfasının altında
 * "{Şehir}'de kiralık ev ararken" metni + SSS (FAQPage). Yalnız Türkçe, yalnız ilk sayfa ve süzgeçsiz şehir sayfası.
 * Uydurma kira / depozito rakamı yazılmaz; ilanlardaki gerçek alanlara (ödeme dönemi, depozito, eşya) yönlendirilir.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Şehre göre metin. @return array{intro:string, areas:array<string,string>, tips:string[], faq:array<int,array{0:string,1:string}>}|null */
function ae_rent_guide(string $city): ?array
{
    $g = [
        'girne' => [
            'intro' => 'Girne, KKTC’de kiralık ev aramasının en yoğun olduğu şehirdir. Liman ve çarşı çevresindeki apartman dairelerinden Alsancak, Lapta ve Çatalköy’deki bahçeli müstakil evlere kadar seçenek geniştir. Üniversite öğrencileri, çalışanlar ve uzun süre kalan yabancılar aynı stok için yarıştığından iyi evler çabuk kiralanır; aradığınız bölgeyi ve bütçeyi önceden netleştirmek işinizi kolaylaştırır.',
            'areas' => [
                'Merkez' => 'çarşıya, limana ve toplu taşımaya yürüme mesafesi; daire ağırlıklı',
                'Karaoğlanoğlu' => 'sahil şeridi ve üniversite çevresi; öğrenci ve genç çalışanlar için',
                'Alsancak' => 'daha sakin, bahçeli evler ve siteler; aileler ve uzun süreli kiracılar',
                'Lapta' => 'batıda, deniz ile dağ arasında; müstakil ev ve villa seçenekleri',
                'Çatalköy' => 'doğuda, villa ve site ağırlıklı; şehir merkezine araçla ulaşım',
                'Doğanköy' => 'merkeze yakın, sakin konut bölgesi',
            ],
            'faq' => [
                ['Girne’de kiralık ev ararken hangi bölgeye bakmalıyım?', 'Okula ya da işe yakınlık önemliyse Merkez ve Karaoğlanoğlu, bahçeli ve sakin bir ev istiyorsanız Alsancak, Lapta ya da Çatalköy uygundur. Bölge rehberlerimizde her mahallenin genel özelliklerini anlattık.'],
                ['Girne’de eşyalı kiralık daire bulunur mu?', 'Girne’de eşyalı, yarı eşyalı ve eşyasız daireler kiraya verilir. İlan sayfasındaki “Eşya durumu” bilgisine bakın; neyin dahil olduğunu (beyaz eşya, klima, mobilya) ev sahibine yazılı olarak teyit ettirin.'],
                ['Kira ve depozito ne kadar?', 'Kira; bölgeye, evin büyüklüğüne, eşyaya ve sözleşme süresine göre çok değişir. Her ilanda aylık kira, ödeme dönemi (aylık, 6 aylık ya da yıllık peşin) ve isteniyorsa depozito ayrı ayrı yazar. Karşılaştırmak için aynı bölgedeki birkaç ilana birlikte bakın.'],
            ],
        ],
        'lefkosa' => [
            'intro' => 'Lefkoşa, başkent olduğu için kamu kurumlarında ve özel sektörde çalışanların, üniversite öğrencilerinin ve ailelerin yoğun olarak kiralık ev aradığı şehirdir. Kiralıklar çoğunlukla apartman dairesidir; Gönyeli, Hamitköy ve Ortaköy gibi bölgelerde müstakil ve bahçeli evler de bulunur. Ulaşım ve okula yakınlık burada bölge seçiminde belirleyici olur.',
            'areas' => [
                'Merkez' => 'iş yerlerine ve resmi dairelere yakın; daire ağırlıklı',
                'Gönyeli' => 'Girne yoluna çıkışa yakın, yoğun konut bölgesi',
                'Hamitköy' => 'üniversitelere ve ana yollara yakın; öğrenci ve aileler',
                'Ortaköy' => 'merkeze yakın, yerleşik bir yaşam bölgesi',
                'Köşklüçiftlik' => 'merkezi konumda, yerleşik mahalle',
                'Yenikent' => 'yeni yapılaşmanın olduğu, aileler için tercih edilen bölge',
            ],
            'faq' => [
                ['Lefkoşa’da öğrenciye uygun kiralık ev nerede bulunur?', 'Üniversitelere yakınlık ve otobüs hatları önemlidir; Hamitköy ve Gönyeli çevresi bu açıdan sık tercih edilir. Ev arkadaşıyla tutulan evlerde sözleşmenin kimin adına olacağını ve depozitonun nasıl paylaşılacağını baştan konuşun.'],
                ['Lefkoşa’da kiralık müstakil ev var mı?', 'Var; özellikle Gönyeli, Hamitköy, Ortaköy ve Yenikent çevresinde bahçeli müstakil ev ilanları çıkar. Aramada konut türü olarak “Villa / müstakil” seçerek yalnız bunları listeleyebilirsiniz.'],
                ['Kiralık evde faturalar kimde olur?', 'Genellikle elektrik ve su kiracıya aittir; sitelerde ayrıca aidat olabilir. Hangi giderin kirada dahil olduğunu ilan açıklamasında ve sözleşmede açıkça yazdırın.'],
            ],
        ],
        'gazimagusa' => [
            'intro' => 'Gazimağusa’da kiralık ev talebinin büyük kısmı Doğu Akdeniz Üniversitesi (DAÜ) öğrencilerinden ve akademik personelden gelir. Bu yüzden okul dönemi başlamadan önceki haftalarda talep artar. Daireler ağırlıktadır; Tuzla ve Yeniboğaziçi tarafında daha sakin, bahçeli seçenekler bulunur.',
            'areas' => [
                'Merkez' => 'surlar içi ve çarşı çevresi; günlük ihtiyaçlara yakın',
                'Sakarya' => 'üniversiteye yakın, öğrenci kiralıklarının yoğun olduğu bölge',
                'Karakol' => 'sahile ve üniversiteye yakın, daire ağırlıklı',
                'Çanakkale' => 'yerleşik konut bölgesi',
                'Tuzla' => 'kuzeyde, daha sakin ve yeni yapılaşma',
                'Yeniboğaziçi' => 'şehir dışında, bahçeli ev ve köy yaşamı',
            ],
            'faq' => [
                ['DAÜ’ye yakın kiralık ev nasıl bulunur?', 'Sakarya ve Karakol çevresi kampüse yürüme ya da kısa servis mesafesindedir. Aramada bölge süzgecini kullanın ve okul dönemi başlamadan birkaç hafta önce bakmaya başlayın; o dönemde iyi evler hızlı kiralanır.'],
                ['Öğrenci olarak ev kiralarken nelere dikkat etmeliyim?', 'Evi görmeden kapora göndermeyin, sözleşmeyi yazılı yapın, depozitonun hangi koşullarda iade edileceğini sözleşmeye yazdırın ve evdeki eşyaların fotoğraflı listesini teslim günü çıkarın.'],
                ['Gazimağusa’da yıllık peşin kira istenir mi?', 'Bazı ev sahipleri 6 aylık ya da yıllık peşin ödeme ister, bazıları aylık kabul eder. İlanlardaki “Ödeme dönemi” bilgisine bakarak size uyan evleri seçebilirsiniz.'],
            ],
        ],
        'iskele' => [
            'intro' => 'İskele, son yıllarda yapılan büyük site projeleriyle kiralık stoğu hızla artan bir bölgedir. Long Beach ve Bafra’daki sitelerde havuz, güvenlik ve ortak alanlar sık bulunur; buralarda yıllık kiralığın yanında günlük ve haftalık kiralık da yaygındır. Şehir merkezine ve Gazimağusa’ya ulaşım için araç gerekebilir.',
            'areas' => [
                'Long Beach' => 'sahil boyunca büyük siteler; yabancı kiracılar ve yatırımcıların evleri',
                'Boğaz' => 'balıkçı limanı çevresi, daha sakin',
                'Bafra' => 'turizm bölgesi, otel ve site projeleri',
                'Merkez' => 'günlük ihtiyaçlara yakın, yerel yaşam',
                'Yeni Erenköy' => 'Karpaz yolunda, sakin kasaba yaşamı',
            ],
            'faq' => [
                ['İskele’de kiralık dairelerde aidat kimde?', 'Sitelerde aidat genellikle kiracıya aittir ve havuz, bahçe, güvenlik gibi giderleri karşılar. Aidatın kiraya dahil olup olmadığını ve tutarını ilan sahibinden yazılı olarak öğrenin.'],
                ['İskele’de uzun dönem kiralık mı, günlük kiralık mı daha çok?', 'İkisi de bulunur. Uzun dönem için “Kiralık”, tatil için “Günlük kiralık” sekmesine bakın; bazı ev sahipleri yaz aylarında günlük, kışın uzun dönem kiraya verir.'],
                ['Sitede kiralarken ek ne sorulmalı?', 'Site yönetiminin kiracı kurallarını (evcil hayvan, misafir, otopark), ortak alanların açık olduğu ayları ve ulaşım seçeneklerini önceden sorun.'],
            ],
        ],
        'lefke' => [
            'intro' => 'Lefke’de kiralık talebinin önemli bir kısmı Lefke Avrupa Üniversitesi (LAÜ) öğrencilerinden gelir. Küçük ve sakin bir yerleşim olduğu için kiralık ev sayısı büyük şehirlere göre sınırlıdır; okul döneminden önce erken bakmak avantaj sağlar. Gemikonağı ve Yedidalga denize yakın, daha geniş bahçeli seçenekler sunar.',
            'areas' => [
                'Merkez' => 'üniversiteye ve çarşıya yakın; öğrenci kiralıkları',
                'Gemikonağı' => 'sahil kasabası; daha geniş ve bahçeli evler',
                'Yedidalga' => 'deniz kenarında, sakin',
            ],
            'faq' => [
                ['LAÜ’ye yakın kiralık daire nerede?', 'Lefke merkez üniversiteye en yakın bölgedir; Gemikonağı biraz daha uzak ama daha geniş seçenek sunar. Aramada bölge süzgeciyle ikisini ayrı ayrı görebilirsiniz.'],
                ['Lefke’de ucuz kiralık ev bulmak için ne yapmalı?', 'Erken bakmaya başlayın, ev arkadaşıyla paylaşmayı düşünün ve eşyasız evleri de değerlendirin. İlanlardaki ödeme dönemi ve depozito bilgisini karşılaştırın; yalnız aylık kiraya değil toplam ilk ödemeye bakın.'],
                ['Sahibinden kiralık ev bulabilir miyim?', 'Evet. AdaCasa’da ilanı ev sahibi de emlak ofisi de verebilir; ilan sayfasında ilanı kimin verdiği yazar ve ilan sahibine doğrudan WhatsApp’tan ulaşabilirsiniz.'],
            ],
        ],
        'guzelyurt' => [
            'intro' => 'Güzelyurt, narenciye bahçeleriyle bilinen sakin bir bölgedir. Kalkanlı’daki ODTÜ Kuzey Kıbrıs Kampusu nedeniyle öğrenci ve akademisyen kiralıkları bu çevrede yoğunlaşır. Büyük şehirlere göre daha sakin bir yaşam ve bahçeli evler arayanlar için de seçenekler vardır.',
            'areas' => [
                'Merkez' => 'çarşı ve günlük ihtiyaçlara yakın',
                'Kalkanlı' => 'ODTÜ Kuzey Kıbrıs Kampusu çevresi; öğrenci ve akademisyenler',
                'Yeşilyurt' => 'sahile yakın, sakin köy yaşamı',
                'Gaziveren' => 'deniz kıyısında, bahçeli evler',
            ],
            'faq' => [
                ['ODTÜ Kuzey Kıbrıs’a yakın kiralık ev nerede?', 'Kampus Güzelyurt’a bağlı Kalkanlı’dadır; Kalkanlı ve Güzelyurt merkez en yakın seçeneklerdir. Aramada bölge olarak Kalkanlı’yı seçebilirsiniz.'],
                ['Güzelyurt’ta kiralık ev bulmak zor mu?', 'Kiralık stoğu büyük şehirlere göre sınırlıdır; özellikle okul dönemi öncesinde erken bakmak ve kayıtlı arama oluşturup yeni ilanlardan haberdar olmak işinizi kolaylaştırır.'],
                ['Bahçeli kiralık ev bulunur mu?', 'Evet, Güzelyurt ve çevre köylerde bahçeli müstakil evler bulunur. Aramada konut türü olarak “Villa / müstakil”i seçin.'],
            ],
        ],
    ];
    if (empty($g[$city])) {
        return null;
    }
    $g[$city]['tips'] = [
        'Evi görmeden ya da görüntülü gezmeden kapora veya depozito göndermeyin; “başka biri de istiyor, hemen gönderin” baskısına karşı dikkatli olun.',
        'Kiraya vereni doğrulayın: ev sahibiyse kimlik ve mülk bilgisini, emlak ofisiyse ofis bilgisini isteyin.',
        'Sözleşmeyi yazılı yapın; kira tutarı, ödeme günü ve dönemi, depozito ve iade koşulu, süre ve erken çıkış şartı açıkça yazsın. Hukuki konularda bir avukata danışın.',
        'Teslim günü evin ve eşyaların fotoğraflı listesini çıkarın; sayaçların (elektrik, su) ilk değerlerini not edin.',
        'Hangi giderin (aidat, su, internet) kiraya dahil olduğunu yazılı olarak teyit edin.',
    ];
    return $g[$city];
}

/** SSS JSON-LD (FAQPage) */
function ae_rent_guide_ld(array $gd): array
{
    return ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($q) => ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], $gd['faq'])];
}

/** Sayfa altındaki rehber bölümü */
function ae_rent_guide_html(string $city, array $gd, bool $stock = true): string
{
    $name = ec_city_name($city, 'tr');
    $loc = ae_tr_loc($name);
    ob_start(); ?>
<section class="rent-guide">
  <h2><?php echo esc_html($loc); ?> kiralık ev ararken</h2>
  <p><?php echo esc_html($gd['intro']); ?></p>
  <h3>Bölgeler</h3>
  <ul>
    <?php foreach ($gd['areas'] as $d => $txt) : ?>
      <?php // Stok varken semt araması; stok yokken boş aramaya değil, varsa bölge rehberine götürür (AC-002)
      $ar = function_exists('ec_area_for') ? ec_area_for($city, $d === 'Merkez' ? null : $d) : null;
      $dn = esc_html($d === 'Merkez' ? $name . ' merkez' : $d);
      $du = $stock ? ec_url_section('rent', 'tr', $city, ['district' => $d]) : ($ar ? ec_url_area($ar, 'tr') : ''); ?>
      <li><?php echo $du ? '<a href="' . esc_url($du) . '">' . $dn . '</a>' : '<b>' . $dn . '</b>'; ?>: <?php echo esc_html($txt); ?><?php if ($stock && $ar) : ?> · <a href="<?php echo esc_url(ec_url_area($ar, 'tr')); ?>">Bölge rehberi</a><?php endif; ?></li>
    <?php endforeach; ?>
  </ul>
  <h3>Kiralamadan önce 5 kontrol</h3>
  <ol><?php foreach ($gd['tips'] as $tp) : ?><li><?php echo esc_html($tp); ?></li><?php endforeach; ?></ol>
  <p>Kısa süreli konaklama için <a href="<?php echo esc_url(ec_url_section('daily', 'tr', $city)); ?>"><?php echo esc_html($name); ?> günlük kiralık</a> ilanlarına, satın almayı düşünüyorsanız <a href="<?php echo esc_url(ec_url_section('sale', 'tr', $city)); ?>"><?php echo esc_html($name); ?> satılık</a> ilanlarına<?php if (function_exists('ec_index_live') && ec_index_live()) : ?> ve <a href="<?php echo esc_url(ec_url_section('index', 'tr')); ?>">fiyat endeksine</a><?php endif; ?> bakabilirsiniz.</p>
  <h2>Sık sorulan sorular</h2>
  <?php foreach ($gd['faq'] as $q) : ?><h3><?php echo esc_html($q[0]); ?></h3><p><?php echo esc_html($q[1]); ?></p><?php endforeach; ?>
  <p class="rent-guide-owner"><b>Evinizi kiraya mı veriyorsunuz?</b> Ev sahipleri kiralık ve günlük kiralık ilanlarından aynı anda 2 tanesini 180 gün ücretsiz yayınlar. <a href="<?php echo esc_url(ec_url_section('register', 'tr')); ?>">Mülk sahibi olarak kaydolun →</a></p>
</section>
<?php
    return (string) ob_get_clean();
}

/** "Girne" → "Girne'de", "Lefkoşa" → "Lefkoşa'da" (Türkçe bulunma eki) */
function ae_tr_loc(string $w): string
{
    $map = ['Girne' => 'Girne’de', 'Lefkoşa' => 'Lefkoşa’da', 'Gazimağusa' => 'Gazimağusa’da', 'İskele' => 'İskele’de', 'Lefke' => 'Lefke’de', 'Güzelyurt' => 'Güzelyurt’ta'];
    return $map[$w] ?? $w . '’de';
}
