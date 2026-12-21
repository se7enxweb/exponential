---
title: file.ini [eZDFSS3Settings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [eZDFSS3Settings] in file.ini: Bucket, Region, Prefix, PublicBaseUrl, MultipartThreshold, PartSize, Profile, AccessKeyIdSecret ..."
keywords: Einstellung, file.ini, eZDFSS3Settings, INI, setting, Bucket, Region, Prefix, PublicBaseUrl, MultipartThreshold, PartSize, Profile, AccessKeyIdSecret, SecretAccessKeySecret, Endpoint, UsePathStyleEndpoint, ConnectTimeout, Timeout, PresignedUploads, PresignedUploadTTL, PresignedUploadMaxSize
type: generated
generated: exp:help:examples
---
# file.ini [eZDFSS3Settings]

Der Block `[eZDFSS3Settings]` von `settings/file.ini`, mit 16 Einstellung(en).

> Optionaler Name der Datenbanktabelle, in der Caches gespeichert werden sollen  
> Nützlich für Staging, wenn Speichereinträge und Datenbank  
> zwischen verschiedenen Exponential-Installationen geteilt werden, die Caches aber nicht.  
> MetaDataTableNameCache=  

Bearbeiten Sie `settings/file.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/file.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/file.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/file.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Bucket

> Der Objektspeicher von DFSBackend=expDFSFileHandlerS3Backend (doc/eng-us/features/6.0/dfs-s3-backend.md).  
> Bucket-Name und Region; beide erforderlich. Ein S3-kompatibler Speicher akzeptiert jede Region (us-east-1).  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
Bucket=
*/ ?>
```

## Region

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
Region=
*/ ?>
```

## Prefix

> Schlüsselpräfix, damit sich mehrere Installationen einen Bucket teilen können (z. B. site-a/). Leer: Die DFS-Pfade sind die Schlüssel.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
Prefix=
*/ ?>
```

## PublicBaseUrl

> Adresse, von der Dateien ausgeliefert werden: ein CDN (CloudFront mit Origin Access auf den Bucket) oder die eigene Adresse des Buckets.  
> Bild- und Datei-URLs zeigen dann dorthin und gehen nie durch PHP. Leer: URLs bleiben wie beim NFS-Backend.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
PublicBaseUrl=
*/ ?>
```

## MultipartThreshold

> Dateien, die größer als MultipartThreshold MB sind, werden in Teilen von PartSize MB (mindestens 5) hochgeladen  

Standard: `16`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
MultipartThreshold=16
*/ ?>
```

## PartSize

Standard: `16`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
PartSize=16
*/ ?>
```

## Profile

> Zugangsdaten. Leer (auf AWS empfohlen): die Standard-Provider-Kette des AWS SDK - Umgebungsvariablen  
> AWS\_ACCESS\_KEY\_ID/AWS\_SECRET\_ACCESS\_KEY/AWS\_SESSION\_TOKEN, Web Identity, das gemeinsame Profil, die ECS-Task-Rolle,  
> das EC2-Instanzprofil oder die Lambda-Ausführungsrolle. Profile nennt ein Profil der gemeinsamen Credentials-Datei.  
> Außerhalb von AWS nennen Sie zwei Geheimnisse des Geheimnisspeichers des Kernels (Setup > Secrets): env:<VARIABLE> für eine  
> Umgebungsvariable oder den Namen eines gespeicherten Geheimnisses. Schreiben Sie nie einen Schlüssel selbst in eine INI-Datei.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
Profile=
*/ ?>
```

## AccessKeyIdSecret

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
AccessKeyIdSecret=
*/ ?>
```

## SecretAccessKeySecret

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
SecretAccessKeySecret=
*/ ?>
```

## Endpoint

> S3-kompatibler Speicher: seine Adresse (https://s3.example.com) und, für MinIO und die meisten anderen, Path-Style-Adressierung  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
Endpoint=
*/ ?>
```

## UsePathStyleEndpoint

Standard: `false`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
UsePathStyleEndpoint=false
*/ ?>
```

## ConnectTimeout

> Sekunden, die auf eine Verbindung gewartet wird; Sekunden, die eine Anfrage dauern darf (0: keine Grenze)  

Standard: `5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
ConnectTimeout=5
*/ ?>
```

## Timeout

Standard: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
Timeout=0
*/ ?>
```

## PresignedUploads

> enabled: Uploads (Datei-, Bild- und Medienfelder der Administration, Frontend-Formulare, die REST- und Headless-APIs) gehen vom  
> Browser direkt in den Bucket, mit einer vorsignierten Adresse, die PresignedUploadTTL Sekunden gültig ist, bis zu  
> PresignedUploadMaxSize MB, statt durch PHP (Richtlinie directupload/presign; expDirectUpload). Braucht die  
> CORS-Regel des Buckets für PUT von der Adresse der Website (doc/eng-us/features/6.0/dfs-s3-backend.md).  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
PresignedUploads=disabled
*/ ?>
```

## PresignedUploadTTL

Standard: `900`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
PresignedUploadTTL=900
*/ ?>
```

## PresignedUploadMaxSize

Standard: `1024`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSS3Settings]
PresignedUploadMaxSize=1024
*/ ?>
```

## Siehe auch

- [Alle Blöcke von file.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/file.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
