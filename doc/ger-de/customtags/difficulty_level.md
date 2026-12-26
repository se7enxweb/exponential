# Schwierigkeitsgrad (`difficulty_level`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Markiert, wie schwer eine Anleitung oder Übung ist: Einsteiger, Fortgeschrittene, Profis oder Experten.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[difficulty_level]
Label=Difficulty level
Description=Marks how hard a guide or exercise is: beginner, intermediate, advanced or expert.
Family=layout
Since=6.0.15
Icon=level
CustomAttributes[]
CustomAttributes[]=level
AttributeType[level]=select
AttributeDefault[level]=beginner
AttributeOptions[level]=beginner;intermediate;advanced;expert
AttributeLabel[level]=Level
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="difficulty_level" custom:level="beginner"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="difficulty_level" level="beginner"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="difficulty_level" level="purple">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'difficulty_level' at /section/paragraph[1]/custom[1]: The attribute 'level' must be one of: beginner, intermediate, advanced, expert.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Schwierigkeitsgrad**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `level` | select | Auswahlliste: beginner, intermediate, advanced, expert (Standard beginner) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/difficulty_level-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-difficulty-level exp-tag-difficulty-level--level-beginner" data-exp-tag="difficulty_level">Beginner</span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-difficulty-level exp-tag-difficulty-level--level-beginner" data-exp-tag="difficulty_level">Beginner</span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-difficulty-level exp-tag-difficulty-level--level-beginner" data-exp-tag="difficulty_level">Beginner</span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "difficulty_level",
    "tag": "difficulty_level",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "level",
        "type": "select",
        "value": "beginner"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
