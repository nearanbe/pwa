<?php
/**
 * Mülk Yönetimi bağlantı sayfaları (1.36) — giriş gerektirmez, gizli bağlantıyla açılır (noindex):
 *   /?ec_pm=TOKEN      temizlikçi / tamirci: iş listesi, başladım / bitti, fotoğraf; ev sahibi: mülkleri ve aylık rapor
 *   /?ec_pm_k=TOKEN    kiracı: kira geçmişi ve arıza bildirimi (fotoğraflı)
 *   /?ec_pm_f=ID&e&s   dosya (imzalı, süreli bağlantı; dosyalar web kökü dışında)
 */
if (!defined('ABSPATH')) {
    exit;
}

function ec_pm_page_t(string $lang): array
{
    $all = [
        'title' => ['Mülk Yönetimi', 'Property Management', 'Управление недвижимостью', 'Immobilienverwaltung', 'إدارة العقارات'],
        'hello' => ['Merhaba %s', 'Hello %s', 'Здравствуйте, %s', 'Hallo %s', 'مرحباً %s'],
        'my_jobs' => ['İşleriniz', 'Your jobs', 'Ваши задачи', 'Ihre Aufträge', 'مهامك'],
        'no_jobs' => ['Şu an bekleyen işiniz yok. 👍', 'You have no pending jobs right now. 👍', 'Сейчас нет задач. 👍', 'Derzeit keine offenen Aufträge. 👍', 'لا توجد مهام حالياً. 👍'],
        'done_recent' => ['Son tamamlananlar', 'Recently completed', 'Недавно выполнено', 'Zuletzt erledigt', 'المنجزة مؤخراً'],
        'start' => ['▶️ Başladım', '▶️ Started', '▶️ Начал(а)', '▶️ Begonnen', '▶️ بدأت'],
        'finish' => ['✅ Bitti', '✅ Done', '✅ Готово', '✅ Erledigt', '✅ تم'],
        'note' => ['Not (isteğe bağlı)', 'Note (optional)', 'Заметка (необязательно)', 'Notiz (optional)', 'ملاحظة (اختياري)'],
        'photos' => ['Fotoğraf ekle', 'Add photos', 'Добавить фото', 'Fotos hinzufügen', 'أضف صوراً'],
        'saved' => ['Kaydedildi, teşekkürler!', 'Saved, thank you!', 'Сохранено, спасибо!', 'Gespeichert, danke!', 'تم الحفظ، شكراً!'],
        'due' => ['Tarih', 'Date', 'Дата', 'Datum', 'التاريخ'],
        'access' => ['Giriş bilgisi', 'Access info', 'Доступ', 'Zugang', 'معلومات الدخول'],
        'k_clean' => ['🧹 Temizlik', '🧹 Cleaning', '🧹 Уборка', '🧹 Reinigung', '🧹 تنظيف'],
        'k_repair' => ['🛠 Tamir', '🛠 Repair', '🛠 Ремонт', '🛠 Reparatur', '🛠 إصلاح'],
        'k_check' => ['🔎 Kontrol', '🔎 Inspection', '🔎 Проверка', '🔎 Kontrolle', '🔎 فحص'],
        'k_other' => ['📌 İş', '📌 Job', '📌 Задача', '📌 Auftrag', '📌 مهمة'],
        'in_progress' => ['devam ediyor', 'in progress', 'в работе', 'in Arbeit', 'قيد التنفيذ'],
        'late' => ['gecikti', 'overdue', 'просрочено', 'überfällig', 'متأخر'],
        'guest_out' => ['Misafir çıkışı', 'Guest check-out', 'Выезд гостя', 'Gast-Check-out', 'مغادرة الضيف'],
        'next_in' => ['Sonraki giriş', 'Next check-in', 'Следующий заезд', 'Nächster Check-in', 'الوصول التالي'],
        'props' => ['Mülkleriniz', 'Your properties', 'Ваши объекты', 'Ihre Immobilien', 'عقاراتك'],
        'report' => ['Aylık rapor', 'Monthly report', 'Ежемесячный отчёт', 'Monatsbericht', 'التقرير الشهري'],
        'month' => ['Ay', 'Month', 'Месяц', 'Monat', 'الشهر'],
        'income' => ['Gelir', 'Income', 'Доход', 'Einnahmen', 'الدخل'],
        'expense' => ['Gider', 'Expenses', 'Расходы', 'Ausgaben', 'المصروفات'],
        'fee' => ['Yönetim ücreti', 'Management fee', 'Вознаграждение', 'Verwaltungsgebühr', 'رسوم الإدارة'],
        'net' => ['Net', 'Net', 'Чистыми', 'Netto', 'الصافي'],
        'expected' => ['Beklenen kira', 'Rent due', 'Начислено', 'Fällige Miete', 'الإيجار المستحق'],
        'total' => ['Toplam', 'Total', 'Итого', 'Gesamt', 'المجموع'],
        'print' => ['Yazdır / PDF', 'Print / PDF', 'Печать / PDF', 'Drucken / PDF', 'طباعة / PDF'],
        'gbp_note' => ['Tutarlar sterline (GBP) çevrilmiştir.', 'Amounts converted to pounds sterling (GBP).', 'Суммы пересчитаны в фунты стерлингов (GBP).', 'Beträge in Pfund Sterling (GBP) umgerechnet.', 'المبالغ محوّلة إلى الجنيه الإسترليني (GBP).'],
        'st_paid' => ['Ödendi', 'Paid', 'Оплачено', 'Bezahlt', 'مدفوع'],
        'st_late' => ['Gecikti', 'Late', 'Просрочено', 'Überfällig', 'متأخر'],
        'st_wait' => ['Bekliyor', 'Due', 'Ожидается', 'Fällig', 'مستحق'],
        'st_partial' => ['Eksik ödendi', 'Part-paid', 'Оплачено частично', 'Teilweise bezahlt', 'مدفوع جزئياً'],
        'st_today' => ['Bugün', 'Today', 'Сегодня', 'Heute', 'اليوم'],
        'st_empty' => ['Boş', 'Vacant', 'Свободно', 'Leer', 'شاغر'],
        'st_occupied' => ['Dolu', 'Occupied', 'Занято', 'Belegt', 'مشغول'],
        'st_vacant' => ['Müsait', 'Available', 'Свободно', 'Frei', 'متاح'],
        'st_own' => ['Kendi kullanımı', 'Own use', 'Личное пользование', 'Eigennutzung', 'استخدام شخصي'],
        'tenant' => ['Kiracı', 'Tenant', 'Арендатор', 'Mieter', 'المستأجر'],
        'rent_hist' => ['Kira ödemeleriniz', 'Your rent payments', 'Ваши платежи', 'Ihre Mietzahlungen', 'مدفوعات الإيجار'],
        'issue_h' => ['Arıza / sorun bildir', 'Report a problem', 'Сообщить о проблеме', 'Problem melden', 'الإبلاغ عن مشكلة'],
        'issue_p' => ['Evde bir arıza ya da sorun mu var? Kısaca yazın, varsa fotoğraf ekleyin. Bildiriminiz doğrudan ev yönetimine gider.', 'Something broken or not working? Describe it briefly and add photos if you can. It goes straight to the property manager.', 'Что-то сломалось? Опишите кратко и добавьте фото. Сообщение сразу попадёт к управляющему.', 'Etwas defekt? Beschreiben Sie es kurz und fügen Sie Fotos hinzu. Die Meldung geht direkt an die Verwaltung.', 'هل هناك عطل؟ صفه باختصار وأضف صوراً إن أمكن. يصل البلاغ مباشرة إلى إدارة العقار.'],
        'issue_title' => ['Konu (ör. “Banyo musluğu akıtıyor”)', 'Subject (e.g. “Bathroom tap is leaking”)', 'Тема (например, «Течёт кран в ванной»)', 'Betreff (z. B. „Wasserhahn im Bad tropft“)', 'الموضوع (مثلاً «صنبور الحمام يسرّب»)'],
        'issue_body' => ['Ayrıntı', 'Details', 'Подробности', 'Details', 'التفاصيل'],
        'send' => ['Gönder', 'Send', 'Отправить', 'Senden', 'إرسال'],
        'issue_ok' => ['Bildiriminiz iletildi. En kısa sürede dönüş yapılacak.', 'Your report has been sent. You will hear back soon.', 'Ваше сообщение отправлено. С вами скоро свяжутся.', 'Ihre Meldung wurde gesendet. Sie hören bald von uns.', 'تم إرسال بلاغك. سيتم التواصل معك قريباً.'],
        'issue_many' => ['Çok fazla bildirim gönderildi, lütfen biraz sonra tekrar deneyin.', 'Too many reports, please try again later.', 'Слишком много сообщений, попробуйте позже.', 'Zu viele Meldungen, bitte später erneut versuchen.', 'بلاغات كثيرة، حاول لاحقاً.'],
        'issues_open' => ['Açık bildirimleriniz', 'Your open reports', 'Ваши открытые заявки', 'Ihre offenen Meldungen', 'بلاغاتك المفتوحة'],
        'contact' => ['İletişim', 'Contact', 'Контакты', 'Kontakt', 'تواصل'],
        'invalid' => ['Bu bağlantı geçersiz ya da süresi dolmuş.', 'This link is invalid or has expired.', 'Ссылка недействительна или устарела.', 'Dieser Link ist ungültig oder abgelaufen.', 'هذا الرابط غير صالح أو منتهي الصلاحية.'],
        'powered' => ['AdaCasa altyapısıyla', 'Powered by AdaCasa', 'На платформе AdaCasa', 'Betrieben mit AdaCasa', 'بدعم من AdaCasa'],
        'private' => ['Bu sayfa size özeldir; bağlantıyı başkasıyla paylaşmayın.', 'This page is private to you; please do not share the link.', 'Эта страница только для вас; не передавайте ссылку.', 'Diese Seite ist nur für Sie; bitte den Link nicht weitergeben.', 'هذه الصفحة خاصة بك؛ لا تشارك الرابط.'],
        'rep_msg' => ['%1$s raporunuz hazır: gelir %2$s, gider ve ücretler %3$s, net %4$s.', 'Your %1$s report is ready: income %2$s, expenses and fees %3$s, net %4$s.', 'Отчёт за %1$s готов: доход %2$s, расходы и вознаграждение %3$s, чистыми %4$s.', 'Ihr Bericht für %1$s ist fertig: Einnahmen %2$s, Ausgaben und Gebühren %3$s, netto %4$s.', 'تقريرك عن %1$s جاهز: الدخل %2$s، المصروفات والرسوم %3$s، الصافي %4$s.'],
        'c_repair' => ['Tamir', 'Repair', 'Ремонт', 'Reparatur', 'إصلاح'], 'c_clean' => ['Temizlik', 'Cleaning', 'Уборка', 'Reinigung', 'تنظيف'],
        'c_furniture' => ['Eşya', 'Furniture', 'Мебель', 'Möbel', 'أثاث'], 'c_paint' => ['Boya', 'Painting', 'Покраска', 'Anstrich', 'دهان'],
        'c_bills' => ['Fatura', 'Bills', 'Счета', 'Rechnungen', 'فواتير'], 'c_aidat' => ['Aidat', 'Service charge', 'Обслуживание', 'Hausgeld', 'رسوم الخدمة'],
        'c_tax' => ['Vergi', 'Tax', 'Налог', 'Steuer', 'ضريبة'], 'c_insurance' => ['Sigorta', 'Insurance', 'Страховка', 'Versicherung', 'تأمين'],
        'c_commission' => ['Komisyon', 'Commission', 'Комиссия', 'Provision', 'عمولة'], 'c_other' => ['Diğer', 'Other', 'Другое', 'Sonstiges', 'أخرى'],
    ];
    $i = array_search($lang, ['tr', 'en', 'ru', 'de', 'ar'], true);
    $i = $i === false ? 0 : $i;
    return array_map(fn($v) => $v[$i] ?? $v[0], $all);
}

/* ---------- Dosya gösterimi ---------- */
add_action('init', function () {
    if (empty($_GET['ec_pm_f'])) {
        return;
    }
    global $wpdb;
    $id = (int) $_GET['ec_pm_f'];
    $exp = (int) ($_GET['e'] ?? 0);
    $sig = (string) ($_GET['s'] ?? '');
    if (!$id || $exp < time() || !hash_equals(ec_pm_file_sig($id, $exp), $sig)) {
        status_header(403);
        exit;
    }
    $f = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_files') . ' WHERE id = %d', $id), ARRAY_A);
    $path = $f ? ec_pm_dir() . '/' . $f['path'] : '';
    if (!empty($_GET['k']) && $f && str_starts_with($f['mime'], 'image/')) {
        $k = preg_replace('/\.jpg$/', '-k.jpg', $path);
        if (is_file($k)) {
            $path = $k;
        }
    }
    if (!$f || !is_file($path) || !str_starts_with(realpath($path), realpath(ec_pm_dir()))) {
        status_header(404);
        exit;
    }
    nocache_headers();
    header('Cache-Control: private, max-age=86400');
    header('Content-Type: ' . $f['mime']);
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: ' . ($f['mime'] === 'application/pdf' ? 'inline' : 'inline') . '; filename="' . rawurlencode((string) ($f['name'] ?: 'dosya')) . '"');
    readfile($path);
    exit;
}, 1);

/* ---------- Ortak sayfa iskeleti ---------- */
/**
 * 1.37: Hafif beyaz etiket — 100+ mülk paketi olan hesapta bağlantı sayfaları firmanın logosu, adı ve rengiyle açılır.
 * Ayar: ec_pm_brand_{hesap} = ['on' => 1|0, 'color' => '#rrggbb']; varsayılan açık. Altta küçük "AdaCasa altyapısıyla" kalır.
 */
function ec_pm_brand_eligible(array $acc): bool
{
    return ec_pm_limit($acc) >= 100;
}

function ec_pm_brand_settings(int $account_id): array
{
    $o = (array) get_option('ec_pm_brand_' . $account_id, []);
    $c = (string) ($o['color'] ?? '');
    return ['on' => !isset($o['on']) || !empty($o['on']), 'color' => preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? strtolower($c) : ''];
}

function ec_pm_brand(?array $acc): ?array
{
    if (!$acc || !ec_pm_brand_eligible($acc)) {
        return null;
    }
    $s = ec_pm_brand_settings((int) $acc['id']);
    if (!$s['on']) {
        return null;
    }
    return [
        'name' => (string) ($acc['name'] ?? ''),
        'logo' => !empty($acc['logo_path']) ? ec_image_urls($acc['logo_path'])['small'] : '',
        'color' => $s['color'],
    ];
}

function ec_pm_page_open(string $title, string $lang, ?array $acc = null): void
{
    nocache_headers();
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
    header('Content-Type: text/html; charset=utf-8');
    $rtl = $lang === 'ar';
    $brand = ec_pm_brand($acc);
    $GLOBALS['ec_pm_page_brand'] = $brand;
    $logo = $brand ? $brand['logo'] : (function_exists('get_site_icon_url') ? get_site_icon_url(64) : '');
    $siteName = $brand ? $brand['name'] : get_bloginfo('name');
    $brandCss = $brand && $brand['color'] ? ':root,:root:not(.x){--brand:' . $brand['color'] . '}' : '';
    echo '<!doctype html><html lang="' . esc_attr($lang) . '"' . ($rtl ? ' dir="rtl"' : '') . '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">'
        . '<title>' . esc_html($title) . '</title><style>
:root{--bg:#f4f6f9;--card:#fff;--ink:#14213d;--sub:#5b6476;--line:#e3e7ee;--brand:#0f2a4a;--ok:#14804a;--warn:#b7791f;--bad:#c53030}
@media(prefers-color-scheme:dark){:root{--bg:#0e1420;--card:#172033;--ink:#e8ecf3;--sub:#9aa6bb;--line:#26324a;--brand:#7fb2ff}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.5 system-ui,-apple-system,Segoe UI,Roboto,sans-serif}
.w{max-width:760px;margin:0 auto;padding:16px}.top{display:flex;align-items:center;gap:10px;margin-bottom:12px}.top img{width:32px;height:32px;border-radius:8px}
h1{font-size:20px;margin:0}h2{font-size:17px;margin:18px 0 8px}.sub{color:var(--sub);font-size:13px}
.c{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:14px;margin:10px 0;overflow-x:auto}
.row{display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;align-items:center}
.b{display:inline-flex;align-items:center;gap:6px;border:0;border-radius:10px;padding:10px 14px;font:inherit;font-weight:600;cursor:pointer;background:var(--brand);color:#fff;text-decoration:none}
.g{background:transparent;color:var(--ink);border:1px solid var(--line)}.ok{color:var(--ok)}.warn{color:var(--warn)}.bad{color:var(--bad)}
.tag{display:inline-block;border-radius:99px;padding:2px 9px;font-size:12px;font-weight:600;background:var(--line)}
.t-paid{background:#d9f3e4;color:#0b5d34}.t-late{background:#fde0e0;color:#9b1c1c}.t-wait,.t-today,.t-partial{background:#fdf0d5;color:#8a5a00}
input,textarea,select{width:100%;font:inherit;padding:10px;border:1px solid var(--line);border-radius:10px;background:var(--card);color:var(--ink);margin:4px 0 8px}
textarea{min-height:90px}table{width:100%;border-collapse:collapse;font-size:14px}th,td{padding:7px 6px;border-bottom:1px solid var(--line);text-align:start}td.n,th.n{text-align:end;white-space:nowrap}
.ph{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}.ph img{width:72px;height:72px;object-fit:cover;border-radius:8px}
.msg{padding:10px 12px;border-radius:10px;background:#d9f3e4;color:#0b5d34;margin:10px 0}.msg.err{background:#fde0e0;color:#9b1c1c}
pre{white-space:pre-wrap;font:inherit;margin:6px 0;padding:8px;border-radius:8px;background:var(--bg)}
@media print{.noprint{display:none!important}body{background:#fff;color:#000}.c{border:0;padding:0}}
.top img.wl{width:auto;max-width:150px;height:44px;object-fit:contain;border-radius:6px}.top.wl{border-bottom:3px solid var(--brand);padding-bottom:10px}
.pw{text-align:center;font-size:11px;color:var(--sub);margin:18px 0 6px}.pw a{color:inherit}
' . $brandCss . '</style></head><body><div class="w"><div class="top' . ($brand ? ' wl' : '') . '">' . ($logo ? '<img src="' . esc_url($logo) . '" alt="' . esc_attr($brand ? $siteName : '') . '"' . ($brand ? ' class="wl"' : '') . '>' : '') . '<div><h1>' . esc_html($title) . '</h1><div class="sub">' . esc_html($siteName) . '</div></div></div>';
}

function ec_pm_page_close(string $lang): void
{
    $T = ec_pm_page_t($lang);
    echo '<p class="sub noprint">🔒 ' . esc_html($T['private']) . '</p>';
    if (!empty($GLOBALS['ec_pm_page_brand'])) {
        echo '<p class="pw">' . esc_html($T['powered']) . ' · <a href="' . esc_url(home_url('/')) . '" target="_blank" rel="noopener">adacasa.com</a></p>';
    }
    echo '</div></body></html>';
    exit;
}

function ec_pm_page_files(array $f): string
{
    if (!$f) {
        return '';
    }
    $h = '<div class="ph">';
    foreach ($f as $x) {
        $h .= $x['img'] ? '<a href="' . esc_url($x['url']) . '" target="_blank" rel="noopener"><img src="' . esc_url($x['thumb']) . '" alt=""></a>' : '<a class="tag" href="' . esc_url($x['url']) . '" target="_blank" rel="noopener">📄 ' . esc_html((string) $x['name']) . '</a>';
    }
    return $h . '</div>';
}

/** Yüklenen çoklu dosyaları ($_FILES['ph']) kaydeder; en çok $max */
function ec_pm_page_upload(int $account_id, int $prop_id, ?int $person_id, int $max = 6): array
{
    $ids = [];
    if (empty($_FILES['ph']['name']) || !is_array($_FILES['ph']['name'])) {
        return $ids;
    }
    foreach (array_slice(array_keys($_FILES['ph']['name']), 0, $max) as $i) {
        if ((int) ($_FILES['ph']['error'][$i] ?? 1) !== UPLOAD_ERR_OK) {
            continue;
        }
        $f = ec_pm_file_store($account_id, ['name' => $_FILES['ph']['name'][$i], 'type' => $_FILES['ph']['type'][$i], 'tmp_name' => $_FILES['ph']['tmp_name'][$i], 'size' => $_FILES['ph']['size'][$i]], $prop_id, $person_id);
        if (!is_wp_error($f)) {
            $ids[] = (int) $f['id'];
        }
    }
    return $ids;
}

/* ---------- Kişi sayfası: temizlikçi / tamirci / ev sahibi ---------- */
add_action('template_redirect', function () {
    if (empty($_GET['ec_pm']) || !is_string($_GET['ec_pm'])) {
        return;
    }
    global $wpdb;
    $tok = preg_replace('/[^A-Za-z0-9]/', '', (string) $_GET['ec_pm']);
    $pp = strlen($tok) === 24 ? $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_people') . ' WHERE token = %s AND active = 1', $tok), ARRAY_A) : null;
    $lang = $pp ? ec_pm_lng($pp['lang']) : 'tr';
    $T = ec_pm_page_t($lang);
    if (!$pp) {
        status_header(404);
        ec_pm_page_open($T['title'], $lang);
        echo '<div class="c">' . esc_html($T['invalid']) . '</div>';
        ec_pm_page_close($lang);
    }
    $acc = ec_agent((int) $pp['account_id']);
    $aid = (int) $pp['account_id'];
    $msg = '';
    // İş güncelleme (başladım / bitti + not + fotoğraf)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pp['role'] !== 'owner') {
        $t = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_tasks') . " WHERE id = %d AND person_id = %d AND status IN ('new','open')", (int) ($_POST['t'] ?? 0), $pp['id']), ARRAY_A);
        if ($t) {
            $ids = ec_pm_page_upload($aid, (int) $t['prop_id'], (int) $pp['id']);
            $f = ['updated_at' => ec_now()];
            if ($ids) {
                $f['files'] = implode(',', array_slice(array_merge(array_filter(explode(',', (string) $t['files'])), $ids), 0, 20));
            }
            $note = ec_pm_str(wp_unslash($_POST['note'] ?? ''), 255);
            if ($note) {
                $f['done_note'] = $note;
            }
            $act = (string) ($_POST['act'] ?? '');
            if ($act === 'done') {
                $f['status'] = 'done';
                $f['done_at'] = ec_now();
            } elseif ($act === 'start') {
                $f['status'] = 'open';
                if ($t['kind'] === 'clean') {
                    $wpdb->update(ec_table('pm_props'), ['clean_status' => 'cleaning'], ['id' => $t['prop_id']]);
                }
            }
            $wpdb->update(ec_table('pm_tasks'), $f, ['id' => $t['id']]);
            $nt = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_tasks') . ' WHERE id = %d', $t['id']), ARRAY_A);
            ec_pm_task_after($nt, $t);
            if ($act === 'done' && $acc) {
                $p = ec_pm_row('pm_props', (int) $t['prop_id'], $aid);
                ec_pm_notify($acc, '✅ ' . ec_pm_task_title($t) . ' bitti: ' . ($p ? ec_pm_prop_label($p) : ''), $pp['name'] . ($note ? ' · ' . $note : '') . ($ids ? ' · 📷 ' . count($ids) : '') . ($t['kind'] === 'clean' ? ' · ev yeni misafire hazır' : ''));
            }
            wp_safe_redirect(add_query_arg(['ec_pm' => $tok, 'ok' => 1], home_url('/')));
            exit;
        }
    }
    if (!empty($_GET['ok'])) {
        $msg = $T['saved'];
    }
    ec_pm_page_open($T['title'], $lang, $acc ?: null);
    echo '<p>' . esc_html(sprintf($T['hello'], $pp['name'])) . ' · <span class="sub">' . esc_html($acc['name'] ?? '') . '</span></p>';
    if ($msg) {
        echo '<div class="msg">' . esc_html($msg) . '</div>';
    }
    if ($pp['role'] === 'owner') {
        ec_pm_owner_page($pp, $acc, $T, $lang);
        ec_pm_page_close($lang);
    }
    $today = wp_date('Y-m-d');
    $tasks = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_tasks') . " WHERE person_id = %d AND status IN ('new','open') AND (due_date IS NULL OR due_date <= %s) ORDER BY due_date IS NULL, due_date, id LIMIT 60", $pp['id'], wp_date('Y-m-d', strtotime('+14 days'))), ARRAY_A);
    echo '<h2>' . esc_html($T['my_jobs']) . '</h2>';
    if (!$tasks) {
        echo '<div class="c">' . esc_html($T['no_jobs']) . '</div>';
    }
    foreach ($tasks as $t) {
        $p = ec_pm_row('pm_props', (int) $t['prop_id'], $aid);
        if (!$p) {
            continue;
        }
        $files = ec_pm_files_present($aid, array_filter(array_map('intval', explode(',', (string) $t['files']))));
        $b = $t['booking_id'] ? $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('bookings') . ' WHERE id = %d', $t['booking_id']), ARRAY_A) : null;
        $next = $p['unit_id'] ? $wpdb->get_row($wpdb->prepare('SELECT check_in, guests FROM ' . ec_table('bookings') . ' WHERE unit_id = %d AND check_in >= %s ORDER BY check_in LIMIT 1', $p['unit_id'], $t['due_date'] ?: $today), ARRAY_A) : null;
        echo '<div class="c" id="t' . (int) $t['id'] . '"><div class="row"><b>' . esc_html(ec_pm_prop_label($p)) . '</b><span class="tag">' . esc_html($t['title'] ?: $T['k_' . $t['kind']]) . '</span></div>';
        echo '<div class="sub">' . ($t['due_date'] ? esc_html($T['due'] . ': ' . ec_pm_date($t['due_date'])) . ($t['due_date'] < $today ? ' · <b class="bad">' . esc_html($T['late']) . '</b>' : '') : '')
            . ($b ? ' · ' . esc_html($T['guest_out'] . ': ' . ec_pm_date($b['check_out'])) : '') . ($next ? ' · ' . esc_html($T['next_in'] . ': ' . ec_pm_date($next['check_in'])) . ($next['guests'] ? ' (' . (int) $next['guests'] . ')' : '') : '') . '</div>';
        if ($p['address']) {
            echo '<div>📍 <a href="https://maps.google.com/?q=' . esc_attr(rawurlencode($p['address'])) . '" target="_blank" rel="noopener">' . esc_html($p['address']) . '</a></div>';
        }
        if ($t['body']) {
            echo '<pre>' . esc_html($t['body']) . '</pre>';
        }
        if ($p['access_info'] && $p['kind'] === 'daily') {
            echo '<div class="sub">🔑 ' . esc_html($T['access']) . ': ' . esc_html($p['access_info']) . '</div>';
        }
        echo ec_pm_page_files(array_values($files));
        echo '<form class="noprint" method="post" enctype="multipart/form-data"><input type="hidden" name="t" value="' . (int) $t['id'] . '">'
            . '<label class="sub">' . esc_html($T['photos']) . '<input type="file" name="ph[]" accept="image/*" multiple capture="environment"></label>'
            . '<label class="sub">' . esc_html($T['note']) . '<input name="note" maxlength="255"></label>'
            . '<div class="row">' . ($t['status'] === 'new' || ($t['kind'] === 'clean' && $p['clean_status'] !== 'cleaning') ? '<button class="b g" name="act" value="start">' . esc_html($T['start']) . '</button>' : '<span class="sub">⏳ ' . esc_html($T['in_progress']) . '</span>')
            . '<button class="b" name="act" value="done">' . esc_html($T['finish']) . '</button></div></form></div>';
    }
    $done = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_tasks') . " WHERE person_id = %d AND status = 'done' AND done_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 14 DAY) ORDER BY done_at DESC LIMIT 20", $pp['id']), ARRAY_A);
    if ($done) {
        echo '<h2>' . esc_html($T['done_recent']) . '</h2><div class="c"><table>';
        foreach ($done as $t) {
            $p = ec_pm_row('pm_props', (int) $t['prop_id'], $aid);
            echo '<tr><td>' . esc_html($p ? ec_pm_prop_label($p) : '') . '</td><td>' . esc_html($t['title'] ?: $T['k_' . $t['kind']]) . '</td><td class="n">' . esc_html(get_date_from_gmt($t['done_at'], 'd.m H:i')) . '</td></tr>';
        }
        echo '</table></div>';
    }
    ec_pm_page_close($lang);
}, 1);

/** Ev sahibi görünümü: mülkleri (durum) + aylık rapor */
function ec_pm_owner_page(array $pp, ?array $acc, array $T, string $lang): void
{
    global $wpdb;
    $aid = (int) $pp['account_id'];
    $month = preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['ay'] ?? '')) ? (string) $_GET['ay'] : wp_date('Y-m', strtotime(wp_date('Y-m-01') . ' 12:00:00 -1 month'));
    $acc && ec_pm_sync($aid);
    $props = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_props') . ' WHERE account_id = %d AND owner_id = %d AND archived = 0 ORDER BY group_name, code, name', $aid, $pp['id']), ARRAY_A);
    $today = wp_date('Y-m-d');
    echo '<h2 class="noprint">' . esc_html($T['props']) . '</h2><div class="c noprint"><table>';
    foreach ($props as $p) {
        $st = 'empty';
        $who = '';
        if ($p['kind'] === 'own') {
            $st = 'own';
        } elseif ($p['kind'] === 'daily') {
            $occ = $p['unit_id'] ? $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('bookings') . ' WHERE unit_id = %d AND check_in <= %s AND check_out > %s', $p['unit_id'], $today, $today)) : null;
            $st = $occ ? 'occupied' : 'vacant';
        } elseif ($l = ec_pm_active_lease((int) $p['id'])) {
            $who = (string) $l['tenant_name'];
            $c = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_charges') . " WHERE lease_id = %d AND kind = 'rent' AND period <= %s ORDER BY period DESC LIMIT 1", $l['id'], substr($today, 0, 7)), ARRAY_A);
            $late = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('pm_charges') . " WHERE lease_id = %d AND kind = 'rent' AND paid < amount AND due_date < %s", $l['id'], $today));
            $st = $late ? 'late' : ($c ? ec_pm_charge_state($c, $today) : 'wait');
        }
        echo '<tr><td><b>' . esc_html(ec_pm_prop_label($p)) . '</b>' . ($who ? '<br><span class="sub">' . esc_html($T['tenant'] . ': ' . $who) . '</span>' : '') . '</td><td class="n"><span class="tag t-' . esc_attr($st) . '">' . esc_html($T['st_' . $st] ?? $st) . '</span></td></tr>';
    }
    echo '</table></div>';
    $rep = ec_pm_report($aid, $month, (int) $pp['id']);
    $opts = '';
    for ($i = 0; $i < 13; $i++) {
        $m = wp_date('Y-m', strtotime(wp_date('Y-m-01') . " 12:00:00 -$i month"));
        $opts .= '<option value="' . esc_attr($m) . '"' . selected($m, $month, false) . '>' . esc_html(ec_pm_period_name($m, $lang)) . '</option>';
    }
    echo '<h2>' . esc_html($T['report'] . ' — ' . ec_pm_period_name($month, $lang)) . '</h2>';
    echo '<form class="row noprint" method="get"><input type="hidden" name="ec_pm" value="' . esc_attr($pp['token']) . '"><select name="ay" onchange="this.form.submit()" style="max-width:220px">' . $opts . '</select><button type="button" class="b g" onclick="print()">🖨 ' . esc_html($T['print']) . '</button></form>';
    $mo = fn($v) => ec_pm_money((float) $v, 'GBP');
    echo '<div class="c"><table><thead><tr><th></th><th class="n">' . esc_html($T['expected']) . '</th><th class="n">' . esc_html($T['income']) . '</th><th class="n">' . esc_html($T['expense']) . '</th><th class="n">' . esc_html($T['fee']) . '</th><th class="n">' . esc_html($T['net']) . '</th></tr></thead><tbody>';
    foreach ($rep['rows'] as $r) {
        echo '<tr><td>' . esc_html(($r['code'] ? $r['code'] . ' · ' : '') . $r['name']) . '</td><td class="n">' . esc_html($mo($r['due'])) . '</td><td class="n">' . esc_html($mo($r['income'])) . '</td><td class="n">' . esc_html($mo($r['expense'])) . '</td><td class="n">' . esc_html($mo($r['fee'])) . '</td><td class="n"><b>' . esc_html($mo($r['net'])) . '</b></td></tr>';
        foreach ($r['expenses'] as $e) {
            echo '<tr class="sub"><td colspan="3">↳ ' . esc_html(ec_pm_date($e['date']) . ' · ' . ($T['c_' . $e['category']] ?? $e['category']) . ($e['note'] ? ' · ' . $e['note'] : '')) . '</td><td class="n">' . esc_html(ec_pm_money($e['amount'], $e['cur'])) . '</td><td></td><td></td></tr>';
        }
    }
    $t = $rep['total'];
    echo '<tr><th>' . esc_html($T['total']) . '</th><th class="n">' . esc_html($mo($t['due'])) . '</th><th class="n">' . esc_html($mo($t['income'])) . '</th><th class="n">' . esc_html($mo($t['expense'])) . '</th><th class="n">' . esc_html($mo($t['fee'])) . '</th><th class="n">' . esc_html($mo($t['net'])) . '</th></tr></tbody></table><p class="sub">' . esc_html($T['gbp_note']) . '</p></div>';
    if ($acc) {
        $ph = $acc['whatsapp'] ?: $acc['phone'];
        echo '<p class="sub">' . esc_html($T['contact']) . ': <b>' . esc_html($acc['name']) . '</b>' . ($ph ? ' · <a href="' . esc_url(ec_pm_wa($ph)) . '">' . esc_html($ph) . '</a>' : '') . ($acc['email'] ? ' · ' . esc_html($acc['email']) : '') . '</p>';
    }
}

/* ---------- Kiracı sayfası ---------- */
add_action('template_redirect', function () {
    if (empty($_GET['ec_pm_k']) || !is_string($_GET['ec_pm_k'])) {
        return;
    }
    global $wpdb;
    $tok = preg_replace('/[^A-Za-z0-9]/', '', (string) $_GET['ec_pm_k']);
    $l = strlen($tok) === 24 ? $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_leases') . " WHERE token = %s AND status = 'active'", $tok), ARRAY_A) : null;
    $lang = $l ? ec_pm_lng($l['tenant_lang']) : 'tr';
    $T = ec_pm_page_t($lang);
    $p = $l ? ec_pm_row('pm_props', (int) $l['prop_id'], (int) $l['account_id']) : null;
    if (!$l || !$p || $p['archived']) {
        status_header(404);
        ec_pm_page_open($T['title'], $lang);
        echo '<div class="c">' . esc_html($T['invalid']) . '</div>';
        ec_pm_page_close($lang);
    }
    $aid = (int) $l['account_id'];
    $acc = ec_agent($aid);
    $msg = '';
    $err = false;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $title = ec_pm_str(wp_unslash($_POST['title'] ?? ''), 190);
        $body = ec_pm_text(wp_unslash($_POST['body'] ?? ''), 3000);
        if (!empty($_POST['website'])) {
            $title = null; // tuzak alan
        }
        if ($title && function_exists('ec_rate_limited') && ec_rate_limited('pmissue', 5, HOUR_IN_SECONDS)) {
            $msg = $T['issue_many'];
            $err = true;
        } elseif ($title) {
            $ids = ec_pm_page_upload($aid, (int) $p['id'], null, 4);
            $wpdb->insert(ec_table('pm_tasks'), ['account_id' => $aid, 'prop_id' => $p['id'], 'kind' => 'repair', 'title' => $title, 'body' => $body, 'status' => 'new', 'source' => 'tenant',
                'lease_id' => $l['id'], 'files' => implode(',', $ids), 'created_at' => ec_now(), 'updated_at' => ec_now()]);
            $tid = (int) $wpdb->insert_id;
            $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('pm_props') . " SET clean_status = 'issue' WHERE id = %d AND kind = 'daily' AND clean_status = 'ready'", $p['id']));
            if ($acc) {
                $wa = ec_pm_wa($l['tenant_phone']);
                ec_pm_notify($acc, '🛠 Arıza bildirimi: ' . ec_pm_prop_label($p), ($l['tenant_name'] ?: 'Kiracı') . ': ' . $title . ($body ? "\n" . mb_substr($body, 0, 300) : '') . ($ids ? "\n📷 " . count($ids) . ' fotoğraf' : ''),
                    array_values(array_filter([[['text' => '🏢 Mülk Yönetimi', 'url' => ec_pm_panel_url('t' . $tid, ec_pm_lang($acc))]], $wa ? [['text' => '💬 Kiracıya yaz', 'url' => $wa]] : null])), 'ec-pm-issue-' . $tid);
            }
            wp_safe_redirect(add_query_arg(['ec_pm_k' => $tok, 'ok' => 1], home_url('/')));
            exit;
        }
    }
    if (!empty($_GET['ok'])) {
        $msg = $T['issue_ok'];
    }
    ec_pm_page_open($T['title'], $lang, $acc ?: null);
    echo '<p>' . esc_html(sprintf($T['hello'], $l['tenant_name'] ?: $T['tenant'])) . '</p><div class="c"><b>🏠 ' . esc_html($p['name']) . '</b>' . ($p['address'] ? '<div class="sub">' . esc_html($p['address']) . '</div>' : '') . '</div>';
    if ($msg) {
        echo '<div class="msg' . ($err ? ' err' : '') . '">' . esc_html($msg) . '</div>';
    }
    echo '<h2>🛠 ' . esc_html($T['issue_h']) . '</h2><div class="c"><p class="sub">' . esc_html($T['issue_p']) . '</p><form method="post" enctype="multipart/form-data">'
        . '<label>' . esc_html($T['issue_title']) . '<input name="title" required maxlength="190"></label>'
        . '<label>' . esc_html($T['issue_body']) . '<textarea name="body" maxlength="3000"></textarea></label>'
        . '<label>' . esc_html($T['photos']) . '<input type="file" name="ph[]" accept="image/*" multiple></label>'
        . '<input name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">'
        . '<button class="b">' . esc_html($T['send']) . '</button></form></div>';
    $open = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_tasks') . " WHERE lease_id = %d AND source = 'tenant' AND (status IN ('new','open') OR done_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)) ORDER BY id DESC LIMIT 10", $l['id']), ARRAY_A);
    if ($open) {
        echo '<h2>' . esc_html($T['issues_open']) . '</h2><div class="c"><table>';
        foreach ($open as $t) {
            echo '<tr><td>' . esc_html((string) $t['title']) . '<br><span class="sub">' . esc_html(get_date_from_gmt($t['created_at'], 'd.m.Y')) . '</span></td><td class="n">' . ($t['status'] === 'done' ? '<span class="tag t-paid">✓</span>' : '<span class="tag t-wait">' . esc_html($T['in_progress']) . '</span>') . '</td></tr>';
        }
        echo '</table></div>';
    }
    $ch = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_charges') . " WHERE lease_id = %d AND kind = 'rent' AND amount > 0 ORDER BY period DESC LIMIT 12", $l['id']), ARRAY_A);
    if ($ch) {
        $today = wp_date('Y-m-d');
        echo '<h2>' . esc_html($T['rent_hist']) . '</h2><div class="c"><table>';
        foreach ($ch as $c) {
            $st = ec_pm_charge_state($c, $today);
            echo '<tr><td>' . esc_html(ec_pm_period_name($c['period'], $lang)) . '<br><span class="sub">' . esc_html(ec_pm_date($c['due_date'])) . '</span></td><td class="n">' . esc_html(ec_pm_money((float) $c['amount'], $c['currency'])) . '</td><td class="n"><span class="tag t-' . esc_attr($st) . '">' . esc_html($T['st_' . $st] ?? $st) . '</span></td></tr>';
        }
        echo '</table></div>';
    }
    if ($acc) {
        $ph = $acc['whatsapp'] ?: $acc['phone'];
        echo '<p class="sub">' . esc_html($T['contact']) . ': <b>' . esc_html($acc['name']) . '</b>' . ($ph ? ' · <a href="' . esc_url(ec_pm_wa($ph)) . '">' . esc_html($ph) . '</a>' : '') . '</p>';
    }
    ec_pm_page_close($lang);
}, 1);
