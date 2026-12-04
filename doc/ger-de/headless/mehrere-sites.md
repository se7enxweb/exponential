# Mehrere Sites

**Worum es geht.** Der Bereich `sites` ([Funktionsbereiche](funktionsbereiche.md)) sagt einem Frontend, welche
Siteaccesses eine Installation hat und wie sie eingerichtet sind, über den API-Vertrag: Sprachen, Wurzelknoten, Design,
Adresse und eine geprüfte Auswahl von Einstellungen. Ein Frontend für mehrere Sites oder Sprachen baut daraus sein
Routing und seine Sprachauswahl, statt Einstellungen zu kopieren.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `sites.list` | `GET /api/content/v1/sites/sites` | `sitesList` | die Siteaccesses, die der Anfragende sehen darf, und der der Anfrage |
| `sites.site` | `GET /api/content/v1/sites/sites/{name}` | `sitesSite` | einer: Locale, `SiteLanguageList[]` in Fallback-Reihenfolge, Wurzelknoten, Design, Adresse, `requireLogin` |
| `sites.config` | `GET /api/content/v1/sites/sites/{name}/config` | `sitesConfig` | die Einstellungen aus `[SitesApiSettings] ExposedSettingList[]`, wie dieser Siteaccess sie sieht |

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=sites

[SitesApiSettings]
PublicSiteAccessList[]=eng
PublicSiteAccessList[]=ger
```

## Wer welchen Siteaccess sieht

- Eine Anfrage ohne `setup/system_info` (anonym, öffentlicher Leseschlüssel, Redakteur) sieht den Siteaccess der
  Anfrage und die aus `PublicSiteAccessList[]` (standardmäßig keine). Jeder andere Name ergibt 404.
- Eine nicht öffentliche Anfrage mit `setup/system_info` sieht jeden Siteaccess aus `AvailableSiteAccessList[]`,
  Administrationen eingeschlossen.

## Einstellungen

`ExposedSettingList[]` nennt Einstellungen als `<Datei>/<Gruppe>/<Name>`. **Ein Name einer Datenbank, von Mail,
Passwort, Geheimnis, Schlüssel, Token, Salt, Server, Benutzer oder Port wird nie geliefert**, auch wenn eine Site ihn
listet. Jeder Wert wird mit den Einstellungen dieses Siteaccess gelesen.

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 404 | `not_found` | ein Siteaccess, den der Anfragende nicht sehen darf, oder der Bereich ist aus |

## Als Nächstes in diesem Bereich

Domains aus Katalyst und ezurlmultisite (`sites.domains`).

## Tests

`tests/tests/kernel/classes/api/expApiSiteOperationsTest.php`.

## Verwandte Seiten

- [Sprachen (i18n)](sprachen-i18n.md)
- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
