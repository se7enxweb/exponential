# Inhaltsklassen

**Was das ist.** Der Funktionsbereich `contentclasses` ([Funktionsbereiche](funktionsbereiche.md)) liest die
Definitionen der Inhaltsklassen so, wie die Klassenseiten der Administration sie zeigen, für ein Modellierungswerkzeug,
eine Migration, eine Schema-Prüfung oder ein Administrations-Frontend. Er liest nur: Klassen anlegen und bearbeiten
bleibt im Klasseneditor der Administration, mit seinen Entwürfen und Formular-Tokens.

**Der Unterschied zu `/api/content/v1/classes`.** Die Klassen des Vertrags selbst
([Die Content-REST-API](rest-und-openapi.md)) beschreiben die Content-API: nur die Klassen und Felder, die graphql.ini
durchlässt, nach Bezeichner, mit JSON Schema und GraphQL-Typ, lesbar für alle, die das Schema lesen dürfen. Dieser
Bereich ist die Sicht der Administration auf die Definitionen: jede definierte Klasse, nach ID, auch die, die die
Content-API weglässt, mit dem, was der Vertrag nicht enthält.

| Nur in diesem Bereich | |
|---|---|
| Klasse | `id`, `remoteId`, `groups`, `alwaysAvailable`, `initialLanguage`, `objectNamePattern`, `urlAliasPattern`, `sortField` und `sortOrder` (die Standardsortierung der Kinder eines neuen Knotens), `names` und `descriptions` in jeder Sprache, `objectCount`, `creatorId`, `modifierId`, `created`, `modified`, `draft` (jemand bearbeitet sie im Klasseneditor), `inApi` |
| Attribut | `id`, `placement`, `category` (der Reiter des Bearbeitungsformulars), `informationCollector`, `names` und `descriptions` in jeder Sprache, `inApi` |
| außerdem | die Klassengruppen mit der Zahl ihrer Klassen; die Datentypen der Installation, was jeder kann und wie oft er verwendet wird |

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `contentclasses.list` | `GET /api/content/v1/contentclasses` | `contentclassesList` | die definierten Klassen nach Namen: `id`, `identifier`, `remoteId`, `groups`, `container`, `alwaysAvailable`, `attributeCount`, `objectCount`, `inApi`, `modified`; Filter `groupId`, `q` (Name oder Bezeichner enthält), `remoteId`, `container` |
| `contentclasses.groups` | `GET /api/content/v1/contentclasses/groups` | `contentclassesGroups` | die Klassengruppen nach Namen mit `classCount` |
| `contentclasses.datatypes` | `GET /api/content/v1/contentclasses/datatypes` | `contentclassesDatatypes` | die Datentypen aus `content.ini [DataTypeSettings] AvailableDataTypes[]`: `translatable`, `searchable`, `informationCollector`, `inUse` (Attribute definierter Klassen) |
| `contentclasses.get` | `GET /api/content/v1/contentclasses/{id}` | `contentclassesGet` | eine Klasse mit allem oben und ihren `attributes` in der Reihenfolge des Bearbeitungsformulars |

**Standardmäßig aus.** Je Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=contentclasses
```

## Beispiele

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

`names` und `descriptions` ordnen Sprachcodes Texte zu und lassen Sprachen ohne Text weg (`{}`, wenn es keinen gibt).
`sortField` ist der Name, den der Kernel verwendet (`path`, `published`, `modified`, `section`, `depth`,
`class_identifier`, `class_name`, `priority`, `name`, `modified_subnode`, `node_id`, `contentobject_id`,
`is_invisible`). `inApi` sagt, ob die Content-API die Klasse oder das Feld ausliefert: false für eine Klasse in
`ExcludedClassList[]` oder außerhalb von `ClassList[]` und für ein Feld in `HiddenFieldList[]` oder mit einem Datentyp
aus `HiddenDatatypeList[]` (graphql.ini). `objectCount` zählt veröffentlichte Objekte. `draft` ist null, außer jemand
hat die Klasse im Klasseneditor geöffnet.

## Was der Bereich nie antwortet

Keinen Standardwert und keine Datentyp-Einstellung eines Attributs (die Spalten `data_int`, `data_text` ..., die
Optionen einer Auswahl): ein Standardtext ist Inhalt, den eine Redakteurin geschrieben hat, und die Content-API liefert
die Optionen einer Auswahl für die Felder, die sie ausliefert. Keinen Feldwert irgendeines Objekts. Ein Lesen schreibt
nie: die gespeicherte Remote-ID wird geantwortet, wie sie ist (null, wenn eine Klasse keine hat), wo der Kernel sonst
eine erfinden und speichern würde.

## Die Dienste-Brücke

Die überbrückten Funktionen von `expclass` und `expclassgroup`, die dasselbe lesen (25, etwa
`services.expclass.get`, `services.expclassgroup.list`), sind zugunsten dieses Bereichs über
`[EzjscoreBridgeSettings] SupersededFunctionList[]` als veraltet markiert
([Die Dienste-Brücke](dienste-bruecke.md#eine-funktion-die-ein-funktionsbereich-ersetzt)): sie werden weiter
ausgeliefert, ihre Beschreibung nennt die Operation, die stattdessen zu verwenden ist, und die Vertragsprüfung lässt
ein späteres Release sie entfernen.

## Berechtigungen

| Operation | Richtlinie | Öffentliche Anfrage |
|---|---|---|
| alle vier | `class/*` (das Klassenmodul der Administration, die Richtlinie der `expclass`-Dienste) | nie (intern) |

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 401 / 403 | `unauthorized` / `forbidden` | nicht angemeldet; kein `class/*` |
| 404 | `not_found` | eine Klassen-ID, die keine definierte Klasse ist; eine `groupId`, die es nicht gibt; der Bereich ist aus |
| 422 | `invalid` | ein Parameter außerhalb seines Schemas (mit `errors`) |

## Tests

`tests/tests/kernel/classes/api/expApiContentClassOperationsTest.php`: gültige Deskriptoren, die nur lesen und ihre
Probleme nennen, der Bereich registriert und aus, nur `class/*` und nie öffentlich, die Formen (die Sortiernamen wie
der Kernel sie nennt, Übersetzungen als Objekt), `/contentclasses/groups` vor `/contentclasses/{id}` geroutet, kein
Standardwert und keine Datentyp-Einstellung gelesen, und die überbrückten Klassenfunktionen zugunsten von Operationen
des Bereichs veraltet. `expApiEzjscoreBridgeTest::testAFunctionAFeatureSetReplacesIsDeprecatedNotRemoved` deckt die
Seite der Brücke ab.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
- [Die Content-REST-API und der Vertrag](rest-und-openapi.md)
- [Die Dienste-Brücke](dienste-bruecke.md)
