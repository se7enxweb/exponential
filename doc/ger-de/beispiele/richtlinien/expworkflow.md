---
title: Richtlinien des Moduls expworkflow
audience: developer, admin
category: examples
summary: Die Richtlinienfunktionen des Moduls expworkflow (6) und ihre Einschränkungen.
keywords: Richtlinie, Richtlinien, Rolle, Einschränkung, Berechtigung, expworkflow, policy, policies, role, limitation, permission
type: generated
generated: exp:help:examples
---
# Richtlinien des Moduls expworkflow

Die Richtlinienfunktionen von `expworkflow` und ihre Einschränkungen, aus `$FunctionList` in `extension/expworkflow/modules/expworkflow/module.php`. In der Administration werden sie unter Rollen und Richtlinien gewählt; eine Richtlinie auf `expworkflow/*` erlaubt jede Funktion.

## cancel

Keine Ansicht des Moduls nennt sie; Code prüft sie (`eZUser::hasAccessTo( 'expworkflow', 'cancel' )` oder der Fetch `user/has_access_to`).

| Einschränkung | Werte stammen aus |
|---|---|
| Class | `eZContentClass::fetchList()` |
| Section | `eZSection::fetchList()` |
| Subtree |  |
| Workflow | `expWorkflowPolicy::workflows()` |

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'expworkflow', 'cancel', array( 'Class' => array( /* values */ ) ) );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'expworkflow', 'function', 'cancel' ) )}
    ...
{/if}
```

## dashboard

Geprüft von den Ansichten: [dashboard](../modulansichten/expworkflow/dashboard.md).

| Einschränkung | Werte stammen aus |
|---|---|
| Class | `eZContentClass::fetchList()` |
| Section | `eZSection::fetchList()` |
| Subtree |  |
| Workflow | `expWorkflowPolicy::workflows()` |

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'expworkflow', 'dashboard', array( 'Class' => array( /* values */ ) ) );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'expworkflow', 'function', 'dashboard' ) )}
    ...
{/if}
```

## design

Geprüft von den Ansichten: [edit](../modulansichten/expworkflow/edit.md), [list](../modulansichten/expworkflow/list.md), [overview](../modulansichten/expworkflow/overview.md).

Keine Einschränkungen: Die Richtlinie gilt ganz oder gar nicht.

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'expworkflow', 'design' );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'expworkflow', 'function', 'design' ) )}
    ...
{/if}
```

## hooks

Geprüft von den Ansichten: [hooks](../modulansichten/expworkflow/hooks.md), [hooksedit](../modulansichten/expworkflow/hooksedit.md), [hookslog](../modulansichten/expworkflow/hookslog.md), [hookstest](../modulansichten/expworkflow/hookstest.md).

Keine Einschränkungen: Die Richtlinie gilt ganz oder gar nicht.

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'expworkflow', 'hooks' );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'expworkflow', 'function', 'hooks' ) )}
    ...
{/if}
```

## start

Keine Ansicht des Moduls nennt sie; Code prüft sie (`eZUser::hasAccessTo( 'expworkflow', 'start' )` oder der Fetch `user/has_access_to`).

| Einschränkung | Werte stammen aus |
|---|---|
| Class | `eZContentClass::fetchList()` |
| Section | `eZSection::fetchList()` |
| Subtree |  |
| Workflow | `expWorkflowPolicy::workflows()` |

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'expworkflow', 'start', array( 'Class' => array( /* values */ ) ) );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'expworkflow', 'function', 'start' ) )}
    ...
{/if}
```

## transition

Keine Ansicht des Moduls nennt sie; Code prüft sie (`eZUser::hasAccessTo( 'expworkflow', 'transition' )` oder der Fetch `user/has_access_to`).

| Einschränkung | Werte stammen aus |
|---|---|
| Class | `eZContentClass::fetchList()` |
| Section | `eZSection::fetchList()` |
| Subtree |  |
| Transition | `expWorkflowPolicy::transitions()` |
| Workflow | `expWorkflowPolicy::workflows()` |

```php
// Einer Rolle die Richtlinie geben (eZRole::appendPolicy( $module, $function, $limitations ))
$role = eZRole::fetchByName( 'Editor' );
$role->appendPolicy( 'expworkflow', 'transition', array( 'Class' => array( /* values */ ) ) );
```

```tpl
{if fetch( 'user', 'has_access_to', hash( 'module', 'expworkflow', 'function', 'transition' ) )}
    ...
{/if}
```

## Siehe auch

- [Die Richtlinien aller Module](README.md)
- [Die Ansichten von expworkflow](../modulansichten/expworkflow/README.md)
- [Rollen und Richtlinien](../../anleitungen/rollen-und-richtlinien.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `extension/expworkflow/modules/expworkflow/module.php`, `kernel/classes/ezrole.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
