---
title: site.ini
audience: developer, admin
category: examples
order: 10
summary: Die Blöcke und Einstellungen von site.ini.
keywords: Beispiele, Referenz, site.ini, examples, reference
type: generated
generated: exp:help:examples
---
# site.ini

Die ausgelieferten Einstellungen von `settings/site.ini`: 93 Blöcke, 807 Einstellungen.

> Exponential-Konfigurationsdatei.  
>
> HINWEIS: Es wird nicht empfohlen, diese Datei direkt zu bearbeiten; legen Sie stattdessen  
>       eine Datei in override an, um die Werte zu setzen,  
>       die Ihre Website braucht. Legen Sie entweder  
>       eine Datei settings/override/site.ini.append oder  
>       settings/override/site.ini.append.php an, für mehr Sicherheit  
>       im Modus ohne virtuellen Host (die .php-Datei ist eventuell schon vorhanden  
>       und kann dafür verwendet werden).  

| Block | Einstellungen |
|---|---|
| [Cache](Cache.md) | 2 |
| [Cache_rest](Cache_rest.md) | 5 |
| [Cache_restRoutes](Cache_restRoutes.md) | 5 |
| [Cache_exphelpcontent](Cache_exphelpcontent.md) | 5 |
| [Cache_smarty](Cache_smarty.md) | 4 |
| [Cache_twig](Cache_twig.md) | 4 |
| [Cache_searchsuggest](Cache_searchsuggest.md) | 5 |
| [SiteSearchSuggestSettings](SiteSearchSuggestSettings.md) | 10 |
| [DatabaseSettings](DatabaseSettings.md) | 37 |
| [PageAnchorSettings](PageAnchorSettings.md) | 20 |
| [SpeculationSettings](SpeculationSettings.md) | 7 |
| [Event](Event.md) | 1 |
| [RunnableSettings](RunnableSettings.md) | 2 |
| [ExtensionSettings](ExtensionSettings.md) | 6 |
| [InformationCollectionSettings](InformationCollectionSettings.md) | 1 |
| [Session](Session.md) | 14 |
| [UserSessionSettings](UserSessionSettings.md) | 12 |
| [DebugSettings](DebugSettings.md) | 17 |
| [RequestLogSettings](RequestLogSettings.md) | 4 |
| [HTMLForms](HTMLForms.md) | 2 |
| [URLTranslator](URLTranslator.md) | 15 |
| [AppendNodeIDFilterSettings](AppendNodeIDFilterSettings.md) | 1 |
| [SiteSettings](SiteSettings.md) | 18 |
| [AdminEnvironment](AdminEnvironment.md) | 7 |
| [AdminSiteAccessMenu](AdminSiteAccessMenu.md) | 5 |
| [SiteDataSettings](SiteDataSettings.md) | 1 |
| [SearchSettings](SearchSettings.md) | 15 |
| [UserSettings](UserSettings.md) | 45 |
| [PasswordSettings](PasswordSettings.md) | 11 |
| [PasswordChangeRequiredSettings](PasswordChangeRequiredSettings.md) | 1 |
| [SignInSecondFactorSettings](SignInSecondFactorSettings.md) | 2 |
| [PasskeySettings](PasskeySettings.md) | 23 |
| [ContentFieldMarkerSettings](ContentFieldMarkerSettings.md) | 1 |
| [ReauthSettings](ReauthSettings.md) | 8 |
| [ReauthGroup_account](ReauthGroup_account.md) | 2 |
| [ReauthGroup_users](ReauthGroup_users.md) | 2 |
| [ReauthGroup_system](ReauthGroup_system.md) | 2 |
| [ReauthGroup_export](ReauthGroup_export.md) | 2 |
| [ReauthGroup_delete](ReauthGroup_delete.md) | 2 |
| [ReauthGroup_content](ReauthGroup_content.md) | 3 |
| [SiteAccessSettings](SiteAccessSettings.md) | 40 |
| [PortAccessSettings](PortAccessSettings.md) | 2 |
| [RoleSettings](RoleSettings.md) | 13 |
| [ConfigurationSettings](ConfigurationSettings.md) | 1 |
| [SiteAccessRules](SiteAccessRules.md) | 2 |
| [DesignSettings](DesignSettings.md) | 8 |
| [SetupSettings](SetupSettings.md) | 8 |
| [RegionalSettings](RegionalSettings.md) | 18 |
| [UnitSettings](UnitSettings.md) | 2 |
| [FileSettings](FileSettings.md) | 22 |
| [PageLayoutHooks](PageLayoutHooks.md) | 1 |
| [TemplateSettings](TemplateSettings.md) | 26 |
| [TemplateBridgeSettings](TemplateBridgeSettings.md) | 4 |
| [ContentSettings](ContentSettings.md) | 24 |
| [MailSettings](MailSettings.md) | 23 |
| [ShopSettings](ShopSettings.md) | 4 |
| [OverrideSettings](OverrideSettings.md) | 1 |
| [FormProcessSettings](FormProcessSettings.md) | 1 |
| [RSSSettings](RSSSettings.md) | 9 |
| [BackwardCompatibilitySettings](BackwardCompatibilitySettings.md) | 3 |
| [TipAFriend](TipAFriend.md) | 3 |
| [SSLZoneSettings](SSLZoneSettings.md) | 3 |
| [HTTPHeaderSettings](HTTPHeaderSettings.md) | 10 |
| [CacheUntilSettings](CacheUntilSettings.md) | 1 |
| [ContentSecurityPolicy](ContentSecurityPolicy.md) | 15 |
| [TimeZoneSettings](TimeZoneSettings.md) | 1 |
| [eZINISettings](eZINISettings.md) | 2 |
| [ProxySettings](ProxySettings.md) | 3 |
| [LinkCheck](LinkCheck.md) | 1 |
| [SettingsViewSettings](SettingsViewSettings.md) | 5 |
| [PostgreSQLWireSettings](PostgreSQLWireSettings.md) | 14 |
| [SQLServerSettings](SQLServerSettings.md) | 18 |
| [MongoWireSettings](MongoWireSettings.md) | 8 |
| [MySQLWireSettings](MySQLWireSettings.md) | 13 |
| [ODBCSettings](ODBCSettings.md) | 5 |
| [MSAccessSettings](MSAccessSettings.md) | 6 |
| [FirebirdSettings](FirebirdSettings.md) | 6 |
| [Db2Settings](Db2Settings.md) | 10 |
| [InformixSettings](InformixSettings.md) | 10 |
| [DuckDBSettings](DuckDBSettings.md) | 10 |
| [CassandraSettings](CassandraSettings.md) | 21 |
| [LibSQLSettings](LibSQLSettings.md) | 9 |
| [RqliteSettings](RqliteSettings.md) | 1 |
| [CouchbaseSettings](CouchbaseSettings.md) | 13 |
| [CouchDBSettings](CouchDBSettings.md) | 9 |
| [Neo4jSettings](Neo4jSettings.md) | 9 |
| [NeptuneSettings](NeptuneSettings.md) | 9 |
| [ArangoDBSettings](ArangoDBSettings.md) | 9 |
| [SurrealDBSettings](SurrealDBSettings.md) | 10 |
| [MonetDBSettings](MonetDBSettings.md) | 3 |
| [ClickHouseSettings](ClickHouseSettings.md) | 6 |
| [HANASettings](HANASettings.md) | 13 |
| [ASESettings](ASESettings.md) | 10 |

- [Alle Beispiele](../../README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
