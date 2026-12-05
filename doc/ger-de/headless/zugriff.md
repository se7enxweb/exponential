# Zugriff: was darf ich?

**Worum es geht.** Der Bereich `access` ([Funktionsbereiche](funktionsbereiche.md)) sagt einem Frontend, was der
Anfragende tun darf, damit es nur Aktionen zeigt, die funktionieren: einen Bearbeiten-Knopf, ein Menü "Neuer Artikel",
einen Übersetzen-Link, einen Warenkorb-Knopf.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `access.capabilities` | `GET /api/content/v1/access/capabilities?nodeIds=2,61` | `accessCapabilities` | je Knoten (bis 50): `read`, `edit`, `remove`, `hide`, `move`, `addLocation`, `removeLocation`, `create` und `createClasses` (Klassenbezeichner, die darunter angelegt werden dürfen), `editLanguages` und `createLanguages`, `diff` |
| `access.check` | `GET /api/content/v1/access/check?functions=content/create,shop/buy` | `accessCheck` | je Modul/Funktion (bis 50): `yes`, `limited` oder `no` |

**Wer.** Öffentliche Operationen: jeder fragt nach sich selbst, anonyme Anfragen nach der anonymen Rolle. Die Antworten
wenden die Richtlinien des Anfragenden mit ihren Einschränkungen auf die Knoten an, zeigen eine Einschränkung aber nie:
`access.check` antwortet `limited`, ohne Sektionen, Teilbäume oder Klassen zu nennen. Ein nicht lesbarer Knoten ergibt
nur `read: false`, wie ein Knoten, den es nicht gibt. Die Operation selbst prüft beim Ausführen erneut.

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=access
```
