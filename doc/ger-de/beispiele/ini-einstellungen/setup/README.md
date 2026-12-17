---
title: setup.ini
audience: developer, admin
category: examples
order: 10
summary: Die Blöcke und Einstellungen von setup.ini.
keywords: Beispiele, Referenz, setup.ini, examples, reference
type: generated
generated: exp:help:examples
---
# setup.ini

Die ausgelieferten Einstellungen von `settings/setup.ini`: 66 Blöcke, 390 Einstellungen.

> Exponential-Konfigurationsdatei für eZ Setup  
>
> HINWEIS: Es wird nicht empfohlen, diese Datei direkt zu bearbeiten; legen Sie stattdessen  
>       eine Datei in override an, um die Werte zu setzen,  
>       die Ihre Website braucht. Legen Sie entweder  
>       eine Datei settings/override/setup.ini.append oder  
>       settings/override/setup.ini.append.php an, für mehr Sicherheit  
>       im Modus ohne virtuellen Host (die .php-Datei ist eventuell schon vorhanden  
>       und kann dafür verwendet werden).  
>
> Diese Datei enthält Einstellungen für alle Tests, die  
> das Setup ausführt, und einige Einstellungen für das  
> Setup-System selbst.  

| Block | Einstellungen |
|---|---|
| [RegistrationSettings](RegistrationSettings.md) | 1 |
| [phpversion](phpversion.md) | 3 |
| [ezcversion](ezcversion.md) | 3 |
| [php_session](php_session.md) | 2 |
| [memory_limit](memory_limit.md) | 1 |
| [execution_time](execution_time.md) | 1 |
| [directory_permissions](directory_permissions.md) | 1 |
| [settings_permission](settings_permission.md) | 1 |
| [open_basedir](open_basedir.md) | 0 |
| [file_upload](file_upload.md) | 1 |
| [database_extensions](database_extensions.md) | 2 |
| [database_all_extensions](database_all_extensions.md) | 2 |
| [image_conversion](image_conversion.md) | 2 |
| [texttoimage_functions](texttoimage_functions.md) | 2 |
| [zlib_extension](zlib_extension.md) | 2 |
| [dom_extension](dom_extension.md) | 2 |
| [curl_extension](curl_extension.md) | 2 |
| [iconv_extension](iconv_extension.md) | 2 |
| [xsl_extension](xsl_extension.md) | 2 |
| [intl_extension](intl_extension.md) | 2 |
| [imagemagick_program](imagemagick_program.md) | 6 |
| [DatabaseSettings](DatabaseSettings.md) | 42 |
| [DatabaseChoiceSettings](DatabaseChoiceSettings.md) | 3 |
| [DatabaseChoice_sqlite3](DatabaseChoice_sqlite3.md) | 7 |
| [DatabaseChoice_pgsql](DatabaseChoice_pgsql.md) | 8 |
| [DatabaseChoice_libsql](DatabaseChoice_libsql.md) | 7 |
| [DatabaseChoice_turso](DatabaseChoice_turso.md) | 7 |
| [DatabaseChoice_odbc_pgsql](DatabaseChoice_odbc_pgsql.md) | 7 |
| [DatabaseChoice_cockroachdb](DatabaseChoice_cockroachdb.md) | 8 |
| [DatabaseChoice_yugabytedb](DatabaseChoice_yugabytedb.md) | 8 |
| [DatabaseChoice_neon](DatabaseChoice_neon.md) | 7 |
| [DatabaseChoice_supabase](DatabaseChoice_supabase.md) | 7 |
| [DatabaseChoice_aurorapostgresql](DatabaseChoice_aurorapostgresql.md) | 7 |
| [DatabaseChoice_mongodb](DatabaseChoice_mongodb.md) | 8 |
| [DatabaseChoice_ferretdb](DatabaseChoice_ferretdb.md) | 7 |
| [DatabaseChoice_documentdb](DatabaseChoice_documentdb.md) | 7 |
| [DatabaseChoice_cosmosdb](DatabaseChoice_cosmosdb.md) | 7 |
| [DatabaseChoice_cosmosdbvcore](DatabaseChoice_cosmosdbvcore.md) | 7 |
| [DatabaseChoice_mysqli](DatabaseChoice_mysqli.md) | 8 |
| [DatabaseChoice_odbc_mysql](DatabaseChoice_odbc_mysql.md) | 7 |
| [DatabaseChoice_tidb](DatabaseChoice_tidb.md) | 8 |
| [DatabaseChoice_vitess](DatabaseChoice_vitess.md) | 7 |
| [DatabaseChoice_singlestore](DatabaseChoice_singlestore.md) | 8 |
| [DatabaseChoice_xpand](DatabaseChoice_xpand.md) | 7 |
| [DatabaseChoice_aurora](DatabaseChoice_aurora.md) | 7 |
| [DatabaseChoice_percona](DatabaseChoice_percona.md) | 7 |
| [DatabaseChoice_pxc](DatabaseChoice_pxc.md) | 7 |
| [DatabaseChoice_dolt](DatabaseChoice_dolt.md) | 8 |
| [DatabaseChoice_oceanbase](DatabaseChoice_oceanbase.md) | 7 |
| [DatabaseChoice_oci8](DatabaseChoice_oci8.md) | 8 |
| [DatabaseChoice_sqlserver](DatabaseChoice_sqlserver.md) | 7 |
| [DatabaseChoice_odbc_sqlserver](DatabaseChoice_odbc_sqlserver.md) | 7 |
| [DatabaseChoice_firebird](DatabaseChoice_firebird.md) | 7 |
| [DatabaseChoice_duckdb](DatabaseChoice_duckdb.md) | 7 |
| [DatabaseChoice_db2](DatabaseChoice_db2.md) | 7 |
| [DatabaseChoice_odbc_db2](DatabaseChoice_odbc_db2.md) | 7 |
| [DatabaseChoice_informix](DatabaseChoice_informix.md) | 7 |
| [DatabaseChoice_hana](DatabaseChoice_hana.md) | 8 |
| [DatabaseChoice_monetdb](DatabaseChoice_monetdb.md) | 7 |
| [DatabaseChoice_rqlite](DatabaseChoice_rqlite.md) | 8 |
| [DatabaseChoice_alloydb](DatabaseChoice_alloydb.md) | 8 |
| [DatabaseChoice_timescaledb](DatabaseChoice_timescaledb.md) | 8 |
| [DatabaseChoice_citus](DatabaseChoice_citus.md) | 8 |
| [DatabaseChoice_ase](DatabaseChoice_ase.md) | 7 |
| [DemoSettings](DemoSettings.md) | 1 |
| [SiteTemplates](SiteTemplates.md) | 3 |

- [Alle Beispiele](../../README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/setup.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
