# Galerie und Roadmap der Custom Tags

Jedes Custom Tag der [Custom-Tag-Bibliothek](custom-tag-bibliothek.md) des Kernels lässt sich in Aktion sehen, bevor
Sie es verwenden: Die Dokumentationssite zeigt die ganze Bibliothek unter
[doc.exponential.earth/custom-tags](https://doc.exponential.earth/custom-tags) und die noch kommenden Tags unter
[doc.exponential.earth/custom-tags/roadmap](https://doc.exponential.earth/custom-tags/roadmap). Hinzugefügt am
26. Dezember 2026, mit Exponential 6.0.15.

Niemand schreibt diese Seiten von Hand. Die Dokumentationssite ist eine Exponential-Installation, die dem Hauptzweig
des Kernels folgt, und die Seiten werden aus ihrer Custom-Tag-Registry erzeugt: Ein Tag, das in den Kernel kommt,
erscheint mit der nächsten Aktualisierung der Site in der Galerie und wechselt im selben Moment auf der Roadmap von
*Geplant* zu *Verfügbar*.

## Was die Galerie zeigt

- **Familien** mit der Anzahl ihrer Tags (Layout und Text, Medien, Daten und Inhalte, Handel und Marketing) und eine
  Suche in IDs, Bezeichnungen und Beschreibungen, auf Englisch und in der Sprache des Lesers.
- **Eine Familie oder eine Suche**: das Beispiel jedes Tags live dargestellt, so wie eine Seite Ihrer Site es
  darstellen würde, mit dem gespeicherten ezxml daneben.
- **Ein Tag** (`/custom-tags/(tag)/<id>`):
  - die Eckdaten: inline oder Block, was es enthalten darf (und welche Tags es als Einträge nimmt), seit welcher
    Version, ob es zur Standardauswahl gehört, ob es JavaScript braucht, ob es einen Drittanbieterdienst hinter der
    Einwilligungsfassade lädt, sein schema.org-Typ und seine Aliasse (alte IDs, die gespeicherte Inhalte noch
    verwenden dürfen);
  - die **gespeicherte Form**, das ezxml genau so, wie Sie es von Hand in der Quellansicht, einem Import, einem Skript
    oder den REST- und Content-APIs eingeben:

    ```xml
    <paragraph><custom name="agenda" custom:title="Programm"><paragraph>Text</paragraph></custom></paragraph>
    ```

  - die Attribute: der `custom:`-Name, die Feldbezeichnung, der Typ, Pflicht oder nicht, der Standardwert und die
    Regeln (Optionen, Bereich, Länge, URL-Schemata);
  - das Beispiel **in jeder Ausgabe dargestellt**: Web, E-Mail, Druck und Feeds, jeweils mit dem HTML, das sie
    ergeben, und die strukturierte Form, die die REST- und GraphQL-APIs liefern.

Das Beispiel eines Tags ist die gespeicherte Form auf seiner Seite in der Hilfe (`doc/eng-us/customtags/`). Ein Tag ohne
Beispiel, etwa ein Tag, das eine Site über eine Erweiterung in ihrer eigenen Dokumentationsinstallation hinzufügt,
bekommt ein aus seiner Definition erzeugtes Beispiel: jedes Attribut mit seinem Standardwert oder einem gültigen Wert
seines Typs.

## Was die Roadmap zeigt

Die für die Bibliothek geplanten Custom Tags, ein Tag je Zweck: aus einem Vergleich mit Blöcken, Shortcodes und
Makros anderer Systeme, aus schema.org und aus Branchenpaketen (Bildung, Gesundheit, Verwaltung, Veranstaltungen,
Immobilien und viele mehr). Zu jedem Tag: sein Zweck, seine Familie und ob es JavaScript braucht, einen
Drittanbieterdienst lädt oder einen schema.org-Typ trägt. Ein Filter zeigt eine Familie oder einen Status:

| Status | Bedeutung |
|---|---|
| Verfügbar | Das Tag ist Teil des Kernels; es verlinkt auf seine Galerieseite |
| Kommt mit 6.0.15 | Für die nächste Version geplant |
| Geplant | Für eine spätere Version geplant |

## In Ihrer eigenen Installation

Galerie und Roadmap sind Views der Erweiterung `exp_doc` der Dokumentationssite (`doc/customtags`,
`doc/customtagroadmap`); deren Dokumentation beschreibt die Einstellungen und wie die Roadmap-Datei aktualisiert wird.
Welche Tags Ihre eigenen Sites anbieten, legt `content.ini` fest (die Standardauswahl, je Siteaccess, je Feld und je
Rolle), wie die [Funktionsseite](custom-tag-bibliothek.md) beschreibt.

## Siehe auch

- [Die Custom-Tag-Bibliothek](custom-tag-bibliothek.md)
- [Referenz der Custom-Tag-Definition](../../referenz/custom-tag-definition.md)
- [Custom Tags: die Entwickleranleitung](../../anleitungen/custom-tags-entwickler.md)
