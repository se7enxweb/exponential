# Benachrichtigungen für Ihre Erweiterung

Der Kernel speichert Benachrichtigungen je Benutzer (die Tabellen `expusernotif` und `expusernotif_delivery`), zeigt sie
in der Glocke von admin4 und auf der Listenseite und stellt sie über Kanäle zu. Eine Erweiterung löst eine
Benachrichtigung mit einem Aufruf aus und registriert einen Typ, der sagt, wie sie sich liest. Diese Anleitung zeigt
beides.

## Worauf Sie sich verlassen können

| Was | Name |
|---|---|
| Erkennung der Funktion | `class_exists( 'expUserNotificationService' )` (Autoload des Kernels; keine INI nötig). Ohne sie: das alte Verhalten beibehalten, kein Benachrichtigungscode läuft |
| Auslösen | `expUserNotificationService::notify( string $type, int[] $recipientUserIds, array $data = [], array $options = [] ): expUserNotificationResult` |
| Optionen | `source` (String, die Erweiterung, z. B. `newsletter`), `reference` (String bis 100, z. B. `edition:12`), `eventKey` (String bis 64, Idempotenz), `contentObjectId` (int), `actorId` (int, ausgeschlossen, außer mit `notifyActor`), `notifyActor` (bool), `outward` (bool; nur `true` lässt das Ereignis an chat, sms oder push gehen, fehlend heißt nein), `siteaccess` (String) |
| Ergebnis | `expUserNotificationResult::storedIds()`, `queued()`, `skipped()` (Code je Empfänger/Kanal) |
| Symfony Notifier | `symfony/notifier` (^5.4, ^6.4, ^7.4 oder ^8.0) wird vorgeschlagen, nicht verlangt; `expUserNotificationChannelRegistry::notifierInstalled()` sagt, ob es vorhanden ist. Ohne das Paket stellt `notify()` nichts zu und überspringt jeden Empfänger mit `notifier_missing` |
| Vertrag eines Typs | Interface `expUserNotificationType`; Basisklasse `expUserNotificationBaseType` (implementieren Sie `label()`, `title()`, `text()`, `url()`, `outwardText()`) |
| Sicht, die einem Typ übergeben wird | `expUserNotificationView` (`viewerId()`, `state( $objectId )`, `objectName( $objectId )`, `mayLink( $objectId )`, `stateNote( $objectId )`); `url()` eines Typs gibt einen Pfad dieser Website **mit führendem `/`** zurück (`/acme/order/12`), alles andere wird verworfen |
| Registrierung eines Typs | in der `settings/usernotification.ini.append.php` der Erweiterung: `[Types] List[]=<id>`, `[Type_<id>] Class=...`, `MailCategory=...` |
| Benennung eines Typs | `<source>.<event>`, Kleinbuchstaben, regulärer Ausdruck `^[a-z][a-z0-9_]*(\.[a-z0-9_]+)+$`, bis 100 Zeichen; newsletter verwendet `newsletter.*` |
| Standard-Abonnements | `[Subscriptions] Channels[<type>]=<channel>;<channel>` in der Datei der Erweiterung; eine Website überschreibt sie je Siteaccess |
| Kanalnamen | `system`, `email`, `browser`, `log`, `chat`, `sms`, `push` |
| Wächter für ausgehende Zustellung | `[Outward] Guards[<source>]=<Class>::<staticMethod>`, gibt `true` zurück, um es zu erlauben |
| Ausgehender Text | `outwardText( array $event )`: `$event` = `type`, `source`, `reference`, `recipientCount`, `data`, `adminUrl`; geben Sie einen String nur mit Zahlen/IDs/Links zurück |
| Aufgelöste Abonnements | `./console exp:usernotification:subscriptions -s <siteaccess>` |
| Operationen zur Referenz (Ergänzungen) | `expUserNotificationService::markReadForReference( int $userId, string $source, string $reference ): int` (aufrufen, wenn der Benutzer die Seite des Objekts öffnet), `removeForReference( string $source, string $reference ): int` (aufrufen, wenn das Objekt gelöscht wird) |
| Filter (Ergänzungen) | `find()`/`count()` Filterschlüssel `source`; `markAllRead( int $userId, array $filter = [] )` mit den Schlüsseln `type`, `source` |
| Template-Fetch | `fetch( 'usernotification', 'notices', hash( 'limit', n, 'state', 'unread'\|'read'\|'all', 'type', ..., 'source', ... ) )` gibt Zeilen `id, type, source, reference, created, read, title, text, url, label` zurück; `fetch( 'usernotification', 'unread_count' )` |
| Glocke und Feed | die Glocke des Kernels `usernotification/header_bell.tpl` (ein Eintrag in `HeaderItems[]`) und der Feed `ezjscore/call/usernotification::notices::<n>`; eine Erweiterung fügt keine eigene Glocke für Benachrichtigungen hinzu |
| Wann benachrichtigt wird | das entscheidet die Quelle; der Kernel hat keine Einstellung „benachrichtigen, wenn“ je Typ |

## Ein ausgearbeiteter Typ

Ein Typ macht aus den gespeicherten IDs und Zahlen Text, wenn eine Benachrichtigung gezeigt wird. Er liest nie einen
gespeicherten Text: Das Array `data` enthält nur IDs und Zahlen.

```php
class acmeOrderShippedType extends expUserNotificationBaseType
{
    function label()
    {
        return ezpI18n::tr( 'acme/notification', 'Order shipped' );
    }

    function title( $notification, $view )
    {
        $data = $notification->dataArray();
        return ezpI18n::tr( 'acme/notification', 'Order %number was shipped', null, array( '%number' => (int)$data['order'] ) );
    }

    function text( $notification, $view )
    {
        $data = $notification->dataArray();
        return ezpI18n::tr( 'acme/notification', '%count items', null, array( '%count' => (int)$data['items'] ) );
    }

    function url( $notification, $view )
    {
        $data = $notification->dataArray();
        return '/acme/order/' . (int)$data['order'];
    }

    function outwardText( array $event )
    {
        return 'Order shipped: ' . (int)$event['data']['order'] . ' ' . $event['adminUrl'];
    }
}
```

Registrieren Sie ihn in `extension/acme/settings/usernotification.ini.append.php`:

```ini
<?php /* #?ini charset="utf-8"?

[Types]
List[]=acme.order_shipped

[Type_acme.order_shipped]
Class=acmeOrderShippedType
MailCategory=system

[Subscriptions]
Channels[acme.order_shipped]=system;email

*/ ?>
```

Lösen Sie ihn dort aus, wo das Ereignis geschieht:

```php
if ( class_exists( 'expUserNotificationService' ) )
{
    expUserNotificationService::notify( 'acme.order_shipped', $assigneeIds,
        array( 'order' => $orderId, 'items' => $count ),
        array( 'source' => 'acme', 'reference' => 'order:' . $orderId, 'eventKey' => 'shipped:' . $orderId ) );
}
```

`notify()` wirft nie eine Ausnahme in Ihren Code: Ein unbekannter Typ oder ein Datenbankfehler wird protokolliert und mit
einem leeren Ergebnis beantwortet. Übergeben Sie einen `eventKey`, wenn der Code für ein Ereignis zweimal laufen kann
(ein wiederholter Job): Eine Benachrichtigung mit demselben Besitzer, Typ und Schlüssel wird einmal gespeichert.

## Die Benennungsregel

Eine Typ-ID ist `<source>.<event>`: Kleinbuchstaben, mit einem Buchstaben beginnend, Teile durch Punkte getrennt, bis 100
Zeichen (`^[a-z][a-z0-9_]*(\.[a-z0-9_]+)+$`). Der erste Teil ist Ihre Erweiterung (`source`), damit die Listenseite danach
filtern kann.

## Erkennung der Funktion

Ihre Erweiterung läuft vielleicht auf einem Kernel ohne Benachrichtigungen. Umschließen Sie jeden Aufruf mit
`class_exists( 'expUserNotificationService' )` und behalten Sie im else-Zweig das alte Verhalten bei; fehlt die Klasse,
läuft kein Benachrichtigungscode.

## Die Quelle entscheidet, wann benachrichtigt wird

Der Kernel hat keine Einstellung „benachrichtigen, wenn“ je Typ. Ob ein Ereignis eine Benachrichtigung wert ist, ist eine
Entscheidung der Erweiterung, die das Ereignis kennt, und sie trifft die Entscheidung, bevor sie
`expUserNotificationService::notify` aufruft.

Die Import-Erweiterung sqliimport zeigt das Muster: Jeder Import hat eine Einstellung mit den Werten `never`, `failed`,
`errors` und `always`. Wenn ein Lauf endet, vergleicht der Importer die Einstellung mit dem Ergebnis des Laufs und ruft
den Dienst nur auf, wenn das Ergebnis passt (`failed`: der Lauf ist fehlgeschlagen; `errors`: er endete mit Fehlern oder
ist fehlgeschlagen; `always`: jeder Lauf; `never`: gar kein Aufruf). Die eigenen Einstellungen des Benutzers (welche
Kanäle, welche Typen) wendet danach der Kernel über die Abonnements an.

## Benachrichtigungen über ein Objekt: Aufrufe zur Referenz

Übergeben Sie `source` (Ihre Erweiterung) und `reference` (das Objekt, um das es beim Ereignis geht, zum Beispiel
`run:42`) in den Optionen von `notify()`. Zwei Aufrufe halten die Benachrichtigungen mit dem Objekt im Gleichschritt:

- `expUserNotificationService::markReadForReference( $userId, $source, $reference )` markiert die ungelesenen
  Benachrichtigungen des Benutzers zu diesem Objekt als gelesen. Rufen Sie es auf, wenn der Benutzer die Seite des Objekts
  öffnet. Es ändert nur die Zeilen dieses Benutzers und gibt die Zahl der geänderten Zeilen zurück.
- `expUserNotificationService::removeForReference( $source, $reference )` entfernt die Benachrichtigungen zu diesem
  Objekt für alle Besitzer, mit ihren Zustellungszeilen. Rufen Sie es auf, wenn Ihre Erweiterung das Objekt löscht. Es
  gibt die Zahl der entfernten Zeilen zurück; eine leere Quelle oder Referenz entfernt nichts.

Beide werfen nie eine Ausnahme: Bei einem Datenbankfehler (zum Beispiel noch nicht aktualisierte Tabellen) protokollieren
sie eine Warnung und geben 0 zurück. Ein wiederholter Job kann denselben `eventKey` (zum Beispiel `run:<id>`) an
`notify()` übergeben; eine Benachrichtigung mit demselben Besitzer, Typ und Schlüssel wird einmal gespeichert.

Für Listen akzeptieren `find()` und `count()` den Filterschlüssel `source`, und `markAllRead( $userId, $filter )`
akzeptiert die Filterschlüssel `type` und `source`, um nur diese als gelesen zu markieren. Die lesenden Methoden antworten
bei einer fehlenden Tabelle leer oder mit 0.

## Alte Zeilen

Gelesene Benachrichtigungen werden nach `[Retention] ReadDays` Tagen gelöscht, alle Benachrichtigungen nach `AllDays`
Tagen und abgeschlossene Zustellungszeilen nach `DeliveryDays` Tagen; `0` behält diese Art für immer.

## Die eigenen Hinweise einer Erweiterung auf den Kernel umstellen

Eine Erweiterung, die eigene Hinweise gebaut hat (eine Tabelle, einen Fetch, einen Feed und eine Glocke), kann in einem
eigenen Release auf den Dienst des Kernels umstellen. Die Import-Erweiterung sqliimport ist das ausgearbeitete Beispiel.
Dieser Abschnitt beschreibt den Weg; der Kernel ändert das Paket nicht, und der einmalige Kopierbefehl unten wird hier
beschrieben, nicht vom Kernel mitgeliefert.

### Die alten Teile dem Kernel zuordnen

| sqliimport | Kernel |
|---|---|
| `expImportNotifier::addNotice( $run, $userId )` | `expUserNotificationService::notify( 'sqliimport.run_ended', array( $userId ), array( 'run_id' => …, 'import_id' => …, 'kind' => … ), array( 'source' => 'sqliimport', 'reference' => 'run:<id>', 'eventKey' => 'run:<id>', 'notifyActor' => true ) )`. `notifyActor` ist gesetzt, weil die Person, die den Lauf gestartet hat, der vorgesehene Empfänger ist, auch wenn der Lauf in ihrer eigenen Anfrage endet |
| `shouldNotify()`, `kindOf()`, die Benachrichtigungseinstellungen des Imports | bleiben in sqliimport: Die Quelle entscheidet, wann benachrichtigt wird (siehe oben) |
| `runEnded()` wirft nie eine Ausnahme | unverändert; `notify()` wirft auch keine |
| `mail()` an die freien Adressen des Imports | bleibt in sqliimport: Der E-Mail-Kanal des Kernels schreibt nur an Konten. Die eigene Mail des Starters kann per Abonnement aus dem Kanal `email` kommen |
| `expImportNotice`, Tabelle `sqliimport_notice` | `expusernotif` (Spaltenzuordnung unten); die alte Tabelle tritt nach dem Kopieren in den Ruhestand |
| `notices( $userId, true, $n )`, `unseenCount()` | `find( $userId, array( 'source' => 'sqliimport', 'state' => 'unread' ), 0, $n )` und `count( $userId, array( 'source' => 'sqliimport', 'state' => 'unread' ) )` (nicht `pendingCount()`, das alle Quellen zählt); in Templates `fetch( 'usernotification', 'notices', hash( 'source', 'sqliimport', 'state', 'unread', 'limit', 5 ) )` |
| `markSeen( $userId, $runId )` auf der Seite des Laufs | `markReadForReference( $userId, 'sqliimport', 'run:<id>' )` |
| `markSeen( $userId, 0 )` („Alle als gelesen markieren“) | `markAllRead( $userId, array( 'source' => 'sqliimport' ) )` |
| `removeForRun( $runId )` beim Bereinigen | `removeForReference( 'sqliimport', 'run:<id>' )` |
| `fetch( 'sqliimport', 'notices' )`, Feed `sqliimport::notices`, `header_bell.tpl` | der Fetch des Kernels `fetch( 'usernotification', 'notices' )`, der Feed `usernotification::notices` und die Glocke `usernotification/header_bell.tpl` |
| ein Renderer | eine Typklasse `expImportRunEndedType extends expUserNotificationBaseType`: Titel „Run #n · import“ für den Betrachter, URL `/sqliimport/run/<id>`, `outwardText()` nur mit IDs und Zahlen. Registrieren Sie sie in der `settings/usernotification.ini.append.php` des Pakets mit `Channels[sqliimport.run_ended]=system` als Standard |

### Die alte Tabelle auf `expusernotif` abbilden

| `sqliimport_notice` | `expusernotif` | Hinweis |
|---|---|---|
| `id` | nicht behalten | die Kopie bekommt neue IDs; nichts verweist von außen auf die ID eines Hinweises |
| `user_id` | `owner_id` | |
| `run_id` | `reference` `run:<run_id>`, `event_key` `run:<run_id>` | mit der Quelle `sqliimport`: einmal je Lauf und Benutzer |
| `import_id` | data `import_id` | |
| `kind` (failed, errors, completed, cancelled) | Typ `sqliimport.run_ended`, data `kind` | ein Typ; die Art ist ein Datum, das der Renderer zeigt |
| `created` | `created` | |
| `seen` | `is_pending` = 1 − seen; `read_at` = `created`, wenn gesehen | die echte Lesezeit ist unbekannt |
| keine | `contentobject_id` 0, `listed` 1, `browser_pending` 0, `source` `sqliimport` | ein Lauf ist kein Inhaltsobjekt |

### Auf älteren Kerneln laufen

Entscheiden Sie einmal je Anfrage, in einem kleinen Adapter des Pakets:

```php
$useKernel = class_exists( 'expUserNotificationService' )
    && in_array( 'expusernotif', eZDB::instance()->eZTableList(), true );
```

Ohne die Klasse bleibt alles, wie es war: eigene Tabelle, eigener Fetch, eigener Feed, eigene Glocke. Mit der Klasse,
aber ohne die Tabelle (der Code ist ausgerollt, `exp:upgrade --apply` ist noch nicht gelaufen) schreibt das Paket weiter
in seine eigene Tabelle, damit zwischen Rollout und Upgrade kein Hinweis verloren geht. Mit beiden schreibt und liest es
nur über den Kernel.

### Eine Glocke, nie zwei

Das Glocken-Template des Pakets prüft `HeaderItems` auf `usernotification/header_bell.tpl` und gibt nichts aus, wenn die
Glocke des Kernels registriert ist und der Benutzer die Richtlinie `usernotification/use` hat. Ein Benutzer, der die
Importe sehen darf, aber nicht die Glocke des Kernels, behält die Glocke des Pakets, die dann die Benachrichtigungen des
Kernels über den Feed des Pakets liest. Ein späteres Major-Release des Pakets lässt seinen Eintrag in `HeaderItems`
weg.

### Die vorhandenen Zeilen kopieren

Ein einmaliger Befehl des Pakets, zum Beispiel `./console ext:sqliimport:migrate-notices -s <admin siteaccess> [--apply]`:

- Er berichtet, was er tun würde, und ändert ohne `--apply` nichts.
- Für jede Zeile von `sqliimport_notice` legt er mit der Zuordnung oben eine Benachrichtigung an, sofern es noch keine
  Zeile mit demselben Besitzer, Typ und Ereignisschlüssel gibt. Er ist idempotent über (Besitzer, Typ,
  Ereignisschlüssel) und kann zweimal laufen.
- Er nennt seinen Siteaccess in der Ausgabe und sagt, dass er sich keinen anderen angesehen hat.
- Er lässt `sqliimport_notice` stehen, damit ein Zurückrollen möglich ist; ein späteres Release des Pakets entfernt die
  Tabelle.

### Was bei der Quelle bleibt

Wann benachrichtigt wird, bleibt bei der Quelle: sqliimport behält seine Einstellungen `never`, `failed`, `errors` und
`always` und ruft `notify()` nur auf, wenn das Ergebnis passt.
