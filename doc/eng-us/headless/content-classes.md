# Content classes

**What this is.** The feature set `contentclasses` ([Feature sets](feature-sets.md)) reads the content class
definitions as the class pages of the administration show them, for a modelling tool, a migration, a schema review or
an administration front end. It only reads: creating and editing classes stay in the administration's class editor,
with its drafts and form tokens.

**How it differs from `/api/content/v1/classes`.** The contract's own classes ([The content REST API](rest-and-openapi.md))
describe the content API: only the classes and fields graphql.ini lets through, by identifier, with the JSON Schema and
GraphQL type of each, readable by anybody who may read the schema. This set is the administrator's view of the
definitions: every defined class, by id, also those the content API leaves out, with what the contract does not carry.

| Only in this set | |
|---|---|
| class | `id`, `remoteId`, `groups`, `alwaysAvailable`, `initialLanguage`, `objectNamePattern`, `urlAliasPattern`, `sortField` and `sortOrder` (the default sort of the children of a new node), `names` and `descriptions` in every language, `objectCount`, `creatorId`, `modifierId`, `created`, `modified`, `draft` (someone is editing it in the class editor), `inApi` |
| attribute | `id`, `placement`, `category` (the edit form tab), `informationCollector`, `names` and `descriptions` in every language, `inApi` |
| more | the class groups with their class counts; the datatypes of the installation with what each supports and how often it is used |

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `contentclasses.list` | `GET /api/content/v1/contentclasses` | `contentclassesList` | the defined classes by name: `id`, `identifier`, `remoteId`, `groups`, `container`, `alwaysAvailable`, `attributeCount`, `objectCount`, `inApi`, `modified`; filters `groupId`, `q` (name or identifier contains), `remoteId`, `container` |
| `contentclasses.groups` | `GET /api/content/v1/contentclasses/groups` | `contentclassesGroups` | the class groups by name with `classCount` |
| `contentclasses.datatypes` | `GET /api/content/v1/contentclasses/datatypes` | `contentclassesDatatypes` | the datatypes of `content.ini [DataTypeSettings] AvailableDataTypes[]`: `translatable`, `searchable`, `informationCollector`, `inUse` (attributes of defined classes) |
| `contentclasses.get` | `GET /api/content/v1/contentclasses/{id}` | `contentclassesGet` | one class with everything above and its `attributes` in the order of the edit form |

**Off by default.** Switch it on per siteaccess:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=contentclasses
```

## Examples

```bash
curl -s -H 'Authorization: Bearer <key>' 'https://www.example.com/api/content/v1/contentclasses?container=true&q=folder'
curl -s -H 'Authorization: Bearer <key>' https://www.example.com/api/content/v1/contentclasses/2
```

```graphql
{
  contentclassesGet(id: 2) {
    identifier objectNamePattern sortField sortOrder draft { modifierId modified }
    attributes { identifier datatype placement category required inApi }
  }
}
```

```ts
import { contentclassesList, contentclassesGet } from '@exponentialcms/api/contentclasses';
const { items } = await contentclassesList(client, { groupId: 1 });
const article = await contentclassesGet(client, { id: items[0].id });
```

`names` and `descriptions` map language codes to texts and leave out languages without one (`{}` when there is none).
`sortField` is the name the kernel uses (`path`, `published`, `modified`, `section`, `depth`, `class_identifier`,
`class_name`, `priority`, `name`, `modified_subnode`, `node_id`, `contentobject_id`, `is_invisible`). `inApi` says
whether the content API serves the class or field: false for a class in `ExcludedClassList[]` or outside
`ClassList[]`, and for a field in `HiddenFieldList[]` or of a datatype in `HiddenDatatypeList[]` (graphql.ini).
`objectCount` counts published objects. `draft` is null unless someone has the class open in the class editor.

## What it never answers

No default value and no datatype setting of an attribute (the `data_int`, `data_text` ... columns, a selection's
options): a default text is content an editor wrote, and the content API carries a selection's options for the
fields it serves. No field value of any object. A read never writes: the stored remote id is answered as it is (null
when a class has none), where the kernel would otherwise make one up and store it.

## The services bridge

The bridged functions of `expclass` and `expclassgroup` that do the same reads (25, such as `services.expclass.get`,
`services.expclassgroup.list`) are deprecated in favour of this set through `[EzjscoreBridgeSettings]
SupersededFunctionList[]` ([The services bridge](services-bridge.md#a-function-a-feature-set-replaces)): they are still
served, their description names the operation to use instead, and the contract check lets a later release drop them.

## Permissions

| Operation | Policy | Public request |
|---|---|---|
| all four | `class/*` (the class module of the administration, the policy of the `expclass` services) | never (internal) |

## Errors

| HTTP | `code` | When |
|---|---|---|
| 401 / 403 | `unauthorized` / `forbidden` | not signed in; no `class/*` |
| 404 | `not_found` | a class id that is not a defined class; a `groupId` that does not exist; the set is off |
| 422 | `invalid` | a parameter outside its schema (with `errors`) |

## Tests

`tests/tests/kernel/classes/api/expApiContentClassOperationsTest.php`: valid descriptors that only read and name their
problems, the set registered and off, only `class/*` and never public, the shapes (the sort names as the kernel names
them, translations as an object), `/contentclasses/groups` routed before `/contentclasses/{id}`, no default value or
datatype setting read, and the bridged class functions deprecated for operations of the set.
`expApiEzjscoreBridgeTest::testAFunctionAFeatureSetReplacesIsDeprecatedNotRemoved` covers the bridge side.

## Related pages

- [Feature sets: operations on the contract](feature-sets.md)
- [The content REST API and the contract](rest-and-openapi.md)
- [The services bridge](services-bridge.md)
