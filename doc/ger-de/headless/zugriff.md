# Zugriff: was darf ich?

**Worum es geht.** Der Bereich `access` ([Funktionsbereiche](funktionsbereiche.md)) sagt einem Frontend, was der
Anfragende tun darf, damit es nur Aktionen zeigt, die funktionieren: einen Bearbeiten-Knopf, ein Menü "Neuer Artikel",
einen Übersetzen-Link, einen Warenkorb-Knopf.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `access.capabilities` | `GET /api/content/v1/access/capabilities?nodeIds=2,61` | `accessCapabilities` | je Knoten (bis 50): `read`, `edit`, `remove`, `hide`, `move`, `addLocation`, `removeLocation`, `create` und `createClasses` (Klassenbezeichner, die darunter angelegt werden dürfen), `editLanguages` und `createLanguages`, `diff` |
| `access.check` | `GET /api/content/v1/access/check?functions=content/create,shop/buy` | `accessCheck` | je Modul/Funktion (bis 50): `yes`, `limited` oder `no` |

**Die Antworten, genau.** Beide stehen im Kernvertrag (`AccessCapabilities`, `AccessNode`, `AccessChecks`,
`AccessResult`); jedes Element ist immer da, und kein anderes:

| Schema | Elemente |
|---|---|
| `AccessCapabilities` | `signedIn` (boolean: die Anfrage läuft als angemeldeter Benutzer), `nodes` (je unterschiedlicher Knoten-ID ein `AccessNode`, in der Reihenfolge von `nodeIds`) |
| `AccessNode` | `nodeId` (integer), `read`, `edit`, `remove`, `hide`, `move`, `addLocation`, `removeLocation`, `create`, `diff` (booleans), `createClasses`, `editLanguages`, `createLanguages` (Listen von Strings, auch leer). `create` ist genau dann true, wenn `createClasses` nicht leer ist. Ein Knoten, den der Anfragende nicht lesen darf oder den es nicht gibt, antwortet `read: false`, alle anderen booleans false und alle Listen leer |
| `AccessChecks` | `items` (je unterschiedlichem Paar aus `functions` ein `AccessResult`, in dessen Reihenfolge) |
| `AccessResult` | `module`, `function` (Strings, wie gefragt), `access`: `yes` (ohne Einschränkungen), `limited` (durch Sektionen, Teilbäume, Klassen o. ä., die nicht genannt werden) oder `no` (auch für ein Modul oder eine Funktion, die es nicht gibt) |

**Wer.** Öffentliche Operationen: jeder fragt nach sich selbst, anonyme Anfragen nach der anonymen Rolle. Die Antworten
wenden die Richtlinien des Anfragenden mit ihren Einschränkungen auf die Knoten an, zeigen eine Einschränkung aber nie:
`access.check` antwortet `limited`, ohne Sektionen, Teilbäume oder Klassen zu nennen. Ein nicht lesbarer Knoten ergibt
nur `read: false`, wie ein Knoten, den es nicht gibt. Die Operation selbst prüft beim Ausführen erneut.

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=access
```
