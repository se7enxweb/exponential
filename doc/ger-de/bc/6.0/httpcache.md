# Der rollenabhängige HTTP-Cache

Lesen Sie diese Seite, wenn Sie ganze Seiten nicht nur anonymen, sondern auch angemeldeten Besuchern aus einem Cache
ausliefern möchten, oder wenn Sie einen Header `X-Exp-Cache` sehen und wissen möchten, was er bedeutet. Der
rollenabhängige HTTP-Cache hält ganze gerenderte Seiten pro Berechtigungskontext und liefert sie aus, bevor der Kernel
startet. Er ist standardmäßig ausgeschaltet (`settings/httpcache.ini`, `Enabled=disabled`); nichts ändert sich, bis Sie
ihn einschalten.

## Kurz gesagt

| | |
|---|---|
| Was sich geändert hat | Neuer Cache `httpcache.ini`; früher Ausstieg `kernel/private/classes/httpcache/ezphttpcacheearlyexit.php`; Velocity liefert dieselben Einträge aus seinem Serverprozess aus. |
| Wer betroffen ist | Niemand, bis `Enabled=enabled` gilt. Dann: Websites mit einer anderen Sitzungsspeicherung als Dateien und Templates, die persönliche Daten ausgeben. |
| Wie Sie es prüfen | `curl -sI https://your-host/ \| grep -i x-exp-cache` zeigt `HIT`, `STALE`, `MISS (reason)` oder `BYPASS (reason)`, sobald er eingeschaltet ist. |
| Wie Sie ihn einschalten | Folgen Sie den drei Schritten unter „Einschalten“. |
| Seiten, die die eigenen Daten des Mitglieds zeigen | `Scope=anonymous` cacht nur anonyme Besucher; siehe „Nur anonyme Besucher“. |

## Was er tut

Eine Inhaltsansicht (`content/view`, jeder URL-Alias) wird nach dem Rendern gespeichert, geschlüsselt nach Schema,
Host, Siteaccess, Pfad und dem **Berechtigungskontext** des Besuchers:

- **anonym** — ein Kontext für alle, die nicht angemeldet sind;
- **Rollenkontext** — geteilt von allen Benutzern mit denselben Rollen und denselben Einschränkungen der
  Rollenzuweisung, sodass sich tausend Mitglieder eine Kopie jeder Seite teilen;
- **privater Kontext** — ein Benutzer allein, wenn eine Richtlinie `content/read` davon abhängt, wer er ist (`Owner`,
  `ParentOwner`, `Group`, `ParentGroup`, `User_Section`, `User_Subtree`).

Die nächste Anfrage nach derselben Seite im selben Kontext wird aus dem Speicher beantwortet:

- unter Apache oder php-fpm von `kernel/private/classes/httpcache/ezphttpcacheearlyexit.php`, eingebunden aus
  `config.php`, vor dem Autoloader, den INI-Dateien und der Datenbank;
- unter Exponential Velocity vom Serverprozess selbst (`Q.web.appCache`, von `exp:velocity` geschrieben), bevor ein
  Worker geweckt wird.

Beide verwenden dieselbe Klasse, `ezpHttpCacheContract`, daher berechnen sie dieselben Schlüssel und liefern dieselben
Bytes aus. Das Formular-Token des Besuchers wird aus der gespeicherten Seite entfernt und bei jedem Treffer das eigene
des Besuchers wieder eingesetzt.

## Gemessen auf einer Referenzinstallation (2026-09-26, eine Inhaltsseite, 8 gleichzeitig)

| | Treffer | Vollständiges Rendern |
|---|---|---|
| Apache, anonym | 508 Anfr./s, p50 14 ms | 28 Anfr./s, p50 220 ms |
| Apache, angemeldet | 484 Anfr./s, p50 15 ms | 4,3 Anfr./s, p50 1,86 s |
| Velocity, anonym | 1392 Anfr./s, p50 4 ms | — |
| Velocity, angemeldet | 1156 Anfr./s, p50 5 ms | 4,3 Anfr./s, p50 1,84 s |

## Einschalten

```ini
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
Enabled=enabled
```

Dann:

1. **Binden Sie den frühen Ausstieg aus `config.php` ein** (Apache, php-fpm, FrankenPHP):

   ```php
   if ( is_file( __DIR__ . '/kernel/private/classes/httpcache/ezphttpcacheearlyexit.php' ) )
       require __DIR__ . '/kernel/private/classes/httpcache/ezphttpcacheearlyexit.php';
   ```

2. **Halten Sie Sitzungen in Dateien, die jeder Server lesen kann.** Der frühe Ausstieg findet den Besucher über die
   Sitzungsdatei, die das Sitzungs-Cookie nennt; er kann nicht Redis oder eine Datenbank fragen. Jeder Server, der einen
   gecachten Siteaccess ausliefert, muss dasselbe Verzeichnis verwenden — der Pool von Apache und Velocity
   (`[PHPSettings] IniOptions[]=session.save_path=0;0660;<dir>` in `velocity.ini`). Ein Server, dessen
   Sitzungsspeicherung sich von der unterscheidet, die der Cache verzeichnet hat, speichert für angemeldete Besucher
   nichts und sagt das in `X-Exp-Cache`. Das gilt für ein Redis-Ziel ebenso wie für einen Dateipfad (ab 2026-12-10):
   Zuvor wurde ein für Redis-Sitzungen geschriebener Vertrag, dessen Pfad leer ist, von jedem Server mit
   Dateisitzungen überschrieben, und angemeldete Besucher wurden für anonyme gehalten. Um die Speicherung absichtlich
   zu ändern, verschieben Sie `contract.php` zur Seite; die nächste Anfrage schreibt einen neuen.

3. **Starten Sie Velocity neu** (`exp:velocity restart`), damit es die Kernel-Klassen lädt und den Cache fragt.

Die erste Anfrage auf einem gecachten Siteaccess schreibt die Konfiguration, die der frühe Ausstieg liest
(`var/<site>/cache/exphttpcache/contract.php`, mit einem erzeugten Schlüssel).

## Einstellungen

Datei `settings/httpcache.ini`, Block `[HttpCacheSettings]`, Geltungsbereich: Installation. Überschreiben in
`settings/override/httpcache.ini.append.php`.

| Einstellung | Standard | |
|---|---|---|
| `Enabled` | `disabled` | Solange ausgeschaltet, wird nichts gespeichert oder ausgeliefert. Das Ausschalten wirkt bei der nächsten Anfrage, die den Kernel erreicht. |
| `Scope` | `all` | `all`: jeder Besucher, in seinem Berechtigungskontext. `anonymous`: nur Besucher, die nicht angemeldet sind; siehe „Nur anonyme Besucher“ unten. |
| `CachedSiteAccesses[]` | `site` | Siteaccesses, zugeordnet nach Host (map), nach URI (`element`, `map`) oder nach `host_uri`; siehe „Welcher Siteaccess“ unten. |
| `MaxAge` | `3600` | Längste Lebensdauer einer Seite, auch wenn nichts sie leert. Ein `cache_ttl` eines Templates verkürzt sie; `cache_ttl=0` hält die Seite heraus, wie beim View-Cache. |
| `StaleWhileRevalidate` | `60` | Eine abgelaufene (nicht geleerte) Seite wird als `STALE` ausgeliefert, während eine Anfrage sie neu rendert. |
| `ClientStaleWhileRevalidate` | `0` | Sekunden, die als `stale-while-revalidate=<n>` im öffentlichen `Cache-Control` einer Antwort an einen anonymen Besucher gesendet werden: Ein Browser oder ein vorgeschalteter Cache (ein CDN) darf sofort mit seiner abgelaufenen Kopie antworten, während er die neue holt. Nie bei einer privaten Antwort gesendet, nie über das eigene Ablaufdatum einer Seite hinaus (`{cache_until()}`). `0` sendet nichts. |
| `ClientStaleIfError` | `0` | Dasselbe als `stale-if-error=<n>`: Die abgelaufene Kopie darf verwendet werden, solange dieser Server ausfällt. |
| `ContentChangePurges` | `all` | `all`: Jede Inhaltsänderung leert jede Seite. `tags`: nur Seiten, die die geänderten Objekte, Knoten, Elternknoten zeigen, und Seiten mit Abfrageblöcken. |
| `QueryStringParameters[]` | keine | Seiten, die mit einem anderen Query-Parameter angefragt werden, werden nicht gecacht. |
| `TagHeader` | `disabled` | Die Leerungs-Tags jeder Seite in einem Header, für einen vorgeschalteten Proxy, der leert, oder beim Debuggen: `xkey` (xkey-vmod von Varnish), `Surrogate-Key` (Fastly), `Cache-Tag` (Cloudflare). Standardmäßig aus: Die Tags nennen interne IDs. `ProxyHeaders=enabled`, die Einstellung davor, bedeutet weiterhin `xkey`. |
| `APCu` | `enabled` | Häufig genutzte Einträge in APCu vor den Dateien. |
| `MaxBodySize` | 2 MB | Größere Seiten werden nicht gespeichert. |
| `SharedStateDir` | leer | Mehrere Webserver: wo jedes Leeren geteilt wird, damit es die Seiten aller Server erreicht; leer = die gemeinsame Platte des DFS-Cluster-Handlers, auf einem einzelnen Server nichts; `disabled` = nie. Siehe „Mehrere Webserver“ unten. |
| `SharedStateCacheTime` | `2` | Sekunden, die jeder Server den gemeinsamen Zustand in APCu hält, bevor er die Datei erneut liest; `0` liest sie bei jedem Lookup. Braucht `APCu=enabled` und APCu in PHP. |

## Nur anonyme Besucher (`Scope=anonymous`)

Ein Rollenkontext wird von jedem Mitglied mit denselben Rollen geteilt. Das ist richtig für Seiten, die allen dasselbe
zeigen, und falsch für Seiten, die die eigenen Daten des Mitglieds zeigen: ein Kopfbereich mit seinem Namen und seinen
Benachrichtigungen, die Abstimmungsschaltflächen einer Nachrichtenseite, die auf `diggClone` aufbaut. Mit dem
Standardumfang würde Mitgliedern einer Rolle die Seite geantwortet, die das Rendern für ein anderes Mitglied gespeichert
hat. Eine solche Website kann ihre anonymen Besucher trotzdem aus dem Cache bedienen (ab 6.0.15, 12.12.2026):

```ini
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
Enabled=enabled
Scope=anonymous
```

- **Wer beantwortet wird.** Nur eine Anfrage ohne angemeldete Sitzung: kein Cookie `is_logged_in` (das Cookie, das der
  Kernel für jeden angemeldeten Besucher für HTTP-Caches setzt, dasselbe, bei dem Velocitys Antwort-Cache und das
  Lese-Replikat aussetzen), und entweder kein Sitzungscookie oder eine Sitzung, in der niemand angemeldet ist (ein
  Warenkorb, eine Einstellung). Eine Sitzung, die der frühe Ausstieg nicht lesen kann (ein anderer Sitzungs-Handler als
  Dateien oder der Redis-Handler von PHP), ist wie bisher ein Fehltreffer.
- **Angemeldete Besucher gehen immer vorbei.** Der frühe Ausstieg und Velocity beantworten sie nie (`MISS (signed in,
  Scope=anonymous)` in der Statistik), und der Kernel speichert nie eine Seite, die er für sie gerendert hat, oder für
  eine Anfrage mit `is_logged_in`, was auch immer das `cache_ttl` der Seite sagt: `X-Exp-Cache: BYPASS (signed in,
  Scope=anonymous)` mit `Cache-Control: private, no-store`, sodass auch kein vorgeschalteter Proxy- oder Browser-Cache
  sie behält. Es werden keine Benutzereinträge geschrieben, und Modul-Views, die Seiten für eine Sitzung behalten
  (`noteModuleView()`), speichern nichts.
- **Unverändert.** Schlüssel, Leerungen, Ablauf (`MaxAge`, `cache_ttl`, `{cache_until()}`), `StaleWhileRevalidate`, das
  `public, max-age` und `ETag` einer Antwort an einen anonymen Besucher und ihr `Vary: Accept-Encoding, Cookie`, sodass
  vorgeschaltetes nginx und Velocity wie bisher auseinanderhalten, was sie nach Cookie behalten.
- **Das Umschalten** zwischen `all` und `anonymous` schreibt `contract.php` bei der nächsten Anfrage eines gecachten
  Siteaccess neu; die für Rollenkontexte behaltenen Seiten werden nicht mehr ausgeliefert und verschwinden mit der
  nächsten Leerung oder Garbage Collection.
- **Mehrere Server mit anderer Sitzungsspeicherung** (ein FPM-Pool mit Redis-Sitzungen neben einem mit Dateien): Der
  Server, der den Vertrag behält, den ein anderer geschrieben hat, schreibt trotzdem den Umfang hinein, und nichts
  sonst, sodass der frühe Ausstieg und Velocity jedes Servers dem Umfang der Einstellungen folgen.
- **Setup > Systeminformationen** zeigt den Umfang in den Einstellungen des Kastens HTTP-Cache.

Zum Prüfen: Ein anonymes Neuladen sagt `X-Exp-Cache: HIT`; angemeldet sagt jede Seite `BYPASS (signed in,
Scope=anonymous)` und nie `HIT`.

## Welcher Siteaccess, welches Schema und welcher Host

Der frühe Ausstieg und Velocity antworten, bevor der Kernel läuft, daher ermitteln sie Siteaccess, Schema und Host
selbst, aus Werten, die der Kernel in `contract.php` schreibt:

- **Siteaccess** (`ezpHttpCacheContract::resolveSiteAccess()`): die Regeln von `eZSiteAccess::match()` auf den
  Einstellungen von `site.ini` ohne Overrides der Siteaccesses -- `StaticMatch`, dann `MatchOrder` mit `uri`
  (`URIMatchType` `element` oder `map`), `host` (`HostMatchType=map`) und `host_uri` (`HostUriMatchMapItems`, jede
  Methode der Host-Zuordnung), dann `DefaultAccess`. Eine Anfrage, die eine Regel erreicht, der er nicht folgen kann
  (`port`, `servervar`, `index`, die Typen `text` und `regexp`, ein Name, den der Kernel normalisieren würde), wird
  nicht früh ausgeliefert. `/bold_ger/kontakt` auf einer Website mit `MatchOrder=uri;host` ist `bold_ger`, wie beim
  Kernel.
- **Schema und Host** (`ezpHttpCacheContract::requestOrigin()`): wie `eZSys::hostname()` und `eZSys::isSSLNow()` --
  `X-Forwarded-Host`, dann `Host`; `HTTPS`, der Port gegenüber `SSLPort`, `X-Forwarded-Proto`, `X-Forwarded-Port`,
  `X-Forwarded-Server`. Hinter einem Load Balancer, der TLS beendet und an `exp:8080` weiterleitet, wird eine Seite für
  `https://www.example.org/...` gehalten, die Adresse, die der Besucher angefragt hat, und darunter wiedergefunden. Der
  frühe Ausstieg liest `$_SERVER`; der Serverprozess von Velocity braucht eine Engine, die die Anfrage-Header übergibt
  (Exponential Velocity v0.0.4.35 oder neuer), und verfehlt sonst hinter einem Load Balancer.
- **`RemoveSiteAccessIfDefaultAccess` und `PathPrefix`** brauchen nichts Eigenes. Eine Seite wird unter der
  vollständigen Anfrage-URI gehalten, wie der Besucher sie gesendet hat, daher sind `/kontakt` (der
  Standard-Siteaccess, dessen Name in Links weggelassen wird) und `/bold_ger/kontakt` zwei Einträge, jeder über die URI
  wiedergefunden, die ihn erzeugt hat; `PathPrefix` ändert, welchen Knoten eine URI zeigt, nicht unter welchem
  Siteaccess oder welcher URI die Seite gehalten wird.

Der Kernel speichert eine Seite nur, wenn diese den Siteaccess, das Schema und den Host ergeben, mit denen er die Seite
gerendert hat (sonst `X-Exp-Cache: BYPASS (siteaccess not known before the kernel)` oder
`BYPASS (scheme or host not known before the kernel)`). Eine Regel, der hier anders gefolgt wird, kostet ein Rendern,
nie eine Seite eines anderen Siteaccess, Schemas oder Hosts.

## Wann Seiten geleert werden

- **Ein Bearbeiten, Veröffentlichen, Verschieben, Verstecken oder Löschen** — das Leeren des View-Caches, das der
  Kernel bereits durchführt, löst `content/cache` aus; mit `ContentChangePurges=all` verschwindet jede Seite, mit `tags`
  die Seiten, die mit dem Geänderten getaggt sind: die Tags, die der HTTP-Cache von Ibexa leert, `l`, `pl` und `rl` jedes
  Knotens, `c` und `r` jedes Objekts. Die eigenen Seiten von Exponential tragen kein Tag `r` oder `rl`; diese beiden
  leeren Seiten, die eine Erweiterung auf die Ibexa-Art damit getaggt hat (`ezpHttpCacheListener::addTags()`). Die
  Leerung gehört diesem Cache allein: An einen vorgeschalteten Proxy wird nichts gesendet (`TagHeader` zeigt die Tags
  nur an). Mehr als 10000 innerhalb von `MaxAge` geleerte Tags leeren stattdessen jede Seite, damit der Zustand, den
  jeder Lookup liest, klein bleibt. Skripte und Cronjobs leeren ebenfalls (`eZScript` hängt die Listener an).
- **Layout-Editor** — jede erfolgreiche schreibende Anfrage an ein Modul `explayouts*` leert jede Seite. Layout-Blöcke
  taggen die Seite mit jedem Element, das sie zeigen, und bei Abfrageblöcken mit `dq`, das jede Inhaltsänderung leert.
- **Rollen, Richtlinien, Zuweisungen** — jeder Kontext ändert sich (eine neue Generation).
- **Die eigenen Daten eines Benutzers** — der Kontextdatensatz dieses Benutzers wird vergessen.
- **Setup > Caches, `bin/php/ezcache.php`** — „HTTP-Cache (rollenabhängige Seiten)“, `--clear-id=exphttpcache` und mit
  `--clear-tag=content` oder `template`.

Was eine Seite sonst zeigt, wird beim Rendern getaggt, das Pagelayout eingeschlossen: `fetch( 'content', 'list' )` und
`list_count` der Kinder eines Elternknotens taggen `pl<parent>` (jede Änderung an einem davon leert sie), tiefere
`tree`-Fetches taggen `dq`, und `fetch( 'content', 'node' )` taggt `l<node>`. Auflistungen innerhalb einer
Inhaltsansicht, die aus dem View-Cache kommt, werden nicht erneut geholt und folgen dem View-Cache: Die Seite wird
geleert, wenn dieser View-Cache geleert wird. Operatoren, die Inhalte auf andere Weise lesen, werden nicht getaggt,
deshalb bleibt `ContentChangePurges=all` der Standard; `tags` ist für Installationen, die ihre Templates kennen.

### Mehrere Webserver (ein Cluster)

Jeder Webserver hält seine eigenen gecachten Seiten (`var/<site>/cache/exphttpcache/`). In einem Cluster kann eine
Änderung auf jedem von ihnen gemacht werden, und das Leeren muss die Seiten aller Server erreichen. Deshalb wird jedes
Leeren (Tags oder alle Seiten) zusätzlich in eine Zustandsdatei geschrieben, die alle Server sehen, und jeder Lookup
liest diese Datei neben seiner eigenen: Eine auf einem Server geleerte Seite ist ab der nächsten Anfrage auf jedem
Server veraltet. Geteilt werden nur die Zeitpunkte des Leerens; jeder Server behält seine eigene Generation, die
Kontext-Schlüssel seiner Seiten ändern sich also nicht.

`httpcache.ini [HttpCacheSettings] SharedStateDir` sagt, wo:

```ini
# leer (Standard): mit dem DFS-Cluster-Dateihandler
# (file.ini [ClusteringSettings] FileHandler=eZDFSFileHandler) der Ordner
# exphttpcache auf dessen gemeinsamer Platte ([eZDFSClusteringSettings] MountPointPath);
# auf einem einzelnen Server ändert sich nichts
SharedStateDir=
# ein Ordner, den jeder Server eingebunden hat (absolut oder relativ zur Installation)
SharedStateDir=/mnt/shared/mysite/exphttpcache
# nie: das Leeren jedes Servers bleibt sein eigenes
SharedStateDir=disabled
```

Es kostet je Lookup einen weiteren kleinen Dateizugriff auf der gemeinsamen Platte. Der eigene Antwort-Cache von
Exponential Velocity nimmt dann die gemeinsame Datei als Generationsmarke, sodass ihn ein Leeren auf einem anderen
Server ebenfalls erreicht.

**Den gemeinsamen Zustand in APCu halten** (seit dem 24. November 2026). Eine gemeinsame Platte über das Netz kostet
jeden Lookup einen Umlauf, und eine langsame oder hängende Platte würde jede Seite aufhalten. `SharedStateCacheTime`
(Standard `2`) hält den Zustand, den jeder Server gelesen hat, so viele Sekunden in APCu: Eine Anfrage je Server liest
die Datei, wenn es Zeit ist, die anderen antworten mit dem zuletzt gelesenen Zustand. Ein Leeren auf einem anderen
Server erreicht diesen also innerhalb dieser Sekunden; ein Leeren auf diesem Server gilt hier sofort. `0` liest die
Datei wie zuvor bei jedem Lookup. Es braucht `APCu=enabled` in `httpcache.ini` und die Extension APCu in PHP; ohne
APCu liest jeder Lookup die Datei.

```ini
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
SharedStateCacheTime=5
```

## Sehen, was er tut

- Jede Antwort sagt `X-Exp-Cache: HIT`, `STALE`, `MISS (reason)` oder `BYPASS (reason)`. Unter Velocity sagt eine
  Seite, die vom eigenen Antwort-Cache des Servers beantwortet wird (anonyme Besucher), außerdem `X-Cache: HIT`; ihr
  `X-Exp-Cache` ist das mit ihr gespeicherte, oft `MISS` vom Rendern, das beide Caches gefüllt hat.
- Eine Seite aus dem Cache geht mit `Cache-Control: public, max-age=300` (weniger, wenn die Seite früher abläuft) und
  einem `ETag` hinaus; eine Anfrage mit diesem `ETag` in `If-None-Match` wird mit `304 Not Modified` beantwortet.
  Angemeldete Besucher erhalten `private, no-cache, must-revalidate`. Ab 6.0.15 (2026-12-10) sendet das Rendern, das
  eine Seite für anonyme Besucher ohne Sitzung speichert (`X-Exp-Cache: MISS`), dieselben Header `Cache-Control`,
  `ETag` und `Vary` statt des `no-cache` des Kernels und seines `Expires` in der Vergangenheit. Ein Proxy oder Browser
  davor, der diese erste Kopie behält, behält sie damit als cachebar und prüft sie gegen den Cache. Ein Rendern, das
  nicht gespeichert wird oder für einen angemeldeten Benutzer oder eine Sitzung gespeichert wird, behält die Header
  des Kernels.
- **Setup > Systeminformationen** hat einen Kasten „HTTP-Cache (rollenabhängig)“: Trefferquote über alle Server, warum
  Anfragen verfehlt haben, Einträge, Plattenbelegung, Benutzerkontexte, die letzte Leerung, die Einstellungen und
  Schaltflächen, um alles zu leeren, tote Einträge zu entfernen und die Zähler zurückzusetzen.
- Der Cronjob-Teil `cache_cleanup` entfernt abgelaufene, geleerte und verwaiste Dateien
  (`cronjobs/httpcache_cleanup.php`). Eine abgelaufene Seite bleibt auf der Platte, bis dieselbe Adresse wieder
  angefragt wird. Lassen Sie den Teil deshalb täglich auf jedem Webserver mit diesem Cache laufen, einmal je
  var-Verzeichnis: `php runcronjobs.php -s <Siteaccess> cache_cleanup`. Ohne ihn wächst das Verzeichnis mit jeder je
  besuchten Adresse. Ab 6.0.15 (2026-12-30) prüft das Aufräumen zuerst das Dateidatum und entfernt alte Einträge, ohne
  sie zu öffnen. `[HttpCacheCleanupSettings]` in `httpcache.ini` begrenzt einen Lauf: `MaxFilesPerRun`, `MaxRunTime`
  (1800 Sekunden) und `MaxLoad`. Ein Lauf, der eine Grenze erreicht, endet zwischen zwei Einträgen, und der nächste
  macht dort weiter. Noch gültige Seiten und Seiten, die währenddessen geschrieben werden, bleiben.

## Was nie gecacht wird

POST und andere Schreibvorgänge; unter `Scope=anonymous` alles für einen angemeldeten Besucher; Antworten außer 200;
Antworten, die ein eigenes Cookie setzen; Seiten mit einem nicht
erlaubten Query-String; Seiten, deren Template `cache_ttl=0` setzt; Siteaccesses, die nicht in `CachedSiteAccesses`
stehen oder über eine Regel gefunden werden, die sich vor dem Kernel nicht ermitteln lässt; alles, was keine
Inhaltsansicht ist; eine Anfrage, die ein vorgeschaltetes [request-shield](https://github.com/cjw-network/request-shield)
als nicht für einen Cache markiert hat (`REQUEST_SHIELD=allow-uncached`: ein erfundener Pfad oder Parameter); eine Seite,
die den Debug-Bericht ihrer Anfrage trägt (die Leiste Exp Debug oder der klassische Bericht,
`X-Exp-Cache: BYPASS (debug report)`): Ihre Zeiten, Abfragen, Meldungen und die eigene Panelhöhe des Betrachters gehören
zu dieser Anfrage, und ein nach IP angezeigter Bericht würde sonst jeden erreichen, der den anonymen Kontext teilt.

## Besucher, denen die Debug-Leiste gezeigt wird

Ein Besucher, dem die Leiste Exp Debug nach Adresse gezeigt wird ([DebugSettings] `DebugByIP=enabled`,
`DebugIPList[]`, mit `DebugOutput=enabled`), wird ebenfalls aus diesem Cache beantwortet, mit der Leiste der
Ausgabe, die die Seite gespeichert hat:

- Der Kernel speichert die Seite, die ein solcher Besucher sieht, **ohne** die Leiste, unter einem eigenen Kontext
  dieses Besuchers (sein Rollenkontext und seine Benutzer-ID), und die Leiste daneben in einer Datei, die nur der
  Eigentümer lesen darf (0600: Sie enthält SQL, Einstellungen und Meldungen). Die Leiste gehört zum Eintrag: Dieselben
  Tags leeren sie, und die Aufräumroutine entfernt sie.
- Bei der nächsten Anfrage setzen der frühe Ausstieg (Apache) oder der Worker von Velocity die Seite und diese Leiste
  zusammen. Der erste Chip der Leiste zeigt **Aus dem Cache**, sein Titel, wann die Seite gespeichert wurde und wie
  lange ihre Ausgabe dauerte, und der Link **Jetzt erzeugen** fordert eine vollständige Ausgabe an. Der Chip der
  Seitenzeit zeigt die Zeit dieser Antwort; jeder Reiter beginnt mit „Aus der Ausgabe um 12:03:15 (41 ms)“, der
  Reiter Zeiten mit der Zeit dieser Anfrage. Alle anderen Werte jedes Reiters sind die der Ausgabe, unverändert. Der
  Datenblock (`#exp-debug-data`) sagt dasselbe: `served.by` ist `cache`, `served.render_time` und `served.stored_at`
  beschreiben die Ausgabe, `summary.time` ist die Zeit dieser Antwort.
- Eine Seite, die der Kernel erzeugt hat, zeigt **Erzeugt** und im Titel des Chips den Grund: noch keine Seite im
  Cache, die Seite wurde geleert, oder eine vollständige Ausgabe wurde angefordert. Eine solche Seite wird wieder
  gespeichert, mit ihrer Leiste.
- Eine veraltete Seite bekommt ein solcher Besucher nie: Im Zeitfenster von stale-while-revalidate erhält er eine
  frische Ausgabe.

**Der Schalter für die vollständige Ausgabe** ist der View-Parameter `(exp_render)/full`, an jede Adresse angehängt:
`/fitness/(exp_render)/full`, `/(exp_render)/full` für die Startseite, `/content/view/full/89/(exp_render)/full`.
Der Kernel nimmt ihn aus der Adresse, bevor irgendetwas sie liest: Er erreicht nie einen URL-Alias, die
View-Parameter, den Content-View-Cache, einen Schlüssel eines cache-block, ein Template oder einen Link der Seite, und
der Schlüssel des HTTP-Caches enthält ihn nie. Er bedeutet nur für einen Besucher etwas, dem die Leiste gezeigt wird;
für alle anderen ist die Adresse die Seite ohne ihn. Eine mit dem Schalter erzeugte Seite hat den Link
**Zurück zur Ansicht aus dem Cache**.

Der Serverprozess von Velocity, der diesen Cache vor einem Worker fragt, kennt die Adresse des Besuchers nicht: Für
einen Benutzer, der Seiten mit der Leiste hat, überlässt er die Anfrage einem Worker, der mit der Adresse noch einmal
fragt („debug viewer, address not known here“). Besucher, denen die Leiste nur nach Benutzer-ID gezeigt wird
(`DebugByUser`), werden wie bisher erzeugt.

## Mit vorgeschaltetem request-shield

[request-shield](https://github.com/cjw-network/request-shield) läuft vor dem Kernel. Seit 6.0.15 gehört es zur
Standardinstallation: Die Erweiterung `exp_request_shield` bringt es mit, und ihr Hook in `config.php` (in
`config.php-RECOMMENDED`, **oberhalb** des frühen Ausstiegs; eine aktualisierte Installation fügt die Zeile selbst ein)
führt es unter PHP-FPM vor dem frühen Ausstieg aus, sodass auch zwischengespeicherte Seiten geschützt sind
([Request Shield](../../funktionen/6.0/request-shield.md), [Request Shield (BC)](request-shield.md)). Sein eigener
HTTP-Cache bleibt unter Exponential 6 aus — dieser hier ist der Seiten-Cache —, und beide arbeiten zusammen:

- **Nie behalten:** Eine Anfrage, die request-shield als `allow-uncached` markiert (ein Pfad oder Query-Parameter
  außerhalb seiner cachebaren Definition), wird beantwortet und nie gespeichert: Zufällige Adressen können den Cache
  nicht füllen (`X-Exp-Cache: BYPASS (request-shield: not for a cache)`).
- **Weniger Schlüssel:** Mit `cache-ignore utm_* gclid …` nimmt request-shield Tracking-Parameter aus `REQUEST_URI`,
  bevor der frühe Ausstieg läuft, sodass ein Kampagnenlink derselbe Eintrag wie die Seite ist.
- **Aus der Seite ohne erfundenen Parameter beantwortet:** Mit `set cache-unknown-query hit-only` nennt request-shield in
  `REQUEST_SHIELD_CACHE_LOOKUP` die Adresse, aus der eine Anfrage mit einem Parameter, den kein Schlüssel enthält,
  beantwortet werden darf. Der frühe Ausstieg übernimmt sie nur, wenn sie den eigenen Pfad der Anfrage nennt und genau
  die eigenen Parameter der Anfrage, die `QueryStringParameters[]` aufführt, in beliebiger Reihenfolge
  (`X-Exp-Cache: HIT (request-shield lookup)`); ein Shield, dessen `cache-query` einen davon auslässt, erhält einen
  Fehltreffer, nie eine andere Seite einer Liste. Für die eigene Adresse der Anfrage wird nichts gespeichert, die
  Antwort sagt `Cache-Control: private`, sodass auch ein vorgeschalteter Proxy keine behält, und eine abgelaufene Seite
  wird als `STALE` ausgeliefert, ohne dass der Lookup ihre Erneuerung übernimmt.
- **Seine Statistik** liest `X-Exp-Cache` (HIT, STALE, MISS, BYPASS, jeweils eventuell gefolgt von einem Grund in
  Klammern): die Antwortzeiten nach Treffer und Fehltreffer in seinem Dashboard.

**Unter Velocity** antwortet der Serverprozess aus diesem Cache vor einem Worker und damit vor request-shield, das im
Worker aus der Datei läuft, die der Hook in `EXP_REQUEST_PREPEND_FILE` nennt, zu Beginn von `index.php`: Es sieht
die Adresse so, wie der Besucher sie gesendet hat, ohne
`cache-ignore` und ohne `REQUEST_SHIELD_CACHE_LOOKUP`, daher spart dort keines von beiden ein Rendern. Der frühe
Ausstieg läuft in einem Worker überhaupt nicht. Was gilt, ist **Nie behalten**: Der Listener, der die Seite speichert,
läuft im Worker nach request-shield, daher wird eine Seite mit `allow-uncached` auch unter Velocity nicht gespeichert.
Velocity behält in einem persistenten Worker Einträge von `$_SERVER`, deren Name mit `REQUEST_` beginnt, von einer
Anfrage zur nächsten; schalten Sie request-shield mit `set mode off` aus (es setzt `REQUEST_SHIELD` weiterhin bei jeder
Anfrage), nicht durch Entfernen des Hooks, sonst behält ein Worker das `allow-uncached` der letzten Anfrage und
speichert nichts, bis er neu gestartet wird.

## Header, die eine Erweiterung einer Seite hinzufügt

Eine aus diesem Cache beantwortete Seite wird ohne den Kernel zusammengesetzt, aus den mit ihr gespeicherten Headern:
dem Inhaltstyp und den Sicherheits-Headern. Ein Header, den eine Erweiterung für eine Seite hinzufügt (zum Beispiel eine
Inhaltslizenz als `Link` und `X-Content-License`), würde bei jedem Treffer fehlen. Ab dem 2026-10-11 übergibt der
Listener die Header, die er gleich speichert, an das Filter-Ereignis `httpcache/store/headers`; ein Listener gibt sie
mit seinen eigenen ergänzt zurück:

```ini
# extension/myext/settings/site.ini.append.php
[Event]
Listeners[]=httpcache/store/headers@myExtHttpCacheHeaders::filter
```

```php
class myExtHttpCacheHeaders
{
    public static function filter( array $headers )
    {
        $headers['X-My-Header'] = 'value for this page';
        return $headers;
    }
}
```

Ein Listener, der etwas anderes als ein Array zurückgibt, wird ignoriert. Die Header werden mit dem Eintrag
gespeichert, daher trägt ein Treffer sie wie die gerenderte Seite; halten Sie sie frei von allem Persönlichen, denn
jeder Besucher desselben Berechtigungskontexts erhält dieselbe Kopie. Filter-Ereignisse sind unter
[RAD-Erweiterungspunkte](rad-erweiterungspunkte.md) aufgeführt.

## Sicherheit

- Schlüssel und Kontexte sind HMACs mit einem erzeugten Schlüssel (`secret`, 0600), nie gesendet.
- Ein Besucher mit einem Sitzungs-Cookie, das der Cache nicht auflösen kann, ist ein Fehltreffer, nie die anonyme
  Seite; ein unbekannter Name eines Sitzungs-Cookies ist ein Fehltreffer.
- Ein angemeldeter Besucher erhält nur Seiten seines eigenen Berechtigungskontexts; eine Änderung der Rollen verschiebt
  jeden Benutzer sofort in einen neuen Kontext.
- Formular-Tokens gelten pro Besucher und werden bei jedem Treffer wieder eingesetzt; andere persönliche Daten dürfen
  nicht in einer gecachten Seite stehen — Seiten, die den Namen des Besuchers zeigen, gehören in einen privaten
  Kontext oder aus dem Cache heraus (`cache_ttl=0`).
- Von root geschriebene Dateien (ein Leeren über die CLI) werden dem Besitzer des Cache-Verzeichnisses übergeben,
  sodass der Webserver sie weiterhin aktualisieren kann.

## Dateien

| | |
|---|---|
| `kernel/private/classes/httpcache/ezphttpcachecontract.php` | Schlüssel, Kontexte, Einträge, Zustand, Sitzungen, Platzhalter, Ausliefern; reines PHP |
| `kernel/private/classes/httpcache/ezphttpcacheearlyexit.php` | Der frühe Ausstieg, eingebunden aus `config.php` |
| `kernel/private/classes/httpcache/ezphttpcachelistener.php` | Speichern nach dem Rendern, Leerungen, Datensatz bei der Anmeldung |
| `settings/httpcache.ini` | Einstellungen |
| `cronjobs/httpcache_cleanup.php` | Entfernt tote Einträge |
| `tests/tests/kernel/classes/httpcache/ezpHttpCacheContractTest.php` | Unit-Tests (HC-01 … HC-16) |

## Verwandte Seiten

- [Verhaltensänderungen vom 16. bis 30. September 2026: HTTP-Cache](verhaltensaenderungen-2026-09b.md#http-cache-httpcacheini)
  (Kompression einmal, Header auf gecachten Seiten, Zuordnung der Siteaccesses)
- [Sicherheitsstandards](../../spezifikationen/6.0/sicherheitsvorgaben-2026-09.md)
- [Velocity](../../funktionen/6.0/velocity-server-mit-dauerhaften-workern.md)
- [HTTP-Caching für anonyme Besucher](http-caching.md) und [Cache-Steuerung über die Konsole](cache-konsole.md)
- [Chronik, 16. bis 30. September 2026](../../geschichte/2026/2026-09b.md)
- [Changelog 6.0.15](../../../changelogs/6.0/6.0.15.md)
- [Cache-Leerungen, die Verzeichnisse beiseiteschieben](../../funktionen/6.0/cache-leeren-durch-umbenennen.md)
- [Antwort-Cache von Velocity](../../funktionen/6.0/velocity-antwort-cache.md)
