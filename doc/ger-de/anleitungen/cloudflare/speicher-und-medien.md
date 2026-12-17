---
title: Cloudflare R2, Images und Stream mit Exponential
audience: admin, hosting, developer
summary: Gespeicherte Dateien, Bilder und Videos mit Cloudflare - R2 als Bucket des S3-DFS-Backends des Kernels (Endpoint, Region, Pfad-Stil, Zugangsdaten aus dem Geheimnisspeicher, eine eigene Domain als PublicBaseUrl, direkte Uploads mit der CORS-Regel des Buckets, das Cluster-Gateway), Polish und Bildtransformationen neben den Bild-Aliasen von Exponential, und Cloudflare Stream für Videos, das nicht eingebaut ist.
keywords: Cloudflare, R2, S3, S3-kompatibel, DFS, eZDFSFileHandler, expDFSFileHandlerS3Backend, eZDFSS3Settings, Endpoint, r2.cloudflarestorage.com, Region=auto, UsePathStyleEndpoint, AccessKeyIdSecret, SecretAccessKeySecret, PublicBaseUrl, eigene Domain, PresignedUploads, CORS, exp:cluster:s3:check, exp:cluster:s3:migrate, index_cluster.php, CLUSTER_S3_ENDPOINT, Bild-Alias, image.ini, Polish, WebP, AVIF, Bildtransformationen, cdn-cgi/image, Cloudflare Images, Stream, Video, ezmedia, S3-compatible, custom domain, image alias, image transformations
type: guide
---
# Speicher und Medien

[Cloudflare-Anleitung](README.md) · Zurück: [Sicherheit](sicherheit.md) · Weiter: [Headless und Edge](headless-und-edge.md)

## Inhalt

1. [R2 als S3-DFS-Backend](#r2-als-s3-dfs-backend)
2. [Die Dateien aus R2 ausliefern](#die-dateien-aus-r2-ausliefern)
3. [Direkte Uploads nach R2](#direkte-uploads-nach-r2)
4. [Eine bestehende Installation nach R2 umziehen](#eine-bestehende-installation-nach-r2-umziehen)
5. [Bilder: Aliase, Polish und Transformationen](#bilder-aliase-polish-und-transformationen)
6. [Videos und Cloudflare Stream](#videos-und-cloudflare-stream)

## R2 als S3-DFS-Backend

Der Kernel speichert Dateien über sein S3-DFS-Backend in jedem Bucket, der die S3-API spricht
([Files in Amazon S3: the S3 DFS backend](../../../eng-us/features/6.0/dfs-s3-backend.md), englisch). R2 spricht diese
API, kann also `var/<site>/storage/` (Bilder, hochgeladene Dateien) und auf Wunsch die öffentlichen Cache-Dateien
aufnehmen. Die Tests des Kernels lassen das Backend gegen MinIO laufen; R2 ist nicht Teil dieses Testlaufs, prüfen Sie
Ihre Einrichtung also wie bei jedem S3-kompatiblen Speicher mit `exp:cluster:s3:check`, bevor Sie umstellen.

Voraussetzungen: der DFS-Cluster (`file.ini [ClusteringSettings] FileHandler=eZDFSFileHandler`) mit einer seiner
Metadaten-Datenbanken und das AWS SDK für PHP (`composer require aws/aws-sdk-php`).

1. Legen Sie bei Cloudflare einen R2-Bucket (privat) und ein **R2-API-Token** mit "Object Read & Write" nur für diesen
   Bucket an. Es liefert eine Access Key ID und einen Secret Access Key.
2. Legen Sie die beiden Geheimnisse dort ab, wo der Geheimnisspeicher des Kernels sie findet, zum Beispiel als
   Umgebungsvariablen von PHP-FPM oder Velocity (`R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`).
3. Konfigurieren Sie das Backend:

```ini
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DFSBackend=expDFSFileHandlerS3Backend

[eZDFSS3Settings]
Bucket=my-exponential-files
# R2 takes any region; "auto" is what Cloudflare documents
Region=auto
# the account's S3 endpoint, from the R2 overview page
Endpoint=https://<account-id>.r2.cloudflarestorage.com
UsePathStyleEndpoint=true
AccessKeyIdSecret=env:R2_ACCESS_KEY_ID
SecretAccessKeySecret=env:R2_SECRET_ACCESS_KEY
# optional: several installations in one bucket
Prefix=site-a/
# the custom domain of the bucket, see below
PublicBaseUrl=https://files.example.com
```

4. Prüfen Sie es und leeren Sie dann alle Caches:

```bash
./console exp:cluster:s3:check --siteaccess=<siteaccess>
```

Die Konto-ID ist Teil des Endpoints und kein Geheimnis, gehört aber trotzdem nicht in öffentliche Repositorys; die
Einstellungsdatei gehört nach `settings/override/`, das nicht veröffentlicht wird.

## Die Dateien aus R2 ausliefern

**Mit einer eigenen Domain** (empfohlen): Verbinden Sie in den R2-Einstellungen einen Host Ihrer Zone
(`files.example.com`) mit dem Bucket und tragen Sie ihn als `PublicBaseUrl` ein. Jede Bild- und Datei-URL, die die
Installation erzeugt, zeigt dann dorthin, die Dateien laufen nie durch PHP, und der Cache von Cloudflare steht vor dem
Bucket.

- Machen Sie nur Öffentliches öffentlich. Eine eigene Domain liefert jedes Objekt des Buckets aus; fügen Sie auf
  `files.example.com` eine eigene WAF-Regel hinzu, die jeden Pfad außerhalb von `var/*/storage/` sperrt (und der
  öffentlichen Cache-Pfade, wenn gepackte Skripte und Stylesheets im Bucket liegen). Private Dateien wie
  `var/*/cache/` dürfen nicht erreichbar sein.
- Verwenden Sie die Entwicklungsadresse `r2.dev` des Buckets nicht für eine Live-Website.
- Dateien hinter einem Leserecht (Downloads über `content/download`) laufen weiterhin durch PHP; signierte Download-URLs
  für private Dateien werden nicht erzeugt.

**Ohne eigene Domain** liefert das Cluster-Gateway (`index_cluster.php`) die Dateien aus R2 aus. In
`config.cluster.php`:

```php
define( 'CLUSTER_S3_BUCKET', 'my-exponential-files' );
define( 'CLUSTER_S3_REGION', 'auto' );
define( 'CLUSTER_S3_PREFIX', 'site-a/' );                                // optional
define( 'CLUSTER_S3_ENDPOINT', 'https://<account-id>.r2.cloudflarestorage.com' );
define( 'CLUSTER_S3_PATH_STYLE', true );
```

Das Gateway nimmt Zugangsdaten nur aus der Provider-Kette (Umgebungsvariablen); setzen Sie also `AWS_ACCESS_KEY_ID`
und `AWS_SECRET_ACCESS_KEY` für es.

## Direkte Uploads nach R2

Mit `PresignedUploads=enabled` geht eine in einem Formular gewählte Datei vom Browser direkt in den Bucket, und die
Anfrage an die Website trägt nur ein signiertes Ticket
([Direct uploads](../../../eng-us/features/6.0/dfs-s3-backend.md#direct-uploads-to-the-bucket), englisch). R2 nimmt
diese signierten `PUT`-Anfragen an. Fügen Sie dem Bucket eine CORS-Richtlinie hinzu (R2 > Bucket > Settings > CORS
Policy), die `PUT` von der Adresse der Website erlaubt:

```json
[{ "AllowedOrigins": ["https://www.example.com"], "AllowedMethods": ["PUT"], "AllowedHeaders": ["Content-Type"], "MaxAgeSeconds": 3600 }]
```

## Eine bestehende Installation nach R2 umziehen

Die Schritte sind die jedes S3-Speichers: Konfigurieren Sie `[eZDFSS3Settings]` bei unverändertem `DFSBackend`,
kopieren Sie die Dateien mit `./console exp:cluster:s3:migrate` (Dateien, die mit gleicher Größe schon im Bucket liegen,
werden übersprungen, der Befehl kann also erneut laufen), setzen Sie dann `DFSBackend=expDFSFileHandlerS3Backend` und
`PublicBaseUrl` und leeren Sie alle Caches. Um zurückzugehen, setzen Sie wieder das alte `DFSBackend`; die Migration
liest die alte Freigabe nur.

## Bilder: Aliase, Polish und Transformationen

Exponential erzeugt seine eigenen Bildvarianten: **Bild-Aliase** (`image.ini`), jeder eine Größe, ein Zuschnitt oder
eine Filterkette, neben dem Original gespeichert und in Templates genannt
(`{attribute_view_gui attribute=$node.data_map.image image_class='large'}`). Sie bleiben die maßgebliche Quelle: Der
Zuschnitt eines Redakteurs, der Fokuspunkt und die Filter des Alias gibt es nur dort.

Was Cloudflare hinzufügt:

| Cloudflare | Mit Exponential | Nötige Änderungen |
|---|---|---|
| **Polish** | komprimiert die Aliase am Edge neu und kann Browsern, die es annehmen, WebP ausliefern | keine; schalten Sie es für die Zone ein (bezahlte Tarife) |
| **Bildtransformationen** (`/cdn-cgi/image/<options>/<image URL>`) | skaliert einen Alias im Fluge weiter, für `srcset`-Breiten oder Pixeldichten | Ihre Templates bauen solche URLs; im Kernel gibt es keinen Operator dafür |
| **Cloudflare Images** (gespeicherte Bilder mit Varianten) | ein eigener Bildspeicher | nicht angebunden: Der Bild-Datentyp von Exponential speichert Dateien in seinem eigenen Speicher (oder in R2) |
| **Rocket Loader** | ändert, wie Seiten Skripte laden | testen Sie mit ausgenommener Administration; deren Skripte erwarten, so geladen zu werden, wie sie geschrieben sind |

Eine Transformation braucht eine Quell-URL, die Cloudflare abrufen kann: eine Alias-URL auf dem Host der Website oder
auf der eigenen Domain von R2. Behalten Sie den Alias als Ausgangspunkt, damit der vom Redakteur gewählte Zuschnitt
erhalten bleibt.

## Videos und Cloudflare Stream

Exponential speichert Videos als Datei (die Datentypen `ezmedia` und `ezbinaryfile`) und liefert sie mit
Range-Anfragen aus (aus R2 über das Gateway oder als statische Datei). Das passt zu kurzen Clips.

**Cloudflare Stream ist nicht eingebaut**: Es gibt keinen Stream-Datentyp und keinen Upload zu Stream aus der
Administration. So nutzen Sie es:

1. Laden Sie das Video zu Stream hoch (Dashboard, API oder ein direkter Upload aus Ihrem eigenen Formular).
2. Speichern Sie die Video-ID von Stream in einem Textzeilen-Attribut Ihrer Videoklasse.
3. Rendern Sie den Player im View-Template der Klasse mit dem `<iframe>`- oder `<stream>`-Element von Stream und dieser
   ID.

Das Video wird dann von Stream kodiert, mit adaptiven Bitraten gestreamt und gezählt; Exponential behält die Metadaten,
die Rechte der Seite und ihren Platz im Baum.

## Verwandte Seiten

- [Files in Amazon S3: the S3 DFS backend](../../../eng-us/features/6.0/dfs-s3-backend.md) (englisch)
- [Clustering und gemeinsamer Speicher (Hosting)](../../hilfe/hosting/betrieb/clustering-und-gemeinsamer-speicher.md)
- [Serverless betreiben](../serverless/README.md)
- [Seiten am Edge cachen](seiten-am-edge-cachen.md#statische-dateien-bilder-und-gepackte-skripte)

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../hilfe/partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../hilfe/partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
