# Ereignisse, Webhooks und Subscriptions

**Worum es geht.** Wie Exponential anderen Systemen mitteilt, was mit Inhalten geschehen ist: das Ereignisjournal, jede
Ereignisart und ihre Nutzdaten, signierte Webhooks (mit Wiederholungen, der Job-Warteschlange, Reihenfolge,
Idempotenz und erneutem Abspielen) und GraphQL-Subscriptions über Server-Sent Events und WebSockets.

**Wann Sie es brauchen.** Wenn ein Frontend nach einer Veröffentlichung gecachte Seiten verwerfen, eine statische Site
neu gebaut werden, ein Suchindex oder ein Shop den Inhalten folgen oder ein Dashboard Änderungen live zeigen muss.

**Kurzes Beispiel**: ein Webhook an eine Revalidierungsroute und sein Empfänger.

```bash
./console exp:graphql:webhooks --add=front --url=https://front.example.com/api/revalidate \
    --events=publish,update,trash,delete,move,hide,reveal --siteaccess=site --apply
# gibt das Signaturgeheimnis einmal aus: tragen Sie es als EXPONENTIAL_WEBHOOK_SECRET in die Umgebung des Empfängers ein
./console exp:graphql:webhooks --test=front --apply        # sendet jetzt einen Ping
```

```ts
// eine Route eines beliebigen Frameworks, das Ihnen einen Web Request übergibt (Next.js, Remix, Hono, Workers ...)
import { createWebhookReceiver, webhookResponse } from '@exponentialcms/client';

const receive = createWebhookReceiver({
  secret: process.env.EXPONENTIAL_WEBHOOK_SECRET!,
  invalidate: async (tags) => { for (const tag of tags) await purgeTag(tag); },
});
export async function POST(request: Request) {
  return webhookResponse(await receive(request));   // 204 wenn erledigt; 401 falsche Signatur; 413 zu groß
}
```

## Inhalt

1. [Das Ereignisjournal](#das-ereignisjournal)
2. [Ereignisarten](#ereignisarten)
3. [Der Ereignisdatensatz](#der-ereignisdatensatz)
4. [Ereignisse von Paketen](#ereignisse-von-paketen)
5. [Ereignisse während Migrationen](#ereignisse-während-migrationen)
6. [Webhooks: wie sie funktionieren](#webhooks-wie-sie-funktionieren)
7. [Einen Webhook einrichten](#einen-webhook-einrichten)
8. [Die Anfrage, die ein Empfänger bekommt](#die-anfrage-die-ein-empfänger-bekommt)
9. [Die Signatur prüfen](#die-signatur-prüfen)
10. [Wiederholungen und Aufgeben](#wiederholungen-und-aufgeben)
11. [Reihenfolge](#reihenfolge)
12. [Idempotenz](#idempotenz)
13. [Erneutes Abspielen](#erneutes-abspielen)
14. [Zustellung über die Job-Warteschlange (expqueue)](#zustellung-über-die-job-warteschlange-expqueue)
15. [Webhooks betreiben](#webhooks-betreiben)
16. [Subscriptions](#subscriptions)
17. [Datenschutz](#datenschutz)
18. [Fehlersuche](#fehlersuche)
19. [Einstellungen](#einstellungen)

## Das Ereignisjournal

Jede Änderung an Inhalten wird in das **Ereignisjournal** geschrieben: eine JSON-Zeile je Ereignis in
`var/<site>/graphql/events/events-<generation>.jsonl`. Webhooks und Subscriptions lesen es beide; keines von beiden
läuft je innerhalb der Anfrage, die den Inhalt geändert hat.

- **Woher Ereignisse kommen.** Der Kernel ruft `expGraphQLEventListener` überall dort auf, wo sich Inhalte ändern, in
  jedem Prozess: eine Web-Anfrage der Administration, eine GraphQL-Mutation, ein REST-Aufruf, ein Konsolenbefehl, ein
  Cronjob, ein Warteschlangen-Worker, eine Migration.
- **Wann sie geschrieben werden.** Am Ende der Anfrage, nach der Datenbanktransaktion: Die Notizen der Anfrage werden
  zu Datensätzen und in einem einzigen Schreibvorgang unter einer exklusiven Dateisperre angehängt. Eine
  zurückgerollte Änderung schreibt nichts; ein Fehler beim Schreiben wird protokolliert und erreicht den Redakteur nie.
- **Wann das Journal überhaupt geschrieben wird.** Nur solange jemand zuhört: Die API ist in einem Siteaccess
  eingeschaltet, und `Subscriptions=enabled` ist gesetzt oder ein Webhook ist konfiguriert. Eine Installation ohne
  Zuhörer schreibt kein Journal.
- **Dateien, keine Tabelle.** Ein Leser folgt dem Journal ohne Datenbankverbindung (eine Subscription, die minutenlang
  wartet, darf keine halten), und jeder PHP-FPM- und Velocity-Worker sieht dieselben Ereignisse.
- **Rotation.** Eine Datei wächst bis `JournalMaxBytes` (5 MB), dann beginnt die nächste Generation; die neuesten
  `JournalKeep` (3) Dateien bleiben erhalten. Ein Leser, der weiter zurückliegt als die älteste behaltene Datei, macht
  mit der ältesten weiter (und die Webhooks melden den Verlust als `lost`).
- **Positionen.** `<generation>.<byte offset>` (`1.734211`) ist die Stelle, an der der nächste Lesevorgang beginnt. Es
  ist die `id:` jedes Ereignisses in einem Subscription-Stream (was ein Client als `Last-Event-ID` zurücksendet) und der
  Cursor der Webhooks.

**Wie lange Ereignisse aufbewahrt werden**, hängt vom Verkehr ab: 3 Dateien zu 5 MB fassen rund 15 MB an Ereignissen,
etwa 30 000 bis 50 000 Ereignisse. Erhöhen Sie auf einer stark besuchten Site `JournalMaxBytes` oder `JournalKeep`,
damit ein Webhook-Empfänger, der einen Tag lang ausfällt, keine Ereignisse verpasst.

## Ereignisarten

| Art | Wann | Inhalt | `content` einer Subscription |
|---|---|---|---|
| `publish` | die erste Version eines Objekts wird veröffentlicht | das Objekt, seine Locations und Elternknoten | der Inhalt jetzt |
| `update` | eine spätere Version wird veröffentlicht (eine Bearbeitung, eine neue Übersetzung) | wie `publish`, `version` ist die neue | der Inhalt jetzt |
| `trash` | das Objekt kommt in den Papierkorb (jede Location entfernt) | das Objekt; Locations können leer sein, siehe unten | `null` |
| `delete` | das Objekt wird endgültig entfernt | wie `trash` | `null` |
| `move` | eine Location wird unter einen anderen Elternknoten verschoben | `oldParentNodeId`, `newParentNodeId`, `nodeIds` die verschobene Location | der Inhalt jetzt |
| `hide` | eine Location wird verborgen | `nodeIds` die verborgene Location | der Inhalt jetzt (falls lesbar) |
| `reveal` | eine verborgene Location wird wieder sichtbar gemacht | `nodeIds` die sichtbar gemachte Location | der Inhalt jetzt |
| `mutation` | eine GraphQL-Mutation war erfolgreich (auch die Mutation eines Pakets), oder die Zusammenfassung einer Migration | `mutation` nennt sie (`createContent`, `newsletterUnsubscribed`, `migration`) | der Inhalt jetzt |
| `clear` | die Inhalts-Caches wurden als Ganzes geleert | kein Objekt; `data.scope` ist `content` oder `graphql` | `null` |
| `ping` | ein Webhook-Test (`--test`, die Schaltfläche Test); nie im Journal | kein Objekt | |
| `<package>.<name>` | ein Ereignis, das ein Paket registriert (`newsletter.subscription.confirmed`) | die Felder, die die Art in `data` deklariert; `purgeTags` die Tags, die das Paket nennt | |
| `layout.publish` | ein Layout von Exponential Layouts wurde veröffentlicht (im Editor oder mit `publishLayout`); von der Layouts-Erweiterung des Kernels angemeldet, zu hören mit `explayouts_ui_api/read` | `data`: `layoutId`, `identifier`, `shared`; `purgeTags`: `lay<layoutId>` | |

Eine Mutation schreibt **zwei** Ereignisse: das Inhaltsereignis, das sie verursacht hat (`publish`, `move` ...), und
ein `mutation`-Ereignis, das die Mutation nennt. Empfänger, die Caches leeren, können `mutation` ignorieren.

**Welche Arten ein Empfänger bekommt.** Ein Webhook ohne `Events[]` oder `contentEvents` ohne `events` bekommt die Arten
des Kernels `publish`, `update`, `trash`, `delete`, `move`, `hide`, `reveal`, `mutation`. `clear` und die Arten von
Paketen werden nur an Empfänger gesendet, die sie nennen (`Events[]=clear`, `Events[]=newsletter.*`): Ältere Empfänger
haben nie danach gefragt.

**trash- und delete-Ereignisse nennen die Locations, die das Objekt hatte.** Der Kernel merkt sich jede Location, kurz
bevor sie entfernt wird, sodass ein `trash`- oder `delete`-Ereignis die `nodeIds`, `parentNodeIds` und `mainNodeId`
trägt, die das Objekt hatte; ein Objekt, das später aus dem Papierkorb gelöscht wird, wird über seinen
Papierkorbknoten beschrieben. Jedes Ereignis trägt außerdem `purgeTags`, die zu leerenden Cache-Tags
([Cache-Tags und Invalidierung](caching-und-invalidierung.md#vom-ereignis-zu-den-zu-leerenden-tags)).

## Der Ereignisdatensatz

**Was Empfänger bekommen** (das `data.contentEvent` eines Webhooks, das `ContentEvent` einer Subscription), immer mit
jedem Schlüssel:

| Feld | Typ | Bedeutung |
|---|---|---|
| `id` | string | die ID des Ereignisses: `<microseconds since 1970>-<8 hex>` (`1796376216010281-d9f6e3ce`); dieselbe in jedem Webhook und jeder Subscription |
| `event` | string | die Art |
| `time` | string | ISO 8601 UTC mit Millisekunden (`2026-12-04T09:15:02.120Z`) |
| `objectId` | int oder null | das Inhaltsobjekt |
| `remoteId` | string oder null | seine Remote-ID |
| `version` | int oder null | die veröffentlichte Version |
| `classIdentifier` | string oder null | seine Klasse |
| `name` | string oder null | sein Name zu diesem Zeitpunkt |
| `language` | string oder null | die Sprache der Version (ihre Ausgangssprache) |
| `languages` | string[] | seine Übersetzungen |
| `nodeIds` | int[] | seine Locations (bei move, hide oder reveal: die, die es betraf) |
| `mainNodeId` | int oder null | seine Haupt-Location (0, wenn weg) |
| `parentNodeIds` | int[] | die Elternknoten seiner Locations |
| `oldParentNodeId`, `newParentNodeId` | int oder null | bei einem move: vorher und nachher |
| `mutation` | string oder null | die GraphQL-Mutation, oder `migration` für die Zusammenfassung einer Migration |
| `migration` | string oder null | die ID der Migration, die die Änderung vorgenommen hat |
| `objectIds` | int[] | die Zusammenfassung einer Migration: die Objekte, die sie geändert hat (höchstens 1000) |
| `purgeTags` | string[] | die Cache-Tags der Antworten, die das Ereignis veraltet haben kann: `c<object>`, `l<node>`, `pl`, `l` und `p` der Elternknoten, `p<node>` jedes Knotens seiner Pfade, `dq`; `ez-all` bei `clear`; leer bei `ping` und Paketereignissen |
| `data` | object | die deklarierten Felder eines Paketereignisses; `clear`: `{"scope": "content"}`; fehlt bei den übrigen Arten des Kernels |

**Was das Journal speichert** (Version 1 des Zeilenformats, `"v": 1`): die Felder oben, mit `time` als Unix-Zeit mit
Millisekunden (`1796376216.01`), und zusätzlich `classId`, `sectionId`, `ownerId`, `userId` (wer die Änderung vorgenommen
hat), `siteaccess` (wo), `stateIds` und `pathStrings`. Diese zusätzlichen Felder dienen dem Filtern (Subscriptions,
Webhook-Filter) und werden nicht an Empfänger gesendet. Ein Datensatz ist höchstens einige hundert Bytes groß; das
`data` eines Paketereignisses höchstens 8 KB.

```json
{"v":1,"id":"1795074820716196-f3145aa2","event":"move","time":1795074820.716,"objectId":57,"version":1,"classId":46,
 "sectionId":3,"ownerId":14,"mainNodeId":59,"userId":10,"oldParentNodeId":12,"newParentNodeId":14,"nodeIds":[59],
 "parentNodeIds":[43],"stateIds":[1,80,83],"remoteId":"media-o-components","classIdentifier":"ng_container",
 "language":"eng-US","languages":["eng-US"],"pathStrings":["/1/43/59/"]}
```

Das Zeilenformat wächst nur: Neue optionale Felder können hinzukommen; bestehende behalten ihren Namen, ihren Typ und
ihre Bedeutung (siehe [Kompatibilität und Upgrades](kompatibilitaet-und-upgrades.md)).

## Ereignisse von Paketen

Eine Erweiterung fügt eigene Ereignisarten über eine Schema-Erweiterung hinzu, die `expGraphQLEventExtension`
implementiert:

```php
public function eventKinds()
{
    return array(
        'newsletter.subscription.confirmed' => array(
            'description' => 'A subscription to a newsletter list was confirmed.',
            'object' => true,                              // an ein Inhaltsobjekt gebunden: wer es lesen darf, hört es
            'policy' => array( 'newsletter', 'index' ),    // oder null; mit einer Richtlinie hört es nur unbeschränkter Zugriff
            'fields' => array( 'listId' => 'int', 'status' => 'string' ),   // int, string, bool, int[], string[]
        ),
    );
}
```

und vermerkt jedes Ereignis mit `expGraphQLEventListener::packageEvent( $kind, array( 'listId' => 18830, 'status' =>
'confirmed' ), $objectId )`. Regeln, die der Kernel durchsetzt: mindestens zwei durch Punkte getrennte Segmente aus
Kleinbuchstaben und Ziffern, höchstens 64 Zeichen, `object` und/oder `policy` (oder `recipient` => true: das Ereignis ist
für einen Benutzer, das fünfte Argument von `packageEvent()`, nur dieser erhält es, nie ein Webhook), höchstens 20 Felder; nur deklarierte
Felder des deklarierten Typs werden behalten; höchstens 8 KB `data`. Im GraphQL-Enum `ContentEventKind` wird eine
Paketart mit Unterstrichen geschrieben (`newsletter_subscription_confirmed`). `./console exp:graphql:status` listet die
registrierten Arten und abgelehnte Deklarationen auf. Die Felder sind der Prüfpunkt, der personenbezogene Daten aus dem
Journal heraushält: nur IDs und Zustände, niemals Adressen, Namen oder Freitext.

## Ereignisse während Migrationen

Der Header `events:` einer Migration entscheidet, was ihre Änderungen schreiben:

| Modus | Ereignisse |
|---|---|
| `each` (Standard) | jede Änderung ein eigenes Ereignis, mit `migration` auf die ID der Migration gesetzt |
| `summary` | kein Ereignis je Änderung; ein `mutation`-Ereignis am Ende mit `mutation: "migration"`, `objectIds` und `nodeIds` (jeweils höchstens 1000) |
| `none` | nichts |

Eine Migration, die fehlgeschlagen ist und zurückgerollt wurde, verwirft ihre Notizen, wenn sie noch nicht geschrieben
waren. Verwenden Sie `summary` für Massenimporte, damit ein Webhook-Empfänger ein Ereignis statt zehntausend bekommt,
und leeren Sie darauf hin breit (`ez-all`).

## Webhooks: wie sie funktionieren

```
journal ──► cron part graphqlwebhooks (frequent group)                 ┌─► your end point (2xx = delivered)
             1. read events from cursor.json                            │
             2. for every end point that wants an event: a delivery ────┤ outbox/<delivery>-<name>.json (default)
             3. send due deliveries, oldest first, BatchSize per run    │   or a job graphql.webhook (Delivery=queue)
             4. failure: next try after the backoff; after MaxAttempts: failed/
             every attempt: one line in deliveries.jsonl
```

- Der Cron-Teil `graphqlwebhooks` gehört zur Gruppe `frequent`; die Verzögerung zwischen einer Veröffentlichung und
  ihrem Webhook ist das Intervall dieser Gruppe (führen Sie ihn für eine schnellere Zustellung jede Minute für sich
  allein aus: `php runcronjobs.php -q graphqlwebhooks`). `./console exp:graphql:webhooks --deliver --apply` tut dasselbe
  von Hand.
- Immer nur ein Lauf gleichzeitig (eine Sperrdatei); ein zweiter Lauf im selben Moment tut nichts.
- Ein neuer Endpunkt bekommt, was **nach** seiner Einrichtung geschieht: Der erste Lauf beginnt am Ende des Journals.
- Dateien unter `var/<site>/graphql/webhooks/`: `cursor.json` (`{"position":"1.734211","time":...}`), `outbox/`,
  `failed/`, `deliveries.jsonl` (das Log), `deliver.lock`, `rotations.json` (das vorige Signaturgeheimnis eines
  Endpunkts und das Ende seiner Übergangszeit, solange eine Rotation in ihrer Übergangszeit ist).

## Einen Webhook einrichten

```bash
# ein Probelauf: zeigt die Änderung an settings/override/graphql.ini.append.php
./console exp:graphql:webhooks --add=front --url=https://front.example.com/api/revalidate --events=publish,update,trash
# schreiben, das Signaturgeheimnis erzeugen und einmal anzeigen
./console exp:graphql:webhooks --add=front --url=https://front.example.com/api/revalidate \
    --events=publish,update,trash,delete,move,hide,reveal --classes=ng_article,ng_recipe --siteaccess=site --apply
./console exp:graphql:webhooks                                 # die Liste: Zustand, wartend, aufgegeben
./console exp:graphql:webhooks --test=front --apply            # ein Ping, jetzt
./console exp:graphql:webhooks --remove=front --apply          # und sein Signaturgeheimnis, wenn es den Standardnamen hat
```

Weitere Optionen von `--add`: `--subtree=<node ids>`, `--secret-name=<name|env:VARIABLE>` (Standard
`graphql.webhook.<name>`), `--payload=event|query` mit `--query` und `--as` sowie `--delivery=outbox|queue`.
`--remove` entfernt das Signaturgeheimnis nur, wenn es den Standardnamen `graphql.webhook.<name>` hat; ein mit
`--secret-name` benanntes Geheimnis bleibt im Speicher.

Oder in **Setup > GraphQL**, Abschnitt *Webhooks* (Richtlinie `webhook/read` zum Ansehen, `webhook/manage` zum Ändern;
`graphql/administrate` gewährt beides, siehe [webhook-richtlinien.md](../bc/6.0/webhook-richtlinien.md)), der auch die
letzten Zustellungen zeigt, oder über die [Webhooks-API](webhooks-api.md) (`webhooks.create`, `update`, `delete`).

**Wo ein Endpunkt aufbewahrt wird.** `--add` der Konsole schreibt Einstellungen
(`settings/override/graphql.ini.append.php`). Setup > GraphQL und `webhooks.create` schreiben eine Zeile der Tabelle
`exp_webhook_endpoint`, wenn die Installation sie hat (angelegt von `./console exp:upgrade` auf 6.0.15, siehe
[webhook-endpunkt-tabelle.md](../bc/6.0/webhook-endpunkt-tabelle.md)), sonst Einstellungen. Beide Arten werden gleich
gesendet; die Liste und die API nennen die `source` jedes Endpunkts (`ini` oder `table`).
`./console exp:graphql:webhooks --import --apply` verschiebt die Endpunkte der Einstellungen in die Tabelle (einen:
`--import=front`). Ein Endpunkt in den Einstellungen sieht so aus:

```ini
[GraphQLWebhooks]
EndpointList[]=front

[GraphQLWebhook_front]
URL=https://front.example.com/api/revalidate
Events[]=publish
Events[]=update
Events[]=trash
SiteAccessList[]=site
ClassList[]=ng_article
SubtreeList[]=2
Secret=graphql.webhook.front
Payload=event
Delivery=outbox
Enabled=enabled
```

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `URL` | | `https://` (oder `http://`, für einen Empfänger im selben Netz), mit einem Host, ohne Benutzer oder Passwort; Weiterleitungen werden nicht verfolgt |
| `Events[]` | jede Art des Kernels außer `clear` | Arten, Paketarten oder Namensräume (`shop.*`); eine unbekannte Paketart ist eine Warnung und wird trotzdem gesendet |
| `SiteAccessList[]` | jeder Siteaccess | nur Inhalte unterhalb des Wurzelknotens dieser Siteaccesses (`content.ini [NodeSettings] RootNode`), in ihren Sprachen (`SiteLanguageList[]`) |
| `ClassList[]` | jede Klasse außer denen aus `[GraphQLSettings] ExcludedClassList[]` (Benutzerkonten und -gruppen, Einstellungsklassen) | nur diese Klassenbezeichner; nennen Sie hier `user` oder `user_group`, um Ereignisse zu Konten zu empfangen |
| `SubtreeList[]` | der ganze Baum | nur Inhalte an oder unterhalb dieser Knoten |
| `Secret` | `graphql.webhook.<name>` | der **Name** des Signaturgeheimnisses im Geheimnisspeicher (Setup > Secrets), oder `env:VARIABLE` |
| `Payload` | `event` | `event`: das Ereignis; `query`: die Antwort einer gespeicherten Abfrage |
| `Query` | | mit `Payload=query`: der Name oder SHA-256 der gespeicherten Abfrage |
| `QueryUser` | anonym | mit `Payload=query`: das Login, als das die Abfrage läuft |
| `Delivery` | `outbox` | `queue`: ein expqueue-Job je Zustellung |
| `Enabled` | `enabled` | `disabled` behält den Endpunkt, sendet aber nichts |

Ein Ereignis ohne Inhaltsobjekt (`clear`, manche Paketereignisse) erreicht nie einen Endpunkt, der nach Siteaccess,
Klasse oder Teilbaum filtert, außer `clear`, wenn es genannt ist.

**`Payload=query`** sendet statt des nackten Ereignisses die Antwort einer gespeicherten Abfrage, sodass der Empfänger
alles, was er braucht, in einer Anfrage bekommt (ein Suchindexer, ein Shop). Die Abfrage läuft als `QueryUser` mit den
Variablen `objectId`, `nodeId` (die Haupt-Location), `version`, `language` und `event`; deklarieren Sie diejenigen, die
Sie verwenden:

```graphql
# queries/article_for_index.graphql, gespeichert mit: ./console exp:graphql:persist queries/ --apply
query ArticleForIndex($objectId: Int!, $language: String) {
  content(id: $objectId, language: $language) {
    id remoteId name url published modified classIdentifier languages
    ... on ng_article { title full_intro { text } body { text } }
  }
}
```

```bash
./console exp:graphql:webhooks --add=search --url=https://search.example.com/hook --payload=query \
    --query=article_for_index --as=indexer --classes=ng_article --apply
```

Der Body ist dann `{"data": {"content": {...}}, "extensions": {"schema": "exp-graphql-webhook/1", "webhook": "search",
"delivery": "...", "attempt": 1, "event": {...the event...}}}`. Bei einem `trash`- oder `delete`-Ereignis ist `content`
`null`: Entfernen Sie das Dokument anhand von `extensions.event.objectId`.

**Das Signaturgeheimnis** steht nach seiner Erzeugung nie in einer Einstellungsdatei, einem Log oder auf einer Seite:
`--add` erzeugt 32 zufällige Bytes (64 hexadezimale Zeichen), bewahrt sie verschlüsselt im
[Geheimnisspeicher](../funktionen/6.0/geheimnisspeicher.md) des Kernels unter dem Namen aus `Secret` auf und zeigt sie
einmal an. `Secret=env:FRONT_HOOK_SECRET` liest stattdessen eine Umgebungsvariable des PHP-Prozesses. Um ein Geheimnis
zu ändern, ohne Zustellungen zu verlieren, rotieren Sie es mit einer Übergangszeit:
`./console exp:graphql:webhooks --rotate=front --grace=86400 --apply` oder die Operation `webhooks.secret.rotate` (siehe
[Ein Signaturgeheimnis rotieren](#ein-signaturgeheimnis-rotieren)).

## Die Anfrage, die ein Empfänger bekommt

`POST` mit `Content-Type: application/json; charset=UTF-8` und `User-Agent: Exponential-GraphQL-Webhooks/1`:

```json
{"data":{"contentEvent":{"id":"1796376216010281-d9f6e3ce","event":"publish","time":"2026-12-04T09:23:36.010Z",
  "objectId":312,"remoteId":"8f2c4b1e...","version":1,"classIdentifier":"ng_article","name":"Ten minutes a day",
  "language":"eng-US","languages":["eng-US"],"nodeIds":[868],"mainNodeId":868,"parentNodeIds":[556],
  "oldParentNodeId":null,"newParentNodeId":null,"mutation":null,"migration":null,"objectIds":[],
  "purgeTags":["c312","l868","pl556","l556","p556","p2","p868","dq"]}},
 "extensions":{"schema":"exp-graphql-webhook/1","webhook":"front","delivery":"1796376240004112-c41d9e02","attempt":1}}
```

| Header | Bedeutung |
|---|---|
| `X-Exponential-Webhook` | der Name des Endpunkts |
| `X-Exponential-Event` | die Art (`publish`, `ping` ...) |
| `X-Exponential-Event-Id` | die ID des Ereignisses (dieselbe für jeden Endpunkt) |
| `X-Exponential-Delivery` | die ID der Zustellung (eine je Endpunkt und Ereignis, dieselbe über ihre Wiederholungen hinweg) |
| `X-Exponential-Timestamp` | Unix-Sekunden, zu denen dieser Versuch signiert wurde |
| `X-Exponential-Signature` | `sha256=<hex of HMAC-SHA-256(secret, timestamp + "." + body)>`; in der Übergangszeit einer Rotation zwei Werte, der des neuen Geheimnisses zuerst: `sha256=<neu>, sha256=<alt>` |

`extensions.attempt` zählt die Versuche (1 für den ersten). Ein `ping` hat `event: "ping"`, und jedes Inhaltsfeld ist
`null` oder leer.

**Antworten** Sie mit einem beliebigen `2xx` innerhalb von `Timeout` Sekunden (10). Der Body Ihrer Antwort wird
ignoriert. Alles andere, eine Weiterleitung, eine Zeitüberschreitung oder ein Verbindungsfehler ist ein
fehlgeschlagener Versuch. Erledigen Sie die Arbeit nach dem Antworten (in einer eigenen Warteschlange), wenn sie länger
als einige Sekunden dauert.

## Die Signatur prüfen

Prüfen Sie über die **rohen Bytes** des Bodys, genau so, wie er empfangen wurde (nie über ein geparstes und neu
serialisiertes JSON), vergleichen Sie in konstanter Zeit, und lehnen Sie einen Zeitstempel ab, der mehr als 300
Sekunden von jetzt abweicht (eine aufgezeichnete Anfrage kann später nicht erneut abgespielt werden).

**SDK** (Web Crypto; Node.js 20+, Deno, Bun, Workers):

```ts
import { verifyWebhook, tagsForEvent, type WebhookPayload } from '@exponentialcms/client';

export async function POST(request: Request): Promise<Response> {
  const body = await request.text();
  const check = await verifyWebhook({
    secret: process.env.EXPONENTIAL_WEBHOOK_SECRET!,
    timestamp: request.headers.get('X-Exponential-Timestamp'),
    signature: request.headers.get('X-Exponential-Signature'),
    body,
  });
  if (!check.ok) return new Response(check.reason, { status: 401 });   // missing, stale_timestamp, bad_signature
  const payload = JSON.parse(body) as WebhookPayload;
  for (const tag of tagsForEvent(payload.data.contentEvent)) await purgeTag(tag);
  return new Response(null, { status: 204 });
}
```

`createWebhookReceiver({ secret, invalidate, tagPrefix?, onEvent?, toleranceSeconds?, rememberDeliveries?,
maxBodyBytes? })` erledigt alles: nur `POST`, der Body gelesen bis `maxBodyBytes` (1 MB; größer: 413), die Signatur über
die Bytes wie gesendet, wiederholte Zustellungen verworfen (die letzten 1000 gemerkt), die Tags von `tagsForEvent()` an
`invalidate` übergeben.

**Node.js mit Express** (ohne SDK):

```js
import express from 'express';
import crypto from 'node:crypto';

const app = express();
app.post('/api/revalidate', express.raw({ type: 'application/json', limit: '1mb' }), (req, res) => {
  const secret = process.env.EXPONENTIAL_WEBHOOK_SECRET;
  const ts = req.get('X-Exponential-Timestamp') ?? '';
  const given = req.get('X-Exponential-Signature') ?? '';
  const expected = 'sha256=' + crypto.createHmac('sha256', secret).update(`${ts}.`).update(req.body).digest('hex');
  const fresh = /^\d+$/.test(ts) && Math.abs(Date.now() / 1000 - Number(ts)) <= 300;
  const same = given.split(',').map((one) => one.trim()).some((one) =>       // two values during a rotation grace period
    one.length === expected.length && crypto.timingSafeEqual(Buffer.from(one), Buffer.from(expected)));
  if (!fresh || !same) return res.sendStatus(401);
  const { data } = JSON.parse(req.body.toString('utf8'));
  res.sendStatus(204);                                   // zuerst antworten ...
  queueMicrotask(() => handle(data.contentEvent, req.get('X-Exponential-Delivery')));   // ... dann arbeiten
});
app.listen(3000);
```

**PHP** (jedes Framework; gezeigt mit reinem PHP):

```php
<?php
$secret = getenv( 'EXPONENTIAL_WEBHOOK_SECRET' );
$body = file_get_contents( 'php://input' );
$ts = $_SERVER['HTTP_X_EXPONENTIAL_TIMESTAMP'] ?? '';
$given = $_SERVER['HTTP_X_EXPONENTIAL_SIGNATURE'] ?? '';
$expected = 'sha256=' . hash_hmac( 'sha256', $ts . '.' . $body, $secret );
$same = false;
foreach ( explode( ',', $given ) as $one )                  // two values during a rotation grace period
    $same = hash_equals( $expected, trim( $one ) ) || $same;
if ( !ctype_digit( $ts ) || abs( time() - (int)$ts ) > 300 || !$same )
{
    http_response_code( 401 );
    exit;
}
$payload = json_decode( $body, true );
$event = $payload['data']['contentEvent'] ?? $payload['extensions']['event'];   // Payload=event oder Payload=query
http_response_code( 204 );
// ... leeren, indexieren, einreihen: $event['event'], $event['objectId'], $event['nodeIds'] ...
```

Innerhalb einer Exponential-Installation: `expGraphQLWebhooks::verify( $secret, $timestamp, $body, $signature )` liefert
`''`, wenn gültig, sonst `stale_timestamp` oder `bad_signature`.

**Python** (Flask):

```python
import hashlib, hmac, os, time
from flask import Flask, request, abort

app = Flask(__name__)

@app.post('/api/revalidate')
def revalidate():
    body = request.get_data()                       # rohe Bytes
    ts = request.headers.get('X-Exponential-Timestamp', '')
    given = request.headers.get('X-Exponential-Signature', '')
    expected = 'sha256=' + hmac.new(os.environ['EXPONENTIAL_WEBHOOK_SECRET'].encode(), ts.encode() + b'.' + body, hashlib.sha256).hexdigest()
    same = any(hmac.compare_digest(expected, one.strip()) for one in given.split(','))   # two during a rotation
    if not ts.isdigit() or abs(time.time() - int(ts)) > 300 or not same:
        abort(401)
    event = request.get_json()['data']['contentEvent']
    return '', 204
```

**Uhren.** Die Prüfung des Zeitstempels setzt voraus, dass die Uhren beider Server innerhalb weniger Sekunden
übereinstimmen (NTP). Eine Wiederholung wird mit einem neuen Zeitstempel neu signiert, sodass eine Zustellung, die eine
Stunde in der Outbox gewartet hat, trotzdem die Prüfung besteht.

### Ein Signaturgeheimnis rotieren

**Mit Übergangszeit (empfohlen).** `webhooks.secret.rotate` mit `graceSeconds`
([Die Webhooks-API](webhooks-api.md#rotation-mit-übergangszeit)) behält das alte Geheimnis neben dem neuen: bis zum
Ende der Zeit trägt jede Zustellung, auch wartende und Wiederholungen, beide Signaturen (`sha256=<neu>, sha256=<alt>`).
Der Empfänger kann in dieser Zeit jederzeit auf das neue Geheimnis wechseln; das alte wird am Ende aus dem Geheimnisspeicher
entfernt. Die Beispiele oben, `verifyWebhook()` aus `@exponentialcms/client` und `expGraphQLWebhooks::verify()` nehmen
jeden der beiden Werte an.

Die Konsole tut dasselbe: `./console exp:graphql:webhooks --rotate=front --grace=86400 --apply` erzeugt ein neues
Geheimnis, zeigt es einmal an und lässt das alte für `--grace` Sekunden daneben weiter signieren (0 bis 604800; der
Standard 0 ersetzt es sofort).

**Ohne Übergangszeit** (ein neuer Wert in Setup > Secrets oder `Secret=env:...`, das die Installation nicht rotieren
kann) signiert die Installation sofort mit dem einen Geheimnis. Um zu rotieren, ohne Zustellungen zu verlieren:

1. Lassen Sie den Empfänger **zwei** Geheimnisse akzeptieren (das aktuelle und das nächste): gültig, wenn eines davon
   passt.
2. Setzen Sie den neuen Wert in Setup > Secrets (Name `graphql.webhook.<name>`), oder ändern Sie die Umgebungsvariable
   von `Secret=env:...`.
3. Nachdem die Outbox leer ist und eine Stunde vergangen ist, entfernen Sie das alte Geheimnis vom Empfänger.

## Wiederholungen und Aufgeben

Ein fehlgeschlagener Versuch wird nach `RetryBackoff` Sekunden (30) erneut unternommen, nach jedem Fehlschlag
verdoppelt, höchstens `MaxBackoff` (3600), insgesamt höchstens `MaxAttempts` (8) Versuche:

| Versuch | Wartet davor | Etwa so lange nach dem ersten |
|---|---|---|
| 1 | | 0 |
| 2 | 30 s | 30 s |
| 3 | 60 s | 1,5 min |
| 4 | 120 s | 3,5 min |
| 5 | 240 s | 7,5 min |
| 6 | 480 s | 15,5 min |
| 7 | 960 s | 31,5 min |
| 8 | 1920 s | 63,5 min |

Die Zeiten sind Untergrenzen: Ein Versuch wird beim nächsten Lauf des Cron-Teils unternommen, nachdem er fällig ist.
Nach dem letzten Fehlschlag wandert die Zustellung nach `var/<site>/graphql/webhooks/failed/`, und das Log sagt
`gave-up`. Eine Zustellung, deren Endpunkt entfernt wurde (aus den Einstellungen oder der Tabelle `exp_webhook_endpoint`), gibt
sofort auf.

Erhöhen Sie `MaxAttempts` (und `MaxBackoff`), wenn ein Empfänger länger ausfallen kann: Mit `MaxAttempts=12` und
`MaxBackoff=3600` werden Zustellungen etwa fünf Stunden lang versucht.

## Reihenfolge

- Ereignisse werden in der Reihenfolge in das Journal geschrieben, in der die Anfragen **endeten** (zwei Redakteure
  veröffentlichen gleichzeitig: Die Anfrage, die zuerst fertig war, steht zuerst).
- Zustellungen werden in Journal-Reihenfolge eingereiht und in jedem Lauf die älteste zuerst gesendet.
- **Eine Wiederholung bricht die Reihenfolge.** Während Zustellung A auf ihre Wiederholung wartet, kann eine spätere
  Zustellung B an denselben Endpunkt gesendet werden und erfolgreich sein. Ihr Empfänger darf keine Reihenfolge
  voraussetzen.
- Zwischen Endpunkten gibt es keine Reihenfolge.
- Subscriptions bekommen Ereignisse in Journal-Reihenfolge, solange sie verbunden sind.

Machen Sie Empfänger unabhängig von der Reihenfolge: Lesen Sie bei jedem Ereignis den aktuellen Zustand (den Inhalt
jetzt, `content { ... }` einer Subscription, eine `Payload=query`-Antwort oder eine eigene Abfrage), statt das Ereignis
als Diff anzuwenden. Für ein Leeren spielt die Reihenfolge überhaupt keine Rolle.

## Idempotenz

Die Zustellung erfolgt **mindestens einmal**: Ein Empfänger kann dieselbe Zustellung zweimal bekommen (er hat mit `2xx`
geantwortet, aber die Antwort ging verloren, oder es gab eine Zeitüberschreitung, nachdem er die Arbeit erledigt hatte).

| ID | Dieselbe für | Verwenden Sie sie, um |
|---|---|---|
| `X-Exponential-Delivery` (`extensions.delivery`) | ein Ereignis an einen Endpunkt, über alle seine Wiederholungen | eine wiederholte Zustellung zu verwerfen |
| `X-Exponential-Event-Id` (`data.contentEvent.id`) | ein Ereignis, in jedem Endpunkt und jeder Subscription | ein Ereignis zu verwerfen, das Sie über zwei Endpunkte erreicht hat |

Bewahren Sie die IDs, die Sie verarbeitet haben, mindestens einen Tag lang auf (die Wiederholungen umfassen etwa eine
Stunde; ein erneutes Abspielen kann später kommen): ein `Set` im Speicher für einen Empfänger, der leert (das SDK merkt
sich die letzten 1000), eine Tabelle mit einem eindeutigen Schlüssel für einen Empfänger, der schreibt:

```sql
CREATE TABLE exponential_deliveries ( delivery_id VARCHAR(64) PRIMARY KEY, received_at TIMESTAMP NOT NULL );
-- INSERT ... ; on a duplicate-key error: answer 204 and do nothing
```

## Erneutes Abspielen

| Was erneut abgespielt werden soll | Wie |
|---|---|
| Eine Zustellung, oder die Zustellungen eines Endpunkts in einem Zeitraum | `./console exp:graphql:webhooks --replay=<delivery id> --apply`, oder `--replay=front --from=2026-12-01T00:00:00Z --to=2026-12-02T00:00:00Z [--result=gave-up\|sent\|any] --apply` (Standard `gave-up`; höchstens 7 Tage und 100 Zustellungen), oder die Operation `webhooks.replay` ([Die Webhooks-API](webhooks-api.md)). Die Zustellungs-ID bleibt dieselbe, sodass ein idempotenter Empfänger verwirft, was er schon hat; gesendete Zustellungen werden aus dem Journal neu aufgebaut |
| Zustellungen, die aufgegeben wurden, von Hand (Ausweg) | nach der Reparatur des Empfängers: ihre Dateien aus `failed/` zurück nach `outbox/` verschieben, mit `attempts` 0 und `next` 0 (unten), dann `exp:graphql:webhooks --deliver --apply` |
| Alles seit einem Zeitpunkt, für jeden Endpunkt | den Cursor der Webhooks auf eine Position zurücksetzen (unten); jedes Ereignis seither wird erneut an jeden Endpunkt eingereiht, der es haben will |
| Eine Subscription nach einem Verbindungsabbruch | der Client sendet `Last-Event-ID` (das SDK und `EventSource` tun das von sich aus) |
| Tote Jobs von `Delivery=queue` | Setup > Job queue, oder `./console ext:expqueue:retry --dead` |
| Eine vollständige Neusynchronisierung | nicht erneut abspielen: die Inhalte mit Cursor-Paginierung durchlaufen und den Zustand des Empfängers neu aufbauen |

Sichern Sie `var/<site>/graphql/webhooks/`, bevor Sie es anfassen, und halten Sie währenddessen den Cron-Teil an (oder
führen Sie ihn danach von Hand aus).

**Zustellungen, die aufgegeben wurden, von Hand** (nur wenn `--replay` nicht verwendet werden kann), als Site-Benutzer (eine Datei je Zustellung, `<delivery id>-<end point>.json`):

```bash
cd /path/to/installation/var/site/graphql/webhooks
for f in failed/*.json; do
  jq '.attempts = 0 | .next = 0 | .lastStatus = null | .lastError = null' "$f" > "outbox/$(basename "$f")" && mv "$f" "$f.replayed"
done
cd /path/to/installation && ./console exp:graphql:webhooks --deliver --apply
```

**Ab einer Position des Journals.** Positionen sind `<generation>.<byte offset>` von `events/events-<generation>.jsonl`;
`0` ist der Anfang einer Datei. Um jedes Ereignis seit dem Anfang von Generation 3 erneut einzureihen:

```bash
cd /path/to/installation/var/site/graphql/webhooks
cp cursor.json cursor.json.before-replay
printf '{"position":"3.0","time":%s}\n' "$(date +%s)" > cursor.json
cd /path/to/installation && ./console exp:graphql:webhooks --deliver --apply
```

Nur Ereignisse, die noch im Journal stehen (die neuesten `JournalKeep` Dateien), können erneut abgespielt werden. Jeder
Endpunkt bekommt sie erneut, daher ist das nur mit idempotenten Empfängern sicher.

## Zustellung über die Job-Warteschlange (expqueue)

Mit `Delivery=queue` (`--delivery=queue`) ist jede Zustellung ein Job der Job-Warteschlangen-Erweiterung
[expqueue](https://github.com/se7enxweb/expqueue) statt einer Datei der Outbox, solange expqueue aktiv ist und seine
Tabellen installiert sind:

- ein Job des Typs `graphql.webhook` (Kernel-`settings/expqueue.ini`: Klasse `editorial`, `Timeout=60`) je Zustellung,
  nach der ID der Zustellung geschlüsselt (zweimal eingereiht, ist es ein Job);
- die Ressource `graphql-webhook:<name>`, sodass `[QueueResource_graphql-webhook:<name>] MaxConcurrent=<n>` in
  `expqueue.ini` begrenzt, wie viele Anfragen gleichzeitig an einen Empfänger gehen;
- derselbe Body, dieselbe Signatur, dieselben Header und dieselbe Log-Zeile wie bei der Outbox; ein fehlgeschlagener
  Versuch wird frühestens nach dem Backoff des Endpunkts wiederholt, höchstens `MaxAttempts`-mal; der letzte
  Fehlschlag geht in den **Dead Letter** der Warteschlange (Setup > Job queue), wo er von Hand wiederholt werden kann;
- gesendet von den Workern der Warteschlange auf dem Knoten, auf dem einer läuft, nie vom Cron-Teil, nie innerhalb
  einer Web-Anfrage; der Job trägt das Ereignis, niemals das Geheimnis;
- wenn expqueue nicht aktiv ist oder einen Job ablehnt (ein Kontingent), geht die Zustellung wie bisher in die Outbox.

Führen Sie Worker per Cron aus (`php runcronjobs.php -q expqueue` jede Minute), von Hand (`./console ext:expqueue:work`)
oder als systemd-Dienst (`./console ext:expqueue:service install`). Beobachten Sie sie mit `./console
ext:expqueue:status` und `./console ext:expqueue:list --state=dead`.

Wählen Sie die Warteschlange, wenn Sie mehrere Empfänger haben, die sich nicht gegenseitig ausbremsen dürfen, wenn Sie
einen Dead Letter mit einer Schaltfläche zum Wiederholen wollen oder wenn sich mehrere Knoten das Senden teilen sollen.

## Webhooks betreiben

```bash
./console exp:graphql:webhooks                       # Endpunkte, Zustand, wartend, aufgegeben, die letzte Zustellung
./console exp:graphql:webhooks --format=json
./console exp:graphql:webhooks --log --limit=50      # das Zustellungslog
./console exp:graphql:webhooks --test=front --apply  # Exit-Code 1, wenn nicht mit 2xx beantwortet
./console exp:graphql:webhooks --rotate=front --grace=86400 --apply   # ein neues Signaturgeheimnis, das alte signiert einen Tag lang mit
./console exp:graphql:webhooks --replay=front --from=2026-12-01T00:00:00Z --to=2026-12-01T23:59:59Z --apply
./console exp:graphql:webhooks --import --apply      # die Endpunkte der Einstellungen nach exp_webhook_endpoint verschieben
```

Die Liste warnt, wenn ein Endpunkt der Einstellungen denselben Namen hat wie eine Zeile der Tabelle: Der aus den
Einstellungen wird verwendet und die Zeile verdeckt, sodass nichts doppelt gesendet wird. Dieselben Operationen stehen
Programmen über den Funktionsbereich `webhooks` offen ([Die Webhooks-API](webhooks-api.md)), mit den Richtlinien
`webhook/read` und `webhook/manage`.

Eine Zeile von `deliveries.jsonl` (ab `LogMaxBytes`, 1 MB, als `deliveries.1.jsonl` aufbewahrt):

```json
{"time":1796376240,"delivery":"1796376240004112-c41d9e02","endpoint":"front","event":"publish","eventId":"1796376216010281-d9f6e3ce","objectId":312,"attempt":1,"status":204,"ms":87,"result":"sent","error":null}
```

`result` ist `sent`, `retry` oder `gave-up` (ein fehlgeschlagener Test-Ping: `failed`); `error` der Grund (`HTTP 500`, ein cURL-Fehler, `the signing secret ... is
not set (Setup > Secrets)`). Niemals ein Body oder ein Geheimnis.

**Überwachen Sie**: die Anzahl der Dateien in `outbox/` (eine wachsende Outbox bedeutet, dass der Cron-Teil nicht läuft
oder ein Empfänger ausgefallen ist), neue Dateien in `failed/` und `gave-up`-Zeilen im Log. Siehe
[Betrieb, „Überwachung“](betrieb.md#überwachung).

## Subscriptions

Eine Subscription hält eine Verbindung offen und empfängt jedes passende Ereignis, so wie der Abonnent es lesen darf,
in dem Moment, in dem es geschieht.

```graphql
subscription Articles {
  contentPublished(classes: ["ng_article"], subtreeId: 89) {
    id event time objectId version language
    content { name url ... on ng_article { title } }
  }
}
```

| Wurzelfeld | Ereignisse | Argumente |
|---|---|---|
| `contentEvents` | die aus `events: [ContentEventKind!]` (keine: jede Art des Kernels außer `clear`; Paketarten nur, wenn genannt) | `events`, `classes`, `parentId` (direkt darunter), `subtreeId` (an oder irgendwo darunter) |
| `contentPublished` | `publish`, `update` | `classes`, `parentId`, `subtreeId` |
| `contentUpdated` | `update` | dieselben |
| `contentDeleted` | `trash`, `delete` (`content` ist `null`) | dieselben |
| `contentMoved` | `move` | dieselben |
| `contentHidden` | `hide`, `reveal` | dieselben |

Eine Subscription fragt genau ein Wurzelfeld ab ("A subscription asks for exactly one field.", `VALIDATION`).

**Transportwege.**

| Transportweg | Wo | Protokoll |
|---|---|---|
| Server-Sent Events | `POST` (oder `GET`) `/api/graphql/subscribe` mit `Accept: text/event-stream`, unter PHP-FPM und Velocity | graphql-sse, Modus „distinct connections“ |
| WebSocket | nur über Velocity | graphql-transport-ws; die WebSocket-Brücke von Velocity öffnet für jede Subscription den SSE-Stream, daher gilt jede Regel hier |

**Der Stream**, mit curl (ein Schlüssel mit `graphql:read`):

```bash
curl -N -s "$EXP/api/graphql/subscribe" -H "Authorization: Bearer $KEY" -H 'Accept: text/event-stream' \
  -H 'Content-Type: application/json' \
  -d '{"query":"subscription { contentPublished(classes: [\"ng_article\"]) { id event objectId content { name url } } }"}'
```

```text
: heartbeat

event: next
id: 1.734211
data: {"data":{"contentPublished":{"id":"1796376216010281-d9f6e3ce","event":"publish","objectId":312,"content":{"name":"Ten minutes a day","url":"https://www.example.com/fitness/ten-minutes-a-day"}}}}

: heartbeat
id: 1.735002

event: complete
data:
```

- Jedes Ereignis ist `event: next` mit `id:` (die Journal-Position danach) und der GraphQL-Antwort als `data:`.
- Ein Kommentar (`: heartbeat`) alle `SubscriptionHeartbeat` Sekunden (15) hält Proxys davon ab, den Stream zu
  schließen, und findet Clients, die gegangen sind; er kann eine `id:` tragen, wenn der Stream Ereignisse übersprungen
  hat, die der Abonnent nicht lesen darf, sodass eine Fortsetzung sie nie wieder sieht.
- Der Stream endet nach `SubscriptionMaxDuration` Sekunden (280) oder nach `SubscriptionIdleTimeout` Sekunden ohne
  Ereignis (0: aus). Der Client verbindet sich mit `Last-Event-ID: <last id>` (oder `lastEventId` im Body oder Query
  String) neu und bekommt jedes Ereignis seither, soweit das Journal es noch hat. `EventSource`, graphql-sse-Clients,
  das SDK und die WebSocket-Brücke von Velocity tun das von sich aus.
- Eine an `/subscribe` gesendete `query` wird als ein `next` und `complete` beantwortet; eine Mutation wird abgelehnt
  (`405`, "Send mutations to /api/graphql.").

**Mit dem SDK:**

```ts
const controller = new AbortController();
for await (const event of client.subscribe<{ contentPublished: { objectId: number; content: { name: string } | null } }>(
  'subscription { contentPublished(classes: ["ng_article"]) { objectId content { name } } }',
  undefined,
  { signal: controller.signal },
)) {
  console.log(event.data.contentPublished.objectId, event.data.contentPublished.content?.name);
}
```

**In einem Browser mit `EventSource`** (anonyme Subscriptions müssen eingeschaltet sein; `EventSource` kann weder Header
senden noch `POST`, also verwendet es `GET` mit der Abfrage in der URL):

```js
const url = new URL('https://www.example.com/api/graphql/subscribe');
url.searchParams.set('query', 'subscription { contentPublished(classes: ["ng_article"]) { objectId content { name url } } }');
const source = new EventSource(url);
source.addEventListener('next', (e) => {
  const { data } = JSON.parse(e.data);
  console.log(data.contentPublished);
});
source.addEventListener('complete', () => source.close());
```

**Rechte.** Jedes Ereignis wird gegen die Rechte des Abonnenten **zu diesem Zeitpunkt** geprüft: Der Benutzer wird neu
gelesen, und der Inhalt muss lesbar sein (bei einem Objekt im Papierkorb oder einem gelöschten Objekt: seine
Richtlinien gegen das, was das Ereignis aufgezeichnet hat). Ereignisse, die der Abonnent nicht lesen darf, werden
stillschweigend übersprungen.

**Wer abonnieren darf.** Eine angemeldete Anfrage (ein Schlüssel oder Token mit `graphql:read`); anonyme Anfragen nur
mit `AnonymousSubscriptions=enabled` (sonst `403` `FORBIDDEN` "Sign in to subscribe (a token or a personal API
key)."). Ausgeschaltet (`Subscriptions=disabled`): `404` `DISABLED`.

**Grenzen und Kosten.** Jeder offene Stream hält für seine ganze Dauer einen PHP-Prozess (oder Velocity-Worker), aber
nie eine Datenbankverbindung, während er wartet: Er fragt das Journal alle `SubscriptionPollInterval` ms (500) ab und
öffnet eine Verbindung nur für ein Ereignis, das er sendet.

| Grenze | Standard | Darüber |
|---|---|---|
| `MaxSubscriptions` | 200 gleichzeitig offen auf der Installation | `429` `SUBSCRIPTION_LIMIT` "Too many subscriptions are open; try again later." |
| `MaxSubscriptionsPerUser` | 5 je angemeldetem Benutzer | `429` "You have 5 subscriptions open, the most allowed." |
| `MaxSubscriptionsPerAddress` | 10 je IP-Adresse | `429` "Your address has 10 subscriptions open, the most allowed." |

Halten Sie `MaxSubscriptions` unter dem, was `pm.max_children` von PHP-FPM (oder `StreamShare` von Velocity) für Seiten
übrig lässt, halten Sie `SubscriptionMaxDuration` unter `StreamTimeout` von Velocity (300) und unter den
Leerlauf-Timeouts vorgeschalteter Proxys (nginx `proxy_read_timeout`, Load Balancer), und stellen Sie sicher, dass kein
Proxy den Stream puffert (die API sendet `X-Accel-Buffering: no` für nginx).

**Webhooks oder Subscriptions?** Subscriptions sind für Clients, die jetzt verbunden sind (ein Dashboard, eine
Live-Seite); Webhooks für Server, die nichts verpassen dürfen (Wiederholungen über eine Stunde, ein Dead Letter). Ein
Server, der sowohl Zuverlässigkeit als auch geringe Latenz braucht, verwendet einen Webhook und sendet von dort aus an
seine eigenen Clients.

## Datenschutz

- Ein Ereignis trägt den `name` des Objekts. Inhalte jeder Klasse erzeugen Ereignisse im Journal, **Benutzerkonten
  eingeschlossen** (ihr Name ist der Name der Person). Ein Webhook ohne `ClassList[]` empfängt die Ereignisse der
  Klassen aus `[GraphQLSettings] ExcludedClassList[]` (standardmäßig `user`, `user_group` und die Einstellungsklassen)
  **nicht**; für einen Endpunkt, der sie braucht (ein CRM-Abgleich), nennen Sie sie ausdrücklich in `ClassList[]`. Halten Sie solche Endpunkte innerhalb Ihrer eigenen Infrastruktur.
- Subscriptions prüfen die Leserechte des Abonnenten je Ereignis; anonyme Abonnenten sehen Benutzerkonten nie, es sei
  denn, die Rolle *Anonymous* darf sie lesen.
- Paketereignisarten tragen nur deklarierte Felder (nach Konvention IDs und Zustände).
- Das Zustellungslog enthält nie Bodys oder Geheimnisse. Die Journaldateien enthalten sehr wohl Namen: Schützen Sie
  `var/` so, wie Sie die Datenbank schützen, und halten Sie `JournalKeep` nicht größer als nötig.

## Fehlersuche

| Symptom | Ursache | Abhilfe |
|---|---|---|
| nichts wird zugestellt, `outbox/` wächst | der Cron-Teil läuft nicht | die Gruppe `frequent` im Cron prüfen (`runcronjobs.php -q frequent`), oder `graphqlwebhooks` für sich allein ausführen |
| nichts in der Outbox nach einer Veröffentlichung | das Journal wird nicht geschrieben (API überall aus, kein Webhook, keine Subscriptions), oder die Filter des Endpunkts schließen das Ereignis aus | `exp:graphql:status`; `Events[]`, `ClassList[]`, `SubtreeList[]`, `SiteAccessList[]` prüfen |
| ein neuer Endpunkt bekommt keine alten Ereignisse | so vorgesehen: er beginnt am Ende des Journals | [Erneutes Abspielen](#erneutes-abspielen) ab einer Position |
| jede Zustellung `retry` mit `HTTP 401` | das Geheimnis des Empfängers weicht ab | mit Setup > Secrets vergleichen; beide rotieren |
| `stale_timestamp` beim Empfänger | die Uhren weichen um mehr als 300 s ab | NTP auf beiden Servern |
| `the signing secret ... is not set` | das Geheimnis wurde entfernt oder nie gespeichert | in Setup > Secrets setzen, oder erneut `--add` |
| `HTTP 301/302` | der Empfänger leitet weiter (http → https, ein abschließender Schrägstrich) | die endgültige URL verwenden; Weiterleitungen werden nie verfolgt |
| Zustellungen wiederholen sich | Mindestens-einmal-Zustellung, ein langsamer Empfänger | sofort mit 2xx antworten, nach `X-Exponential-Delivery` deduplizieren |
| Subscription endet alle 280 s | so vorgesehen | mit `Last-Event-ID` neu verbinden (im SDK automatisch) |
| Subscription endet nach 60 s | das Leerlauf-Timeout eines Proxys | erhöhen, oder `SubscriptionHeartbeat` senken |
| Subscription bekommt nichts | anonym und nicht eingeschaltet; Filter; kein Leserecht | anmelden; die Argumente prüfen; die Rolle prüfen |
| `429 SUBSCRIPTION_LIMIT` | zu viele offene Streams | ungenutzte schließen; die Grenzen im Rahmen des Prozessbudgets erhöhen |

## Einstellungen

| `graphql.ini` | Standard | Bedeutung |
|---|---|---|
| `[GraphQLEvents] JournalMaxBytes` | `5M` | Größe einer Journaldatei |
| `JournalKeep` | `3` | aufbewahrte Journaldateien |
| `[GraphQLWebhooks] EndpointList[]` | | die Endpunkte, jeder mit `[GraphQLWebhook_<name>]` |
| `Timeout` | `10` | Sekunden, die ein Endpunkt zum Antworten hat |
| `MaxAttempts` | `8` | Versuche je Zustellung |
| `RetryBackoff` / `MaxBackoff` | `30` / `3600` | der Backoff |
| `BatchSize` | `200` | je Lauf gesendete Zustellungen |
| `LogMaxBytes` | `1M` | Größe des Zustellungslogs, bevor es rotiert wird |
| `[GraphQLSettings] Subscriptions` | `enabled` | |
| `AnonymousSubscriptions` | `disabled` | |
| `MaxSubscriptions` / `PerUser` / `PerAddress` | `200` / `5` / `10` | |
| `SubscriptionHeartbeat` / `MaxDuration` / `IdleTimeout` / `PollInterval` | `15` / `280` / `0` / `500` ms | |
| `expqueue.ini [JobType_graphql.webhook]` | Klasse `editorial`, `Timeout=60` | der Job-Typ von `Delivery=queue` |

## Verwandte Seiten

- [Hier beginnen und Glossar](README.md) · [Cache-Tags und Invalidierung](caching-und-invalidierung.md) ·
  [Betrieb](betrieb.md) · [Rezepte](rezepte.md)
- Die Funktionsseite: [Die GraphQL-API, „Echtzeit“](../funktionen/6.0/graphql.md#echtzeit-webhooks-und-subscriptions)
