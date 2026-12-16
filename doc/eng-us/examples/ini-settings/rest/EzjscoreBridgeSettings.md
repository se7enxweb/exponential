---
title: rest.ini [EzjscoreBridgeSettings]
audience: developer, admin
category: examples
summary: "The settings of [EzjscoreBridgeSettings] in rest.ini: ExposedFunctionList, SupersededFunctionList"
keywords: rest.ini, EzjscoreBridgeSettings, INI, setting, ExposedFunctionList, SupersededFunctionList
type: generated
generated: exp:help:examples
---
# rest.ini [EzjscoreBridgeSettings]

The block `[EzjscoreBridgeSettings]` of `settings/rest.ini`, with 2 setting(s).

Never edit `settings/rest.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/rest.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in an extension (read when the extension is active).

## ExposedFunctionList

> The services bridge (doc/eng-us/headless/services-bridge.md): the ezjscore server functions served as typed  
> operations of the set services, once \[ApiOperationSettings\] EnabledSetList\[\]=services switches it on. Only the  
> functions named here, and of them only those ./console exp:api:ezjscore:inventory classifies headless-useful (never  
> ui-only, unsafe or dead), with a known input. There is no operation that calls any function. Each line is  
> <section>::<method> of an \[ezjscServer\_<section>\] block of ezjscore.ini.  
> The list below is the starting set: the headless-useful reads of the extensions shipped with the kernel. A site  
> narrows or widens it in settings/override/rest.ini.append.php (ExposedFunctionList\[\] alone empties it first).  
> Left out of it on purpose (doc/eng-us/headless/services-bridge.md, "What the default list leaves out"): every  
> function that answers values of content fields (attribute values, data maps, version comparisons, translations,  
> product fields, info collections: the operations of the sets apply graphql.ini's field privacy rule, a bridged  
> function cannot), and every one that answers data of other users (accounts, e-mail addresses, logins, sessions,  
> roles, group members, subscribers, customers, other users' preferences, baskets and wish lists). A site that adds a  
> function to this list takes responsibility for what it answers.  

Default: a list of 627: `expaccount::registrationOptions`, `expaccount::activationKeyValid`, `expaccount::forgotKeyValid`, `expaccount::me`, `expaccount::myRoles`, `expaccount::myGroups`, `expaccount::myLoginInfo`, `expaccount::unactivatedCount`, `expaccount::pendingResets`, `expattribute::hasContent`, `expattribute::dataType`, `expattribute::classAttribute` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[EzjscoreBridgeSettings]
# an empty "ExposedFunctionList[]" first replaces the shipped list; without it the items are added
ExposedFunctionList[]
ExposedFunctionList[]=expaccount::registrationOptions
ExposedFunctionList[]=expaccount::activationKeyValid
ExposedFunctionList[]=expaccount::forgotKeyValid
ExposedFunctionList[]=expaccount::me
ExposedFunctionList[]=expaccount::myRoles
ExposedFunctionList[]=expaccount::myGroups
ExposedFunctionList[]=expaccount::myLoginInfo
ExposedFunctionList[]=expaccount::unactivatedCount
ExposedFunctionList[]=expaccount::pendingResets
ExposedFunctionList[]=expattribute::hasContent
ExposedFunctionList[]=expattribute::dataType
ExposedFunctionList[]=expattribute::classAttribute
ExposedFunctionList[]=expattribute::missingRequired
ExposedFunctionList[]=expattribute::dataTypes
ExposedFunctionList[]=expattribute::dataTypeInfo
ExposedFunctionList[]=expattribute::dataTypeClasses
ExposedFunctionList[]=expattribute::validateDraft
ExposedFunctionList[]=expbasket::view
ExposedFunctionList[]=expbasket::items
ExposedFunctionList[]=expbasket::item
# ... 607 more in the shipped file
*/ ?>
```

## SupersededFunctionList

> A function whose job a feature set does with its own typed operation: <section>::<method> => the operation id. Its  
> operation stays, marked deprecated with the operation to use instead (doc/eng-us/headless/services-bridge.md), so  
> no client breaks and the contract check lets a later release drop it.  
> the set contentclasses (class/\*, the same policy as these functions)  
> the set users (user/hygiene). Only the group's roles (role/list, an administrator's read): the other expuser and  
> expusergroup reads on the allowlist are open to every signed-in user, a different audience, and stay as they are  

Default: a hash of 26: `expclass::list=contentclasses.list`, `expclass::count=contentclasses.list`, `expclass::search=contentclasses.list`, `expclass::getByRemoteId=contentclasses.list`, `expclass::usage=contentclasses.list`, `expclass::containers=contentclasses.list`, `expclass::get=contentclasses.get`, `expclass::attributes=contentclasses.get`, `expclass::attributeByIdentifier=contentclasses.get`, `expclass::searchableAttributes=contentclasses.get`, `expclass::requiredAttributes=contentclasses.get`, `expclass::collectorAttributes=contentclasses.get` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[EzjscoreBridgeSettings]
# an empty "SupersededFunctionList[]" first replaces the shipped list; without it the items are added
SupersededFunctionList[]
SupersededFunctionList[expclass::list]=contentclasses.list
SupersededFunctionList[expclass::count]=contentclasses.list
SupersededFunctionList[expclass::search]=contentclasses.list
SupersededFunctionList[expclass::getByRemoteId]=contentclasses.list
SupersededFunctionList[expclass::usage]=contentclasses.list
SupersededFunctionList[expclass::containers]=contentclasses.list
SupersededFunctionList[expclass::get]=contentclasses.get
SupersededFunctionList[expclass::attributes]=contentclasses.get
SupersededFunctionList[expclass::attributeByIdentifier]=contentclasses.get
SupersededFunctionList[expclass::searchableAttributes]=contentclasses.get
SupersededFunctionList[expclass::requiredAttributes]=contentclasses.get
SupersededFunctionList[expclass::collectorAttributes]=contentclasses.get
SupersededFunctionList[expclass::groups]=contentclasses.get
SupersededFunctionList[expclass::objectCount]=contentclasses.get
SupersededFunctionList[expclass::names]=contentclasses.get
SupersededFunctionList[expclass::languages]=contentclasses.get
SupersededFunctionList[expclass::patterns]=contentclasses.get
SupersededFunctionList[expclass::dataTypes]=contentclasses.datatypes
SupersededFunctionList[expclassgroup::list]=contentclasses.groups
SupersededFunctionList[expclassgroup::count]=contentclasses.groups
# ... 6 more in the shipped file
*/ ?>
```

## Related

- [All blocks of rest.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/rest.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
