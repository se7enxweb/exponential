# Caches aus dem DFS-Cluster nach Valkey verlegen

Diese Anleitung ist für Administratoren einer Exponential-Installation, die auf einem oder mehreren Knoten mit dem
DFS-Cluster läuft (`file.ini [ClusteringSettings] FileHandler=eZDFSFileHandler`). Im DFS-Cluster wird jede
Cache-Datei zweimal abgelegt: als Zeile der Tabelle `ezdfsfile_cache` und als Datei auf dem gemeinsamen Mount. Eine
gut besuchte Site schreibt am Tag Tausende Zeilen für Template-Blöcke und Ansichts-Caches, Tabelle und Indizes
wachsen, und Datenbank und gemeinsame Platte tragen Last, die mit Inhalten nichts zu tun hat. Diese Anleitung verlegt
die Caches mit dem verteilenden Cluster-Datei-Handler nach Valkey (oder Redis), während Bilder, Uploads und andere
gespeicherte Dateien im DFS-Cluster bleiben.

Alles hier wurde am Code geprüft: `kernel/private/classes/clusterfilehandlers/expdispatchclusterfilehandler.php`,
`lib/ezutils/classes/ezexpiryhandler.php`, `lib/ezutils/classes/expexpirystorage.php` und in der Erweiterung
`sevenx_valkey_cache` die Klassen `sevenxValkeyClusterFileHandler` und `sevenxValkeyExpiryStorage`.

[Anleitungen](README.md) · Verwandt: [Caches](caches.md),
[Clustering im Überblick](../funktionen/6.0/clustering-ueberblick.md)

## Kurz gesagt

- `FileHandler` auf `expDispatchClusterFileHandler` umstellen, mit `CacheHandler=sevenxValkeyClusterFileHandler` und
  `StorageHandler=eZDFSFileHandler`, und die Ablaufzeitpunkte mit
  `site.ini [FileSettings] ExpiryStorage=sevenxValkeyExpiryStorage` in Valkey halten.
- Jeder Knoten, der die Installation ausliefert, und jeder Knoten, der ihre Cronjobs ausführt, muss **denselben
  Valkey-Server** verwenden und zur selben Zeit umstellen. Ein Valkey je Knoten, oder ein Knoten, der beim DFS-Handler
  bleibt, hält Caches und Ablaufzeitpunkte an zwei Stellen, und eine Veröffentlichung lässt dann nur eine davon ablaufen.
- Cache-Pfade gehen nach Valkey; Bilder, Uploads, Bildvarianten und die öffentlichen Caches, die Browser über eine
  Adresse holen (gepackte Skripte und Stylesheets, Textbilder), bleiben im DFS-Cluster.
- Danach die alten Cache-Zeilen von `ezdfsfile_cache` und ihre Dateien in kleinen Schüben entfernen.

## Voraussetzungen

- **Der Kernel**: Exponential 6.0.15 mit `expDispatchClusterFileHandler`
  (`kernel/private/classes/clusterfilehandlers/expdispatchclusterfilehandler.php` ist vorhanden). Cache-Blöcke mit
  `subtree_expiry` und die öffentlichen Cache-Verzeichnisse von Velocity brauchen den Kernel vom 22.12.2026 oder später.
- **Die Erweiterung**: `sevenx_valkey_cache` 1.0.2.18 oder neuer, für jeden Siteaccess aktiv, mit `sevenx_valkey` für
  die Verbindung. 1.0.2.16 und 1.0.2.17 haben den Handler auch, geben aber mit `InstallationHash=auto` jedem Siteaccess
  mit eigenem Site-Namen einen eigenen Namensraum: Eine Veröffentlichung in der Administration lässt die Caches der
  Front-Siteaccesses nicht ablaufen. Für diesen Zweck nicht verwenden.
- **Derselbe Code auf jedem Knoten**: Jeden Knoten prüfen, der mit Gewicht in den Backends des Lastverteilers steht,
  und den Knoten, der die Cronjobs ausführt. Ein Knoten ohne die Klasse bricht mit einem schweren Fehler ab, sobald
  die Einstellung ihn erreicht.
- **Valkey**: ein Server (oder ein replizierter Master hinter derselben Adresse), von jedem Knoten erreichbar,
  `maxmemory-policy volatile-lru` (jeder Eintrag hat eine Lebensdauer, `FileTTL`, Vorgabe 7 Tage) und freier Speicher
  für die Template-Block- und Ansichts-Caches der Installation.

Die Verbindung auf jedem Knoten prüfen, als Benutzer der Site:

```bash
php extension/sevenx_valkey_cache/bin/php/ezvalkeycachecheck.php
valkey-cli -h 127.0.0.1 -p 6379 info server | grep run_id     # auf jedem Knoten dieselbe run_id
```

## Die Einstellungen

In `settings/override/file.ini.append.php`, nach dem DFS-Block (die `[eZDFSClusteringSettings]` bleiben, wie sie
sind; die Speicherseite verwendet sie):

```ini
[ClusteringSettings]
FileHandler=expDispatchClusterFileHandler

[DispatchClusteringSettings]
CacheHandler=sevenxValkeyClusterFileHandler
StorageHandler=eZDFSFileHandler
```

In `settings/override/site.ini.append.php`:

```ini
[FileSettings]
ExpiryStorage=sevenxValkeyExpiryStorage
```

Der Namensraum der Einträge und der Ablaufzeitpunkte kommt aus `valkeycache.ini [ValkeyCacheSettings]
FileHandlerHash` (Vorgabe `auto`: ein fester `InstallationHash`, wenn einer gesetzt ist, sonst der Hash aus
Datenbankname und var-Verzeichnis). Eine feste Zeichenkette nur dann setzen, wenn zwei Installationen mit gleichem
Datenbanknamen und gleichem var-Verzeichnis einen Valkey-Server teilen.

## Eine Site auf mehreren Knoten umstellen

1. Auf jedem Knoten beide Override-Dateien sichern (`cp -p file.ini.append.php file.ini.append.php.before-valkey-caches`).
2. Die Einstellungen auf jedem Knoten schreiben, einen nach dem anderen, ohne dazwischen zu warten.
3. Auf jedem Knoten, als Benutzer der Site: `php bin/php/ezcache.php --clear-tag=ini`.
4. Auf jedem Knoten PHP die Einstellungen neu lesen lassen: PHP-FPM neu laden (`systemctl reload <PHP-FPM-Unit>`,
   ohne Abbruch laufender Anfragen) und die Velocity-Instanzen der Site neu starten, falls es welche gibt
   (`exp:velocity restart` oder `vcc restart <Host>` für jede Instanz). Ein Worker, der weiterläuft, behält den
   Handler, mit dem er gestartet ist.
5. Alle Caches zu leeren ist nicht nötig: Die Valkey-Seite beginnt leer, und jeder Cache wird bei seiner ersten Anfrage
   neu gebaut. Auf einer gut besuchten Site kostet das einen Neubau der Template-Blöcke; zu einer ruhigen Zeit umstellen.

## Prüfen, ob es wirkt

Neue Cache-Zeilen müssen ausbleiben. Die in den letzten Minuten geschriebenen Zeilen nach Bereich zählen
(PostgreSQL; MySQL hat dieselben Spalten):

```sql
SELECT scope, count(*) FROM ezdfsfile_cache
 WHERE abs(mtime) > extract(epoch FROM now())::bigint - 900
 GROUP BY scope ORDER BY 2 DESC;
```

Nach der Umstellung dürfen hier nur gespeicherte Dateien erscheinen: `image`, `binaryfile` und die öffentlichen Caches
(`ezjscore` für gepackte Dateien, `texttoimage`). `template-block`, `viewcache`, `user-info-cache` und die anderen
Cache-Bereiche bleiben bei 0.

In Valkey sind die Einträge Hashes unter `<KeyPrefix><Hash>:fh:<Generation>:f:{<Pfad>}` und die Ablaufzeitpunkte ein
Hash `<KeyPrefix><Hash>:fh:expiry:{var/<Site>/cache/expiry.php}`:

```bash
valkey-cli --scan --pattern 'sevenx_valkey_cache:*:fh:expiry:*'          # ein Schlüssel je Installation
valkey-cli hgetall 'sevenx_valkey_cache:<Hash>:fh:expiry:{var/site/cache/expiry.php}'
```

Dann Invalidierung und gespeicherte Dateien prüfen:

- Auf einem Knoten den Template-Block-Cache leeren (`php bin/php/ezcache.php --clear-id=template-block`) und eine
  Seite auf einem anderen Knoten laden: Ihre Cache-Blöcke werden neu gebaut (der Wert `template-block-cache` im
  Ablauf-Hash ist gestiegen).
- In der Administration ein Objekt veröffentlichen und seine Seite auf einem Front-Host laden: Die Änderung ist zu sehen.
- Ein Bild und ein gepacktes Stylesheet einer Seite von jedem Knoten laden: Beide antworten mit 200 aus dem DFS-Cluster.

## Die alten Cache-Zeilen und Dateien entfernen

Die Zeilen, die der DFS-Handler für Caches geschrieben hat, werden nicht mehr gelesen. In Schüben löschen, mit einer
Pause zwischen den Schüben und nur, solange der Datenbankserver Last übrig hat, und die Namen der gelöschten Zeilen
behalten, damit ihre Dateien danach vom Mount entfernt werden können. Nach Pfad auswählen, nie nur nach Bereich, damit
keine gespeicherte Datei berührt wird:

```sql
DELETE FROM ezdfsfile_cache WHERE name_hash IN (
  SELECT name_hash FROM ezdfsfile_cache
   WHERE (name LIKE 'var/%/cache/%' OR name LIKE 'var/cache/%')
     AND name NOT LIKE 'var/%/cache/public/%' AND name NOT LIKE 'var/%/cache/texttoimage/%'
     AND name NOT LIKE 'var/cache/public/%' AND name NOT LIKE 'var/cache/texttoimage/%'
   LIMIT 10000)
RETURNING name;
```

Die Dateien der zurückgegebenen Namen unter dem Mount-Punkt (`MountPointPath/<Name>`) einzeln entfernen; nie einen
ganzen Ordner des Mounts löschen, andere Knoten schreiben während der Umstellung vielleicht noch hinein. Ist die
Tabelle fertig, `VACUUM (ANALYZE) ezdfsfile_cache` ausführen; `REINDEX TABLE CONCURRENTLY ezdfsfile_cache` gibt den
Platz der Indizes zurück und läuft am besten nachts.

## Zurück

Auf jedem Knoten die beiden Override-Dateien zurückspielen, `ezcache.php --clear-tag=ini` ausführen, PHP-FPM neu laden
und Velocity neu starten. Der DFS-Handler baut seine Caches dann wieder auf; die Einträge in Valkey laufen mit ihrer
Lebensdauer ab.
