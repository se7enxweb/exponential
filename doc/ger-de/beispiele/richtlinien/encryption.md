---
title: Richtlinien des Moduls encryption
audience: developer, admin
category: examples
summary: Die Richtlinienfunktionen des Moduls encryption (4) und ihre Einschränkungen.
keywords: Richtlinie, Richtlinien, Rolle, Einschränkung, Berechtigung, encryption, policy, policies, role, limitation, permission
type: generated
generated: exp:help:examples
---
# Richtlinien des Moduls encryption

Die Richtlinienfunktionen von `encryption` und ihre Einschränkungen, aus `$FunctionList` in `kernel/encryption/module.php`. In der Administration werden sie unter Rollen und Richtlinien gewählt; eine Richtlinie auf `encryption/*` erlaubt jede Funktion.

## audit

Geprüft von den Ansichten: [audit](../modulansichten/encryption/audit.md).

Keine Einschränkungen: Die Richtlinie gilt ganz oder gar nicht.

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'encryption', 'audit' );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'encryption', 'function', 'audit' ) )}
    ...
{/if}
```

## decrypt

Keine Ansicht des Moduls nennt sie; Code prüft sie (`eZUser::hasAccessTo( 'encryption', 'decrypt' )` oder der Fetch `user/has_access_to`).

| Einschränkung | Werte stammen aus |
|---|---|
| Class | `eZContentClass::fetchList()` |
| Section | `eZSection::fetchList()` |
| SiteAccess | `eZSiteAccess::siteAccessList()` |
| Subtree |  |

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'encryption', 'decrypt', array( 'Class' => array( /* values */ ) ) );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'encryption', 'function', 'decrypt' ) )}
    ...
{/if}
```

## manage

Geprüft von den Ansichten: [setup](../modulansichten/encryption/setup.md), [shop](../modulansichten/encryption/shop.md).

Keine Einschränkungen: Die Richtlinie gilt ganz oder gar nicht.

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'encryption', 'manage' );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'encryption', 'function', 'manage' ) )}
    ...
{/if}
```

## userkeys

Geprüft von den Ansichten: [userkeys](../modulansichten/encryption/userkeys.md).

Keine Einschränkungen: Die Richtlinie gilt ganz oder gar nicht.

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'encryption', 'userkeys' );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'encryption', 'function', 'userkeys' ) )}
    ...
{/if}
```

## Siehe auch

- [Die Richtlinien aller Module](README.md)
- [Die Ansichten von encryption](../modulansichten/encryption/README.md)
- [Rollen und Richtlinien](../../anleitungen/rollen-und-richtlinien.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/encryption/module.php`, `kernel/classes/ezrole.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
