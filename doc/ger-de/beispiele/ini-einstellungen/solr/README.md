---
title: solr.ini
audience: developer, admin
category: examples
order: 10
summary: Die Blöcke und Einstellungen von solr.ini.
keywords: Beispiele, Referenz, solr.ini, examples, reference
type: generated
generated: exp:help:examples
---
# solr.ini

Die ausgelieferten Einstellungen von `settings/solr.ini`: 1 Blöcke, 12 Einstellungen.

> Einstellungen des Suchservers Solr für Exponential.  
>
> Solr ist OPTIONAL. Ab Werk verwendet diese Installation den eingebauten  
> Suchindex von eZ (bin/php/updatesearchindex.php); Solr wird erst verwendet, wenn es installiert  
> und hier aktiviert ist. Der Befehl exp:solr liest diese Datei, um zu entscheiden, ob Solr  
> konfiguriert ist, und, wenn ja, wie es zu erreichen oder auszuführen ist.  
>
> Aktivieren Sie Solr, indem Sie Enabled=true und einen von drei Modi setzen (exp:solr status  
> nennt den verwendeten):  
>   - remote : Url = die Basis-URL eines bereits laufenden Solr, auf diesem Rechner oder  
>     einem anderen. exp:solr prüft es nur (status, ping); Starten und Stoppen  
>     bleibt dem überlassen, was es betreibt. Url hat Vorrang vor BinaryPath.  
>   - local  : BinaryPath = die Steuerdatei eines modernen Solr auf diesem Rechner  
>     (z. B. /opt/solr/bin/solr oder das Solr-Verzeichnis mit bin/solr), mit  
>     Host, Port und DataDir für die lokale Instanz.  
>   - bundled: das mit der Erweiterung ezfind ausgelieferte Solr 4.10.1, ein Jetty-  
>     Aufbau mit start.jar ohne bin/solr. Verwendet, wenn BinaryPath ein start.jar nennt  
>     (oder ein Verzeichnis, das eines enthält) oder wenn Url und BinaryPath beide leer sind  
>     und extension/ezfind/java/start.jar existiert. Braucht java (JavaPath).  
>
> ezfind selbst erreicht Solr über \[SolrBase\] SearchServerURI in seiner eigenen  
> solr.ini (z. B. http://127.0.0.1:8983/solr/ezp-default); richten Sie es auf dasselbe  
> Solr, das diese Datei beschreibt.  
>
> Überschreiben Sie dies pro Installation in settings/override/solr.ini.append.php; bearbeiten Sie nie  
> die ausgelieferte Datei für einen einzelnen Rechner.  

| Block | Einstellungen |
|---|---|
| [SolrSettings](SolrSettings.md) | 12 |

- [Alle Beispiele](../../README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/solr.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
