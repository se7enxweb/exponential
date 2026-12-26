# API-Endpunkt (`api_endpoint`)

Dokumentiert einen Endpunkt einer Web-API: Methode, Pfad, Authentifizierung, Parameter und eine Beispielantwort.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `plug` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=api_endpoint` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `method` | Methode | Auswahl | Pflicht; Vorgabe `GET`; `GET` (GET), `POST` (POST), `PUT` (PUT), `PATCH` (PATCH), `DELETE` (DELETE) |
| `path` | Pfad | Text | Pflicht; –300 |
| `auth` | Authentifizierung | Auswahl | Vorgabe `token`; `none` (Keine), `token` (Bearer-Token), `oauth` (OAuth 2), `basic` (Basic) |
| `data` | Parameter: Typ, Pflicht, Beschreibung | Mehrzeiliger Text | –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="api_endpoint" custom:method="GET" custom:path="/api/v1/items/{id}" custom:data="id=integer, required, The id of the item"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/api_endpoint.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
