<?php
/**
 * Satın alma rehberi içeriği (/tr/satin-alma-rehberi/ …). Beş dil, metinler özgün (başka sitelerden alınmadı).
 * Oranlar elle yazılmaz: vergi ve masraflar `ec_cost_rules()` ile hesaplayıcıyla ortak okunur ({anahtar} yer tutucuları).
 * Yabancılar: 11.05.2026 yasa gücünde kararname (Nokta Kıbrıs, Bağımsız, KTTO haberleri). Kaynaklar: docs/maliyet-arastirmasi.md
 */
if (!defined('ABSPATH')) {
    exit;
}

function ae_guide(): array
{
    return [
        'title' => [
            'tr' => 'Kuzey Kıbrıs’ta Ev Satın Alma Rehberi',
            'en' => 'Buying Property in North Cyprus: A Guide',
            'ru' => 'Покупка недвижимости на Северном Кипре: руководство',
            'de' => 'Immobilienkauf in Nordzypern: Ratgeber',
            'ar' => 'دليل شراء العقارات في شمال قبرص',
        ],
        'sub' => [
            'tr' => 'Vergiler ve masraflar, yabancı alıcılar için kurallar, tapu türleri, adım adım satın alma ve arazi ölçüleri. Oranlar güncel tutulur.',
            'en' => 'Taxes and fees, rules for foreign buyers, title deed types, the buying process step by step and land units. Rates are kept up to date.',
            'ru' => 'Налоги и расходы, правила для иностранцев, виды титулов, покупка шаг за шагом и единицы площади земли. Ставки регулярно обновляются.',
            'de' => 'Steuern und Gebühren, Regeln für ausländische Käufer, Arten von Grundbuchtiteln, der Kauf Schritt für Schritt und Flächenmaße. Die Sätze werden aktuell gehalten.',
            'ar' => 'الضرائب والرسوم، وقواعد شراء الأجانب، وأنواع سندات الملكية، وخطوات الشراء، ووحدات قياس الأراضي. يتم تحديث النسب باستمرار.',
        ],
        'toc' => [
            'masraflar' => ['tr' => 'Vergiler ve masraflar', 'en' => 'Taxes and fees', 'ru' => 'Налоги и расходы', 'de' => 'Steuern und Gebühren', 'ar' => 'الضرائب والرسوم'],
            'yabanci' => ['tr' => 'Yabancı alıcılar', 'en' => 'Foreign buyers', 'ru' => 'Иностранные покупатели', 'de' => 'Ausländische Käufer', 'ar' => 'المشترون الأجانب'],
            'tapu' => ['tr' => 'Tapu (koçan) türleri', 'en' => 'Title deed types', 'ru' => 'Виды титулов (коджан)', 'de' => 'Arten von Grundbuchtiteln', 'ar' => 'أنواع سندات الملكية'],
            'adimlar' => ['tr' => 'Adım adım satın alma', 'en' => 'Step-by-step buying', 'ru' => 'Покупка шаг за шагом', 'de' => 'Kauf Schritt für Schritt', 'ar' => 'الشراء خطوة بخطوة'],
            'olculer' => ['tr' => 'Arazi ölçüleri', 'en' => 'Land units', 'ru' => 'Единицы площади земли', 'de' => 'Flächenmaße', 'ar' => 'وحدات قياس الأراضي'],
        ],
        'onthis' => ['tr' => 'Bu sayfada', 'en' => 'On this page', 'ru' => 'На этой странице', 'de' => 'Auf dieser Seite', 'ar' => 'في هذه الصفحة'],
        'updated' => ['tr' => 'Son güncelleme: %s', 'en' => 'Last updated: %s', 'ru' => 'Обновлено: %s', 'de' => 'Zuletzt aktualisiert: %s', 'ar' => 'آخر تحديث: %s'],

        // 1. Vergiler ve masraflar
        'cost_intro' => [
            'tr' => 'Kuzey Kıbrıs’ta ev alırken fiyatın üzerine bazı vergi ve masraflar eklenir. Tutar; alıcının uyruğuna, satıcının şirket mi birey mi olduğuna ve bunun kaçıncı taşınmazınız olduğuna göre değişir. Her satılık ilanımızdaki “Toplam maliyet” hesaplayıcısı aşağıdaki oranların aynısını kullanır.',
            'en' => 'When you buy a home in North Cyprus, some taxes and fees are added on top of the price. The amount depends on the buyer’s nationality, whether the seller is a company or an individual, and how many properties you already own. The “Total cost” calculator on each of our sale listings uses exactly the same rates as below.',
            'ru' => 'При покупке жилья на Северном Кипре к цене добавляются налоги и сборы. Их размер зависит от гражданства покупателя, от того, продаёт ли компания или частное лицо, и от того, какой по счёту объект вы покупаете. Калькулятор «Полная стоимость» в каждом нашем объявлении о продаже использует те же ставки, что и ниже.',
            'de' => 'Beim Hauskauf in Nordzypern kommen zum Preis einige Steuern und Gebühren hinzu. Die Höhe hängt von der Staatsangehörigkeit des Käufers ab, davon, ob ein Unternehmen oder eine Privatperson verkauft, und davon, die wievielte Immobilie Sie erwerben. Der Rechner „Gesamtkosten“ in jeder unserer Verkaufsanzeigen verwendet genau dieselben Sätze wie unten.',
            'ar' => 'عند شراء منزل في شمال قبرص تُضاف إلى السعر بعض الضرائب والرسوم. ويعتمد مقدارها على جنسية المشتري، وعلى ما إذا كان البائع شركة أم فرداً، وعلى عدد العقارات التي تملكها. وتستخدم حاسبة «التكلفة الإجمالية» في كل إعلان بيع لدينا النسب نفسها الواردة أدناه.',
        ],
        'deed_h' => ['tr' => 'Tapu devir harcı', 'en' => 'Title deed transfer fee', 'ru' => 'Сбор за переоформление титула', 'de' => 'Grundbuch-Umschreibungsgebühr', 'ar' => 'رسوم نقل سند الملكية'],
        'deed_p' => [
            'tr' => 'Alıcı öder. Satış bedeli ile Tapu Dairesi’nin belirlediği rayiç değerden hangisi yüksekse onun üzerinden hesaplanır. Oran, alıcının uyruğuna ve sahip olduğu taşınmaz sayısına göre artar.',
            'en' => 'Paid by the buyer. It is calculated on the higher of the sale price and the market value set by the Land Registry. The rate rises with the buyer’s nationality group and the number of properties they own.',
            'ru' => 'Оплачивает покупатель. Рассчитывается от большей из двух сумм: цены продажи или рыночной стоимости, установленной Земельным управлением. Ставка зависит от гражданства и растёт с количеством объектов в собственности.',
            'de' => 'Zahlt der Käufer. Berechnet wird auf den höheren Wert aus Kaufpreis und dem vom Grundbuchamt festgelegten Marktwert. Der Satz hängt von der Staatsangehörigkeit ab und steigt mit der Zahl der Immobilien im Besitz.',
            'ar' => 'يدفعها المشتري، وتُحسب على القيمة الأعلى بين سعر البيع والقيمة السوقية التي تحددها دائرة الطابو. وتزداد النسبة بحسب جنسية المشتري وعدد العقارات التي يملكها.',
        ],
        'col_buyer' => ['tr' => 'Alıcı', 'en' => 'Buyer', 'ru' => 'Покупатель', 'de' => 'Käufer', 'ar' => 'المشتري'],
        'col_nth' => ['tr' => '%d. taşınmaz', 'en' => 'Property %d', 'ru' => '%d-й объект', 'de' => '%d. Immobilie', 'ar' => 'العقار %d'],
        'col_later' => ['tr' => 've sonrası', 'en' => 'and later', 'ru' => 'и далее', 'de' => 'und weitere', 'ar' => 'وما بعده'],
        'who_kktc' => ['tr' => 'KKTC vatandaşı', 'en' => 'TRNC citizen', 'ru' => 'Гражданин ТРСК', 'de' => 'TRNZ-Staatsbürger', 'ar' => 'مواطن جمهورية شمال قبرص التركية'],
        'who_tr' => ['tr' => 'Türkiye vatandaşı', 'en' => 'Citizen of Türkiye', 'ru' => 'Гражданин Турции', 'de' => 'Staatsbürger der Türkei', 'ar' => 'مواطن تركي'],
        'who_foreign' => ['tr' => 'Diğer yabancılar', 'en' => 'Other foreigners', 'ru' => 'Другие иностранцы', 'de' => 'Andere Ausländer', 'ar' => 'الأجانب الآخرون'],
        'now_h' => ['tr' => 'Şu an geçerli oranlar', 'en' => 'Rates in force now', 'ru' => 'Действующие ставки', 'de' => 'Derzeit geltende Sätze', 'ar' => 'النسب السارية حالياً'],
        'after_h' => ['tr' => '%s sonrası (indirim uzatılmazsa)', 'en' => 'After %s (if the discount is not extended)', 'ru' => 'После %s (если скидку не продлят)', 'de' => 'Nach dem %s (falls der Rabatt nicht verlängert wird)', 'ar' => 'بعد %s (إذا لم يتم تمديد التخفيض)'],
        'deed_promo' => [
            'tr' => '7 Ekim 2026’da yürürlüğe giren geçici indirim %s tarihine kadar (dahil) geçerlidir. KKTC vatandaşının düşük oranı, belirli büyüklük sınırları içindeki ilk alım için bir defaya mahsustur. Türkiye, KKTC’yi tanıyan ve KKTC vatandaşlarına aynı hakkı tanıyan ülke olduğu için ayrı tabloya tabidir.',
            'en' => 'The temporary discount that took effect on 7 October 2026 applies until %s (inclusive). The lower TRNC-citizen rate is a one-off right for a first purchase within set size limits. Türkiye has its own table because it recognises the TRNC and grants TRNC citizens the same right.',
            'ru' => 'Временная скидка, вступившая в силу 7 октября 2026 года, действует до %s включительно. Пониженная ставка для граждан ТРСК — разовое право на первую покупку в установленных пределах площади. Для Турции действует отдельная таблица, так как она признаёт ТРСК и предоставляет её гражданам такое же право.',
            'de' => 'Der am 7. Oktober 2026 in Kraft getretene befristete Rabatt gilt bis einschließlich %s. Der niedrigere Satz für TRNZ-Bürger ist ein einmaliges Recht für den ersten Kauf innerhalb festgelegter Größengrenzen. Für die Türkei gilt eine eigene Tabelle, da sie die TRNZ anerkennt und deren Bürgern dasselbe Recht gewährt.',
            'ar' => 'يسري التخفيض المؤقت الذي بدأ في 7 أكتوبر 2026 حتى %s (ضمناً). والنسبة المخفضة لمواطني جمهورية شمال قبرص التركية حق لمرة واحدة لأول عملية شراء ضمن حدود مساحة محددة. ولتركيا جدول خاص لأنها تعترف بالجمهورية وتمنح مواطنيها الحق نفسه.',
        ],
        'deed_foreign_pay' => [
            'tr' => 'Yabancı alıcılar harcı, Bakanlar Kurulu satın alma izni yayımlandıktan sonra öder.',
            'en' => 'Foreign buyers pay the fee after the Council of Ministers’ purchase permit has been published.',
            'ru' => 'Иностранные покупатели оплачивают сбор после публикации разрешения Совета министров на покупку.',
            'de' => 'Ausländische Käufer zahlen die Gebühr, nachdem die Kaufgenehmigung des Ministerrats veröffentlicht wurde.',
            'ar' => 'يدفع المشترون الأجانب الرسوم بعد نشر إذن الشراء الصادر عن مجلس الوزراء.',
        ],
        'vat_h' => ['tr' => 'KDV', 'en' => 'VAT', 'ru' => 'НДС', 'de' => 'Mehrwertsteuer', 'ar' => 'ضريبة القيمة المضافة'],
        'vat_p' => [
            'tr' => 'Yalnızca KDV mükellefi bir satıcıdan (müteahhit, inşaat şirketi) alınan yeni konutta ödenir: kapalı alan {vat_limit} m²’nin altındaysa %{vat_small}, {vat_limit} m² ve üzerindeyse %{vat_large}. Bir bireyden alınan ikinci el konut ve arsada KDV yoktur.',
            'en' => 'Payable only on a new home bought from a VAT-registered seller (developer or construction company): {vat_small}% if the covered area is under {vat_limit} m², {vat_large}% at {vat_limit} m² or more. There is no VAT on resale homes or land bought from a private individual.',
            'ru' => 'Платится только при покупке нового жилья у плательщика НДС (застройщика, строительной компании): {vat_small}% при закрытой площади до {vat_limit} м², {vat_large}% — от {vat_limit} м². При покупке вторичного жилья или земли у частного лица НДС нет.',
            'de' => 'Fällt nur bei einem Neubau an, der von einem umsatzsteuerpflichtigen Verkäufer (Bauträger, Baufirma) gekauft wird: {vat_small} % bei weniger als {vat_limit} m² Wohnfläche, {vat_large} % ab {vat_limit} m². Bei Bestandsimmobilien oder Grundstücken von Privatpersonen fällt keine Mehrwertsteuer an.',
            'ar' => 'تُدفع فقط عند شراء منزل جديد من بائع مسجل في ضريبة القيمة المضافة (مطوّر أو شركة إنشاءات): {vat_small}% إذا كانت المساحة المغلقة أقل من {vat_limit} م²، و{vat_large}% إذا بلغت {vat_limit} م² أو أكثر. ولا توجد ضريبة عند شراء منزل مستعمل أو أرض من فرد.',
        ],
        'stamp_h' => ['tr' => 'Damga pulu', 'en' => 'Stamp duty', 'ru' => 'Гербовый сбор', 'de' => 'Stempelsteuer', 'ar' => 'رسم الطابع'],
        'stamp_p' => [
            'tr' => 'Satış sözleşmesi imzadan sonra Vergi Dairesi’nde pullanır: sözleşme bedelinin %{stamp}’i (89 milyon TL’yi aşan kısım için %{stamp_high}). İlk bir ay içinde cezasız ödenir. Pullanan sözleşme Tapu Dairesi’ne kaydettirilir; bu kayıt özellikle projeden alımlarda alıcıyı korur.',
            'en' => 'The sales contract is stamped at the Tax Office after signing: {stamp}% of the contract value ({stamp_high}% on the part above 89 million TL). It can be paid without penalty within the first month. The stamped contract is then registered at the Land Registry, which protects the buyer, especially when buying off-plan.',
            'ru' => 'После подписания договор купли-продажи гербуется в налоговой службе: {stamp}% от суммы договора ({stamp_high}% с части свыше 89 млн TL). Без штрафа — в течение первого месяца. Затем договор регистрируется в Земельном управлении; это защищает покупателя, особенно при покупке на этапе строительства.',
            'de' => 'Der Kaufvertrag wird nach der Unterzeichnung beim Finanzamt gestempelt: {stamp} % des Vertragswerts ({stamp_high} % auf den Teil über 89 Mio. TL). Innerhalb des ersten Monats ohne Zuschlag. Anschließend wird der Vertrag beim Grundbuchamt registriert – das schützt den Käufer, besonders beim Kauf vom Plan.',
            'ar' => 'يُختم عقد البيع لدى دائرة الضرائب بعد التوقيع: {stamp}% من قيمة العقد ({stamp_high}% على ما يزيد عن 89 مليون ليرة). ويمكن دفعه دون غرامة خلال الشهر الأول. ثم يُسجَّل العقد المختوم في دائرة الطابو، وهذا يحمي المشتري خاصة عند الشراء على المخطط.',
        ],
        'other_h' => ['tr' => 'Diğer masraflar (yaklaşık)', 'en' => 'Other costs (approximate)', 'ru' => 'Прочие расходы (ориентировочно)', 'de' => 'Weitere Kosten (ungefähr)', 'ar' => 'تكاليف أخرى (تقريبية)'],
        'other_items' => [
            ['tr' => 'Avukat: {lawyer} + %{lawyer_vat} KDV', 'en' => 'Lawyer: {lawyer} + {lawyer_vat}% VAT', 'ru' => 'Юрист: {lawyer} + НДС {lawyer_vat}%', 'de' => 'Anwalt: {lawyer} zzgl. {lawyer_vat} % MwSt.', 'ar' => 'المحامي: {lawyer} + ضريبة {lawyer_vat}%'],
            ['tr' => 'Trafo payı (yeni projelerde): {trafo}', 'en' => 'Transformer contribution (new projects): {trafo}', 'ru' => 'Взнос за трансформатор (новые проекты): {trafo}', 'de' => 'Trafo-Anteil (Neubauprojekte): {trafo}', 'ar' => 'حصة المحوّل الكهربائي (المشاريع الجديدة): {trafo}'],
            ['tr' => 'Su ve elektrik aboneliği: {util}', 'en' => 'Water and electricity connection: {util}', 'ru' => 'Подключение воды и электричества: {util}', 'de' => 'Wasser- und Stromanschluss: {util}', 'ar' => 'اشتراك الماء والكهرباء: {util}'],
            ['tr' => 'Yabancılar için satın alma izni başvuru harcı: yaklaşık {permit}', 'en' => 'Purchase permit application fee for foreigners: about {permit}', 'ru' => 'Сбор за заявление на разрешение (для иностранцев): около {permit}', 'de' => 'Antragsgebühr für die Kaufgenehmigung (Ausländer): etwa {permit}', 'ar' => 'رسوم طلب إذن الشراء للأجانب: حوالي {permit}'],
        ],
        'other_note' => [
            'tr' => 'Bu kalemler piyasa ortalamasıdır; kesin tutarı avukatınıza ve satıcıya sorun. Fiyata nelerin dahil olduğu (KDV, trafo, abonelik) sözleşmede açıkça yazmalıdır.',
            'en' => 'These are market averages; ask your lawyer and the seller for exact amounts. What is included in the price (VAT, transformer, connections) should be written clearly in the contract.',
            'ru' => 'Это средние рыночные суммы; точные цифры уточните у юриста и продавца. Что входит в цену (НДС, трансформатор, подключения), должно быть чётко прописано в договоре.',
            'de' => 'Dies sind Marktdurchschnitte; genaue Beträge erfragen Sie bei Ihrem Anwalt und beim Verkäufer. Was im Preis enthalten ist (MwSt., Trafo, Anschlüsse), sollte klar im Vertrag stehen.',
            'ar' => 'هذه متوسطات السوق؛ اسأل محاميك والبائع عن المبالغ الدقيقة. ويجب أن يُكتب بوضوح في العقد ما يشمله السعر (الضريبة، المحوّل، الاشتراكات).',
        ],
        'seller_h' => ['tr' => 'Satıcının ödediği: stopaj', 'en' => 'Paid by the seller: withholding tax', 'ru' => 'Платит продавец: удерживаемый налог', 'de' => 'Zahlt der Verkäufer: Quellensteuer', 'ar' => 'يدفعها البائع: ضريبة الاستقطاع'],
        'seller_p' => [
            'tr' => 'Satışta stopaj vergisini satıcı öder: bireysel satıcıda %2,8, şirketlerde %4. Alıcıyı doğrudan bağlamaz; ancak hangi masrafı kimin ödeyeceği sözleşmede açıkça yazmalıdır.',
            'en' => 'On a sale, the seller pays withholding tax: 2.8% for an individual, 4% for a company. It does not bind the buyer directly, but the contract should state clearly who pays which cost.',
            'ru' => 'При продаже продавец платит удерживаемый налог: 2,8% для частного лица, 4% для компании. Покупателя это напрямую не касается, но в договоре должно быть ясно указано, кто какие расходы несёт.',
            'de' => 'Beim Verkauf zahlt der Verkäufer eine Quellensteuer: 2,8 % bei Privatpersonen, 4 % bei Unternehmen. Den Käufer betrifft das nicht direkt, doch im Vertrag sollte klar stehen, wer welche Kosten trägt.',
            'ar' => 'عند البيع يدفع البائع ضريبة الاستقطاع: 2.8% للفرد و4% للشركة. ولا تُلزم المشتري مباشرة، لكن يجب أن ينص العقد بوضوح على من يدفع كل تكلفة.',
        ],
        'gift_p' => [
            'tr' => 'Aile içi bağışta (geçici düzenleme döneminde) harç düşüktür: anne veya babadan çocuğa %0,2; eşler arasında ve büyükanne/büyükbabadan toruna %0,4.',
            'en' => 'For gifts within the family (during the temporary scheme) the fee is low: 0.2% from a parent to a child; 0.4% between spouses and from a grandparent to a grandchild.',
            'ru' => 'При дарении внутри семьи (в период временной схемы) сбор низкий: 0,2% от родителя ребёнку; 0,4% между супругами и от бабушки/дедушки внуку.',
            'de' => 'Bei Schenkungen in der Familie (während der befristeten Regelung) ist die Gebühr niedrig: 0,2 % von Eltern an Kinder; 0,4 % zwischen Ehepartnern und von Großeltern an Enkel.',
            'ar' => 'في الهبة داخل الأسرة (خلال الفترة المؤقتة) تكون الرسوم منخفضة: 0.2% من الوالدين إلى الابن، و0.4% بين الزوجين ومن الأجداد إلى الأحفاد.',
        ],

        // 2. Yabancı alıcılar
        'for_p' => [
            'tr' => 'KKTC vatandaşı olmayanlar Kuzey Kıbrıs’ta mülk alabilir; ancak tapunun alıcı adına geçmesi için Bakanlar Kurulu’nun izni gerekir. Başvuru İçişleri Bakanlığı’na yapılır ve güvenlik soruşturmasıyla birlikte süreç birkaç ay sürebilir. İzin beklenirken satış sözleşmesi pullanıp Tapu Dairesi’ne kaydedilerek alıcının hakkı korunur.',
            'en' => 'Non-TRNC citizens can buy property in North Cyprus, but the title deed can only pass to the buyer with the Council of Ministers’ permission. The application is made to the Ministry of Interior and, with the security check, the process can take several months. While waiting, the buyer’s right is protected by stamping the sales contract and registering it at the Land Registry.',
            'ru' => 'Иностранцы могут покупать недвижимость на Северном Кипре, но титул переходит на покупателя только с разрешения Совета министров. Заявление подаётся в Министерство внутренних дел; вместе с проверкой безопасности процесс может занять несколько месяцев. На время ожидания права покупателя защищает гербованный договор, зарегистрированный в Земельном управлении.',
            'de' => 'Ausländer können in Nordzypern Immobilien kaufen, der Grundbuchtitel geht aber nur mit Genehmigung des Ministerrats auf den Käufer über. Der Antrag wird beim Innenministerium gestellt; mit der Sicherheitsprüfung kann das Verfahren mehrere Monate dauern. In der Wartezeit schützt der gestempelte und beim Grundbuchamt registrierte Kaufvertrag den Käufer.',
            'ar' => 'يمكن لغير مواطني جمهورية شمال قبرص التركية شراء العقارات في شمال قبرص، لكن سند الملكية لا ينتقل إلى المشتري إلا بإذن من مجلس الوزراء. يُقدَّم الطلب إلى وزارة الداخلية، وقد تستغرق العملية مع التحقق الأمني عدة أشهر. وخلال الانتظار يُحمى حق المشتري بختم عقد البيع وتسجيله في دائرة الطابو.',
        ],
        'for_lim_h' => ['tr' => 'Ne kadar mülk alınabilir? (11 Mayıs 2026 kararnamesi)', 'en' => 'How much can you buy? (decree of 11 May 2026)', 'ru' => 'Сколько можно купить? (декрет от 11 мая 2026 г.)', 'de' => 'Wie viel darf man kaufen? (Dekret vom 11. Mai 2026)', 'ar' => 'ما الذي يمكن شراؤه؟ (مرسوم 11 مايو 2026)'],
        'for_lim' => [
            ['tr' => 'En fazla 1.338 m² (1 dönüm) arazi üzerinde tek konut,', 'en' => 'one home on land of up to 1,338 m² (1 dönüm),', 'ru' => 'один дом на участке до 1338 м² (1 дёнюм),', 'de' => 'ein Haus auf einem Grundstück bis 1.338 m² (1 Dönüm),', 'ar' => 'منزل واحد على أرض لا تزيد عن 1,338 م² (دونم واحد)،'],
            ['tr' => 'ya da en fazla 3 apartman dairesi,', 'en' => 'or up to 3 apartments,', 'ru' => 'или до 3 квартир,', 'de' => 'oder bis zu 3 Wohnungen,', 'ar' => 'أو ما يصل إلى 3 شقق،'],
            ['tr' => 'ya da 3.300 m²’yi aşmayan arazi üzerinde bir müstakil ev (bu arazide ikinci konut yapılamaz),', 'en' => 'or one detached house on land of up to 3,300 m² (no second home may be built on it),', 'ru' => 'или один отдельный дом на участке до 3300 м² (второй дом на нём строить нельзя),', 'de' => 'oder ein freistehendes Haus auf bis zu 3.300 m² (ein zweites Haus darf dort nicht gebaut werden),', 'ar' => 'أو منزل مستقل على أرض لا تتجاوز 3,300 م² (ولا يجوز بناء منزل ثانٍ عليها)،'],
            ['tr' => 'site ve toplu konut projelerinde iki adet iki katlı villa.', 'en' => 'in gated or mass-housing projects, two two-storey villas.', 'ru' => 'в комплексах и проектах массовой застройки — две двухэтажные виллы.', 'de' => 'in Wohnanlagen und Siedlungsprojekten zwei zweigeschossige Villen.', 'ar' => 'وفي المجمعات ومشاريع الإسكان: فيلتان من طابقين.'],
        ],
        'for_tr' => [
            'tr' => 'KKTC’yi tanıyan ve KKTC vatandaşlarına aynı hakkı tanıyan ülkelerin vatandaşları (Türkiye) 6 daireye ve 3 villaya kadar alabilir.',
            'en' => 'Citizens of countries that recognise the TRNC and grant TRNC citizens the same right (Türkiye) may buy up to 6 apartments and 3 villas.',
            'ru' => 'Граждане стран, признающих ТРСК и предоставляющих её гражданам такое же право (Турция), могут купить до 6 квартир и 3 вилл.',
            'de' => 'Bürger von Ländern, die die TRNZ anerkennen und deren Bürgern dasselbe Recht gewähren (Türkei), dürfen bis zu 6 Wohnungen und 3 Villen kaufen.',
            'ar' => 'يجوز لمواطني الدول التي تعترف بالجمهورية وتمنح مواطنيها الحق نفسه (تركيا) شراء ما يصل إلى 6 شقق و3 فلل.',
        ],
        'for_watch_h' => ['tr' => 'Dikkat edilmesi gerekenler', 'en' => 'Points to watch', 'ru' => 'На что обратить внимание', 'de' => 'Worauf Sie achten sollten', 'ar' => 'نقاط يجب الانتباه إليها'],
        'for_watch' => [
            ['tr' => 'Askeri alanlara yakın yerlerde yabancılara izin verilmeyebilir.', 'en' => 'Permission may be refused for land close to military areas.', 'ru' => 'Рядом с военными зонами разрешение могут не выдать.', 'de' => 'In der Nähe militärischer Gebiete kann die Genehmigung verweigert werden.', 'ar' => 'قد يُرفض الإذن للعقارات القريبة من المناطق العسكرية.'],
            ['tr' => 'Satıcı “lisanslı ara yatırımcı” ise kararname tapu devrini en geç iki yıl içinde tamamlamasını zorunlu kılar; sözleşmedeki devir tarihini kontrol edin.', 'en' => 'If the seller is a “licensed intermediary investor”, the decree requires the title transfer within two years at the latest; check the transfer date in the contract.', 'ru' => 'Если продавец — «лицензированный промежуточный инвестор», декрет обязывает его переоформить титул не позднее чем через два года; проверьте дату передачи в договоре.', 'de' => 'Ist der Verkäufer ein „lizenzierter Zwischeninvestor“, muss er laut Dekret die Umschreibung spätestens binnen zwei Jahren abschließen; prüfen Sie das Datum im Vertrag.', 'ar' => 'إذا كان البائع «مستثمراً وسيطاً مرخصاً» فإن المرسوم يلزمه بإتمام نقل الملكية خلال سنتين كحد أقصى؛ تحقق من تاريخ النقل في العقد.'],
            ['tr' => 'Kurallar son yıllarda birkaç kez değişti. İmzadan önce güncel durumu bağımsız bir avukata teyit ettirin.', 'en' => 'The rules have changed several times in recent years. Have an independent lawyer confirm the current position before you sign.', 'ru' => 'Правила за последние годы менялись несколько раз. Перед подписанием проверьте актуальное положение у независимого юриста.', 'de' => 'Die Regeln haben sich in den letzten Jahren mehrfach geändert. Lassen Sie den aktuellen Stand vor der Unterschrift von einem unabhängigen Anwalt bestätigen.', 'ar' => 'تغيّرت القواعد عدة مرات في السنوات الأخيرة. اطلب من محامٍ مستقل تأكيد الوضع الحالي قبل التوقيع.'],
        ],

        // 3. Tapu türleri
        'tapu_p' => [
            'tr' => 'İlanlarımızda her satılık mülkün tapu türü yazılır. Tapu türü fiyatı ve satış sürecini etkileyebilir; satın almadan önce avukatınıza tapu kaydını kontrol ettirin.',
            'en' => 'Our listings show the title deed type of every property for sale. The deed type can affect the price and the sale process; have your lawyer check the land registry record before buying.',
            'ru' => 'В наших объявлениях указан вид титула каждого объекта на продажу. Он может влиять на цену и порядок сделки; перед покупкой поручите юристу проверить запись в реестре.',
            'de' => 'In unseren Anzeigen steht bei jeder Verkaufsimmobilie die Art des Grundbuchtitels. Sie kann Preis und Ablauf beeinflussen; lassen Sie den Grundbucheintrag vor dem Kauf von Ihrem Anwalt prüfen.',
            'ar' => 'تذكر إعلاناتنا نوع سند الملكية لكل عقار معروض للبيع. وقد يؤثر نوع السند على السعر وإجراءات البيع؛ اطلب من محاميك فحص قيد الطابو قبل الشراء.',
        ],

        // 3b. Dijital tapu (TAKBİS, 3 Aralık 2026)
        'dig_h' => [
            'tr' => 'Tapu dijitale geçti (Aralık 2026)',
            'en' => 'The land registry went digital (December 2026)',
            'ru' => 'Земельный кадастр перешёл на цифровую систему (декабрь 2026)',
            'de' => 'Das Grundbuch ist digital (Dezember 2026)',
            'ar' => 'السجل العقاري أصبح رقميًا (ديسمبر 2026)',
        ],
        'dig_p' => [
            'tr' => 'KKTC Tapu ve Kadastro Dairesi 3 Aralık 2026’dan beri yeni dijital sistemle (TAKBİS) çalışıyor. Tapu kayıtları haritadaki konumla eşleştiriliyor (MEGSİS); Parsel Sorgu, Web Tapu ve yabancı alıcılara bilgi veren çok dilli Your Key KKTC portalı da bu sistemin parçası. Açıklamalara göre işlemler artık bulunduğunuz yerden başlatılabiliyor.',
            'en' => 'Since 3 December 2026 the North Cyprus Land Registry and Cadastre Office has been working with a new digital system (TAKBİS). Title records are matched with their location on the map (MEGSİS), and Parcel Query, Web Tapu and the multilingual Your Key KKTC portal for foreign buyers are part of the same system. According to official statements, transactions can now be started remotely.',
            'ru' => 'С 3 декабря 2026 года Земельный и кадастровый департамент Северного Кипра работает в новой цифровой системе (TAKBİS). Записи о правах сопоставляются с местоположением на карте (MEGSİS); в систему также входят поиск участка (Parsel Sorgu), Web Tapu и многоязычный портал Your Key KKTC для иностранных покупателей. По официальным заявлениям, сделку теперь можно начать дистанционно.',
            'de' => 'Seit dem 3. Dezember 2026 arbeitet das Grundbuch- und Katasteramt Nordzyperns mit einem neuen digitalen System (TAKBİS). Grundbucheinträge werden mit der Lage auf der Karte verknüpft (MEGSİS); auch die Flurstücksuche (Parsel Sorgu), Web Tapu und das mehrsprachige Portal Your Key KKTC für ausländische Käufer gehören dazu. Laut offiziellen Angaben lassen sich Vorgänge nun von unterwegs starten.',
            'ar' => 'منذ 3 ديسمبر 2026 تعمل دائرة الطابو والمساحة في شمال قبرص بنظام رقمي جديد (TAKBİS). تُربط سجلات الملكية بموقعها على الخريطة (MEGSİS)، ويشمل النظام أيضًا خدمة الاستعلام عن القطعة (Parsel Sorgu) وWeb Tapu وبوابة Your Key KKTC متعددة اللغات للمشترين الأجانب. وبحسب التصريحات الرسمية يمكن الآن بدء المعاملات عن بُعد.',
        ],
        'dig_items' => [
            ['tr' => 'Satın almadan önce satıcıdan ya da emlakçıdan mülkün köy/mahalle, ada ve parsel bilgisini isteyin; yerini resmî Parsel Sorgu hizmetinden kendiniz kontrol edin.', 'en' => 'Before buying, ask the seller or agent for the village/quarter, block and parcel numbers, and check the location yourself on the official Parcel Query service.', 'ru' => 'Перед покупкой попросите у продавца или агента деревню/квартал, номер блока и участка и сами проверьте местоположение в официальном сервисе поиска участка.', 'de' => 'Fragen Sie vor dem Kauf Verkäufer oder Makler nach Dorf/Viertel, Block- und Parzellennummer und prüfen Sie die Lage selbst über die amtliche Flurstücksuche.', 'ar' => 'قبل الشراء اطلب من البائع أو الوكيل اسم القرية/الحي ورقم البلوك والقطعة، وتحقق من الموقع بنفسك عبر خدمة الاستعلام الرسمية عن القطعة.'],
            ['tr' => 'Haritadaki konum tek başına yeterli değildir: malik, ipotek ve şerh gibi bilgileri avukatınıza tapu dairesinden resmî araştırmayla kontrol ettirin.', 'en' => 'The map location alone is not enough: have your lawyer check the owner, mortgages and encumbrances with an official land registry search.', 'ru' => 'Одного местоположения на карте недостаточно: собственника, ипотеку и обременения пусть проверит ваш юрист официальным запросом в земельный департамент.', 'de' => 'Die Lage auf der Karte allein reicht nicht: Lassen Sie Eigentümer, Hypotheken und Belastungen von Ihrem Anwalt durch eine amtliche Grundbuchauskunft prüfen.', 'ar' => 'الموقع على الخريطة وحده لا يكفي: اطلب من محاميك التحقق من المالك والرهون والقيود عبر بحث رسمي لدى دائرة الطابو.'],
            ['tr' => 'KKTC’de taşınmazınız varsa Tapu Dairesi, dijital hizmetlerden yararlanmak için Web Tapu kaydı oluşturmanızı tavsiye ediyor (webtapukayit.tapu.gov.ct.tr).', 'en' => 'If you already own property in North Cyprus, the Land Registry recommends creating a Web Tapu account to use the digital services (webtapukayit.tapu.gov.ct.tr).', 'ru' => 'Если у вас уже есть недвижимость на Северном Кипре, Земельный департамент рекомендует создать учётную запись Web Tapu для цифровых услуг (webtapukayit.tapu.gov.ct.tr).', 'de' => 'Wenn Sie bereits Immobilien in Nordzypern besitzen, empfiehlt das Grundbuchamt, für die digitalen Dienste ein Web-Tapu-Konto anzulegen (webtapukayit.tapu.gov.ct.tr).', 'ar' => 'إذا كنت تملك عقارًا في شمال قبرص فإن دائرة الطابو توصي بإنشاء حساب Web Tapu للاستفادة من الخدمات الرقمية (webtapukayit.tapu.gov.ct.tr).'],
            ['tr' => 'Sistem yeni; işlem süresi ve işlemin hangi tapu amirliğinde yapılacağı konusunda başlamadan önce ilgili amirliğe ya da avukatınıza danışın.', 'en' => 'The system is new: before you start, ask the relevant district land office or your lawyer about processing times and which office handles your transaction.', 'ru' => 'Система новая: перед началом уточните в районном земельном отделе или у юриста сроки и то, какой отдел ведёт вашу сделку.', 'de' => 'Das System ist neu: Klären Sie vorab mit dem zuständigen Bezirksgrundbuchamt oder Ihrem Anwalt die Bearbeitungszeit und welches Amt zuständig ist.', 'ar' => 'النظام جديد: قبل البدء استفسر من مكتب الطابو المختص أو من محاميك عن مدة المعاملة والمكتب الذي يتولاها.'],
        ],
        'dig_note' => [
            'tr' => 'Hizmetlerin güncel adresleri ve kullanım koşulları için resmî kaynak: KKTC Tapu ve Kadastro Dairesi, %s. Geçişle ilgili resmî açıklamalarda harç ve vergi oranlarına dair bir değişiklik yer almadı.',
            'en' => 'Official source for current service addresses and terms: North Cyprus Land Registry and Cadastre Office, %s. The official statements on the switch-over did not mention any change to fees or tax rates.',
            'ru' => 'Официальный источник актуальных адресов и условий: Земельный и кадастровый департамент Северного Кипра, %s. В официальных заявлениях о переходе изменения пошлин и налогов не упоминались.',
            'de' => 'Amtliche Quelle für aktuelle Adressen und Bedingungen: Grundbuch- und Katasteramt Nordzyperns, %s. In den offiziellen Mitteilungen zur Umstellung war keine Änderung von Gebühren oder Steuersätzen erwähnt.',
            'ar' => 'المصدر الرسمي للعناوين والشروط المحدّثة: دائرة الطابو والمساحة في شمال قبرص، %s. لم تتضمن التصريحات الرسمية عن التحول أي تغيير في الرسوم أو نسب الضرائب.',
        ],

        // 4. Adımlar
        'steps' => [
            [['tr' => 'Bütçeyi belirleyin', 'en' => 'Set your budget', 'ru' => 'Определите бюджет', 'de' => 'Budget festlegen', 'ar' => 'حدد ميزانيتك'],
             ['tr' => 'Fiyata vergi ve masrafları ekleyin. Satılık ilan sayfalarındaki “Toplam maliyet” hesaplayıcısı uyruğunuza göre tahmini toplamı gösterir.', 'en' => 'Add taxes and fees to the price. The “Total cost” calculator on our sale listings estimates the total for your nationality.', 'ru' => 'Прибавьте к цене налоги и расходы. Калькулятор «Полная стоимость» в объявлениях о продаже покажет примерную сумму с учётом гражданства.', 'de' => 'Rechnen Sie Steuern und Gebühren zum Preis hinzu. Der Rechner „Gesamtkosten“ in den Verkaufsanzeigen schätzt die Summe für Ihre Staatsangehörigkeit.', 'ar' => 'أضف الضرائب والرسوم إلى السعر. وتقدّر حاسبة «التكلفة الإجمالية» في إعلانات البيع المجموع بحسب جنسيتك.']],
            [['tr' => 'Bağımsız bir avukat tutun', 'en' => 'Hire an independent lawyer', 'ru' => 'Наймите независимого юриста', 'de' => 'Unabhängigen Anwalt beauftragen', 'ar' => 'وكّل محامياً مستقلاً'],
             ['tr' => 'Satıcının değil, yalnızca sizin çıkarınızı gözeten bir avukat seçin.', 'en' => 'Choose a lawyer who acts only for you, not for the seller.', 'ru' => 'Выберите юриста, который представляет только ваши интересы, а не продавца.', 'de' => 'Wählen Sie einen Anwalt, der nur Sie vertritt, nicht den Verkäufer.', 'ar' => 'اختر محامياً يمثّلك أنت فقط وليس البائع.']],
            [['tr' => 'Tapuyu araştırın', 'en' => 'Check the title', 'ru' => 'Проверьте титул', 'de' => 'Titel prüfen', 'ar' => 'افحص السند'],
             ['tr' => 'Tapu türü; ipotek, haciz ya da şerh olup olmadığı; mülkün müstakil mi hisseli mi olduğu; imar durumu, inşaat ruhsatı ve iskân (oturma izni).', 'en' => 'Deed type; any mortgage, seizure or encumbrance; whether the property is whole or a shared title; zoning, building permit and occupancy permit.', 'ru' => 'Вид титула; наличие ипотеки, ареста или обременений; единоличная или долевая собственность; зонирование, разрешение на строительство и на заселение.', 'de' => 'Titelart; Hypotheken, Pfändungen oder Belastungen; Allein- oder Miteigentum; Bebauungsplan, Baugenehmigung und Nutzungsgenehmigung.', 'ar' => 'نوع السند؛ وجود رهن أو حجز أو قيد؛ هل الملكية كاملة أم مشتركة؛ وضع التنظيم ورخصة البناء وإذن السكن.']],
            [['tr' => 'Kaporayı yazılı verin', 'en' => 'Put the deposit in writing', 'ru' => 'Оформите задаток письменно', 'de' => 'Anzahlung schriftlich vereinbaren', 'ar' => 'وثّق العربون كتابياً'],
             ['tr' => 'Rezervasyon ya da kapora ödemesinin tutarı ve hangi durumda iade edileceği yazılı olsun.', 'en' => 'The reservation or deposit amount and when it is refundable should be in writing.', 'ru' => 'Сумма брони или задатка и условия возврата должны быть зафиксированы письменно.', 'de' => 'Betrag der Reservierung oder Anzahlung und die Rückzahlungsbedingungen sollten schriftlich festgehalten werden.', 'ar' => 'يجب أن يُكتب مبلغ الحجز أو العربون وشروط استرداده.']],
            [['tr' => 'Sözleşmeyi imzalayın, pullatın, kaydettirin', 'en' => 'Sign, stamp and register the contract', 'ru' => 'Подпишите, гербуйте и зарегистрируйте договор', 'de' => 'Vertrag unterschreiben, stempeln, registrieren', 'ar' => 'وقّع العقد واختمه وسجّله'],
             ['tr' => 'Ödeme planı, teslim tarihi, teknik şartname ve fiyata dahil olanlar açıkça yazılsın. Sözleşme Vergi Dairesi’nde pullanıp Tapu Dairesi’ne kaydedilsin.', 'en' => 'The payment plan, handover date, specification and what is included in the price should be explicit. Have the contract stamped at the Tax Office and registered at the Land Registry.', 'ru' => 'В договоре должны быть график платежей, срок передачи, спецификация и что входит в цену. Договор гербуется в налоговой и регистрируется в Земельном управлении.', 'de' => 'Zahlungsplan, Übergabetermin, Baubeschreibung und Leistungsumfang sollten klar geregelt sein. Den Vertrag beim Finanzamt stempeln und beim Grundbuchamt registrieren lassen.', 'ar' => 'يجب أن يحدد العقد خطة الدفع وموعد التسليم والمواصفات وما يشمله السعر. ثم يُختم لدى دائرة الضرائب ويُسجَّل في دائرة الطابو.']],
            [['tr' => 'Yabancıysanız izin başvurusu', 'en' => 'Foreign buyers: apply for the permit', 'ru' => 'Иностранцам — заявление на разрешение', 'de' => 'Für Ausländer: Genehmigung beantragen', 'ar' => 'للأجانب: تقديم طلب الإذن'],
             ['tr' => 'Avukatınız Bakanlar Kurulu izni için İçişleri Bakanlığı’na başvurur.', 'en' => 'Your lawyer applies to the Ministry of Interior for the Council of Ministers’ permit.', 'ru' => 'Ваш юрист подаёт заявление в МВД на разрешение Совета министров.', 'de' => 'Ihr Anwalt beantragt die Genehmigung des Ministerrats beim Innenministerium.', 'ar' => 'يقدّم محاميك طلب إذن مجلس الوزراء إلى وزارة الداخلية.']],
            [['tr' => 'Tapu devri', 'en' => 'Title transfer', 'ru' => 'Переоформление титула', 'de' => 'Umschreibung', 'ar' => 'نقل الملكية'],
             ['tr' => 'Ödeme tamamlanınca ve (yabancılarda) izin çıkınca tapu devir harcı ödenir, tapu adınıza geçer.', 'en' => 'Once payment is complete and (for foreigners) the permit is granted, the transfer fee is paid and the title passes to you.', 'ru' => 'После полной оплаты и (для иностранцев) получения разрешения оплачивается сбор, и титул переходит к вам.', 'de' => 'Nach vollständiger Zahlung und (bei Ausländern) erteilter Genehmigung wird die Gebühr gezahlt und der Titel auf Sie umgeschrieben.', 'ar' => 'بعد إتمام الدفع وصدور الإذن (للأجانب) تُدفع رسوم النقل وينتقل السند باسمك.']],
        ],
        'offplan' => [
            'tr' => 'Projeden alıyorsanız: inşaat ruhsatını, müteahhidin bitirdiği önceki projeleri ve ödemelerin inşaatın ilerlemesine bağlanıp bağlanmadığını kontrol edin.',
            'en' => 'Buying off-plan? Check the building permit, the developer’s completed projects and whether payments are tied to construction progress.',
            'ru' => 'Покупаете на этапе строительства? Проверьте разрешение на строительство, завершённые проекты застройщика и привязаны ли платежи к ходу работ.',
            'de' => 'Kauf vom Plan? Prüfen Sie Baugenehmigung, fertiggestellte Projekte des Bauträgers und ob die Zahlungen an den Baufortschritt gekoppelt sind.',
            'ar' => 'تشتري على المخطط؟ تحقق من رخصة البناء ومشاريع المطوّر المكتملة وما إذا كانت الدفعات مرتبطة بتقدم البناء.',
        ],

        // 5. Arazi ölçüleri
        'unit_p' => [
            'tr' => 'KKTC’de arsa ve tarlalar çoğunlukla dönüm, evlek ve ayak kare ile ölçülür. Evlek, dönümün dörtte biridir.',
            'en' => 'In North Cyprus, plots and fields are usually measured in dönüm, evlek and square feet. An evlek is a quarter of a dönüm.',
            'ru' => 'На Северном Кипре участки и поля обычно измеряют в дёнюмах, эвлеках и квадратных футах. Эвлек — четверть дёнюма.',
            'de' => 'In Nordzypern werden Grundstücke und Felder meist in Dönüm, Evlek und Quadratfuß gemessen. Ein Evlek ist ein Viertel Dönüm.',
            'ar' => 'في شمال قبرص تُقاس قطع الأراضي والحقول عادةً بالدونم والإفلك والقدم المربعة. والإفلك ربع دونم.',
        ],
        'units' => [
            'donum' => ['tr' => 'Dönüm', 'en' => 'Dönüm', 'ru' => 'Дёнюм', 'de' => 'Dönüm', 'ar' => 'دونم'],
            'evlek' => ['tr' => 'Evlek', 'en' => 'Evlek', 'ru' => 'Эвлек', 'de' => 'Evlek', 'ar' => 'إفلك'],
            'ft' => ['tr' => 'Ayak kare', 'en' => 'Square feet', 'ru' => 'Кв. футы', 'de' => 'Quadratfuß', 'ar' => 'قدم مربعة'],
            'm2' => ['tr' => 'Metrekare (m²)', 'en' => 'Square metres (m²)', 'ru' => 'Кв. метры (м²)', 'de' => 'Quadratmeter (m²)', 'ar' => 'متر مربع (م²)'],
        ],
        'conv_h' => ['tr' => 'Alan çevirici', 'en' => 'Area converter', 'ru' => 'Конвертер площади', 'de' => 'Flächenrechner', 'ar' => 'محوّل المساحة'],
        'conv_p' => ['tr' => 'Bir kutuya değer yazın, diğerleri kendiliğinden hesaplanır.', 'en' => 'Type a value in any box; the others are calculated automatically.', 'ru' => 'Введите значение в любое поле — остальные рассчитаются автоматически.', 'de' => 'Geben Sie in ein Feld einen Wert ein, die anderen werden automatisch berechnet.', 'ar' => 'اكتب قيمة في أي خانة وستُحسب الخانات الأخرى تلقائياً.'],

        'cta' => ['tr' => 'Satılık ilanlara göz atın', 'en' => 'Browse properties for sale', 'ru' => 'Смотреть объекты на продажу', 'de' => 'Kaufangebote ansehen', 'ar' => 'تصفّح العقارات المعروضة للبيع'],
        'disclaimer' => [
            'tr' => 'Bu sayfa genel bilgilendirme amaçlıdır, hukuki danışmanlık değildir. Oranlar ve kurallar sık değişir; imzadan önce avukatınıza ve Tapu ve Kadastro Dairesi’ne teyit ettirin.',
            'en' => 'This page is general information, not legal advice. Rates and rules change often; confirm them with your lawyer and the Land Registry before signing.',
            'ru' => 'Эта страница носит общий информационный характер и не является юридической консультацией. Ставки и правила часто меняются; перед подписанием проверьте их у юриста и в Земельном управлении.',
            'de' => 'Diese Seite dient der allgemeinen Information und ist keine Rechtsberatung. Sätze und Regeln ändern sich häufig; lassen Sie sie vor der Unterschrift von Ihrem Anwalt und dem Grundbuchamt bestätigen.',
            'ar' => 'هذه الصفحة للمعلومات العامة وليست استشارة قانونية. تتغير النسب والقواعد كثيراً؛ تأكد منها لدى محاميك ودائرة الطابو قبل التوقيع.',
        ],
    ];
}

/** Rehberdeki {anahtar} yer tutucularını hesaplayıcı oranlarıyla doldurur */
function ae_guide_fill(string $s, array $r, string $lang): string
{
    $num = fn($n) => $lang === 'tr' || $lang === 'de' || $lang === 'ru' ? str_replace('.', ',', (string) $n) : (string) $n;
    $gbp = fn(array $a) => '£' . number_format($a[0]) . '–' . number_format($a[1]);
    $map = [
        '{vat_small}' => $num($r['vat_small']), '{vat_large}' => $num($r['vat_large']), '{vat_limit}' => $num($r['vat_limit_m2']),
        '{stamp}' => $num($r['stamp']), '{stamp_high}' => $num($r['stamp_high']),
        '{lawyer}' => $gbp($r['lawyer_gbp']), '{lawyer_vat}' => $num($r['lawyer_vat']),
        '{trafo}' => $gbp($r['trafo_gbp']), '{util}' => $gbp($r['utilities_gbp']),
        '{permit}' => number_format((float) $r['permit_try'], 0, ',', '.') . ' TL',
    ];
    return strtr($s, $map);
}
