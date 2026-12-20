<?php
/** Yasal metinler: Almanca (ec_legal_docs() ile birleşir). */
if (!defined('ABSPATH')) {
    exit;
}
return [
    'about' => ['title' => 'Über uns', 'html' => <<<'H'
<p><b>{brand}</b> ist eine Immobilienplattform für Nordzypern, die Kaufimmobilien, Langzeit- und Ferienvermietungen, Neubauprojekte und Immobilienbüros an einem Ort zusammenführt. Die Website erscheint auf Türkisch, Englisch, Russisch, Deutsch und Arabisch.</p>
<h2>Was wir tun</h2>
<ul>
<li><b>Günstige Pakete.</b> Immobilienbüros, Bauträger, Makler und Eigentümer veröffentlichen ihre Inserate mit dem Paket Einzelinserat, Basic, Standard oder Premium; die ersten 100 Immobilienmakler (Gründungsmitglieder) sowie die ersten 100 Maklerbüros und Bauträger erhalten 12 Monate kostenlos. Das Ansehen von Inseraten und die Kontaktaufnahme mit Inserenten sind stets kostenlos.</li>
<li><b>Fünf Sprachen.</b> Jedes Inserat wird auf Türkisch, Englisch, Russisch, Deutsch und Arabisch veröffentlicht, jeweils unter einer eigenen Adresse.</li>
<li><b>Transparente Informationen.</b> Bei jeder Kaufimmobilie werden die Art des Grundbuchtitels, die Preisentwicklung in der Region, die Lage und nahegelegene Orte angezeigt.</li>
<li><b>Zeitsparende Werkzeuge.</b> Inserate per Text- und Sprachnachricht über Telegram, KI-Übersetzung und Kundenverwaltung; mit Premium die Übertragung auf andere Portale und das Teilen in sozialen Medien.</li>
</ul>
<h2>Unsere Grundsätze</h2>
<p>Korrekte Inserate sind uns wichtig: Doppelte Inserate werden automatisch geprüft, und fehlerhafte Inserate können mit einem Klick gemeldet werden. {brand} ist eine Inseratsplattform und weder Verkäufer noch Vermieter einer Immobilie. Kauf- und Mietverträge werden zwischen dem Inserenten und dem Käufer bzw. Mieter geschlossen.</p>
<h2>Unternehmensangaben</h2>
<p>{company}<br>{address}<br>E-Mail: {email}<br>{phone}</p>
H],

    'contact' => ['title' => 'Kontakt', 'html' => <<<'H'
<p>Kontaktieren Sie uns bei Fragen, Meldungen zu Inseraten oder Kooperationsanfragen.</p>
<p><b>{company}</b><br>{address}</p>
<p>E-Mail: <a href="mailto:{email}">{email}</a><br>{phone}</p>
<p>{whatsapp}</p>
<p>Für Fragen zu einer bestimmten Immobilie nutzen Sie bitte das Formular <b>„Nachricht senden“</b> auf der Inseratsseite; Ihre Nachricht geht direkt an den Inserenten. Wenn Sie ein fehlerhaftes oder irreführendes Inserat sehen, nutzen Sie den Link <b>„Inserat melden“</b> auf dieser Seite.</p>
<p>Anfragen zu Ihren personenbezogenen Daten: <a href="{privacy_url}">Datenschutz &amp; personenbezogene Daten</a>. Häufige Fragen: <a href="{faq_url}">FAQ</a>.</p>
H],

    'privacy' => ['title' => 'Datenschutzerklärung & Hinweise zu personenbezogenen Daten', 'html' => <<<'H'
<p class="sub">Zuletzt aktualisiert: {date}</p>
<p>Diese Erklärung beschreibt, wie Ihre personenbezogenen Daten verarbeitet werden, wenn Sie die {brand}-Plattform unter <b>{site}</b> nutzen. Sie beruht auf dem <b>Gesetz zum Schutz personenbezogener Daten der TRNZ (89/2007)</b> sowie, soweit anwendbar, für Nutzer in der Europäischen Union auf der <b>Datenschutz-Grundverordnung (DSGVO)</b> der EU und für Nutzer in der Türkei auf dem türkischen Gesetz Nr. <b>6698 (KVKK)</b>.</p>

<h2>1. Verantwortlicher</h2>
<p>{company}, {address} · E-Mail: {email}</p>

<h2>2. Welche Daten verarbeiten wir?</h2>
<ul>
<li><b>Kontodaten:</b> Name oder Firmenname, Ansprechpartner, E-Mail, Mobiltelefon, Stadt, Kontotyp, Passwort (gehasht), Einwilligungs- und Verifizierungsnachweise.</li>
<li><b>Profil- und Schaufensterdaten:</b> Logo, Adresse, Website, Lizenznummer, Social-Media-Konten, Beschreibung.</li>
<li><b>Inseratsdaten:</b> Texte, Preis, Lage (Kartenmarkierung), Fotos, 360°-Fotos und Videos.</li>
<li><b>Anfragen:</b> Name, Telefonnummer, E-Mail und Nachricht, die Sie über „Nachricht senden“ an einen Inserenten senden; Meldungen zu Inseraten.</li>
<li><b>Immobiliengesuche:</b> Name, Telefonnummer, E-Mail, Immobilienkriterien und Suchsatz, die Sie nach einer intelligenten Suche über das Formular „Immobiliengesuch hinterlassen“ senden.</li>
<li><b>Serviceanfragen:</b> Name, Telefonnummer, E-Mail, Lage der Immobilie, Wunschtermin und Notiz, die Sie über das Formular auf der Seite „Leistungen“ senden; sie werden nur für Angebot und Terminplanung verwendet und nach 1 Jahr gelöscht.</li>
<li><b>Kundenverwaltung der Makler (CRM Pro) und Mietverwaltung:</b> Makler können in ihrem Konto Angaben zu ihren eigenen Kunden, Mietern und Feriengästen erfassen (Name, Telefonnummer, E-Mail, gesuchte Immobilie, Notizen, Mietzahlungen, Buchungsdaten). Für diese Datensätze ist der Makler der Verantwortliche; {brand} stellt nur Speicherung und Verarbeitung bereit, nutzt diese Informationen zu keinem anderen Zweck und gibt sie nicht weiter. Wenn der Makler KI-Funktionen nutzt (Kriterien aus einer Notiz auslesen, eine Nachricht entwerfen), werden Telefonnummern und E-Mail-Adressen vorher entfernt und nicht an die KI gesendet. Der Kalender für Ferienvermietungen importiert von anderen Buchungsportalen nur gebuchte Daten (iCal); die Inseratsseite zeigt nur gebuchte Tage, niemals Angaben zu Gästen. Der Makler kann diese Datensätze jederzeit im Konto löschen.</li>
<li><b>Immobilienverwaltung:</b> Mitglieder (Vermieter, Investoren, Makler) können Angaben zu ihren eigenen Objekten, Mietern, Feriengästen, beauftragten Reinigungskräften und Handwerkern sowie Eigentümern erfassen (Name, Telefonnummer, E-Mail, Ausweis-/Passnummer, Staatsangehörigkeit, Miet- und Hausgeldzahlungen, Kautionen, Buchungsdaten, Ausgaben, Übergabeprotokolle, Mängelmeldungen und Dokumente wie Verträge und Fotos). Für diese Datensätze ist das Mitglied der Verantwortliche; {brand} stellt nur Speicherung und Verarbeitung bereit, nutzt diese Informationen zu keinem anderen Zweck, zeigt sie nie in Inseraten und gibt sie nicht weiter. Hochgeladene Dokumente werden in einem geschützten Bereich, nicht in öffentlichen Ordnern der Website gespeichert und nur über zeitlich begrenzte, signierte Links geöffnet. Persönliche Links für Mieter, Reinigungskräfte, Handwerker und Eigentümer zeigen nur Informationen zu dieser Person; verbindet sie Telegram, werden Auftrags- und Berichtsbenachrichtigungen über Telegram gesendet. Wählt das Mitglied, Zahlungen und Ausgaben per Telegram schriftlich oder per Sprache zu erfassen, werden die Nachricht (Sprache wird zuvor von Cloudflare in Text umgewandelt) sowie Objektnamen, -codes, Mieternamen und offene Zahlungsbeträge an Anthropic (Claude-KI) übermittelt, um den Eintrag vorzubereiten; Telefonnummern und E-Mail-Adressen werden vorher entfernt, gespeichert wird erst nach Bestätigung durch das Mitglied. Das Mitglied kann diese Datensätze jederzeit im Konto löschen.</li>
<li><b>Website-Assistent (Chat):</b> Nachrichten, die Sie an den KI-Assistenten (unten rechts) schreiben, werden in Echtzeit verarbeitet, um Antworten zu erzeugen; der Chatverlauf wird nicht auf unseren Servern gespeichert, sondern nur in diesem Browser-Tab. Wenn Sie im Assistenten das Formular „Wir melden uns bei Ihnen“ ausfüllen, werden Ihr Name, Ihre Telefonnummer, E-Mail und Notiz an den jeweiligen Inserenten, an Makler oder an uns weitergeleitet.</li>
<li><b>Sprachsuche:</b> Wenn Sie im Suchfeld auf die 🎤-Schaltfläche tippen, wird Ihr Mikrofon nur aufgenommen, während Sie sprechen. Die Aufnahme wird zur Umwandlung in Text an Cloudflare gesendet; die Audiodatei wird auf unseren Servern nicht gespeichert. Der erkannte Satz wird an Anthropic übermittelt, um Ihre Suche in Filter umzuwandeln. Die kurze gesprochene Antwort wird auf Ihrem Gerät von der Sprachfunktion Ihres Browsers vorgelesen.</li>
<li><b>Telegram:</b> Chat-ID sowie an den Bot gesendete Fotos, Texte und Bestätigungscodes.</li>
<li><b>Anmeldung mit Google oder Facebook:</b> wenn Sie dies wählen, der Name, die E-Mail-Adresse und die Konto-ID, die der Dienst an uns übermittelt. Ihr Google- oder Facebook-Passwort wird niemals an uns weitergegeben.</li>
<li><b>Social-Media-Verbindung:</b> Name, ID und Zugriffstoken (verschlüsselt) der für das Teilen verwendeten Facebook-Seite und des Instagram-Business-Kontos. Wir fragen niemals nach Ihrem Passwort.</li>
<li><b>Bestellungen und Zahlungen:</b> Bestellcode, Paket, Betrag, Überweisungsbeleg. Bei Kartenzahlung werden die Kartendaten auf der sicheren Zahlungsseite der Bank eingegeben; <b>Ihre Kartennummer erreicht uns nie und wird von uns nicht gespeichert</b> — erfasst werden nur der Genehmigungscode der Bank und die letzten vier Ziffern.</li>
<li><b>Nutzungsdaten:</b> IP-Adresse, Browser- und Geräteinformationen, besuchte Seiten, Aufrufzahlen der Inserate, Sicherheitsprotokolle; Analyse- und Marketing-Cookies nur mit Ihrer Einwilligung (siehe <a href="{cookies_url}">Cookie-Richtlinie</a>).</li>
<li><b>In Ihrem Browser gespeichert:</b> gewählte Währung, Favoriten, Ihre privaten Notizen zu Inseraten und letzte Suchen. Ihre Notizen bleiben auf Ihrem Gerät und werden nicht an uns gesendet.</li>
</ul>

<h2>3. Zwecke und Rechtsgrundlagen</h2>
<ul>
<li>Einrichtung Ihres Kontos, Veröffentlichung von Inseraten und Bereitstellung der Plattform (Vertragserfüllung).</li>
<li>Weiterleitung Ihrer Anfragen an Inserenten (Ihre Einwilligung und Ihr Ersuchen).</li>
<li>Weitergabe Ihres Immobiliengesuchs an die bei AdaCasa registrierten Makler, damit diese Ihnen passende Immobilien anbieten können (Ihre ausdrückliche Einwilligung).</li>
<li>Verkauf von Paketen, Rechnungsstellung und Buchhaltung (Vertrag und rechtliche Verpflichtung).</li>
<li>Verhinderung gefälschter, doppelter und irreführender Inserate, von Spam, Bots und Missbrauch; Sicherheit (berechtigte Interessen).</li>
<li>Besucherstatistiken, Verbesserung des Dienstes und Werbemessung (nur mit Ihrer Einwilligung, entsprechend Ihren Cookie-Einstellungen).</li>
<li>Rechtmäßige Anfragen zuständiger Behörden (rechtliche Verpflichtung).</li>
</ul>

<h2>4. An wen geben wir Daten weiter?</h2>
<ul>
<li><b>Inserenten:</b> Angaben, die Sie über „Nachricht senden“ übermitteln, werden an den Inhaber des jeweiligen Inserats (Büro, Makler oder Eigentümer) weitergeleitet.</li>
<li><b>Registrierte Makler:</b> Mit Ihrer ausdrücklichen Einwilligung werden die über „Immobiliengesuch hinterlassen“ übermittelten Angaben an alle aktiven, bei AdaCasa registrierten Büros und selbstständigen Makler weitergeleitet, die Sie telefonisch, per WhatsApp oder E-Mail kontaktieren können.</li>
<li><b>Öffentliche Inserats- und Schaufensterdaten:</b> Inserate, Firmenname, Logo, Telefon- und WhatsApp-Nummer, die der Inserent veröffentlicht, werden Besuchern angezeigt.</li>
<li><b>Unsere Dienstleister</b> (nur soweit zur Erbringung des Dienstes erforderlich):
  <ul>
  <li>Hosting-Anbieter,</li>
  <li>Cloudflare (Content-Auslieferung, Sicherheit, Turnstile-Bot-Schutz; Spracherkennung mit Workers AI für die Sprachsuche und Sprachnachrichten),</li>
  <li>Telegram (Bot-Nachrichten),</li>
  <li>Anthropic (Claude-KI: Auslesen von Feldern aus über Telegram oder den Inserat-Assistenten im Mitgliederbereich (schriftlich oder gesprochen) gesendeten Inseratstexten und deren Übersetzung, Antworten des Website-Assistenten, Auslesen von Kriterien aus Kundennotizen der Makler und Entwerfen von Nachrichten, Umwandeln von per Telegram gesendeten Zahlungs-/Ausgabenmeldungen in Einträge der Immobilienverwaltung; keine Verwendung zum Training von Modellen),</li>
  <li>Meta Platforms (Teilen auf Facebook und Instagram; Meta Pixel, wenn Sie einwilligen),</li>
  <li>Google (Google Analytics und Google-AdSense-Anzeigen, wenn Sie einwilligen),</li>
  <li>OpenStreetMap und Anbieter von Kartenkacheln,</li>
  <li>YouTube und Vimeo (wenn der Inserent ein Video hinzufügt),</li>
  <li>die Bank und die Zahlungsinfrastruktur bei Kartenzahlungen,</li>
  <li>E-Mail-Versanddienst.</li>
  </ul></li>
<li><b>Auf Wunsch des Mitglieds im Rahmen eines Pakets:</b> Die Übertragung auf andere Portale wie 101evler und hangiev erfolgt aus dem eigenen Browser und mit dem eigenen Konto des Mitglieds.</li>
<li><b>Behörden:</b> soweit gesetzlich vorgeschrieben.</li>
</ul>
<p>Die Server einiger Anbieter können sich außerhalb der TRNZ befinden (EU, USA und andere Länder). Diese Übermittlungen sind zur Erbringung des Dienstes erforderlich und stützen sich auf die Datenschutzzusagen der Anbieter.</p>

<p><b>Google-Anzeigen:</b> Auf dieser Website können Google-AdSense-Anzeigen geschaltet werden. Drittanbieter, einschließlich Google, verwenden Cookies, um Anzeigen auf Grundlage Ihrer früheren Besuche dieser oder anderer Websites auszuliefern. Durch die Verwendung von Werbe-Cookies können Google und seine Partner Ihnen Anzeigen auf Grundlage Ihrer Besuche dieser und/oder anderer Websites im Internet anzeigen. Sie können personalisierte Werbung in den <a href="https://adssettings.google.com" target="_blank" rel="noopener">Google-Anzeigeneinstellungen</a> deaktivieren und Cookies von Drittanbietern unter <a href="https://www.aboutads.info/choices" target="_blank" rel="noopener">www.aboutads.info</a> ablehnen. Diese Cookies werden nur geladen, wenn Sie in den Cookie-Einstellungen unserer Website „Marketing und Werbung“ zulassen. Wie Google Daten verwendet: <a href="https://policies.google.com/technologies/partner-sites" target="_blank" rel="noopener">policies.google.com/technologies/partner-sites</a>.</p>
<h2>5. Wie lange speichern wir Daten?</h2>
<ul>
<li>Konto- und Inseratsdaten: solange Ihr Konto besteht; bis zu 1 Jahr nach der Schließung (Streitigkeiten und Sicherheit).</li>
<li>Anfragedatensätze: 2 Jahre.</li>
<li>Bestell-, Zahlungs- und Rechnungsdaten: für die gesetzliche Aufbewahrungsfrist.</li>
<li>Sicherheits- und Serverprotokolle: bis zu 1 Jahr.</li>
<li>Telegram-Entwürfe: werden gelöscht, wenn das Inserat veröffentlicht oder verworfen wird.</li>
</ul>

<h2>6. Ihre Rechte</h2>
<p>Sie haben das Recht zu erfahren, ob Ihre Daten verarbeitet werden, Auskunft und eine Kopie zu verlangen, Berichtigung, Löschung oder Einschränkung zu verlangen, Ihre Daten in einem übertragbaren Format zu erhalten, Widerspruch einzulegen und Ihre Einwilligung jederzeit zu widerrufen. Ihre Cookie-Einwilligung können Sie jederzeit über <b>„Cookie-Einstellungen“</b> unten auf jeder Seite ändern.</p>
<p>Senden Sie Ihren Antrag von der in Ihrem Konto hinterlegten E-Mail-Adresse an <a href="mailto:{email}">{email}</a>. Wir antworten innerhalb von <b>30 Tagen</b>. Wenn Sie nicht zufrieden sind, können Sie sich beim Datenschutzausschuss der TRNZ beschweren (oder, wenn Sie in der EU leben, bei Ihrer nationalen Datenschutzaufsichtsbehörde).</p>

<p id="veri-silme"><b>Löschen von Google-/Facebook-Daten:</b> Um Ihr Konto und die über die Anmeldung mit Google oder Facebook erhaltenen Informationen zu löschen, senden Sie eine E-Mail mit dem Betreff „Konto löschen“ an {email}; die Löschung erfolgt innerhalb von 30 Tagen. Sie können die Verbindung auch unter „Apps“ in den Einstellungen Ihres Google- oder Facebook-Kontos entfernen.</p>

<h2>7. Sicherheit</h2>
<p>Die Website ist per HTTPS verschlüsselt. Passwörter und Zugriffstoken werden verschlüsselt gespeichert, und der Zugriff ist beschränkt. Kein System ist zu 100 % sicher; wenn wir von einer Verletzung erfahren, melden wir sie innerhalb der gesetzlichen Fristen.</p>

<h2>8. Kinder</h2>
<p>Die Plattform richtet sich nicht an Personen unter 18 Jahren; diese sollten sich nicht registrieren.</p>

<h2>9. Änderungen</h2>
<p>Wir können diese Erklärung aktualisieren. Wesentliche Änderungen werden auf der Website bekannt gegeben und den Mitgliedern per E-Mail mitgeteilt.</p>
H],

    'cookies' => ['title' => 'Cookie-Richtlinie', 'html' => <<<'H'
<p class="sub">Zuletzt aktualisiert: {date}</p>
<p>Cookies sind kleine Dateien, die beim Besuch einer Website in Ihrem Browser gespeichert werden; für ähnliche Zwecke nutzen wir auch den lokalen Speicher Ihres Browsers. Notwendige Cookies sind für die Funktion der Website erforderlich. Analyse- und Marketing-Cookies werden <b>nur mit Ihrer Einwilligung</b> verwendet. Sie können Ihre Wahl jederzeit über <b>„Cookie-Einstellungen“</b> unten auf jeder Seite ändern.</p>
<h2>Notwendig (immer aktiv)</h2>
<table class="ltable"><tr><th>Name</th><th>Zweck</th><th>Dauer</th></tr>
<tr><td>wordpress_logged_in_*, wordpress_sec_*, wordpress_test_cookie</td><td>Sitzung und Sicherheit für angemeldete Mitglieder</td><td>Sitzung / 14 Tage</td></tr>
<tr><td>ec_cur</td><td>Ihre gewählte Währung</td><td>1 Jahr</td></tr>
<tr><td>ec_favs</td><td>Ihre Lieblingsinserate</td><td>1 Jahr</td></tr>
<tr><td>ec_pfavs</td><td>Ihre Lieblingsprojekte</td><td>1 Jahr</td></tr>
<tr><td>ac_consent</td><td>Ihre Cookie-Auswahl</td><td>6 Monate</td></tr>
<tr><td>__cf_bm, cf_clearance (Cloudflare)</td><td>Schutz vor Bots und Angriffen; Turnstile-Prüfung</td><td>30 Min. – 1 Jahr</td></tr>
<tr><td>Lokaler Speicher: Notizen, letzte Suchen, Erinnerung zur App-Installation</td><td>Ihre privaten Inseratsnotizen und letzten Suchen (nur auf Ihrem Gerät)</td><td>Bis Sie sie löschen</td></tr>
</table>
<h2>Analyse (mit Ihrer Einwilligung)</h2>
<table class="ltable"><tr><th>Name</th><th>Anbieter</th><th>Zweck</th><th>Dauer</th></tr>
<tr><td>_ga, _ga_*</td><td>Google Analytics</td><td>Besucherstatistiken; IP-Adressen werden anonymisiert</td><td>2 Jahre</td></tr>
</table>
<h2>Marketing (mit Ihrer Einwilligung)</h2>
<table class="ltable"><tr><th>Name</th><th>Anbieter</th><th>Zweck</th><th>Dauer</th></tr>
<tr><td>_fbp, fr</td><td>Meta (Facebook / Instagram)</td><td>Messung der Anzeigenleistung und Anzeige relevanter Werbung</td><td>3 Monate</td></tr>
<tr><td>__gads, __gpi, IDE</td><td>Google AdSense (wenn Google-Anzeigen auf der Website geschaltet werden)</td><td>Anzeigenauslieferung, Begrenzung der Anzeigenhäufigkeit und Anzeigenmessung</td><td>bis zu 13 Monate</td></tr>
</table>
<p><b>Google-Anzeigen:</b> Auf dieser Website können Google-AdSense-Anzeigen geschaltet werden. Drittanbieter, einschließlich Google, verwenden Cookies, um Anzeigen auf Grundlage Ihrer früheren Besuche dieser oder anderer Websites auszuliefern. Durch die Verwendung von Werbe-Cookies können Google und seine Partner Ihnen Anzeigen auf Grundlage Ihrer Besuche dieser und/oder anderer Websites im Internet anzeigen. Sie können personalisierte Werbung in den <a href="https://adssettings.google.com" target="_blank" rel="noopener">Google-Anzeigeneinstellungen</a> deaktivieren und Cookies von Drittanbietern unter <a href="https://www.aboutads.info/choices" target="_blank" rel="noopener">www.aboutads.info</a> ablehnen. Diese Cookies werden nur geladen, wenn Sie in den Cookie-Einstellungen unserer Website „Marketing und Werbung“ zulassen. Wie Google Daten verwendet: <a href="https://policies.google.com/technologies/partner-sites" target="_blank" rel="noopener">policies.google.com/technologies/partner-sites</a>.</p>
<h2>Inhalte Dritter</h2>
<p>Enthält ein Inserat ein Video (YouTube im erweiterten Datenschutzmodus, Vimeo) oder einen virtuellen Rundgang (Matterport, Kuula usw.), kann der Anbieter beim Abspielen des Inhalts eigene Cookies setzen. Karten werden mit OpenStreetMap angezeigt und setzen keine Cookies.</p>
<h2>Cookies in Ihrem Browser verwalten</h2>
<p>Sie können Cookies in Ihren Browsereinstellungen löschen oder blockieren. Wenn Sie notwendige Cookies blockieren, funktionieren Funktionen wie Anmeldung und Favoriten möglicherweise nicht. Weitere Informationen: <a href="{privacy_url}">Datenschutz &amp; personenbezogene Daten</a>.</p>
H],

    'terms' => ['title' => 'Nutzungs- und Mitgliedschaftsbedingungen', 'html' => <<<'H'
<p class="sub">Zuletzt aktualisiert: {date}</p>
<p>Diese Bedingungen regeln die Nutzung der {brand}-Plattform unter <b>{site}</b> durch Besucher und Mitglieder. Mit der Nutzung der Website oder der Registrierung akzeptieren Sie diese Bedingungen. Diensteanbieter: {company}, {address}.</p>

<h2>1. Art der Plattform</h2>
<p>{brand} ist eine <b>Inseratsplattform</b>. Inserate werden von Mitgliedern veröffentlicht (Immobilienbüros, Bauträger, Makler und Eigentümer). {brand} ist weder Eigentümer, Verkäufer, Vermieter noch Vermittler der inserierten Immobilien, ist nicht Partei von Verkäufen, Vermietungen oder Zahlungen zwischen Nutzern und kann dafür nicht haftbar gemacht werden. Preisindex, Gebietsvergleiche und Wechselkurse dienen nur der Information und stellen keine Anlageberatung dar.</p>

<h2>2. Mitgliedschaft</h2>
<ul>
<li>Sie müssen mindestens 18 Jahre alt sein und korrekte, aktuelle Angaben machen. Firmenkonten müssen von einer zur Vertretung des Unternehmens berechtigten Person eröffnet werden.</li>
<li>Konten von Büros und Bauträgern können nach Freigabe genutzt werden; Inserate von selbstständigen Maklern und Eigentümern können vor der Veröffentlichung geprüft werden.</li>
<li>Sie sind für die Sicherheit Ihres Kontos, Ihres Passworts und Ihrer API-Schlüssel verantwortlich. Melden Sie jede unbefugte Nutzung unverzüglich.</li>
<li>Bürokonten können registrierte Makler zu ihrem Team hinzufügen. Das Büro entscheidet, ob es sein Paket mit Teammitgliedern teilt, und legt Nutzungsgrenzen fest. Teammitglieder sind für ihre eigenen Inserate verantwortlich; das Büro überwacht zudem die Richtigkeit der Inserate seines Teams.</li>
<li><b>Portfolio des Büros:</b> Inserate, die ein Makler während seiner Zugehörigkeit zum Team eines Büros erstellt, gehören zum Portfolio dieses Büros. Verlässt der Makler das Team, wird er entfernt oder wechselt er zu einem anderen Büro, werden diese Inserate in den Entwurf verschoben, offline genommen und gesperrt; der Makler kann sie nicht bearbeiten, veröffentlichen oder löschen. Auf Wunsch des Büros überträgt {brand} sie an den vom Büro benannten Nutzer (das Bürokonto oder einen Makler seines Teams) oder hebt, falls das Büro sie nicht möchte, die Sperre auf und belässt sie beim Makler. Inserate, die der Makler vor dem Beitritt zum Büro erstellt hat, sind nicht betroffen.</li>
</ul>

<h2>3. Regeln für Inserate</h2>
<ul>
<li>Ein Inserat muss sich auf eine <b>reale und derzeit verfügbare</b> Immobilie beziehen. Verkaufte oder vermietete Immobilien müssen innerhalb von 3 Tagen als „verkauft“ markiert oder entfernt werden.</li>
<li>Preis, Fläche, Zimmer, Lage und bei Verkäufen die <b>Art des Grundbuchtitels</b> müssen korrekt sein. Irreführende Preise (z. B. „£1“) oder Lageangaben sind verboten.</li>
<li>Fotos, Videos und Texte müssen dem Inserenten gehören oder mit Erlaubnis verwendet werden. Das Kopieren fremder Fotos oder Inserate ist verboten; Duplikate werden automatisch erkannt.</li>
<li>KI-generierte Bilder dürfen nicht als echte Fotos der Immobilie dargestellt werden.</li>
<li>Nur ein Inserat pro Immobilie. Inserate dürfen nichts anderes als die Immobilie bewerben.</li>
<li>Rechtswidrige, diskriminierende oder verleumderische Inhalte, die unbefugte Weitergabe personenbezogener Daten und die Verletzung von Rechten Dritter sind verboten.</li>
<li>Der Inserent ist allein dafür verantwortlich, dass das Inserat dem geltenden Recht entspricht (einschließlich Vorschriften zu Immobilien, Bebauung, Grundbuch und Eigentumserwerb durch Ausländer).</li>
</ul>

<h2>4. Moderation</h2>
<p>{brand} kann mit oder ohne Vorankündigung Änderungen an Inseraten verlangen, die nach seiner Auffassung gegen diese Bedingungen verstoßen, diese entfernen oder ablehnen und Konten, die wiederholt dagegen verstoßen, sperren oder schließen. Besucher können fehlerhafte Inserate auf der Inseratsseite melden.</p>

<h2>5. Inhaltslizenz</h2>
<p>Das Mitglied räumt {brand} eine kostenlose, nicht ausschließliche Lizenz ein, die hochgeladenen Inhalte (Text, Fotos, 360°-Fotos, Videos, Logo) auf der Plattform, ihren TR/EN/RU/DE/AR-Versionen, in Suchmaschinen, auf den Social-Media-Konten der Website und in Werbemaßnahmen anzuzeigen, in der Größe anzupassen, zu übersetzen und zu veröffentlichen. Die Lizenz endet mit der Löschung der Inhalte; das Entfernen früherer Beiträge kann eine angemessene Zeit in Anspruch nehmen.</p>

<h2>6. Kostenpflichtige Leistungen</h2>
<p>Für die Veröffentlichung von Inseraten ist ein kostenpflichtiges Paket erforderlich: Einzelinserat (für Eigentümer), Basic, Standard oder Premium (die Übertragung auf andere Portale und das Teilen in sozialen Medien sind in Premium enthalten). Die ersten 100 Immobilienmakler (Gründungsmitglieder) sowie die ersten 100 Maklerbüros und Bauträger nutzen Premium 12 Monate kostenlos. Endet ein Standard-, Premium- oder kostenloses 12-Monats-Paket, bleiben die damit veröffentlichten Inserate online; nur das Hinzufügen neuer Inserate und die Paketfunktionen enden. Endet die Laufzeit eines Einzelinserats, wird das Inserat offline genommen, aber nicht gelöscht. Schaufensterleistungen werden separat verkauft; die Bedingungen für Kauf, Zahlung und Erstattung sind in den <a href="{sales_url}">Paketverkaufs- und Erstattungsbedingungen</a> festgelegt. Übertragungen auf andere Portale erfolgen mit dem eigenen Konto und Browser des Mitglieds; die Einhaltung der Regeln dieser Websites liegt in der Verantwortung des Mitglieds.</p>

<h2>7. Verbotene Nutzung</h2>
<p>Automatisierte Datenerfassung (Scraping), die Wiederveröffentlichung von Inseraten ohne Erlaubnis, Versuche, Sicherheitsmaßnahmen zu umgehen, gefälschte Konten, Spam oder Massennachrichten sowie die Nutzung der Kontaktformulare für Werbung sind verboten.</p>

<h2>8. Haftungsbeschränkung</h2>
<p>Die Website wird „wie besehen“ bereitgestellt; ein unterbrechungs- oder fehlerfreier Betrieb wird nicht garantiert. Soweit gesetzlich zulässig, haftet {brand} nicht für die Richtigkeit von Inseraten, für Verhandlungen und Geschäfte zwischen Nutzern oder für Schäden durch Ausfälle oder Regeln von Diensten Dritter (Telegram, Meta, Banken, andere Portale). Käufern wird empfohlen, Grundbuchtitel und Unterlagen vor dem Kauf von einem unabhängigen Anwalt prüfen zu lassen.</p>

<h2>9. Geistiges Eigentum</h2>
<p>Design, Software, Logo und die Marke {brand} gehören {company} und dürfen nicht ohne Erlaubnis verwendet werden.</p>

<h2>10. Schließung Ihres Kontos</h2>
<p>Sie können Ihr Konto jederzeit schließen, indem Sie an {email} schreiben. Erstattungen für bezahlte Pakete richten sich nach den <a href="{sales_url}">Paketverkaufs- und Erstattungsbedingungen</a>.</p>

<h2>11. Anwendbares Recht</h2>
<p>Diese Bedingungen unterliegen dem Recht der TRNZ; zuständig sind die Gerichte der TRNZ. Gesetzliche Rechte von Nutzern, die als Verbraucher handeln, bleiben unberührt.</p>

<h2>12. Änderungen</h2>
<p>Wir können diese Bedingungen aktualisieren. Wesentliche Änderungen werden mindestens 7 Tage vor ihrem Inkrafttreten auf der Website und per E-Mail bekannt gegeben.</p>
H],

    'sales' => ['title' => 'Paketverkaufs-, Zahlungs- und Erstattungsbedingungen', 'html' => <<<'H'
<p class="sub">Zuletzt aktualisiert: {date}</p>
<p>Diese Bedingungen regeln den Verkauf von Inseratspaketen, Schaufensterpaketen und Fotografieleistungen, die von Mitgliedern von {brand} erworben werden. Verkäufer: {company}, {address} · {email}{taxno_line}</p>

<h2>1. Pakete</h2>
<ul>
<li><b>Einzelinserat:</b> ein Inserat, veröffentlicht für 180 Tage (6 Monate), mit automatischer Übersetzung in fünf Sprachen und Inseratserstellung über Telegram.</li>
<li><b>Kostenlose Mietinserate (Eigentümer):</b> Private Eigentümer mit einem Konto als „Eigentümer“ können ohne Paket bis zu 2 Miet- oder Ferienmietinserate gleichzeitig veröffentlichen. Jedes kostenlose Inserat bleibt 180 Tage online; danach wird es deaktiviert (nicht gelöscht) und kann erneut veröffentlicht werden. Ein Verkaufsinserat oder ein gleichzeitig drittes Mietinserat erfordert ein Paket. Wird ein kostenloses Inserat auf „Verkauf“ umgestellt, entfällt die Kostenfreiheit. AdaCasa kann dieses Angebot für neue Inserate beenden; bereits veröffentlichte kostenlose Inserate laufen bis zum Ende ihrer Frist.</li>
<li><b>Basic (monatlich oder jährlich):</b> während der Laufzeit bis zu 10 Inserate gleichzeitig online (ein verkauftes, vermietetes oder entferntes Inserat macht einen Platz frei); Übersetzung in fünf Sprachen, Inserate per Telegram als Text oder Sprachnachricht, Vitrinen-Seite, Maklerverbund, Inseratsstatistik. Das Einzelinserat-Paket wird nur an Eigentümer verkauft; Makler buchen Basic, Standard oder Premium.</li>
<li><b>Standard (monatlich oder jährlich):</b> unbegrenzte Inserate für den Zeitraum; Übersetzung in fünf Sprachen, Text- und Sprachinserate über Telegram, Schaufensterseite und Inserats-Widget, XML-Import, Immobiliengesuche, Kundenverwaltung, Statistiken und Monatsbericht, Abzeichen „Verifiziertes Inserat“, virtuelles Einrichten, 360°-Rundgänge, Büroteam.</li>
<li><b>Premium (monatlich oder jährlich):</b> alle Leistungen von Standard, zusätzlich die Übertragung auf andere Inseratsportale aus dem eigenen Browser des Mitglieds (Chrome-Erweiterung), automatische Veröffentlichung auf Facebook und Instagram sowie 10 % Rabatt auf Fotografieleistungen.</li>
<li><b>Schaufensterpakete:</b> Hervorhebung, Startseiten-Schaufenster, Kategorie-Schaufenster, Kennzeichnung „Dringend“ (jeweils für die im Paket angegebene Anzahl von Tagen) und Hochschieben nach oben. Schaufenster gelten für Inserate von Mitgliedern mit einem gültigen Inseratspaket.</li>
<li><b>Gründungsmitgliedschaft und Startangebot für Firmen:</b> Die ersten 100 Mitglieder, die sich als Immobilienmakler registrieren, werden Gründungsmitglieder und erhalten das Abzeichen „Gründungsmitglied“; sie und die ersten 100 Firmen, die sich als Maklerbüro oder Bauträger registrieren, erhalten Premium 12 Monate kostenlos. Firmen erhalten kein Gründungsabzeichen; das Abzeichen „Verifiziert“ wird nach einer Dokumentenprüfung vergeben. Es ist kein Vertrag und keine Karte erforderlich; wir benachrichtigen Sie 30 Tage vor dem Ende, und wenn Sie nicht fortfahren, bleiben Ihre Inserate online; nur das Hinzufügen neuer Inserate und die Paketfunktionen entfallen.</li>
<li><b>Projektpakete (für Bauträger und Büros, ein Projekt pro Paket):</b> Projekt Standard (monatlich oder jährlich): eine Projektseite in fünf Sprachen, Tabelle des Einheitenbestands, Zahlungsplan und Ratenrechner, Baufortschrittsprotokoll, Grundrisse, Broschüre, Video und Karte. Projekt Premium (monatlich oder jährlich): zusätzlich eine hervorgehobene Platzierung auf der Startseite und oben in der Projektliste, Beiträge zum Projektstart und monatliche Fortschrittsbeiträge auf Facebook und Instagram sowie ein Monatsbericht. Während der Startphase sind die ersten 10 Projekte auf der Website sowie das erste Projekt der ersten 100 Firmen und jedes Gründungsmaklers 3 Monate kostenlos (ein Projekt pro Mitglied). Wenn ein Projektpaket endet, wird das Projekt offline genommen, aber nicht gelöscht. Das Mitglied, das ein Projekt veröffentlicht, ist für die Richtigkeit der Angaben verantwortlich (Genehmigungen, Preise, Übergabetermin, Verfügbarkeit).</li>
</ul>
<p>Paketinhalt, Laufzeit und Preis werden im Kaufbildschirm angezeigt. Die Preise verstehen sich in Pfund Sterling (GBP) und enthalten, sofern nicht anders angegeben, Steuern. Preisänderungen betreffen bereits gekaufte Pakete nicht.</p>

<h2>2. Bestellung und Zahlung</h2>
<ul>
<li><b>Banküberweisung:</b> Zahlen Sie unter Angabe des Bestellcodes auf das nach der Bestellung angezeigte Konto und laden Sie den Beleg unter Mein Konto → Mein Paket hoch. Das Paket wird nach Bestätigung der Zahlung aktiviert (in der Regel innerhalb von 1 Werktag).</li>
<li><b>Karte:</b> Die Zahlung erfolgt auf der 3D-Secure-Seite der Bank; das Paket wird nach der Genehmigung automatisch aktiviert. Kartendaten werden von {brand} niemals eingesehen oder gespeichert.</li>
<li>Die Paketlaufzeit beginnt mit der Aktivierung. Wird dasselbe Paket vor seinem Ende erneut gekauft, wird der neue Zeitraum an das Ende des laufenden angehängt. 3 Tage vor Ablauf wird eine Erinnerung per E-Mail und Telegram gesendet. Pakete verlängern sich nicht automatisch, und es wird keine Karte automatisch belastet.</li>
</ul>

<h2>3. Nutzung und Ablauf</h2>
<ul>
<li>Für die Veröffentlichung eines Inserats (oder dessen Einreichung zur Prüfung) ist ein gültiges Inseratspaket erforderlich; das Speichern von Entwürfen ist kostenlos.</li>
<li>Ein Einzelinserat-Paket wird für ein Inserat verwendet und kann nicht auf ein anderes Inserat übertragen werden, auch wenn dieses Inserat offline genommen wird.</li>
<li>Wenn ein Standard-, Premium- oder kostenloses 12-Monats-Paket (Gründungsmitglied oder Startangebot für Firmen) endet, bleiben die damit veröffentlichten Inserate online; endet ein Basic-Paket, bleiben die Inserate noch 180 Tage online und werden danach offline genommen, aber nicht gelöscht. In beiden Fällen nur das Hinzufügen neuer Inserate und die Paketfunktionen (Übertragung auf andere Portale, Teilen in sozialen Medien usw.) entfallen. Inserate werden nicht offline genommen, es sei denn, das Mitglied entfernt sie oder beantwortet eine Inseratsbestätigung nicht. Wenn ein Einzelinserat-Paket endet, wird das Inserat offline genommen, aber nicht gelöscht; beim Kauf eines neuen Pakets wird es automatisch erneut veröffentlicht.</li>
<li>Nicht genutzte Schaufensterguthaben verfallen am Ende der Paketlaufzeit und werden nicht übertragen. Ein einmal angewendetes Schaufenster kann nicht auf ein anderes Inserat übertragen werden.</li>
<li>Büropakete können von Teammitgliedern im Rahmen der vom Büro festgelegten Berechtigungen und Grenzen genutzt werden.</li>
</ul>

<h2>4. Fotografieleistungen</h2>
<ul>
<li>Die Preise für Foto-, Drohnen-, Video-, 360°-Rundgang- und Grundrissleistungen sind „Ab“-Preise; der Endpreis hängt von Größe und Lage der Immobilie ab, wird nach der Anfrage schriftlich bestätigt, und ohne Zustimmung des Mitglieds wird keine Arbeit begonnen.</li>
<li>Drohnenaufnahmen werden nur durchgeführt, wo das Fliegen gesetzlich erlaubt ist und das Wetter es zulässt; eine Aufnahme, die aus diesen Gründen nicht stattfinden kann, wird kostenlos verschoben.</li>
<li>Gelieferte Fotos und Videos dürfen zeitlich unbegrenzt in den Inseraten und der eigenen Werbung des Mitglieds verwendet werden.</li>
</ul>

<h2>5. Stornierung und Erstattung</h2>
<ul>
<li>Pakete sind digitale Dienstleistungen, deren Erbringung mit der Aktivierung beginnt. Ein <b>vollständig ungenutztes</b> Paket können Sie innerhalb von <b>14 Tagen</b> nach der Aktivierung durch eine Nachricht an {email} stornieren; die Zahlung wird innerhalb von 14 Tagen auf demselben Weg erstattet.</li>
<li>Sobald ein Paket genutzt wurde (mindestens ein Inserat veröffentlicht oder ein Schaufenster angewendet), erfolgt keine Erstattung; konnte die Leistung jedoch aus von uns zu vertretenden Gründen nicht erbracht werden, wird der ungenutzte Teil anteilig erstattet oder die Laufzeit verlängert.</li>
<li>Bei Unterbrechungen durch Änderungen der Regeln, des Zugangs oder der Technik von Websites und Diensten Dritter (andere Inseratsportale, Meta/Facebook/Instagram, Telegram) wird die Laufzeit verlängert; dies allein begründet keinen Erstattungsanspruch.</li>
<li>Fotografieleistungen, die bis 24 Stunden vor der Aufnahme storniert werden, sind kostenlos; durchgeführte Aufnahmen werden nicht erstattet.</li>
<li>Für die Restlaufzeit von Konten, die wegen Regelverstößen gesperrt oder geschlossen wurden, erfolgt keine Erstattung.</li>
</ul>

<h2>6. Rechnungen</h2>
<p>Für jede bezahlte Bestellung wird auf Anfrage eine Rechnung ausgestellt; senden Sie Ihre Rechnungsangaben an {email}.</p>

<h2>7. Beschwerden und Streitigkeiten</h2>
<p>Senden Sie Beschwerden an {email}. Es gilt das Recht der TRNZ; zuständig sind die Gerichte der TRNZ. Gesetzliche Rechte von Verbrauchern bleiben unberührt.</p>
H],
];
