---
title: Richtlinien des Moduls directupload
audience: developer, admin
category: examples
summary: Die Richtlinienfunktionen des Moduls directupload (1) und ihre Einschränkungen.
keywords: Richtlinie, Richtlinien, Rolle, Einschränkung, Berechtigung, directupload, policy, policies, role, limitation, permission
type: generated
generated: exp:help:examples
---
# Richtlinien des Moduls directupload

Die Richtlinienfunktionen von `directupload` und ihre Einschränkungen, aus `$FunctionList` in `kernel/directupload/module.php`. In der Administration werden sie unter Rollen und Richtlinien gewählt; eine Richtlinie auf `directupload/*` erlaubt jede Funktion.

## presign

Geprüft von den Ansichten: [presign](../modulansichten/directupload/presign.md).

Keine Einschränkungen: Die Richtlinie gilt ganz oder gar nicht.

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'directupload', 'presign' );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'directupload', 'function', 'presign' ) )}
    ...
{/if}
```

## Siehe auch

- [Die Richtlinien aller Module](README.md)
- [Die Ansichten von directupload](../modulansichten/directupload/README.md)
- [Rollen und Richtlinien](../../anleitungen/rollen-und-richtlinien.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/directupload/module.php`, `kernel/classes/ezrole.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
