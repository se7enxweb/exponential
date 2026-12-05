---
title: Richtlinien des Moduls webhook
audience: developer, admin
category: examples
summary: Die Richtlinienfunktionen des Moduls webhook (2) und ihre Einschränkungen.
keywords: Richtlinie, Richtlinien, Rolle, Einschränkung, Berechtigung, webhook, policy, policies, role, limitation, permission
type: generated
generated: exp:help:examples
---
# Richtlinien des Moduls webhook

Die Richtlinienfunktionen von `webhook` und ihre Einschränkungen, aus `$FunctionList` in `kernel/webhook/module.php`. In der Administration werden sie unter Rollen und Richtlinien gewählt; eine Richtlinie auf `webhook/*` erlaubt jede Funktion.

## manage

Keine Ansicht des Moduls nennt sie; Code prüft sie (`eZUser::hasAccessTo( 'webhook', 'manage' )` oder der Fetch `user/has_access_to`).

Keine Einschränkungen: Die Richtlinie gilt ganz oder gar nicht.

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'webhook', 'manage' );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'webhook', 'function', 'manage' ) )}
    ...
{/if}
```

## read

Keine Ansicht des Moduls nennt sie; Code prüft sie (`eZUser::hasAccessTo( 'webhook', 'read' )` oder der Fetch `user/has_access_to`).

Keine Einschränkungen: Die Richtlinie gilt ganz oder gar nicht.

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'webhook', 'read' );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'webhook', 'function', 'read' ) )}
    ...
{/if}
```

## Siehe auch

- [Die Richtlinien aller Module](README.md)
- [Die Ansichten von webhook](../modulansichten/webhook/README.md)
- [Rollen und Richtlinien](../../anleitungen/rollen-und-richtlinien.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/webhook/module.php`, `kernel/classes/ezrole.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
