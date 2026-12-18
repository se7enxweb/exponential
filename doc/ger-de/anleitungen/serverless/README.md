# Serverless betreiben

Diese Anleitung richtet sich an Administratoren, die Exponential ohne eigene Server betreiben möchten: auf AWS Lambda,
Google Cloud Run, Azure Container Apps, STACKIT oder der Open Telekom Cloud, oder auf jeder Container-Plattform, die
Instanzen nach Bedarf startet und stoppt. Sie zeigt, wie die Bausteine von Exponential 6.0.15 zusammenspielen, und
führt durch die AWS-Referenzbereitstellung, eine Bereitstellung auf Cloud Run und einen lokalen Stack zum
Ausprobieren auf einem Rechner. Redmine #16915. Englische Fassung: [doc/eng-us/guides/serverless](../../../eng-us/guides/serverless/README.md).

## Inhalt

1. [Was sich ändert, wenn Instanzen kommen und gehen](#was-sich-ändert-wenn-instanzen-kommen-und-gehen)
2. [Die fünf Bausteine](#die-fünf-bausteine)
3. [Lokal ausprobieren: MinIO, Valkey und MariaDB](#lokal-ausprobieren-minio-valkey-und-mariadb)
4. [AWS Lambda: die Referenzbereitstellung](#aws-lambda-die-referenzbereitstellung)
5. [Google Cloud Run](#google-cloud-run)
6. [Andere Clouds](#andere-clouds)
7. [Grenzen und Kosten](#grenzen-und-kosten)
8. [Checkliste](#checkliste)

## Was sich ändert, wenn Instanzen kommen und gehen

Eine klassische Installation hält alles auf einer Platte: gespeicherte Dateien, Caches, Logs, kompilierte Templates.
Eine Serverless-Plattform startet Instanzen bei Bedarf, beendet sie im Leerlauf und gibt jeder ein kleines
beschreibbares Verzeichnis, das mit ihr verschwindet. Exponential braucht deshalb:

- gespeicherte Dateien (Bilder, Uploads, Bildvarianten) auf einem Speicher, den alle Instanzen teilen: einem S3-Bucket;
- Caches und die Ablaufzeitpunkte, die über ihre Gültigkeit entscheiden, in einem gemeinsamen Speicher: Valkey;
- den Code schreibgeschützt, mit einem beschreibbaren Verzeichnis, und beim Build vorbereitete Caches, damit eine neue
  Instanz schnell startet;
- Logs auf der Standardfehlerausgabe, wo die Plattform sie einsammelt;
- Cronjobs, die der Scheduler der Plattform startet, sicher auch auf vielen Instanzen.

Jeder dieser Bausteine ist standardmäßig aus; eine klassische Installation läuft unverändert weiter.

## Die fünf Bausteine

| Baustein | Was er tut | Seite (englisch) |
|---|---|---|
| S3-DFS-Backend | Gespeicherte Dateien in Amazon S3 oder einem S3-kompatiblen Speicher; CDN-Adressen; Prüf- und Migrationsbefehle | [dfs-s3-backend.md](../../../eng-us/features/6.0/dfs-s3-backend.md) |
| Caches in Valkey | `expDispatchClusterFileHandler` schickt Caches an `sevenxValkeyClusterFileHandler` (sevenx_valkey_cache 1.0.2.16), Dateien an den DFS; Ablaufzeitpunkte in Valkey; TLS, ACL-Benutzer und Cluster-Modus (sevenx_valkey 1.0.7) | [dispatch-cluster-file-handler.md](../../../eng-us/features/6.0/dispatch-cluster-file-handler.md) |
| Schreibgeschützter Code | `WritableDir`, `exp:build`, `exp:readonly:check`, schreibgeschütztes Setup | [readonly-runtime.md](../../../eng-us/features/6.0/readonly-runtime.md) |
| Logs auf stderr | JSON-Zeilen mit Request-ID, Geheimnisse maskiert | [log-stream-output.md](../../../eng-us/features/6.0/log-stream-output.md) |
| Cronjobs als Einzelläufe | Gemeinsame Sperre, Zeitbudget, Exit-Codes; oder der expqueue-Runner | [cronjob-single-run.md](../../../eng-us/features/6.0/cronjob-single-run.md) |

**Einstellungen aus der Umgebung.** Endpunkte und Passwörter kennt man erst, wenn die Plattform sie anlegt. Jede
Einstellung lässt sich als Umgebungsvariable `EXP_INI__<datei>__<abschnitt>__<einstellung>` setzen, zum Beispiel
`EXP_INI__site__DatabaseSettings__Server=db.example.com` oder
`EXP_INI__valkey__ValkeySettings__Seeds=["cache.example.com:6379"]` (JSON für Listen). Sie stehen über allen
Einstellungsdateien. Passwörter gehören nie in INI-Dateien: Die S3-Schlüssel und das Valkey-Passwort kommen aus
Umgebungsvariablen, die die Einstellungen nennen (`env:S3_SECRET_ACCESS_KEY`, `PasswordEnvVar=VALKEY_PASSWORD`), oder
aus der Rolle der Plattform.

## Lokal ausprobieren: MinIO, Valkey und MariaDB

`deploy/local-stack/` startet das ganze Bild mit docker compose oder podman compose:

```bash
cd deploy/local-stack
for f in db minio valkey; do openssl rand -hex 24 | tr -d '\n' > ${f}_password.txt; done
podman compose up -d        # oder: docker compose up -d
```

Die Website antwortet unter http://localhost:8080/. Ein in der Administration hochgeladenes Bild erscheint in der
MinIO-Konsole (http://localhost:9001/, Benutzer `exponential`, Passwort aus `minio_password.txt`). Prüfen:

```bash
podman compose exec web ./console exp:cluster:s3:check
podman compose exec web php extension/sevenx_valkey_cache/bin/php/ezvalkeycachecheck.php
```

## AWS Lambda: die Referenzbereitstellung

`deploy/aws-lambda/` (SAM) und `deploy/terraform/` (Terraform oder OpenTofu) bauen dieselbe Architektur:
CloudFront vor der Web-Funktion (PHP-FPM mit Bref) und den S3-Buckets für gespeicherte Dateien und Design-Assets,
eine Konsolen-Funktion für Cronjobs (EventBridge Scheduler), Aurora Serverless v2 (MySQL oder PostgreSQL) hinter RDS
Proxy und ElastiCache Serverless für Valkey (TLS, ACL-Benutzer).

1. **Image bauen** in einem sauberen Checkout (Composer, AWS-SDK auf S3 gekürzt, `exp:build
   --writable-dir=/tmp/exp`, Assets hochladen, Push nach ECR):

   ```bash
   ASSETS_BUCKET=<assets-bucket> ECR_REPOSITORY=<konto>.dkr.ecr.eu-central-1.amazonaws.com/exponential \
     deploy/aws-lambda/build.sh --siteaccess-list=site,admin
   ```

2. **Bereitstellen** mit SAM:

   ```bash
   sam deploy --template-file deploy/aws-lambda/template.yaml --stack-name exponential \
     --capabilities CAPABILITY_IAM --resolve-image-repos \
     --parameter-overrides ImageUri=<image> DatabaseEngine=postgresql DomainName=www.example.com CertificateArn=<arn>
   ```

   oder mit Terraform / OpenTofu:

   ```bash
   cd deploy/terraform && tofu init && tofu apply -var image_uri=<image> -var database_engine=mysql
   ```

3. **Datenbank einmal einrichten** über die Konsolen-Funktion, dann die Website unter der CloudFront-Domain öffnen.

4. **Zurückrollen**: das vorige Image-Tag bereitstellen; Dateien, Caches und Daten bleiben, wie sie sind.

Sitzungen bleiben standardmäßig in der Datenbank. Cronjobs laufen je Teil als Einzellauf mit 840 s Budget; Exit-Code 3
heißt „Arbeit übrig“, der nächste Lauf macht weiter. Jede Logzeile in CloudWatch ist JSON mit `level`, `message`,
`siteaccess` und Request-ID. Lambda begrenzt eine Anfrage auf 6 MB; größere Uploads brauchen direkte Uploads in den
Bucket.

## Google Cloud Run

- **Dateien:** Google Cloud Storage über die S3-kompatible XML-API mit HMAC-Schlüssel:
  `EXP_INI__file__eZDFSS3Settings__Endpoint=https://storage.googleapis.com`, `...__UsePathStyleEndpoint=true`,
  `...__Region=auto`, Schlüssel aus Secret Manager in `S3_ACCESS_KEY_ID` / `S3_SECRET_ACCESS_KEY`.
- **Caches:** Memorystore for Valkey (Cluster-Modus, TLS).
- **Datenbank:** Cloud SQL für MySQL oder PostgreSQL.
- **Code:** `EXP_WRITABLE_DIR=/tmp/exp`, Build mit `exp:build --writable-dir=/tmp/exp`.
- **Cronjobs:** Cloud Scheduler startet einen Cloud-Run-Job mit `php runcronjobs.php <teil> --time-budget=<s>`.
- **Logs:** `EXP_LOG_OUTPUT=stderr`; Cloud Logging liest die JSON-Zeilen als strukturierte Einträge.

## Andere Clouds

| Cloud | Dateien | Caches | Laufzeit | Unterschied |
|---|---|---|---|---|
| STACKIT | Object Storage (`https://object.storage.eu01.onstackit.cloud`, Path-Style, Region `eu01`) | Redis/Valkey-Dienst | SKE (Kubernetes) | Keine Funktionslaufzeit: Container wie im lokalen Stack |
| Open Telekom Cloud | OBS (`https://obs.eu-de.otc.t-systems.com`, Region `eu-de`) | DCS for Redis | FunctionGraph (Container-Images) oder CCE | Eigener HTTP-Trigger und Zeitgrenzen; Cronjobs über den Timer-Trigger |
| Azure | Blob Storage hat keine S3-API: S3-Gateway oder NFS auf Azure Files | Azure Cache for Redis | Container Apps | Container-Apps-Jobs für Cronjobs |

Dieselben Bausteine (Dateien in einem Bucket, Caches und Sitzungen in Valkey, eine Datenbank) lassen auch dauerhaft
laufende Knoten eine Website hinter einem eigenen Load Balancer teilen: [HAProxy vor Exponential](../haproxy/README.md).

## Grenzen und Kosten

- Anfrage und Antwort: 6 MB auf Lambda. Zeitgrenze der Web-Funktion: standardmäßig 60 s (bis 900 s einstellbar).
- Kaltstart: Eine Instanz kopiert den Seed des Builds einmal nach `/tmp/exp` und kompiliert nichts.
- Suche: die eingebaute Datenbanksuche; Solr oder OpenSearch brauchen einen eigenen Dienst.
- Kosten, die nicht auf null fallen: RDS Proxy, Aurora-Mindestkapazität, ElastiCache-Minimum, NAT-Gateways.

## Checkliste

- [ ] `exp:cluster:s3:check` bestanden; `exp:cluster:s3:migrate` hat die vorhandenen Dateien kopiert
- [ ] `ezvalkeycachecheck.php` bestanden, Verdrängungsrichtlinie `volatile-lru`
- [ ] `exp:build --writable-dir=...` und `exp:readonly:check` bestanden
- [ ] `EXP_LOG_OUTPUT=stderr`; Logzeilen kommen im Logdienst der Plattform an
- [ ] jeder Cronjob-Teil mit `--time-budget` geplant
- [ ] kein Passwort in einer INI-Datei oder einer Image-Schicht
