---
title: Eine Seite drucken und ihre Gliederung
audience: editor, admin, designer, user
category: publishing
order: 60
summary: Jede Seite der Site hat eine Druckfassung unter /layout/set/print/ und eine OPML-Gliederung unter /layout/set/opml/: was sie zeigen, wie man sie druckt oder speichert, wie man etwas vom Papier fernhält und was zu prüfen ist, wenn ein Ausdruck falsch aussieht.
keywords: drucken, Druckfassung, Exponential Layouts, Blöcke, React, Single-Page-Anwendung, ClassicSiteAccess, Drucklayout, druckfreundlich, Papier, PDF, Fußnoten, Links, OPML, Gliederung, herunterladen, Layout-Set, /layout/set/print, /layout/set/opml, exp-no-print, exp-no-outline, data-exp-print-href, print, printing, outline, download
type: help
---
# Eine Seite drucken und ihre Gliederung

Jede Seite der Site lässt sich in zwei weiteren Formen öffnen, indem man ein kurzes Präfix vor ihre Adresse setzt:

| Form | Adresse | Was Sie bekommen |
| --- | --- | --- |
| Druck | `/layout/set/print/<Adresse der Seite>` | Die Seite als sauberes Blatt Papier, mit ihren Links am Ende aufgelistet |
| Gliederung | `/layout/set/opml/<Adresse der Seite>` | Die Seite als OPML-Gliederung, eine Datei, die Outliner und Feedreader öffnen |

Für die Startseite lautet die Adresse einfach `/layout/set/print/` oder `/layout/set/opml/`. Viele Sites haben auf
ihren Seiten auch einen Link oder ein Symbol **Drucken** und **Gliederung**; sie führen zu denselben Adressen.

## Eine Seite drucken

1. Öffnen Sie die Druckfassung der Seite.
   Sie sehen die Seite als Blatt Papier: einen kleinen Kopf mit dem Namen der Site, dem Titel und dem Datum der Seite,
   den Inhalt und einen Fuß mit der Adresse der Seite.
2. Klicken Sie über dem Blatt auf **Diese Seite drucken** oder verwenden Sie den Druckbefehl Ihres Browsers.
3. Um statt Papier eine PDF-Datei zu behalten, wählen Sie im Druckdialog des Browsers **Als PDF speichern** als
   Drucker.

Was sich auf Papier ändert:

- Menüs, Suchfelder, Formulare, Videoplayer und Knöpfe entfallen. Ein Video oder eine Playlist erscheint als Link
  darauf.
- Nach jedem Link steht eine Nummer, etwa `[3]`. Unter **Links** am Ende steht jede Nummer mit dem
  Text des Links und seiner vollen Adresse, damit ein Leser des Papiers sie eintippen kann.
- Der Text ist schwarz auf weiß, gleich welches Thema Sie auf dem Bildschirm verwenden, und Bilder passen in die
  Breite der Seite.

**Zurück** über dem Blatt führt zur normalen Seite zurück. Auch die Links der gedruckten Seite führen zu den
normalen Seiten.

## Die Gliederung einer Seite speichern

Die Gliederung listet die Überschriften der Seite mit dem, was unter jeder steht: Absätze, Listenpunkte, Links und
Bilder. Ein Outliner (Drummer, OmniOutliner und andere) oder jedes Programm, das OPML liest, kann sie öffnen.

1. Öffnen Sie `/layout/set/opml/<Adresse der Seite>`, um die Gliederung im Browser zu lesen.
2. Um sie als Datei zu speichern, ergänzen Sie am Ende `/(download)/1`: `/layout/set/opml/about/(download)/1` speichert
   `about.opml`.

## Etwas vom Papier fernhalten (für Redakteure und Designer)

- Ein Template oder eine Klasse des Rich Text kann einem Element die Klasse `exp-no-print` geben: Es fehlt dann in der
  Druckfassung. `exp-no-outline` tut dasselbe für die Gliederung.
- Ein Player-Knopf kann mit `data-exp-print-href="<Adresse>"` angeben, was er abspielt; Papier und Gliederung zeigen
  dann statt des Knopfes einen Link auf diese Adresse.
- Ein Administrator trägt die Klassen der eigenen Menüs und Widgets des Designs in `layout.ini [print]
  StripClasses[]` ein.

Jede Einstellung erklärt die Anleitung [Layout-Sets](../anleitungen/layout-sets.md).

## Seiten aus Blöcken (Exponential Layouts)

Die Startseite, eine Landingpage oder eine Rubrikseite besteht oft aus Blöcken: Listen von Artikeln, Teasern, Titeln.
Die Druckfassung und die Gliederung zeigen diese Blöcke so wie die Seite, in derselben Reihenfolge. Kopf und Fuß der
Site und die Listen, die unten auf jeder Seite stehen (etwa die meistgelesenen Artikel), bleiben weg: Sie gehören nicht
zur Seite. Ein Administrator kann das in `layout.ini [LayoutSetSettings]` ändern (`LinkedZones`, `ExcludeZones[]`).

## React-Seiten

In einem Teil der Site, den React zeichnet (eine Adresse, die zum Beispiel mit `/react/` beginnt), steht das Präfix
dahinter: `/react/layout/set/print/<Adresse der Seite>`. Druckfassung und Gliederung entstehen auf dem Server mit
denselben Templates wie die klassische Site und zeigen deshalb denselben Inhalt; ihre Links führen auf die
React-Seiten. Der Administrator richtet das einmal je Siteaccess ein (`layout.ini [LayoutSetSettings]
ClassicSiteAccess`).

## Wenn etwas falsch aussieht

| Was Sie sehen | Was zu tun ist |
| --- | --- |
| Ein Menü oder Player erscheint noch im Ausdruck | Bitten Sie den Administrator, seine Klasse in `StripClasses[]` des Drucklayouts einzutragen, oder geben Sie ihm die Klasse `exp-no-print`. |
| Die Druckfassung sieht nach einer Änderung noch wie die alte aus | Die Seite liegt im Cache: Leeren Sie den View-Cache der Seite (erneutes Veröffentlichen tut das). |
| Die Gliederung öffnet sich als Textseite, nicht als Datei | Das ist im Browser normal; ergänzen Sie `/(download)/1`, um die Datei zu speichern. |
| Die Druckfassung der Startseite oder einer Landingpage ist fast leer | Bitten Sie den Administrator zu prüfen, ob `layout.ini [LayoutSetSettings] PageLayouts` auf `enabled` steht. |
| Die Druckfassung einer React-Seite ist leer | Bitten Sie den Administrator, `ClassicSiteAccess` für den React-Siteaccess zu setzen. |
| Eine alte Adresse in der Druckfassung führt zur normalen Seite | Die Site braucht Exponential 6.0.15 oder später, wo eine verschobene Adresse das Drucklayout behält. |

Etwas anderes: [Wenn etwas schiefgeht](wenn-etwas-schiefgeht.md).
