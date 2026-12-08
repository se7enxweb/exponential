---
title: Eine React-Site bearbeiten
audience: editor
category: editing
order: 30
summary: Für Redakteure - die Administration bleibt, wie sie ist, Inhalte, Layouts und Einstellungen werden dort bearbeitet, Vorschau und Versionsansicht funktionieren wie bisher, und was neu ist - Titel und Einleitung einer Seite direkt auf der Website ändern.
keywords: Redakteur, bearbeiten, Administration, admin4l, React-Site, react_media, Layouts, veröffentlichen, Vorschau, Versionsansicht, nichts ändert sich, direkt bearbeiten
type: help
---
# Eine React-Site bearbeiten

Zuerst die gute Nachricht: **Für Redakteure ändert sich nichts.** Eine React-Site wird in derselben Administration
bearbeitet wie jede Exponential-Site.

## Wo Sie arbeiten

| Aufgabe | Wo |
|---|---|
| Inhalte schreiben, bearbeiten und veröffentlichen | in der Administration (Design admin4l) oder im Editor |
| Blöcke auf Landingpages anordnen | im [Layout-Editor](../layout-editor.md) |
| Bilder und Dateien hochladen | in der Medienbibliothek, wie immer |
| Übersetzen | mit den Übersetzungswerkzeugen der Administration |
| Titel oder Einleitung einer Seite schnell ändern | auf der Website selbst, [direkt auf der Seite](direkt-auf-der-seite-bearbeiten.md) |

Die React-Site liest dieselben Inhalte; was Sie veröffentlichen, erscheint dort.

## Vorschau

**Vorschau** und die Versionsansicht in der Administration zeigen Ihren Entwurf so, wie die Website ihn zeigen würde:
siehe [Vorschau und Versionsansicht](vorschau-und-versionsansicht.md).

## Wie schnell Änderungen erscheinen

Auf einer Website mit dem Veröffentlichungs-Webhook innerhalb etwa einer Minute, sonst innerhalb weniger Minuten.
Siehe [Wann Ihre Änderungen erscheinen](wann-ihre-aenderungen-erscheinen.md).

## Was Sie dem Administrator sagen

- Eine Seite sieht in React anders aus als im Media-Design: Senden Sie die Adresse. Der Administrator kann beide mit
  `exp:react:parity` vergleichen und die Seite bei PHP zurückhalten, bis es behoben ist.
- Ein neuer Menüeintrag erscheint nicht: Die Menüs der React-Site werden aus den Einstellungen der Site gelesen und
  mit `exp:react:config` geschrieben; siehe [Menüs und Fußzeile](menues-und-fusszeile.md).

## Verwandte Seiten

- [Anmelden im Editor](../anmelden-im-editor.md)
- [Inhalte anlegen und bearbeiten](../inhalte-bearbeiten.md)
- [FAQ für Redakteure](faq-fuer-redakteure.md)
