---
title: Layouts und Blöcke auf React-Seiten
audience: editor, website-creator
category: layouts
order: 34
summary: Wie Layouts aus dem Layout-Editor auf einer React-Site erscheinen - dieselben Zonen und Blöcke, welche Blöcke React zeichnet, warum eine Seite mit einem unbekannten Block von PHP gezeichnet wird, Mehr-laden-Links und gemeinsame Kopf- und Fußzeilen-Layouts.
keywords: Layouts, Exponential Layouts, Blöcke, Zonen, Layout-Editor, Landingpage, Startseite, Thema, Mehr laden, Load more, Sammlung, Liste, Raster, Galerie, Sushi-Bar, gemeinsames Layout, PHP-Fallback
type: help
---
# Layouts und Blöcke auf React-Seiten

Startseite, Landingpages und Themenseiten bestehen aus **Layouts**: Zonen mit Blöcken, angeordnet im
[Layout-Editor](../layout-editor.md). React liest dieselben veröffentlichten Layouts über die API und zeichnet jeden
Block so, wie das Media-Design es tut.

## Was Sie als Redakteur tun

Nichts anders. Ordnen Sie Blöcke im Layout-Editor an, fügen Sie welche hinzu oder entfernen Sie sie und
veröffentlichen Sie das Layout. Das Veröffentlichen eines Layouts leert die React-Seiten, die es verwenden.

## Blöcke, die React zeichnet

Titel, Rich Text, Spalten (eine und zwei), Vollansicht, Schaltfläche, Template-Blöcke, Listen (Ansichten Liste,
Raster, hervorgehobenes Raster, Mini oder keine) und die Galerie in ihrer Ansicht „Sushi-Bar“. Die vollständige Liste
steht in [Blöcke, die React rendert](bloecke-die-react-rendert.md).

## Ein unbekannter Block: Die ganze Seite geht an PHP

Eine Seite wird entweder vollständig so gezeichnet, wie media sie zeichnet, oder gar nicht. Fügen Sie einen Block
hinzu, den React noch nicht zeichnet, liefert das PHP-Media-Design die Seite aus. Besucher sehen dieselbe Seite; nur
der Header `X-Exp-Render` wechselt auf `php-fallback`. Für Sie gibt es nichts zu beheben.

## Mehr laden

Listen mit Seiten zeigen einen Link **Load more**. Auf React-Seiten hängt er die nächsten Einträge an Ort und Stelle
an, wie bei media; ohne JavaScript ist er ein Link zur nächsten Seite.

## Gemeinsame Kopf- und Fußzeile

Zonen, die mit einem gemeinsamen Layout verknüpft sind (das Kopf- und Fußzeilen-Layout, die Prefooter-Zone), werden
aus diesem gemeinsamen Layout gezeichnet, in React wie in media.

## Verwandte Seiten

- [Der Layout-Editor](../layout-editor.md)
- [Warum eine Seite bei PHP bleibt](warum-eine-seite-bei-php-bleibt.md)
