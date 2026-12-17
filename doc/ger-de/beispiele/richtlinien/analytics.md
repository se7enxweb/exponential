---
title: Richtlinien des Moduls analytics
audience: developer, admin
category: examples
summary: Die Richtlinienfunktionen des Moduls analytics (1) und ihre Einschränkungen.
keywords: Richtlinie, Richtlinien, Rolle, Einschränkung, Berechtigung, analytics, policy, policies, role, limitation, permission
type: generated
generated: exp:help:examples
---
# Richtlinien des Moduls analytics

Die Richtlinienfunktionen von `analytics` und ihre Einschränkungen, aus `$FunctionList` in `kernel/analytics/module.php`. In der Administration werden sie unter Rollen und Richtlinien gewählt; eine Richtlinie auf `analytics/*` erlaubt jede Funktion.

## read

Keine Ansicht des Moduls nennt sie; Code prüft sie (`eZUser::hasAccessTo( 'analytics', 'read' )` oder der Fetch `user/has_access_to`).

Keine Einschränkungen: Die Richtlinie gilt ganz oder gar nicht.

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'analytics', 'read' );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'analytics', 'function', 'read' ) )}
    ...
{/if}
```

## Siehe auch

- [Die Richtlinien aller Module](README.md)
- [Die Ansichten von analytics](../modulansichten/analytics/README.md)
- [Rollen und Richtlinien](../../anleitungen/rollen-und-richtlinien.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/analytics/module.php`, `kernel/classes/ezrole.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
