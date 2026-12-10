## ADDED Requirements

### Requirement: A stage says who may edit
A stage SHALL be able to name who may edit the content while a running instance sits in it: `anyone`, `author`,
`assignees` or `nobody`. A stage without the setting SHALL behave as `anyone`. The rule SHALL only narrow what the
user's roles allow; a user whom the roles do not allow SHALL NOT gain edit rights from it.

#### Scenario: Nobody edits in legal check
- **WHEN** an instance sits in stage "Legal check" with `edit: nobody` and an editor with a role that allows editing opens the content for editing
- **THEN** editing is refused, and the stage is named as the reason

#### Scenario: Only assignees edit in review
- **WHEN** an instance sits in stage "In review" with `edit: assignees`, the stage's assignees are the group Editors-in-chief
- **THEN** a member of Editors-in-chief with edit rights may edit, and an author who is not a member may not

#### Scenario: Roles still count
- **WHEN** the stage is `edit: assignees` and an assignee's roles do not allow editing the content
- **THEN** that assignee may not edit it

#### Scenario: Default unchanged
- **WHEN** a stage has no `edit` setting
- **THEN** editing behaves exactly as without the workflow

### Requirement: The rule holds on the server
The rule SHALL be applied wherever the system decides whether a user may edit content: opening the editor, creating a
draft of published content, and edit checks made by other interfaces. When a version is published, the rule SHALL be
checked again for the publishing user; a publish the stage excludes SHALL be refused, the version SHALL stay a draft
and the instance's history SHALL note the refusal. Content without a running instance SHALL be unaffected.

#### Scenario: Direct address
- **WHEN** a user excluded by the stage opens the edit address of the content directly
- **THEN** the same refusal as for a user without edit rights is shown

#### Scenario: Publish of an old draft
- **WHEN** a user has a draft from before the instance started, the instance is in a stage with `edit: nobody` and the user publishes the draft
- **THEN** the publish is refused, the draft remains, and the history notes the refusal

#### Scenario: No instance
- **WHEN** content has no running instance
- **THEN** no stage rule applies to it

### Requirement: Reviewer edits are unaffected
A stage with `edit: anyone` or `assignees` SHALL NOT prevent the reviewer edit that the transition option
"reviewers may edit" offers to assignees. A stage with `edit: author` or `nobody` would refuse the draft copy the
reviewer opens, so the validator SHALL report `edit_conflicts_reviewer_edit` on a transition that leaves such a stage
and has `reviewers_may_edit`. Without that option, an assignee of a stage with `edit: assignees` SHALL be
able to edit only where the kernel allows editing of that version at all.

#### Scenario: Reviewer corrects through the copy
- **WHEN** the stage is `edit: assignees` and its leaving transition allows reviewer edits
- **THEN** an assignee can use "Edit as reviewer" as before

#### Scenario: Conflict with reviewer edits
- **WHEN** a stage has `edit: author` or `edit: nobody` and a transition leaving it has `reviewers_may_edit`
- **THEN** the validator reports `edit_conflicts_reviewer_edit` on that transition

### Requirement: Policy limitation "Workflow stage"
The role editor SHALL offer a limitation "Workflow stage" on the policies to edit and to publish content. Its values
SHALL be the stages of the published workflow definitions. A policy with the limitation SHALL apply only to content
that has a running instance in one of the chosen stages; it SHALL be combinable with the other limitations of the
policy. Fetches that list content a user may edit SHALL apply the same condition.

#### Scenario: Cross-workflow role
- **WHEN** a role may edit with the limitation "Workflow stage" set to "Draft" of two different workflows
- **THEN** users of the role may edit content in the draft stage of either workflow and not content in other stages

#### Scenario: Content without an instance
- **WHEN** a policy carries the limitation and content has no running instance
- **THEN** that policy does not allow editing the content (another policy may)

#### Scenario: Stage removed
- **WHEN** a stage named in a role's limitation no longer exists in the published definition
- **THEN** the limitation matches nothing and allows nothing

### Requirement: The Workflow tab shows who may edit
The content's Workflow tab SHALL say, next to the current stage, who may edit now when the stage restricts editing.

#### Scenario: Tab text
- **WHEN** the instance sits in a stage with `edit: nobody`
- **THEN** the tab shows that editing is locked in this stage
