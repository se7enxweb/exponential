# Seitenaufrufe über mehrere Knoten

Ab Exponential 6.0.15 zählt der Aufrufzähler (`ezview_counter`, `$node.view_count`) die Seitenaufrufe jedes Knotens,
der eine Installation ausliefert, jedes Hosts eines Siteaccess und jedes vorgeschalteten Webservers, nicht nur das
Zugriffsprotokoll des Knotens, auf dem er läuft. Ein Knoten kopiert die Protokolle aller Knoten und zählt die Kopien;
jede Kopie hat einen eigenen Fortsetzungsstand, und ein Knoten, der nach einem Failover übernimmt, macht dort weiter,
wo der andere aufgehört hat, ohne eine Zeile doppelt zu zählen.

Diese Seite ist für Administratoren eines Clusters (mehrere Webserver hinter einem Lastverteiler) oder eines Servers
mit mehreren Zugriffsprotokollen je Site. Die ganze Einrichtung, mit jeder Einstellung, dem Planen (Plesk, systemd,
cron), der Rotation und der Fehlerbehebung, steht in der Anleitung
[Seitenaufrufe im Cluster](../../anleitungen/seitenaufrufe-im-cluster.md).

## Kurz gefasst

| | Vor 6.0.15 | Ab 6.0.15 |
|---|---|---|
| Protokolle je Siteaccess | eines (`StorageDir`/`LogFileName`) | so viele wie nötig (`LogFiles[]`) |
| Knoten | der Knoten, auf dem der Cronjob läuft | jeder Knoten aus `Nodes[]`, kopiert von `exp:viewcount:collect` |
| Wer zählt | jeder Knoten, der den Cronjob ausführt | der Knoten, den `PrimaryCommand` nennt |
| Ein Stand auf einem anderen Datenträger | von der ersten Zeile an neu gelesen | macht an seiner Stelle weiter (erkannt an der ersten Zeile des Protokolls) |
| Bestehende Einstellungen | | unverändert; eine Einstellung in älterer Form wird gelesen und vermerkt |

## Was neu ist

- `logfile.ini [AccessLogFileSettings] LogFiles[]`: weitere Zugriffsprotokolle eines Siteaccess.
- `logfile.ini [ViewCountSettings] Nodes[]`, `NodeName`, `MirrorDir`, `PrimaryCommand`, `RemoteShell`.
- `exp:viewcount:collect` (`bin/php/expviewcountcollect.php`): übernimmt den Stand des Knotens, der zuvor zählte, und
  kopiert die Protokolle aller Knoten nach `MirrorDir/<Knoten>/<Pfad>` (eigene mit PHP, entfernte mit rsync über ssh).
- `exp:viewcount:update` liest im Cluster-Betrieb die Kopien und läuft nur auf dem zählenden Knoten (`--force`
  trotzdem).
- Die Cronjob-Teile `view_count_nodes` (beides), `view_count_collect` und `view_count_copies` (je eine Hälfte).
- Der Protokoll-Leser erkennt ein Protokoll an seiner ersten Zeile wie an seinem Inode (das Ereignis `moved`), und der
  Stand einer Kopie ist nach ihrem Pfad unterhalb des Stand-Ordners benannt, sodass ein Stand auf jeden Knoten passt.
- `runcronjobs.php` und die beiden Befehle wechseln in die Installation, wenn eine Hosting-Oberfläche sie anderswo
  startet.

## Einstellungen

```ini
# settings/override/logfile.ini.append.php
[ViewCountSettings]
Nodes[]
Nodes[]=web1
Nodes[]=web2
PrimaryCommand=/usr/local/bin/xsh lb:site:primary www.example.com --is-me -q

# settings/siteaccess/site/logfile.ini.append.php
[AccessLogFileSettings]
StorageDir=/var/www/vhosts/system/www.example.com/logs
LogFileName=access_ssl_log
LogFiles[]=/var/log/vcc/example/site-access.log
```

```bash
php runcronjobs.php -q -s site view_count_nodes      # alle 15 Minuten, auf jedem Knoten
```

## Grenzen

- Die Knoten werden über `RemoteShell` (ssh) und rsync als der Benutzer des Laufs erreicht; er braucht einen Schlüssel
  und Lesezugriff auf die Protokolle, oder das Kopieren läuft als root (`view_count_collect`) und das Zählen als
  Benutzer der Site (`view_count_copies`).
- Zeilen, die eine Rotation entfernt, bevor sie kopiert wurden, gehen verloren, wenn die rotierte Datei nicht zu
  erkennen ist (Plesks Anhängen an `.webstat` und Leeren); halten Sie den Abstand kurz.
- Ältere Rotationen werden einmal von Hand gezählt (`--log-file` mit eigenem `--state-dir`).

## Tests

`tests/tests/kernel/classes/viewcount/expViewCountCollectorTest.php` (mehrere Knoten und Hosts, ein wachsendes
Protokoll, eine Rotation, ein von einem anderen Knoten übernommener Stand, der zählende Knoten) und
`expViewCountConfigurationTest.php` (nur alte Einstellungen, nur neue, beide, die ältere Form von `LogFileName`,
`Nodes[]`), ohne Datenbank.

Verwandt: [Seitenaufrufe zählen](../../anleitungen/seitenaufrufe-zaehlen.md) ·
[Clustering im Überblick](clustering-ueberblick.md)
