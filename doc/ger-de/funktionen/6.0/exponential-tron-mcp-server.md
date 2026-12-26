# Exponential Tron: die MCP-Server-Schicht

Diese Seite ist für Administratoren, die einen KI-Agenten über das Model Context Protocol (MCP) in einer
Exponential-Installation arbeiten lassen wollen, für Redakteure, die einen Agenten Inhalte für sich schreiben lassen
wollen, und für Extension-Entwickler, die ihre eigenen Daten als MCP-Werkzeuge anbieten wollen. Sie folgt tron
**0.0.0.24** (25. Dezember 2026).

**Stand.** Exponential Tron ist eine öffentliche Vorschau. Die Root-`composer.json` von Exponential verlangt das Paket
`se7enxweb/tron`, also hat jede mit Composer erstellte Installation der Linie 6.0.15 es in `extension/tron` (die
Bedingung mit `~` lässt `composer update` die neueste Vorschau holen). Es ist **nicht standardmäßig aktiviert**: Nichts
lauscht und keine Tabellen existieren, bis ein Administrator es einschaltet. Versionen zählen nur an der letzten Stelle
weiter (0.0.0.9, 0.0.0.10, ...).

## Inhalt

1. [Was es ist](#was-es-ist)
2. [Installieren und einschalten](#installieren-und-einschalten)
3. [Benutzer, Tokens und Richtlinien](#benutzer-tokens-und-richtlinien)
4. [Einen Client verbinden](#einen-client-verbinden)
5. [Benannte Endpunkte](#benannte-endpunkte)
6. [Der HTTP-Endpunkt und der Request Shield](#der-http-endpunkt-und-der-request-shield)
7. [Programme](#programme)
8. [Inhalte anlegen, Schritt für Schritt](#inhalte-anlegen-schritt-für-schritt)
9. [Layouts anlegen](#layouts-anlegen)
10. [Was einen Agenten in Schach hält](#was-einen-agenten-in-schach-hält)
11. [Setup > tron in der Administration](#setup--tron-in-der-administration)
12. [Einstellungen](#einstellungen)
13. [Die Kommandozeile](#die-kommandozeile)
14. [Cluster, mehrere Sites und Hosting](#cluster-mehrere-sites-und-hosting)
15. [Kompatibilität](#kompatibilität)
16. [Fehlersuche](#fehlersuche)
17. [Changelog und weiterführende Seiten](#changelog-und-weiterführende-seiten)

## Was es ist

MCP ist ein offenes Protokoll, über das ein KI-Client (Claude Code, Claude Desktop, Cursor, VS Code, der MCP Inspector
und andere) Werkzeuge aufruft, die ein Server anbietet. Exponential Tron ist dieser Server für Exponential: Ein Agent
arbeitet in der Installation als einer ihrer echten Benutzer, unter dessen Rollen und Richtlinien, mit einem eigenen
Token, und jeder Aufruf wird in ein Audit-Protokoll geschrieben. Seine Werkzeuge kommen aus **Programmen** (Inhalte,
Klassen, Suche, Einstellungen, Templates, Layouts, Prüfer und mehr), jeder Schreibvorgang kann zuerst als Probelauf
laufen, und jedes Werkzeug sagt dem Client, ob es nur liest, ändert, entfernt oder über die Installation hinausgreift.
Es spricht MCP 2025-11-25 und die früheren Versionen 2025-06-18, 2025-03-26 und 2024-11-05, über stdio und zustandsloses
Streamable HTTP.

| | Ein typischer MCP-Connector | Exponential Tron |
|---|---|---|
| Identität | ein gemeinsames Dienstkonto | jeder Aufruf läuft als echter Benutzer der Installation |
| Rechte | alle Werkzeuge für alle | die Rollen und Richtlinien der Installation entscheiden; `tools/list` zeigt nur, was der Benutzer aufrufen darf |
| Zugangsdaten | ein langlebiger Schlüssel in einer Datei | Tokens pro Agent: nur als SHA-256-Hash gespeichert, einmal angezeigt, ablaufend, auf Programme beschränkt, in einem Schritt erneuert oder widerrufen |
| Angebot | beim Bau festgelegt | Programme aus den aktiven Extensions, jedes Programm und Werkzeug schaltbar, benannte Endpunkte für eine Art von Arbeit |
| Schreibvorgänge | laufen sofort | ein Probelauf zeigt die genaue Änderung; das Anwenden macht genau diese Änderung oder wird abgelehnt |
| Nachvollziehbarkeit | die eigenen Logs des Clients | jeder Aufruf mit Benutzer, Token, Endpunkt, Ergebnis und Zeit protokolliert; ein Schreibvorgang läuft erst, wenn sein Audit-Eintrag geschrieben ist |

## Installieren und einschalten

Im Wurzelverzeichnis der Installation, als der Benutzer, dem die Dateien gehören (als root bei jedem Befehl
`--allow-root-user` anhängen). `<sa>` ist ein Administrations-Siteaccess, `<php>` das PHP der Installation.

1. Auf jeder mit Composer erstellten 6.0.15-Installation ist das Paket da. Sonst:

   ```bash
   composer require se7enxweb/tron        # oder: git clone https://github.com/se7enxweb/tron.git extension/tron
   ```

2. Die Extension in `settings/override/site.ini.append.php` aktivieren:

   ```ini
   [ExtensionSettings]
   ActiveExtensions[]=tron
   ```

3. Die Autoloads neu erzeugen und den INI-Cache leeren. Auf einer Site, die Velocity ausliefert, stattdessen deployen:

   ```bash
   <php> bin/php/ezpgenerateautoloads.php -e
   <php> bin/php/ezcache.php --clear-tag=ini
   # oder, wo Velocity die Site ausliefert:
   ./console exp:velocity deploy
   ```

4. Die Tabellen anlegen (die `tron_*`-Tabellen aus `share/db_schema.dba`, über die Schemaschicht des Kernels auf
   jeder Datenbank; idempotent; `--dry-run` gibt die Anweisungen der Datenbank aus) und prüfen:

   ```bash
   <php> extension/tron/bin/php/tron.php install --siteaccess=<sa>
   <php> extension/tron/bin/php/tron.php status  --siteaccess=<sa>     # PASS, oder Exit 1 mit dem Grund
   ```

**Die Protokollschicht.** Ab PHP 8.2 übergibt Tron JSON-RPC, die Versionsaushandlung und beide Transporte an das
offizielle MCP-PHP-SDK (`mcp/sdk`, Apache 2.0), wenn es und eine PSR-7-Implementierung wie `nyholm/psr7` installiert
sind; `se7enxweb/exponential-php-floor` 1.3.14 bringt beide ab PHP 8.4 mit. Überall sonst, PHP 7.4 eingeschlossen,
spricht Trons eigene Protokollschicht dieselben Versionen. Tron steht unter GPL-2.0-or-later.

## Benutzer, Tokens und Richtlinien

1. **Einen Benutzer pro Agent anlegen**, nie das Konto einer Person und nie den gemeinsamen Administrator. Ihm eine
   Rolle mit den nötigen Richtlinien geben, ohne Einschränkungen auf den `tron`-Funktionen (eine `tron`-Richtlinie mit
   Einschränkung gilt als nicht erteilt):

   | Wofür | Richtlinien |
   |---|---|
   | jeder Agent | `tron/use` |
   | Inhalte schreiben | `content/read`, `content/create`, `content/edit` (Einschränkungen nach Klasse, Sektion, Teilbaum oder Sprache gelten genau wie in der Administration); `content/publish`, wo ein Workflow Versionen zur Prüfung zurückhält |
   | Tickets und Entscheidungen | `tron/centre_read`, `tron/centre_write`, `tron/centre_decide` |
   | Layouts bauen | `explayouts/read`, `explayouts/edit` |
   | Benutzer und Gruppen lesen | `tron/users` |
   | der Betriebs-Endpunkt | `tron/admin` |

2. **Ein Token erzeugen.** Das erste, das eigene, kommt aus **Setup > tron > Tokens**. Weitere kommen von der
   Kommandozeile, mit einem Token, das man schon hat (ein Token für einen anderen Benutzer braucht `tron/admin`):

   ```bash
   <php> extension/tron/bin/php/tron.php token:create --siteaccess=<sa> --token-file=<eigene Token-Datei> \
       --user=agent-editor --name="Redaktionsassistent" --days=30 --scopes=content,search,node,richtext \
       --out=$HOME/.config/tron/agent-editor.token
   ```

   Das Token (`tron_<präfix>_<geheimnis>`, 256 Zufallsbits) wird mit Modus 0600 geschrieben und nie ausgegeben. Es läuft
   nach `--days` ab (Standard 90, höchstens 365). `--scopes` nennt die Programme, die es erreichen darf; Scopes engen
   nur ein, was die Richtlinien des Benutzers erlauben. `token:list`, `token:revoke` und die Seite Tokens erneuern und
   widerrufen; ein Widerruf gilt ab der nächsten Anfrage.

## Einen Client verbinden

| Weg | Wann | Identität |
|---|---|---|
| stdio auf dem Server | der Agent läuft auf dem Rechner der Installation | `--token-file=<datei>` oder die Umgebungsvariable `TRON_TOKEN` |
| stdio über SSH | der Agent läuft anderswo und darf per SSH auf den Server; nichts lauscht | eine Token-Datei, die auf dem Server bleibt |
| HTTP | überall sonst | `Authorization: Bearer <token>` |

Claude Code, stdio auf dem Server:

```bash
claude mcp add tron -- <php> /pfad/zur/site/extension/tron/bin/php/tron.php serve \
    --siteaccess=<sa> --token-file=$HOME/.config/tron/agent-editor.token
```

Über SSH:

```bash
claude mcp add tron -- ssh -o BatchMode=yes <benutzer>@<server> \
    "<php> /pfad/zur/site/extension/tron/bin/php/tron.php serve --siteaccess=<sa> --token-file=/home/<benutzer>/.config/tron/agent-editor.token"
```

Über HTTP:

```bash
claude mcp add --transport http tron https://<host>/tron/mcp --header "Authorization: Bearer $TRON_TOKEN"
```

Claude Desktop (`claude_desktop_config.json`), Cursor (`.cursor/mcp.json`) und VS Code nehmen den stdio-Befehl als JSON:

```json
{
  "mcpServers": {
    "tron": {
      "command": "php",
      "args": ["/pfad/zur/site/extension/tron/bin/php/tron.php", "serve", "--siteaccess=<sa>",
               "--token-file=/home/<sie>/.config/tron/agent-editor.token"]
    }
  }
}
```

Der MCP Inspector testet einen Endpunkt im Browser: `npx @modelcontextprotocol/inspector`, Transport **Streamable
HTTP**, die URL, Header `Authorization` mit `Bearer <token>`, **Connect**, **Tools > List Tools**.

**stdio braucht ein Token.** `serve --user=<login>` ohne Token wird abgelehnt, außer ein Override setzt
`[StdioSettings] AllowLoginOption=enabled`; dasselbe gilt für `tron.php call` und `token:create`.

**Die erste Anfrage.** Den Agenten bitten: „Rufe `tron_whoami` und `tron_status` auf und sag mir, was du hier tun
kannst."

```json
{"user_id": 61543, "login": "agent-editor", "token_id": 13, "scopes": ["content", "search", "node", "richtext"],
 "transport": "stdio", "protocol_version": "2025-11-25"}
```

`tron_status` nennt die Programme mit ihrem Zustand und die Werkzeuge, die diesem Benutzer fehlen, jedes mit dem Grund
(eine fehlende Richtlinie, ein Scope, ein Schalter).

**MCP-Annotationen.** Jedes Werkzeug trägt `readOnlyHint`, `destructiveHint`, `idempotentHint` und `openWorldHint` und
einen Titel, sodass ein Client vor dem Aufruf einen Lesezugriff von einer Änderung unterscheiden und wo nötig um
Bestätigung bitten kann (`content_draft_discard` ist als destruktiv markiert; die Werkzeuge von `web`, `browser` und
`api` als Open World). Annotationen gehen ab Protokoll 2025-03-26 hinaus, Werkzeugtitel ab 2025-06-18, Icons ab
2025-11-25.

## Benannte Endpunkte

`/tron/mcp` bietet alle Programme an. Ein **benannter Endpunkt**, `/tron/mcp/<id>`, bietet eine ausgewählte Menge für
eine Art von Arbeit: Der Assistent eines Redakteurs sieht Inhalte, Suche und Knoten, der Agent eines Betreibers
Einstellungen, Templates und Prüfungen. Ein Client, der mit einem verbunden ist, sieht eine kurze, passende
Werkzeugliste, und ein Token, das von dort abhandenkommt, erreicht nichts anderes.

```ini
# settings/override/tron.ini.append.php
[Endpoint_editor]
Enabled=enabled
Title=Exponential editor
Instructions=You work with an editor on the site's content.
Policy=
Programs[]
Programs[]=content
Programs[]=search
Programs[]=node
Programs[]=class
Programs[]=richtext
Tools[]
Tools[]=class_list
Tools[]=class_describe
Tools[]=class_diff
```

| Einstellung | Bedeutung |
|---|---|
| `Enabled` | `enabled` oder `disabled` (Standard); ein abgeschalteter oder unbekannter Endpunkt antwortet mit 404 |
| `Title`, `Instructions` | der Servertitel, den Clients zeigen, und Text, der an die Anweisungen von `initialize` angehängt wird |
| `Path` | leer: `tron/mcp/<id>`; ein anderer Pfad (`mcp/editor`) wird über einen URL-Alias ausgeliefert, den `tron.php endpoint:alias <id>` anlegt |
| `Policy` | eine `modul/funktion`, die der Benutzer neben `tron/use` braucht; leer: nur `tron/use` |
| `Programs[]` | die angebotenen Programme; das Kernprogramm `tron` ist immer dabei |
| `Tools[]` | optional, feiner: ein Programm mit hier aufgeführten Werkzeugen bietet nur diese an |

Zwei Beispiele werden abgeschaltet mitgeliefert: `editor` (content, search, node, die Lesewerkzeuge von class,
richtext) und `ops` (ini, tpl, layout, role, validate, diff, system, web, browser, api; Richtlinie `tron/admin`). Bei
jeder Liste und jedem Aufruf gelten drei Filter: der Endpunkt, die Scopes des Tokens und die Richtlinien des Benutzers.
Ein Werkzeug außerhalb des Endpunkts ist dort unbekannt, auch über `tron_plan`, Pipes und Skills, und das Audit hält
bei jedem Aufruf den Endpunkt fest.

```bash
claude mcp add --transport http tron-editor https://<host>/tron/mcp/editor --header "Authorization: Bearer $TRON_TOKEN"
TRON_TOKEN=<token> <php> extension/tron/bin/php/tron.php serve --siteaccess=<sa> --endpoint=editor    # über stdio
<php> extension/tron/bin/php/tron.php endpoints --siteaccess=<sa>     # jeder Endpunkt, seine Programme, was er auslässt und warum
```

## Der HTTP-Endpunkt und der Request Shield

Aus, bis er geöffnet wird. Er ist zustandslos (ein POST hinein, eine JSON-Antwort heraus), also kann jeder Server
eines Clusters jede Anfrage beantworten, und ein Load Balancer braucht keine Sticky Sessions.

```ini
# settings/override/tron.ini.append.php
[HTTPSettings]
Enabled=true
SiteAccesses[]
SiteAccesses[]=<ein Besucher-Siteaccess mit RequireUserLogin=false>
AllowedHosts[]
AllowedHosts[]=<host>
```

- Ein globaler URL-Alias `mcp` auf `tron/mcp` ergibt die kurze Adresse `/mcp`.
- Hinter Apache mit PHP-FPM den Header weitergeben: `SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1`.
- Hinter dem [Request Shield](request-shield.md) die Beispielregeln `extension/tron/doc/request-shield/tron.rules` neben
  die Regeldatei der Site kopieren (`settings/request-shield/`), `include tron.rules` in diese Datei schreiben und
  prüfen:

  ```bash
  <php> extension/exp_request_shield/bin/request-shield check settings/request-shield/request-shield.rules
  <php> extension/exp_request_shield/bin/request-shield test  settings/request-shield/request-shield.rules
  ```

  Die drei Regeln `TRON-POST`, `TRON-ORIGIN` und `TRON-NOCHECK` öffnen `/mcp`, `**/tron/mcp` und, seit 0.0.0.22, die
  benannten Endpunkte `**/tron/mcp/*` für POST, ohne Origin und ohne die Browserprüfung; diese Aufrufer prüft Tron
  selbst (Token, Origin-Liste, Host-Liste, Größe des Bodys, Richtlinien). Eine Site, die das Beispiel vor 0.0.0.22
  kopiert hat, ergänzt `**/tron/mcp/*` in den drei Zeilen ihrer Kopie, und ein Endpunkt mit eigenem `Path` braucht
  auch diesen Pfad dort.

| Status | Bedeutung |
|---|---|
| 200 | die JSON-RPC-Antwort |
| 202 | eine Benachrichtigung, angenommen |
| 400 | eine nicht unterstützte `MCP-Protocol-Version` |
| 401 | kein Token, oder ein fehlerhaftes, unbekanntes, abgelaufenes oder widerrufenes, oder ein deaktivierter Benutzer |
| 403 | ein fremder `Origin`, oder ein Benutzer ohne `tron/use` oder ohne die Richtlinie eines benannten Endpunkts |
| 404 | der Endpunkt ist für diesen Siteaccess aus, oder der benannte Endpunkt ist unbekannt oder abgeschaltet |
| 405 | kein POST (Tron bietet keinen Event-Stream); mit einer `reference`: der Request Shield, siehe oben |
| 413, 415, 421 | der Body ist zu groß, nicht `application/json`, oder der Host steht nicht in `AllowedHosts[]` |

Ein Token wird nie in einer URL angenommen. Von Hand, mit curl:

```bash
URL=https://<host>/tron/mcp/editor
AUTH="Authorization: Bearer $(cat ~/.config/tron/agent-editor.token)"
curl -s -X POST "$URL" -H "$AUTH" -H 'Content-Type: application/json' -H 'Accept: application/json, text/event-stream' \
     -d '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-11-25","capabilities":{},"clientInfo":{"name":"curl","version":"1"}}}'
curl -s -X POST "$URL" -H "$AUTH" -H 'Content-Type: application/json' -H 'MCP-Protocol-Version: 2025-11-25' \
     -d '{"jsonrpc":"2.0","id":2,"method":"tools/list"}' | jq -r '.result.tools[] | "\(.name)\t\(.annotations.readOnlyHint)"'
```

## Programme

Tron liefert zweiundzwanzig Programme mit; Extensions fügen eigene hinzu. Ein Benutzer sieht nur, was der Endpunkt, die
Scopes des Tokens und seine Richtlinien erlauben. Der vollständige Index der Werkzeuge ist `extension/tron/doc/tools.md`;
jedes neuere Programm hat seine eigene Seite unter `extension/tron/doc/programs/` (Englisch).

| Programm | Tut |
|---|---|
| `tron` | der Kern: wer bin ich, Status, Pipes aus Units, Probeläufe (`tron_plan`) und ihr Anwenden (`tron_apply`), die Rechteprüfung, Agentenregeln, das Aktivitätsjournal |
| `centre` | Tickets, Karten und Entscheidungen: anlegen, ändern, kommentieren, verschieben, schließen, verknüpfen, auflisten, wöchentliche Entscheidungsrunde |
| `katalyst` | Hosting-Pakete, Dienste und Bestellungen, nur lesend, ohne personenbezogene Daten (nur wo die Katalyst-Extension aktiv ist) |
| `search` | die Suche der Installation als der Benutzer: Volltext mit Filtern, Sortierung, Seiten, Facetten; der Indexzustand |
| `content` | Entwürfe und Versionen, wie ein Redakteur arbeitet: anlegen, Felder setzen (Rich Text aus Markdown), über die Workflows veröffentlichen, verwerfen; jede Änderung zuerst ein Probelauf |
| `node` | ein Knoten mit einfachen Attributwerten, ein Teilbaum, eine Suche, die Versionen |
| `class` | Inhaltsklassen: die Liste, eine Klasse mit ihren Attributen, der Unterschied zwischen zweien; die Änderungen des Klasseneditors an einem Klassenentwurf, Datenentfernung nur als geplante Änderung |
| `user` | Benutzergruppen und Konten, soweit der Benutzer sie lesen darf, E-Mail maskiert, nie ein Passwort-Hash |
| `richtext` | Text, Markdown oder HTML zu Rich-Text-XML mit dem Parser der Installation |
| `seo` | Inhalte ohne Meta-Titel |
| `translation` | die Inhaltssprachen, Inhalte ohne Übersetzung |
| `ini` | der Wert einer Einstellung und die Datei, die ihn liefert, der Unterschied zwischen Siteaccesses oder Dateien |
| `tpl` | die Override-Kette einer View oder eines Templates, die Syntaxprüfung, der Text eines Templates |
| `layout` | Exponential Layouts: Layouts, Zonen, Blöcke, Regeln und Blocktypen lesen und wie der Layout-Editor bauen: anlegen, kopieren, Zonen verknüpfen, Blöcke hinzufügen, veröffentlichen, Regeln anlegen und einschalten, löschen; jede Änderung zuerst ein Probelauf |
| `role` | die Richtlinien und Zuweisungen einer Rolle, Benutzer nach Login oder Name |
| `skill` | geprüfte Ketten von Units als Werkzeuge und Prompts: Katalog, ausführen, entwerfen, prüfen, abzweigen |
| `system` | die ganze Installation über allgemeine Werkzeuge: Fetch-Funktionen, Operatoren, Modul-Views, freigegebene Befehle, der API-Katalog |
| `web` | öffentliche Webadressen unter einem SSRF-Schutz und robots.txt: Seiten als Text, Links, Metadaten, Feeds |
| `browser` | Headless-Browser als Jobs in einer Warteschlange: Screenshots hell und dunkel, das DOM, Konsolenfehler, Barrierefreiheit, Abläufe |
| `validate` | HTML, CSS, JSON, XML, YAML, INI, Templates, PHP, Links, Barrierefreiheit, Formate und SEO, in einem Ergebnisformat |
| `diff` | Text- und strukturierte Diffs (JSON, XML, INI, YAML, Klassen, Layouts, Inhaltsversionen), ein Drei-Wege-Merge |
| `api` | die REST- und GraphQL-APIs der Installation, freigegebene HTTP-Anfragen mit Probelauf, ein HTTP-Inspektor |

**Ein eigenes Programm.** `tron/program.json` in eine beliebige Extension legen und `tronProgram` implementieren:

```
extension/myext/tron/program.json          {"name": "myext", "class": "myextTronProgram", "version": "1.0.0.0", "requires": "0.0.0.1"}
extension/myext/classes/myexttronprogram.php
```

`register()` fügt Werkzeuge mit `tronTool::define()` hinzu: ein Name unter dem Präfix des Programms, eine Beschreibung,
die Richtlinie (`array( 'myext', 'read' )`), ein Handler und entweder ein JSON-Eingabeschema oder typisierte
PHP-Parameter, aus denen Tron das Schema ableitet (Typen, Pflichtfelder, Standardwerte, Beschreibungen aus dem Docblock,
Backed Enums ab PHP 8.1). `'write' => true` lässt Tron den Audit-Eintrag schreiben, bevor der Handler läuft, und jedes
schreibende Werkzeug braucht einen Probelauf. Nach `ezpgenerateautoloads.php -e` nennt `tron.php status`
`myext ... loaded`.

**Skills** sind geprüfte Ketten von Werkzeugaufrufen, als Daten geschrieben: ein Manifest mit typisierten Parametern,
deklarativen Schritten und dem Schema der Antwort. Sie enthalten keinen Code, laufen als ihr Aufrufer und werden erst
angeboten, wenn ihr Harness bestanden hat und eine Person sie in **Setup > tron > Skills** freigegeben hat. Tron liefert
16 Starter-Pakete mit; eine Extension liefert eigene unter `extension/<ext>/tron/skills/<paket>/`.

## Inhalte anlegen, Schritt für Schritt

Das Programm `content` ändert Inhalte so, wie ein Redakteur es tut: zuerst ein Entwurf, Feldwerte darauf, dann die
eigene Veröffentlichungsoperation der Installation, sodass Workflows, Trigger, Namensmuster, URL-Aliase, Caches und der
Suchindex sich genau wie für einen Redakteur in der Administration verhalten. Jeder Schreibvorgang ist zuerst ein
**Probelauf** mit `tron_plan`, der nichts ändert und die genaue Änderung und eine Plan-ID zurückgibt; `tron_apply` mit
dieser Plan-ID macht genau diese Änderung, oder wird abgelehnt, wenn sich zwischendurch etwas geändert hat.

| Werkzeug | Art | Tut |
|---|---|---|
| `content_draft_create` | schreibend | ein neues Objekt einer Klasse unter einem Elternknoten, Version 1 ein Entwurf in einer Sprache, mit Feldwerten |
| `content_version_create` | schreibend | eine neue Entwurfsversion eines bestehenden Objekts (auch eine neue Übersetzung), kopiert aus der aktuellen Version |
| `content_draft_update` | schreibend, idempotent | Feldwerte auf einem der eigenen Entwürfe |
| `content_version_publish` | schreibend | veröffentlicht einen der eigenen Entwürfe über die Operation content/publish |
| `content_draft_discard` | schreibend, destruktiv | entfernt einen der eigenen Entwürfe; ein nie veröffentlichtes Objekt geht mit |
| `content_draft_list` | lesend | die eigenen Entwürfe, neueste zuerst |
| `content_node_update` | schreibend | die Abkürzung: eine neue veröffentlichte Version mit geänderten einfachen Feldern |

Die Aufrufe und Antworten unten sind echt, von einer 6.0.15-Installation mit tron 0.0.0.22 (lange XML-Werte gekürzt).
Im Gespräch bittet man einfach, zum Beispiel: „Schreib unter der Startseite einen kurzen Artikel über unsere
Öffnungszeiten an den Feiertagen, zeig mir den Plan und behalte ihn dann als Entwurf." Der Agent macht die Aufrufe.

**1. Prüfen, wer man ist und was man darf.** `tron_whoami` nennt Benutzer und Scopes. `tron_policy_check` beantwortet,
ob der Benutzer unter einem Knoten anlegen darf, bevor etwas versucht wird (Ziel `"2"`, oder `"2/article"` für eine
Klasse).

**2. Den Entwurf planen.** Rich-Text-Felder nehmen einfachen Text oder `{"format": "markdown" | "html" | "text" |
"xml", "text": "..."}`; der Rich-Text-Parser der Installation wandelt ihn um.

```json
tron_plan {"tool": "content_draft_create", "arguments": {
  "parent_node_id": 2, "class": "article", "language": "eng-US",
  "fields": {"title": "Opening hours over the holidays",
             "intro": {"format": "markdown", "text": "Our office is **closed** from December 24 to January 1."}}}}
```

```json
{"plan_id": "05777cbb19726f7002c92e16a771e0ac", "tool": "content_draft_create", "expires": "2026-12-25T09:43:55Z",
 "mode": "computed",
 "changes": [
   {"kind": "object", "target": "node 2", "op": "create", "class": "article", "language": "eng-US", "status": "draft"},
   {"kind": "attribute", "field": "title", "type": "ezstring", "from": "", "to": "Opening hours over the holidays"},
   {"kind": "attribute", "field": "intro", "type": "ezxmltext", "from": "",
    "to": "<?xml ...?><section ...><paragraph>Our office is <strong>closed</strong> from December 24 to January 1.</paragraph></section>",
    "source": {"format": "markdown", "text": "Our office is **closed** from December 24 to January 1."}}],
 "summary": {"changes": 3},
 "effects": ["a new article object under node 2 (Websites), version 1 a draft in eng-US owned by you; nothing is published",
             "the new object has no node until its draft is published (content_version_publish)"]}
```

Die Sprache muss eine der Installation sein; eine falsche wird mit der Liste beantwortet (`"languages": ["eng-US",
"ger-DE"]`). Pflichtfelder, die noch leer sind, nennt `effects`.

**3. Den Plan anwenden.** Dasselbe Werkzeug und dieselben Argumente, mit der Plan-ID:

```json
tron_apply {"plan_id": "05777cbb19726f7002c92e16a771e0ac", "tool": "content_draft_create", "arguments": { dieselben }}
```

```json
{"plan_id": "05777cbb19726f7002c92e16a771e0ac", "tool": "content_draft_create", "applied": true,
 "result": {"draft": {"object_id": 62268, "version": 1, "status": "draft", "language": "eng-US",
                      "name": "Opening hours over the holidays", "class": "article", "published": false,
                      "parent_node_ids": [2], "fields": {"title": "Opening hours over the holidays", "intro": "<?xml ...", "body": "..."}},
            "changed": ["intro", "title"]}}
```

Ein Plan wird einmal verwendet, läuft nach fünf Minuten ab (`[PlanSettings] LifetimeSeconds`), gehört seinem Benutzer
und Token und wird mit einem `reason` abgelehnt (`arguments`, `expired`, `used`, `changed`, ...), wenn die Argumente
abweichen oder der Entwurf sich seit dem Probelauf geändert hat.

**4. Weitere Felder auf dem Entwurf setzen.** Markdown-Überschriften, Listen, Links, Fett, Kursiv, Code und Zitate
werden zu Rich Text; Links werden beim Anwenden in die URL-Liste der Installation eingetragen.

```json
tron_plan {"tool": "content_draft_update", "arguments": {"object_id": 62268, "version": 1,
  "fields": {"body": {"format": "markdown",
                      "text": "## Emergencies\n\nCall the on-call line. See [the contact page](https://example.org/contact)."}}}}
```

```json
{"changes": [{"kind": "attribute", "field": "body", "type": "ezxmltext", "from": "<?xml ...?><section .../>",
              "to": "<?xml ...?><section ...><section><section><header>Emergencies</header><paragraph>Call the on-call line. See <link url_id=\"*\">the contact page</link>.</paragraph></section></section></section>"}],
 "effects": ["the draft stays a draft; its name is computed again from the class name pattern"]}
```

Dann `tron_apply` mit dieser Plan-ID. Um den Rich Text zu sehen, bevor er in einen Entwurf geht, gibt
`richtext_convert {"text": "...", "format": "markdown"}` das XML, eine HTML-Vorschau und etwaige Warnungen zurück und
schreibt nichts.

**5. Die eigenen Entwürfe ansehen.** `content_draft_list {}` (oder `{"object_id": 62268}`):

```json
{"total": 1, "offset": 0, "items": [{"object_id": 62268, "version": 1, "status": "draft", "language": "eng-US",
  "name": "Opening hours over the holidays", "class": "article", "published": false, "parent_node_ids": [2]}]}
```

**6. Über die Workflows veröffentlichen.**

```json
tron_plan {"tool": "content_version_publish", "arguments": {"object_id": 62268, "version": 1}}
```

```json
{"changes": [{"kind": "version", "target": "object 62268", "field": "status", "version": 1, "from": "draft", "to": "published"},
             {"kind": "object", "target": "object 62268", "field": "current_version", "from": 1, "to": 1}],
 "effects": ["the installation's content/publish operation runs: workflows and triggers may hold the version (deferred) instead of publishing it",
             "the object gets its node(s) under 2",
             "the object name and URL alias are computed again, view caches cleared and the search index updated"]}
```

`tron_apply` antwortet dann `{"object_id": 62268, "version": 1, "status": "published", "node_id": ...}`, oder
`"status": "deferred"`, wenn ein Workflow die Version zurückhält (Freigabe, zeitgesteuertes Veröffentlichen): Die
Version wartet dann, wie der Workflow entscheidet, und vom Agenten ist nichts weiter nötig. Ein Objekt im Zustand
`review_hold/held` wird nur für Benutzer mit content/publish darauf veröffentlicht.

**7. Oder den Entwurf verwerfen.**

```json
tron_plan {"tool": "content_draft_discard", "arguments": {"object_id": 62268, "version": 1}}
```

```json
{"changes": [{"kind": "version", "target": "object 62268", "op": "delete", "version": 1, "status": "draft"},
             {"kind": "object", "target": "object 62268", "op": "delete", "reason": "it was never published"}],
 "effects": ["the object, which has no published version, is removed with the draft"]}
```

Nach `tron_apply`: `{"object_id": 62268, "version": 1, "discarded": true, "object_removed": true}`. Veröffentlichte
Versionen berührt ein Verwerfen nie.

**Eine bestehende Seite ändern** geht genauso: `content_version_create {"object_id": ..., "language": "ger-DE",
"fields": {...}}` macht einen neuen Entwurf (oder eine neue Übersetzung), kopiert aus der aktuellen Version, dann die
Schritte 4 bis 7. Für eine schnelle Änderung einfacher Felder macht und veröffentlicht `content_node_update
{"node_id": ..., "attributes": {"short_title": "News"}}` eine neue Version in einem geplanten Aufruf.

**Feldwerte.** `ezstring` und `eztext` Text; `ezxmltext` wie oben; `ezinteger`, `ezfloat` Zahlen; `ezboolean`
`true`/`false`; `ezdate`, `ezdatetime` ein Unix-Zeitstempel oder ISO 8601 (`"2026-12-24T18:00:00+01:00"`, `null`
leert); `ezurl` `"https://..."` oder `{"url": "...", "text": "..."}`; `ezemail` eine Adresse; `ezkeyword` eine Liste
oder eine kommagetrennte Zeichenkette; `ezselection` Optionsnamen; `ezobjectrelation` eine Objekt-ID,
`ezobjectrelationlist` eine Liste von IDs. Andere Datentypen (Bilder, Dateien, Matrizen) werden mit der Liste der Typen
abgelehnt, die diese Werkzeuge setzen.

**Wer was darf.** Die Richtlinie öffnet das Werkzeug; die eigene Objektprüfung des Kernels entscheidet jeden Aufruf,
also gelten die Einschränkungen nach Klasse, Sektion, Teilbaum, Elternklasse, Elterntiefe und Sprache von
content/create und content/edit genau wie in der Administration. Ein Entwurf gehört seinem Ersteller: Niemand sonst
ändert, veröffentlicht oder verwirft ihn. Ein Knoten oder Objekt, das der Benutzer nicht lesen darf, antwortet wie ein
fehlendes. Jedes Anwenden läuft als der aufrufende Benutzer, also sind Eigentümer und Ersteller dieser Benutzer, und das
Audit zeigt jeden Probelauf (`dry-run`) und jedes Anwenden (`started`, dann `ok`, mit der Plan-ID).

## Layouts anlegen

Seit tron 0.0.0.23 baut das Programm `layout` Exponential Layouts so, wie der Layout-Editor es tut: zuerst ein
Entwurf, Zonen mit geteilten Layouts verknüpft (Kopf- und Fußbereich), Blöcke mit geprüften Parametern, dann
veröffentlichen; Regeln geben Seiten das veröffentlichte Layout. Jeder Schreibvorgang ist zuerst ein berechneter
Probelauf mit `tron_plan`, angewendet mit `tron_apply`; ein Layout-Schreibvorgang, der direkt ohne seinen Plan
aufgerufen wird, wird abgelehnt. Die Richtlinie ist `explayouts/edit` (Einschränkungen sind erlaubt) für
Schreibvorgänge und `explayouts/read` für die Lesewerkzeuge.

| Werkzeug | Tut |
|---|---|
| `layout_list`, `layout_read` | veröffentlichte Layouts (Entwürfe mit `drafts=true`), ein Layout mit seinen Zonen, Verknüpfungen und Blöcken |
| `layout_block_definitions` | die Blocktypen mit ihren View-Typen, Item-View-Typen und Parametern |
| `layout_rule_list`, `layout_rule_resolve` | die Regeln nach Priorität; welches Layout ein Knoten oder URL-Pfad bekommt, und über welche Regel |
| `layout_create` | ein neues Layout eines Layouttyps (`[LayoutType_*]` in explayouts.ini) als Entwurf, mit seinen Zonen und ohne Blöcke |
| `layout_draft_create` | ein Entwurf eines veröffentlichten Layouts (Blöcke, Parameter und Verknüpfungen kopiert), oder der Entwurf, den es schon hat |
| `layout_draft_publish` | veröffentlicht den Entwurf; er ersetzt das veröffentlichte Layout und behält dessen ID |
| `layout_draft_discard` | *destruktiv*: entfernt den Entwurf; ein nie veröffentlichtes Layout geht mit |
| `layout_zone_link`, `layout_zone_unlink` | eine Zone des Entwurfs zeigt die Blöcke einer Zone eines veröffentlichten geteilten Layouts, oder wieder ihre eigenen |
| `layout_block_add`, `layout_block_update`, `layout_block_move` | ein Block eines Blocktyps in einer Zone; ihn ändern; ihn an eine andere Position oder Zone verschieben |
| `layout_block_remove` | *destruktiv*: der Block, mit den Blöcken darin und seinen Sammlungen |
| `layout_rule_add`, `layout_rule_update` | eine Regel für ein veröffentlichtes Layout (Ziele, Bedingungen, Priorität), abgeschaltet angelegt, außer mit `enabled=true` |
| `layout_rule_enable`, `layout_rule_disable` | schaltet eine Regel ein oder aus |
| `layout_rule_remove` | *destruktiv*: die Regel |

Der Ablauf unten baut eine Landingpage, wie in Trons Anleitung `doc/programs/layout.md`. Auf jedes `tron_plan` folgt
`tron_apply {"plan_id": "<seine Plan-ID>", "tool": "<dasselbe Werkzeug>", "arguments": { dieselben }}`. Im Gespräch
bittet man zum Beispiel: „Bau eine Landingpage für den Frühjahrsverkauf mit dem Kopf- und Fußbereich der Site, einem
Titel und einem Raster der Produkte, und zeig sie unter /Spring-Sale. Zeig mir vorher jeden Plan."

**1. Ansehen, was es gibt.**

```
layout_list              {"shared": true}            -> header_footer (2), prefooter (7)
layout_block_definitions {}                          -> title, list, html ... mit View-Typen und Parametern
layout_rule_resolve      {"path": "Spring-Sale"}     -> das Standardlayout, keine Regel passt
```

**2. Das Layout anlegen**, als Entwurf eines Layouttyps, mit seinen Zonen und ohne Blöcke:

```json
tron_plan {"tool": "layout_create", "arguments": {"identifier": "spring_sale", "name": "Spring sale", "layout_type": "layout_2"}}
-> {"plan_id": "...", "changes": [{"kind": "layout", "op": "create", "target": "layout spring_sale", "status": "draft"},
                                  {"kind": "zone", "op": "create", "zone": "header"}, {"...": "main"}, {"...": "footer"}],
    "effects": ["a new layout draft with the 3 zones of layout_2 and no blocks; no page shows it until it is published and a rule gives it to pages"]}
tron_apply ...
-> {"op": "create", "layout_id": 41, "identifier": "spring_sale", "status": "draft", "layout": {"zones": [ ... ]}}
```

**3. Kopf- und Fußbereich** mit dem geteilten Layout verknüpfen, damit die Seite die der Site hat:

```json
tron_plan {"tool": "layout_zone_link", "arguments": {"layout_id": 41, "zone": "header", "shared_layout": "header_footer"}}
tron_plan {"tool": "layout_zone_link", "arguments": {"layout_id": 41, "zone": "footer", "shared_layout": "header_footer"}}
```

**4. Blöcke hinzufügen** in die Hauptzone. View-Typen und Parameter werden gegen den Blocktyp geprüft; ein unbekannter
Parameter wird mit der Liste der bekannten abgelehnt, und ein Knotenparameter muss ein Knoten sein, den der Benutzer
lesen darf:

```json
tron_plan {"tool": "layout_block_add", "arguments": {"layout_id": 41, "zone": "main", "definition": "title", "name": "Hero",
           "parameters": {"title": "Spring sale", "level": 1}}}
tron_plan {"tool": "layout_block_add", "arguments": {"layout_id": 41, "zone": "main", "definition": "list", "view_type": "grid",
           "parameters": {"parent_node": 61, "columns": 3}}}
```

`layout_block_move {"block_id": ..., "position": 1}` (oder `"zone"`) verschiebt einen Block, `layout_block_update`
ändert ihn, `layout_block_remove` entfernt ihn.

**5. Veröffentlichen.** Der Plan sagt, was was ersetzt und welche eingeschalteten Regeln das Layout zu zeigen beginnen:

```json
tron_plan {"tool": "layout_draft_publish", "arguments": {"layout_id": 41}}
-> {"changes": [{"kind": "layout", "op": "publish"}], "effects": ["the draft becomes the published layout (id 41)"]}
```

**6. Eine Regel anlegen, prüfen, einschalten.** Eine Regel wird abgeschaltet angelegt, außer mit `enabled=true`:

```json
tron_plan {"tool": "layout_rule_add", "arguments": {"layout_id": 41, "targets": [{"type": "path", "value": "Spring-Sale"}]}}
-> ... {"op": "add", "rule_id": 12, "enabled": false}
layout_rule_list {"layout_id": 41}
tron_plan {"tool": "layout_rule_enable", "arguments": {"rule_id": 12}}
layout_rule_resolve {"path": "Spring-Sale"}          -> spring_sale über Regel 12
```

**Später ändern.** `layout_draft_create {"layout_id": 41}` macht einen Entwurf des veröffentlichten Layouts mit seinen
Blöcken und Verknüpfungen; den Entwurf ändern, dann veröffentlichen oder mit `layout_draft_discard` verwerfen. Das
veröffentlichte Layout behält seine ID, also zeigen die Regeln weiter darauf.

**Layouts löschen und kopieren (tron 0.0.0.24).** Vier weitere Schreibvorgänge, jeder wieder `tron_plan`, dann
`tron_apply`:

| Werkzeug | Tut |
|---|---|
| `layout_copy` | ein veröffentlichtes Layout als neuer Entwurf mit neuem Bezeichner und Namen kopiert (Zonen, Verknüpfungen, Blöcke, Parameter, Sammlungen; nicht seine Regeln) |
| `layout_update` | benennt den Entwurf des Layouts um (der Bezeichner ändert sich nie) |
| `layout_shared_set` | markiert den Entwurf als geteilt oder nicht geteilt; nicht geteilt wird abgelehnt, solange Zonen anderer Layouts darauf verweisen |
| `layout_delete` | *destruktiv*: entfernt das Layout endgültig, veröffentlichte Zeile und Entwurf, mit Zonen, Blöcken, Parametern, Übersetzungen und Sammlungen |

```json
tron_plan {"tool": "layout_copy", "arguments": {"layout_id": 41, "new_identifier": "summer_sale", "name": "Summer sale"}}
tron_plan {"tool": "layout_delete", "arguments": {"layout_id": 41}}
-> error: The layout 'spring_sale' is given to pages by the rule(s) 12: give them another layout (layout_rule_update),
   remove them, or delete with with_rules=true to remove them in the same plan
tron_plan {"tool": "layout_delete", "arguments": {"layout_id": 41, "with_rules": true}}
-> {"changes": [{"kind": "rule", "op": "remove", "target": "rule 12"},
                {"kind": "layout", "op": "delete", "layout_id": 41, "status": "published", "zones": 3, "blocks": 2,
                 "parameters": 5, "translations": 0, "collections": 1, "items": 3}],
    "effects": ["the layout spring_sale is removed for good (published 41); ...",
                "the pages of the enabled rule(s) 12 get the next matching rule's layout, or the default layout"]}
```

Der Probelauf des Löschens nennt alles, was geht, mit Anzahlen, und jede Regel und Verknüpfung, die das Layout hält.
Er wird abgelehnt, solange Regeln auf das Layout zeigen (`with_rules=true` entfernt sie im selben Plan), solange Zonen
anderer Layouts darauf verweisen (`unlink_zones=true` löst sie im selben Plan) und für das Rückfall-Layout des
Resolvers (`DefaultLayout` in explayouts.ini). Um nur einen Entwurf zu verwerfen und das veröffentlichte Layout zu
behalten, dient `layout_draft_discard`. Das Paket `layouts-and-blocks` (0.0.0.3) bringt die planenden Skills
`layout.copy` und `layout.delete` mit.

**Was abgelehnt wird.** Nur ein Entwurf ändert sich: Zonen und Blöcke werden nie auf die veröffentlichten Zeilen
geschrieben, und ein Layout ohne Entwurf wird mit dem Hinweis beantwortet, einen anzulegen. Die Blöcke eines
veröffentlichten geteilten Layouts werden nicht direkt geschrieben (stattdessen das geteilte Layout als Entwurf
bearbeiten), und eine mit einem geteilten Layout verknüpfte Zone hat keine eigenen Blöcke zum Hinzufügen, Verschieben
oder Entfernen. Regelziele sind `path`, `path_prefix` (ein URL-Alias ohne führenden Schrägstrich), `path_info_prefix`,
`path_regex`, `node`, `subtree`, `route`, `module` und `module_view`; Bedingungen sind `siteaccess`, `class`,
`content_type`, `query_parameter`, `route_parameter` und `time`. Eine Regel zeigt nur auf ein veröffentlichtes Layout.
Ein Plan wird abgelehnt, wenn jemand seit dem Probelauf das Layout oder die Regeln geändert hat: neu planen.

**Skills.** Das Paket `layouts-and-blocks` (0.0.0.2) hat Skills für diese Schritte (`layout.new`,
`layout.draft-start`, `layout.zone-link`, `layout.block-add`, `layout.publish`, `layout.rule-for-path`,
`layout.rule-switch-on`). Jeder führt seinen Schreibschritt nur als Probelauf aus und antwortet mit dem Plan; der
Aufrufer wendet ihn mit `tron_apply` an.

## Was einen Agenten in Schach hält

| Ebene | Schutz |
|---|---|
| Benutzer | ein Agent ist ein echter, eigener Benutzer der Installation |
| Rollen und Richtlinien | Modul `tron`: `use`, `admin`, `tokens`, `audit`, `users`, `centre_read`, `centre_write`, `centre_decide`, `katalyst_read`, `katalyst_detail` und die Funktionen, die Programme nennen, dazu die des Kernels (content/create, content/edit, ...); Tron hat kein eigenes Rechtesystem |
| Tokens | nur Hash gespeichert, Vergleich in konstanter Zeit, Ablauf, Scopes, die nur einengen, Widerruf ab der nächsten Anfrage; ein deaktivierter Benutzer stoppt alle seine Tokens |
| Endpunkte | ein benannter Endpunkt bietet nur seine Programme und Werkzeuge und kann eine eigene Richtlinie verlangen |
| Probeläufe | jeder Schreibvorgang kann zuerst geplant werden; das Anwenden macht genau die geplante Änderung oder nichts |
| Transporte | HTTP aus, bis es pro Siteaccess eingeschaltet wird; Origin-Freigabeliste (leer: jede Browseranfrage abgelehnt), Host-Freigabeliste, nur JSON, eine Größengrenze, die Prüfung der Protokollversion |
| Audit | jedes `tools/call`, `resources/read`, `prompts/get`, jede abgelehnte Anmeldung und jede Token-Aktion, in der Tabelle `tron_audit` und/oder der Datei `var/log/tron-audit.log`; Geheimnisse maskiert; ein Schreibvorgang wird abgelehnt, wenn sein Eintrag nicht geschrieben werden kann |
| Antworten | dem Agenten als Daten erklärt, nicht als Anweisungen; interne Fehler sagen nur „internal error"; Antworten über `ResponseMaxBytes` werden mit einem Hinweis gekürzt |

Tron speichert nie ein Token im Klartext, nimmt nie eines in einer URL an, zeigt nie ein Werkzeug, das der Benutzer
nicht aufrufen darf, führt nie einen Schreibvorgang ohne Audit-Eintrag aus und ändert nie eine Kernel-Tabelle außerhalb
der eigenen APIs des Kernels.

## Setup > tron in der Administration

| Seite | Richtlinie | Tut |
|---|---|---|
| Dashboard | `tron/admin` | Version, Programme und ihr Zustand, Werkzeuge, aktive Tokens, die Aufrufe des letzten Tages nach Ergebnis, die Zugangswege |
| Tokens | `tron/tokens` | erzeugen (einmal angezeigt), erneuern, widerrufen; Liste nach Benutzer und Zustand |
| Programme und Werkzeuge | `tron/admin` | jedes Programm und Werkzeug mit seiner Richtlinie und den Rollen, die sie erteilen, ein Schalter für jedes, und die benannten Endpunkte |
| Audit | `tron/audit` | neueste zuerst, Filter nach Ergebnis, Transport, Programm und Benutzer, ein Live-Tail |
| Einstellungen | `tron/admin` | `tron.ini`, wie der Siteaccess sie liest, mit Links in den INI-Editor |

Token- und Schalteraktionen fragen zuerst „Bestätigen Sie, dass Sie es sind". Die Seiten haben einen hellen und einen
dunklen Modus und sind ins Englische und Deutsche übersetzt.

## Einstellungen

`extension/tron/settings/tron.ini.append.php` enthält die Standardwerte; überschreiben in
`settings/override/tron.ini.append.php` oder pro Siteaccess, oder mit [`exp:ini`](exp-ini-befehl.md). Jeder Schlüssel:
`extension/tron/doc/configuration.md`.

| Gruppe | Schlüssel | Standard | Bedeutung |
|---|---|---|---|
| `ServerSettings` | `Title`, `Instructions` | Exponential tron, leer | der Servertitel und zusätzliche Anweisungen in `initialize` |
| | `PageSize`, `ResponseMaxBytes` | 100, 200000 | Einträge pro Listenseite; längere Antworten werden mit Hinweis gekürzt |
| `ProgramSettings` | `ExtensionScan`, `Disabled[]` | enabled, keine | in den aktiven Extensions nach Programmen suchen; auszulassende Programme (nie der Kern) |
| `AuditSettings` | `Sinks[]`, `FilePath` | database, `var/log/tron-audit.log` | `database` und/oder `file` |
| `TokenSettings` | `DefaultLifetimeDays`, `MaxLifetimeDays` | 90, 365 | Lebensdauer der Tokens |
| `PlanSettings` | `LifetimeSeconds` | 300 | wie lange der Plan eines Probelaufs angewendet werden kann |
| `StdioSettings` | `AllowLoginOption` | disabled | `enabled` (in einem Override) erlaubt `serve --user=<login>` ohne Token |
| `HTTPSettings` | `Enabled`, `SiteAccesses[]` | false, keine | der Endpunkt antwortet mit 404, bis er für einen aufgeführten Siteaccess `true` ist |
| | `AllowedOrigins[]`, `AllowedHosts[]` | keine | Browser-Origins (leer lehnt jede Anfrage mit `Origin` ab); ausgelieferte Hostnamen |
| | `MaxBodyBytes` | 1048576 | größere Bodys bekommen 413 |
| `Endpoint_<id>` | `Enabled`, `Title`, `Instructions`, `Path`, `Policy`, `Programs[]`, `Tools[]` | `editor`, `ops` abgeschaltet | [benannte Endpunkte](#benannte-endpunkte) |
| `CentreSettings` | `Backend`, `Lanes[]`, `Boards[]` | auto; inbox, next, doing, waiting, done; beliebig | das Board des Programms centre |

## Die Kommandozeile

```bash
<php> extension/tron/bin/php/tron.php <befehl> --siteaccess=<sa> [optionen]
```

| Befehl | Tut |
|---|---|
| `serve --token-file=<d> [--endpoint=<id>]` | der stdio-MCP-Server (`TRON_TOKEN` geht auch) |
| `install [--dry-run]` | legt die fehlenden Tabellen an (idempotent) |
| `status` | Programme, Werkzeuge, Tabellen und Endpunkte; Exit 1, wenn etwas nicht stimmt |
| `endpoints` | der Standard- und jeder benannte Endpunkt: Zustand, Pfad, Richtlinie, Programme, Anzahl Werkzeuge, was er auslässt und warum |
| `endpoint:alias <id>` | legt den URL-Alias eines Endpunkts mit eigenem `Path` an |
| `token:create --token-file=<aussteller> --user=<login> --name=<wofür> [--days=<n>] [--scopes=a,b] [--out=<datei>]` | ein Token, einmal angezeigt oder mit 0600 geschrieben |
| `token:list [--user=<login>]` | Tokens mit Zustand, Ablauf und letzter Nutzung, nie das Geheimnis |
| `token:revoke <id oder präfix>` | widerruft sofort |
| `audit:tail [--limit=50] [--user=<login>]` | die neuesten Audit-Einträge |
| `call <werkzeug> --token-file=<d> [--json='{...}']` | ein Werkzeugaufruf als der Benutzer des Tokens, über den vollen Weg aus Rechten, Schema und Audit |

`call` ist der schnellste Weg, ein Werkzeug von der Shell aus zu probieren, Probeläufe eingeschlossen:

```bash
<php> extension/tron/bin/php/tron.php call tron_plan --siteaccess=<sa> --token-file=$HOME/.config/tron/agent-editor.token \
    --json='{"tool":"content_draft_create","arguments":{"parent_node_id":2,"class":"folder","fields":{"name":"Drafts"}}}'
```

Exit-Codes: 0 PASS, 1 FAIL, 2 Aufruffehler. `bin/php/tron-schema.php` schreibt und prüft `share/db_schema.dba`;
`bin/php/tron-skills.php` prüft, probiert, führt aus und gibt Skills frei.

## Cluster, mehrere Sites und Hosting

- **Mehrere Siteaccesses** einer Installation teilen Trons Tabellen (Tokens, Audit), wenn sie eine Datenbank teilen; die
  Einstellungen, Endpunkte eingeschlossen, können pro Siteaccess verschieden sein.
- **Mehrere Installationen** betreiben je ihr eigenes Tron; ein Agent bekommt einen MCP-Server-Eintrag pro Installation
  (`tron-shop`, `tron-docs`), und der Client hält ihre Werkzeuge über den Servernamen auseinander.
- **Cluster.** HTTP ist zustandslos: keine Sticky Sessions. Tron auf jedem ausliefernden Knoten installieren und
  aktivieren, bevor Verkehr ihn erreicht (`tron.php install` einmal, auf der gemeinsamen Datenbank).
- **Hosting.** Entweder stdio über SSH in einem privaten Netz (nichts lauscht, das Token bleibt auf dem Knoten) oder
  öffentliches HTTPS mit Tokens hinter einem Load Balancer. Über Velocity dauert eine HTTP-Anfrage etwa 120 ms (Median).

## Kompatibilität

| | |
|---|---|
| Exponential | der 6.x-Kernel; erprobt auf 6.0.15 |
| PHP | 7.4 bis 8.6, jede Version getestet |
| Datenbanken | MySQL, MariaDB, PostgreSQL, SQLite, Oracle, Microsoft SQL Server und MongoDB, jede in der CI mit der ganzen Testsuite auf der Datenbank erprobt; dazu jede andere Datenbank mit Kernel-Treiber und Schema-Handler |
| Laufzeiten | Apache mit PHP-FPM und Velocity erprobt; nginx mit PHP-FPM sollte funktionieren |
| MCP | 2025-11-25, 2025-06-18, 2025-03-26, 2024-11-05 |

Auf der Roadmap, ohne Datum: Anmeldung mit OAuth 2.1, Tokens in Selbstbedienung, Ratenbegrenzung, Streaming mit
Fortschritt und Abbruch, und Änderungsbenachrichtigungen.

### Datenbanken

Tron legt seine Tabellen in der Datenbank der Installation ab und arbeitet über den Kernel: Der Treiber des Kernels
führt jede Anweisung aus, und die Schemaschicht des Kernels legt die Tabellen aus einer einzigen, von der Datenbank
unabhängigen Datei an, `extension/tron/share/db_schema.dba`. Tron läuft also überall, wo Exponential läuft. Die sieben
meistgenutzten Datenbanken sind bei jeder Änderung erprobt, jede in einem eigenen CI-Lauf, der das Schema installiert
und die ganze Testsuite auf der Datenbank ausführt:

| Datenbank | `DatabaseImplementation` | Erprobt |
|---|---|---|
| MySQL | `mysqli` | MySQL 8.4 in der CI |
| MariaDB | `mysqli` | MariaDB 11.4 in der CI |
| PostgreSQL | `postgresql` | PostgreSQL 17 in der CI; echte Installationen |
| SQLite | `sqlite3` | SQLite 3 in der CI |
| Oracle | `oracle` (Erweiterung ezoracle) | Oracle Database Free 23 in der CI |
| Microsoft SQL Server | `sqlserver` | SQL Server 2022 in der CI |
| MongoDB | `mongodb` | MongoDB 7 in der CI; die MongoDB-Demodatenbank |

`tron.php install` übergibt die fehlenden Tabellen dem Schema-Handler der Datenbank der Installation (InnoDB-Tabellen
auf MySQL, Sequenzen auf Oracle, IDENTITY-Spalten auf SQL Server, Collections mit eindeutigen Indizes auf MongoDB) und
nennt die Datenbank, ihren Handler und ob sie Transaktionen hat. Ein Upgrade behält vorhandene Tabellen. MongoDB hat
keine Transaktionen; ein Probelauf schreibt dort die geänderten Zeilen gleich danach zurück. Einzelheiten: Trons
`doc/compatibility.md`.

## Fehlersuche

Jede Diagnose mit `tron.php status` und `tron.php audit:tail --limit=20` beginnen.

| Symptom | Abhilfe |
|---|---|
| „Running scripts as root may be dangerous" | `--allow-root-user` anhängen, auch im `serve`-Befehl des Clients |
| `serve` endet mit „does not hold the policy tron/use" | der Rolle des Benutzers `tron/use` geben, ohne Einschränkung |
| `serve` endet mit „missing tables" | `tron.php install` |
| `serve --user=...` abgelehnt | ein Token verwenden (`--token-file`, `TRON_TOKEN`); `--user` braucht `[StdioSettings] AllowLoginOption=enabled` |
| HTTP 404 | `[HTTPSettings] Enabled` und `SiteAccesses[]`, ein benannter Endpunkt ohne `Enabled=enabled`, oder diesem Knoten fehlt Tron |
| HTTP 403 an einem benannten Endpunkt | dem Benutzer fehlt die `Policy` des Endpunkts |
| HTTP 405 mit einer `reference` | der Request Shield: `tron.rules` einbinden (0.0.0.22 oder neuer für `/tron/mcp/<id>`) |
| HTTP 401, obwohl das Token über stdio funktioniert | Apache verwirft `Authorization`: weitergeben |
| Ein Werkzeug fehlt | `tron_status` nennt die ausgelassenen Werkzeuge und warum: der Endpunkt, Rollen, Scopes, Schalter |
| `Unknown tool: <name>` | das Werkzeug gehört nicht zu diesem benannten Endpunkt |
| Ein Inhaltswerkzeug sagt, die Sprache gehöre nicht zur Installation | ein Locale aus der Liste in der Antwort verwenden |
| `tron_apply` mit `changed` abgelehnt | der Entwurf hat sich seit dem Probelauf geändert: neu planen |
| `content_version_publish` antwortet `deferred` | ein Workflow hält die Version zurück (Freigabe, zeitgesteuertes Veröffentlichen); sie erscheint, wenn der Workflow es entscheidet |
| Eine Rollenänderung wird nicht gesehen | den Client neu starten: stdio behält seine Antworten für den Prozess |
| Ein Schreibvorgang mit „audit log is unavailable" abgelehnt | die Audit-Tabelle oder -Datei ist für diesen Prozess nicht beschreibbar |

## Changelog und weiterführende Seiten

- Release-Notizen: [github.com/se7enxweb/tron/releases](https://github.com/se7enxweb/tron/releases), und pro Version im
  Paket unter `extension/tron/doc/changelog/` (0.0.0.20 benannte Endpunkte und Annotationen, 0.0.0.21 die Programme
  content, class, user, richtext, seo und translation, 0.0.0.22 die Request-Shield-Regeln für benannte Endpunkte, 0.0.0.23 Layouts bauen mit dem Programm `layout`, 0.0.0.24 Layouts löschen, kopieren, umbenennen und teilen).
- Trons eigene Dokumentation, im Paket und auf [github.com/se7enxweb/tron](https://github.com/se7enxweb/tron)
  (Englisch): `README.md`, `doc/index.md`, `doc/connect-a-client.md`, `doc/endpoints.md`, `doc/dry-run.md`,
  `doc/programs/content.md`, `doc/programs/layout.md`, `doc/tokens.md`, `doc/permissions.md`, `doc/troubleshooting.md`.
- Der Community-Artikel in eZpedia: [Exponential Tron](https://ezpedia.exponential.earth/en/exp/exponential_tron)
  (Englisch).
- [KI-Provider, die Jobwarteschlange und MCP](../../hilfe/integratoren/ki-jobwarteschlange-und-mcp.md) (für
  Integratoren), [Eine Schnittstelle für einen Agenten wählen](../../hilfe/ki-agenten/agentische-ablaeufe/eine-schnittstelle-waehlen.md).
- [Der Request Shield](request-shield.md), [Velocity-Webserver](velocity-webserver.md),
  [Einstellungen auf der Kommandozeile ändern: exp:ini](exp-ini-befehl.md).
