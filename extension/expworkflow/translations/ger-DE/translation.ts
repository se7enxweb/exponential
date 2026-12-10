<?xml version="1.0" encoding="utf-8"?>
<!DOCTYPE TS>
<TS version="2.0" language="ger_DE">
<context>
    <name>design/admin/parts/setup/menu</name>
    <message>
        <source>Editorial workflows</source>
        <translation>Redaktionelle Workflows</translation>
    </message>
    <message>
        <source>Design the stages and transitions of editorial workflows.</source>
        <translation>Stufen und Übergänge redaktioneller Workflows entwerfen.</translation>
    </message>
    <message>
        <source>Publishing overview</source>
        <translation>Veröffentlichungsübersicht</translation>
    </message>
    <message>
        <source>Where contents stand in their workflows.</source>
        <translation>Wo Inhalte in ihren Workflows stehen.</translation>
    </message>
    <message>
        <source>Editorial dashboard</source>
        <translation>Redaktions-Dashboard</translation>
    </message>
    <message>
        <source>Contents awaiting review and the stages of their workflows.</source>
        <translation>Inhalte, die auf Prüfung warten, und die Stufen ihrer Workflows.</translation>
    </message>
    <message>
        <source>Webhooks</source>
        <translation>Webhooks</translation>
    </message>
    <message>
        <source>Notify other systems when a workflow event fires.</source>
        <translation>Andere Systeme benachrichtigen, wenn ein Workflow-Ereignis eintritt.</translation>
    </message>
</context>
<context>
    <name>extension/expworkflow</name>
    <message>
        <source>share_notes_invalid</source>
        <translation>Die Option „share_notes“ muss true oder false sein.</translation>
    </message>
    <message>
        <source>invalid_identifier</source>
        <translation>Die Kennung „%identifier“ ist ungültig. Erlaubt sind ein Kleinbuchstabe, gefolgt von Kleinbuchstaben, Ziffern oder Unterstrichen, höchstens 30 Zeichen.</translation>
    </message>
    <message>
        <source>invalid_stage_id</source>
        <translation>Die Stufenkennung „%id“ ist ungültig. Erlaubt sind ein Kleinbuchstabe, gefolgt von Kleinbuchstaben, Ziffern oder Unterstrichen, höchstens 30 Zeichen.</translation>
    </message>
    <message>
        <source>duplicate_stage_id</source>
        <translation>Die Stufenkennung „%id“ kommt mehrfach vor.</translation>
    </message>
    <message>
        <source>invalid_transition_id</source>
        <translation>Die Übergangskennung „%id“ ist ungültig. Erlaubt sind ein Kleinbuchstabe, gefolgt von Kleinbuchstaben, Ziffern oder Unterstrichen, höchstens 30 Zeichen.</translation>
    </message>
    <message>
        <source>duplicate_transition_id</source>
        <translation>Die Übergangskennung „%id“ kommt mehrfach vor.</translation>
    </message>
    <message>
        <source>unknown_kind</source>
        <translation>Die Stufenart „%kind“ ist unbekannt.</translation>
    </message>
    <message>
        <source>start_missing</source>
        <translation>Die Startstufe „%start“ existiert nicht.</translation>
    </message>
    <message>
        <source>start_unset</source>
        <translation>Es ist keine Startstufe gesetzt. Wählen Sie eine im Workflow-Bereich.</translation>
    </message>
    <message>
        <source>start_kind</source>
        <translation>Die Startstufe darf nicht von der Art „%kind“ sein.</translation>
    </message>
    <message>
        <source>orphan_stage</source>
        <translation>Die Stufe „%id“ ist von der Startstufe aus nicht erreichbar.</translation>
    </message>
    <message>
        <source>stage_description_invalid</source>
        <translation>Die Beschreibung der Stufe „%id“ muss ein Text mit höchstens 200 Zeichen sein.</translation>
    </message>
    <message>
        <source>no_published_reachable</source>
        <translation>Von der Startstufe aus ist keine veröffentlichte Stufe erreichbar.</translation>
    </message>
    <message>
        <source>unknown_from_stage</source>
        <translation>Der Übergang beginnt an der Stufe „%stage“, die nicht existiert.</translation>
    </message>
    <message>
        <source>unknown_to_stage</source>
        <translation>Der Übergang führt zur Stufe „%stage“, die nicht existiert.</translation>
    </message>
    <message>
        <source>to_unset</source>
        <translation>Der Übergang ist noch mit keiner Zielstufe verbunden.</translation>
    </message>
    <message>
        <source>unknown_trigger</source>
        <translation>Der Auslöser „%by“ ist unbekannt.</translation>
    </message>
    <message>
        <source>submit_not_from_draft</source>
        <translation>Ein Einreichen-Übergang muss eine Entwurfsstufe verlassen, nicht die Stufe „%stage“.</translation>
    </message>
    <message>
        <source>duplicate_submit</source>
        <translation>Die Entwurfsstufe „%stage“ hat mehr als einen Einreichen-Übergang.</translation>
    </message>
    <message>
        <source>unknown_role</source>
        <translation>Die Rolle „%role“ existiert nicht.</translation>
    </message>
    <message>
        <source>invalid_comment_mode</source>
        <translation>Der Kommentarmodus „%comment“ ist ungültig. Erlaubt: %allowed.</translation>
    </message>
    <message>
        <source>waiting_dead_end</source>
        <translation>Die Warte-Stufe „%id“ hat keinen Ausgang.</translation>
    </message>
    <message>
        <source>review_option_not_person</source>
        <translation>Die Optionen %options sind nur an einem Übergang erlaubt, den eine Person auslöst.</translation>
    </message>
    <message>
        <source>review_option_not_from_waiting</source>
        <translation>Die Optionen %options sind nur an einem Übergang erlaubt, der eine Warte-Stufe verlässt, nicht die Stufe „%stage“.</translation>
    </message>
    <message>
        <source>invalid_quorum</source>
        <translation>Das Quorum muss ein Objekt mit einer ganzen Zahl „min“ von mindestens 1 sein.</translation>
    </message>
    <message>
        <source>invalid_veto</source>
        <translation>Die Option „veto“ muss true oder false sein.</translation>
    </message>
    <message>
        <source>invalid_reviewers_may_edit</source>
        <translation>Die Option „reviewers_may_edit“ muss true oder false sein.</translation>
    </message>
    <message>
        <source>invalid_author_selects</source>
        <translation>„author_selects“ braucht eine nicht leere Liste „from_groups“ sowie ganze Zahlen „min“ und „max“ mit 1 &lt;= min &lt;= max.</translation>
    </message>
    <message>
        <source>unknown_group</source>
        <translation>Die Benutzergruppe „%group“ existiert nicht.</translation>
    </message>
    <message>
        <source>multiple_job_actions</source>
        <translation>Die Stufe hat %count Auftrags-Aktionen; höchstens eine ist erlaubt.</translation>
    </message>
    <message>
        <source>invalid_job_on</source>
        <translation>Das Auftragsergebnis „%on“ ist ungültig. Erlaubt: %allowed.</translation>
    </message>
    <message>
        <source>job_without_job_action</source>
        <translation>Der Übergang reagiert auf einen Auftrag, aber die Stufe „%stage“ hat keine Auftrags-Aktion.</translation>
    </message>
    <message>
        <source>missing_job_path</source>
        <translation>Die Stufe hat eine Auftrags-Aktion, aber keinen Übergang für die Ergebnisse: %missing.</translation>
    </message>
    <message>
        <source>invalid_timer_at</source>
        <translation>Der Zeitgeber braucht in „at“ genau eines von „attribute“ und „after“.</translation>
    </message>
    <message>
        <source>invalid_fallback</source>
        <translation>Der Rückfall „%fallback“ ist ungültig. Erlaubt: %allowed.</translation>
    </message>
    <message>
        <source>invalid_duration</source>
        <translation>Die Dauer „%after“ ist ungültig.</translation>
    </message>
    <message>
        <source>invalid_remind</source>
        <translation>Die Erinnerungseinstellung des Zeitgebers ist ungültig.</translation>
    </message>
    <message>
        <source>callback_hook_missing</source>
        <translation>Der Callback-Übergang braucht den Namen eines Webhooks in „hook“.</translation>
    </message>
    <message>
        <source>callback_unknown_hook</source>
        <translation>Der Webhook „%hook“ existiert nicht.</translation>
    </message>
    <message>
        <source>callback_invalid_expiry</source>
        <translation>Die Callback-Gültigkeit „%expires“ ist ungültig. Erlaubt ist eine Dauer von mehr als null und höchstens 90 Tagen, zum Beispiel P7D.</translation>
    </message>
    <message>
        <source>callback_person_options</source>
        <translation>Ein Callback-Übergang darf weder „roles“ noch „comment“ haben.</translation>
    </message>
    <message>
        <source>join_no_languages</source>
        <translation>Der Join-Übergang braucht eine Liste von Sprachen in „languages“.</translation>
    </message>
    <message>
        <source>join_unknown_language</source>
        <translation>Die Sprache „%language“ ist keine Inhaltssprache.</translation>
    </message>
    <message>
        <source>join_duplicate</source>
        <translation>Die Stufe „%stage“ hat bereits einen Join-Übergang.</translation>
    </message>
    <message>
        <source>join_person_options</source>
        <translation>Ein Join-Übergang darf weder „roles“ noch „comment“ haben.</translation>
    </message>
    <message>
        <source>unknown_action</source>
        <translation>Die Aktion „%action“ ist nicht bekannt.</translation>
    </message>
    <message>
        <source>timer_attribute_missing</source>
        <translation>Die Klasse "%class" hat kein Attribut "%attribute" für den Zeitgeber.</translation>
    </message>
    <message>
        <source>timer_attribute_type</source>
        <translation>Das Attribut "%attribute" der Klasse "%class" hat den Typ "%datatype", nicht Datum oder Datum/Uhrzeit.</translation>
    </message>
    <message>
        <source>queue_missing</source>
        <translation>Expqueue ist nicht installiert, aber diese Stufe oder dieser Übergang führt Aktionen oder einen Zeitgeber aus.</translation>
    </message>
    <message>
        <source>automatic_cycle</source>
        <translation>Die Stufen %stages bilden eine Schleife, in der nur Jobs und sofort fällige Zeitgeber weiterschalten; sie kann endlos laufen. Fügen Sie einen Übergang durch eine Person oder einen Zeitgeber mit Wartezeit hinzu.</translation>
    </message>
    <message>
        <source>submit_target_draft</source>
        <translation>Ein Einreichen-Übergang darf nicht in die Entwurfsstufe „%stage“ führen.</translation>
    </message>
    <message>
        <source>state_trigger_missing</source>
        <translation>Der Übergang wird durch einen Objektstatus ausgelöst, nennt aber weder Statusgruppe noch Status.</translation>
    </message>
    <message>
        <source>unknown_state_group</source>
        <translation>Die Statusgruppe „%group“ existiert nicht.</translation>
    </message>
    <message>
        <source>unknown_state</source>
        <translation>Die Statusgruppe „%group“ hat keinen Status „%state“.</translation>
    </message>
    <message>
        <source>state_trigger_own_group</source>
        <translation>Der Übergang kann nicht auf einen Status der eigenen Stufengruppe „%group“ des Workflows warten.</translation>
    </message>
    <message>
        <source>invalid_edit</source>
        <translation>Die Bearbeitungsregel „%value“ ist ungültig. Erlaubt sind „anyone“, „author“, „assignees“ und „nobody“.</translation>
    </message>
    <message>
        <source>edit_assignees_empty</source>
        <translation>In dieser Stufe dürfen nur die Zuständigen bearbeiten, sie hat aber keine Zuständigen und kein Übergang lässt den Autor Prüfer wählen. Niemand könnte bearbeiten.</translation>
    </message>
    <message>
        <source>edit_conflicts_reviewer_edit</source>
        <translation>Prüfer können nicht über eine Kopie bearbeiten, solange die Stufe „%stage“ nur „%edit“ bearbeiten lässt. Wählen Sie „assignees“ oder „anyone“ für die Stufe oder schalten Sie „Prüfer dürfen bearbeiten“ aus.</translation>
    </message>
    <message>
        <source>condition_missing</source>
        <translation>Der Übergang wird durch eine Bedingung ausgelöst, hat aber keine Prüfungen in „when“.</translation>
    </message>
    <message>
        <source>condition_too_many</source>
        <translation>Die Bedingung hat %count Prüfungen; erlaubt sind höchstens %max.</translation>
    </message>
    <message>
        <source>condition_unknown_test</source>
        <translation>Die Bedingungsprüfung „%test“ ist unbekannt.</translation>
    </message>
    <message>
        <source>condition_test_invalid</source>
        <translation>Bedingungsprüfung %index braucht ein Attribut (bei „related“ optional eine Klasse) und sonst nichts.</translation>
    </message>
    <message>
        <source>condition_attribute_missing</source>
        <translation>Die Klasse „%class“ hat kein Attribut „%attribute“ für die Bedingung.</translation>
    </message>
    <message>
        <source>condition_attribute_type</source>
        <translation>Die Prüfung „%test“ passt nicht zum Attribut „%attribute“ der Klasse „%class“ (Datentyp „%datatype“).</translation>
    </message>
    <message>
        <source>condition_unknown_class</source>
        <translation>Die Klasse „%class“ aus einer „related“-Prüfung gibt es nicht.</translation>
    </message>
    <message>
        <source>action_param_missing</source>
        <translation>Der Aktion „%action“ fehlt ein Pflichtparameter.</translation>
    </message>
    <message>
        <source>notify_no_recipient</source>
        <translation>Die Aktion „%action“ braucht mindestens einen Empfänger in „to“.</translation>
    </message>
    <message>
        <source>notify_unknown_recipient</source>
        <translation>Die Aktion „%action“ nennt einen unbekannten Empfänger. Erlaubt: author, owner, assignees, user:&lt;id&gt;, group:&lt;id&gt;.</translation>
    </message>
    <message>
        <source>notify_unknown_on</source>
        <translation>Die Aktion „%action“ hat einen nicht unterstützten Wert für „on“. Erlaubt: enter, comment, vote, transition, remind.</translation>
    </message>
    <message>
        <source>notify_on_needs_waiting_stage</source>
        <translation>Die Aktion „%action“ nutzt „comment“ oder „vote“ in „on“ außerhalb von „on_enter“ einer Warte-Stufe.</translation>
    </message>
    <message>
        <source>approval_mail_not_waiting</source>
        <translation>Die Aktion „%action“ verschickt Freigabe-Links und gehört in on_enter einer Stufe vom Typ waiting.</translation>
    </message>
    <message>
        <source>approval_mail_unknown_transition</source>
        <translation>Die Aktion „%action“ nennt einen Übergang, der kein Personen-Übergang aus dieser Stufe ist, oder „transitions“ ist keine Liste von Kennungen.</translation>
    </message>
    <message>
        <source>approval_mail_nothing_to_link</source>
        <translation>Die Aktion „%action“ hat nichts zu verlinken: aus dieser Stufe führt kein Personen-Übergang heraus.</translation>
    </message>
    <message>
        <source>approval_mail_subject</source>
        <translation>[%site] Entscheidung nötig: %content – %stage</translation>
    </message>
    <message>
        <source>approval_mail_content</source>
        <translation>Inhalt: %content</translation>
    </message>
    <message>
        <source>approval_mail_stage</source>
        <translation>Stufe: %stage</translation>
    </message>
    <message>
        <source>approval_mail_workflow</source>
        <translation>Workflow: %workflow</translation>
    </message>
    <message>
        <source>approval_mail_link_line</source>
        <translation>%transition: %url</translation>
    </message>
    <message>
        <source>approval_mail_expires</source>
        <translation>Diese Links sind gültig bis %time.</translation>
    </message>
    <message>
        <source>approval_mail_warning</source>
        <translation>Dieser Link handelt in Ihrem Namen. Leiten Sie diese Mail nicht weiter.</translation>
    </message>
    <message>
        <source>approval_mail_test_notice</source>
        <translation>Testmail: Die Links funktionieren nicht.</translation>
    </message>
    <message>
        <source>mail_link_rate</source>
        <translation>Zu viele Anfragen. Versuchen Sie es in einer Minute erneut.</translation>
    </message>
    <message>
        <source>mail_link_invalid</source>
        <translation>Dieser Link ist nicht gültig.</translation>
    </message>
    <message>
        <source>mail_link_expired</source>
        <translation>Dieser Link ist abgelaufen. Entscheiden Sie im Reiter Workflow des Inhalts.</translation>
    </message>
    <message>
        <source>mail_link_decided</source>
        <translation>Dieser Schritt wurde bereits entschieden.</translation>
    </message>
    <message>
        <source>mail_link_used</source>
        <translation>Sie haben bereits über einen Link entschieden.</translation>
    </message>
    <message>
        <source>mail_link_refused</source>
        <translation>Die Entscheidung ist nicht möglich.</translation>
    </message>
    <message>
        <source>mail_link_fired</source>
        <translation>Ihre Entscheidung wurde gespeichert.</translation>
    </message>
    <message>
        <source>mail_link_voted</source>
        <translation>Ihre Stimme wurde gezählt: %votes von %needed Stimmen.</translation>
    </message>
    <message>
        <source>mail_link_error</source>
        <translation>Der Link konnte nicht verarbeitet werden. Versuchen Sie es später erneut oder entscheiden Sie im Reiter Workflow des Inhalts.</translation>
    </message>
    <message>
        <source>mail_link_title</source>
        <translation>Entscheidung zu einem Workflow-Schritt</translation>
    </message>
    <message>
        <source>mail_link_transition</source>
        <translation>Entscheidung: %transition</translation>
    </message>
    <message>
        <source>mail_link_as_user</source>
        <translation>Sie entscheiden als %user.</translation>
    </message>
    <message>
        <source>mail_link_votes</source>
        <translation>%votes von %needed Stimmen liegen vor.</translation>
    </message>
    <message>
        <source>mail_link_comment</source>
        <translation>Kommentar</translation>
    </message>
    <message>
        <source>mail_link_comment_required</source>
        <translation>(Pflichtfeld)</translation>
    </message>
    <message>
        <source>mail_link_confirm</source>
        <translation>Bestätigen</translation>
    </message>
    <message>
        <source>notify_event_vote</source>
        <translation>%user hat für „%transition“ gestimmt (%votes von %needed).</translation>
    </message>
    <message>
        <source>notify_event_comment</source>
        <translation>%user hat kommentiert: %comment</translation>
    </message>
    <message>
        <source>webhook_unknown_hook</source>
        <translation>Die Aktion „%action“ nennt einen Webhook, den es nicht gibt.</translation>
    </message>
    <message>
        <source>newsletter_unavailable</source>
        <translation>Die Newsletter-Extension ist in diesem Siteaccess nicht aktiv.</translation>
    </message>
    <message>
        <source>newsletter_list_missing</source>
        <translation>Wählen Sie eine vorhandene Newsletter-Liste.</translation>
    </message>
    <message>
        <source>newsletter_source_invalid</source>
        <translation>Wählen Sie die Quelle der Ausgabe: eine Vorlage oder den Inhalt des Workflows.</translation>
    </message>
    <message>
        <source>newsletter_template_missing</source>
        <translation>Die Vorlage muss eine Ausgabe der gewählten Liste sein.</translation>
    </message>
    <message>
        <source>newsletter_segment_missing</source>
        <translation>Das Segment gehört nicht zur gewählten Liste.</translation>
    </message>
    <message>
        <source>newsletter_delay_invalid</source>
        <translation>Die Verzögerung muss eine ganze Zahl von Minuten zwischen 0 und 10080 sein.</translation>
    </message>
    <message>
        <source>expai_not_active</source>
        <translation>Die Aktion „%action“ braucht die Extension expai, die nicht aktiv ist.</translation>
    </message>
    <message>
        <source>expai_no_prompt</source>
        <translation>Die Aktion „%action“ braucht „prompt_attribute“ oder „prompt“.</translation>
    </message>
    <message>
        <source>expai_no_target</source>
        <translation>Die Aktion „%action“ findet kein Textattribut für den Entwurf; „target_attribute“ setzen.</translation>
    </message>
    <message>
        <source>params_unknown</source>
        <translation>Die Aktion „%action“ hat keine Parameter.</translation>
    </message>
    <message>
        <source>binding_unpublished_definition</source>
        <translation>Regel %rule nennt die Definition „%definition“, die keine veröffentlichte Version hat.</translation>
    </message>
    <message>
        <source>binding_tie</source>
        <translation>Die Regeln %rule und %other sind gleich spezifisch; die ältere Regel %rule gilt.</translation>
    </message>
    <message>
        <source>binding_operation_invalid</source>
        <translation>Der Vorgang „%operation“ kann nicht gebunden werden. Erlaubt: Veröffentlichen, Löschen, Verschieben, Verbergen, Entfernen eines Ortes, Registrieren eines Kontos.</translation>
    </message>
    <message>
        <source>binding_unknown_state</source>
        <translation>Regel %rule startet auf dem Zustand „%state“, den es nicht gibt.</translation>
    </message>
    <message>
        <source>binding_state_own_group</source>
        <translation>Eine Regel kann den Workflow nicht auf einem Zustand der eigenen Stufengruppe „%group“ starten.</translation>
    </message>
    <message>
        <source>binding_state_with_operation</source>
        <translation>Eine Regel, die auf einem Zustand startet, kann nicht zusätzlich einen anderen Vorgang nennen.</translation>
    </message>
    <message>
        <source>definition_never_runs</source>
        <translation>Der veröffentlichte Workflow „%definition“ ist an keine aktive Regel gebunden und läuft daher nie.</translation>
    </message>
    <message>
        <source>callback_not_ready</source>
        <translation>Der Workflow „%definition“ hat einen Übergang per Rückruf, aber Rückrufe sind nicht bereit: aktivieren, Token-Schlüssel und Basis-URL setzen.</translation>
    </message>
    <message>
        <source>gate_missing</source>
        <translation>Ein Auslöser, der Inhalte veröffentlicht, hat kein Workflow-Veröffentlichungstor.</translation>
    </message>
    <message>
        <source>gate_twice</source>
        <translation>Das Workflow-Veröffentlichungstor kommt %count-mal in einem Auslöser vor.</translation>
    </message>
    <message>
        <source>double_approval</source>
        <translation>Klasse „%class“: Die alte Freigabe (Ereignis %event) kann zusätzlich zu einem Workflow greifen.</translation>
    </message>
    <message>
        <source>Workflow task</source>
        <translation>Workflow-Aufgabe</translation>
    </message>
    <message>
        <source>[%sitename] Workflow: %message</source>
        <translation>[%sitename] Workflow: %message</translation>
    </message>
    <message>
        <source>This action is not available for you on this task.</source>
        <translation>Diese Aktion steht Ihnen bei dieser Aufgabe nicht zur Verfügung.</translation>
    </message>
    <message>
        <source>The transition was fired.</source>
        <translation>Der Übergang wurde ausgelöst.</translation>
    </message>
    <message>
        <source>This transition needs a comment.</source>
        <translation>Dieser Übergang erfordert einen Kommentar.</translation>
    </message>
    <message>
        <source>The transition could not be fired.</source>
        <translation>Der Übergang konnte nicht ausgelöst werden.</translation>
    </message>
    <message>
        <source>Workflow duplicated.</source>
        <translation>Workflow dupliziert.</translation>
    </message>
    <message>
        <source>Workflow archived.</source>
        <translation>Workflow archiviert.</translation>
    </message>
    <message>
        <source>Running instances moved.</source>
        <translation>Laufende Instanzen verschoben.</translation>
    </message>
    <message>
        <source>Refused instances:</source>
        <translation>Abgelehnte Instanzen:</translation>
    </message>
    <message>
        <source>The action failed.</source>
        <translation>Die Aktion ist fehlgeschlagen.</translation>
    </message>
    <message>
        <source>Enter an identifier for the copy.</source>
        <translation>Geben Sie eine Kennung für die Kopie ein.</translation>
    </message>
    <message>
        <source>Webhooks</source>
        <translation>Webhooks</translation>
    </message>
    <message>
        <source>New webhook</source>
        <translation>Neuer Webhook</translation>
    </message>
    <message>
        <source>Editorial workflows</source>
        <translation>Redaktionelle Workflows</translation>
    </message>
    <message>
        <source>Workflow</source>
        <translation>Workflow</translation>
    </message>
    <message>
        <source>Published version</source>
        <translation>Veröffentlichte Version</translation>
    </message>
    <message>
        <source>Bindings</source>
        <translation>Bindungen</translation>
    </message>
    <message>
        <source>Running instances</source>
        <translation>Laufende Instanzen</translation>
    </message>
    <message>
        <source>Actions</source>
        <translation>Aktionen</translation>
    </message>
    <message>
        <source>none</source>
        <translation>keine</translation>
    </message>
    <message>
        <source>Edit</source>
        <translation>Bearbeiten</translation>
    </message>
    <message>
        <source>Duplicate</source>
        <translation>Duplizieren</translation>
    </message>
    <message>
        <source>Identifier of the copy</source>
        <translation>Kennung der Kopie</translation>
    </message>
    <message>
        <source>New identifier</source>
        <translation>Neue Kennung</translation>
    </message>
    <message>
        <source>Archive</source>
        <translation>Archivieren</translation>
    </message>
    <message>
        <source>Move running instances to v%version</source>
        <translation>Laufende Instanzen auf v%version verschieben</translation>
    </message>
    <message>
        <source>No workflows yet.</source>
        <translation>Noch keine Workflows.</translation>
    </message>
    <message>
        <source>Publishing overview</source>
        <translation>Veröffentlichungsübersicht</translation>
    </message>
    <message>
        <source>Editorial dashboard</source>
        <translation>Redaktions-Dashboard</translation>
    </message>
    <message>
        <source>Class</source>
        <translation>Klasse</translation>
    </message>
    <message>
        <source>Subtree</source>
        <translation>Teilbaum</translation>
    </message>
    <message>
        <source>Language</source>
        <translation>Sprache</translation>
    </message>
    <message>
        <source>Assigned to me</source>
        <translation>Mir zugewiesen</translation>
    </message>
    <message>
        <source>Overdue</source>
        <translation>Überfällig</translation>
    </message>
    <message>
        <source>Filter</source>
        <translation>Filtern</translation>
    </message>
    <message>
        <source>Author</source>
        <translation>Autor</translation>
    </message>
    <message>
        <source>Assignees</source>
        <translation>Zuständige</translation>
    </message>
    <message>
        <source>Time in stage</source>
        <translation>Zeit in der Stufe</translation>
    </message>
    <message>
        <source>Next timer</source>
        <translation>Nächster Timer</translation>
    </message>
    <message>
        <source>Votes</source>
        <translation>Stimmen</translation>
    </message>
    <message>
        <source>Open workflow tab</source>
        <translation>Workflow-Reiter öffnen</translation>
    </message>
    <message>
        <source>Previous page</source>
        <translation>Vorherige Seite</translation>
    </message>
    <message>
        <source>Next page</source>
        <translation>Nächste Seite</translation>
    </message>
    <message>
        <source>No contents in this stage.</source>
        <translation>Keine Inhalte in dieser Stufe.</translation>
    </message>
    <message>
        <source>No transition you may fire leads to this stage.</source>
        <translation>Zu dieser Stufe führt kein Übergang, den Sie auslösen dürfen.</translation>
    </message>
    <message>
        <source>Several transitions lead to this stage: use the buttons on the card.</source>
        <translation>Mehrere Übergänge führen zu dieser Stufe: Nutzen Sie die Schaltflächen auf der Karte.</translation>
    </message>
    <message>
        <source>This transition needs a comment: fire it from the Workflow tab.</source>
        <translation>Dieser Übergang braucht einen Kommentar: Lösen Sie ihn im Reiter Workflow aus.</translation>
    </message>
    <message>
        <source>Collapse column</source>
        <translation>Spalte einklappen</translation>
    </message>
    <message>
        <source>Expand column</source>
        <translation>Spalte ausklappen</translation>
    </message>
    <message>
        <source>Reset filters</source>
        <translation>Filter zurücksetzen</translation>
    </message>
    <message>
        <source>Cards on this board</source>
        <translation>Karten in diesem Workflow</translation>
    </message>
    <message>
        <source>Cards in this stage</source>
        <translation>Karten in dieser Stufe</translation>
    </message>
    <message>
        <source>Drag a card to another stage or use its buttons.</source>
        <translation>Ziehen Sie eine Karte in eine andere Stufe oder nutzen Sie ihre Schaltflächen.</translation>
    </message>
    <message>
        <source>Scroll sideways to see all stages.</source>
        <translation>Seitlich scrollen, um alle Stufen zu sehen.</translation>
    </message>
    <message>
        <source>Comments</source>
        <translation>Kommentare</translation>
    </message>
    <message>
        <source>No workflows to show.</source>
        <translation>Keine Workflows anzuzeigen.</translation>
    </message>
    <message>
        <source>%days d %hours h</source>
        <translation>%days Tg. %hours Std.</translation>
    </message>
    <message>
        <source>%hours h %minutes min</source>
        <translation>%hours Std. %minutes Min.</translation>
    </message>
    <message>
        <source>%minutes min</source>
        <translation>%minutes Min.</translation>
    </message>
    <message>
        <source>Definitions and bindings</source>
        <translation>Definitionen und Bindungen</translation>
    </message>
    <message>
        <source>disabled</source>
        <translation>deaktiviert</translation>
    </message>
    <message>
        <source>Kernel workflows and triggers</source>
        <translation>Kernel-Workflows und Auslöser</translation>
    </message>
    <message>
        <source>Trigger</source>
        <translation>Auslöser</translation>
    </message>
    <message>
        <source>Events</source>
        <translation>Ereignisse</translation>
    </message>
    <message>
        <source>Running work</source>
        <translation>Laufende Arbeit</translation>
    </message>
    <message>
        <source>Instances per stage</source>
        <translation>Instanzen je Stufe</translation>
    </message>
    <message>
        <source>Overdue timers</source>
        <translation>Überfällige Zeitgeber</translation>
    </message>
    <message>
        <source>Long-waiting watchers</source>
        <translation>Lange wartende Beobachter</translation>
    </message>
    <message>
        <source>Dead letters</source>
        <translation>Fehlgeschlagene Aufträge</translation>
    </message>
    <message>
        <source>Drift</source>
        <translation>Abweichungen</translation>
    </message>
    <message>
        <source>Comment (required)</source>
        <translation>Kommentar (erforderlich)</translation>
    </message>
    <message>
        <source>Comment (optional)</source>
        <translation>Kommentar (optional)</translation>
    </message>
    <message>
        <source>You have no action on this task.</source>
        <translation>Sie haben bei dieser Aufgabe keine Aktion.</translation>
    </message>
    <message>
        <source>This task is closed.</source>
        <translation>Diese Aufgabe ist abgeschlossen.</translation>
    </message>
    <message>
        <source>Content</source>
        <translation>Inhalt</translation>
    </message>
    <message>
        <source>Workflow publish gate</source>
        <translation>Workflow-Veröffentlichungstor</translation>
    </message>
    <message>
        <source>Workflow change gate</source>
        <translation>Workflow-Änderungstor</translation>
    </message>
    <message>
        <source>Workflow account gate</source>
        <translation>Workflow-Kontotor</translation>
    </message>
    <message>
        <source>New workflow</source>
        <translation>Neuer Workflow</translation>
    </message>
    <message>
        <source>The queue is not installed.</source>
        <translation>Die Warteschlange ist nicht installiert.</translation>
    </message>
    <message>
        <source>The comment was added.</source>
        <translation>Der Kommentar wurde hinzugefügt.</translation>
    </message>
    <message>
        <source>The comment is empty.</source>
        <translation>Der Kommentar ist leer.</translation>
    </message>
    <message>
        <source>The comment could not be added.</source>
        <translation>Der Kommentar konnte nicht hinzugefügt werden.</translation>
    </message>
    <message>
        <source>Name</source>
        <translation>Name</translation>
    </message>
    <message>
        <source>Address</source>
        <translation>Adresse</translation>
    </message>
    <message>
        <source>Status</source>
        <translation>Status</translation>
    </message>
    <message>
        <source>Last delivery</source>
        <translation>Letzte Zustellung</translation>
    </message>
    <message>
        <source>enabled</source>
        <translation>aktiv</translation>
    </message>
    <message>
        <source>no answer</source>
        <translation>keine Antwort</translation>
    </message>
    <message>
        <source>Delivery log</source>
        <translation>Zustellprotokoll</translation>
    </message>
    <message>
        <source>Disable</source>
        <translation>Deaktivieren</translation>
    </message>
    <message>
        <source>Enable</source>
        <translation>Aktivieren</translation>
    </message>
    <message>
        <source>No webhooks yet.</source>
        <translation>Noch keine Webhooks.</translation>
    </message>
    <message>
        <source>Edit webhook</source>
        <translation>Webhook bearbeiten</translation>
    </message>
    <message>
        <source>Address (URL)</source>
        <translation>Adresse (URL)</translation>
    </message>
    <message>
        <source>Secret reference</source>
        <translation>Geheimnis-Referenz</translation>
    </message>
    <message>
        <source>Events (JSON list)</source>
        <translation>Ereignisse (JSON-Liste)</translation>
    </message>
    <message>
        <source>Payload template (empty: default JSON body)</source>
        <translation>Nutzdaten-Vorlage (leer: JSON-Standardinhalt)</translation>
    </message>
    <message>
        <source>Enabled</source>
        <translation>Aktiv</translation>
    </message>
    <message>
        <source>Save</source>
        <translation>Speichern</translation>
    </message>
    <message>
        <source>Cancel</source>
        <translation>Abbrechen</translation>
    </message>
    <message>
        <source>Send test</source>
        <translation>Test senden</translation>
    </message>
    <message>
        <source>Delivery log: %name</source>
        <translation>Zustellprotokoll: %name</translation>
    </message>
    <message>
        <source>Back to the webhooks</source>
        <translation>Zurück zu den Webhooks</translation>
    </message>
    <message>
        <source>Time</source>
        <translation>Zeit</translation>
    </message>
    <message>
        <source>Instance</source>
        <translation>Instanz</translation>
    </message>
    <message>
        <source>Attempt</source>
        <translation>Versuch</translation>
    </message>
    <message>
        <source>Answer</source>
        <translation>Antwort</translation>
    </message>
    <message>
        <source>Newer</source>
        <translation>Neuer</translation>
    </message>
    <message>
        <source>Older</source>
        <translation>Älter</translation>
    </message>
    <message>
        <source>No deliveries yet.</source>
        <translation>Noch keine Zustellungen.</translation>
    </message>
    <message>
        <source>Test send: %name</source>
        <translation>Testversand: %name</translation>
    </message>
    <message>
        <source>Status code</source>
        <translation>Statuscode</translation>
    </message>
    <message>
        <source>No test was sent.</source>
        <translation>Es wurde kein Test gesendet.</translation>
    </message>
    <message>
        <source>Back to the webhook</source>
        <translation>Zurück zum Webhook</translation>
    </message>
    <message>
        <source>Notify other systems when a workflow event fires.</source>
        <translation>Andere Systeme benachrichtigen, wenn ein Workflow-Ereignis eintritt.</translation>
    </message>
    <message>
        <source>hook_name_invalid</source>
        <translation>Der Name darf nicht leer sein und höchstens 100 Zeichen haben.</translation>
    </message>
    <message>
        <source>hook_name_taken</source>
        <translation>Ein Webhook mit diesem Namen gibt es schon.</translation>
    </message>
    <message>
        <source>hook_url_no_host</source>
        <translation>Die Adresse enthält keinen Host.</translation>
    </message>
    <message>
        <source>hook_url_credentials</source>
        <translation>Die Adresse darf keine Zugangsdaten enthalten.</translation>
    </message>
    <message>
        <source>hook_url_scheme</source>
        <translation>Die Adresse muss mit https:// beginnen.</translation>
    </message>
    <message>
        <source>hook_url_http</source>
        <translation>Unverschlüsseltes http ist nicht erlaubt; verwenden Sie https.</translation>
    </message>
    <message>
        <source>hook_secret_ref_invalid</source>
        <translation>Die Geheimnis-Referenz ist ungültig.</translation>
    </message>
    <message>
        <source>hook_secret_unresolved</source>
        <translation>Die Geheimnis-Referenz „%ref“ ist auf diesem Server nicht gesetzt.</translation>
    </message>
    <message>
        <source>hook_secret_env_not_allowed</source>
        <translation>Als Geheimnis sind nur Umgebungsvariablen erlaubt, die mit %prefix beginnen.</translation>
    </message>
    <message>
        <source>hook_secret_reserved</source>
        <translation>Dieses Geheimnis ist den Links der Freigabe-Mail vorbehalten und kann keinen Webhook signieren.</translation>
    </message>
    <message>
        <source>hook_events_invalid</source>
        <translation>Die Ereignisse müssen eine nicht leere JSON-Liste aus Einträgen mit definition und höchstens einem von transition oder stage sein.</translation>
    </message>
    <message>
        <source>hook_event_unknown_event</source>
        <translation>Das Ereignis „%event“ ist nicht registriert.</translation>
    </message>
    <message>
        <source>hook_event_scope_invalid</source>
        <translation>Der Geltungsbereich muss ein nicht leerer Text mit höchstens 100 Zeichen sein.</translation>
    </message>
    <message>
        <source>hook_tpl_site_event</source>
        <translation>Vorlagen für den Nachrichtenkörper gelten nur für Workflow-Ereignisse.</translation>
    </message>
    <message>
        <source>Event</source>
        <translation>Ereignis</translation>
    </message>
    <message>
        <source>Scope</source>
        <translation>Geltungsbereich</translation>
    </message>
    <message>
        <source>Registered site events</source>
        <translation>Registrierte Ereignisse</translation>
    </message>
    <message>
        <source>hook_event_unknown_definition</source>
        <translation>Der Workflow „%definition“ existiert nicht.</translation>
    </message>
    <message>
        <source>hook_event_only_in_draft</source>
        <translation>„%id“ in „%definition“ steht nur im Entwurf, nicht in der veröffentlichten Version.</translation>
    </message>
    <message>
        <source>hook_event_unknown_id</source>
        <translation>„%id“ gibt es in „%definition“ nicht.</translation>
    </message>
    <message>
        <source>hook_template_invalid</source>
        <translation>Die Nutzdaten-Vorlage ist ungültig.</translation>
    </message>
    <message>
        <source>Replaceable extensions</source>
        <translation>Ersetzbare Erweiterungen</translation>
    </message>
    <message>
        <source>Outward deliveries</source>
        <translation>Ausgehende Zustellungen</translation>
    </message>
    <message>
        <source>Delivery switch</source>
        <translation>Zustellschalter</translation>
    </message>
    <message>
        <source>Stage</source>
        <translation>Stufe</translation>
    </message>
    <message>
        <source>Transition</source>
        <translation>Übergang</translation>
    </message>
    <message>
        <source>Failing webhooks</source>
        <translation>Fehlerhafte Webhooks</translation>
    </message>
    <message>
        <source>Import with</source>
        <translation>Import mit</translation>
    </message>
    <message>
        <source>Replaced by the feature</source>
        <translation>Ersetzt durch die Funktion</translation>
    </message>
    <message>
        <source>The delivery switch is off: nothing leaves the site, so every delivery is recorded without an answer.</source>
        <translation>Der Zustellschalter ist aus: Nichts verlässt die Website, deshalb wird jede Zustellung ohne Antwort verbucht.</translation>
    </message>
    <message>
        <source>Workflows and their bindings, the publish triggers of the kernel and the work that is running now. Read-only.</source>
        <translation>Workflows und ihre Bindungen, die Veröffentlichungs-Auslöser des Kernels und die Arbeit, die gerade läuft. Nur zum Lesen.</translation>
    </message>
    <message>
        <source>d</source>
        <translation>T</translation>
    </message>
    <message>
        <source>h</source>
        <translation>Std.</translation>
    </message>
    <message>
        <source>min</source>
        <translation>Min.</translation>
    </message>
    <message>
        <source>s</source>
        <translation>Sek.</translation>
    </message>
    <message>
        <source>This card is being processed; wait for the answer.</source>
        <translation>Diese Karte wird gerade bearbeitet; warten Sie auf die Antwort.</translation>
    </message>
    <message>
        <source>Not sent: outward delivery is switched off.</source>
        <translation>Nicht gesendet: ausgehende Zustellung ist ausgeschaltet.</translation>
    </message>
    <message>
        <source>Not sent: suppressed (%reason).</source>
        <translation>Nicht gesendet: unterdrückt (%reason).</translation>
    </message>
    <message>
        <source>Deletion waits for approval</source>
        <translation>Löschen wartet auf Freigabe</translation>
    </message>
    <message>
        <source>Deletion (to trash) waits for approval</source>
        <translation>Löschen (in den Papierkorb) wartet auf Freigabe</translation>
    </message>
    <message>
        <source>Move to %parent waits for approval</source>
        <translation>Verschieben nach %parent wartet auf Freigabe</translation>
    </message>
    <message>
        <source>Hiding waits for approval</source>
        <translation>Verbergen wartet auf Freigabe</translation>
    </message>
    <message>
        <source>Removal of the location %location waits for approval</source>
        <translation>Entfernen des Ortes %location wartet auf Freigabe</translation>
    </message>
    <message>
        <source>Account approval</source>
        <translation>Kontofreigabe</translation>
    </message>
</context>
<context>
    <name>extension/expworkflow/editor</name>
    <message>
        <source>Reminder</source>
        <translation>Erinnerung</translation>
    </message>
    <message>
        <source>subtree %s</source>
        <translation>Teilbaum %s</translation>
    </message>
    <message>
        <source>section %s</source>
        <translation>Bereich %s</translation>
    </message>
    <message>
        <source>language %s</source>
        <translation>Sprache %s</translation>
    </message>
    <message>
        <source>priority %s</source>
        <translation>Priorität %s</translation>
    </message>
    <message>
        <source>class %s</source>
        <translation>Klasse %s</translation>
    </message>
    <message>
        <source>v%s published</source>
        <translation>v%s veröffentlicht</translation>
    </message>
    <message>
        <source>Archived</source>
        <translation>Archiviert</translation>
    </message>
    <message>
        <source>%1 running instances on v%2</source>
        <translation>%1 laufende Instanzen auf v%2</translation>
    </message>
    <message>
        <source>System</source>
        <translation>System</translation>
    </message>
    <message>
        <source>Job</source>
        <translation>Auftrag</translation>
    </message>
    <message>
        <source>%user (via mail link)</source>
        <translation>%user (über Mail-Link)</translation>
    </message>
    <message>
        <source>External system "%hook"</source>
        <translation>Externes System „%hook“</translation>
    </message>
    <message>
        <source>Waiting for the external system "%hook" (accepted until %time).</source>
        <translation>Wartet auf das externe System „%hook“ (angenommen bis %time).</translation>
    </message>
    <message>
        <source>Mail link</source>
        <translation>Mail-Link</translation>
    </message>
    <message>
        <source>Timer</source>
        <translation>Zeitgeber</translation>
    </message>
    <message>
        <source>Person</source>
        <translation>Person</translation>
    </message>
    <message>
        <source>Saved, not published yet: an automatic step (job, timer, object state or condition) moves this stage on; the version is published when the workflow reaches its published stage.</source>
        <translation>Gespeichert, noch nicht veröffentlicht: Ein automatischer Schritt (Job, Timer, Objektstatus oder Bedingung) schaltet diese Stufe weiter; die Version wird veröffentlicht, sobald der Workflow seine Veröffentlicht-Stufe erreicht.</translation>
    </message>
    <message>
        <source>Not published: no transition of this stage sends the version on (Submit for approval).</source>
        <translation>Nicht veröffentlicht: Kein Übergang dieser Stufe reicht die Version weiter („Zur Freigabe einreichen“).</translation>
    </message>
    <message>
        <source>Not published: the next stage needs more reviewers than are chosen.</source>
        <translation>Nicht veröffentlicht: Die nächste Stufe braucht mehr Prüfende, als ausgewählt sind.</translation>
    </message>
    <message>
        <source>Not published: the stage "%stage" does not allow this user to edit or publish the content.</source>
        <translation>Nicht veröffentlicht: Die Stufe „%stage“ erlaubt diesem Benutzer weder das Bearbeiten noch das Veröffentlichen des Inhalts.</translation>
    </message>
    <message>
        <source>Not published: the workflow was in a state the publish gate did not expect.</source>
        <translation>Nicht veröffentlicht: Der Workflow war in einem Zustand, den das Veröffentlichungs-Tor nicht erwartet hat.</translation>
    </message>
    <message>
        <source>Not published: the publish gate stopped on an error; the version stays a draft. See the error log.</source>
        <translation>Nicht veröffentlicht: Das Veröffentlichungs-Tor wurde durch einen Fehler angehalten; die Version bleibt ein Entwurf. Siehe Fehlerprotokoll.</translation>
    </message>
    <message>
        <source>Another request for the same change was refused: this one is already waiting for approval.</source>
        <translation>Eine weitere Anforderung derselben Änderung wurde abgelehnt: Diese wartet bereits auf Freigabe.</translation>
    </message>
    <message>
        <source>Not carried out: the change no longer applied when it was approved.</source>
        <translation>Nicht ausgeführt: Die Änderung traf bei der Freigabe nicht mehr zu.</translation>
    </message>
    <message>
        <source>Dropped: another object of the same request was refused, so none of it is carried out.</source>
        <translation>Verworfen: Ein anderes Objekt derselben Anforderung wurde abgelehnt, daher wird nichts davon ausgeführt.</translation>
    </message>
    <message>
        <source>Not enabled yet: the registration waits for approval; the account stays disabled until the workflow approves it.</source>
        <translation>Noch nicht freigeschaltet: Die Registrierung wartet auf Genehmigung; das Konto bleibt gesperrt, bis der Workflow sie freigibt.</translation>
    </message>
    <message>
        <source>Refused: the registration was not approved, so the account stays disabled.</source>
        <translation>Abgelehnt: Die Registrierung wurde nicht genehmigt, daher bleibt das Konto gesperrt.</translation>
    </message>
    <message>
        <source>Enabled: the registration was approved, so the account is enabled and its registration is finished.</source>
        <translation>Freigeschaltet: Die Registrierung wurde genehmigt, daher ist das Konto aktiviert und die Registrierung abgeschlossen.</translation>
    </message>
    <message>
        <source>Approved, but the applicant has not confirmed the e-mail address yet: the account is enabled when the confirmation link is clicked.</source>
        <translation>Genehmigt, aber die E-Mail-Adresse ist noch nicht bestätigt: Das Konto wird aktiviert, sobald der Bestätigungslink angeklickt wird.</translation>
    </message>
    <message>
        <source>Enabled outside the cron part (confirmation link or administrator): the cron part leaves this account alone from now on, also when it is disabled later.</source>
        <translation>Außerhalb des Cron-Teils aktiviert (Bestätigungslink oder Administrator): Der Cron-Teil lässt dieses Konto von nun an in Ruhe, auch wenn es später gesperrt wird.</translation>
    </message>
    <message>
        <source>Enabled, but the registration is not finished yet: the next cron run finishes it.</source>
        <translation>Aktiviert, aber die Registrierung ist noch nicht abgeschlossen: Der nächste Cron-Lauf schließt sie ab.</translation>
    </message>
    <message>
        <source>Disabled again before the registration was finished: the cron part does not finish it and leaves this account alone.</source>
        <translation>Wieder gesperrt, bevor die Registrierung abgeschlossen war: Der Cron-Teil schließt sie nicht ab und lässt dieses Konto in Ruhe.</translation>
    </message>
    <message>
        <source>The cron part could not enable the approved account (%class); the error log has the details. The next run tries again.</source>
        <translation>Der Cron-Teil konnte das genehmigte Konto nicht aktivieren (%class); Einzelheiten stehen im Fehlerprotokoll. Der nächste Lauf versucht es erneut.</translation>
    </message>
    <message>
        <source>The cron part gave up enabling the approved account after repeated failures; the account stays disabled until an administrator enables it.</source>
        <translation>Der Cron-Teil hat das Aktivieren des genehmigten Kontos nach wiederholten Fehlern aufgegeben; das Konto bleibt gesperrt, bis ein Administrator es aktiviert.</translation>
    </message>
    <message>
        <source>The cron sweep could not complete a timer or job step (%class); the error log has the details.</source>
        <translation>Der Cron-Durchlauf konnte einen Zeitgeber- oder Job-Schritt nicht abschließen (%class); Einzelheiten stehen im Fehlerprotokoll.</translation>
    </message>
    <message>
        <source>The cron sweep gave up on a timer or job step after repeated failures; the instance waits in its stage.</source>
        <translation>Der Cron-Durchlauf hat einen Zeitgeber- oder Job-Schritt nach wiederholten Fehlern aufgegeben; die Instanz wartet in ihrer Stufe.</translation>
    </message>
    <message>
        <source>Test</source>
        <translation>Test</translation>
    </message>
    <message>
        <source>Node ID</source>
        <translation>Knoten-ID</translation>
    </message>
    <message>
        <source>The node ID is shown in the Details of the content and in its address (content/view/full/&lt;ID&gt;). Or search for the content:</source>
        <translation>Die Knoten-ID steht in den Details des Inhalts und in seiner Adresse (content/view/full/&lt;ID&gt;). Oder suchen Sie den Inhalt:</translation>
    </message>
    <message>
        <source>Search content</source>
        <translation>Inhalt suchen</translation>
    </message>
    <message>
        <source>Search</source>
        <translation>Suchen</translation>
    </message>
    <message>
        <source>Nothing found.</source>
        <translation>Nichts gefunden.</translation>
    </message>
    <message>
        <source>%1 (%2), node %3</source>
        <translation>%1 (%2), Knoten %3</translation>
    </message>
    <message>
        <source>Simulated stage: %s</source>
        <translation>Simulierte Stufe: %s</translation>
    </message>
    <message>
        <source>Enter a node ID first.</source>
        <translation>Geben Sie zuerst eine Knoten-ID ein.</translation>
    </message>
    <message>
        <source>Reset</source>
        <translation>Zurücksetzen</translation>
    </message>
    <message>
        <source>No transition leaves this stage.</source>
        <translation>Von dieser Stufe geht kein Übergang aus.</translation>
    </message>
    <message>
        <source>No steps yet.</source>
        <translation>Noch keine Schritte.</translation>
    </message>
    <message>
        <source>Timer %1 is due: %2</source>
        <translation>Timer %1 fällig: %2</translation>
    </message>
    <message>
        <source>The path stopped: %s</source>
        <translation>Der Pfad endete: %s</translation>
    </message>
    <message>
        <source>Versions</source>
        <translation>Versionen</translation>
    </message>
    <message>
        <source>Open</source>
        <translation>Öffnen</translation>
    </message>
    <message>
        <source>%1 of %2 versions shown.</source>
        <translation>%1 von %2 Versionen angezeigt.</translation>
    </message>
    <message>
        <source>Delete draft</source>
        <translation>Entwurf löschen</translation>
    </message>
    <message>
        <source>Delete draft v%d? This cannot be undone.</source>
        <translation>Entwurf v%d löschen? Das lässt sich nicht rückgängig machen.</translation>
    </message>
    <message>
        <source>Delete</source>
        <translation>Löschen</translation>
    </message>
    <message>
        <source>Keep</source>
        <translation>Behalten</translation>
    </message>
    <message>
        <source>Deleted draft v%d.</source>
        <translation>Entwurf v%d gelöscht.</translation>
    </message>
    <message>
        <source>v%1 (%2) is read-only. Open the current version to edit.</source>
        <translation>v%1 (%2) ist schreibgeschützt. Zum Bearbeiten die aktuelle Version öffnen.</translation>
    </message>
    <message>
        <source>Sends data outside</source>
        <translation>Sendet Daten nach außen</translation>
    </message>
    <message>
        <source>Transition fired.</source>
        <translation>Übergang ausgelöst.</translation>
    </message>
    <message>
        <source>Workflow started.</source>
        <translation>Workflow gestartet.</translation>
    </message>
    <message>
        <source>The action failed.</source>
        <translation>Die Aktion ist fehlgeschlagen.</translation>
    </message>
    <message>
        <source>This transition needs a comment.</source>
        <translation>Dieser Übergang erfordert einen Kommentar.</translation>
    </message>
    <message>
        <source>No workflow is running for this content.</source>
        <translation>Für diesen Inhalt läuft kein Workflow.</translation>
    </message>
    <message>
        <source>Version %version</source>
        <translation>Version %version</translation>
    </message>
    <message>
        <source>Editing is locked in this stage.</source>
        <translation>Das Bearbeiten ist in dieser Stufe gesperrt.</translation>
    </message>
    <message>
        <source>Only the author may edit in this stage.</source>
        <translation>In dieser Stufe darf nur der Autor bearbeiten.</translation>
    </message>
    <message>
        <source>Only the stage's assignees may edit in this stage.</source>
        <translation>In dieser Stufe dürfen nur die Zuständigen der Stufe bearbeiten.</translation>
    </message>
    <message>
        <source>Current stage:</source>
        <translation>Aktuelle Stufe:</translation>
    </message>
    <message>
        <source>Waiting for a job:</source>
        <translation>Wartet auf einen Auftrag:</translation>
    </message>
    <message>
        <source>Waiting for a job.</source>
        <translation>Wartet auf einen Auftrag.</translation>
    </message>
    <message>
        <source>Pending timers</source>
        <translation>Ausstehende Zeitgeber</translation>
    </message>
    <message>
        <source>Comment</source>
        <translation>Kommentar</translation>
    </message>
    <message>
        <source>History</source>
        <translation>Verlauf</translation>
    </message>
    <message>
        <source>Draft version %version</source>
        <translation>Entwurfsversion %version</translation>
    </message>
    <message>
        <source>Start workflow</source>
        <translation>Workflow starten</translation>
    </message>
    <message>
        <source>Workflow</source>
        <translation>Workflow</translation>
    </message>
    <message>
        <source>Where the versions of this content are in their workflow</source>
        <translation>Wo die Versionen dieses Inhalts in ihrem Workflow stehen</translation>
    </message>
    <message>
        <source>The workflow data could not be read.</source>
        <translation>Die Workflow-Daten konnten nicht gelesen werden.</translation>
    </message>
    <message>
        <source>The drawing library did not load.</source>
        <translation>Die Zeichenbibliothek wurde nicht geladen.</translation>
    </message>
    <message>
        <source>+ Stage</source>
        <translation>+ Stufe</translation>
    </message>
    <message>
        <source>+ Person transition</source>
        <translation>+ Übergang durch Person</translation>
    </message>
    <message>
        <source>+ Job transition</source>
        <translation>+ Übergang durch Auftrag</translation>
    </message>
    <message>
        <source>+ Timer transition</source>
        <translation>+ Übergang durch Zeitgeber</translation>
    </message>
    <message>
        <source>+ Object state transition</source>
        <translation>+ Übergang durch Objektstatus</translation>
    </message>
    <message>
        <source>Create a state group first: besides the group of this workflow there is none to choose from.</source>
        <translation>Legen Sie zuerst eine Statusgruppe an: Außer der Gruppe dieses Workflows gibt es keine zur Auswahl.</translation>
    </message>
    <message>
        <source>Remove transition</source>
        <translation>Übergang entfernen</translation>
    </message>
    <message>
        <source>Select a stage first.</source>
        <translation>Wählen Sie zuerst eine Stufe.</translation>
    </message>
    <message>
        <source>Transition %s added: drag from its new output on the right edge of the stage to the target stage.</source>
        <translation>Übergang %s angelegt: Ziehen Sie vom neuen Ausgang am rechten Rand der Stufe zur Zielstufe.</translation>
    </message>
    <message>
        <source>Select a stage or a transition.</source>
        <translation>Wählen Sie eine Stufe oder einen Übergang.</translation>
    </message>
    <message>
        <source>Stage</source>
        <translation>Stufe</translation>
    </message>
    <message>
        <source>Transition</source>
        <translation>Übergang</translation>
    </message>
    <message>
        <source>Identifier</source>
        <translation>Kennung</translation>
    </message>
    <message>
        <source>Technical name in the stored workflow and of the object state: lowercase letters, digits and underscores. A new entry takes it from the name until you change it here.</source>
        <translation>Technischer Name im gespeicherten Workflow und für den Objektzustand: Kleinbuchstaben, Ziffern und Unterstriche. Ein neuer Eintrag übernimmt ihn aus dem Namen, bis Sie ihn hier selbst ändern.</translation>
    </message>
    <message>
        <source>Name</source>
        <translation>Name</translation>
    </message>
    <message>
        <source>Kind</source>
        <translation>Art</translation>
    </message>
    <message>
        <source>Who may edit</source>
        <translation>Wer darf bearbeiten</translation>
    </message>
    <message>
        <source>Anyone</source>
        <translation>Jeder</translation>
    </message>
    <message>
        <source>Editing is not restricted by this stage.</source>
        <translation>Diese Stufe schränkt das Bearbeiten nicht ein.</translation>
    </message>
    <message>
        <source>Only the author of the version in the workflow may edit.</source>
        <translation>Nur der Autor der Version im Workflow darf bearbeiten.</translation>
    </message>
    <message>
        <source>Only the assignees of the stage or the reviewers chosen for it may edit.</source>
        <translation>Nur die Zuständigen der Stufe oder die dafür gewählten Prüfer dürfen bearbeiten.</translation>
    </message>
    <message>
        <source>Nobody</source>
        <translation>Niemand</translation>
    </message>
    <message>
        <source>Nobody may edit while content is in this stage.</source>
        <translation>Solange sich der Inhalt in dieser Stufe befindet, darf niemand bearbeiten.</translation>
    </message>
    <message>
        <source>Locked</source>
        <translation>Gesperrt</translation>
    </message>
    <message>
        <source>Colour</source>
        <translation>Farbe</translation>
    </message>
    <message>
        <source>Description</source>
        <translation>Beschreibung</translation>
    </message>
    <message>
        <source>State group</source>
        <translation>Statusgruppe</translation>
    </message>
    <message>
        <source>Own group of this workflow</source>
        <translation>Eigene Gruppe dieses Workflows</translation>
    </message>
    <message>
        <source>Object state</source>
        <translation>Objektstatus</translation>
    </message>
    <message>
        <source>Moves on when the object gets the state %state.</source>
        <translation>Weiter geht es, sobald das Objekt den Status %state erhält.</translation>
    </message>
    <message>
        <source>Started because the state %state was assigned.</source>
        <translation>Gestartet, weil der Status %state vergeben wurde.</translation>
    </message>
    <message>
        <source>The state "%s" will be created when the workflow is published.</source>
        <translation>Der Status "%s" wird angelegt, wenn der Workflow veröffentlicht wird.</translation>
    </message>
    <message>
        <source>Minimum votes</source>
        <translation>Mindeststimmen</translation>
    </message>
    <message>
        <source>Veto</source>
        <translation>Veto</translation>
    </message>
    <message>
        <source>Reviewer chosen by the author</source>
        <translation>Prüfer wählt der Autor</translation>
    </message>
    <message>
        <source>From groups</source>
        <translation>Aus Gruppen</translation>
    </message>
    <message>
        <source>At least</source>
        <translation>Mindestens</translation>
    </message>
    <message>
        <source>At most</source>
        <translation>Höchstens</translation>
    </message>
    <message>
        <source>Reviewers may edit</source>
        <translation>Prüfer dürfen bearbeiten</translation>
    </message>
    <message>
        <source>Assignee groups</source>
        <translation>Zuständige Gruppen</translation>
    </message>
    <message>
        <source>Actions on entering</source>
        <translation>Aktionen beim Eintritt</translation>
    </message>
    <message>
        <source>Roles</source>
        <translation>Rollen</translation>
    </message>
    <message>
        <source>Submit for approval</source>
        <translation>Zur Freigabe einreichen</translation>
    </message>
    <message>
        <source>Fires when the job is</source>
        <translation>Löst aus, wenn der Auftrag</translation>
    </message>
    <message>
        <source>Date attribute</source>
        <translation>Datumsattribut</translation>
    </message>
    <message>
        <source>After (ISO 8601 duration)</source>
        <translation>Nach (ISO-8601-Dauer)</translation>
    </message>
    <message>
        <source>Fires</source>
        <translation>Löst aus</translation>
    </message>
    <message>
        <source>At the date in an attribute of the content</source>
        <translation>Zum Datum in einem Attribut des Inhalts</translation>
    </message>
    <message>
        <source>After a time in this stage</source>
        <translation>Nach einer Zeit in dieser Stufe</translation>
    </message>
    <message>
        <source>No bound class has a date attribute yet: bind a class, or type the identifier of the attribute.</source>
        <translation>Noch hat keine gebundene Klasse ein Datumsattribut: Binden Sie eine Klasse, oder geben Sie die Kennung des Attributs ein.</translation>
    </message>
    <message>
        <source>Attribute identifier</source>
        <translation>Kennung des Attributs</translation>
    </message>
    <message>
        <source>A fixed calendar date is not supported: use a date attribute of the content (for example its publish date) instead.</source>
        <translation>Ein festes Kalenderdatum wird nicht unterstützt: Nutzen Sie stattdessen ein Datumsattribut des Inhalts (etwa sein Veröffentlichungsdatum).</translation>
    </message>
    <message>
        <source>Amount</source>
        <translation>Anzahl</translation>
    </message>
    <message>
        <source>minutes</source>
        <translation>Minuten</translation>
    </message>
    <message>
        <source>hours</source>
        <translation>Stunden</translation>
    </message>
    <message>
        <source>days</source>
        <translation>Tage</translation>
    </message>
    <message>
        <source>Stored as %s.</source>
        <translation>Gespeichert als %s.</translation>
    </message>
    <message>
        <source>Fallback</source>
        <translation>Ersatz</translation>
    </message>
    <message>
        <source>Reminder before (duration)</source>
        <translation>Erinnerung vorher (Dauer)</translation>
    </message>
    <message>
        <source>Reminder to</source>
        <translation>Erinnerung an</translation>
    </message>
    <message>
        <source>Actions</source>
        <translation>Aktionen</translation>
    </message>
    <message>
        <source>+ Action</source>
        <translation>+ Aktion</translation>
    </message>
    <message>
        <source>Remove action</source>
        <translation>Aktion entfernen</translation>
    </message>
    <message>
        <source>Action as JSON</source>
        <translation>Aktion als JSON</translation>
    </message>
    <message>
        <source>Not set</source>
        <translation>Nicht gesetzt</translation>
    </message>
    <message>
        <source>Every matching hook</source>
        <translation>Jeder passende Webhook</translation>
    </message>
    <message>
        <source>Recipients</source>
        <translation>Empfänger</translation>
    </message>
    <message>
        <source>Webhook</source>
        <translation>Webhook</translation>
    </message>
    <message>
        <source>Prompt attribute</source>
        <translation>Prompt-Attribut</translation>
    </message>
    <message>
        <source>Prompt text</source>
        <translation>Prompt-Text</translation>
    </message>
    <message>
        <source>No bound class has a text attribute yet: bind a class first, or write the prompt text below.</source>
        <translation>Noch hat keine gebundene Klasse ein Textattribut: Binden Sie zuerst eine Klasse, oder schreiben Sie den Prompt-Text unten.</translation>
    </message>
    <message>
        <source>This stage has no person transition to link.</source>
        <translation>Diese Stufe hat keinen Personen-Übergang zum Verlinken.</translation>
    </message>
    <message>
        <source>Transitions</source>
        <translation>Übergänge</translation>
    </message>
    <message>
        <source>No bound class has an XML text attribute yet; without a choice the first one of the content class is used.</source>
        <translation>Noch hat keine gebundene Klasse ein XML-Textattribut; ohne Auswahl wird das erste der Inhaltsklasse verwendet.</translation>
    </message>
    <message>
        <source>Target attribute</source>
        <translation>Zielattribut</translation>
    </message>
    <message>
        <source>Alias</source>
        <translation>Alias</translation>
    </message>
    <message>
        <source>Languages</source>
        <translation>Sprachen</translation>
    </message>
    <message>
        <source>Mode</source>
        <translation>Modus</translation>
    </message>
    <message>
        <source>This field is not valid JSON.</source>
        <translation>Dieses Feld enthält kein gültiges JSON.</translation>
    </message>
    <message>
        <source>Validate</source>
        <translation>Prüfen</translation>
    </message>
    <message>
        <source>Save as v%d</source>
        <translation>Als v%d speichern</translation>
    </message>
    <message>
        <source>Publish</source>
        <translation>Veröffentlichen</translation>
    </message>
    <message>
        <source>Discard</source>
        <translation>Verwerfen</translation>
    </message>
    <message>
        <source>Discard all unsaved changes?</source>
        <translation>Alle nicht gespeicherten Änderungen verwerfen?</translation>
    </message>
    <message>
        <source>Keep editing</source>
        <translation>Weiter bearbeiten</translation>
    </message>
    <message>
        <source>No findings.</source>
        <translation>Keine Befunde.</translation>
    </message>
    <message>
        <source>Findings</source>
        <translation>Befunde</translation>
    </message>
    <message>
        <source>Findings: %d</source>
        <translation>Befunde: %d</translation>
    </message>
    <message>
        <source>Saved as v%d.</source>
        <translation>Als v%d gespeichert.</translation>
    </message>
    <message>
        <source>Published v%d.</source>
        <translation>v%d veröffentlicht.</translation>
    </message>
    <message>
        <source>+ Binding</source>
        <translation>+ Bindung</translation>
    </message>
    <message>
        <source>Subtree node ID</source>
        <translation>Knoten-ID des Teilbaums</translation>
    </message>
    <message>
        <source>Language</source>
        <translation>Sprache</translation>
    </message>
    <message>
        <source>Priority</source>
        <translation>Priorität</translation>
    </message>
    <message>
        <source>Enabled</source>
        <translation>Aktiv</translation>
    </message>
    <message>
        <source>Add binding</source>
        <translation>Bindung hinzufügen</translation>
    </message>
    <message>
        <source>Cancel</source>
        <translation>Abbrechen</translation>
    </message>
    <message>
        <source>Remove binding</source>
        <translation>Bindung entfernen</translation>
    </message>
    <message>
        <source>any class</source>
        <translation>beliebige Klasse</translation>
    </message>
    <message>
        <source>Workflow editor</source>
        <translation>Workflow-Editor</translation>
    </message>
    <message>
        <source>Start stage</source>
        <translation>Startstufe</translation>
    </message>
    <message>
        <source>Share comments with webhooks</source>
        <translation>Kommentare mit Webhooks teilen</translation>
    </message>
    <message>
        <source>Save the workflow first.</source>
        <translation>Speichern Sie zuerst den Workflow.</translation>
    </message>
    <message>
        <source>Choose reviewers</source>
        <translation>Prüfer auswählen</translation>
    </message>
    <message>
        <source>Edit this version</source>
        <translation>Diese Version bearbeiten</translation>
    </message>
    <message>
        <source>Reviewers (user ids, comma separated; at least %min)</source>
        <translation>Prüfer (Benutzer-IDs, durch Komma getrennt; mindestens %min)</translation>
    </message>
    <message>
        <source>Reviewers (tick at least %min)</source>
        <translation>Prüfer (mindestens %min ankreuzen)</translation>
    </message>
    <message>
        <source>Reviewers (tick at least %min, at most %max)</source>
        <translation>Prüfer (mindestens %min, höchstens %max ankreuzen)</translation>
    </message>
    <message>
        <source>Choose at least %s reviewers.</source>
        <translation>Wählen Sie mindestens %s Prüfer aus.</translation>
    </message>
    <message>
        <source>Choose at most %s reviewers.</source>
        <translation>Wählen Sie höchstens %s Prüfer aus.</translation>
    </message>
    <message>
        <source>Reviewers chosen.</source>
        <translation>Prüfer gespeichert.</translation>
    </message>
    <message>
        <source>Add comment</source>
        <translation>Kommentar hinzufügen</translation>
    </message>
    <message>
        <source>Workflow cancelled.</source>
        <translation>Workflow abgebrochen.</translation>
    </message>
    <message>
        <source>Cancel this workflow? The version becomes a draft again.</source>
        <translation>Diesen Workflow abbrechen? Die Version wird wieder ein Entwurf.</translation>
    </message>
    <message>
        <source>Cancel workflow</source>
        <translation>Workflow abbrechen</translation>
    </message>
    <message>
        <source>Keep running</source>
        <translation>Weiterlaufen lassen</translation>
    </message>
    <message>
        <source>Comment added.</source>
        <translation>Kommentar hinzugefügt.</translation>
    </message>
    <message>
        <source>The comment is empty.</source>
        <translation>Der Kommentar ist leer.</translation>
    </message>
    <message>
        <source>Draft</source>
        <translation>Entwurf</translation>
    </message>
    <message>
        <source>Waiting</source>
        <translation>Wartend</translation>
    </message>
    <message>
        <source>Published</source>
        <translation>Veröffentlicht</translation>
    </message>
    <message>
        <source>Closed</source>
        <translation>Geschlossen</translation>
    </message>
    <message>
        <source>none</source>
        <translation>kein</translation>
    </message>
    <message>
        <source>optional</source>
        <translation>optional</translation>
    </message>
    <message>
        <source>required</source>
        <translation>erforderlich</translation>
    </message>
    <message>
        <source>now</source>
        <translation>sofort</translation>
    </message>
    <message>
        <source>no fallback</source>
        <translation>keiner</translation>
    </message>
    <message>
        <source>done</source>
        <translation>erledigt</translation>
    </message>
    <message>
        <source>failed</source>
        <translation>fehlgeschlagen</translation>
    </message>
    <message>
        <source>Author</source>
        <translation>Autor</translation>
    </message>
    <message>
        <source>Owner</source>
        <translation>Eigentümer</translation>
    </message>
    <message>
        <source>Assignees</source>
        <translation>Zuständige</translation>
    </message>
    <message>
        <source>Fired by</source>
        <translation>Ausgelöst durch</translation>
    </message>
    <message>
        <source>The stage needs a job action first.</source>
        <translation>Die Stufe braucht zuerst eine Job-Aktion.</translation>
    </message>
    <message>
        <source>Zoom in</source>
        <translation>Vergrößern</translation>
    </message>
    <message>
        <source>Zoom out</source>
        <translation>Verkleinern</translation>
    </message>
    <message>
        <source>Fit to window</source>
        <translation>An Fenster anpassen</translation>
    </message>
    <message>
        <source>Undo</source>
        <translation>Rückgängig</translation>
    </message>
    <message>
        <source>Redo</source>
        <translation>Wiederholen</translation>
    </message>
    <message>
        <source>Overview of the workflow</source>
        <translation>Übersicht des Workflows</translation>
    </message>
    <message>
        <source>Remove stage</source>
        <translation>Stufe entfernen</translation>
    </message>
    <message>
        <source>Delete selected</source>
        <translation>Auswahl löschen</translation>
    </message>
    <message>
        <source>Ended workflows (%count)</source>
        <translation>Beendete Workflows (%count)</translation>
    </message>
    <message>
        <source>Finished</source>
        <translation>Beendet</translation>
    </message>
    <message>
        <source>Cancelled</source>
        <translation>Abgebrochen</translation>
    </message>
    <message>
        <source>Content class</source>
        <translation>Inhaltsklasse</translation>
    </message>
    <message>
        <source>Section</source>
        <translation>Bereich</translation>
    </message>
    <message>
        <source>Any</source>
        <translation>Beliebig</translation>
    </message>
    <message>
        <source>Filter</source>
        <translation>Filtern</translation>
    </message>
    <message>
        <source>Leads to</source>
        <translation>Führt zu</translation>
    </message>
    <message>
        <source>Not connected</source>
        <translation>Nicht verbunden</translation>
    </message>
    <message>
        <source>Delete the stage "%s" and its transitions?</source>
        <translation>Die Stufe „%s“ mit ihren Übergängen löschen?</translation>
    </message>
    <message>
        <source>Delete stage</source>
        <translation>Stufe löschen</translation>
    </message>
    <message>
        <source>Leave without saving? Unsaved changes are lost.</source>
        <translation>Ohne Speichern verlassen? Nicht gespeicherte Änderungen gehen verloren.</translation>
    </message>
    <message>
        <source>Leave</source>
        <translation>Verlassen</translation>
    </message>
    <message>
        <source>Unsaved changes are lost.</source>
        <translation>Nicht gespeicherte Änderungen gehen verloren.</translation>
    </message>
    <message>
        <source>Blue</source>
        <translation>Blau</translation>
    </message>
    <message>
        <source>Green</source>
        <translation>Grün</translation>
    </message>
    <message>
        <source>Amber</source>
        <translation>Ocker</translation>
    </message>
    <message>
        <source>Red</source>
        <translation>Rot</translation>
    </message>
    <message>
        <source>Purple</source>
        <translation>Violett</translation>
    </message>
    <message>
        <source>Grey</source>
        <translation>Grau</translation>
    </message>
    <message>
        <source>The server answered with HTTP %s.</source>
        <translation>Der Server antwortete mit HTTP %s.</translation>
    </message>
    <message>
        <source>The server answer could not be read.</source>
        <translation>Die Antwort des Servers konnte nicht gelesen werden.</translation>
    </message>
    <message>
        <source>The server could not be reached.</source>
        <translation>Der Server war nicht erreichbar.</translation>
    </message>
    <message>
        <source>recorded, not executed</source>
        <translation>aufgezeichnet, nicht ausgeführt</translation>
    </message>
    <message>
        <source>delivered to tester</source>
        <translation>an die testende Person zugestellt</translation>
    </message>
    <message>
        <source>preview, not sent</source>
        <translation>Vorschau, nicht gesendet</translation>
    </message>
    <message>
        <source>the transition is not in the workflow.</source>
        <translation>der Übergang ist nicht im Workflow.</translation>
    </message>
    <message>
        <source>the stage is not in the workflow.</source>
        <translation>die Stufe ist nicht im Workflow.</translation>
    </message>
    <message>
        <source>v%s</source>
        <translation>v%s</translation>
    </message>
    <message>
        <source>Reload</source>
        <translation>Neu laden</translation>
    </message>
    <message>
        <source>Not a user ID: %s. Enter user IDs separated by commas.</source>
        <translation>Keine Benutzer-ID: %s. Geben Sie Benutzer-IDs durch Kommas getrennt ein.</translation>
    </message>
    <message>
        <source>Not sent: outward delivery is switched off.</source>
        <translation>Nicht gesendet: ausgehende Zustellung ist ausgeschaltet.</translation>
    </message>
    <message>
        <source>Not sent: suppressed (%reason).</source>
        <translation>Nicht gesendet: unterdrückt (%reason).</translation>
    </message>
    <message>
        <source>Gates</source>
        <translation>Tore</translation>
    </message>
    <message>
        <source>Publishing</source>
        <translation>Veröffentlichen</translation>
    </message>
    <message>
        <source>Deleting</source>
        <translation>Löschen</translation>
    </message>
    <message>
        <source>Moving</source>
        <translation>Verschieben</translation>
    </message>
    <message>
        <source>Hiding</source>
        <translation>Verbergen</translation>
    </message>
    <message>
        <source>Removing a location</source>
        <translation>Ort entfernen</translation>
    </message>
    <message>
        <source>Registering an account</source>
        <translation>Konto registrieren</translation>
    </message>
    <message>
        <source>A published stage enables the account, a closed stage keeps it disabled.</source>
        <translation>Eine veröffentlichte Stufe schaltet das Konto frei, eine abgeschlossene Stufe lässt es gesperrt.</translation>
    </message>
    <message>
        <source>For an operation other than publishing, a published stage approves it and a closed stage refuses it.</source>
        <translation>Bei einer anderen Operation als dem Veröffentlichen gibt eine veröffentlichte Stufe sie frei und eine abgeschlossene Stufe verweigert sie.</translation>
    </message>
    <message>
        <source>gates: %s</source>
        <translation>Tore: %s</translation>
    </message>
    <message>
        <source>Starts</source>
        <translation>Start</translation>
    </message>
    <message>
        <source>When published</source>
        <translation>Bei Veröffentlichung</translation>
    </message>
    <message>
        <source>When the object gets a state</source>
        <translation>Wenn das Objekt einen Status erhält</translation>
    </message>
    <message>
        <source>Choose the state group and the state the rule starts at.</source>
        <translation>Wählen Sie die Statusgruppe und den Status, bei dem die Regel startet.</translation>
    </message>
    <message>
        <source>starts at state %s</source>
        <translation>startet bei Status %s</translation>
    </message>
    <message>
        <source>Condition</source>
        <translation>Bedingung</translation>
    </message>
    <message>
        <source>External callback</source>
        <translation>Externer Rückruf</translation>
    </message>
    <message>
        <source>All translations finished</source>
        <translation>Alle Übersetzungen abgeschlossen</translation>
    </message>
    <message>
        <source>Expires after</source>
        <translation>Läuft ab nach</translation>
    </message>
    <message>
        <source>Create a webhook first.</source>
        <translation>Legen Sie zuerst einen Webhook an.</translation>
    </message>
    <message>
        <source>No related object of class %class</source>
        <translation>Kein verknüpftes Objekt der Klasse %class</translation>
    </message>
    <message>
        <source>No related object</source>
        <translation>Kein verknüpftes Objekt</translation>
    </message>
    <message>
        <source>%attribute: empty</source>
        <translation>%attribute: leer</translation>
    </message>
    <message>
        <source>%attribute: alternative text missing</source>
        <translation>%attribute: Alternativtext fehlt</translation>
    </message>
    <message>
        <source>%attribute: no related object</source>
        <translation>%attribute: kein verknüpftes Objekt</translation>
    </message>
    <message>
        <source>Conditions</source>
        <translation>Bedingungen</translation>
    </message>
    <message>
        <source>Add test</source>
        <translation>Prüfung hinzufügen</translation>
    </message>
    <message>
        <source>Remove test</source>
        <translation>Prüfung entfernen</translation>
    </message>
    <message>
        <source>Attribute</source>
        <translation>Attribut</translation>
    </message>
    <message>
        <source>Related class</source>
        <translation>Klasse des verknüpften Objekts</translation>
    </message>
    <message>
        <source>Any class</source>
        <translation>Beliebige Klasse</translation>
    </message>
    <message>
        <source>Attribute is filled</source>
        <translation>Attribut ist ausgefüllt</translation>
    </message>
    <message>
        <source>Image has alternative text</source>
        <translation>Bild hat Alternativtext</translation>
    </message>
    <message>
        <source>Attribute has a related object</source>
        <translation>Attribut hat ein verknüpftes Objekt</translation>
    </message>
    <message>
        <source>Object has a related object</source>
        <translation>Objekt hat ein verknüpftes Objekt</translation>
    </message>
    <message>
        <source>The attributes come from the bound classes: bind a class to this workflow first.</source>
        <translation>Die Attribute stammen aus den gebundenen Klassen: Binden Sie zuerst eine Klasse an diesen Workflow.</translation>
    </message>
    <message>
        <source>No attribute of the bound classes fits this test.</source>
        <translation>Kein Attribut der gebundenen Klassen passt zu dieser Prüfung.</translation>
    </message>
    <message>
        <source>all translations finished</source>
        <translation>alle Übersetzungen fertig</translation>
    </message>
    <message>
        <source>Translations:</source>
        <translation>Übersetzungen:</translation>
    </message>
    <message>
        <source>finished</source>
        <translation>fertig</translation>
    </message>
    <message>
        <source>in progress in "%stage"</source>
        <translation>in Bearbeitung in „%stage“</translation>
    </message>
    <message>
        <source>not started</source>
        <translation>nicht begonnen</translation>
    </message>
    <message>
        <source>Part of the translation round of version %version in "%stage".</source>
        <translation>Teil der Übersetzungsrunde von Version %version in „%stage“.</translation>
    </message>
</context>
<context>
    <name>extension/expworkflow/error</name>
    <message>
        <source>The node was not found.</source>
        <translation>Der Knoten wurde nicht gefunden.</translation>
    </message>
    <message>
        <source>The path is not a list of transitions.</source>
        <translation>Der Pfad ist keine Liste von Übergängen.</translation>
    </message>
    <message>
        <source>The request failed.</source>
        <translation>Die Anfrage ist fehlgeschlagen.</translation>
    </message>
    <message>
        <source>The content was not found.</source>
        <translation>Der Inhalt wurde nicht gefunden.</translation>
    </message>
    <message>
        <source>You may not start a workflow here.</source>
        <translation>Sie dürfen hier keinen Workflow starten.</translation>
    </message>
    <message>
        <source>The definition is not a JSON object.</source>
        <translation>Die Definition ist kein JSON-Objekt.</translation>
    </message>
    <message>
        <source>That version does not exist or is not a draft.</source>
        <translation>Diese Version existiert nicht oder ist kein Entwurf.</translation>
    </message>
    <message>
        <source>The workflow does not exist.</source>
        <translation>Der Workflow existiert nicht.</translation>
    </message>
    <message>
        <source>A workflow with the new identifier already exists.</source>
        <translation>Ein Workflow mit der neuen Kennung existiert bereits.</translation>
    </message>
    <message>
        <source>The workflow has no published version.</source>
        <translation>Der Workflow hat keine veröffentlichte Version.</translation>
    </message>
    <message>
        <source>The version could not be archived.</source>
        <translation>Die Version konnte nicht archiviert werden.</translation>
    </message>
    <message>
        <source>Only a draft that no instance uses, and that is not the last version, can be deleted.</source>
        <translation>Nur ein Entwurf, den keine Instanz verwendet und der nicht die letzte Version ist, kann gelöscht werden.</translation>
    </message>
    <message>
        <source>That version does not exist.</source>
        <translation>Diese Version existiert nicht.</translation>
    </message>
    <message>
        <source>Some instances could not be moved.</source>
        <translation>Einige Instanzen konnten nicht verschoben werden.</translation>
    </message>
    <message>
        <source>The binding names no workflow.</source>
        <translation>Die Bindung nennt keinen Workflow.</translation>
    </message>
    <message>
        <source>The start state is not valid.</source>
        <translation>Der Startzustand ist nicht gültig.</translation>
    </message>
    <message>
        <source>The binding does not exist.</source>
        <translation>Die Bindung existiert nicht.</translation>
    </message>
    <message>
        <source>You may not fire this transition.</source>
        <translation>Sie dürfen diesen Übergang nicht auslösen.</translation>
    </message>
    <message>
        <source>You may not cancel this workflow.</source>
        <translation>Sie dürfen diesen Workflow nicht abbrechen.</translation>
    </message>
    <message>
        <source>This transition needs a comment.</source>
        <translation>Dieser Übergang erfordert einen Kommentar.</translation>
    </message>
    <message>
        <source>The workflow has moved on; reload the tab.</source>
        <translation>Der Workflow ist weitergelaufen; laden Sie den Reiter neu.</translation>
    </message>
    <message>
        <source>Choose more reviewers.</source>
        <translation>Wählen Sie mehr Prüfer aus.</translation>
    </message>
    <message>
        <source>The notification queue is not available; nothing was recorded.</source>
        <translation>Die Benachrichtigungswarteschlange ist nicht verfügbar; es wurde nichts gespeichert.</translation>
    </message>
    <message>
        <source>Choose fewer reviewers.</source>
        <translation>Wählen Sie weniger Prüfer aus.</translation>
    </message>
    <message>
        <source>Only members of the reviewer groups may be chosen.</source>
        <translation>Es dürfen nur Mitglieder der Prüfergruppen gewählt werden.</translation>
    </message>
    <message>
        <source>No workflow is bound to this content.</source>
        <translation>An diesen Inhalt ist kein Workflow gebunden.</translation>
    </message>
    <message>
        <source>A workflow is already running for this version.</source>
        <translation>Für diese Version läuft bereits ein Workflow.</translation>
    </message>
    <message>
        <source>The transition could not be fired.</source>
        <translation>Der Übergang konnte nicht ausgelöst werden.</translation>
    </message>
    <message>
        <source>The workflow instance was not found.</source>
        <translation>Die Workflow-Instanz wurde nicht gefunden.</translation>
    </message>
    <message>
        <source>The workflow designer only accepts POST requests.</source>
        <translation>Der Workflow-Designer nimmt nur POST-Anfragen an.</translation>
    </message>
    <message>
        <source>You do not have access to the workflow designer.</source>
        <translation>Sie haben keinen Zugriff auf den Workflow-Designer.</translation>
    </message>
    <message>
        <source>You do not have access to this workflow action.</source>
        <translation>Sie haben keinen Zugriff auf diese Workflow-Aktion.</translation>
    </message>
    <message>
        <source>You may not choose reviewers here.</source>
        <translation>Sie dürfen hier keine Prüfer auswählen.</translation>
    </message>
    <message>
        <source>The comment is empty.</source>
        <translation>Der Kommentar ist leer.</translation>
    </message>
    <message>
        <source>You may not comment here.</source>
        <translation>Sie dürfen hier nicht kommentieren.</translation>
    </message>
    <message>
        <source>You have already voted for this transition.</source>
        <translation>Sie haben für diesen Übergang bereits gestimmt.</translation>
    </message>
    <message>
        <source>This link has already been used.</source>
        <translation>Dieser Link wurde bereits verwendet.</translation>
    </message>
</context>
<context>
    <name>expworkflow/policy</name>
    <message>
        <source>transition</source>
        <translation>Workflow-Übergang auslösen</translation>
    </message>
    <message>
        <source>start</source>
        <translation>Workflow starten</translation>
    </message>
    <message>
        <source>Workflow</source>
        <translation>Workflow</translation>
    </message>
    <message>
        <source>Transition</source>
        <translation>Übergang</translation>
    </message>
</context>
<context>
    <name>extension/expworkflow/notification</name>
    <message>
        <source>Task waiting for you</source>
        <translation>Aufgabe wartet auf Sie</translation>
    </message>
    <message>
        <source>A workflow task waits for you on "%name".</source>
        <translation>Eine Workflow-Aufgabe wartet auf Sie bei „%name“.</translation>
    </message>
    <message>
        <source>A workflow task waits for you.</source>
        <translation>Eine Workflow-Aufgabe wartet auf Sie.</translation>
    </message>
    <message>
        <source>A workflow task waits for %count people (instance %instance): %link</source>
        <translation>Eine Workflow-Aufgabe wartet auf %count Personen (Instanz %instance): %link</translation>
    </message>
    <message>
        <source>Registration waiting for approval</source>
        <translation>Registrierung wartet auf Freigabe</translation>
    </message>
    <message>
        <source>A registration waits for your approval.</source>
        <translation>Eine Registrierung wartet auf Ihre Freigabe.</translation>
    </message>
    <message>
        <source>A registration waits for approval by %count people (instance %instance): %link</source>
        <translation>Eine Registrierung wartet auf Freigabe durch %count Personen (Instanz %instance): %link</translation>
    </message>
    <message>
        <source>Sent into review</source>
        <translation>Zur Prüfung eingereicht</translation>
    </message>
    <message>
        <source>In review: %title</source>
        <translation>In Prüfung: %title</translation>
    </message>
    <message>
        <source>Workflow timer expired</source>
        <translation>Workflow-Timer abgelaufen</translation>
    </message>
    <message>
        <source>A workflow timer expired on "%name".</source>
        <translation>Ein Workflow-Timer ist abgelaufen bei „%name“.</translation>
    </message>
    <message>
        <source>A workflow timer expired.</source>
        <translation>Ein Workflow-Timer ist abgelaufen.</translation>
    </message>
    <message>
        <source>A workflow timer expired for %count people (instance %instance): %link</source>
        <translation>Ein Workflow-Timer ist abgelaufen für %count Personen (Instanz %instance): %link</translation>
    </message>
    <message>
        <source>Request refused</source>
        <translation>Anfrage abgelehnt</translation>
    </message>
    <message>
        <source>Your request "%operation" for "%name" was refused.</source>
        <translation>Ihre Anfrage „%operation“ für „%name“ wurde abgelehnt.</translation>
    </message>
    <message>
        <source>Your request "%operation" was refused.</source>
        <translation>Ihre Anfrage „%operation“ wurde abgelehnt.</translation>
    </message>
    <message>
        <source>A request was refused (process %process, %count objects): %link</source>
        <translation>Eine Anfrage wurde abgelehnt (Vorgang %process, %count Objekte): %link</translation>
    </message>
</context>
<context>
    <name>extension/expworkflow/action</name>
    <message>
        <source>Notify</source>
        <translation>Benachrichtigen</translation>
    </message>
    <message>
        <source>Hide</source>
        <translation>Verstecken</translation>
    </message>
    <message>
        <source>Unhide</source>
        <translation>Aufdecken</translation>
    </message>
    <message>
        <source>Webhook</source>
        <translation>Webhook</translation>
    </message>
    <message>
        <source>AI draft</source>
        <translation>KI-Entwurf</translation>
    </message>
    <message>
        <source>Translation check</source>
        <translation>Übersetzungsprüfung</translation>
    </message>
    <message>
        <source>Approval mail</source>
        <translation>Freigabe-Mail</translation>
    </message>
    <message>
        <source>Send a newsletter</source>
        <translation>Newsletter versenden</translation>
    </message>
</context>
</TS>
