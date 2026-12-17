---
title: Richtlinien des Moduls search
audience: developer, admin
category: examples
summary: Die Richtlinienfunktionen des Moduls search (1) und ihre Einschränkungen.
keywords: Richtlinie, Richtlinien, Rolle, Einschränkung, Berechtigung, search, policy, policies, role, limitation, permission
type: generated
generated: exp:help:examples
---
# Richtlinien des Moduls search

Die Richtlinienfunktionen von `search` und ihre Einschränkungen, aus `$FunctionList` in `kernel/search/module.php`. In der Administration werden sie unter Rollen und Richtlinien gewählt; eine Richtlinie auf `search/*` erlaubt jede Funktion.

## stats

Keine Ansicht des Moduls nennt sie; Code prüft sie (`eZUser::hasAccessTo( 'search', 'stats' )` oder der Fetch `user/has_access_to`).

Keine Einschränkungen: Die Richtlinie gilt ganz oder gar nicht.

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'search', 'stats' );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'search', 'function', 'stats' ) )}
    ...
{/if}
```

## Siehe auch

- [Die Richtlinien aller Module](README.md)
- [Die Ansichten von search](../modulansichten/suche/README.md)
- [Rollen und Richtlinien](../../anleitungen/rollen-und-richtlinien.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/search/module.php`, `kernel/classes/ezrole.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
