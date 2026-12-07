# Formulare

**Worum es geht.** Der Bereich `forms` ([Funktionsbereiche](funktionsbereiche.md)) bringt die Formulare der
Informationssammlung in den Vertrag: Feedback- und Kontaktformulare, Anmeldungen, Umfragen; jedes Inhaltsobjekt,
dessen Klasse sammelnde Attribute hat. Ein Frontend liest die Felder eines Formulars und das JSON-Schema einer
Einsendung, stellt das Formular selbst dar und prüft es (Zod oder Valibot aus dem Schema generiert), sendet es ab,
und Redakteure lesen die Einsendungen.

| Operation | REST | GraphQL | Wer | Was |
|---|---|---|---|---|
| `forms.definition` | `GET /api/content/v1/forms/forms/{nodeId}` | `formsDefinition` | wer den Knoten lesen darf | Name, Sammeltyp, ob Anonyme absenden dürfen, Behandlung (multiple, unique, overwrite), die Felder und `schema`, das JSON-Schema (2020-12) von `values` |
| `forms.submit` | `POST /api/content/v1/forms/forms/{nodeId}/submissions` | `formsSubmit` | wie die Formularansicht es erlaubt | `{values: {Bezeichner: Wert}}`; antwortet `collectionId`, `handling` und `mailSent` |
| `forms.submissions` | `GET /api/content/v1/forms/forms/{nodeId}/submissions[?limit=&offset=]` | `formsSubmissions` | `infocollector/read` | die Einsendungen, neueste zuerst, mit ihren Werten |

**Absenden.** Eine Einsendung läuft durch denselben Code wie die Formularansicht (`content/collectinformation`):
`collect.ini` entscheidet, ob Anonyme absenden dürfen und ob ein Benutzer einmal absendet (`unique`, beim zweiten Mal
409 `already_submitted`) oder die frühere Einsendung ersetzt (`overwrite`); jeder Datentyp prüft seinen Wert. Ein
weggelassenes Feld wird leer gesendet, wie das Formular ein leeres Eingabefeld sendet. Füllbar sind ezstring, eztext,
ezemail, ezinteger, ezfloat, ezboolean und ezoption (die Auswahl-ID); andere Felder tragen `supported: false`. Nach dem
Speichern geht die Mail des Formulars hinaus, wenn `collect.ini [EmailSettings] SendEmailList[]` den Sammeltyp nennt,
mit derselben Vorlage `design:content/collectedinfomail/<typ>.tpl`. `mailSent` sagt, ob der Mailtransport sie annahm;
gespeichert wird die Einsendung in jedem Fall.

**Fehler.** 404 `not_found`, 401 (anonyme Einsendung, wo sie nicht erlaubt ist), 403 `forbidden` (der Benutzer darf es nicht einsenden), 409 `already_submitted` oder
`not_api_submittable`, 422 `invalid` mit `errors[]` (`field`, `message`: die Meldung des Datentyps), 422 `unknown_field`
mit `errors[]` für den Wert eines Felds, das die Definition nicht anbietet. Das OpenAPI-Dokument führt diese Antworten
für `formsSubmit`, und `Problem.code` enthält jeden Code, den eine Operation nennt.
Anonyme Anfragen unterliegen den Ratenlimits der API; ein öffentlicher Leseschlüssel kann nicht absenden (Mutationen
brauchen den Scope `edit`), eine anonyme Anfrage ohne Schlüssel schon.

**Einsendungen** werden ohne die Benutzerkennung (ein Hash der Sitzung oder Adresse) geliefert; `creatorId` ist der
absendende Benutzer (der anonyme Benutzer bei einer anonymen Einsendung).

**Verborgene Felder.** Felder, die graphql.ini `HiddenFieldList[]` und `HiddenDatatypeList[]` verbergen, stehen nicht in
der Definition (standardmäßig die Empfänger- und Absenderadressen der Standard-Formularklassen), dieselbe Regel wie in
der GraphQL-API. Eine Definition enthält keine gespeicherten Werte; ein nicht verborgenes E-Mail-Feld des Besuchers
bleibt. Ein Formular mit einem verborgenen Pflichtfeld kann über die API nicht abgeschickt werden: seine Definition sagt
`apiSubmittable: false`, und `formsSubmit` antwortet 409 `not_api_submittable`. **Eine Einsendung nimmt nur die
Felder der Definition**: ein Wert für ein verborgenes Feld, ein Feld, das nichts sammelt (der eingestellte Empfänger
des Formulars), oder ein anderes Attribut wird mit 422 `unknown_field` abgelehnt, bevor etwas gespeichert oder
verschickt wird; die API kann die Adresse, an die ein Formular schreibt, also nie setzen.

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=forms
```
