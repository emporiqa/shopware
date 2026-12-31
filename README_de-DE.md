# Emporiqa: KI-Chatbot und Helpdesk für Shopware 6

*[English version](README.md)*

[Emporiqa](https://emporiqa.com) ist der KI-Shop-Assistent und Helpdesk für Ihren Shopware-Shop. Er beantwortet Kundenfragen anhand Ihres eigenen Katalogs, in Ihrem Shop, per E-Mail und auf WhatsApp, Messenger, Instagram und Telegram, und Ihr Team springt bei Bedarf ein.

Vor dem Kauf beschreiben Kunden, was sie brauchen, oder laden ein Foto hoch, und der Chat findet passende Produkte aus Ihrem Katalog mit aktuellem Preis und Bestand, vergleicht sie und legt sie in den Warenkorb. Nach dem Kauf beantwortet er Fragen anhand Ihrer CMS-Seiten und sagt Kunden, wo ihre Bestellung ist. Angemeldete Kunden sehen ihre eigenen Preise, so wie Ihr Shop sie berechnet, und werden mit dem Namen begrüßt. Der Chat antwortet in 65 Sprachen. Außerdem entwirft Emporiqa Antworten auf die Kunden-E-Mails Ihres Shops, die Ihr Team prüft und sendet. Jeder Chat, jede Kunden-E-Mail und jede Nachricht aus Messaging-Apps liegt in einem Dashboard, in dem alle sehen, wer welchen Kunden betreut, und jedes Teammitglied kann einen Chat übernehmen und an die KI zurückgeben. Dieses Plugin synchronisiert Ihren Produktkatalog und Ihre CMS-Seiten mit Emporiqa, bindet das Chat-Widget in Ihre Storefront ein und stellt Endpunkte für Warenkorb-Aktionen im Chat und für die Bestellverfolgung bereit.

**Funktioniert es mit Shopware AI (AI Copilot)?** Ja, als Ergänzung. Shopware AI hilft Ihnen vor allem in der Administration, etwa beim Schreiben und Übersetzen von Texten. Emporiqa ist der Chat, mit dem Ihre Kunden vor und nach dem Kauf sprechen. Sie hinterlegen keinen eigenen Schlüssel eines KI-Anbieters: Emporiqa stellt die KI bereit, und die Modellkosten sind im Preis pro Gespräch enthalten.

[![Der Emporiqa-Chat im Demo-Shop. Auf die Frage „Welcher Kopfhörer ist für Langstreckenflüge besser, der Sony WH-1000XM5 oder der Sennheiser Momentum 4?“ empfiehlt er den Sennheiser Momentum 4 mit bis zu 60 Stunden Akkulaufzeit mit ANC, bietet an, ihn in den Warenkorb zu legen, und zeigt einen Produktvergleich beider Kopfhörer mit Foto, Preis, Marke und Akku, darunter ein Eingabefeld mit Foto- und Sprach-Button](docs/images/lead-answer-de.webp)](https://demo.emporiqa.com)

- **Integration im Überblick**: [emporiqa.com/de/integrations/shopware/](https://emporiqa.com/de/integrations/shopware/)
- **Vollständige Dokumentation**: [emporiqa.com/de/docs/shopware/](https://emporiqa.com/de/docs/shopware/) (Referenz des Webhook-Formats, Referenz zu CLI und Admin-API, Beispiele zu Events, Fehlersuche)
- **Funktionen**: [emporiqa.com/de/features/](https://emporiqa.com/de/features/) · **FAQ**: [emporiqa.com/de/faq/](https://emporiqa.com/de/faq/) · **Preise**: [emporiqa.com/de/pricing/](https://emporiqa.com/de/pricing/?utm_source=shopware&utm_medium=readme)
- **Live-Demo**: [demo.emporiqa.com](https://demo.emporiqa.com) und die [Produkttour mit Kapiteln](https://emporiqa.com/de/tour/?utm_source=shopware&utm_medium=readme). Diese Demo verkauft Elektronik; in Ihrem Shop antwortet der Chat aus Ihrem eigenen Katalog, eine Kosmetikkundin fragt dort etwa nach „einer parfümfreien Feuchtigkeitscreme für empfindliche Haut unter 30 €“.
- **Den Chat auf Ihren Seiten einbinden**: Fügen Sie einen Fragen-Link, einen Chat-Link oder eine Chat-Seite aus dem Tab „Einstellungen“ in Ihre Erlebniswelten ein (siehe [Konfiguration](#konfiguration)).
- **Einrichten und steuern mit Claude oder ChatGPT**: Verbinden Sie Claude, ChatGPT (als benutzerdefinierten Connector) oder eine andere App, die MCP-Connectors unterstützt, mit Emporiqa: Der Assistent legt dann Ihren Shop an, richtet den Chat ein und führt Sie durch die Installation. Danach sagt er Ihnen, wie es um jeden Ihrer Shops steht, wer auf Ihr Team wartet und was Kunden per E-Mail geschrieben haben, und ändert Ihre Einstellungen; ist der Chat live, ändert sich nichts ohne Ihre Bestätigung ([Claude- und ChatGPT-Connector](https://emporiqa.com/de/claude-chatgpt-connector/), [So verbinden Sie ihn](https://emporiqa.com/docs/ai-assistants/)). Das Plugin installieren und auf „Live schalten“ klicken Sie selbst.

## Voraussetzungen

- Shopware 6.6 oder 6.7. Selbst gehostetes Shopware 6 (inkl. PaaS), nicht Shopware Cloud. Nicht im Shopware Store: Installation über GitHub oder Composer.
- PHP 8.2+
- Ein [Emporiqa-Konto](https://emporiqa.com/platform/create-store/), ein kostenpflichtiger Dienst (siehe [Preise](#preise)). Jeder Shop startet mit 25 US-Dollar Startguthaben, und für die Anmeldung ist keine Karte nötig

## Installation

### Über die Erweiterungsverwaltung

1. Laden Sie die neueste Datei `EmporiqaIntegration-x.y.z.zip` von der Seite [Releases](https://github.com/emporiqa/shopware/releases) herunter.
2. Gehen Sie in der Shopware-Administration zu **Erweiterungen > Meine Erweiterungen > Erweiterung hochladen** und laden Sie die ZIP-Datei hoch.
3. Installieren und aktivieren Sie die Erweiterung.

### Über Composer (selbst gehostet)

```bash
composer require emporiqa/shopware-plugin
bin/console plugin:refresh
bin/console plugin:install --activate EmporiqaIntegration
bin/console cache:clear
```

### Verbinden und synchronisieren

Nach der Installation über einen der beiden Wege:

1. Öffnen Sie die Emporiqa-Erweiterung und klicken Sie auf **Mit Emporiqa verbinden**. Es öffnet sich ein neuer Tab auf emporiqa.com. Legen Sie ein Konto an (keine Karte erforderlich, 25 US-Dollar Startguthaben) oder melden Sie sich an, falls Sie bereits eines haben, und wählen Sie dann den Shop aus, den Sie verbinden möchten (oder legen Sie einen neuen an). Wenn Sie zurückkehren, ist das Plugin verbunden.
2. Klicken Sie im Tab **Synchronisierung** auf **Alles synchronisieren**. Produkte und Seiten werden übertragen.
3. Sobald die Synchronisierung abgeschlossen ist, testen Sie den Chat im [Emporiqa-Dashboard](https://emporiqa.com/platform/) und klicken Sie auf **Live schalten**. Neue Shops starten mit ausgeschaltetem Chat: Bis dahin sehen Ihre Kunden in Ihrer Storefront nichts.

**Läuft Ihr Shop über HTTP, oder möchten Sie die Zugangsdaten selbst eintragen?** Tragen Sie in den Verbindungseinstellungen eine **Shop-ID** und ein **Webhook-Geheimnis** ein. Diese finden Sie in Ihrem Emporiqa-Dashboard unter **Einstellungen → Integration**; dort heißen sie **Store ID** und **Connection Secret**. Das Dashboard gibt es auf Deutsch, Englisch und Französisch; jeder wählt seine Sprache im Menü. Beide Wege verbinden das Plugin mit Emporiqa.

**Bestellstatus.** Sobald Emporiqa Ihrem Shop fertige Regeln anbietet (nach dem Verbinden oder einem Verbindungstest), zeigt der Tab „Einstellungen“ die Karte **Fertige Regeln** mit der **Adresse für den Bestellstatus**. Klicken Sie neben „Bestellstatus“ auf **In Emporiqa öffnen** und dann in Emporiqa auf **Ausprobieren**, um die Regel zu testen, und auf **Live schalten**, um sie einzuschalten. Sie müssen nichts kopieren: Emporiqa trägt die Adresse Ihres Shops beim Verbinden mit einem Klick selbst ein. Falls Emporiqa doch einmal danach fragt, verwenden Sie die Adresse auf der Karte (mit Kopieren-Schaltfläche). Die Regel beantwortet „Wo ist meine Bestellung?“ aus Ihren Shopware-Bestellungen: Ein angemeldeter Kunde nennt nur die Bestellnummer, ein Gast zusätzlich die E-Mail-Adresse der Bestellung. Ist nachgewiesen, dass die Bestellung ihm gehört, nennt der Chat Status, Datum, Sendungsverfolgung, Lieferzeit, Artikel und Gesamtbetrag und auf Nachfrage Zahlungs-, Liefer- und Rechnungsdaten. Die übrigen fertigen Regeln in Emporiqa (**Einstellungen > Regeln**) leiten Rücksendungen, Stornierungen, Bestelländerungen, Angebotsanfragen und Rechnungsanfragen per E-Mail an Ihr Team weiter.

**Kundeninfo.** Für einen angemeldeten Kunden beantwortet das Plugin außerdem den signierten Kundeninfo-Aufruf von Emporiqa: Name und E-Mail-Adresse seines Kundenkontos und seine 10 neuesten Bestellungen (Nummer, Datum, Status und Gesamtbetrag), damit der Chat „Wo ist meine Bestellung?“ mit der neuesten Bestellung beantwortet, wenn der Kunde keine Nummer nennt, und seine E-Mail-Adresse in Ihren Regeln einträgt. Enthalten sind nur die eigenen Bestellungen des Kontos in den Verkaufskanälen, die mit Ihrem Emporiqa-Shop synchronisiert werden; eine Gastbestellung mit derselben E-Mail-Adresse gehört nicht dazu. Einzurichten ist nichts.

**Bestellungen per E-Mail-Adresse, für Ihr Team.** Das Plugin beantwortet außerdem den signierten Aufruf „Bestellungen per E-Mail-Adresse“ von Emporiqa, der nur für Ihr Team im Emporiqa-Dashboard gedacht ist, nie für Kunden: die 10 neuesten Bestellungen der letzten zwei Jahre, die mit einer E-Mail-Adresse aufgegeben wurden (Nummer, Datum, Status und Gesamtbetrag), damit Ihr Team die Bestellungen eines Kunden neben seiner E-Mail sieht, ohne nach einer Nummer zu fragen. Aufgeführt werden genau die Bestellungen, die die Regel „Bestellstatus“ mit dieser E-Mail-Adresse finden würde: Die E-Mail-Adresse der Bestellung muss genau übereinstimmen (Groß- und Kleinschreibung ausgenommen), Gast- und Kontobestellungen gleichermaßen, nur in den Verkaufskanälen, die mit Ihrem Emporiqa-Shop synchronisiert werden. Namen, Adressen oder die E-Mail-Adresse selbst werden nicht gesendet. Einzurichten ist nichts.

Die ältere Bestellverfolgung funktioniert für Shops, die sie nutzen, weiter wie bisher; bei einer Neuinstallation ist sie ausgeschaltet, da die Regel „Bestellstatus“ sie ersetzt. Wo fertige Regeln angeboten werden, steht sie unter **Erweitert** als *Alte Bestellverfolgung (veraltet)*: Sobald „Bestellstatus“ eingeschaltet ist, entfernen Sie ihre Adresse in Ihrem Emporiqa-Dashboard (**Einstellungen > Integration > Für Ihren Entwickler > URL der API für die Bestellverfolgung**) und schalten Sie sie dann aus.

**Kunden-E-Mails.** Verbinden Sie im Emporiqa-Dashboard das Postfach Ihres Shops (Gmail, Google Workspace, Microsoft 365, Outlook.com, IONOS, Strato, OVHcloud oder jedes IMAP-Postfach), und Emporiqa entwirft jede Antwort auf Basis Ihres Katalogs und Ihrer Seiten, in der Sprache des Kunden. Bestelldetails in den Entwürfen sowie automatische Antworten funktionieren mit Gmail, Google Workspace und Microsoft (Outlook.com und Microsoft 365). Automatische Antworten bleiben aus, bis Sie sie einschalten. Sie gelten für Themen, zu denen Ihr Team den Entwurf schon oft unverändert gesendet hat, und für keine anderen, und jede wartet 10 Minuten, damit jeder sie stoppen kann. Jede andere Antwort ist ein Entwurf, den Ihr Team prüft und von Ihrer eigenen Adresse aus sendet. Emporiqa erstattet, storniert oder ändert niemals eine Bestellung. In Shopware ist nichts einzurichten. Mehr unter [emporiqa.com/de/customer-emails/](https://emporiqa.com/de/customer-emails/).

**WhatsApp, Telegram, Messenger und Instagram.** Verbinden Sie im Emporiqa-Dashboard die eigene WhatsApp-Business-Nummer Ihres Shops (über die Anmeldung bei Meta, ohne separaten WhatsApp-Anbieter), Ihren Telegram-Bot sowie Ihre Facebook-Seite mit dem verknüpften Instagram-Profi-Konto. Derselbe KI-Shop-Assistent antwortet Ihren Kunden dort aus Ihrem Katalog und Ihren Seiten, mit Produktkarten und Antwort-Schaltflächen, und Ihr Team kann jedes dieser Gespräche im selben Dashboard übernehmen. Im Plugin müssen Sie dafür nichts einrichten ([WhatsApp](https://emporiqa.com/de/whatsapp-chatbot/), [alle Messaging-Apps](https://emporiqa.com/de/messaging-apps/)).

**Helpdesk für Ihr Team.** Jeder Chat, jede Kunden-E-Mail und jede Nachricht aus WhatsApp, Messenger, Instagram und Telegram liegt in Ihrem Emporiqa-Dashboard, mit beliebig vielen Teammitgliedern und ohne Gebühr pro Nutzer. Jedes Teammitglied kann einen Chat übernehmen, an eine Kollegin oder einen Kollegen weitergeben, gespeicherte Antworten nutzen und den Chat mit einer Notiz, die allein das Team sieht, an die KI zurückgeben. Jeder Chat, der Ihr Team braucht, bekommt ein Label mit dem Grund, etwa eine Rückerstattung, eine Beschwerde oder eine Frage, die der Chat nicht beantworten konnte. **Meine** zeigt die Chats, die Sie betreuen, und **Neue Nachricht** markiert die, in denen der Kunde zurückgeschrieben hat. **Tickets** zeigt in einer Liste alle Chats und Kunden-E-Mails, für die es einen Menschen braucht. Für Kunden-E-Mails können Sie ein Antwortziel festlegen, 1 bis 72 Stunden Ihrer Geschäftszeit; E-Mails, die länger warten, werden als überfällig markiert, und Kunden sehen dieses Antwortziel nicht. Nimmt niemand eine Live-Anfrage innerhalb weniger Minuten an (Sie legen fest, wie viele, oder schalten es aus), sagt der Chat dem Kunden Bescheid und antwortet selbst weiter, und die Anfrage bleibt offen, bis Ihr Team sich meldet. Benachrichtigungen kommen per E-Mail, Slack, Microsoft Teams, Discord oder Google Chat. In Shopware ist nichts einzurichten.

## Konfiguration

Alle Einstellungen werden auf der Konfigurationsseite des Plugins verwaltet (**Erweiterungen > Meine Erweiterungen > Emporiqa > ⋯ > Einstellungen**):

**Verbindungseinstellungen**

Empfohlen ist der Weg über **Mit Emporiqa verbinden** (One-Click-Handshake, Sie müssen nichts einfügen). Für Shops über HTTP oder für die manuelle Einrichtung tragen Sie die Werte von Hand ein:

| Einstellung | Beschreibung | Standard |
|-------------|--------------|----------|
| Shop-ID | Ihre Emporiqa-Shop-Kennung (wird von der One-Click-Verbindung automatisch eingetragen) | (leer) |
| Webhook-Geheimnis | Signaturschlüssel für HMAC-SHA256 (wird von der One-Click-Verbindung automatisch eingetragen) | (leer) |
| Bestellverfolgungs-URL | Schreibgeschützter Endpunkt der alten Bestellverfolgung (hier angezeigt, bis fertige Regeln angeboten werden) | automatisch erzeugt |

**Erweitert**

| Einstellung | Beschreibung | Standard |
|-------------|--------------|----------|
| Produkte synchronisieren | Echtzeit-Produktsynchronisierung aktivieren | An |
| Seiten synchronisieren | Echtzeit-Synchronisierung von CMS-Seiten aktivieren | An |
| Webhook-URL | Emporiqa-Webhook-Endpunkt (muss mit `https://` beginnen; jede andere Adresse wird ignoriert und der Standard verwendet) | `https://emporiqa.com/webhooks/sync/` |
| Stapelgröße | Produkte bzw. Seiten pro Webhook-Anfrage bei der Massensynchronisierung | 50 |

Der Tab **Synchronisierung** zeigt, wie viele Produkte und Seiten eine Synchronisierung sendet: Produkte, die in einem synchronisierten Verkaufskanal sichtbar sind, und Seiten, die dort erreichbar sind (eine Kategorieseite nur mit eigenem Text, die Startseite nur, wenn sie überhaupt Text hat).

**Headless-Verkaufskanäle** (Typ Headless/API) werden nicht synchronisiert: Shopware erzeugt für sie keine Produktadressen (SEO-URLs), daher hätte der Chat keine Produktlinks. Storefront-Verkaufskanäle werden wie gewohnt synchronisiert. Der Verbindungstest und der Tab „Synchronisierung“ nennen jeden aktiven Headless-Kanal, in dem Produkte sichtbar sind. Das Chat-Widget kommt mit dem Storefront-Theme; auf einem Frontend, das Shopware nicht ausliefert, binden Sie es mit dem [Einbettungscode](https://emporiqa.com/docs/widget-embedding/) ein.

Die Warenkorb-Aktionen im Chat sind immer aktiv. Die Identität eines angemeldeten Kunden erreicht den Chat nur über einen nicht zwischengespeicherten Endpunkt beim Öffnen des Chats, nie über die Seite oder die Widget-URL. Die alte Bestellverfolgung steht, wo fertige Regeln angeboten werden, mit einem Schalter unter „Erweitert“ (bei einer Neuinstallation ausgeschaltet; ein Update behält Ihre Einstellung).

**Den Chat auf Ihren Seiten einbinden** (Tab „Einstellungen“, sobald der Shop verbunden ist) bietet drei Code-Schnipsel zum Kopieren: einen Fragen-Link, einen Link, der den Chat öffnet, und eine Chat-Seite. Fügen Sie sie in ein HTML-Element der Erlebniswelten ein (Shopware 6.6.1 und neuer); in Textelementen und Produktbeschreibungen bleiben die Links erhalten. Das Plugin selbst fügt Ihrer Storefront nichts hinzu; siehe [Den Chat von Ihrer Seite öffnen](https://emporiqa.com/docs/widget-embedding/#open-from-page).

## KI-Hinweis

Die Standardbegrüßung sagt dem Käufer, dass er mit dem KI-Assistenten Ihres Shops spricht, und zwar in jeder Sprache, die der Chat beherrscht. Eine eigene Begrüßung ohne diesen Hinweis wird beim Speichern abgelehnt. Abschnitt 8.6 der [Emporiqa-Nutzungsbedingungen](https://emporiqa.com/de/terms-of-service/) wertet das Entfernen des Hinweises, auch per eigenem CSS oder eigenem Code, als Vertragsverletzung.

## Katalog synchron halten

Das Plugin überträgt Produkt-, Seiten- und Bestelländerungen über die Events der Shopware-Datenschicht (DAL) automatisch an Emporiqa, sobald sie eintreten. Reine Bestandsänderungen senden eine kompakte Aktualisierung, die nur die Verfügbarkeit enthält, statt das ganze Produkt neu aufzubauen, und Änderungen an Produktmedien oder Preisen stoßen die Übertragung des betroffenen Produkts eigenständig an.

Manche Änderungen betreffen den gesamten Katalog (Bearbeitung von Kategorien, Herstellern oder Währungen, eine neue Sprache, geänderte Aktionen). Eine synchrone Neusynchronisierung Produkt für Produkt aus diesen Events heraus würde die Admin-Anfrage blockieren. Das Plugin schreibt deshalb eine Warnung mit Handlungshinweis in das Shopware-Log (`var/log/`) und überlässt die Aktualisierung des Katalogs einem manuellen Durchlauf.

Ist Emporiqa nicht erreichbar oder antwortet mit einem Serverfehler, wird eine Änderung nach 1, 5 und 15 Minuten und danach stündlich erneut gesendet, insgesamt sechsmal (etwa 2 Stunden 20 Minuten), sodass bei einem kurzen Ausfall nichts verloren geht. Erreicht eine neuere Speicherung desselben Produkts oder derselben Seite Emporiqa zuerst, wird die ältere Fassung nicht darüber gesendet. Eine Änderung, die Emporiqa ablehnt (zum Beispiel nach einem geänderten Webhook-Geheimnis), wird nicht wiederholt; sie wird protokolliert und in Shopwares Warteschlange `failed` aufbewahrt, aus der `bin/console messenger:failed:retry` sie erneut sendet, sobald die Ursache behoben ist.

Zeitlich begrenzte Aktionen (erweiterte Preise einer Regel mit Zeitraum) erscheinen im Chat, wenn sie beginnen, und verschwinden, wenn sie enden: Eine geplante Aufgabe synchronisiert die betroffenen Produkte alle 15 Minuten neu. Ihr Shop muss dafür die geplanten Aufgaben von Shopware ausführen (`bin/console scheduled-task:run` oder den Admin-Worker). Preise aus Regeln nach Uhrzeit oder Wochentag werden nie übertragen; der Chat nennt den Preis, der außerhalb dieser Zeiten gilt.

Führen Sie im Tab **Synchronisierung** eine vollständige Synchronisierung aus, wenn:

- eine der Warnungen zu katalogweiten Änderungen im Shopware-Log steht
- Sie einen Verkaufskanal hinzufügen oder neu zuweisen (bestehende Produkte tragen die Daten des neuen Kanals erst dann, wenn sie aus anderem Anlass geändert werden)
- Sie Produkte per Massenimport anlegen oder Katalogdaten direkt in die Datenbank schreiben (solche Wege können die Standard-Events umgehen)
- Emporiqa länger als etwa zwei Stunden nicht erreichbar war oder Änderungen abgelehnt hat (Netzwerkausfall, geplante Wartung, abgelaufene Zugangsdaten)

Führen Sie zur Sicherheit einmal pro Woche eine vollständige Synchronisierung aus, um Abweichungen aufzufangen, die sich durch Fehler im Hintergrund angesammelt haben könnten.

## Felder der Produkt-Payload

Über die Felder der [Referenz zur Webhook-Payload](https://emporiqa.com/de/docs/shopware/) hinaus enthält die vollständige Payload eines Produkts und einer Variante diese Felder zu Merchandising und Preisgestaltung:

- `tier_prices`: Liste der Mengenstaffeln je Währung (`[{min_quantity, price}]`) aus den erweiterten Regelpreisen von Shopware. Das Feld erscheint an einem Preiseintrag nur dann, wenn für das Produkt oder die Variante Staffeln hinterlegt sind.
- `is_virtual`: Boolescher Wert; `true` für Download-Produkte ohne Versand (aus dem Download-Status von Shopware).
- `condition`: Enthalten, damit die Payloads über alle Plattformen hinweg gleich aufgebaut sind. Shopware kennt kein eigenes Feld für den Produktzustand, daher wird fest `null` gesendet.
- `available_for_order`: Enthalten, damit die Payloads über alle Plattformen hinweg gleich aufgebaut sind. Shopware kennt kein eigenes Kennzeichen für einen reinen Anzeige- oder Katalogmodus, daher wird fest `true` gesendet.

Diese Felder gehören zur vollständigen Payload von Produkt und Variante, nicht zum schlanken `product.availability`-Event, das nur die Identifikationsnummer, die SKU, den Verfügbarkeitsstatus je Kanal und die Lagermengen enthält.

## Aufbau des Plugins

```
EmporiqaIntegration/
├── src/
│   ├── EmporiqaIntegration.php          # Plugin-Lebenszyklus (Aufräumen bei Deinstallation: Konfiguration + Bestellmarkierungen)
│   ├── Command/                         # CLI: sync:products, sync:pages, sync:all, test-connection
│   ├── Controller/
│   │   ├── Admin/SyncController.php     # Admin-Endpunkte für Synchronisierung und Datenvorschau
│   │   ├── Admin/ConnectController.php  # Endpunkte der One-Click-Verbindung (PKCE)
│   │   ├── CartController.php           # Warenkorb-API für den Chat
│   │   ├── ActionController.php         # Fertige Regeln: Bestellstatus, Kundenpreise, Kundeninfo, Bestellungen per E-Mail-Adresse + Adressprüfung (beidseitig signiert)
│   │   ├── UserTokenController.php      # Nicht zwischengespeichertes Kunden-Token für den Chat
│   │   └── OrderTrackingController.php  # Alter HMAC-signierter Endpunkt der Bestellverfolgung (veraltet)
│   ├── Service/
│   │   ├── SyncService.php              # Steuerung der Massensynchronisierung + Kanalkontexte
│   │   ├── ProductFormatter.php         # Aufbereitung der Produkt- und Varianten-Payloads
│   │   ├── CmsPageFormatter.php         # Aufbereitung der Payloads für Landing- und Kategorieseiten
│   │   ├── ChannelResolver.php          # Zuordnung von Verkaufskanälen zu Emporiqa-Kanälen
│   │   ├── ConnectService.php           # Handshake der One-Click-Verbindung (PKCE)
│   │   ├── ConfigService.php            # Zugriff auf die Einstellungen
│   │   └── WebhookClient.php            # HTTP-Client für HMAC-SHA256-signierte Webhooks
│   ├── Subscriber/                      # Listener für DAL-Events in Echtzeit
│   ├── ScheduledTask/                   # Synchronisiert Produkte neu, wenn eine Aktion beginnt oder endet
│   ├── MessageQueue/                    # Asynchrone Handler für Webhooks und vollständige Synchronisierung
│   ├── Event/                           # Erweiterungs-Events (Payload- und Widget-Hooks)
│   └── Resources/
│       ├── app/administration/          # Admin-Oberfläche (Sync-Dashboard, Einstellungen, One-Click-Verbindung)
│       ├── app/storefront/              # Widget-Einbindung und Storefront-Plugins für den Warenkorb
│       └── config/                      # config.xml, Services, Snippets
├── composer.json
└── CHANGELOG.md
```

## Registrierte Subscriber

| Subscriber | Zweck |
|------------|-------|
| `StorefrontSubscriber` | Bindet das Chat-Widget in die Storefront ein (`StorefrontRenderEvent`) |
| `ProductSubscriber` | Synchronisiert Produkte beim Schreiben und Löschen, löscht variantengenau und synchronisiert bei Medien- oder Preisänderungen erneut |
| `ProductSubscriber` (Verfügbarkeit) | Sendet bei Bestandsänderungen ein schlankes `product.availability`-Event (`ProductStockAlteredEvent`), ohne vollständigen Neuaufbau |
| `LandingPageSubscriber` | Synchronisiert Landingpages beim Anlegen, Ändern und Löschen |
| `CategorySubscriber` | Synchronisiert Kategorie-Shopseiten beim Anlegen, Ändern und Löschen |
| `OrderSubscriber` | Erfasst die Chat-Session und sendet `order.completed` bei Bestellabschluss und bei abschließenden Statuswechseln |
| `CatalogChangeSubscriber` | Schreibt bei katalogweiten Änderungen (Kategorie, Hersteller, Währung, Sprache, Aktion, Steuer, Preisregel) eine Warnung mit Handlungshinweis, damit der Händler eine vollständige Synchronisierung ausführen kann |

## Erweiterbarkeit

Entwickler können Symfony-Events abonnieren, um Payloads oder das Verhalten des Widgets anzupassen:

| Event | Zweck |
|-------|-------|
| `PostProductFormatEvent` | Produkt- bzw. Varianten-Payload vor dem Senden ändern |
| `PostPageFormatEvent` | Seiten-Payload vor dem Senden ändern |
| `PostOrderFormatEvent` | Bestell-Payload vor dem Senden ändern |
| `OrderStatusResponseEvent` | Antwort der Regel „Bestellstatus“ (`data`) ändern |
| `CustomerInfoResponseEvent` | Kundeninfo-Antwort (`data`) ändern: Felder entfernen oder `extra` hinzufügen |
| `OrderTrackingResponseEvent` | Antwort der alten Bestellverfolgung ändern |
| `WidgetParamsEvent` | Einbindungsparameter des Chat-Widgets ändern |
| `PreSyncEvent` / `PostSyncEvent` | Logik vor und nach einem Lauf der Massensynchronisierung ausführen |

**Eigene Felder in der Antwort der Regel „Bestellstatus“.** `OrderStatusResponseEvent` läuft, nachdem das Plugin `data` gefüllt hat (Status, Daten, Sendungsverfolgung, Bestellnummer, Kundenname, Währung, Artikel, Summen, Zahlungs- und Versandart, Zahlungsstatus, Lieferzeit, Liefer- und Rechnungsadresse), sodass ein Subscriber jeden Wert ändern kann. Eigene Felder gehören unter `extra`: Jeden anderen Schlüssel, den Emporiqa nicht kennt, verwirft Emporiqa. `extra` nimmt Schlüssel als Text mit Text-, Zahlen- oder Ja/Nein-Werten oder verschachtelten Listen und Objekten an, höchstens 3 Ebenen tief, insgesamt 30 Schlüssel, Texte bis 500 Zeichen. Der Chat verwendet sie, wenn der Kunde danach fragt. Fügen Sie nur hinzu, was der Kunde sehen darf: Die Antwort kommt erst, nachdem er nachgewiesen hat, dass die Bestellung ihm gehört.

```php
public static function getSubscribedEvents(): array
{
    return [OrderStatusResponseEvent::class => 'onOrderStatus'];
}

public function onOrderStatus(OrderStatusResponseEvent $event): void
{
    $data = $event->getData();
    $data['extra'] = [
        'gift_wrap' => true,
        'pickup_point' => 'Filiale Berlin-Mitte',
    ];
    $event->setData($data);
}
```

**Die Kundeninfo-Antwort ändern.** `CustomerInfoResponseEvent` läuft, nachdem das Plugin `data` gefüllt hat: `customer` (`name`, `first_name`, `last_name`, `email`) und `orders` (bis zu 10, die neueste zuerst, jeweils `order_number`, `placed_at`, `status_code`, `status_label`, `total`, `currency`). `getCustomer()` und `getOrders()` liefern die geladenen Entitäten. Entfernen Sie, was Sie nicht teilen möchten, oder fügen Sie unter `extra` eigene Felder hinzu (mit denselben Grenzen wie bei „Bestellstatus“). Die Antwort betrifft nur den angemeldeten Kunden; fügen Sie nichts über andere Personen hinzu.

```php
public static function getSubscribedEvents(): array
{
    return [CustomerInfoResponseEvent::class => 'onCustomerInfo'];
}

public function onCustomerInfo(CustomerInfoResponseEvent $event): void
{
    $data = $event->getData();
    unset($data['customer']['email']);
    $data['extra'] = ['loyalty_tier' => 'Gold'];
    $event->setData($data);
}
```

Jeder Service ist gegen ein Interface definiert (`ProductFormatterInterface`, `CmsPageFormatterInterface`, `SyncServiceInterface`, `WebhookClientInterface`, `ChannelResolverInterface`, `ConfigServiceInterface`, `ConnectServiceInterface`), sodass sich jeder davon mit einem gewöhnlichen Symfony-Service-Decorator dekorieren lässt. Ein Decorator von `WebhookClientInterface`, der das Wiederholungsverhalten erhalten soll, implementiert zusätzlich `TransientFailureAwareInterface` (und reicht `isLastFailureTransient()` durch); ohne das wird jeder fehlgeschlagene Versand wiederholt, als wäre Emporiqa nicht erreichbar.

## Preise

Das Plugin kostet nichts. Emporiqa ist ein kostenpflichtiger Dienst: Sie zahlen pro Gespräch, ohne monatliche Grundgebühr, und jeder Shop startet mit 25 US-Dollar Startguthaben, ohne Karte. Der Helpdesk und alle Teammitglieder sind inklusive, ohne Gebühren pro Nutzer. Preise: [emporiqa.com/de/pricing/](https://emporiqa.com/de/pricing/?utm_source=shopware&utm_medium=readme)

## Datenschutz

Anwendung, Datenbanken und Suchindex laufen auf Servern von Hetzner in Deutschland. Die Antworten erzeugt OpenAI in den USA auf Grundlage der EU-Standardvertragsklauseln; Ihre Daten werden nicht zum Training verwendet, und OpenAI speichert Anfragen bis zu 30 Tage zur Missbrauchserkennung. Chatverläufe werden nach 90 Tagen gelöscht oder nach dem Zeitraum, den Sie festlegen (60 Tage bis 1 Jahr). Der [Auftragsverarbeitungsvertrag (AVV)](https://emporiqa.com/de/dpa/) gilt automatisch, ohne Unterschrift. Eine von der Rosel Group unterschriebene Fassung steht unter [emporiqa.com/de/dpa](https://emporiqa.com/de/dpa/) zum Download bereit. Die Unterauftragsverarbeiter stehen unter [emporiqa.com/de/subprocessors/](https://emporiqa.com/de/subprocessors/).

## Support

Schreiben Sie an support@emporiqa.com. Emporiqa wird von der Rosel Group LTD entwickelt und betrieben, einem EU-Softwareunternehmen in Sofia, Bulgarien, gegründet von Rosen Hristov, einem ehemaligen Agentur-CTO. Wir begleiten jeden Shop selbst, vor und nach dem Kauf.

## Lizenz

[MIT](https://opensource.org/licenses/MIT)
