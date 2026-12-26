<?php
/**
 * Proje PDF'i (1.59): ziyaretçi proje sayfasından tek tıkla indirir, emlakçı/firma müşteriye gönderir.
 *   /?ec_pjpdf=12&l=tr
 * İçerik: kapak + özet bilgiler, açıklama, daire tipleri, ödeme planı, satıştaki daireler, özellikler,
 * yakındaki önemli yerler, inşaat günlüğü, fotoğraflar, kat planları, iletişim + karekod.
 * TCPDF 6.11 (vendor/tcpdf, LGPL) — DejaVu Sans ile Türkçe/Rusça/Arapça (sağdan sola) yazı.
 * Dosya önbellekte tutulur (uploads/ilan-foto/proje-{no}/pdf-…); proje değişince adı değişir.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_project_pdf_url(int $id, string $lang = ''): string
{
    $lang = in_array($lang, EC_LANGS, true) ? $lang : ec_lang();
    return add_query_arg(['ec_pjpdf' => $id, 'l' => $lang], home_url('/'));
}

/** Metin: tema sözlüğünden (varsa), yoksa yedek */
function ec_pjpdf_t(string $key, string $lang, ...$a): string
{
    $own = [
        'pdf_contact' => ['İletişim', 'Contact', 'Контакты', 'Kontakt', 'التواصل'],
        'pdf_scan' => ['Güncel bilgi, fotoğraflar ve satıştaki daireler için karekodu okutun', 'Scan for up-to-date details, photos and available units', 'Отсканируйте, чтобы увидеть актуальные данные, фото и свободные квартиры', 'Scannen für aktuelle Infos, Fotos und verfügbare Einheiten', 'امسح الرمز لمشاهدة أحدث المعلومات والصور والوحدات المتاحة'],
        'pdf_note' => ['Bilgiler proje sahibinin beyanıdır; fiyat ve stok değişebilir. Satın almadan önce tapu ve izin belgelerini kontrol ediniz.', 'Information is provided by the developer; prices and availability may change. Check title deeds and permits before buying.', 'Информация предоставлена застройщиком; цены и наличие могут измениться. Перед покупкой проверьте документы на право собственности и разрешения.', 'Angaben des Bauträgers; Preise und Verfügbarkeit können sich ändern. Prüfen Sie vor dem Kauf Grundbuch- und Genehmigungsunterlagen.', 'المعلومات مقدمة من المطور؛ قد تتغير الأسعار والتوفر. تحقق من سندات الملكية والتصاريح قبل الشراء.'],
        'pdf_gallery' => ['Fotoğraflar', 'Photos', 'Фотографии', 'Fotos', 'الصور'],
        'pdf_avail' => ['Satıştaki daireler', 'Available units', 'Квартиры в продаже', 'Verfügbare Einheiten', 'الوحدات المتاحة'],
        'pdf_more' => ['+ %d daire daha — tam liste sitede', '+ %d more units — full list online', '+ ещё %d квартир — полный список на сайте', '+ %d weitere Einheiten — vollständige Liste online', '+ %d وحدات أخرى — القائمة الكاملة على الموقع'],
        'pdf_summary' => ['Satışta %1$d · Opsiyonlu %2$d · Satıldı %3$d', 'Available %1$d · Reserved %2$d · Sold %3$d', 'В продаже %1$d · Бронь %2$d · Продано %3$d', 'Verfügbar %1$d · Reserviert %2$d · Verkauft %3$d', 'متاح %1$d · محجوز %2$d · مباع %3$d'],
        'pdf_date' => ['Hazırlanma tarihi', 'Prepared on', 'Дата', 'Erstellt am', 'تاريخ الإعداد'],
        'pdf_progress' => ['İnşaat ilerlemesi', 'Construction progress', 'Готовность', 'Baufortschritt', 'نسبة الإنجاز'],
        'pdf_dev' => ['Geliştirici', 'Developer', 'Застройщик', 'Bauträger', 'المطور'],
        'pdf_from' => ['%s’den başlayan fiyatlarla', 'From %s', 'От %s', 'Ab %s', 'ابتداءً من %s'],
        'pdf_sold' => ['TÜMÜ SATILDI', 'SOLD OUT', 'ВСЁ ПРОДАНО', 'AUSVERKAUFT', 'بيعت بالكامل'],
    ];
    $idx = ['tr' => 0, 'en' => 1, 'ru' => 2, 'de' => 3, 'ar' => 4][$lang] ?? 1;
    if (isset($own[$key])) {
        $s = $own[$key][$idx];
    } elseif (function_exists('ae_t')) {
        $s = ae_t($key);
        return $a ? vsprintf($s, $a) : $s; // ae_t dil olarak ec_lang() kullanır (istekte ayarlandı)
    } else {
        $s = $key;
    }
    return $a ? vsprintf($s, $a) : $s;
}

/** WebP → geçici JPEG (TCPDF WebP okumaz). @return string|null dosya yolu */
function ec_pjpdf_jpeg(string $webp, int $max = 1400): ?string
{
    if (!is_file($webp) || !function_exists('imagecreatefromwebp')) {
        return null;
    }
    $im = @imagecreatefromwebp($webp);
    if (!$im) {
        return null;
    }
    $w = imagesx($im);
    $h = imagesy($im);
    if ($w > $max) {
        $nh = (int) round($h * $max / $w);
        $r = imagecreatetruecolor($max, $nh);
        imagecopyresampled($r, $im, 0, 0, 0, 0, $max, $nh, $w, $h);
        imagedestroy($im);
        $im = $r;
    }
    $tmp = trailingslashit(get_temp_dir()) . 'ecpdf-' . wp_generate_password(12, false, false) . '.jpg';
    imagejpeg($im, $tmp, 82);
    imagedestroy($im);
    $GLOBALS['ec_pjpdf_tmp'][] = $tmp;
    return $tmp;
}

function ec_pjpdf_money(?float $gbp): string
{
    return $gbp ? '£' . number_format($gbp, 0, '.', ',') : '';
}

/** PDF dosyasını üretir (ya da önbellekten döner). @return string|WP_Error dosya yolu */
function ec_project_pdf_file(int $id, string $lang)
{
    $row = ec_project_row($id);
    if (!$row || $row['status'] !== 'published') {
        return new WP_Error('ec_not_found', 'Proje bulunamadı', ['status' => 404]);
    }
    $sig = ec_project_pdf_sig($row, $lang);
    $dir = ec_photo_base()['dir'] . '/proje-' . $id;
    $file = $dir . '/pdf-' . $lang . '-' . $sig . '.pdf';
    if (is_file($file)) {
        return $file;
    }
    wp_mkdir_p($dir);
    foreach ((array) glob($dir . '/pdf-' . $lang . '-*.pdf') as $old) {
        @unlink($old);
    }
    $GLOBALS['ec_pjpdf_tmp'] = [];
    $prevLang = get_query_var('ec_lang');
    set_query_var('ec_lang', $lang);
    try {
        $bytes = ec_project_pdf_build($row, $lang);
    } catch (Throwable $e) {
        error_log('[ec] proje pdf: ' . $e->getMessage());
        return new WP_Error('ec_pdf', 'PDF hazırlanamadı', ['status' => 500]);
    } finally {
        set_query_var('ec_lang', $prevLang);
        foreach ((array) ($GLOBALS['ec_pjpdf_tmp'] ?? []) as $t) {
            @unlink($t);
        }
    }
    file_put_contents($file, $bytes);
    return $file;
}

function ec_project_pdf_build(array $row, string $lang): string
{
    if (!class_exists('TCPDF')) {
        if (!defined('K_TCPDF_EXTERNAL_CONFIG')) {
            define('K_TCPDF_EXTERNAL_CONFIG', true);
            define('K_PATH_MAIN', EC_DIR . '/vendor/tcpdf/');
            define('K_PATH_URL', '');
            define('K_PATH_FONTS', EC_DIR . '/vendor/tcpdf/fonts/');
            define('K_PATH_CACHE', trailingslashit(get_temp_dir()));
            define('K_PATH_URL_CACHE', '');
            define('K_PATH_IMAGES', '');
            define('K_BLANK_IMAGE', '_blank.png');
            define('PDF_PAGE_FORMAT', 'A4');
            define('PDF_PAGE_ORIENTATION', 'P');
            define('PDF_CREATOR', 'AdaCasa');
            define('PDF_AUTHOR', 'AdaCasa');
            define('PDF_UNIT', 'mm');
            define('PDF_MARGIN_HEADER', 5);
            define('PDF_MARGIN_FOOTER', 10);
            define('PDF_MARGIN_TOP', 27);
            define('PDF_MARGIN_BOTTOM', 25);
            define('PDF_MARGIN_LEFT', 15);
            define('PDF_MARGIN_RIGHT', 15);
            define('PDF_FONT_NAME_MAIN', 'dejavusans');
            define('PDF_FONT_SIZE_MAIN', 10);
            define('PDF_FONT_NAME_DATA', 'dejavusans');
            define('PDF_FONT_SIZE_DATA', 8);
            define('PDF_FONT_MONOSPACED', 'dejavusans');
            define('PDF_IMAGE_SCALE_RATIO', 1.25);
            define('HEAD_MAGNIFICATION', 1.1);
            define('K_CELL_HEIGHT_RATIO', 1.25);
            define('K_TITLE_MAGNIFICATION', 1.3);
            define('K_SMALL_RATIO', 2 / 3);
            define('K_THAI_TOPCHARS', false);
            define('K_TCPDF_CALLS_IN_HTML', false);
            define('K_TCPDF_THROW_EXCEPTION_ERROR', true);
            define('K_TIMEZONE', 'Asia/Famagusta');
        }
        require_once EC_DIR . '/vendor/tcpdf/tcpdf.php';
    }
    $p = ec_project_present($row, $lang, true);
    $rtl = $lang === 'ar';
    $T = fn(string $k, ...$a) => ec_pjpdf_t($k, $lang, ...$a);
    $e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    $agent = $p['agent_id'] ? ec_agent($p['agent_id']) : null;
    $base = ec_photo_base()['dir'];
    $loc = $p['city_name'] . ($p['district'] ? ' / ' . $p['district'] : '');

    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('AdaCasa');
    $pdf->SetAuthor((string) ($agent['name'] ?? 'AdaCasa'));
    $pdf->SetTitle($p['name']);
    $pdf->SetSubject($loc);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(true, 22);
    $pdf->setRTL($rtl);
    $pdf->setFontSubsetting(true);
    $pdf->SetFont('dejavusans', '', 10);
    $navy = [20, 40, 75];
    $gold = [184, 137, 63];
    // Mutlak konumlu öğeler (görsel, kutu, karekod) RTL kapalıyken çizilir; x elle aynalanır
    $X = fn(float $x, float $w) => $rtl ? 210 - $x - $w : $x;
    $abs = function (callable $fn) use ($pdf, $rtl) {
        $pdf->setRTL(false);
        $fn();
        $pdf->setRTL($rtl);
    };
    // Arapça metin içindeki Latin adlar (firma, proje, yer) kelime sırası bozulmasın
    $L = fn($s) => $rtl && preg_match('/[A-Za-z]/', (string) $s) ? "\u{202A}" . $s . "\u{202C}" : (string) $s;

    // ---------- 1. sayfa: kapak ----------
    $pdf->AddPage();
    $pdf->SetFillColor(...$navy);
    $pdf->Rect(0, 0, 210, 30, 'F');
    $logo = EC_DIR . '/assets/pin-logo.png';
    $abs(function () use ($pdf, $logo, $rtl, $X) {
        if (is_file($logo)) {
            $pdf->Image($logo, $X(15, 50), 7, 50, 0, 'PNG');
        }
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('dejavusans', '', 8);
        $pdf->SetXY(15, 12);
        $pdf->Cell(180, 6, wp_parse_url(home_url(), PHP_URL_HOST), 0, 0, $rtl ? 'L' : 'R');
    });
    $y = 36;
    $cover = $p['cover'] ? ec_pjpdf_jpeg($base . '/' . $row['cover_path'] . '-l.webp') : null;
    if ($cover) {
        [$cw, $ch] = getimagesize($cover);
        $h = min(105, 180 * $ch / max(1, $cw));
        $abs(function () use ($pdf, $cover, $y, $h, $p, $T, $X) {
            $pdf->Image($cover, 15, $y, 180, $h, 'JPG', '', '', true, 150, '', false, false, 0, 'CM');
            if ($p['sold_out']) {
                $pdf->SetFillColor(200, 30, 45);
                $pdf->SetTextColor(255, 255, 255);
                $pdf->SetFont('dejavusans', 'B', 14);
                $pdf->SetXY($X(19, 60), $y + 4);
                $pdf->Cell(60, 10, $T('pdf_sold'), 0, 0, 'C', true);
            }
        });
        $y += $h + 6;
    }
    $pdf->SetTextColor(...$navy);
    $pdf->SetFont('dejavusans', 'B', 20);
    $pdf->SetXY(15, $y);
    $pdf->MultiCell(180, 9, $L($p['name']), 0, $rtl ? 'R' : 'L');
    $pdf->SetFont('dejavusans', '', 11);
    $pdf->SetTextColor(90, 100, 120);
    $sub = $L($loc) . ($p['developer'] ? '  ·  ' . $T('pdf_dev') . ': ' . $L($p['developer']) : '');
    $pdf->MultiCell(180, 6, $sub, 0, $rtl ? 'R' : 'L');
    $from = $p['price_min_gbp'] ?: (array_filter(array_column($p['unit_types'], 'price_from_gbp')) ? min(array_filter(array_column($p['unit_types'], 'price_from_gbp'))) : null);
    if ($from && !$p['sold_out']) {
        $pdf->SetTextColor(...$gold);
        $pdf->SetFont('dejavusans', 'B', 14);
        $pdf->MultiCell(180, 8, $T('pdf_from', ec_pjpdf_money((float) $from)) . ($p['price_max_gbp'] ? '  –  ' . ec_pjpdf_money((float) $p['price_max_gbp']) : ''), 0, $rtl ? 'R' : 'L');
    }
    $pdf->Ln(2);

    // Özet kutuları
    $facts = array_values(array_filter([
        [$T('pj_type'), $p['project_type_name']],
        [$T('pj_status'), $p['build_status_name']],
        [$T('delivery_label'), $p['delivery_date'] ? ec_pjpdf_month($p['delivery_date'], $lang) : null],
        [$T('units_label'), $p['units']],
        [$T('pj_land'), $p['land_m2'] ? number_format($p['land_m2'], 0, ',', '.') . ' m²' : null],
        [$T('pdf_progress'), $p['progress'] !== null ? '%' . $p['progress'] : null],
    ], fn($x) => $x[1] !== null && $x[1] !== ''));
    if ($facts) {
        $html = '<table cellpadding="5" cellspacing="3" nobr="true"><tr>';
        foreach ($facts as $i => [$k, $v]) {
            if ($i && $i % 3 === 0) {
                $html .= '</tr><tr>';
            }
            $html .= '<td style="background-color:#f1f4f9;border:0.3px solid #dbe2ec;width:33%"><span style="font-size:8px;color:#5f6c82">' . $e($k) . '</span><br><b style="font-size:11px;color:#14284b">' . $e($v) . '</b></td>';
        }
        $html .= '</tr></table>';
        $pdf->writeHTML($html, true, false, true, false, '');
    }
    if ($p['description']) {
        $pdf->Ln(1);
        ec_pjpdf_h($pdf, $T('description'), $navy);
        $pdf->SetFont('dejavusans', '', 9.5);
        $pdf->SetTextColor(30, 40, 60);
        $pdf->MultiCell(180, 5, mb_substr(trim($p['description']), 0, 2600), 0, $rtl ? 'R' : 'L');
    }

    // ---------- Daire tipleri ----------
    if ($p['unit_types']) {
        if ($pdf->GetY() > 297 - 22 - 30 - 9 * count($p['unit_types'])) {
            $pdf->AddPage(); // başlık tek başına sayfa sonunda kalmasın
        }
        ec_pjpdf_h($pdf, $T('pj_units'), $navy);
        $html = '<table cellpadding="4" nobr="true" style="font-size:9.5px"><tr style="background-color:#14284b;color:#ffffff;font-weight:bold"><td width="40%">' . $e($T('pf_type')) . '</td><td width="20%">m²</td><td width="25%">' . $e($T('pj_price')) . '</td><td width="15%">' . $e($T('pdf_avail')) . '</td></tr>';
        foreach ($p['unit_types'] as $i => $u) {
            $m2 = $u['m2_min'] ? $u['m2_min'] . ($u['m2_max'] && $u['m2_max'] != $u['m2_min'] ? '–' . $u['m2_max'] : '') : '—';
            $html .= '<tr style="background-color:' . ($i % 2 ? '#eef2f8' : '#ffffff') . '"><td>' . $e($u['type']) . '</td><td>' . $e($m2) . '</td><td>' . $e(ec_pjpdf_money($u['price_from_gbp'] ? (float) $u['price_from_gbp'] : null) ?: '—') . '</td><td>' . ($u['available'] === null ? '—' : (int) $u['available']) . '</td></tr>';
        }
        $pdf->writeHTML($html . '</table>', true, false, true, false, '');
    }

    // ---------- Ödeme planı ----------
    if ($p['down_payment_pct'] !== null || $p['payment_plan']) {
        ec_pjpdf_h($pdf, $T('payment_plan'), $navy);
        $parts = [];
        if ($p['payment_plan']) {
            $parts[] = '<b>' . $e($p['payment_plan']) . '</b>';
        }
        if ($p['down_payment_pct'] !== null) {
            $inst = max(0, 100 - (int) $p['down_payment_pct'] - (int) $p['key_pct']);
            $parts[] = '%' . (int) $p['down_payment_pct'] . ' ' . $e($T('pj_step_down'));
            if ($p['installments'] && $inst) {
                $parts[] = '%' . $inst . ' ' . $e($T('pj_step_inst', (int) $p['installments'])) . ($p['post_months'] ? ' (' . $e($T('pj_step_post', (int) $p['post_months'])) . ')' : '') . ($p['interest_free'] ? ' · ' . $e($T('pj_interest_free')) : '');
            }
            if ($p['key_pct']) {
                $parts[] = '%' . (int) $p['key_pct'] . ' ' . $e($T('pj_step_key'));
            }
        }
        $pdf->writeHTML('<p style="font-size:10px;color:#1e283c">' . implode(' &nbsp;→&nbsp; ', $parts) . '</p>', true, false, true, false, '');
    }

    // ---------- Satıştaki daireler (stok) ----------
    if ($p['stock']) {
        $c = ['avail' => 0, 'reserved' => 0, 'sold' => 0];
        foreach ($p['stock'] as $su) {
            $c[$su['st'] ?? 'avail'] = ($c[$su['st'] ?? 'avail'] ?? 0) + 1;
        }
        ec_pjpdf_h($pdf, $T('pdf_avail'), $navy);
        $pdf->SetFont('dejavusans', '', 9);
        $pdf->SetTextColor(90, 100, 120);
        $pdf->MultiCell(180, 5, $T('pdf_summary', $c['avail'], $c['reserved'], $c['sold']), 0, $rtl ? 'R' : 'L');
        $avail = array_values(array_filter($p['stock'], fn($u) => ($u['st'] ?? 'avail') !== 'sold'));
        if ($avail) {
            $html = '<table cellpadding="3" style="font-size:8.5px"><tr style="background-color:#14284b;color:#ffffff;font-weight:bold"><td width="11%">' . $e($T('pf_block')) . '</td><td width="9%">' . $e($T('pf_floor')) . '</td><td width="13%">' . $e($T('pf_unit_no')) . '</td><td width="12%">' . $e($T('pf_type')) . '</td><td width="9%">m²</td><td width="18%">' . $e($T('pj_price')) . '</td><td width="28%">' . $e($T('pf_status')) . '</td></tr>';
            foreach (array_slice($avail, 0, 40) as $i => $su) {
                $st = ec_unit_statuses()[$su['st'] ?? 'avail'][$lang] ?? '';
                $html .= '<tr style="background-color:' . ($i % 2 ? '#eef2f8' : '#ffffff') . '"><td width="11%">' . $e($su['b']) . '</td><td width="9%">' . $e($su['f']) . '</td><td width="13%"><b>' . $e($su['no']) . '</b></td><td width="12%">' . $e($su['type']) . '</td><td width="9%">' . ($su['m2'] ? (int) $su['m2'] : '—') . '</td><td width="18%">' . $e(ec_pjpdf_money($su['price'] ? (float) $su['price'] : null) ?: '—') . '</td><td width="28%">' . $e($st) . '</td></tr>';
            }
            $html .= '</table>';
            if (count($avail) > 40) {
                $html .= '<p style="font-size:8.5px;color:#5f6c82">' . $e($T('pdf_more', count($avail) - 40)) . '</p>';
            }
            $pdf->writeHTML($html, true, false, true, false, '');
        }
    }

    // ---------- Özellikler ----------
    if ($p['amenity_names']) {
        ec_pjpdf_h($pdf, $T('pf_amenities'), $navy);
        $pdf->writeHTML('<p style="font-size:9.5px;color:#1e283c">✓ ' . implode(' &nbsp; ✓ ', array_map($e, $p['amenity_names'])) . '</p>', true, false, true, false, '');
    }

    // ---------- Yakındaki önemli yerler ----------
    if ($p['places']) {
        ec_pjpdf_h($pdf, $T('pj_places_h'), $navy);
        $html = '<table cellpadding="3" style="font-size:9px">';
        foreach (array_chunk($p['places'], 2) as $pair) {
            $html .= '<tr>';
            foreach ($pair as $pl) {
                $html .= '<td width="38%">' . $e($L($pl['name'])) . ' <span style="color:#8090a8">· ' . $e($pl['kind']) . '</span></td><td width="12%"><b>' . $e($pl['dist']) . '</b></td>';
            }
            $html .= '</tr>';
        }
        $pdf->writeHTML($html . '</table><p style="font-size:7px;color:#8090a8">' . $e($T('pj_places_note')) . '</p>', true, false, true, false, '');
    }

    // ---------- İnşaat günlüğü ----------
    if ($p['updates']) {
        ec_pjpdf_h($pdf, $T('pj_log'), $navy);
        $html = '<table cellpadding="3" style="font-size:9px">';
        foreach (array_slice($p['updates'], 0, 6) as $u) {
            $txt = (string) (($u[$lang] ?? '') ?: ($u['en'] ?? '') ?: ($u['tr'] ?? ''));
            $html .= '<tr><td width="22%"><b>' . $e(ec_pjpdf_month($u['d'], $lang)) . '</b>' . ($u['pct'] !== null ? ' · %' . (int) $u['pct'] : '') . '</td><td width="78%">' . $e($txt) . '</td></tr>';
        }
        $pdf->writeHTML($html . '</table>', true, false, true, false, '');
    }

    // ---------- Fotoğraflar ve kat planları ----------
    foreach ([[$T('pdf_gallery'), $p['media']['photo'], 6], [$T('pf_plans'), $p['media']['plan'], 4]] as [$title, $set, $max]) {
        $ready = [];
        foreach ($set as $m) {
            if (count($ready) >= $max) {
                break;
            }
            $rel = preg_replace('~^.*/ilan-foto/~', '', preg_replace('/-l\.webp$/', '', (string) $m['large']));
            if ($jpg = ec_pjpdf_jpeg($base . '/' . $rel . '-l.webp', 1000)) {
                $ready[] = [$jpg, (string) ($m['title'] ?? '')];
            }
        }
        if (!$ready) {
            continue;
        }
        $pdf->AddPage();
        ec_pjpdf_h($pdf, $title, $navy);
        $col = 0;
        $yy = $pdf->GetY() + 2;
        foreach ($ready as [$jpg, $cap]) {
            $x = $X(15 + $col * 92, 88);
            $abs(function () use ($pdf, $jpg, $x, $yy, $cap) {
                $pdf->Image($jpg, $x, $yy, 88, 62, 'JPG', '', '', true, 150, '', false, false, 0, 'CM', false, false);
                if ($cap !== '') {
                    $pdf->SetFont('dejavusans', '', 7.5);
                    $pdf->SetTextColor(90, 100, 120);
                    $pdf->SetXY($x, $yy + 63);
                    $pdf->Cell(88, 4, mb_substr($cap, 0, 60), 0, 0, 'C');
                }
            });
            $col++;
            if ($col === 2) {
                $col = 0;
                $yy += 72;
                if ($yy > 230) {
                    $pdf->AddPage();
                    $yy = 20;
                }
            }
        }
        $pdf->SetY($yy + ($col ? 72 : 0));
    }

    // ---------- İletişim + karekod ----------
    if ($pdf->GetY() > 225) {
        $pdf->AddPage();
    }
    $pdf->Ln(4);
    $y0 = $pdf->GetY();
    $pdf->SetFillColor(241, 244, 249);
    $abs(function () use ($pdf, $y0, $p, $navy, $X) {
        $pdf->RoundedRect(15, $y0, 180, 44, 3, '1111', 'F');
        $pdf->write2DBarcode($p['url'], 'QRCODE,M', $X(155, 36), $y0 + 4, 36, 36, ['border' => false, 'padding' => 0, 'fgcolor' => $navy, 'bgcolor' => false], 'N');
    });
    $tx = 20; // RTL'de TCPDF x'i sağdan ölçer
    $pdf->SetXY($tx, $y0 + 4);
    $pdf->SetFont('dejavusans', 'B', 12);
    $pdf->SetTextColor(...$navy);
    $pdf->Cell(130, 7, $T('pdf_contact') . ($agent ? ': ' . $L($agent['name']) : ''), 0, 2, $rtl ? 'R' : 'L');
    $pdf->SetFont('dejavusans', '', 10);
    $pdf->SetTextColor(30, 40, 60);
    foreach (array_filter([
        !empty($agent['phone']) ? '☎ ' . $agent['phone'] : null,
        !empty($agent['whatsapp']) && $agent['whatsapp'] !== ($agent['phone'] ?? '') ? 'WhatsApp ' . $agent['whatsapp'] : null,
        $p['url'],
    ]) as $line) {
        $pdf->Cell(130, 6, $line, 0, 2, $rtl ? 'R' : 'L');
    }
    $pdf->SetFont('dejavusans', '', 8);
    $pdf->SetTextColor(90, 100, 120);
    $pdf->MultiCell(130, 4, $T('pdf_scan'), 0, $rtl ? 'R' : 'L', false, 1, $tx);

    // Her sayfanın altı: not + sayfa no
    $n = $pdf->getNumPages();
    for ($i = 1; $i <= $n; $i++) {
        $pdf->setPage($i);
        $pdf->SetAutoPageBreak(false);
        $pdf->SetFont('dejavusans', '', 6.8);
        $pdf->SetTextColor(128, 144, 168);
        $pdf->SetXY(15, 280);
        $pdf->MultiCell(150, 3.4, $T('pdf_note'), 0, $rtl ? 'R' : 'L');
        $pdf->SetXY(165, 281);
        $pdf->Cell(30, 4, $i . ' / ' . $n, 0, 0, $rtl ? 'L' : 'R');
    }
    return $pdf->Output('', 'S');
}

/** Bölüm başlığı (altın çizgili) */
function ec_pjpdf_h(TCPDF $pdf, string $title, array $navy): void
{
    if ($pdf->GetY() > 250) {
        $pdf->AddPage();
    }
    $pdf->Ln(3);
    $pdf->SetFont('dejavusans', 'B', 12.5);
    $pdf->SetTextColor(...$navy);
    $pdf->Cell(180, 7, $title, 0, 1, $pdf->getRTL() ? 'R' : 'L');
    $y = $pdf->GetY();
    $pdf->SetDrawColor(184, 137, 63);
    $pdf->SetLineWidth(0.6);
    $pdf->Line($pdf->getRTL() ? 195 : 15, $y, $pdf->getRTL() ? 175 : 35, $y);
    $pdf->SetLineWidth(0.2);
    $pdf->Ln(2);
}

function ec_pjpdf_month(string $d, string $lang): string
{
    if (function_exists('ae_month_label')) {
        return ae_month_label($d);
    }
    return substr($d, 0, 7);
}

/** Önbellek imzası: proje, yakın yerler ya da o dilin açıklaması (otomatik çeviri) değişince yeni dosya */
function ec_project_pdf_sig(array $row, string $lang): string
{
    return substr(md5($row['updated_at'] . '|' . md5((string) $row['places']) . '|' . md5((string) ($row['desc_' . $lang] ?? '')) . '|' . EC_VERSION . '|' . $lang . '|' . wp_salt('auth')), 0, 12);
}

/** /?ec_pjpdf=ID&l=xx → PDF indirme */
add_action('init', function () {
    if (empty($_GET['ec_pjpdf']) || is_admin()) {
        return;
    }
    $id = (int) $_GET['ec_pjpdf'];
    $lang = in_array($_GET['l'] ?? '', EC_LANGS, true) ? (string) $_GET['l'] : 'tr';
    set_query_var('ec_lang', $lang); // ec_lang() ve tema metinleri (ae_t) bu dili kullansın
    $row = ec_project_row($id);
    $cached = false;
    if ($row) {
        $sig = ec_project_pdf_sig($row, $lang);
        $cached = is_file(ec_photo_base()['dir'] . '/proje-' . $id . '/pdf-' . $lang . '-' . $sig . '.pdf');
    }
    // Yeni dosya üretmek ağır: IP başına saatte 20 (önbellekten indirme sınırsız)
    if (!$cached && ec_rate_limited('pjpdf', 20, HOUR_IN_SECONDS)) {
        status_header(429);
        exit('Çok fazla istek, lütfen biraz sonra deneyin.');
    }
    @set_time_limit(90);
    $file = ec_project_pdf_file($id, $lang);
    if (is_wp_error($file)) {
        status_header((int) ($file->get_error_data()['status'] ?? 500));
        nocache_headers();
        exit(esc_html($file->get_error_message()));
    }
    if (function_exists('ec_stats_add')) {
        ec_stats_add(EC_PROJECT_STAT_BASE + $id, 'share');
    }
    $name = sanitize_file_name(remove_accents($row['name'])) ?: 'proje';
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . $name . '-AdaCasa-' . strtoupper($lang) . '.pdf"');
    header('Content-Length: ' . filesize($file));
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: public, max-age=3600');
    readfile($file);
    exit;
});
