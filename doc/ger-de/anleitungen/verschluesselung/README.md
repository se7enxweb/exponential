# Verschlüsselung: gespeicherte Inhalte schützen

Diese Anleitung ist für Administratoren und Entwickler von Exponential 6.0.15+. Sie zeigt, wie die Werte eines
Klassenattributs verschlüsselt gespeichert werden, wer sie sieht, was Suche, Sortierung und die Caches mit ihnen tun
und wie die Schlüssel aufbewahrt werden. Das Verschlüsselungssystem des Kernels heißt **expEncryption**; es arbeitet
mit Treibern, sodass ein gespeichertes Format mehreren Verschlüsselungssystemen dient. Der Kernel bringt vier Treiber
mit: libsodium (XChaCha20-Poly1305, X25519 Sealed Boxes, Ed25519; der Standard), OpenPGP (GnuPG 2.1+,
Curve25519-Schlüssel), SSH-Schlüssel (das age-Format für ssh-ed25519- und ssh-rsa-Schlüssel, SSH-Signaturen) und
X.509-Zertifikate (EC P-256 oder RSA-3072 mit AES-256-GCM, Signaturen).

[Anleitungen](../README.md) · Siehe auch: [Geheimnisspeicher](../../funktionen/6.0/geheimnisspeicher.md)

## Was Sie am Ende haben

- Ein Attribut (zum Beispiel die E-Mail-Adresse eines Kontaktformulars oder eine Notiz zu einer Patientenakte), dessen
  Werte als Umschläge in der Datenbank stehen, lesbar nur für Benutzer mit der Richtlinie `encryption/decrypt`.
- Den Site-Schlüssel, seinen geheimen Teil im Geheimnisspeicher, und den Schlüssel des Speichers gesichert.
- `./console exp:encryption:selftest` besteht auf jedem Knoten.

## Bevor Sie beginnen

1. Führen Sie das Upgrade aus, damit die Tabellen existieren: `./console exp:upgrade --apply` (Schritt
   `6.0.15-encryption-tables`: `exp_encryption_key`, `exp_encryption_setting`, `exp_encryption_audit`; auch
   `exp_secret` des Geheimnisspeichers).
2. Prüfen Sie das System: `./console exp:encryption:status` und `./console exp:encryption:selftest`.
3. **Sichern Sie den Schlüssel des Geheimnisspeichers** (`EXP_SECRET_KEY` oder `var/secrets/exp_secret.key`) zusammen
   mit der Datenbank. Jeder verschlüsselte Wert hängt von ihm ab: eine Datenbanksicherung ohne ihn entschlüsselt
   nichts, und genau das ist der Zweck. In einem Cluster ist der Schlüssel auf jedem Knoten derselbe, wie jedes andere
   Geheimnis.

## Verschlüsselung für ein Attribut einschalten

1. Einstellungen > Klassen, die Klasse bearbeiten, das Attribut suchen (Textzeile, Textblock, E-Mail, ISBN oder
   XML-Block).
2. **Verschlüsseln** ankreuzen. Wählen Sie, was der Suchindex erhält:
   - **Nicht indiziert** (Standard): nichts.
   - **Nur exakte Treffer**: ein schlüsselabhängiger Hash des Werts (ein Blind-Index); eine Suche nach genau diesem Wert
     findet ihn, sonst nichts.
   - **Klartext**: den Wert selbst. Der Suchindex enthält ihn dann unverschlüsselt; wählen Sie das nur, wenn der Index
     so gut geschützt ist wie die Datenbank.
3. Die Klasse speichern. Neue und geänderte Werte werden ab jetzt verschlüsselt.
4. Die vorhandenen Werte verschlüsseln, jede Version, jeden Entwurf und jede Übersetzung:

   ```bash
   ./console exp:encryption:reencrypt --class-attribute=<id>            # zählt, was sich ändern würde
   ./console exp:encryption:reencrypt --class-attribute=<id> --apply    # schreibt sie in Paketen neu, leert ihre Caches
   ```

   Der Befehl kann jederzeit erneut laufen: Werte, die schon stimmen, bleiben unberührt. Nach dem Ausschalten von
   Verschlüsseln entschlüsselt derselbe Befehl die gespeicherten Werte wieder.

Die erste Verschlüsselung ohne Schlüssel erzeugt den **Site-Schlüssel** (sodium) und legt seinen geheimen Teil in den
Geheimnisspeicher; `exp:encryption:status` zeigt dann einen Hinweis, den Schlüssel des Speichers zu sichern.

### Welche Datentypen sich verschlüsseln lassen

| Datentypen | Verschlüsseln |
|---|---|
| Textzeile (`ezstring`), Textblock (`eztext`), E-Mail (`ezemail`), ISBN (`ezisbn`), XML-Block (`ezxmltext`) | Ja, ohne weitere Einstellung |
| Bild (`ezimage`) | Wenn eine Site es in `encryption.ini [ContentSettings] StringBackedDatatypes[]` aufführt. Verschlüsselt wird, was das Attribut speichert (Namen, Alternativtext, Größen), nicht die Bilddateien |
| Autoren (`ezauthor`), Matrix (`ezmatrix`), Optionen (`ezoption`, `ezmultioption`, `ezmultioption2`, `ezrangeoption`), Objektrelationen (`ezobjectrelationlist`), Preise (`ezprice`, `ezmultiprice`) | Nein, auch wenn eine Site sie aufführt. Ein leeres Feld dieser Datentypen wird ebenfalls als Wert gespeichert und lässt sich deshalb nicht von einem neuen unterscheiden; Relationen und Beträge stehen außerdem noch an anderen Stellen, die Verschlüsseln nicht erreicht |
| Benutzerkonto (`ezuser`) | Nein, auch wenn eine Site es aufführt. Das Konto steht in einer eigenen Tabelle, die Verschlüsseln nicht erreicht; das Attribut enthält es nur, solange eine Version ein Entwurf ist, und das Veröffentlichen muss es lesen können |
| Alles andere (Zahlen, Daten, Dateien, ...) | Wird nicht angeboten |

Der Klasseneditor zeigt bei den Datentypen der dritten und vierten Zeile an, dass Verschlüsseln nicht möglich ist.

**Ein Attribut eines solchen Datentyps, bei dem Verschlüsseln schon eingeschaltet ist,** behält es:

- Seine Werte bleiben verschlüsselt, und wer `encryption/decrypt` hat, liest und ändert sie wie bisher. Auch neue Werte
  werden verschlüsselt.
- Speichert jemand ohne `encryption/decrypt` das Formular, bleibt der gespeicherte Wert, wie er ist, auch wenn etwas
  eingegeben wurde. Die Relationen einer Objektrelationsliste bleiben mit ihm erhalten. Bei einem
  Benutzerkonto ist ein abgesendetes Konto wie bisher ein neuer Entwurf; ein verschlüsselt gespeicherter Entwurf wird
  wirksam, egal wer ihn veröffentlicht.
- `exp:encryption:reencrypt` verschlüsselt keine weiteren Klartextwerte davon, nennt ihre Anzahl und endet mit dem
  Exit-Code 1. Ein neuer Schlüssel erreicht die verschlüsselten Werte weiterhin.
- Ist Verschlüsseln einmal ausgeschaltet, werden die Werte entschlüsselt, und es lässt sich nicht wieder einschalten.

## Einen verschlüsselten Wert finden

Ein Attribut im Suchmodus **Nur exakte Treffer** hält einen schlüsselabhängigen Hash seines Werts in seinem
Sortierschlüssel. Eine Vorlage findet die Objekte, deren veröffentlichte Version einen Wert enthält, ohne dass der Wert
je im Klartext gespeichert wird, auf jeder Datenbank:

```
{def $found = fetch( 'encryption', 'exact_match', hash( 'value', $email, 'class_attribute', 123 ) )}
```

Die Objekte sind nach `content/read` gefiltert; ihre Werte werden nur Benutzern mit `encryption/decrypt` entschlüsselt
gezeigt.

## Formulareinsendungen

Ein Attribut, das Informationen sammelt (ein Feld eines Kontaktformulars), verwendet dasselbe Kästchen
**Verschlüsseln**: jeder eingesandte Wert wird verschlüsselt in den gesammelten Informationen gespeichert, mit eigenem
Kontext, und unter Einstellungen > Gesammelte Informationen von Benutzern mit `encryption/decrypt` für das Formular
gelesen. Die Mail, die ein Formular an seinen Empfänger schickt, enthält einen verschlüsselten Wert nie im Klartext:
standardmäßig steht dort ein Hinweis mit einem Link, um die Einsendung nach der Anmeldung zu lesen
(`encryption.ini [MailSettings] MissingKeyFallback=notice`; `plain` sendet die Werte, `refuse` lässt sie weg).

## Verschlüsselung im Browser

Ein Formular kann seine Felder verschlüsseln, bevor es gesendet wird, sodass der Klartext den Browser des Besuchers nie
verlässt. Der Kernel liefert die Bibliotheken selbst aus (libsodium.js und OpenPGP.js in
`design/standard/javascript/lib/encryption`, kein CDN). In der Vorlage des Formulars:

```
{def $key = exp_encryption_browser_key()}
{ezscript_require( array( 'lib/encryption/libsodium.js', 'lib/encryption/libsodium-wrappers.js', 'exp_encryption.js' ) )}
<form method="post" action={'content/action'|ezurl} data-exp-encrypt-key="{$key.public_key|wash}" data-exp-encrypt-key-id="{$key.key|wash}">
    <input type="text" name="ContentObjectAttribute_ezstring_data_text_{$attribute.id}"
           data-exp-encrypt-context="ica:{$attribute.contentclassattribute_id}" />
```

Verwenden Sie `cca:<Klassenattribut-ID>` als Kontext in einem Bearbeitungsformular und `ica:<Klassenattribut-ID>` in
einem Formular, das Informationen sammelt. Jeder Wert wird eine Sealed Box für das Schlüsselpaar der Site (bei der
ersten Verwendung erzeugt); der Server nimmt ihn an, wenn er sich für diesen Kontext entschlüsseln lässt, und speichert
ihn so, wie er kam. Mit `data-exp-encrypt-driver="openpgp"` und einem öffentlichen OpenPGP-Schlüssel (armored) erzeugt
OpenPGP.js stattdessen eine OpenPGP-Nachricht.

## Verschlüsselte Mail

Hat jeder Empfänger der Mail eines Formulars einen Schlüssel, geht die Mail verschlüsselt mit den Werten selbst
hinaus: PGP/MIME (`encryption.ini [MailSettings] Format=pgpmime`, der Standard) für ihre OpenPGP-Schlüssel oder S/MIME
(`Format=smime`) für ihre X.509-Zertifikate. Der Schlüssel eines Empfängers ist ein öffentlicher Schlüssel des Benutzers
mit dieser Adresse (importiert für `user:<id>`) oder einer, der in `[MailSettings] RecipientKeys[<e-mail>]=<key id>`
steht. Hat ein Empfänger keinen Schlüssel, geht die Mail stattdessen mit dem Hinweis und dem Link hinaus. Das gilt für
SMTP, sendmail und den Datei-Transport gleichermaßen.

## Verschlüsseln ein- oder ausschalten und den Schlüssel wechseln

Wird die Klasse nach dem An- oder Abwählen von **Verschlüsseln** gespeichert, folgen die gespeicherten Werte: mit
aktiver Job-Warteschlange (expqueue) ver- oder entschlüsselt ein Hintergrundjob (`encryption.reencrypt`, mit
Fortschritt unter Einstellungen > Job-Warteschlange) jede Version, jeden Entwurf und jede Übersetzung; ohne sie erledigt
das Speichern der Klasse es sofort für bis zu `[PerformanceSettings] SyncLimit` Werte (1000) und vermerkt im Protokoll,
was für mehr auszuführen ist.

Ein Wert, der nach dem Ausschalten noch verschlüsselt gespeichert ist, bleibt erhalten, wenn jemand das Formular
speichert, der ihn nicht sehen darf; der Befehl entschlüsselt ihn.

```bash
./console exp:encryption:keys:rotate     # ein neuer Site-Schlüssel; der alte stillgelegt (er entschlüsselt weiter); jeder Wert neu verschlüsselt
```

## Ein KMS oder HSM und ein Wiederherstellungsschlüssel

Ist `[KeySettings] KmsProvider` auf eine Klasse gesetzt, die `expEncryptionKmsProvider` implementiert, hält der
Geheimnisspeicher von jedem neuen Schlüssel nur den eingepackten geheimen Teil; der Dienst packt ihn aus, wenn ein
Vorgang ihn braucht. Der Kernel bringt `expEncryptionKmsCommandProvider` mit, der zwei Befehle Ihrer Wahl ausführt
(`[KmsCommandSettings] WrapCommand[]`, `UnwrapCommand[]`: base64 auf stdin, das Ergebnis auf stdout; `{key}` ist die
Schlüssel-ID), sodass jedes Vault-, Cloud-KMS- oder PKCS#11-Werkzeug das Einpacken übernehmen kann.

Die Hinterlegung ist standardmäßig aus. Ist `[KeySettings] RecoveryKey` auf die ID eines sodium-Schlüsselpaars
gesetzt, dessen geheimen Teil Sie offline aufbewahren (anderswo erzeugt, als öffentlicher Schlüssel importiert), wird
der geheime Teil jedes neuen Schlüssels zusätzlich für ihn versiegelt aufbewahrt. Geht der Schlüssel des
Geheimnisspeichers je verloren, holt `./console exp:encryption:keys:recover --key=<id> < recovery-key` einen Schlüssel
zurück. Wer den Wiederherstellungsschlüssel hat, kann alles lesen: verwahren Sie ihn wie das Empfindlichste, das Sie
besitzen.

## Shop-Verschlüsselung

Jeder Shop-Siteaccess kann die personenbezogenen Daten seiner Bestellungen verschlüsselt unter einem eigenen Schlüssel
speichern, sodass der Schlüssel einer Site keine Bestellungen einer anderen liest. Sie ist standardmäßig aus.
Einstellungen > Verschlüsselung > Shop-Verschlüsselung (`encryption/shop`) hat einen Schalter je Siteaccess und seine
Wahlmöglichkeiten: die Felder (die Kontodaten: Name, E-Mail, Adressen, Telefon, Firma, USt-IdNr.; die Zusatzdaten des
Konto-Handlers), die E-Mail-Suche (ein schlüsselabhängiger Hash hält die Kundenliste und „Bestellungen zu dieser
E-Mail" lauffähig), die Bestellmails an Empfänger ohne Schlüssel (ein Hinweis mit Link oder wie gerendert), die
Aufbewahrung (personenbezogene Daten nach so vielen Tagen entfernt) und den Schlüssel. Beim Speichern wird Ihr Passwort
erneut abgefragt; das Ein- oder Ausschalten schreibt die vorhandenen Bestellungen neu, im Hintergrund, wenn die
Job-Warteschlange läuft. Die Einstellungen landen in der `shop.ini.append.php` des Siteaccess, `[EncryptionSettings]`.

Jede Bestellung erhält einen eigenen Datenschlüssel (`OrderKeys=enabled`, der Standard), eingepackt durch den Schlüssel
des Siteaccess: Aufbewahrungsfrist und Löschung vernichten zuerst diesen Schlüssel (Crypto-Shredding), sodass auch eine
Kopie der Bestellung anderswo nicht mehr lesbar ist. Die Optionstexte von Warenkorb- und Bestellpositionen (eine
Gravur, eine Widmung) werden ebenfalls verschlüsselt, wenn die Feldliste `item_options` nennt. Erzeugte Bestelldateien
(eine Rechnung oder ein Lieferschein als PDF, ein Versandetikett) liegen verschlüsselt über
`expEncryptionShop::storeOrderFile()` und werden mit `readOrderFile()` gelesen, auf lokaler Platte, DFS oder S3
gleichermaßen. Beträge und Summen bleiben lesbar: es sind Zahlen, die Statistik und Buchhaltung zusammenrechnen.
Zahlungsanbieter dürfen nie Kartendaten speichern; ihre eigenen Tabellen schützen sie selbst.

Der Kunde liest seine eigenen Bestellungen; Administratoren brauchen `shop/administrate` und `encryption/decrypt` mit
der SiteAccess-Begrenzung dieses Shops. Zahlungsanbieter und die Bestellmails erhalten die Bestellung, bevor sie
gespeichert wird.

```bash
./console exp:encryption:shop:reencrypt --shop=<siteaccess> --apply           # vorhandene Bestellungen, auch nach einem Schlüsselwechsel
./console exp:encryption:shop:anonymize --shop=<siteaccess> --apply           # Bestellungen älter als RetentionDays
./console exp:encryption:shop:anonymize --shop=<siteaccess> --email=<a> --apply   # das Recht auf Löschung eines Kunden
./console exp:encryption:shop:export --shop=<siteaccess> --email=<a>          # die Daten eines Kunden, entschlüsselt, als JSON
```

## Wer was sieht

| Wer | Sieht |
|---|---|
| Ein Benutzer mit `encryption/decrypt` (begrenzt nach Klasse, Bereich oder Teilbaum, wie `content/read`) | den Wert |
| Jeder andere Benutzer | einen leeren Wert; Bearbeiten ohne neuen Wert behält den gespeicherten |
| Suchindex, Sortierung, Objektname und URL-Alias | nichts (oder den Blind-Index) |
| Die Kommandozeile (`exp:encryption:decrypt`, die Neuverschlüsselung) | den Wert; sie läuft auf dem Server, der die Schlüssel hat |

Administrator hat in einer neuen Installation die vier Richtlinien (`encryption/decrypt`, `encryption/manage`,
`encryption/userkeys`, `encryption/audit`). Geben Sie `encryption/decrypt` den Rollen, die die Werte brauchen.

## Caches

Eine Seite, die einen entschlüsselten Wert zeigt, wird standardmäßig von keinem Cache gehalten
(`encryption.ini [EncryptionSettings] CacheMode=never`): kein View-Cache, `Cache-Control: private, no-store`, und der
rollenbasierte HTTP-Cache, der Antwort-Cache von Velocity, LiteSpeed und Varnish lassen sie aus. `private` erlaubt dem
Browser, sie zu behalten; `normal` behandelt sie wie jede Seite. Setzen Sie ein verschlüsseltes Attribut nicht in einen
`{cache-block}` einer Vorlage: ein Cache-Block wird so gespeichert, wie er gerendert wurde.

## Das gespeicherte Format

Ein Wert wird als Text gespeichert, der sagt, wie er entstand:

```
$expenc$1$sodium$xchacha20poly1305$sodium-3f2a9c41d0b7e655$cca:123$$<payload>
```

Version, Treiber, Algorithmus, Schlüssel, Kontext (hier Klassenattribut 123) und Flags sind in die Verschlüsselung
eingebunden: ein in ein anderes Attribut kopierter Wert oder ein geänderter Kopf lässt sich nicht entschlüsseln. Jeder
Knoten, der den Schlüssel hat, liest ihn, gleich welcher Treiber ihn schrieb.

## Die Administration

Einstellungen > Verschlüsselung (`encryption/setup`, Richtlinie `encryption/manage`) zeigt den Zustand des Systems,
die auf diesem Server gefundenen Treiber, die Schlüssel (nie ihre geheimen Teile), die verschlüsselten Klassenattribute
und den Hinweis, den Schlüssel des Geheimnisspeichers zu sichern; sie führt den Selbsttest aus, erzeugt Schlüssel und
legt sie still. Das Protokoll steht unter `encryption/audit` (Richtlinie `encryption/audit`), gefiltert nach Vorgang
mit View-Parametern, z. B. `encryption/audit/(operation)/decrypt`.

Jeder Benutzer fügt seine eigenen öffentlichen Schlüssel (OpenPGP, SSH, X.509-Zertifikat) unter `encryption/userkeys`
hinzu (Meine Verschlüsselungsschlüssel, Richtlinie `encryption/userkeys`, auch von Einstellungen > Verschlüsselung
verlinkt); Mails für ihn werden dann für diese Schlüssel verschlüsselt.

## Die Kommandozeile

```bash
./console exp:encryption:status                          # Treiber, Schlüssel, Tabellen, verschlüsselte Attribute
./console exp:encryption:selftest                        # Durchläufe, Manipulationsprüfungen, Tempo (Exit 1 bei Fehler)
./console exp:encryption:keys:list
./console exp:encryption:keys:generate --kind=box --label="Formularschlüssel"   # ein Schlüsselpaar
echo -n 'Text' | ./console exp:encryption:encrypt --context=note    # ein Umschlag auf stdout
./console exp:encryption:decrypt --context=note < umschlag.txt      # der Text auf stdout
```

Klartext geht nie durch eine Datei: encrypt und decrypt lesen stdin und schreiben stdout. `--format=json` für Maschinen.

## OpenPGP-Schlüssel

Der OpenPGP-Treiber führt `gpg` (GnuPG 2.1 oder neuer; Gpg4win unter Windows) über Pipes aus, nie mit einer Datei
mit Klartext, in einem eigenen Schlüsselbund unter `var/encryption/keyring/gnupg` (außerhalb des Web-Stammverzeichnisses).
`exp:encryption:status` zeigt, ob gpg gefunden wurde. Unter Windows zählt
das gpg von Git für Windows nicht: Es kann kein Heimatverzeichnis mit Laufwerksbuchstaben verwenden.

```bash
./console exp:encryption:keys:generate --driver=openpgp --label="OpenPGP-Schlüssel der Site"   # Ed25519 + Curve25519
./console exp:encryption:keys:export --key=openpgp-<id> > site-key.asc                          # der öffentliche Schlüssel
./console exp:encryption:keys:import --driver=openpgp --owner=user:14 < user.asc                 # der eines Benutzers
echo -n 'Text' | ./console exp:encryption:encrypt --key=openpgp-<id>                              # ein Umschlag für ihn
```

Der geheime Teil eines Schlüssels liegt im Schlüsselbund des Knotens, geschützt durch eine zufällige Passphrase, und im
Geheimnisspeicher (die Passphrase und der geschützte Schlüssel); ein Knoten eines Clusters, dessen Schlüsselbund ihn
nicht hat, importiert ihn bei der ersten Verwendung. Werte, die für den öffentlichen Schlüssel eines Benutzers
verschlüsselt sind, kann nur dieser Benutzer lesen, nie der Server.

Seit dem 18.12.2026 trägt der geheime Teil zusätzlich die eigenen Schlüsseldateien von gpg-agent für den Hauptschlüssel
und den Unterschlüssel (`agent_keys`, geschützt mit der Passphrase des Schlüssels). Ein Knoten ohne den Schlüssel
schreibt diese Dateien (Modus 0600) und importiert den öffentlichen Teil, sodass gpg-agent den Schlüssel dort nie
umwandeln muss; diese Umwandlung lehnte unter GnuPG 2.4.8 mit libgcrypt 1.12.0 manche Schlüssel mit "Bad passphrase"
ab. Der geheime Schlüssel im ASCII-Format bleibt für andere OpenPGP-Programme und für früher erzeugte Schlüssel im
Speicher und wird nur importiert, wenn `agent_keys` fehlt.

## SSH-Schlüssel

Der SSH-Treiber verschlüsselt für öffentliche SSH-Schlüssel im Format [age](https://age-encryption.org/v1) und erzeugt
SSH-Signaturen im Format von `ssh-keygen -Y sign`. Ed25519 erledigt PHP mit sodium; die Verschlüsselung für einen
`ssh-rsa`-Schlüssel verwendet das Programm `openssl`. Hier erzeugte Schlüssel sind Ed25519; ihr geheimer Teil ist ein
privater OpenSSH-Schlüssel, der nur im Geheimnisspeicher liegt.

```bash
./console exp:encryption:keys:generate --driver=ssh --label=site            # ssh-ed25519
./console exp:encryption:keys:import --driver=ssh --owner=user:14 < id_ed25519.pub
```

Ein für den SSH-Schlüssel eines Benutzers verschlüsselter Wert ohne Umschlagkopf ist eine einfache age-Datei:
`age -d -i ~/.ssh/id_ed25519` liest sie. Eine SSH-Signatur wird mit `ssh-keygen -Y verify -n exponential` geprüft.

## X.509-Zertifikate

Der X.509-Treiber arbeitet im Speicher mit der openssl-Erweiterung von PHP: ein Wert, verschlüsselt für den Schlüssel
eines Zertifikats (EC P-256 per Schlüsselvereinbarung oder RSA mit eingepacktem Inhaltsschlüssel; jeweils AES-256-GCM),
und SHA-256-Signaturen, die `openssl dgst -sha256 -verify` liest. Ein hier erzeugter Schlüssel kommt mit einem
selbstsignierten Zertifikat; das Zertifikat einer Person oder eines Systems von einer CA wird als deren öffentlicher
Schlüssel importiert.

```bash
./console exp:encryption:keys:generate --driver=x509 --label="Zertifikat der Site"
./console exp:encryption:keys:import --driver=x509 --owner=user:14 < user-cert.pem
```

## Vorlagen

Inhaltsattribute brauchen in einer Vorlage nichts: der Datentyp erhält den entschlüsselten Wert für einen Benutzer, der
ihn sehen darf. Für eigene Werte (ein Formularfeld, ein Wert einer Erweiterung) gibt es vier Operatoren, die jeweils
ausgewertet werden, wenn die Vorlage läuft:

```
{$text|exp_encrypt( 'myform:notes' )}            ein Umschlag (der Site-Schlüssel; eine Schlüssel-ID als zweiter Parameter)
{$envelope|exp_decrypt( 'myform:notes' )}        der Text für einen Benutzer mit encryption/decrypt ohne Begrenzung, sonst ''
{$data|exp_sign}                                 ein Signaturtext
{$data|exp_verify( $signature )}                 true, wenn die Signatur gültig ist
{$attribute|exp_encryption_protected}            ob der gespeicherte Wert eines Objektattributs verschlüsselt ist
```

Eine Seite, auf der `exp_decrypt` einen Wert zeigt, wird wie eine Seite mit einem entschlüsselten Attribut von den
Caches ausgenommen.

## Das Protokoll

Jeder erzeugte Schlüssel, jede Änderung der Einstellungen, jede Neuverschlüsselung, jede verweigerte oder
fehlgeschlagene Entschlüsselung und eine Zusammenfassung der Entschlüsselungen jeder Anfrage werden in
`var/log/encryption.log` und in die Tabelle `exp_encryption_audit` geschrieben. Keines von beiden enthält je einen Wert,
einen Schlüssel oder einen Umschlag.

## Für Entwickler: ein Datentyp oder eine Erweiterung

Die Basisklasse `eZDataType` hat die Haken; ein Datentyp, der einen einfachen String in `data_text` speichert, braucht
keinen Code, er muss nur in `encryption.ini [ContentSettings] StringBackedDatatypes[]` stehen. Ein Datentyp, der seinen
Wert anderswo speichert, überschreibt sie, wie `toString()`/`fromString()`:

```php
function isEncryptionSupported();                                        // bietet das Kästchen Verschlüsseln an
function encryptedStorageFields( $contentObjectAttribute );              // standardmäßig array( 'data_text' )
function encryptStoredString( $contentObjectAttribute, $field, $plain ); // der zu speichernde Umschlag
function decryptStoredString( $contentObjectAttribute, $field, $stored );// der Wert oder null
function encryptionSortKey( $contentObjectAttribute, $plain );           // '' oder der Blind-Index
function isEmptyStoredString( $contentObjectAttribute, $field, $plain ); // standardmäßig $plain === ''
```

Die Datentypen in `expEncryptionContent::UNSUITED_DATATYPES` werden nie neu verschlüsselt, unabhängig von der Liste
(`eZDataType::refusesNewEncryption()`).

`isEmptyStoredString()` sagt, wie ein leeres Feld des Datentyps gespeichert wird (`ezxmltext`: ein Text ohne Inhalt;
`ezimage`: ein Bild ohne Datei). Wer den verschlüsselten Wert nicht sehen darf, bekommt ein leeres Feld, und dessen
Speichern behält den gespeicherten Wert.

Jeder Code kann den Dienst direkt verwenden:

```php
$e = expEncryption::instance();
$stored = $e->encrypt( $text, array( 'context' => 'myext:invoice' ) );
$text = $e->decrypt( $stored, array( 'context' => 'myext:invoice' ) );    // null: anderer Kontext, Schlüssel oder geänderter Text
$signature = $e->sign( $data );  $e->verify( $data, $signature );
$token = $e->blindIndex( $value, 'myext:invoice' );
```

Eine Erweiterung fügt ihren eigenen Treiber (eine Klasse, die `expEncryptionDriver` implementiert) in ihrer
`encryption.ini.append.php` hinzu: `DriverList[]=mydriver` und `DriverClass[mydriver]=myDriverClass`. Ein
persistentes Objekt, dessen gespeicherte Werte von den Arbeitswerten abweichen, implementiert
`expPersistentStoreHooks`; `eZPersistentObject::storeObject()` ruft es um jedes Schreiben herum auf.

## Einstellungen

`settings/encryption.ini`: `[EncryptionSettings]` (Enabled, DefaultDriver, DecryptMode, CacheMode,
AutoCreateSiteKey), `[DriverSettings]`, `[KeySettings]` (KeyringDirectory, RecoveryKey), `[ContentSettings]`
(StringBackedDatatypes, DefaultSearchMode), `[SearchSettings]`, `[AuditSettings]`, `[PerformanceSettings]`.
