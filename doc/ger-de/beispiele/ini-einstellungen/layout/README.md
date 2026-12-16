---
title: layout.ini
audience: developer, admin
category: examples
order: 10
summary: Die Blöcke und Einstellungen von layout.ini.
keywords: Beispiele, Referenz, layout.ini, examples, reference
type: generated
generated: exp:help:examples
---
# layout.ini

Die ausgelieferten Einstellungen von `settings/layout.ini`: 7 Blöcke, 50 Einstellungen.

> Exponential-Konfigurationsdatei für das Modul layout  
>
> HINWEIS: Es wird nicht empfohlen, diese Datei direkt zu bearbeiten; legen Sie stattdessen  
>       eine Datei in override an, um die Werte zu setzen,  
>       die Ihre Website braucht. Legen Sie entweder  
>       eine Datei settings/override/layout.ini.append oder  
>       settings/override/layout.ini.append.php an, für mehr Sicherheit  
>       im Modus ohne virtuellen Host (die .php-Datei ist eventuell schon vorhanden  
>       und kann dafür verwendet werden).  
>
> Besteht aus Gruppen, die den Namen des Layouts tragen  
> Eine Layout-Gruppe kann folgende Variablen haben  
> - ContentType   - setzt den 'Content-Type' für die Ausgabe eines bestimmten Layouts.  
>                   Beispiel: ContentType=text/xml  
> - PageLayout    - setzt das Pagelayout für ein bestimmtes Layout.  
> - UseAccessPass - den Layout-Pfad in Links ein- oder ausschließen.  
>                   Beispiel: UseAccessPass=false  
> - UseFullUrl    - schaltet volle URLs in Links ein oder aus.  
>                   Beispiel: UseFullUrl=true  
> - StripElements\[\] - Elemente, die die Operatoren print\_link\_notes und page\_outline aus dem Inhalt der Seite entfernen  
>                   (mit allem darin), für die Layouts, die sie verwenden: script, form, nav ...  
> - DebugOutput   - disabled: an die Ausgabe des Layouts wird kein Debug-Bericht angehängt, auch dort, wo  
>                   \[DebugSettings\] DebugOutput eingeschaltet ist (für Layouts, deren Ausgabe kein HTML ist).  
> - StripClasses\[\]  - Klassen, deren Elemente diese Operatoren entfernen (ein Design fügt eigene hinzu: Menüs, Player).  
>                   Ein mit data-exp-print-href="<address>" markiertes Element wird zuerst in einen Link auf diese Adresse umgewandelt.  
>
> Anleitung: doc/eng-us/guides/layout-sets.md  

| Block | Einstellungen |
|---|---|
| [LayoutSetSettings](LayoutSetSettings.md) | 15 |
| [OutlineDatatypes](OutlineDatatypes.md) | 5 |
| [fullscreen](fullscreen.md) | 1 |
| [popup](popup.md) | 1 |
| [print](print.md) | 5 |
| [opml](opml.md) | 7 |
| [outline](outline.md) | 16 |

- [Alle Beispiele](../../README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/layout.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
