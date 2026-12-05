# Navigation

**Worum es geht.** Der Bereich `navigation` ([Funktionsbereiche](funktionsbereiche.md)) gibt einem Frontend seine Menüs
und die Brotkrumen, so wie der Anfragende sie lesen darf.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `navigation.menu` | `GET /api/content/v1/navigation/menu[?rootNodeId=&kind=&classes=&depth=&limit=]` | `navigationMenu` | der Baum unter einem Knoten (Standard: die Wurzel der Site), 1 bis 4 Ebenen, höchstens `limit` Kinder je Ebene; jeder Eintrag mit `nodeId`, `name`, `url`, `classIdentifier`, `hasChildren`, `children` |
| `navigation.breadcrumb` | `GET /api/content/v1/navigation/breadcrumb?nodeId=` | `navigationBreadcrumb` | der Pfad von der Wurzel der Site zum Knoten |

**Welche Einträge.** `kind=top` (Standard) nimmt die Klassen von `menu.ini [MenuContentSettings] TopIdentifierList[]`,
`kind=left` die von `LeftIdentifierList[]`, `kind=all` alle; `classes=` nennt sie stattdessen. Kinder in der Sortierung
ihres Elternknotens, verborgene Knoten wie der Siteaccess sie zeigt. Die Wurzel ist `content.ini [NodeSettings]
RootNode` des Siteaccess; `url` ist die Adresse ab dieser Wurzel.

**Wer.** Öffentlich: nur Knoten, die der Anfragende lesen darf.

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=navigation
```
