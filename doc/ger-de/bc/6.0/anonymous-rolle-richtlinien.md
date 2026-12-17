# Hinweis zum Aktualisieren: die öffentlichen Richtlinien der Rolle Anonymous

Ein Besucher, der nicht angemeldet ist, ist der anonyme Benutzer und hat die Richtlinien der Rolle **Anonymous**. Dieser
Hinweis sagt, welche Richtlinien eine öffentliche Website dieser Rolle gibt, warum eine neue Installation jede
Registrierung ablehnen konnte und wie Sie die Rolle einer bestehenden Installation vervollständigen.

## Was falsch war

Seit dem 12. Oktober 2026 schreibt eine neue Installation `PolicyOmitListExclude[]=user/register` (site.ini
`[RoleSettings]`, in `settings/override/site.ini.append.php`): Die Registrierung steht nicht mehr jedem offen, sondern
braucht die Richtlinie **User / Register**. Die Grunddaten gaben der Rolle Anonymous diese Richtlinie erst ab dem
19. Oktober 2026, und keines der Website-Pakete (`sevenx_multisite`, `sevenx_site`, `cjw_multisite`, die Pakete
ezwebin, ezflow und ezdemo, `plain_site` und ihre `_clean`-Varianten) gab sie selbst. Eine Installation, die dazwischen
angelegt wurde, lehnt jede Registrierung ab (`user/register` antwortet mit der Anmeldeseite), und ihre Anmeldeseiten
zeigen keinen Link "Registrieren".

Eine Installation, die von einer älteren Version aktualisiert wurde, ist nicht betroffen, solange ihre Einstellungen
`user/register` nicht aus `PolicyOmitList[]` ausnehmen: Die Registrierung ist dann über diese Liste offen, mit oder
ohne Richtlinie.

## Was sich ändert

- **Der Setup-Assistent und der Kickstarter** prüfen nach den Rollen des Website-Pakets, dass die Rolle Anonymous
  `user/register` und `graphql/query` hat, und fügen hinzu, was fehlt (`expAnonymousPublicPolicies::ensure()` in
  `kernel/setup/steps/ezstep_create_sites.php`). Das gilt für jedes Website-Paket und alle Grunddaten, auf jedem
  Datenbanksystem.
- **Die Website-Pakete** `sevenx_multisite`, `sevenx_multisite_clean`, `sevenx_site`, `sevenx_site_clean` und
  `cjw_multisite` geben `user/register` selbst, wenn es der Rolle fehlt, und, weil sie cjw_newsletter installieren,
  `newsletter/subscribe`, `newsletter/configure`, `newsletter/unsubscribe` und `newsletter/archive`: Das
  Anmeldeformular, die beiden Links jeder Newsletter-Mail und die Webversion eines versandten Newsletters werden von
  Besuchern geöffnet, die nicht angemeldet sind. Eine Richtlinie, die die Rolle schon hat, wird nie ein zweites Mal
  hinzugefügt.
- **`bin/php/addanonymouspublicpolicies.php`** vervollständigt die Rolle bei einer bestehenden Installation (unten); der
  Aktualisierungsschritt `6.0.15-anonymous-public-policies` (`xne upgrade`) tut dasselbe mit den Standardoptionen des
  Skripts.
- **Eine Richtlinie, die eine andere Rolle gibt, wird nicht hinzugefügt** (9. Dezember 2026): Der Setup-Schritt, das
  Skript und der Aktualisierungsschritt lassen eine Richtlinie weg, die schon eine andere Rolle gibt, die denselben
  Benutzern oder Gruppen zugewiesen ist wie die Rolle Anonymous (`expAnonymousPublicPolicies::heldAlongside()`); der
  Besucher hat sie.

## GraphQL mit der Sitzung des Besuchers: graphql/query (9. Dezember 2026)

Eine Website, die ein GraphQL-Client zeichnet (`react_media` von `sevenx_themes_react`), fragt den Sitzungs-Endpunkt
`<siteaccess>/graphql/query` nach den Anmelde- und Registrierungsformularen der eigenen Sitzung des Besuchers
(`accountForms`). Ohne `graphql/query` wird die Rolle Anonymous dort abgewiesen, und die Anmeldeseite fällt auf PHP
zurück. Der Setup-Schritt, das Skript und der Aktualisierungsschritt fügen `graphql/query` jetzt der Rolle Anonymous
hinzu, wenn weder sie noch eine andere Rolle derselben Benutzer oder Gruppen es hat. Es ist ein Kernel-Modul, es wird
also auf jeder Installation hinzugefügt. Was eine Abfrage zurückgibt, folgt weiterhin den Leserechten des Besuchers,
und GraphQL selbst bleibt auf einem Siteaccess abgeschaltet, bis `graphql.ini [GraphQLSettings] Enabled=enabled` es
einschaltet. `--skip=graphql/query` lässt es weg.

## Die Richtlinien, die eine öffentliche Website der Rolle Anonymous gibt

| Richtlinie | Warum | Woher sie kommt |
| --- | --- | --- |
| content / read, Sektion Standard | die öffentlichen Inhalte lesen; content/view, content/search, content/advancedsearch und content/download geben die Funktion *read* an, Suche, erweiterte Suche und das Herunterladen einer öffentlichen Datei brauchen also nichts weiter. Die Multisite-Pakete ergänzen Node und Subtree, damit Besucher `/configuration` nicht lesen (unten) | Grunddaten; Node und Subtree: `sevenx_multisite`, `sevenx_multisite_clean`, `cjw_multisite` |
| content / pdf, Sektion Standard | die PDF-Ansicht öffentlicher Inhalte | Grunddaten |
| user / login, SiteAccess = die öffentlichen Siteaccesses | Anmelden auf der Website (nicht in der Administration); auch user/activate, das *login* angibt | Website-Paket |
| user / register | Registrieren (`user/register`) und die Bestätigungsseite (`user/success`, das *register* angibt) bei einer neuen Installation, die `user/register` aus `PolicyOmitList[]` herausnimmt | Grunddaten ab 6.0.15, Setup-Schritt, Website-Pakete, Aktualisierungsskript |
| rss / feed | die RSS-Feeds `rss/feed/<name>` | Website-Pakete, Aktualisierungsskript |
| graphql / query | der Sitzungs-Endpunkt `<siteaccess>/graphql/query`: die Anmelde- und Registrierungsformulare einer Website, die ein GraphQL-Client zeichnet | Setup-Schritt, `sevenx_multisite_react`, Aktualisierungsskript und -schritt |
| tags / view (eztags) | die Tag-Seiten, auf die Artikel- und Rezeptseiten verlinken | Website-Pakete, Aktualisierungsskript |
| info-collection / read | das Lead-Formular der Website Bold | Pakete `sevenx_*` und `cjw_multisite` |
| content / read, Sektion Media | Bilder und Dateien, die in öffentliche Seiten eingebettet sind | Website-Pakete (Klassenliste oder Sektion, je nach Paket) |
| ezjscore / call, FunctionList ezstarrating_rate, ezstarrating_user_has_rated, loadMore | Bewerten und das "Mehr laden" der Layout-Listen | Website-Pakete |
| newsletter / subscribe, configure, unsubscribe, archive (cjw_newsletter) | siehe oben | Pakete `sevenx_*` und `cjw_multisite`, Aktualisierungsskript |
| osm_proxy / tiles (cjw_themes_jumper) | die Kartenkacheln des CJW-Designs | `cjw_multisite` |

Als Richtlinie nicht nötig: `user/forgotpassword`, `user/activate`, `user/success` und `user/login` stehen in
`PolicyOmitList[]`; `oauth/authorize` prüft seine Richtlinie selbst, nachdem sich der Besucher angemeldet hat. Nicht für
Besucher: `ezinfo` (von den Website-Paketen auf öffentlichen Siteaccesses abgeschaltet).

## Einstellungsinhalte, die Besucher nicht lesen: /configuration

Manche Inhalte gehören zu keiner Website und sind nicht für Besucher bestimmt, etwa die Gutscheine des Shops. Die
Multisite-Pakete (`sevenx_multisite`, `sevenx_multisite_clean`, `cjw_multisite`, ab 16. November 2026) legen sie in drei
Ordner direkt unter dem Inhaltsstamm, in der Sektion Standard wie alle anderen Inhalte:

| Ordner | Remote-ID | Unter |
| --- | --- | --- |
| Configuration | `exp-configuration` | dem Inhaltsstamm (Knoten 2) |
| Store | `exp-configuration-store` | Configuration |
| Coupons | `exp-configuration-store-coupons` | Store |

Redakteure und Administratoren sehen, lesen und bearbeiten sie wie alle anderen Inhalte. Besucher nicht, wegen einer
einzigen Richtlinie: Die Richtlinie *content / read* der Sektion Standard in der Rolle Anonymous bekommt zwei weitere
Begrenzungswerte.

| | Vorher | Nachher |
| --- | --- | --- |
| Section | Standard | Standard |
| Node | - | der Inhaltsstamm (Knoten 2) |
| Subtree | - | jedes Kind des Inhaltsstamms außer Configuration und jeder andere Knoten der obersten Ebene (Users, Media, Setup, Design, ...) |

Node und Subtree in einer Richtlinie sind Alternativen: Die Richtlinie erlaubt Inhalte der Sektion Standard, die der
Inhaltsstamm selbst sind oder unter einem der Teilbäume liegen. Configuration liegt in keinem davon, also bekommt ein
Besucher dafür und für alles darunter "Zugriff verweigert", findet es in der Suche nicht und sieht es nicht in Menüs
oder Unterelement-Listen, die alle dieselbe Richtlinie fragen. Die Ordner sind nicht versteckt, und es wurde keine
Sektion angelegt. Code, der die Inhalte ohne Rechteprüfung liest, etwa die Gutscheinsuche an der Kasse (xrowcoupon),
arbeitet wie bisher.

Der Installer ermittelt die Werte am Ende der Installation aus den Knoten der obersten Ebene, die er vorfindet; ein
erneuter Lauf ersetzt sie. **Einen Ordner der obersten Ebene, den Sie später unter dem Inhaltsstamm anlegen, können
Besucher erst lesen, wenn Sie seinen Teilbaum in die Richtlinie aufnehmen** (Rollen und Richtlinien, Anonymous, die
Richtlinie *content / read* mit Section Standard, Bearbeiten). Inhalte, die innerhalb eines vorhandenen Teilbaums
verschoben werden, bleiben lesbar.

Die Ordner entstehen, bevor der Installer die URL-Aliase neu erzeugt, also heißen sie `/configuration`,
`/configuration/store` und `/configuration/store/coupons`, wie bei einer Installation, die sie von Hand angelegt hat. Der
Ordner Configuration der obersten Ebene aus den Grunddaten von 6.0.15 (Knoten 3, Sektion Setup, ein anderer Ordner)
bekommt dann `configuration2`. Besucher lesen keinen von beiden.

Eine bestehende Installation behält ihre Rolle, wie sie ist. Um ihr dieselbe Begrenzung zu geben, bearbeiten Sie die
Richtlinie in der Administration wie oben: Section = Standard behalten, Node = der Inhaltsstamm und Subtree = jeder
Teilbaum der obersten Ebene außer dem, aus dem Besucher herausgehalten werden sollen, hinzufügen.

## Was beim Aktualisieren zu tun ist

Führen Sie das Skript zuerst ohne Optionen aus: Das ist ein Probelauf. Es listet jede Richtlinie, die es hinzufügen
würde, und den Grund, warum eine wegfällt (die Rolle hat sie schon, in irgendeiner Form, auch begrenzt oder als
`module/*`; eine andere Rolle derselben Benutzer oder Gruppen hat sie; oder das Modul ist nicht installiert), und endet mit `PASS: ... (dry run, nothing changed; --apply writes)`.
Führen Sie es dann mit `--apply` aus:

```bash
php bin/php/addanonymouspublicpolicies.php            # dry run: what it would add
php bin/php/addanonymouspublicpolicies.php --apply    # adds it
```

Mit `--apply` fügt es nur hinzu, was fehlt, ohne Begrenzungen, macht den Rollen-Cache ungültig, prüft, was gespeichert wurde, und gibt
`PASS` oder `FAIL` aus. Ein zweiter Lauf fügt nichts hinzu.

- `--skip=user/register` hält die Registrierung auf einer Website geschlossen, die die Richtlinie absichtlich entfernt
  hat (das Skript kann eine entfernte Richtlinie nicht von einer unterscheiden, die nie da war).
- `--only=user/register` fügt nur diese Richtlinie hinzu.
- `--role=<Name oder ID>` vervollständigt eine andere Rolle als Anonymous.

Das Skript ändert nie `PolicyOmitList[]` oder `PolicyOmitListExclude[]` und berührt die anderen Richtlinien der Rolle
nie.

Um die Registrierung bei einer neuen Installation zu schließen, entfernen Sie *User / Register* aus der Rolle Anonymous.
Um sie bei einer aktualisierten Installation zu schließen, fügen Sie `PolicyOmitListExclude[]=user/register` zu
`[RoleSettings]` in `settings/override/site.ini.append.php` hinzu und geben Sie der Rolle die Richtlinie nicht.

Code: `kernel/classes/expanonymouspublicpolicies.php`, Befehl
`kernel/private/classes/commands/addanonymouspublicpolicies.php`. Test ohne Datenbank:
`tests/tests/kernel/classes/expAnonymousPublicPoliciesTest.php`.
