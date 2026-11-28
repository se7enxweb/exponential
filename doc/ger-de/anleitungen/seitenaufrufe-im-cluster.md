# Seitenaufrufe im Cluster: die Zugriffsprotokolle aller Knoten, auf einem Knoten gezählt

Diese Anleitung ist für Administratoren, die eine Exponential-Installation auf mehreren Webservern (Knoten) hinter
einem Lastverteiler betreiben, oder auf einem Server mit mehreren Webservern davor (Apache, nginx, Velocity), und
Seitenaufrufe zählen wollen, die jeden Besuch enthalten. Sie erklärt, warum der Zähler eines einzelnen Servers dort
Besuche verpasst, wie der Cluster-Betrieb des Aufrufzählers arbeitet, jede Einstellung mit ihrem Vorgabewert, die
beiden Befehle mit ihren Optionen, wie man sie plant (geplante Aufgaben in Plesk, systemd-Timer, cron), wie die
Rotation der Protokolle behandelt wird, was zu prüfen ist, wenn die Zahlen nicht stimmen, und wie man vom Zähler mit
einem Protokoll oder von eigenen Skripten einer Site umsteigt.

Alles hier wurde am Code geprüft: `kernel/classes/viewcount/expviewcountcollector.php`,
`expviewcountconfiguration.php`, `expviewcountlogreader.php`, `expviewcountstate.php`,
`kernel/private/classes/commands/expviewcountcollect.php`, `expviewcountupdate.php`,
`kernel/private/classes/cronjobs/viewcountcollect.php`, `updateviewcount.php`, `settings/logfile.ini` und
`settings/cronjob.ini`. Die Tests sind `tests/tests/kernel/classes/viewcount/expViewCountCollectorTest.php` und
`expViewCountConfigurationTest.php` (ohne Datenbank).

[Anleitungen](README.md) · Davor: [Seitenaufrufe zählen](seitenaufrufe-zaehlen.md) (ein Server) ·
Funktion: [Seitenaufrufe über mehrere Knoten](../funktionen/6.0/seitenaufrufe-ueber-knoten.md) ·
Cluster: [Clustering im Überblick](../funktionen/6.0/clustering-ueberblick.md)

## Inhalt

1. [Kurz gefasst](#kurz-gefasst)
2. [Warum ein Protokoll je Siteaccess Besuche verpasst](#warum-ein-protokoll-je-siteaccess-besuche-verpasst)
3. [Wie der Cluster-Betrieb arbeitet](#wie-der-cluster-betrieb-arbeitet)
4. [Einstellungen](#einstellungen)
5. [Beispiele](#beispiele)
6. [Die Befehle](#die-befehle)
7. [Planen](#planen)
8. [Rotation der Protokolle](#rotation-der-protokolle)
9. [Fehlerbehebung](#fehlerbehebung)
10. [Aktualisieren und umsteigen](#aktualisieren-und-umsteigen)

## Kurz gefasst

- Tragen Sie in `logfile.ini` unter `[ViewCountSettings] Nodes[]` die Knoten ein, die die Installation ausliefern,
  und unter `PrimaryCommand` einen Befehl, der sagt, ob dieser Knoten zählt.
- Nennen Sie jedes Zugriffsprotokoll eines Siteaccess: `[AccessLogFileSettings] StorageDir`/`LogFileName` wie bisher,
  weitere im neuen `LogFiles[]` (eines je Host, oder das Protokoll eines vorgeschalteten Webservers).
- Führen Sie `php runcronjobs.php view_count_nodes` alle 15 Minuten auf jedem Knoten aus. Auf dem zählenden Knoten
  kopiert er die Protokolle aller Knoten (`exp:viewcount:collect`) und zählt die Kopien (`exp:viewcount:update`); auf
  den anderen tut er nichts.
- Jede Kopie hat einen eigenen Fortsetzungsstand, also wird keine Zeile doppelt gezählt, und ein Knoten, der übernimmt,
  macht dort weiter, wo der andere aufgehört hat.
- Ohne `Nodes[]` ändert sich nichts: der Zähler liest die Protokolle des Knotens, auf dem er läuft, wie immer.

## Warum ein Protokoll je Siteaccess Besuche verpasst

Der Zähler (`updateviewcount.php`, `exp:viewcount:update`) liest ein Zugriffsprotokoll ab der Stelle, an der sein
letzter Lauf aufgehört hat, und addiert die gefundenen Seitenaufrufe in `ezview_counter`. Vor 6.0.15 las er ein
Protokoll, das des Knotens, auf dem er lief:

- **Mehrere Knoten.** Hinter einem Lastverteiler schreibt der Webserver jedes Knotens sein eigenes Protokoll. Ein
  Zähler auf einem Knoten sieht die Anfragen der anderen nie: bei einer Gewichtung von 100 zu 10 fehlte etwa jeder
  elfte Aufruf, und alle, solange der erste Knoten außer Betrieb war.
- **Mehrere Hosts.** Hosting-Oberflächen wie Plesk schreiben ein Protokoll je Domain
  (`/var/www/vhosts/system/<domain>/logs/`). Ein Siteaccess unter mehreren Domains hat mehrere Protokolle.
- **Mehrere Webserver.** Ein vorgeschalteter Server (Velocity, nginx) beantwortet einen Teil der Anfragen selbst und
  schreibt sein eigenes Protokoll; die Protokolle des Webservers dahinter enthalten diese Anfragen nicht.
- **Den Zähler auf jedem Knoten laufen zu lassen** hilft nicht: jeder Knoten zählt sein Protokoll, aber alles geht in
  eine Datenbank, und ohne die Protokolle zusammenzubringen, lässt sich nicht sicherstellen, dass jede Zeile genau
  einmal gezählt wird.

## Wie der Cluster-Betrieb arbeitet

```text
 Knoten web1                      Knoten web2 (zählender Knoten, PrimaryCommand Exit 0)
 /var/log/.../access_log ───────► MirrorDir/web1/var/log/.../access_log ─┐
                                  MirrorDir/web2/var/log/.../access_log ─┼─► exp:viewcount:update ─► ezview_counter
 eigenes Protokoll von web2 ────►                                       ─┘   ein Fortsetzungsstand je Kopie
```

Ein Lauf des Cronjob-Teils `view_count_nodes` (oder der beiden Befehle) tut Folgendes:

1. **Wer zählt.** `PrimaryCommand` wird ausgeführt. Exit 0: dieser Knoten zählt. Exit 1: ein anderer zählt; der Lauf
   endet ohne etwas zu tun. Jeder andere Exit-Code: keine Antwort; der Lauf schlägt fehl, damit es auffällt (er zählt
   weder überall noch nirgends). Leer: dieser Knoten zählt (ein fest eingestellter zählender Knoten).
2. **Übergabe des Stands** (`exp:viewcount:collect`). Die Fortsetzungsstände (`StateDir`) und die Kopien
   (`MirrorDir`) jedes anderen Knotens werden übernommen, wo sie neuer sind (`rsync --update`). Es zählt immer nur ein
   Knoten, also ist die neueste Kopie die richtige. So macht ein Knoten nach einem Failover dort weiter, wo der andere
   aufgehört hat.
3. **Kopieren** (`exp:viewcount:collect`). Jedes eingestellte Protokoll jedes Knotens wird nach
   `MirrorDir/<Knoten>/<vollständiger Pfad des Protokolls>` kopiert. Die eigenen Protokolle kopiert PHP: an ein
   gewachsenes Protokoll wird angehängt, ein rotiertes oder ersetztes (andere erste Zeile, oder kürzer als die Kopie)
   wird neu kopiert. Die Protokolle eines entfernten Knotens kopiert `rsync -t --inplace` über `RemoteShell`, das nur
   Geändertes überträgt. Die rotierten Kopien (`RotatedSuffixes[]`) kommen daneben. Ist ein Knoten oder Protokoll
   nicht erreichbar, ist das eine Warnung; der nächste Lauf holt es nach.
4. **Zählen** (`exp:viewcount:update`). Jeder Siteaccess liest die Kopien seiner Protokolle, jede mit eigenem
   Fortsetzungsstand (`StateDir`, eine JSON-Datei je Kopie). Eine Zeile zählt einmal, für den Siteaccess, zu dem sie
   gehört.

### Warum nichts doppelt gezählt wird, wenn der Stand umzieht

Ein Fortsetzungsstand erkennt sein Protokoll an Inode und Gerät und an einem Hash der ersten Zeile. Inode und Gerät
gehören zu einem Dateisystem: auf einem anderen Knoten hat dieselbe Kopie andere Nummern. Vor 6.0.15 hielt der Leser
ein solches Protokoll für rotiert und las es von der ersten Zeile an neu (auf kracker.org kamen so am 26. November
2026 einmal 5.689 Aufrufe hinzu, bevor ein Skript die Inodes von Hand anpasste). Jetzt erkennt der Leser das
Protokoll auch an seiner ersten Zeile: gleiche erste Zeile und mindestens so lang wie die Fortsetzungsstelle ist
dasselbe Protokoll auf einem anderen Datenträger (das Ereignis `moved`), und der Lauf macht an der Stelle weiter. Der
Stand einer Kopie unterhalb von `StateDir` ist außerdem nach ihrem Pfad dort benannt, nicht nach dem Pfad der
Installation, sodass dieselbe Stand-Datei auf jedem Knoten passt, auch wenn die Installationen in verschiedenen
Ordnern liegen.

## Einstellungen

Alle in `logfile.ini`. Tragen Sie sie in `settings/override/logfile.ini.append.php` ein (alle Siteaccesses) oder in
einem Siteaccess (`settings/siteaccess/<name>/logfile.ini.append.php`) für dessen eigene Protokolle.

### [AccessLogFileSettings]

| Einstellung | Vorgabe | Wirkung |
|---|---|---|
| `StorageDir`, `LogFileName` | leer | Das erste Zugriffsprotokoll des Siteaccess, wie bisher. |
| `LogFiles[]` | leer | **Neu.** Weitere Zugriffsprotokolle des Siteaccess: andere Hosts, ein anderer Webserver. Ein relativer Pfad liegt unterhalb der Installation. Jedes Protokoll hat einen eigenen Fortsetzungsstand. |
| `SitePrefix[]`, `PathPrefix[]`, `Host`, `Port`, `Hosts[]` | wie bisher | Unverändert; sie gelten für jedes Protokoll des Siteaccess. |

### [ViewCountSettings]

| Einstellung | Vorgabe | Wirkung |
|---|---|---|
| `Nodes[]` | leer | **Neu.** Die Knoten, die die Installation ausliefern, unter den Namen, mit denen `RemoteShell` sie erreicht, dieser Knoten darunter. Leer: Betrieb mit einem Knoten, die Protokolle werden gelesen, wo sie liegen. |
| `NodeName` | leer (kurzer Hostname) | **Neu.** Der Name dieses Knotens in `Nodes[]`. |
| `MirrorDir` | leer (`StateDir/nodes`) | **Neu.** Wo die Kopien liegen: `MirrorDir/<Knoten>/<Pfad des Protokolls>`. Unterhalb von `StateDir` übergibt eine Übergabe beides. |
| `PrimaryCommand` | leer (dieser Knoten zählt) | **Neu.** Ein Shell-Befehl: Exit 0 dieser Knoten zählt, 1 nicht, alles andere keine Antwort (der Lauf schlägt fehl). |
| `RemoteShell` | `ssh -o BatchMode=yes -o ConnectTimeout=10` | **Neu.** Wie die anderen Knoten erreicht werden, von `exp:viewcount:collect` und von rsync (`-e`). |
| `UpdateFollowsCollect` | `disabled` | **Neu.** `enabled`: gezählt wird dort, wo `exp:viewcount:collect` zuletzt als zählender Knoten kopiert hat (seine Notiz `MirrorDir/.collected-by`), statt dass das Zählen selbst `PrimaryCommand` ausführt. Für ein Kopieren als root und ein Zählen als Benutzer der Site, der den Lastverteiler nicht fragen darf. |
| `MarkerMaxAge` | `3600` | **Neu.** Wie alt diese Notiz sein darf, in Sekunden; eine ältere heißt, das Kopieren steht, und es wird nichts gezählt. |
| `StateDir` | leer (`var/<site>/viewcount`) | Die Fortsetzungsstände wie bisher; im Cluster-Betrieb auch die Kopien (`MirrorDir`). |
| `RotatedSuffixes[]` | `.1`, `.1.gz`, `.0` | Die Namen der rotierten Kopie. Werden neben jede Kopie kopiert und nach einer Rotation bis zum Ende gelesen. |
| `SiteAccessList[]`, `AllSiteAccesses`, `MatchSiteAccess`, `LineRegexp`, die Filter | wie bisher | Unverändert. |

### Einstellungen in älterer Form

Bestehende Einstellungen funktionieren ohne Änderung weiter. Eine Einstellung in älterer Form wird für die neue
gelesen und als Hinweis auf eine veraltete Form vermerkt (in der Debug-Ausgabe und als Warnung `deprecated:` von
`exp:viewcount:update`); neue Einstellungen fügen nur Verhalten hinzu:

| Ältere Form | Gelesen als | Hinweis |
|---|---|---|
| `StorageDir` leer, `LogFileName=/ganzer/pfad/access_log` (der Cronjob vor 6.0.15 setzte beides unverändert zusammen) | das Protokoll `/ganzer/pfad/access_log` | ja: `StorageDir` und `LogFileName` trennen, oder `LogFiles[]` verwenden |
| `StorageDir=/var/log/httpd/` (Schrägstrich am Ende) | `/var/log/httpd/<LogFileName>` | nein |
| `updateview.log` des Cronjobs vor 6.0.15 im Protokollordner | die Fortsetzungsstelle des ersten Laufs (Abschnitt 10 von [Seitenaufrufe zählen](seitenaufrufe-zaehlen.md)) | der Lauf meldet es |
| kein `Nodes[]` | Betrieb mit einem Knoten, genau wie bisher | nein |

## Beispiele

### Ein Plesk-Cluster: zwei Knoten, mehrere Domains, Velocity davor

```ini
# settings/override/logfile.ini.append.php
[ViewCountSettings]
SiteAccessList[]
SiteAccessList[]=site
SiteAccessList[]=shop
Nodes[]
Nodes[]=web1
Nodes[]=web2
# es zählt der Knoten, zu dem der Lastverteiler die Site schickt (7x: xsh fragt HAProxy)
PrimaryCommand=/usr/local/bin/xsh lb:site:primary www.example.com --is-me -q
# Plesk rotiert access_ssl_log nach access_ssl_log.processed, später gepackt
RotatedSuffixes[]=.processed
RotatedSuffixes[]=.processed.1.gz
# Velocitys Zeilen enden mit der Dauer und dem Host: der Host bestimmt den Siteaccess
LineRegexp=~^(?P<ip>\S*)\s+\S+\s+\S+\s+\[(?P<time>[^\]]+)\]\s+"(?P<request>(?:[^"\\]|\\.)*)"\s+(?P<status>\d{3}|-)\s+(?:\d+|-)(?:\s+"(?P<referer>(?:[^"\\]|\\.)*)"\s+"(?P<agent>(?:[^"\\]|\\.)*)")?(?:\s+[0-9.]+ms)?(?:\s+"(?P<host>[^"\s]*)")?\s*$~

# settings/siteaccess/site/logfile.ini.append.php
[AccessLogFileSettings]
StorageDir=/var/www/vhosts/system/www.example.com/logs
LogFileName=access_ssl_log
LogFiles[]=/var/log/vcc/example-php85/site-access.log

# settings/siteaccess/shop/logfile.ini.append.php
[AccessLogFileSettings]
StorageDir=/var/www/vhosts/system/shop.example.com/logs
LogFileName=access_ssl_log
```

Ein Protokoll, das nur manche Knoten haben (Velocity läuft nur auf web2), fehlt auf den anderen einfach; das ist kein
Fehler.

### nginx oder Apache auf zwei einfachen Servern

```ini
[AccessLogFileSettings]
StorageDir=/var/log/nginx
LogFileName=example.access.log

[ViewCountSettings]
Nodes[]
Nodes[]=app1.internal
Nodes[]=app2.internal
NodeName=app1.internal
# ein fester zählender Knoten: nur app1 zählt, PrimaryCommand von app2 antwortet 1
PrimaryCommand=test "$(hostname -s)" = app1
RotatedSuffixes[]=.1
RotatedSuffixes[]=.1.gz
```

### Ein Server, mehrere Protokolle (kein Cluster)

`LogFiles[]` allein, ohne `Nodes[]`: der Siteaccess liest jedes Protokoll, wo es liegt.

```ini
[AccessLogFileSettings]
StorageDir=/var/log/httpd
LogFileName=example.com-access_log
LogFiles[]=/var/log/httpd/www.example.com-access_log
LogFiles[]=/var/log/nginx/example.access.log
```

### Siteaccesses, die sich ein Protokoll mehrerer Hosts teilen

Wie bisher (`MatchSiteAccess=auto`): lesen mehrere gezählte Siteaccesses ein Protokoll, geht jede Zeile an den
Siteaccess, den die Siteaccess-Zuordnung des Kernels für ihren Host findet. Ein Format mit dem Host (`vhost_combined`,
oder Velocitys mit dem `LineRegexp` oben) lässt ein Protokoll für alle Siteaccesses genügen.

## Die Befehle

### exp:viewcount:collect

```bash
./console exp:viewcount:collect                     # die Protokolle aller Knoten kopieren (nur auf dem zählenden Knoten)
./console exp:viewcount:collect --dry-run           # was kopiert würde, nichts wird geschrieben
./console exp:viewcount:collect --all-siteaccesses  # die Protokolle aller Siteaccesses außer den Administrationen
./console exp:viewcount:collect --siteaccess-list=site,shop
./console exp:viewcount:collect --force             # hier, egal was PrimaryCommand sagt
./console exp:viewcount:collect --format=json       # der Bericht als JSON (exp-viewcount-collect/1)
php bin/php/expviewcountcollect.php --allow-root-user   # als root, für Protokolle, die nur root lesen darf
```

Exit-Code 0: in Ordnung, auch auf einem Knoten, der nicht zählt. 1: kein Protokoll konnte kopiert werden, oder
`PrimaryCommand` gab keine Antwort. 2: ein Bedienfehler. Als root ausgeführt, gehören Stände und Kopien danach dem
Eigentümer des Ordners `var`, sodass das Zählen als Benutzer der Site laufen kann.

### exp:viewcount:update

Der Zähler mit allen bisherigen Optionen. Im Cluster-Betrieb liest er die Kopien und läuft nur, wo `PrimaryCommand`
sagt, dass dieser Knoten zählt; `--force` zählt trotzdem, und `--log-file` (ein Versuch an einer Datei) wird nie
zurückgehalten.

## Planen

Planen Sie auf jedem Knoten dasselbe; nur der zählende Knoten arbeitet. Alle 15 Minuten ist ein guter Abstand: Zeilen,
die eine Rotation entfernt, bevor sie kopiert wurden, gehen verloren (Abschnitt 8), ein kürzerer Abstand verliert
weniger.

### Der Cronjob-Teil

```ini
# settings/cronjob.ini (mitgeliefert)
[CronjobPart-view_count_nodes]
Scripts[]=viewcountcollect.php
Scripts[]=updateviewcount.php

[CronjobPart-view_count_collect]
Scripts[]=viewcountcollect.php

[CronjobPart-view_count_copies]
Scripts[]=updateviewcount.php
```

```bash
php runcronjobs.php -q -s site view_count_nodes
```

Planen Sie `updateviewcount.php` nicht zusätzlich im globalen Teil, wenn Sie `view_count_nodes` verwenden: zwei Läufe
würden auf die Sperre des anderen warten, doppelt gezählt wird in keinem Fall.

### Geplante Aufgaben in Plesk

Die Aufgaben eines Abonnements laufen als dessen Systembenutzer. Mit einer Chroot-Shell erreicht eine Aufgabe „Befehl
ausführen“ weder PHP noch die Installation; nehmen Sie „PHP-Skript ausführen“ (`-type php`) oder eine serverweite
Aufgabe. Darf nur root die Protokolle lesen (Plesks `/var/www/vhosts/system/<domain>/logs`), teilen Sie die Arbeit:

```bash
# root, alle 15 Minuten, auf jedem Knoten: die Protokolle kopieren
plesk bin scheduler --create -user root -type exec -schedule "1,16,31,46 * * * *" \
  -command "cd /var/www/vhosts/example.com/httpdocs && /opt/plesk/php/8.5/bin/php runcronjobs.php -q --allow-root-user -s site view_count_collect" \
  -description "Seitenaufrufe 1/2: die Protokolle aller Knoten kopieren" -notify errors
# der Benutzer der Site, ein paar Minuten später: die Kopien zählen
plesk bin scheduler --create -subscription example.com -type php -php 8.5.13 \
  -command /var/www/vhosts/example.com/httpdocs/runcronjobs.php -arguments "-q -s site view_count_copies" \
  -schedule "6,21,36,51 * * * *" -description "Seitenaufrufe 2/2: die Kopien zählen" -notify errors
```

Darf der Benutzer der Site `PrimaryCommand` nicht ausführen (7x: `xsh lb:site:primary` liest den Zwischenspeicher von
root), setzen Sie `UpdateFollowsCollect=enabled`: die Aufgabe als root fragt den Lastverteiler und notiert den
zählenden Knoten, und das Zählen folgt dieser Notiz.

Eine Aufgabe „PHP-Skript ausführen“ startet im Stammordner des Abonnements; `runcronjobs.php` (und die beiden
Skripte in `bin/php`) wechseln von selbst in die Installation, wenn sie anderswo gestartet werden.

### systemd-Timer

```ini
# /etc/systemd/system/example-viewcount.service
[Service]
Type=oneshot
User=example
WorkingDirectory=/var/www/example
Nice=10
IOSchedulingClass=idle
ExecStart=/usr/bin/php runcronjobs.php -q -s site view_count_nodes

# /etc/systemd/system/example-viewcount.timer
[Timer]
OnCalendar=*:1/15
[Install]
WantedBy=timers.target
```

Die Prüfung kann auch systemd übernehmen: `ExecCondition=/usr/local/bin/xsh lb:site:primary www.example.com --is-me -q`
mit leerem `PrimaryCommand`.

## Rotation der Protokolle

- **Verschoben und neu angelegt** (logrotate `create`, Plesks `.processed`): die Kopie der rotierten Datei (eine der
  `RotatedSuffixes[]`) wird ab der Stelle gelesen, an der der letzte Lauf aufgehört hat, dann das neue Protokoll von
  Anfang an.
- **Gepackt** (`.1.gz`, `.processed.1.gz`): genauso gelesen, gefunden an der ersten Zeile.
- **Kopiert und geleert** (`copytruncate`): derselbe Inode, eine andere erste Zeile; die rotierte Kopie wird an ihrer
  ersten Zeile gefunden.
- **Plesks Anhängen und Leeren** (manche Plesk-Versionen hängen das Protokoll für die Statistik an `<log>.webstat` an
  und leeren es): die seit dem letzten Lauf geschriebenen Zeilen stehen am Ende von `.webstat`, das mit älteren Zeilen
  beginnt, und lassen sich nicht an der ersten Zeile finden; sie gehen verloren (der Bericht meldet „truncated“).
  Halten Sie den Abstand kurz, oder lassen Sie Plesks Statistik anderswo lesen.
- **Ältere Rotationen** (`.processed.2.gz` und davor) liest der geplante Lauf nicht. Zählen Sie sie einmal von Hand
  mit einem eigenen Stand, damit sie sich nie mit den laufenden Protokollen vermischen:

  ```bash
  ./console exp:viewcount:update --siteaccess-list=site --log-file=/var/log/httpd/access_log.2.gz --state-dir=var/viewcount-history
  ```

## Fehlerbehebung

| Was Sie sehen | Warum | Was zu tun ist |
|---|---|---|
| Einmal viele Aufrufe auf einmal, nach einem Failover | Der Stand wurde übernommen, aber der Leser erkannte das Protokoll nicht (ein Kernel vor 6.0.15) | Aktualisieren; der Leser macht jetzt an der ersten Zeile erkannt weiter (Ereignis `moved`). |
| Aufrufe eines Knotens fehlen | Der Knoten steht nicht in `Nodes[]`, `RemoteShell` kann sich nicht anmelden (Schlüssel, `BatchMode`), oder der Benutzer darf seine Protokolle nicht lesen | `./console exp:viewcount:collect --dry-run --format=json` nennt jeden Knoten und jedes Protokoll mit `missing` oder `failed`; prüfen Sie `ssh <knoten> test -r <protokoll>` als der Benutzer des Laufs. |
| Überall `skipped: <knoten> is not the node that counts` | `PrimaryCommand` antwortet auf jedem Knoten 1 | Von Hand auf jedem Knoten ausführen; genau einer muss mit 0 enden. |
| `PrimaryCommand gave no answer` | Er endet mit einem anderen Code (der Lastverteiler war nicht zu fragen) | Der Lauf schlägt absichtlich fehl; den Befehl reparieren. |
| `this node (x) is not in Nodes[]` | Der kurze Hostname weicht vom Namen in `Nodes[]` ab | `NodeName` setzen. |
| Keine Berechtigung für die Kopien | Das Kopieren lief als root, das Zählen als Benutzer der Site | Das Kopieren gibt seine Dateien dem Eigentümer von `var`; den Eigentümer dieses Ordners prüfen. |
| Warnungen `deprecated:` | Eine Einstellung in älterer Form | Siehe [Einstellungen in älterer Form](#einstellungen-in-älterer-form). |
| `no copy of its access logs in ... yet` | Gezählt wurde vor dem ersten Kopieren | Erst `exp:viewcount:collect`; `view_count_nodes` tut beides in der richtigen Reihenfolge. |

## Aktualisieren und umsteigen

### Vom Zähler mit einem Protokoll

Nichts muss sich ändern: ohne `Nodes[]` arbeitet der Zähler wie bisher. Um jeden Knoten zu zählen, ergänzen Sie
`Nodes[]`, `PrimaryCommand` und, für weitere Protokolle, `LogFiles[]`; planen Sie `view_count_nodes` auf jedem Knoten
und nehmen Sie `updateviewcount.php` aus den anderen Teilen. Der erste Lauf kopiert die Protokolle und zählt jede Kopie
von der ersten Zeile an: hatte der alte Zähler das laufende Protokoll des zählenden Knotens schon gezählt, setzen Sie
diese Kopie gleich nach dem ersten `exp:viewcount:collect` mit `./console exp:viewcount:update --skip-to-end` an ihr
Ende.

### Von eigenen Skripten einer Site (denen von kracker.org)

kracker.org zählte seine Knoten mit drei Skripten seiner Erweiterung. Sie entsprechen dem Kernel so:

| kracker.org | Kernel |
|---|---|
| `kracker_viewcount_pull_state.sh` (rsync von `var/site/viewcount` und den Spiegeln, Anpassen der Inodes) | die Übergabe von `exp:viewcount:collect`; das Anpassen der Inodes ist nicht mehr nötig (Ereignis `moved`) |
| `kracker_viewcount_collect_node_logs.sh` (`KRACKER_VIEWCOUNT_NODES`, `_HOSTS`, `_LOCAL`) | `Nodes[]`, `LogFiles[]` je Siteaccess, `NodeName`; die Kopien liegen in `MirrorDir` |
| `kracker_viewcount_update_all_nodes.sh` (`KRACKER_VIEWCOUNT_SITES`) | `SiteAccessList[]` und `exp:viewcount:update` |
| `ExecCondition=xsh lb:site:primary kracker.org --is-me -q` | `PrimaryCommand` (oder das `ExecCondition` behalten) |
| `logs/viewcount-nodes/<knoten>/<host>/access_ssl_log` | `MirrorDir/<knoten>/var/www/vhosts/system/<host>/logs/access_ssl_log` |

Die Kopien haben andere Pfade als die Spiegel der Skripte, also sind ihre Stände neu: `exp:viewcount:collect`
ausführen, dann einmal `exp:viewcount:update --skip-to-end`, dann den Timer umstellen, und das Zählen geht ohne Lücke
und ohne Doppelzählung weiter.
