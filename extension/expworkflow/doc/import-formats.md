# Source formats of the importers

What each importer reads, as recorded from the source's repository (design D12). The fixtures under
`tests/phpunit/fixtures/import/<source>/` follow these formats and are the contract the importer tests hold. Only the
settings and table layout is recorded here (no source code is copied). Read on 2026-11-20 from the default branch.

## ezapprove2

- Repository: https://github.com/se7enxweb/ezapprove2, commit `2c9d505eecd0d6b76fe94bff0feebc7adf463c39`.
- Event type `ezapprove2` (registered as `event_ezapprove2`, the value in `ezworkflow_event.workflow_type_string`); settings per event in table `ezx_approve2_event`, key `workflowevent_id` + `workflowevent_version`:
  `selected_sections` (comma-separated section ids; `-1` means all sections), `approve_users` and `approve_groups` (comma-separated object ids),
  `selected_usergroups` (user groups that skip approval), `approve_type` (0 predefined approvers, 1 the author selects),
  `allow_add_approver` (0/1), `num_approve_users` (minimum count, `-1` any; the SQL default is `0`, the class default `-1`), `require_all_approve` (0 one, 1 all, 2 the
  required number of `num_approve_users`).
- Runtime tables `ezx_approve_status`, `ezx_approve_status_user_link` and `ezx_chosen_approver` hold running approvals;
  the importer does not read them.
- `settings/ezapprove2.ini` `[ApproveSettings]`: `UserClassIdentifierList[]`, `UserGroupClassIdentifierList[]`,
  `DefaultBrowseStart[<class>]`, `webdavEditors[]`, and the deprecated `ObjectLockOnEdit` and `NodeCreationOnDraft`.
  None has an equivalent in a definition; the importer reports those that are set.
- The reviewers' right to edit a pending object is in the extension's README ("Approvers can edit the pending
  objects") but no setting of the event stores it; the importer maps it for every imported event.

## OWEditorial

- Repository: https://github.com/se7enxweb/OWEditorial, commit `0697084e91ed6057d3bca6bfc62b4060c2e3d69b`.
- No SQL table; the workflow is object states plus `settings/oweditorial.ini`:
  - `[Workflows] Workflows[]=<objectstate_group_identifier>`, one entry per workflow.
  - `[<objectstate_group_identifier>] FirstState=<state>` and `<from>[<to>]=<action title>` per transition.
  - A state `none` must exist in the group (new objects start there).
  - `[notifications_<new_state>] Alert=<text>` and `Notifications[]=<type>;<value>;<class>;<template>` with type
    `attribute`, `group`, `user` or `owner`.
  - `[dashboard_<group>] IgnoreState[]`, `Classes[]`.
- Event types `oweditorialinit` and `oweditorialnotification` run after publish through a multiplexer.

## xrowworkflow

- Repository: https://github.com/se7enxweb/xrowworkflow, commit `a69e1a27a52cd51316a6565a1756ee535f4a9051`.
- Table `xrowworkflow`: `contentobject_id` (key), `start` and `end` (unix timestamps), `action` (`varchar(255)`, a serialized
  array `['ID']['move'][]` / `['ID']['delete'][]` of `<x>_<id>` entries; the id after the underscore is read, whether
  it is an object or node id is ambiguous in the source), `type` (int).
- State group `workflow_date` with states `online`, `offline` and `queue` (README).
- `settings/xrowworkflow.ini` `[Settings]`: `ReceiverArray[]`, `DoNotValidateStartDate`, `OverwritePublishedOnDemand`,
  `ExcludeClassForReplaceObjectPublishedWithWorkflowValue[]`, `ReplaceObjectPublishedWithField[<class>]`,
  `ReplaceObjectUnpublishedWithField[<class>]`, and `[ReplaceObjectUnpublished_<name>] DataTypeString`.

## hideuntildate

- Repository: https://github.com/se7enxweb/hideuntildate, commit `52512da1df31edf2f630b01cd7e1eff97c2dd409`.
- Event type `hideuntildate` (registered as `event_hideuntildate`); assigned to the trigger `content/publish` after; per event `data_int1` = modify publish date (0/1). The class/attribute pairs are
  rows of the kernel's own table `ezwaituntildatevalue` (`workflow_event_id`, `workflow_event_version`,
  `contentclass_id`, `contentclass_attribute_id`), the same layout as the kernel wait-until-date event. The attribute must
  be `ezdate` or `ezdatetime`; its value is the reveal date. The event hides the node until then and runs from the
  workflow cron job.
- No INI settings beyond `[EventSettings]` registration.
