---
title: Erweiterungspunkte in layout.ini
audience: developer, admin
category: examples
summary: Einstellungen von layout.ini, die Handler, Klassen oder Verzeichnisse auflisten, die eine Erweiterung ergänzen kann (6, am Namen erkannt).
keywords: Erweiterungspunkt, Erweiterung, layout.ini, extension point, handler, extension, hook
type: generated
generated: exp:help:examples
---
# Erweiterungspunkte in layout.ini

Einstellungen von `settings/layout.ini`, deren Name sagt, dass sie Handler, Klassen, Filter, Provider oder Verzeichnisse enthalten, die eine Erweiterung ergänzen oder ersetzen kann. **Am Namen der Einstellung erkannt: eine Heuristik.** Lesen Sie den Kommentar der Einstellung (verlinkt), bevor Sie sich darauf verlassen.

Eine Erweiterung ergänzt eine Liste in ihrer eigenen `settings/layout.ini.append.php` (die Einstellungen aktiver Erweiterungen werden nach denen des Kernels und vor `settings/override` gelesen):

## OutlineDatatypes Handler

Ausgeliefert: ein Hash mit 25: `ezstring=expOutlineTextHandler`, `eztext=expOutlineTextHandler`, `ezisbn=expOutlineTextHandler`, `ezidentifier=expOutlineTextHandler`, `ezxmltext=expOutlineRichTextHandler`, `ezrichtext=expOutlineRichTextHandler`, `ezurl=expOutlineUrlHandler`, `eztags=expOutlineTagsHandler`, `ezkeyword=expOutlineKeywordHandler`, `ezdate=expOutlineDateHandler`, `ezdatetime=expOutlineDateHandler`, `eztime=expOutlineValueHandler` .... [Die Einstellung](../ini-einstellungen/layout/OutlineDatatypes.md#handler).

```ini
<?php /* #?ini charset="utf-8"?
# extension/expexample/settings/layout.ini.append.php
[OutlineDatatypes]
Handler[expexample]=expExampleHandler    # Schlüssel und Wert wählen Sie
*/ ?>
```

## OutlineDatatypes DefaultHandler

Ausgeliefert: `expOutlineStringHandler`. [Die Einstellung](../ini-einstellungen/layout/OutlineDatatypes.md#defaulthandler).

```ini
<?php /* #?ini charset="utf-8"?
# extension/expexample/settings/layout.ini.append.php
[OutlineDatatypes]
DefaultHandler=expOutlineStringHandler    # durch Ihre Klasse oder Ihren Wert ersetzen
*/ ?>
```

## print StripClasses

Ausgeliefert: eine Liste mit 1: `exp-no-print`. [Die Einstellung](../ini-einstellungen/layout/print.md#stripclasses).

```ini
<?php /* #?ini charset="utf-8"?
# extension/expexample/settings/layout.ini.append.php
[print]
StripClasses[]=expExampleStripClasse    # Ihre Klasse oder Ihr Wert, zur Liste hinzugefügt
*/ ?>
```

## opml StripClasses

Ausgeliefert: eine Liste mit 1: `exp-no-outline`. [Die Einstellung](../ini-einstellungen/layout/opml.md#stripclasses).

```ini
<?php /* #?ini charset="utf-8"?
# extension/expexample/settings/layout.ini.append.php
[opml]
StripClasses[]=expExampleStripClasse    # Ihre Klasse oder Ihr Wert, zur Liste hinzugefügt
*/ ?>
```

## outline SubtreeClasses

Ausgeliefert: eine leere Liste. [Die Einstellung](../ini-einstellungen/layout/outline.md#subtreeclasses).

```ini
<?php /* #?ini charset="utf-8"?
# extension/expexample/settings/layout.ini.append.php
[outline]
SubtreeClasses[]=expExampleSubtreeClasse    # Ihre Klasse oder Ihr Wert, zur Liste hinzugefügt
*/ ?>
```

## outline StripClasses

Ausgeliefert: eine Liste mit 1: `exp-no-outline`. [Die Einstellung](../ini-einstellungen/layout/outline.md#stripclasses).

```ini
<?php /* #?ini charset="utf-8"?
# extension/expexample/settings/layout.ini.append.php
[outline]
StripClasses[]=expExampleStripClasse    # Ihre Klasse oder Ihr Wert, zur Liste hinzugefügt
*/ ?>
```

## Siehe auch

- [Alle Erweiterungspunkte](README.md)
- [Ein Erweiterungsgerüst](../kochbuch/erweiterungsgeruest.md)
- [Die Blöcke von layout.ini](../ini-einstellungen/layout/README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/layout.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
