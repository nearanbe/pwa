<?php
/**
 * Ofisler Arası Paylaşım — AdaCasa MLS (1.38.0, db 28).
 *
 * Yalnız profesyonel üyelere (emlak ofisi, inşaat firması, danışman) açık, halka KAPALI ortak havuz:
 *   - Portföy: üye yayındaki ilanını havuza açar ve karşı emlakçıya vereceği komisyon payını (%) yazar (mls_shares).
 *   - Talep: üye müşterisinin aradığını (kriter + not) havuza koyar; müşterinin adı/telefonu ASLA girilmez,
 *     nottaki telefon/e-posta ec_crm_redact ile silinir (mls_reqs, 90 gün geçerli).
 *   - Eşleşme: saatlik (ec_mls_hourly) ve talep/portföy eklenince hemen; yeni eşleşmede iki emlakçıya Telegram + bildirim (mls_matches).
 *   - Ortak çalışma teklifi (mls_offers): "Alıcım var" (ilana) ya da "Portföyümde var" (talebe).
 *     Karşı taraf kabul edince iki emlakçının iletişim bilgisi birbirine açılır; sonra "Tamamlandı" ya da "İptal".
 *   - Kendi ofisinin (ekip) ilanları/talepleri havuzda gösterilmez.
 * Katılım kuralları kabul edilmeden havuz görülmez (agents.mls_at). Ayar: ec_mls [on, need_pkg].
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_MLS_KINDS = ['ofis', 'insaat', 'danisman'];
const EC_MLS_REQ_DAYS = 90;

function ec_mls_settings(): array
{
    return array_merge(['on' => 1, 'need_pkg' => 0], (array) get_option('ec_mls', []));
}

/** Kendi ofis grubu (ofis + danışmanları): havuzda birbirlerini görmezler */
function ec_mls_group(array $agent): array
{
    $lead = (function_exists('ec_team_parent') ? ec_team_parent($agent) : null) ?: $agent;
    return function_exists('ec_crm_scope') ? array_values(array_unique(array_map('intval', ec_crm_scope($lead)))) : [(int) $agent['id']];
}

/** Katılabilir mi? @return true|WP_Error */
function ec_mls_can_join(array $agent)
{
    $s = ec_mls_settings();
    if (empty($s['on'])) {
        return new WP_Error('ec_mls_off', ec_mls_t('off'), ['status' => 403]);
    }
    if (!in_array($agent['kind'], EC_MLS_KINDS, true)) {
        return new WP_Error('ec_mls_kind', ec_mls_t('kind'), ['status' => 403]);
    }
    if ($agent['status'] !== 'active') {
        return new WP_Error('ec_mls_status', ec_mls_t('status'), ['status' => 403]);
    }
    if (!empty($s['need_pkg']) && function_exists('ec_subscriptions_active') && !ec_subscriptions_active((int) $agent['id']) && !(function_exists('ec_package_exempt') && ec_package_exempt($agent))) {
        return new WP_Error('ec_mls_pkg', ec_mls_t('pkg'), ['status' => 402]);
    }
    return true;
}

function ec_mls_member(array $agent): bool
{
    return !empty($agent['mls_at']) && ec_mls_can_join($agent) === true;
}

/** Sunucu tarafı kısa metinler (hata/bildirim). Sıra: tr, en, ru, de, ar */
function ec_mls_t(string $k, string $lang = 'tr'): string
{
    static $T = null;
    $T ??= [
        'off' => ['Ofisler arası paylaşım şu an kapalı.', 'Agent sharing is currently closed.', 'Обмен между агентствами сейчас закрыт.', 'Der Maklerverbund ist derzeit geschlossen.', 'المشاركة بين المكاتب مغلقة حالياً.'],
        'kind' => ['Ofisler arası paylaşım yalnız emlak ofisleri, inşaat firmaları ve danışmanlara açıktır.', 'Agent sharing is open only to agencies, developers and agents.', 'Обмен доступен только агентствам, застройщикам и агентам.', 'Der Verbund steht nur Maklerbüros, Bauträgern und Maklern offen.', 'المشاركة متاحة فقط لمكاتب العقارات والمطورين والوكلاء.'],
        'status' => ['Hesabınız onaylandıktan sonra katılabilirsiniz.', 'You can join once your account is approved.', 'Присоединиться можно после одобрения аккаунта.', 'Sie können nach Freigabe Ihres Kontos beitreten.', 'يمكنك الانضمام بعد اعتماد حسابك.'],
        'pkg' => ['Ofisler arası paylaşım için aktif bir paket gerekir.', 'An active plan is required for agent sharing.', 'Для обмена нужен активный пакет.', 'Für den Verbund ist ein aktives Paket nötig.', 'تحتاج إلى باقة نشطة للمشاركة.'],
        'join' => ['Önce katılım kurallarını kabul edin.', 'Please accept the sharing rules first.', 'Сначала примите правила обмена.', 'Bitte zuerst die Regeln akzeptieren.', 'يرجى قبول قواعد المشاركة أولاً.'],
        'not_found' => ['Kayıt bulunamadı.', 'Not found.', 'Не найдено.', 'Nicht gefunden.', 'غير موجود.'],
        'not_yours' => ['Bu ilan sizin ya da ofisinizin değil.', 'This listing is not yours or your agency’s.', 'Это объявление не ваше.', 'Dieses Inserat gehört nicht Ihnen.', 'هذا الإعلان ليس لك.'],
        'not_pub' => ['Yalnız yayındaki ilanlar havuza açılabilir.', 'Only published listings can be shared.', 'Делиться можно только опубликованными объявлениями.', 'Nur veröffentlichte Inserate können geteilt werden.', 'يمكن مشاركة الإعلانات المنشورة فقط.'],
        'pct' => ['Pay %10 ile %100 arasında olmalı.', 'Share must be between 10% and 100%.', 'Доля должна быть от 10% до 100%.', 'Anteil muss zwischen 10 % und 100 % liegen.', 'يجب أن تكون الحصة بين 10% و100%.'],
        'crit' => ['En az ilan türü ve şehir ya da bütçe seçin.', 'Choose at least a type and a city or budget.', 'Укажите хотя бы тип и город или бюджет.', 'Mindestens Art und Stadt oder Budget wählen.', 'اختر النوع والمدينة أو الميزانية على الأقل.'],
        'own' => ['Kendi ofisinize teklif gönderemezsiniz.', 'You cannot send an offer to your own agency.', 'Нельзя отправить предложение своему агентству.', 'Kein Angebot an das eigene Büro.', 'لا يمكنك إرسال عرض لمكتبك.'],
        'dup' => ['Bu teklif zaten gönderildi.', 'This offer has already been sent.', 'Это предложение уже отправлено.', 'Dieses Angebot wurde bereits gesendet.', 'تم إرسال هذا العرض بالفعل.'],
        'many' => ['Bugünkü teklif sınırına ulaştınız.', 'You reached today’s offer limit.', 'Достигнут дневной лимит предложений.', 'Tageslimit für Angebote erreicht.', 'وصلت إلى حد العروض اليومي.'],
        'state' => ['Bu teklif artık bu işlem için uygun değil.', 'This offer can no longer be changed this way.', 'Это предложение больше нельзя изменить так.', 'Dieses Angebot kann so nicht mehr geändert werden.', 'لا يمكن تعديل هذا العرض بهذه الطريقة.'],
        'private_off' => ['Bu ilan yalnız havuzda yayında. Havuzdan çıkarmak için önce ilan formunda “Yalnız ofisler arası havuzda göster” seçeneğini kaldırın.', 'This listing is live only in the pool. To remove it, first untick “Show only in the agent network” on the listing form.', 'Это объявление опубликовано только в пуле. Чтобы убрать его, сначала снимите в форме отметку «Показывать только в сети агентств».', 'Dieses Inserat ist nur im Pool online. Entfernen Sie zuerst im Inseratsformular das Häkchen „Nur im Maklerverbund zeigen“.', 'هذا الإعلان منشور في المجمع فقط. لإزالته ألغِ أولاً خيار «إظهار في شبكة المكاتب فقط» في نموذج الإعلان.'],
        'private_kind' => ['“Yalnız havuzda” seçeneği yalnız ofisler arası paylaşıma katılmış, onaylı üyeler içindir. Panelim → Ofisler Arası’ndan katılabilirsiniz.', 'The “network only” option is for approved members who have joined the agent network (My panel → Agent Network).', 'Вариант «только в сети» доступен подтверждённым участникам сети агентств (Кабинет → Сеть агентств).', 'Die Option „nur im Verbund“ gilt für bestätigte Mitglieder des Maklerverbunds (Mein Bereich → Maklerverbund).', 'خيار «الشبكة فقط» متاح للأعضاء المعتمدين المنضمين إلى شبكة المكاتب (لوحتي ← شبكة المكاتب).'],
        'private_owner' => ['“Yalnız havuzda” için mal sahibinin, ilanın yalnız ofisler arasında paylaşılmasına yazılı izin verdiğini onaylayın.', 'For “agent network only”, confirm that the owner has agreed in writing to the listing being shared only between agencies.', 'Для режима «только в сети агентств» подтвердите, что собственник письменно согласился, чтобы объявление показывалось только агентствам.', 'Für „nur im Maklerverbund“ bestätigen Sie, dass der Eigentümer schriftlich zugestimmt hat, dass das Inserat nur zwischen Büros geteilt wird.', 'لخيار «شبكة المكاتب فقط» أكّد أن المالك وافق كتابيًا على مشاركة الإعلان بين المكاتب فقط.'],
        'req_many' => ['En fazla 50 açık talep olabilir.', 'You can have at most 50 open requests.', 'Не более 50 открытых запросов.', 'Höchstens 50 offene Gesuche.', 'الحد الأقصى 50 طلباً مفتوحاً.'],
    ];
    $i = array_search($lang, ['tr', 'en', 'ru', 'de', 'ar'], true);
    return $T[$k][$i === false ? 0 : $i] ?? $k;
}

function ec_mls_lang(array $agent): string
{
    $l = function_exists('ec_pm_lang') ? ec_pm_lang($agent) : 'tr';
    return in_array($l, EC_LANGS, true) ? $l : 'tr';
}

function ec_mls_panel_url(string $view = '', string $lang = 'tr'): string
{
    $u = add_query_arg('bolum', 'mls', ec_url_section('panel', $lang));
    return $view ? $u . '#' . $view : $u;
}

/** Emlakçıya Telegram + anlık bildirim */
function ec_mls_notify(array $agent, string $title, string $body, string $view = '', array $buttons = []): void
{
    $url = ec_mls_panel_url($view, ec_mls_lang($agent));
    if (function_exists('ec_push_agent')) {
        ec_push_agent((int) $agent['id'], ['title' => $title, 'body' => mb_substr($body, 0, 180), 'url' => $url, 'tag' => 'ec-mls-' . md5($title . $body)]);
    }
    if (!empty($agent['telegram_chat_id']) && function_exists('ec_tg_send') && function_exists('ec_tg_ready') && ec_tg_ready()) {
        $buttons[] = [['text' => '🤝 Ofisler Arası', 'url' => $url]];
        ec_tg_send($agent['telegram_chat_id'], '<b>' . ec_tg_esc($title) . "</b>\n" . ec_tg_esc($body), $buttons);
    }
}

function ec_mls_agent_label(?array $a): string
{
    if (!$a) {
        return '—';
    }
    return $a['name'] . (!empty($a['office']) && $a['office'] !== $a['name'] ? ' (' . $a['office'] . ')' : '');
}

/* ---------------- Katılım ---------------- */

function ec_mls_join(array $agent, float $pct)
{
    $ok = ec_mls_can_join($agent);
    if (is_wp_error($ok)) {
        return $ok;
    }
    if ($pct < 10 || $pct > 100) {
        return new WP_Error('ec_mls_pct', ec_mls_t('pct', ec_mls_lang($agent)), ['status' => 400]);
    }
    global $wpdb;
    $wpdb->update(ec_table('agents'), ['mls_at' => $agent['mls_at'] ?: ec_now(), 'mls_pct' => round($pct, 2), 'updated_at' => ec_now()], ['id' => $agent['id']]);
    return true;
}

function ec_mls_leave(array $agent): void
{
    global $wpdb;
    $aid = (int) $agent['id'];
    $wpdb->update(ec_table('agents'), ['mls_at' => null], ['id' => $aid]);
    // yalnız havuzdaki ilanlar başka yerde görünmediği için pasife alınır (silinmez; herkese açmak için yeniden yayınlanabilir)
    foreach ($wpdb->get_col($wpdb->prepare('SELECT s.listing_id FROM ' . ec_table('mls_shares') . ' s JOIN ' . ec_table('listings') . " l ON l.id = s.listing_id AND l.status = 'mls' WHERE s.agent_id = %d", $aid)) as $lid) {
        $wpdb->update(ec_table('listings'), ['status' => 'passive', 'updated_at' => ec_now()], ['id' => (int) $lid]);
    }
    $wpdb->delete(ec_table('mls_shares'), ['agent_id' => $aid]);
    $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('mls_reqs') . " SET status = 'closed', updated_at = %s WHERE agent_id = %d AND status = 'open'", ec_now(), $aid));
    $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('mls_offers') . " SET status = 'cancelled', updated_at = %s WHERE (from_id = %d OR to_id = %d) AND status = 'pending'", ec_now(), $aid, $aid));
}

/* ---------------- Portföy paylaşımı ---------------- */

/** @return array|WP_Error ilan satırı (yönetme yetkisi varsa) */
function ec_mls_my_listing(array $agent, int $lid)
{
    $l = ec_listing_row($lid);
    if (!$l) {
        return new WP_Error('ec_not_found', ec_mls_t('not_found', ec_mls_lang($agent)), ['status' => 404]);
    }
    $scope = function_exists('ec_crm_scope') ? array_map('intval', ec_crm_scope($agent)) : [(int) $agent['id']];
    if (!in_array((int) $l['agent_id'], $scope, true)) {
        return new WP_Error('ec_forbidden', ec_mls_t('not_yours', ec_mls_lang($agent)), ['status' => 403]);
    }
    return $l;
}

/** pct null = havuzdan çıkar */
function ec_mls_share(array $agent, int $lid, ?float $pct, string $note = '')
{
    global $wpdb;
    $lang = ec_mls_lang($agent);
    $l = ec_mls_my_listing($agent, $lid);
    if (is_wp_error($l)) {
        return $l;
    }
    if ($pct === null) {
        if (ec_mls_private($lid)) {
            return new WP_Error('ec_mls_private', ec_mls_t('private_off', $lang), ['status' => 400]);
        }
        $wpdb->delete(ec_table('mls_shares'), ['listing_id' => $lid]);
        return true;
    }
    if (!in_array($l['status'], ['published', 'mls'], true)) {
        return new WP_Error('ec_mls_pub', ec_mls_t('not_pub', $lang), ['status' => 400]);
    }
    if ($pct < 10 || $pct > 100) {
        return new WP_Error('ec_mls_pct', ec_mls_t('pct', $lang), ['status' => 400]);
    }
    $note = function_exists('ec_crm_redact') ? ec_crm_redact(mb_substr(sanitize_text_field($note), 0, 255)) : mb_substr(sanitize_text_field($note), 0, 255);
    $wpdb->query($wpdb->prepare('INSERT INTO ' . ec_table('mls_shares') . ' (listing_id, agent_id, pct, note, created_at, updated_at) VALUES (%d, %d, %f, %s, %s, %s)
        ON DUPLICATE KEY UPDATE pct = VALUES(pct), note = VALUES(note), updated_at = VALUES(updated_at)', $lid, (int) $l['agent_id'], round($pct, 2), $note, ec_now(), ec_now()));
    ec_mls_match_listing($lid);
    return true;
}

/* ---------------- Yalnız havuzda (1.39) ---------------- */
/*
 * İlan "yalnız ofisler arası havuzda" işaretlenirse durumu 'mls' olur: sitede, aramada, site haritasında, akışlarda,
 * sosyal medyada görünmez; yalnızca havuzdaki emlakçılar (ve sahibi) ilan sayfasını açabilir. Paket ve kota "yayında"
 * gibi sayılır. İşaret mls_shares.private'tadır; ilan yeniden yayına alınırken (teyit, paket, Telegram) 'mls' kalır.
 */

function ec_mls_private(int $lid): bool
{
    global $wpdb;
    return (bool) $wpdb->get_var($wpdb->prepare('SELECT private FROM ' . ec_table('mls_shares') . ' WHERE listing_id = %d', $lid));
}

/** Formdaki "Yalnız havuzda göster" kutusu. @return true|WP_Error */
function ec_mls_set_private(array $agent, int $lid, bool $on, bool $owner_ok = false)
{
    global $wpdb;
    $lang = ec_mls_lang($agent);
    $l = ec_mls_my_listing($agent, $lid);
    if (is_wp_error($l)) {
        return $l;
    }
    $was = ec_mls_private($lid);
    if ($on) {
        if (!ec_mls_member($agent) || ($agent['status'] ?? '') !== 'active') {
            return new WP_Error('ec_mls_private', ec_mls_t('private_kind', $lang), ['status' => 403]);
        }
        // 1.40: mal sahibinin yazılı izni (bir kez onaylanır, zamanı saklanır)
        $okAt = $wpdb->get_var($wpdb->prepare('SELECT owner_ok_at FROM ' . ec_table('mls_shares') . ' WHERE listing_id = %d AND private = 1', $lid));
        if (!$okAt && !$owner_ok) {
            return new WP_Error('ec_mls_owner', ec_mls_t('private_owner', $lang), ['status' => 400]);
        }
        $pct = (float) ($agent['mls_pct'] ?: 50);
        $wpdb->query($wpdb->prepare('INSERT INTO ' . ec_table('mls_shares') . ' (listing_id, agent_id, pct, note, private, owner_ok_at, created_at, updated_at) VALUES (%d, %d, %f, %s, 1, %s, %s, %s)
            ON DUPLICATE KEY UPDATE private = 1, owner_ok_at = COALESCE(owner_ok_at, VALUES(owner_ok_at)), updated_at = VALUES(updated_at)', $lid, (int) $l['agent_id'], $pct, '', $okAt ?: ec_now(), ec_now(), ec_now()));
        if (in_array($l['status'], ['published', 'pending'], true)) {
            $GLOBALS['ec_gate_bypass'] = true; // zaten yayında/onayda: kota yeniden sorulmaz
            $wpdb->update(ec_table('listings'), ['status' => 'mls', 'updated_at' => ec_now()], ['id' => $lid]);
            unset($GLOBALS['ec_gate_bypass']);
            do_action('ec_listing_changed', $lid); // sitedeki önbellek, akış ve dizinler yenilensin
        }
        ec_mls_match_listing($lid);
        return true;
    }
    if (!$was) {
        return true;
    }
    $wpdb->update(ec_table('mls_shares'), ['private' => 0, 'owner_ok_at' => null, 'updated_at' => ec_now()], ['listing_id' => $lid]);
    if ($l['status'] === 'mls') {
        // herkese açılırken üyelik onay kuralı uygulanır (danışman → onay bekler)
        $target = ec_listing_target_status($agent, 'published');
        $wpdb->update(ec_table('listings'), ['status' => $target, 'updated_at' => ec_now()] + ($target === 'published' && empty($l['published_at']) ? ['published_at' => ec_now()] : []), ['id' => $lid]);
        if ($target === 'published') {
            do_action('ec_listing_published', $lid);
        } elseif (function_exists('ec_notify_pending_listing')) {
            ec_notify_pending_listing($lid);
        }
    }
    return true;
}

/* ---------------- Talepler ---------------- */

function ec_mls_req_save(array $agent, array $in, ?array $row = null)
{
    global $wpdb;
    $lang = ec_mls_lang($agent);
    $crit = function_exists('ec_crm_criteria_clean') ? ec_crm_criteria_clean((array) ($in['criteria'] ?? [])) : [];
    unset($crit['auto'], $crit['own']);
    if (count($crit) < 2) {
        return new WP_Error('ec_mls_crit', ec_mls_t('crit', $lang), ['status' => 400]);
    }
    $note = mb_substr(sanitize_textarea_field((string) ($in['note'] ?? '')), 0, 500);
    if (function_exists('ec_crm_redact')) {
        $note = ec_crm_redact($note);
    }
    $d = ['criteria' => wp_json_encode($crit, JSON_UNESCAPED_UNICODE), 'note' => $note, 'mode' => $crit['mode'], 'updated_at' => ec_now()];
    if ($row) {
        $d['match_at'] = null;
        $wpdb->update(ec_table('mls_reqs'), $d, ['id' => $row['id']]);
        $wpdb->query($wpdb->prepare('DELETE FROM ' . ec_table('mls_matches') . ' WHERE req_id = %d AND notified = 0', $row['id']));
        $id = (int) $row['id'];
    } else {
        $open = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('mls_reqs') . " WHERE agent_id = %d AND status = 'open'", $agent['id']));
        if ($open >= 50) {
            return new WP_Error('ec_mls_many', ec_mls_t('req_many', $lang), ['status' => 429]);
        }
        $lead = !empty($in['lead_id']) ? (int) $in['lead_id'] : null;
        $wpdb->insert(ec_table('mls_reqs'), $d + ['agent_id' => $agent['id'], 'lead_id' => $lead, 'status' => 'open',
            'expires_at' => gmdate('Y-m-d H:i:s', time() + EC_MLS_REQ_DAYS * DAY_IN_SECONDS), 'created_at' => ec_now()]);
        $id = (int) $wpdb->insert_id;
    }
    ec_mls_match_req(ec_mls_req_row($id));
    return ['id' => $id];
}

function ec_mls_req_row(int $id): ?array
{
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('mls_reqs') . ' WHERE id = %d', $id), ARRAY_A);
    return $r ?: null;
}

/* ---------------- Eşleştirme ---------------- */

/** Havuzdaki (yayındaki) paylaşılan ilan numaraları; $exclude grubundakiler hariç */
function ec_mls_pool_ids(array $exclude = []): array
{
    global $wpdb;
    $sql = 'SELECT s.listing_id FROM ' . ec_table('mls_shares') . ' s JOIN ' . ec_table('listings') . " l ON l.id = s.listing_id AND l.status IN ('published','mls') JOIN " . ec_table('agents') . ' a ON a.id = s.agent_id AND a.mls_at IS NOT NULL';
    if ($exclude) {
        $sql .= ' WHERE s.agent_id NOT IN (' . implode(',', array_map('intval', $exclude)) . ')';
    }
    return array_map('intval', $wpdb->get_col($sql . ' ORDER BY s.updated_at DESC LIMIT 2000'));
}

/** Bir talebe uyan havuz ilanlarını bulur, yenileri kaydeder ve iki tarafa haber verir. @return int yeni eşleşme */
function ec_mls_match_req(?array $req, bool $notify = true): int
{
    global $wpdb;
    if (!$req || $req['status'] !== 'open') {
        return 0;
    }
    $owner = ec_agent((int) $req['agent_id']);
    if (!$owner || !ec_mls_member($owner)) {
        return 0;
    }
    $ids = ec_mls_pool_ids(ec_mls_group($owner));
    $new = [];
    if ($ids) {
        $f = json_decode((string) $req['criteria'], true) ?: [];
        $f['ids'] = $ids;
        $res = ec_listing_search($f, 'tr', 1, 30, true);
        foreach ($res['items'] as $it) {
            if ($wpdb->query($wpdb->prepare('INSERT IGNORE INTO ' . ec_table('mls_matches') . ' (req_id, listing_id, created_at) VALUES (%d, %d, %s)', $req['id'], $it['id'], ec_now()))) {
                $new[] = $it;
            }
        }
    }
    $wpdb->update(ec_table('mls_reqs'), ['match_at' => ec_now()], ['id' => $req['id']]);
    if ($notify && $new) {
        ec_mls_notify_matches($req, $owner, $new);
    }
    return count($new);
}

/** Yeni paylaşılan ilanı açık taleplere karşı dener */
function ec_mls_match_listing(int $lid): int
{
    global $wpdb;
    $n = 0;
    foreach ($wpdb->get_results('SELECT * FROM ' . ec_table('mls_reqs') . " WHERE status = 'open' ORDER BY id DESC LIMIT 500", ARRAY_A) as $r) {
        $n += ec_mls_match_req($r);
    }
    return $n;
}

function ec_mls_notify_matches(array $req, array $owner, array $items): void
{
    global $wpdb;
    $crit = function_exists('ec_crm_criteria_text') ? ec_crm_criteria_text(json_decode((string) $req['criteria'], true) ?: [], 'tr') : '';
    $lines = [];
    $byOwner = [];
    foreach (array_slice($items, 0, 5) as $it) {
        $sh = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('mls_shares') . ' WHERE listing_id = %d', $it['id']), ARRAY_A);
        $lines[] = '• #' . $it['id'] . ' ' . $it['title'] . ' · ' . ec_price_label_plain($it) . ' · ' . ec_mls_agent_label($it['agent'] ? ec_agent((int) $it['agent']['id']) : null) . ($sh ? ' · %' . (float) $sh['pct'] : '');
        if ($sh) {
            $byOwner[(int) $sh['agent_id']][] = $it;
        }
    }
    ec_mls_notify($owner, '🤝 Talebinize uyan ilan', 'Talep: ' . $crit . "\n" . implode("\n", $lines), 'eslesme');
    foreach ($byOwner as $aid => $its) {
        $a = ec_agent($aid);
        if ($a) {
            ec_mls_notify($a, '🤝 İlanınıza uygun müşteri', ec_mls_agent_label($owner) . ' ofisinin müşterisi şunu arıyor: ' . $crit . "\nUygun ilanınız: " . implode(', ', array_map(fn($i) => '#' . $i['id'] . ' ' . $i['title'], $its)), 'talepler');
        }
    }
    $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('mls_matches') . ' SET notified = 1 WHERE req_id = %d', $req['id']));
}

function ec_price_label_plain(array $it): string
{
    $sym = ['GBP' => '£', 'EUR' => '€', 'USD' => '$', 'TRY' => '₺'][$it['currency']] ?? $it['currency'] . ' ';
    return $sym . number_format((float) $it['price'], 0, ',', '.');
}

add_action('init', function () {
    if (!wp_next_scheduled('ec_mls_hourly')) {
        wp_schedule_event(time() + 300, 'hourly', 'ec_mls_hourly');
    }
});

add_action('ec_mls_hourly', function () {
    global $wpdb;
    // süresi dolan talepler kapanır
    $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('mls_reqs') . " SET status = 'closed', updated_at = %s WHERE status = 'open' AND expires_at < UTC_TIMESTAMP()", ec_now()));
    // yayından kalkan ilanların bekleyen teklifleri iptal
    $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('mls_offers') . ' o JOIN ' . ec_table('listings') . " l ON l.id = o.listing_id SET o.status = 'cancelled', o.updated_at = %s WHERE o.status = 'pending' AND l.status NOT IN ('published','mls')", ec_now()));
    foreach ($wpdb->get_results('SELECT * FROM ' . ec_table('mls_reqs') . " WHERE status = 'open' ORDER BY match_at IS NOT NULL, match_at LIMIT 300", ARRAY_A) as $r) {
        ec_mls_match_req($r);
    }
});

/* ---------------- Teklifler ---------------- */

/**
 * kind 'buyer'  : $from'un müşterisi var → $listing sahibine (isteğe bağlı kendi talebi req_id)
 * kind 'listing': $from'un ilanı (listing_id, kendi grubundan) → talep sahibine (req_id zorunlu)
 */
function ec_mls_offer_create(array $from, array $in)
{
    global $wpdb;
    $lang = ec_mls_lang($from);
    $kind = ($in['kind'] ?? '') === 'listing' ? 'listing' : 'buyer';
    $lid = (int) ($in['listing_id'] ?? 0);
    $rid = !empty($in['req_id']) ? (int) $in['req_id'] : null;
    $group = ec_mls_group($from);
    $req = $rid ? ec_mls_req_row($rid) : null;
    if ($kind === 'buyer') {
        $sh = $wpdb->get_row($wpdb->prepare('SELECT s.* FROM ' . ec_table('mls_shares') . ' s JOIN ' . ec_table('listings') . " l ON l.id = s.listing_id AND l.status IN ('published','mls') WHERE s.listing_id = %d", $lid), ARRAY_A);
        if (!$sh) {
            return new WP_Error('ec_not_found', ec_mls_t('not_found', $lang), ['status' => 404]);
        }
        $to = (int) $sh['agent_id'];
        $pct = (float) $sh['pct'];
        if ($req && !in_array((int) $req['agent_id'], $group, true)) {
            $req = null;
        }
    } else {
        if (!$req || $req['status'] !== 'open') {
            return new WP_Error('ec_not_found', ec_mls_t('not_found', $lang), ['status' => 404]);
        }
        $l = ec_mls_my_listing($from, $lid);
        if (is_wp_error($l)) {
            return $l;
        }
        if (!in_array($l['status'], ['published', 'mls'], true)) {
            return new WP_Error('ec_mls_pub', ec_mls_t('not_pub', $lang), ['status' => 400]);
        }
        $sh = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('mls_shares') . ' WHERE listing_id = %d', $lid), ARRAY_A);
        if (!$sh) {
            ec_mls_share($from, $lid, (float) ($from['mls_pct'] ?: 50));
            $sh = ['pct' => (float) ($from['mls_pct'] ?: 50)];
        }
        $to = (int) $req['agent_id'];
        $pct = (float) $sh['pct'];
    }
    if (in_array($to, $group, true)) {
        return new WP_Error('ec_mls_own', ec_mls_t('own', $lang), ['status' => 400]);
    }
    $toA = ec_agent($to);
    if (!$toA || !ec_mls_member($toA)) {
        return new WP_Error('ec_not_found', ec_mls_t('not_found', $lang), ['status' => 404]);
    }
    $dup = $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('mls_offers') . " WHERE from_id = %d AND listing_id = %d AND COALESCE(req_id, 0) = %d AND status IN ('pending','accepted')", $from['id'], $lid, (int) ($req['id'] ?? 0)));
    if ($dup) {
        return new WP_Error('ec_mls_dup', ec_mls_t('dup', $lang), ['status' => 409]);
    }
    $today = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('mls_offers') . ' WHERE from_id = %d AND created_at > %s', $from['id'], gmdate('Y-m-d H:i:s', time() - DAY_IN_SECONDS)));
    if ($today >= 30) {
        return new WP_Error('ec_mls_many', ec_mls_t('many', $lang), ['status' => 429]);
    }
    $msg = mb_substr(sanitize_textarea_field((string) ($in['message'] ?? '')), 0, 600);
    if (function_exists('ec_crm_redact')) {
        $msg = ec_crm_redact($msg);
    }
    $wpdb->insert(ec_table('mls_offers'), ['kind' => $kind, 'listing_id' => $lid, 'req_id' => $req['id'] ?? null, 'from_id' => $from['id'], 'to_id' => $to,
        'pct' => $pct, 'message' => $msg, 'status' => 'pending', 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    $oid = (int) $wpdb->insert_id;
    $lt = ec_listing_get($lid, 'tr', false);
    $title = $kind === 'buyer' ? '🤝 Ortak çalışma teklifi: alıcısı var' : '🤝 Ortak çalışma teklifi: talebinize ilan';
    $body = ec_mls_agent_label($from) . ($kind === 'buyer' ? ' ilanınız için müşterisi olduğunu söylüyor.' : ' talebiniz için portföyünden ilan öneriyor.')
        . "\n🏠 #" . $lid . ' ' . ($lt['title'] ?? '') . ($lt ? ' · ' . ec_price_label_plain($lt) : '')
        . ($req ? "\n🔎 " . ec_crm_criteria_text(json_decode((string) $req['criteria'], true) ?: [], 'tr') : '')
        . "\n💷 Karşı emlakçıya pay: %" . $pct . ($msg ? "\n📝 " . $msg : '');
    ec_mls_notify($toA, $title, $body, 'teklifler', [[['text' => '✅ Kabul et', 'callback_data' => 'mls:oa:' . $oid], ['text' => '❌ Reddet', 'callback_data' => 'mls:or:' . $oid]]]);
    return ['id' => $oid];
}

function ec_mls_offer_row(int $id): ?array
{
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('mls_offers') . ' WHERE id = %d', $id), ARRAY_A);
    return $r ?: null;
}

/** Durum değişikliği: accepted|rejected (alıcı), cancelled (iki taraf), done (kabulden sonra iki taraf) */
function ec_mls_offer_set(array $agent, int $id, string $to_status)
{
    global $wpdb;
    $lang = ec_mls_lang($agent);
    $o = ec_mls_offer_row($id);
    $me = (int) $agent['id'];
    if (!$o || ($me !== (int) $o['from_id'] && $me !== (int) $o['to_id'])) {
        return new WP_Error('ec_not_found', ec_mls_t('not_found', $lang), ['status' => 404]);
    }
    $isTo = $me === (int) $o['to_id'];
    $ok = match ($to_status) {
        'accepted', 'rejected' => $isTo && $o['status'] === 'pending',
        'cancelled' => in_array($o['status'], ['pending', 'accepted'], true),
        'done' => $o['status'] === 'accepted',
        default => false,
    };
    if (!$ok) {
        return new WP_Error('ec_mls_state', ec_mls_t('state', $lang), ['status' => 409]);
    }
    $wpdb->update(ec_table('mls_offers'), ['status' => $to_status, 'updated_at' => ec_now()] + ($to_status === 'accepted' ? ['accepted_at' => ec_now()] : []), ['id' => $id]);
    $other = ec_agent($isTo ? (int) $o['from_id'] : (int) $o['to_id']);
    if ($other) {
        $lt = ec_listing_get((int) $o['listing_id'], 'tr', false);
        $what = '#' . $o['listing_id'] . ' ' . ($lt['title'] ?? '');
        if ($to_status === 'accepted') {
            ec_mls_notify($other, '✅ Teklifiniz kabul edildi', ec_mls_agent_label($agent) . ' ortak çalışmayı kabul etti: ' . $what . "\n" . ec_mls_contact_text($agent) . "\nPay: %" . (float) $o['pct'] . ' — ayrıntıları yazılı olarak teyit edin.', 'teklifler');
            ec_mls_notify($agent, '🤝 Ortak çalışma başladı', $what . "\n" . ec_mls_contact_text($other), 'teklifler');
        } else {
            $words = ['rejected' => '❌ Teklif reddedildi', 'cancelled' => '⏹ Ortak çalışma iptal edildi', 'done' => '🏁 Ortak çalışma tamamlandı'];
            ec_mls_notify($other, $words[$to_status], ec_mls_agent_label($agent) . ': ' . $what, 'teklifler');
        }
    }
    return true;
}

function ec_mls_contact(array $a): array
{
    return ['name' => $a['name'], 'office' => $a['office'], 'phone' => $a['phone'], 'whatsapp' => $a['whatsapp'] ?: $a['phone'], 'email' => $a['email']];
}

function ec_mls_contact_text(array $a): string
{
    $c = ec_mls_contact($a);
    return '👤 ' . ec_mls_agent_label($a) . ($c['phone'] ? "\n📞 " . $c['phone'] : '') . ($c['whatsapp'] && $c['whatsapp'] !== $c['phone'] ? "\n💬 " . $c['whatsapp'] : '') . ($c['email'] ? "\n✉️ " . $c['email'] : '');
}

/* ---------------- Telegram düğmeleri ---------------- */

function ec_mls_tg_callback(string $chat, string $arg, callable $ack, array $q): void
{
    [$act, $id] = array_pad(explode(':', $arg, 2), 2, '');
    $agent = ec_tg_agent_by_chat($chat);
    if (!$agent) {
        $ack('—');
        return;
    }
    $st = ['oa' => 'accepted', 'or' => 'rejected'][$act] ?? '';
    $r = $st ? ec_mls_offer_set($agent, (int) $id, $st) : new WP_Error('x', '—');
    if (is_wp_error($r)) {
        $ack(mb_substr($r->get_error_message(), 0, 180));
        return;
    }
    $ack($st === 'accepted' ? '✅ Kabul edildi' : '❌ Reddedildi');
    if (!empty($q['message']['message_id'])) {
        ec_tg_api('editMessageReplyMarkup', ['chat_id' => $chat, 'message_id' => $q['message']['message_id'], 'reply_markup' => ['inline_keyboard' => []]], false);
    }
}

/* ---------------- Panel veri seti ---------------- */

function ec_mls_listing_card(array $it): array
{
    return ['id' => (int) $it['id'], 'title' => $it['title'], 'url' => $it['url'], 'cover' => $it['cover']['small'] ?? ($it['cover'] ?? null),
        'price' => ec_price_label_plain($it), 'mode' => $it['mode'], 'city' => $it['city_name'], 'district' => $it['district'], 'rooms' => $it['rooms'],
        'type' => $it['subtype_name'] ?? $it['ptype_name'], 'area' => $it['area_m2']];
}

function ec_mls_agent_card(?array $a): ?array
{
    if (!$a) {
        return null;
    }
    return ['id' => (int) $a['id'], 'name' => $a['name'], 'office' => $a['office'], 'logo' => !empty($a['logo_path']) ? ec_image_urls($a['logo_path'])['small'] : null];
}

function ec_mls_dataset(array $agent, string $lang, array $f = []): array
{
    global $wpdb;
    $aid = (int) $agent['id'];
    $can = ec_mls_can_join($agent);
    $out = ['member' => ec_mls_member($agent), 'can_join' => $can === true, 'reason' => is_wp_error($can) ? $can->get_error_message() : null,
        'pct' => (float) ($agent['mls_pct'] ?: 50), 'since' => $agent['mls_at']];
    $out['stats'] = [
        'members' => (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . ec_table('agents') . " WHERE mls_at IS NOT NULL AND status = 'active'"),
        'listings' => count(ec_mls_pool_ids()),
        'reqs' => (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . ec_table('mls_reqs') . " WHERE status = 'open'"),
    ];
    if (!$out['member']) {
        return $out;
    }
    $group = ec_mls_group($agent);
    $scope = function_exists('ec_crm_scope') ? array_map('intval', ec_crm_scope($agent)) : [$aid];
    $gin = implode(',', array_map('intval', $group));
    $sin = implode(',', $scope);

    // Portföyüm: yayındaki ilanlarım + paylaşım durumu
    $shares = [];
    foreach ($wpdb->get_results('SELECT * FROM ' . ec_table('mls_shares') . " WHERE agent_id IN ($sin)", ARRAY_A) as $s) {
        $shares[(int) $s['listing_id']] = $s;
    }
    $mine = ec_listing_search(['ids' => $wpdb->get_col('SELECT id FROM ' . ec_table('listings') . " WHERE status IN ('published','mls') AND agent_id IN ($sin) ORDER BY id DESC LIMIT 300") ?: [0], 'sort' => 'new'], $lang, 1, 60, true);
    $out['mine'] = array_map(fn($it) => ec_mls_listing_card($it) + ['pct' => isset($shares[$it['id']]) ? (float) $shares[$it['id']]['pct'] : null, 'note' => $shares[$it['id']]['note'] ?? '', 'private' => !empty($shares[$it['id']]['private'])], $mine['items']);

    // Havuz ilanları (filtreli)
    $ids = ec_mls_pool_ids($group);
    $pf = array_intersect_key($f, array_flip(['mode', 'city', 'ptype', 'min', 'max', 'currency', 'q']));
    $pf['ids'] = $ids ?: [0];
    $pool = ec_listing_search($pf, $lang, max(1, (int) ($f['page'] ?? 1)), 30, true);
    $pshares = [];
    if ($pool['items']) {
        foreach ($wpdb->get_results('SELECT * FROM ' . ec_table('mls_shares') . ' WHERE listing_id IN (' . implode(',', array_map(fn($i) => (int) $i['id'], $pool['items'])) . ')', ARRAY_A) as $s) {
            $pshares[(int) $s['listing_id']] = $s;
        }
    }
    $out['pool'] = array_map(fn($it) => ec_mls_listing_card($it) + ['pct' => (float) ($pshares[$it['id']]['pct'] ?? 0), 'note' => $pshares[$it['id']]['note'] ?? '', 'private' => !empty($pshares[$it['id']]['private']),
        'agent' => ec_mls_agent_card(ec_agent((int) ($pshares[$it['id']]['agent_id'] ?? $it['agent_id'])))], $pool['items']);
    $out['pool_total'] = $pool['total'];
    $out['pool_pages'] = $pool['pages'];

    // Havuz talepleri (başkalarının) ve benim taleplerim
    $ct = fn($r) => function_exists('ec_crm_criteria_text') ? ec_crm_criteria_text(json_decode((string) $r['criteria'], true) ?: [], $lang) : '';
    $out['reqs'] = array_map(fn($r) => ['id' => (int) $r['id'], 'text' => $ct($r), 'criteria' => json_decode((string) $r['criteria'], true), 'note' => $r['note'], 'created' => $r['created_at'],
        'agent' => ec_mls_agent_card(ec_agent((int) $r['agent_id']))],
        $wpdb->get_results('SELECT r.* FROM ' . ec_table('mls_reqs') . ' r JOIN ' . ec_table('agents') . " a ON a.id = r.agent_id AND a.mls_at IS NOT NULL WHERE r.status = 'open' AND r.agent_id NOT IN ($gin) ORDER BY r.id DESC LIMIT 100", ARRAY_A));
    $mc = [];
    foreach ($wpdb->get_results('SELECT m.req_id, COUNT(*) n FROM ' . ec_table('mls_matches') . ' m JOIN ' . ec_table('listings') . " l ON l.id = m.listing_id AND l.status IN ('published','mls') JOIN " . ec_table('mls_reqs') . " r ON r.id = m.req_id AND r.agent_id = $aid GROUP BY m.req_id", ARRAY_A) as $m) {
        $mc[(int) $m['req_id']] = (int) $m['n'];
    }
    $out['my_reqs'] = array_map(fn($r) => ['id' => (int) $r['id'], 'text' => $ct($r), 'criteria' => json_decode((string) $r['criteria'], true), 'note' => $r['note'], 'status' => $r['status'],
        'created' => $r['created_at'], 'expires' => $r['expires_at'], 'matches' => $mc[(int) $r['id']] ?? 0],
        $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('mls_reqs') . " WHERE agent_id = %d AND (status = 'open' OR updated_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY)) ORDER BY status = 'open' DESC, id DESC LIMIT 60", $aid), ARRAY_A));

    // Eşleşmeler (taleplerime uyan havuz ilanları)
    $mrows = $wpdb->get_results($wpdb->prepare('SELECT m.req_id, m.listing_id, m.created_at FROM ' . ec_table('mls_matches') . ' m JOIN ' . ec_table('mls_reqs') . " r ON r.id = m.req_id AND r.agent_id = %d AND r.status = 'open' ORDER BY m.id DESC LIMIT 60", $aid), ARRAY_A);
    $out['matches'] = [];
    if ($mrows) {
        $its = ec_listing_search(['ids' => array_map(fn($m) => (int) $m['listing_id'], $mrows)], $lang, 1, 60, true)['items'];
        $byId = [];
        foreach ($its as $it) {
            $byId[(int) $it['id']] = $it;
        }
        foreach ($mrows as $m) {
            $it = $byId[(int) $m['listing_id']] ?? null;
            if (!$it) {
                continue;
            }
            $sh = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('mls_shares') . ' WHERE listing_id = %d', $it['id']), ARRAY_A);
            $out['matches'][] = ['req_id' => (int) $m['req_id'], 'created' => $m['created_at'], 'listing' => ec_mls_listing_card($it) + ['pct' => (float) ($sh['pct'] ?? 0),
                'agent' => ec_mls_agent_card(ec_agent((int) ($sh['agent_id'] ?? $it['agent_id'])))]];
        }
    }

    // Teklifler
    $out['offers'] = [];
    foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('mls_offers') . ' WHERE from_id = %d OR to_id = %d ORDER BY FIELD(status, \'pending\', \'accepted\') DESC, id DESC LIMIT 100', $aid, $aid), ARRAY_A) as $o) {
        $in = (int) $o['to_id'] === $aid;
        $other = ec_agent($in ? (int) $o['from_id'] : (int) $o['to_id']);
        $lt = ec_listing_get((int) $o['listing_id'], $lang, false);
        $req = $o['req_id'] ? ec_mls_req_row((int) $o['req_id']) : null;
        $out['offers'][] = ['id' => (int) $o['id'], 'dir' => $in ? 'in' : 'out', 'kind' => $o['kind'], 'status' => $o['status'], 'pct' => (float) $o['pct'], 'message' => $o['message'],
            'created' => $o['created_at'], 'listing' => $lt ? ['id' => (int) $lt['id'], 'title' => $lt['title'], 'url' => $lt['url'], 'price' => ec_price_label_plain($lt), 'cover' => $lt['cover']['small'] ?? null] : ['id' => (int) $o['listing_id'], 'title' => '#' . $o['listing_id']],
            'req' => $req ? $ct($req) : null, 'agent' => ec_mls_agent_card($other),
            'contact' => $other && in_array($o['status'], ['accepted', 'done'], true) ? ec_mls_contact($other) : null];
    }
    return $out;
}

/* ---------------- REST ---------------- */

add_action('rest_api_init', function () {
    $me = function (WP_REST_Request $r) {
        $a = ec_rest_agent($r);
        return $a && in_array($a['status'], ['active', 'pending'], true) ? $a : null;
    };
    $auth = fn(WP_REST_Request $r) => $me($r) ? true : new WP_Error('ec_unauthorized', 'Giriş yapın', ['status' => 401]);
    $in = fn(WP_REST_Request $r) => (array) ($r->get_json_params() ?: $r->get_body_params());
    $rid = fn(WP_REST_Request $r) => (int) ($r->get_url_params()['id'] ?? 0);
    $lang = fn(WP_REST_Request $r) => in_array($r->get_param('lang'), EC_LANGS, true) ? $r->get_param('lang') : 'tr';
    $member = function (WP_REST_Request $r) use ($me) {
        $a = $me($r);
        return ec_mls_member($a) ? $a : new WP_Error('ec_mls_join', ec_mls_t('join', ec_mls_lang($a)), ['status' => 403]);
    };
    $route = fn(string $p, array $m) => register_rest_route(EC_NS, '/me/mls' . $p, array_map(fn($k, $cb) => ['methods' => $k, 'permission_callback' => $auth, 'callback' => $cb], array_keys($m), $m));

    $route('', ['GET' => fn(WP_REST_Request $r) => ec_mls_dataset($me($r), $lang($r), $r->get_params())]);
    $route('/join', [
        'POST' => function (WP_REST_Request $r) use ($me, $in) {
            $d = $in($r);
            $a = $me($r);
            if (empty($d['rules'])) {
                return new WP_Error('ec_mls_join', ec_mls_t('join', ec_mls_lang($a)), ['status' => 400]);
            }
            $ok = ec_mls_join($a, (float) ($d['pct'] ?? 50));
            return is_wp_error($ok) ? $ok : ['ok' => true];
        },
        'DELETE' => function (WP_REST_Request $r) use ($me) {
            ec_mls_leave($me($r));
            return ['ok' => true];
        },
    ]);
    $route('/listings/(?P<id>\d+)', ['PUT' => function (WP_REST_Request $r) use ($member, $in, $rid) {
        $a = $member($r);
        if (is_wp_error($a)) {
            return $a;
        }
        $d = $in($r);
        $pct = isset($d['pct']) && $d['pct'] !== null && $d['pct'] !== '' ? (float) $d['pct'] : null;
        $ok = ec_mls_share($a, $rid($r), $pct, (string) ($d['note'] ?? ''));
        return is_wp_error($ok) ? $ok : ['ok' => true];
    }]);
    $route('/reqs', ['POST' => function (WP_REST_Request $r) use ($member, $in) {
        $a = $member($r);
        return is_wp_error($a) ? $a : ec_mls_req_save($a, $in($r));
    }]);
    $route('/reqs/(?P<id>\d+)', ['PUT' => function (WP_REST_Request $r) use ($member, $in, $rid) {
        global $wpdb;
        $a = $member($r);
        if (is_wp_error($a)) {
            return $a;
        }
        $row = ec_mls_req_row($rid($r));
        if (!$row || (int) $row['agent_id'] !== (int) $a['id']) {
            return new WP_Error('ec_not_found', ec_mls_t('not_found', ec_mls_lang($a)), ['status' => 404]);
        }
        $d = $in($r);
        if (isset($d['status']) && in_array($d['status'], ['open', 'closed'], true) && count($d) === 1) {
            $wpdb->update(ec_table('mls_reqs'), ['status' => $d['status'], 'updated_at' => ec_now()] + ($d['status'] === 'open' ? ['expires_at' => gmdate('Y-m-d H:i:s', time() + EC_MLS_REQ_DAYS * DAY_IN_SECONDS)] : []), ['id' => $row['id']]);
            return ['ok' => true];
        }
        return ec_mls_req_save($a, $d, $row);
    }]);
    $route('/offers', ['POST' => function (WP_REST_Request $r) use ($member, $in) {
        $a = $member($r);
        return is_wp_error($a) ? $a : ec_mls_offer_create($a, $in($r));
    }]);
    $route('/offers/(?P<id>\d+)', ['PUT' => function (WP_REST_Request $r) use ($me, $in, $rid) {
        $ok = ec_mls_offer_set($me($r), $rid($r), (string) ($in($r)['status'] ?? ''));
        return is_wp_error($ok) ? $ok : ['ok' => true];
    }]);
});

/* ---------------- Kullanım şartlarına ofisler arası paylaşım maddesi (5 dil) ---------------- */

add_filter('ec_legal_docs', function (array $docs): array {
    if (empty($docs['terms']['html'])) {
        return $docs;
    }
    $t = [
        'tr' => '<h3>6b. Ofisler arası paylaşım (MLS)</h3><p>Emlak ofisleri, inşaat firmaları ve danışmanlar isteğe bağlı olarak ofisler arası paylaşıma katılabilir. Katılan üye, seçtiği yayındaki ilanlarını ve karşı emlakçıya vereceği komisyon payını yalnızca diğer katılımcı üyelerle paylaşır; müşterilerinin aradığı emlakı ad, telefon ya da e-posta olmadan talep olarak ekleyebilir. Talep ve ilan notlarındaki telefon ve e-posta otomatik olarak çıkarılır. Bir ortak çalışma teklifi kabul edildiğinde iki üyenin ad, ofis, telefon, WhatsApp ve e-posta bilgileri birbirine gösterilir. Havuzda yazan komisyon payı bir niyet beyanıdır; bağlayıcı anlaşma, işlemden önce üyeler arasında yazılı olarak yapılır. {brand} bu işlemlerde aracı, taraf ya da garantör değildir, komisyondan pay almaz ve üyeler arasındaki anlaşmazlıklardan sorumlu değildir. Üyeler yalnızca gerçek ve yetkili oldukları portföyü paylaşır, satılan/kiralanan ilanı kaldırır, karşı ofisin müşterisine ya da mülk sahibine onun bilgisi olmadan doğrudan ulaşmaz. Üye bir ilanı “yalnız havuzda” yayınlayabilir; bu ilan sitede herkese gösterilmez, yalnızca katılımcı üyeler görür. Bu seçeneği kullanan üye, mal sahibinin ilanın yalnız ofisler arasında paylaşılmasına yazılı izin verdiğini beyan eder; onayın zamanı kaydedilir. Kurallara aykırı davranan üyenin paylaşıma katılımı sona erdirilebilir. Üye paylaşımdan istediği zaman çıkabilir; çıkınca ilanları havuzdan, açık talepleri listeden kaldırılır.</p>',
        'en' => '<h3>6b. Agent network (MLS)</h3><p>Estate agencies, developers and independent agents may optionally join the agent network. A participating member shares the published listings they choose, together with the commission share offered to the co-operating agent, only with other participating members; they may add what their clients are looking for as requests, without names, phone numbers or email addresses. Phone numbers and email addresses in request and listing notes are removed automatically. When a co-operation offer is accepted, the two members can see each other’s name, office, phone, WhatsApp and email. The commission share shown in the network is a statement of intent; the binding agreement is made in writing between the members before the transaction. {brand} is not an intermediary, party or guarantor in these transactions, takes no share of the commission and is not responsible for disputes between members. Members share only genuine listings they are authorised to market, remove sold/let listings, and do not contact the other agency’s client or property owner directly without its knowledge. A member may publish a listing “in the network only”; it is not shown to the public, only to participating members. A member using this option declares that the owner has agreed in writing to the listing being shared only between agencies; the time of this confirmation is recorded. A member who breaks these rules may be removed from the network. A member may leave the network at any time; their listings are then removed from the pool and their open requests from the list.</p>',
        'ru' => '<h3>6б. Сеть агентств (MLS)</h3><p>Агентства недвижимости, застройщики и частные агенты могут по желанию присоединиться к сети агентств. Участник делится выбранными опубликованными объявлениями и долей комиссии для агента-партнёра только с другими участниками сети; он может добавлять запросы своих клиентов без имён, телефонов и e-mail. Телефоны и e-mail в заметках к запросам и объявлениям удаляются автоматически. Когда предложение о совместной работе принято, два участника видят имя, агентство, телефон, WhatsApp и e-mail друг друга. Доля комиссии, указанная в сети, является заявлением о намерении; обязывающее соглашение заключается между участниками в письменной форме до сделки. {brand} не является посредником, стороной или гарантом этих сделок, не получает долю комиссии и не отвечает за споры между участниками. Участники размещают только реальные объекты, на продвижение которых имеют право, снимают проданные/сданные объявления и не связываются с клиентом или собственником другого агентства напрямую без его ведома. Участник может опубликовать объявление «только в сети»: оно не показывается публике, его видят только участники. Используя этот вариант, участник подтверждает, что собственник письменно согласился на показ объявления только агентствам; время подтверждения сохраняется. Участник, нарушивший правила, может быть исключён из сети. Участник может выйти из сети в любое время; тогда его объявления удаляются из пула, а открытые запросы — из списка.</p>',
        'de' => '<h3>6b. Maklerverbund (MLS)</h3><p>Immobilienbüros, Bauträger und selbstständige Makler können freiwillig dem Maklerverbund beitreten. Ein teilnehmendes Mitglied teilt die von ihm gewählten veröffentlichten Inserate und den dem kooperierenden Makler angebotenen Provisionsanteil nur mit anderen teilnehmenden Mitgliedern; Suchaufträge seiner Kunden kann es ohne Namen, Telefonnummer oder E-Mail-Adresse einstellen. Telefonnummern und E-Mail-Adressen in Notizen zu Suchaufträgen und Inseraten werden automatisch entfernt. Wird ein Kooperationsangebot angenommen, sehen beide Mitglieder gegenseitig Name, Büro, Telefon, WhatsApp und E-Mail. Der im Verbund angegebene Provisionsanteil ist eine Absichtserklärung; die verbindliche Vereinbarung treffen die Mitglieder vor dem Geschäft schriftlich. {brand} ist bei diesen Geschäften weder Vermittler noch Partei oder Garant, erhält keinen Provisionsanteil und haftet nicht für Streitigkeiten zwischen Mitgliedern. Mitglieder teilen nur echte Objekte, die sie vermarkten dürfen, entfernen verkaufte/vermietete Inserate und kontaktieren Kunden oder Eigentümer des anderen Büros nicht ohne dessen Wissen direkt. Ein Mitglied kann ein Inserat „nur im Verbund“ veröffentlichen; es wird nicht öffentlich angezeigt, sondern nur teilnehmenden Mitgliedern. Wer diese Option nutzt, erklärt, dass der Eigentümer schriftlich zugestimmt hat, das Inserat nur zwischen Büros zu teilen; der Zeitpunkt der Bestätigung wird gespeichert. Ein Mitglied, das gegen diese Regeln verstößt, kann aus dem Verbund ausgeschlossen werden. Ein Mitglied kann den Verbund jederzeit verlassen; seine Inserate werden dann aus dem Pool und seine offenen Suchaufträge aus der Liste entfernt.</p>',
        'ar' => '<h3>6ب. شبكة المكاتب (MLS)</h3><p>يمكن لمكاتب العقارات وشركات البناء والوكلاء المستقلين الانضمام اختيارياً إلى شبكة المكاتب. يشارك العضو المشارك إعلاناته المنشورة التي يختارها، مع حصة العمولة التي يعرضها على الوكيل المتعاون، مع الأعضاء المشاركين الآخرين فقط؛ ويمكنه إضافة ما يبحث عنه عملاؤه كطلبات دون أسماء أو أرقام هاتف أو بريد إلكتروني. تُحذف أرقام الهاتف وعناوين البريد الإلكتروني من ملاحظات الطلبات والإعلانات تلقائياً. عند قبول عرض تعاون، يرى العضوان اسم كل منهما ومكتبه وهاتفه وواتساب وبريده الإلكتروني. حصة العمولة المذكورة في الشبكة إعلان نية؛ ويُبرم الاتفاق الملزم كتابياً بين الأعضاء قبل الصفقة. {brand} ليس وسيطاً ولا طرفاً ولا ضامناً في هذه الصفقات، ولا يأخذ حصة من العمولة، ولا يتحمل مسؤولية النزاعات بين الأعضاء. يشارك الأعضاء العقارات الحقيقية المخوّلين بتسويقها فقط، ويزيلون الإعلانات المباعة أو المؤجرة، ولا يتواصلون مباشرة مع عميل المكتب الآخر أو مالك العقار دون علمه. يمكن للعضو نشر إعلان «في الشبكة فقط»، فلا يظهر للعامة بل للأعضاء المشاركين فقط. ويُقرّ العضو الذي يستخدم هذا الخيار بأن المالك وافق كتابيًا على مشاركة الإعلان بين المكاتب فقط، ويُسجَّل وقت هذا التأكيد. يجوز إنهاء مشاركة العضو المخالف لهذه القواعد. يمكن للعضو مغادرة الشبكة في أي وقت، وعندها تُزال إعلاناته من المجمع وطلباته المفتوحة من القائمة.</p>',
    ];
    foreach ($t as $l => $html) {
        if (!empty($docs['terms']['html'][$l]) && !str_contains($docs['terms']['html'][$l], 'ec-mls')) {
            $docs['terms']['html'][$l] = preg_replace('/<h2>7\./u', str_replace('<h3>', '<h3 id="ec-mls">', $html) . "\n\n<h2>7.", $docs['terms']['html'][$l], 1);
        }
    }
    return $docs;
}, 20);

/* Gizlilik: ofisler arası paylaşımda iletişim bilgisinin karşı emlakçıya açılması (5 dil) */
add_filter('ec_legal_docs', function (array $docs): array {
    if (empty($docs['privacy']['html'])) {
        return $docs;
    }
    $t = [
        'tr' => ['Mülk Yönetimi:', '<li id="ec-mls-p"><b>Ofisler arası paylaşım (MLS):</b> paylaşıma katılan emlakçının seçtiği ilanlar, komisyon payı ve müşteri talepleri (ad, telefon, e-posta olmadan; notlardaki telefon ve e-posta otomatik çıkarılır) yalnızca diğer katılımcı emlakçılara gösterilir. Ortak çalışma teklifi kabul edildiğinde iki emlakçının ad, ofis, telefon, WhatsApp ve e-posta bilgileri birbirine açılır; bu paylaşımın dayanağı emlakçının katılırken kabul ettiği kurallardır. Emlakçı paylaşımdan istediği zaman çıkabilir.</li>'],
        'en' => ['Property Management:', '<li id="ec-mls-p"><b>Agent network (MLS):</b> the listings, commission share and client requests (without names, phone numbers or email; phone numbers and email in notes are removed automatically) chosen by an agent who joins the network are shown only to other participating agents. When a co-operation offer is accepted, the two agents can see each other’s name, office, phone, WhatsApp and email; this is based on the rules the agent accepts when joining. The agent may leave the network at any time.</li>'],
        'ru' => ['Управление недвижимостью:', '<li id="ec-mls-p"><b>Сеть агентств (MLS):</b> выбранные агентом-участником объявления, доля комиссии и запросы клиентов (без имён, телефонов и e-mail; телефоны и e-mail в заметках удаляются автоматически) показываются только другим участникам сети. Когда предложение о совместной работе принято, два агента видят имя, агентство, телефон, WhatsApp и e-mail друг друга; основание — правила, принятые агентом при вступлении. Агент может выйти из сети в любое время.</li>'],
        'de' => ['Immobilienverwaltung:', '<li id="ec-mls-p"><b>Maklerverbund (MLS):</b> Die von einem teilnehmenden Makler gewählten Inserate, der Provisionsanteil und Suchaufträge seiner Kunden (ohne Namen, Telefonnummer oder E-Mail; Telefonnummern und E-Mail-Adressen in Notizen werden automatisch entfernt) werden nur anderen teilnehmenden Maklern angezeigt. Wird ein Kooperationsangebot angenommen, sehen beide Makler gegenseitig Name, Büro, Telefon, WhatsApp und E-Mail; Grundlage sind die beim Beitritt akzeptierten Regeln. Der Makler kann den Verbund jederzeit verlassen.</li>'],
        'ar' => ['إدارة العقارات:', '<li id="ec-mls-p"><b>شبكة المكاتب (MLS):</b> تُعرض الإعلانات وحصة العمولة وطلبات العملاء (دون أسماء أو هواتف أو بريد إلكتروني؛ وتُحذف الهواتف والبريد من الملاحظات تلقائياً) التي يختارها الوكيل المشارك على الوكلاء المشاركين الآخرين فقط. عند قبول عرض تعاون يرى الوكيلان اسم كل منهما ومكتبه وهاتفه وواتساب وبريده الإلكتروني، استناداً إلى القواعد التي وافق عليها الوكيل عند الانضمام. يمكن للوكيل مغادرة الشبكة في أي وقت.</li>'],
    ];
    foreach ($t as $l => [$after, $li]) {
        $h = $docs['privacy']['html'][$l] ?? '';
        if (!$h || str_contains($h, 'ec-mls-p')) {
            continue;
        }
        $pos = mb_strpos($h, '<li><b>' . $after . '</b>');
        $end = $pos !== false ? strpos($h, '</li>', strlen(mb_substr($h, 0, $pos))) : false;
        if ($end !== false) {
            $docs['privacy']['html'][$l] = substr_replace($h, "\n" . $li, $end + 5, 0);
        }
    }
    return $docs;
}, 20);

/* ---------------- 1.40: aylık rapor için havuz ilgisi ---------------- */

/** Başka ofisten MLS üyesi havuzdaki ilanı açtı: günde bir kez kaydet */
function ec_mls_view_record(array $me, array $row): void
{
    global $wpdb;
    if ((int) $row['agent_id'] === (int) $me['id'] || !ec_mls_member($me) || in_array((int) $row['agent_id'], array_map('intval', ec_mls_group($me)), true)) {
        return;
    }
    if (!$wpdb->get_var($wpdb->prepare('SELECT 1 FROM ' . ec_table('mls_shares') . ' WHERE listing_id = %d', (int) $row['id']))) {
        return;
    }
    $wpdb->query($wpdb->prepare('INSERT IGNORE INTO ' . ec_table('mls_views') . ' (listing_id, viewer_id, day) VALUES (%d, %d, %s)', (int) $row['id'], (int) $me['id'], wp_date('Y-m-d')));
}

/** Bir ayın havuz özeti: [ofis, teklif, kabul, giden] ya da üyelik/hareket yoksa null */
function ec_mls_month_stats(array $agent, string $from, string $to): ?array
{
    global $wpdb;
    $aid = (int) $agent['id'];
    $L = ec_table('listings');
    $offices = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(DISTINCT v.viewer_id) FROM ' . ec_table('mls_views') . " v JOIN $L l ON l.id = v.listing_id AND l.agent_id = %d WHERE v.day >= %s AND v.day < %s", $aid, $from, $to));
    $O = ec_table('mls_offers');
    $range = 'created_at >= %s AND created_at < %s';
    $in = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $O WHERE to_id = %d AND $range", $aid, $from . ' 00:00:00', $to . ' 00:00:00'));
    $acc = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $O WHERE (to_id = %d OR from_id = %d) AND accepted_at >= %s AND accepted_at < %s", $aid, $aid, $from . ' 00:00:00', $to . ' 00:00:00'));
    $out = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $O WHERE from_id = %d AND $range", $aid, $from . ' 00:00:00', $to . ' 00:00:00'));
    if (!ec_mls_member($agent) && !$offices && !$in && !$out) {
        return null;
    }
    return ['offices' => $offices, 'in' => $in, 'acc' => $acc, 'out' => $out];
}

