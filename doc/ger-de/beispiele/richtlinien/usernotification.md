---
title: Richtlinien des Moduls usernotification
audience: developer, admin
category: examples
summary: Die Richtlinienfunktionen des Moduls usernotification (1) und ihre Einschränkungen.
keywords: Richtlinie, Richtlinien, Rolle, Einschränkung, Berechtigung, usernotification, policy, policies, role, limitation, permission
type: generated
generated: exp:help:examples
---
# Richtlinien des Moduls usernotification

Die Richtlinienfunktionen von `usernotification` und ihre Einschränkungen, aus `$FunctionList` in `kernel/usernotification/module.php`. In der Administration werden sie unter Rollen und Richtlinien gewählt; eine Richtlinie auf `usernotification/*` erlaubt jede Funktion.

## use

Geprüft von den Ansichten: [action](../modulansichten/usernotification/action.md), [list](../modulansichten/usernotification/list.md), [open](../modulansichten/usernotification/open.md), [preferences](../modulansichten/usernotification/preferences.md).

Keine Einschränkungen: Die Richtlinie gilt ganz oder gar nicht.

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'usernotification', 'use' );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'usernotification', 'function', 'use' ) )}
    ...
{/if}
```

## Siehe auch

- [Die Richtlinien aller Module](README.md)
- [Die Ansichten von usernotification](../modulansichten/usernotification/README.md)
- [Rollen und Richtlinien](../../anleitungen/rollen-und-richtlinien.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/usernotification/module.php`, `kernel/classes/ezrole.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
