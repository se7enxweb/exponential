# exp_find: die Suchmaschine mit Apache Solr

Diese Seite richtet sich an Website-Ersteller und Administratoren, die auf einer Exponential-Website mit Solr suchen
wollen, und an alle, die die Erweiterung unter ihrem früheren Namen installiert haben. exp_find verbindet Exponential
mit Apache Solr: Sobald es eingeschaltet ist, läuft jede Suche der Website, der Administration und von
`fetch( 'content', 'search' )` über einen Solr-Index, und Templates erhalten `fetch( 'ezfind', 'search' )` mit
Relevanzsortierung, Facetten, Filtern, Hervorhebung, Rechtschreibvorschlägen, Gewichtung, Elevation und
More-like-this.

**Neu in Exponential 6.0.15: exp_find ist in jeder Standardinstallation enthalten und nicht standardmäßig
aktiviert.** Die `composer.json` des Kernels verlangt `se7enxweb/exp_find` `^3.0.21`, daher legt `composer install`
es in `extension/ezfind` ab. Bis eine Website es einschaltet, behält sie die eingebaute Suche
(`SearchEngine=eZSearchEngine`, „ezsearch“). Eine Website schaltet es ein, indem sie die Erweiterung `ezfind`
aktiviert (deren Einstellungen setzen `SearchEngine=ezsolr`), `settings/solr.ini [SolrSettings] Enabled=true` setzt,
wenn `exp:solr` den mitgelieferten Solr betreibt, Solr startet und neu indiziert
([Auf einer Website einschalten](#auf-einer-website-einschalten)).

## Der neue Name und Release 3.0.21

Release 3.0.21 (2026-12-20) ist das erste Release unter dem neuen Namen.

| | |
|---|---|
| Paket | `se7enxweb/exp_find` ([Packagist](https://packagist.org/packages/se7enxweb/exp_find)) |
| Repository | [se7enxweb/exp_find](https://github.com/se7enxweb/exp_find) (README, [Installationsanleitung](https://github.com/se7enxweb/exp_find/blob/master/doc/INSTALL.md), [Releases](https://github.com/se7enxweb/exp_find/releases)) |
| Ersetzt | `se7enxweb/ezfind`, `se7enxweb/ezfind-ls` und `ezsystems/ezfind-ls`; `se7enxweb/ezfind` ist auf Packagist zugunsten von `se7enxweb/exp_find` als aufgegeben markiert |
| Installiert nach | `extension/ezfind`, unverändert |
| Name der Erweiterung und des Moduls | `ezfind`, unverändert: `ActiveExtensions[]=ezfind`, `ezfind.ini`, `solr.ini`, `fetch( 'ezfind', ... )`, die Richtlinie `ezfind/elevate` und die Tabelle `ezfind_elevate_configuration` |
| PHP | 7.4 und 8.0 bis 8.6, in der CI für jede Version geprüft |
| Solr | der mitgelieferte Apache Solr 4.10.1 (Java 8) oder ein eigener Solr-4.x-Server mit der Konfiguration aus `java/solr/ezp-default/conf` |
| Verlangt von | dem Kernel von Exponential 6 ab 6.0.15 (`se7enxweb/exponential`, `"se7enxweb/exp_find": "^3.0.21"`) |

Neu in 3.0.21:

- **Tags werden indiziert.** Das mitgelieferte Solr-Schema (`java/solr/ezp-default/conf/schema.xml`) hat die Felder
  der Erweiterung eztags, `ezf_df_tags` und `ezf_df_tag_ids`, sodass Inhalte mit einem Tags-Attribut im Index sind.
- **PHP 7.4 bis 8.6.** Das Paket installiert sich unter PHP 7.4 und 8.0 bis 8.6; die CI prüft jede Version.
- **PHP 8.5 und 8.6 ohne Hinweise auf veraltete Funktionen.** Solr-Datumswerte werden mit `gmdate()` geschrieben, und
  die Verbindung zu Solr gibt ihren curl-Handle unter PHP 8 mit der letzten Referenz frei.
- **Ein Solr-Integrationstest in der CI.** Eine neue Exponential-Installation mit dem über Composer installierten
  Paket, dem mitgelieferten Solr 4.10.1 unter Java 8, Indizierung, `content/search`, `fetch( 'ezfind', 'search' )`
  mit Facetten und Filtern, More-like-this und dem Such-Tab der Administration, unter PHP 7.4, 8.0, 8.3, 8.5 und 8.6.
- **Die eigenen Meldungen von Solr bleiben bei den Werkzeugen.** Die Meldung einer von Solr abgelehnten Suche erreicht
  Werkzeuge als `error_detail`, nie die Besucher der Website.

## Release 3.0.22

Release 3.0.22 (2026-12-20) korrigiert die Rechtschreibprüfung (sie nutzt die Spellcheck-Komponente des
Standard-Request-Handlers, die der mitgelieferte Solr hat), die `facet_dates` eines Suchergebnisses, die
`HighLightParams` einer Suche und die verteilte Suche über Shards. `ezfind.ini [SearchHandler] MaxBooleanClauses` ist
standardmäßig 10240, die Grenze des mitgelieferten Solr 4.10.1; eine Website mit eigenem Solr 9 oder neuer setzt 1024
in einem Override oder erhöht die Grenze dieses Solr.

**Hinweis zum Update:** Solr maskiert Hervorhebungen in Suchergebnissen jetzt selbst (`hl.encoder=html`, Einstellung
`[HighLighting] Encoder`). Ein Template der Website, das die Hervorhebung selbst maskiert (`$node.highlight|wash`),
zeigt sie doppelt maskiert: Entfernen Sie dort das `|wash`. Die mitgelieferten Templates brauchen nichts.

## Das Paket beschaffen

Ab Exponential 6.0.15 ist nichts zu installieren: Der Kernel verlangt das Paket.

```bash
composer show se7enxweb/exp_find
```

Ein Projekt, dessen eigene `composer.json` das alte Paket nennt, wechselt zum neuen Namen:

```bash
composer remove se7enxweb/ezfind && composer require se7enxweb/exp_find:^3.0.22
```

Ein älteres Projekt ohne das Paket fügt es mit `composer require se7enxweb/exp_find:^3.0.22` hinzu. Leeren Sie danach die
Caches.

## Auf 3.0.21 aktualisieren: das Schema für Tags

Inhalte mit einem Tags-Attribut werden ab 3.0.21 indiziert, mit zwei neuen Schemafeldern. Nach dem Update:

1. Kopieren Sie `extension/ezfind/java/solr/ezp-default/conf/schema.xml` in die Konfiguration Ihres Solr-Cores. Der
   mitgelieferte Solr liest sie bereits von dort.
2. Starten Sie Solr neu (`./console exp:solr restart --allow-root-user` für den mitgelieferten).
3. Bauen Sie den Index neu auf:

```bash
php extension/ezfind/bin/php/updatesearchindexsolr.php -s <Admin-Siteaccess> --clean
```

## Auf einer Website einschalten

1. Aktivieren Sie die Erweiterung in `settings/override/site.ini.append.php`, vor ezwebin, ezdemo und ezflow. Ihre
   eigene `settings/site.ini.append.php` setzt `[SearchSettings] SearchEngine=ezsolr` und
   `ExtensionDirectories[]=ezfind`:

   ```ini
   [ExtensionSettings]
   ActiveExtensions[]=ezfind
   ActiveExtensions[]=ezwebin
   ```

2. Legen Sie die Tabelle `ezfind_elevate_configuration` an: `extension/ezfind/share/db_schema.dba` mit
   `bin/php/ezsqlinsertschema.php` oder die SQL-Datei Ihrer Datenbank in `extension/ezfind/sql/`.
3. Erzeugen Sie die Autoloads neu und leeren Sie die Caches:

   ```bash
   php bin/php/ezpgenerateautoloads.php -e
   php bin/php/ezcache.php --clear-all --allow-root-user
   ```

4. Starten Sie Solr ([Der mitgelieferte Solr](#der-mitgelieferte-solr)).
5. Indizieren Sie die Inhalte:

   ```bash
   php extension/ezfind/bin/php/updatesearchindexsolr.php -s <Admin-Siteaccess> --clean
   ```

6. Starten Sie Velocity neu, wenn er die Website ausliefert, damit seine Worker die Erweiterung laden.

## Der mitgelieferte Solr

exp_find liefert Apache Solr 4.10.1 mit dem fertigen Core `ezp-default` in `extension/ezfind/java` mit; er läuft
unter Java 8. Das Kernel-Kommando `exp:solr` betreibt ihn, wenn `settings/solr.ini [SolrSettings] Enabled=true` gesetzt
ist und `Url` und `BinaryPath` leer sind
([Befehle für Webserver und Solr](../befehle-fuer-webserver-und-solr.md#expsolr-ein-optionaler-suchserver)):

```ini
# settings/override/solr.ini.append.php
[SolrSettings]
Enabled=true
```

```bash
./console exp:solr start --allow-root-user
./console exp:solr status --allow-root-user
```

Oder starten Sie ihn direkt: `cd extension/ezfind/java && java -Dezfind -jar start.jar`. Der Benutzer, unter dem
Java läuft, braucht Schreibrechte auf `extension/ezfind/java/solr/` und `extension/ezfind/java/logs/`. exp_find spricht
den Core an, den seine eigene `solr.ini [SolrBase] SearchServerURI` nennt (Standard
`http://localhost:8983/solr/ezp-default`); eine Solr-Instanz kann mehrere Installationen bedienen. Skripte, die den
mitgelieferten Solr als Linux-Dienst betreiben, liegen in `extension/ezfind/bin/scripts/<debian|rhel|gentoo>`.

## Solr und Lucene

Apache Solr ist ein Suchserver auf Grundlage der Bibliothek Apache Lucene: Lucene indiziert und vergleicht, Solr
ergänzt die HTTP-Schnittstelle, das Schema, die Facetten und die Request-Handler. exp_find spricht über HTTP mit Solr;
seine mitgelieferte Konfiguration enthält einen eigenen Request-Handler für die Elevation.

## Geschichte

eZ Systems schuf eZ Find für eZ Publish 4 auf Grundlage von Solr. Die LS-Linie (3.0.x) führte es für Exponential 6 als
`se7enxweb/ezfind` fort; ab Release 3.0.21 erscheint es als `se7enxweb/exp_find`.

## Verwandte Seiten

- [Suche mit ezfind und Solr](../../../hilfe/ersteller/website-ersteller/suche-mit-ezfind-und-solr.md)
- [Such-Backends](../../../hilfe/hosting/grundlagen/such-backends.md)
- [Suche für CMS-Entwickler](../../../hilfe/cms-entwickler/suche.md)
- [Befehle für Webserver und Solr: exp:solr](../befehle-fuer-webserver-und-solr.md)
- [Erweiterungen einer neuen Installation](../erweiterungen-einer-neuen-installation.md)
- [eztags](eztags.md)
