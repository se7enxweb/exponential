---
title: Erweiterungspunkte in usernotification.ini
audience: developer, admin
category: examples
summary: Einstellungen von usernotification.ini, die Handler, Klassen oder Verzeichnisse auflisten, die eine Erweiterung ergänzen kann (1, am Namen erkannt).
keywords: Erweiterungspunkt, Erweiterung, usernotification.ini, extension point, handler, extension, hook
type: generated
generated: exp:help:examples
---
# Erweiterungspunkte in usernotification.ini

Einstellungen von `settings/usernotification.ini`, deren Name sagt, dass sie Handler, Klassen, Filter, Provider oder Verzeichnisse enthalten, die eine Erweiterung ergänzen oder ersetzen kann. **Am Namen der Einstellung erkannt: eine Heuristik.** Lesen Sie den Kommentar der Einstellung (verlinkt), bevor Sie sich darauf verlassen.

Eine Erweiterung ergänzt eine Liste in ihrer eigenen `settings/usernotification.ini.append.php` (die Einstellungen aktiver Erweiterungen werden nach denen des Kernels und vor `settings/override` gelesen):

## Type_search.saved_matched Class

Ausgeliefert: `expSearchAlertNotificationType`. [Die Einstellung](../ini-einstellungen/usernotification/Type_search.saved_matched.md#class).

```ini
<?php /* #?ini charset="utf-8"?
# extension/expexample/settings/usernotification.ini.append.php
[Type_search.saved_matched]
Class=expSearchAlertNotificationType    # durch Ihre Klasse oder Ihren Wert ersetzen
*/ ?>
```

## Siehe auch

- [Alle Erweiterungspunkte](README.md)
- [Ein Erweiterungsgerüst](../kochbuch/erweiterungsgeruest.md)
- [Die Blöcke von usernotification.ini](../ini-einstellungen/usernotification/README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/usernotification.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
