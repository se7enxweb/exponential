<?php
/**
 * The audit taxonomy registry (doc/eng-us/bc/6.0/audit.md, "Taxonomy", "Naming rules", "The event catalogue").
 *
 * A name is 3 to 6 ranks of [a-z][a-z0-9_]*, joined by dots, in one of five domains (content, access, system,
 * commerce, data). The kernel's catalogue is built in (each name with its severity, its default and its channel);
 * extensions add branches through [AuditEventSettings] Branches[<ext>]=<class implementing expAuditTaxonomyBranch>.
 *
 * decide( $name ) answers, from the settings, whether a name is recorded, in which channel, with which severity,
 * and whether it is written at once (ImmediateEvents[]). Patterns are "content.*", "content.node.remove.*" or a
 * whole name; "*" stands for one or more whole ranks at the end and the pattern also matches the name itself
 * without them. The most specific pattern (most literal ranks) wins; on a tie the later line wins, and Disabled[]
 * counts as later than Enabled[]. The answers are compiled once per settings state (expAuditConfig's hash) and kept
 * for the life of the process, so a name that is off costs one array lookup.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expAuditTaxonomy
{
    const NAME_PATTERN = '/^(content|access|system|commerce|data)(\.[a-z][a-z0-9_]*){2,5}$/';

    /** @var string[] RFC 5424 severities, most severe first (index = the numeric severity) */
    public static $severities = array( 'emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug' );

    /** @var array name => decision, for the settings state in $compiledFor */
    protected static $compiled = array();

    /** @var string|null */
    protected static $compiledFor = null;

    /** @var array|null name => definition, catalogue plus branches, for $registryFor */
    protected static $registry = null;

    /** @var string|null */
    protected static $registryFor = null;

    /** @var array Branch problems found while building the registry: branch => why */
    protected static $problems = array();

    /**
     * The kernel's catalogue: name => severity, default (on | off | always | sampled), channel ('' = the channel
     * of the file it describes). 143 names, generated from the catalogue tables of doc/eng-us/bc/6.0/audit.md.
     *
     * @var array
     */
    protected static $catalogue = array(
        'content.object.create' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'content' ),
        'content.object.publish' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'content' ),
        'content.object.translate' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'content' ),
        'content.object.translation.remove' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content' ),
        'content.version.remove' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content' ),
        'content.previewlink.create' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content', 'label' => 'Preview link made' ),
        'content.previewlink.revoke' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content', 'label' => 'Preview link revoked' ),
        'content.previewlink.open' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content', 'label' => 'Preview link opened' ),
        'content.node.move' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.node.copy' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'content' ),
        'content.node.add' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'content', 'label' => 'Location add' ),
        'content.node.remove' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content', 'label' => 'Location remove' ),
        'content.node.remove.trash' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content' ),
        'content.object.remove' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content' ),
        'content.object.purge' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content' ),
        'content.object.restore' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.trash.empty' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content' ),
        'content.file.alias.regenerate' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content', 'label' => 'Image aliases regenerate' ),
        'content.file.restore' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content', 'label' => 'Missing file restore' ),
        'content.file.replace' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content', 'label' => 'Missing file replace' ),
        'content.file.reference.remove' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content', 'label' => 'Missing file reference remove' ),
        'content.file.review.mark' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content', 'label' => 'Missing file review mark' ),
        'content.node.hide' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.node.reveal' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        // the mutations of the GraphQL API (doc/eng-us/features/6.0/graphql.md, "Mutations")
        'content.graphql.mutation' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content', 'label' => 'GraphQL mutation' ),
        'content.graphql.mutation.failed' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content', 'label' => 'GraphQL mutation refused or failed' ),
        'content.node.swap' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.node.section' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.object.state' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.object.hold.refused' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content', 'label' => 'Publication of a held object refused' ),
        'content.object.hold.auto' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content', 'label' => 'New content held for review automatically' ),
        'content.object.hold.place' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content', 'label' => 'Review hold placed' ),
        'content.object.hold.release' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content', 'label' => 'Review hold released' ),
        'content.object.lock.break' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content', 'label' => 'Edit lock of another user broken' ),
        'content.moderation.action' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content', 'label' => 'Moderation action on a selection' ),
        'content.node.main' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'content', 'label' => 'Main location change' ),
        'content.node.sort' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'content' ),
        'content.node.priority' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'content' ),
        'content.object.always_available' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'content' ),
        'content.object.initial_language' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'content' ),
        'content.urlalias.change' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'content' ),
        'content.urlalias.import' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content', 'label' => 'URL map imported' ),
        'content.urlalias.import_undo' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content', 'label' => 'URL map import undone' ),
        'content.class.create' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.class.change' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.class.remove' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content' ),
        'content.class.copy' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'content' ),
        'content.section.change' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.section.remove' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content' ),
        'content.state.change' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.state.remove' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content' ),
        'content.job.create' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.job.start' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.job.finish' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.job.fail' => array( 'severity' => 'warning', 'default' => 'on', 'channel' => 'content' ),
        'content.job.cancel' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.job.resume' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.node.view' => array( 'severity' => 'info', 'default' => 'sampled', 'channel' => 'read' ),
        'content.search.query' => array( 'severity' => 'info', 'default' => 'sampled', 'channel' => 'read' ),
        'content.object.download' => array( 'severity' => 'info', 'default' => 'sampled', 'channel' => 'read' ),
        'content.finder.search' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'content' ),
        'content.finder.action' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content' ),
        'content.file.orphan.quarantine' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content' ),
        'content.file.orphan.restore' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content' ),
        'content.file.orphan.delete' => array( 'severity' => 'warning', 'default' => 'on', 'channel' => 'content' ),
        'content.file.orphan.refused' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content' ),
        'content.file.permissions.fix' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'content' ),
        'access.session.login' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'access' ),
        'access.session.login.failed' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.session.logout' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'access' ),
        'access.session.regenerate' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'access' ),
        'access.session.expire' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'access' ),
        'access.session.reauth' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'access' ),
        'access.session.reauth.failed' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.session.revoke' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.session.new_device' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Sign-in from a new device' ),
        'access.session.new_location' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Sign-in from a new location' ),
        'access.user.activity.confirm' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'access', 'label' => 'Security event confirmed by the account owner' ),
        'access.user.two_factor.enroll' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Two-step sign-in turned on' ),
        'access.user.two_factor.remove' => array( 'severity' => 'warning', 'default' => 'on', 'channel' => 'access', 'label' => 'Two-step sign-in turned off' ),
        'access.user.two_factor.recovery_used' => array( 'severity' => 'warning', 'default' => 'on', 'channel' => 'access', 'label' => 'Recovery code used' ),
        'access.user.two_factor.recovery_issued' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'New recovery codes' ),
        'access.user.two_factor.verify.failed' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Wrong two-step code' ),
        'access.user.lock' => array( 'severity' => 'warning', 'default' => 'on', 'channel' => 'access' ),
        'access.user.unlock' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.permission.refused' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.uiswitch.change' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'access', 'label' => 'Interface switch change' ),
        'access.token.refused' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.view.sensitive' => array( 'severity' => 'info', 'default' => 'always', 'channel' => 'access' ),
        'access.user.create' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.user.activate' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.user.enable' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.user.disable' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.user.remove' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.user.deletion.request' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Account deletion requested by its user' ),
        'access.user.deletion.cancel' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Account deletion request cancelled' ),
        'access.user.change' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'User account change' ),
        'access.user.move' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'User group change' ),
        'access.user.approval.request' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'User account approval requested' ),
        'access.user.approval.approve' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'User account approved' ),
        'access.user.approval.deny' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'User account denied' ),
        'access.user.approval.refused' => array( 'severity' => 'warning', 'default' => 'on', 'channel' => 'access', 'label' => 'Placement without approval refused' ),
        'access.registration.approve' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Registration approve' ),
        'access.registration.reject' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Registration reject' ),
        'access.registration.refused' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Registration link refused' ),
        'access.user.deactivate_move' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.user.reactivate_move' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.user.deactivated_group.create' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.user.email.change' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.user.login.change' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.user.password.change' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.user.password.change.failed' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.user.password.change_required.set' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Password change at next sign-in set' ),
        'access.user.password.change_required.clear' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Password change at next sign-in cleared' ),
        'access.user.password.change_required.redirect' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'access', 'label' => 'Sent to the password change' ),
        'access.user.second_factor.refused' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Sign-in without the second step refused' ),
        'access.user.app_password.create' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'App password made' ),
        'access.user.app_password.revoke' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'App password revoked' ),
        'access.user.app_password.use' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'access', 'label' => 'App password used' ),
        'access.user.password.reset.request' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.user.password.reset' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.user.password.reset.failed' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.role.create' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.role.change' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.role.remove' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.role.copy' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.role.assign' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.role.unassign' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.policy.add' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.policy.remove' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.apikey.create' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.apikey.revoke' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.apikey.use' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'access' ),
        'access.apikey.use.failed' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access' ),
        'access.passkey.add' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Passkey added' ),
        'access.passkey.rename' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'access', 'label' => 'Passkey renamed' ),
        'access.passkey.remove' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Passkey removed' ),
        'access.passkey.use' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'access', 'label' => 'Passkey used' ),
        'access.passkey.use.failed' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Passkey refused' ),
        'access.passkey.revoke' => array( 'severity' => 'warning', 'default' => 'on', 'channel' => 'access', 'label' => 'Passkey revoked by an administrator' ),
        'access.passkey.password_refused' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'access', 'label' => 'Password sign-in refused: the account signs in with passkeys' ),
        'access.passkey.required' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'access', 'label' => 'Sent to add a passkey (required)' ),
        'access.passkey.suggested' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'access', 'label' => 'Suggested to add a passkey' ),
        'access.session.reauth.ask' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'access', 'label' => 'Asked to verify it is you' ),
        'system.setting.write' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.setting.undo' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.extension.change' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.cache.clear' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'system' ),
        'system.cronjob.run' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'system' ),
        'system.cronjob.fail' => array( 'severity' => 'warning', 'default' => 'on', 'channel' => 'system' ),
        'system.cronjob.pause' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.cronjob.resume' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        // the log viewer (Setup > Log files, doc/eng-us/features/6.0/log-viewer.md)
        'system.log.read' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'system' ),
        'system.log.download' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.log.rotate' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.log.truncate' => array( 'severity' => 'warning', 'default' => 'on', 'channel' => 'system' ),
        'system.log.delete' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.command.run' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'system' ),
        'system.package.install' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.package.uninstall' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.package.import' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.package.remove' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.install.run' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        // demo mode (EXP_DEMO_MODE=1, doc/eng-us/bc/6.0/demo-mode.md): once per process; it cannot be switched off
        'system.demo.mode' => array( 'severity' => 'warning', 'default' => 'always', 'channel' => 'system' ),
        'system.upgrade.run' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        // exp:upgrade (doc/eng-us/guides/upgrading-with-the-console.md): each step applied or failed, the backup, a rollback
        'system.upgrade.step' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Upgrade step applied' ),
        'system.upgrade.backup' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Upgrade backup made' ),
        'system.upgrade.rollback' => array( 'severity' => 'warning', 'default' => 'on', 'channel' => 'system', 'label' => 'Upgrade rolled back' ),
        'system.upgrade.caption' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Upgrade caption taken, checked or pruned' ),
        'system.upgrade.verify' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Upgrade verified' ),
        // migrations (expMigrationRunner): a run, each migration applied (or a changed file accepted with --force
        // --reason) or failed, a migration undone, a caption taken and a push of the migrations repository
        'system.migration.run' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Migration run' ),
        'system.migration.apply' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Migration applied' ),
        'system.migration.fail' => array( 'severity' => 'warning', 'default' => 'on', 'channel' => 'system', 'label' => 'Migration failed' ),
        'system.migration.rollback' => array( 'severity' => 'warning', 'default' => 'on', 'channel' => 'system', 'label' => 'Migration rolled back' ),
        'system.migration.caption' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Migration caption taken' ),
        'system.migration.push' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Migrations pushed' ),
        // the steps of YAML migrations that reach out: an HTTP request (method, host and path, status), a mail (how
        // many recipients) and a console command (its name, exit code); never a header, an address, a text or output
        'system.migration.http' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Migration HTTP request sent' ),
        'system.migration.mail' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Migration mail sent' ),
        'system.migration.command' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Migration console command run' ),
        // a recording of changes (expMigrationRecording) started, stopped or discarded: the verb says which
        'system.migration.record' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Migration recording started, stopped or discarded' ),
        // a deploy of migrations to remotes (expMigrationRemoteDeploy): its mode, state and every remote's state; the
        // remotes that applied taken back after another failed (never an address detail or a credential)
        'system.migration.deploy' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Migrations deployed to remotes' ),
        'system.migration.deploy.rollback' => array( 'severity' => 'warning', 'default' => 'on', 'channel' => 'system', 'label' => 'Migration deploy taken back on remotes' ),
        'system.migration.remote' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Migration remote added, changed or removed' ),
        // static publishing (doc/eng-us/guides/static-publishing-targets-and-credentials.md): a publish or a push
        // retried, a rollback, a deploy key made or replaced (never a credential's value), a target saved in the
        // administration or the feature switched on or off
        'system.staticpublish.publish' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Static site published' ),
        'system.staticpublish.rollback' => array( 'severity' => 'warning', 'default' => 'on', 'channel' => 'system', 'label' => 'Static site rolled back' ),
        'system.staticpublish.credential' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Static publishing credential changed' ),
        'system.staticpublish.target' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Static publishing target changed' ),
        // a build (not a dry run), and a post to the form endpoint taken or refused (origin, token, rate)
        'system.staticpublish.build' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'system', 'label' => 'Static site built' ),
        'system.staticpublish.form' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'system', 'label' => 'Static site form posted' ),
        'system.velocity.deploy' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        // a command run on the hosts of settings/cluster.ini over ssh (exp:host:run, exp:cluster:*;
        // doc/eng-us/features/6.0/cluster-host-commands.md): the command and each host's exit code, never a host's output
        'system.cluster.run' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system', 'label' => 'Command run on cluster hosts' ),
        // the Velocity watchdog (doc/eng-us/bc/6.0/velocity-engines.md, "The watchdog"): only a run that acts or decides
        // something notable; a run that finds the engine running records nothing (not even system.command.run)
        'system.velocity.watchdog.start' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.velocity.watchdog.backoff' => array( 'severity' => 'warning', 'default' => 'on', 'channel' => 'system' ),
        'system.velocity.watchdog.skip' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'system' ),
        'system.repair.queue' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.maintenance.change' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.template.change' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.workflow.trigger.change' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'system' ),
        'system.error.fatal' => array( 'severity' => 'error', 'default' => 'on', 'channel' => 'system' ),
        'system.audit.enable' => array( 'severity' => 'notice', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.disable' => array( 'severity' => 'warning', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.setting.write' => array( 'severity' => 'notice', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.read' => array( 'severity' => 'info', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.export' => array( 'severity' => 'info', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.rotate' => array( 'severity' => 'info', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.archive' => array( 'severity' => 'info', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.purge' => array( 'severity' => 'info', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.pseudonymise' => array( 'severity' => 'info', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.verify' => array( 'severity' => 'info', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.chain.broken' => array( 'severity' => 'error', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.chain.repair' => array( 'severity' => 'notice', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.checkpoint' => array( 'severity' => 'info', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.reindex' => array( 'severity' => 'info', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.import' => array( 'severity' => 'info', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.key.create' => array( 'severity' => 'notice', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.key.rotate' => array( 'severity' => 'notice', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.sink.failed' => array( 'severity' => 'warning', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.alert' => array( 'severity' => 'warning', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.overflow' => array( 'severity' => 'warning', 'default' => 'always', 'channel' => 'system' ),
        'system.audit.file.open' => array( 'severity' => 'info', 'default' => 'always', 'channel' => '' ),
        'system.audit.file.close' => array( 'severity' => 'info', 'default' => 'always', 'channel' => '' ),
        'commerce.order.delete' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'commerce' ),
        'commerce.order.purge' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'commerce' ),
        'commerce.order.item.remove' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'commerce' ),
        'commerce.order.create' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'commerce' ),
        'commerce.order.status' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'commerce' ),
        'commerce.order.archive' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'commerce' ),
        'commerce.order.unarchive' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'commerce' ),
        'commerce.basket.checkout' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'commerce' ),
        'commerce.payment.approve' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'commerce' ),
        'commerce.vat.change' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'commerce' ),
        'commerce.currency.change' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'commerce' ),
        'commerce.discount.change' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'commerce' ),
        'data.export.csv' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'commerce' ),
        'data.export.package' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'commerce' ),
        'data.export.json' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'commerce', 'label' => 'Data export as JSON' ),
        'data.export.pdf' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'commerce' ),
        'data.import.csv' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'commerce' ),
        'data.import.dba' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'commerce' ),
        'data.import.rss' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'commerce' ),
        'data.infocollection.remove' => array( 'severity' => 'notice', 'default' => 'on', 'channel' => 'commerce' ),
        'data.infocollection.view' => array( 'severity' => 'info', 'default' => 'off', 'channel' => 'commerce' ),
        'data.index.rebuild' => array( 'severity' => 'info', 'default' => 'on', 'channel' => 'commerce' ),
    );

    /**
     * The kernel catalogue.
     *
     * @return array name => array( severity, default, channel )
     */
    public static function catalogue()
    {
        return self::$catalogue;
    }

    /**
     * Every known name: the catalogue and the branches the settings register. A branch that names no class, a
     * class not implementing expAuditTaxonomyBranch, or a name claimed twice is reported in problems() and left
     * out (the first claim wins).
     *
     * @param array|null $config expAuditConfig::get()
     * @return array name => array( severity, default, channel, label, branch )
     */
    public static function registry( ?array $config = null )
    {
        $config = $config ?: expAuditConfig::get();
        $key = md5( serialize( $config['branches'] ) );
        if ( self::$registry !== null && self::$registryFor === $key )
            return self::$registry;
        $registry = array();
        foreach ( self::$catalogue as $name => $def )
            $registry[$name] = $def + array( 'label' => self::label( $name ), 'branch' => 'kernel' );
        $problems = array();
        foreach ( $config['branches'] as $branch => $class )
        {
            if ( !is_string( $class ) || $class === '' || !class_exists( $class ) )
            {
                $problems[$branch] = 'the class does not exist';
                continue;
            }
            if ( !is_subclass_of( $class, 'expAuditTaxonomyBranch' ) )
            {
                $problems[$branch] = 'the class does not implement expAuditTaxonomyBranch';
                continue;
            }
            try
            {
                $object = new $class();
                foreach ( (array)$object->events() as $name => $def )
                {
                    if ( !self::isValidName( $name ) )
                    {
                        $problems[$branch . ':' . $name] = 'not a valid name';
                        continue;
                    }
                    if ( isset( $registry[$name] ) )
                    {
                        $problems[$branch . ':' . $name] = 'already registered by ' . $registry[$name]['branch'];
                        continue;
                    }
                    $def = (array)$def;
                    $registry[$name] = array(
                        'severity' => isset( $def['severity'] ) && in_array( $def['severity'], self::$severities, true ) ? $def['severity'] : 'info',
                        'default' => isset( $def['default'] ) && in_array( $def['default'], array( 'on', 'off', 'always', 'sampled' ), true ) ? $def['default'] : 'off',
                        'channel' => isset( $def['channel'] ) ? (string)$def['channel'] : '',
                        'label' => isset( $def['label'] ) ? (string)$def['label'] : self::label( $name ),
                        'privacy' => isset( $def['privacy'] ) ? (array)$def['privacy'] : array(),
                        'branch' => $branch,
                    );
                }
            }
            catch ( Throwable $e )
            {
                $problems[$branch] = 'events() failed: ' . $e->getMessage();
            }
        }
        self::$problems = $problems;
        self::$registryFor = $key;
        return self::$registry = $registry;
    }

    /** @return array The branch problems of the last registry() */
    public static function problems()
    {
        return self::$problems;
    }

    /** @return bool A well-formed name */
    public static function isValidName( $name )
    {
        return is_string( $name ) && strlen( $name ) <= 128 && preg_match( self::NAME_PATTERN, $name ) === 1;
    }

    /**
     * Why a name pattern of a filter (exp:audit --name, the console's (name), the fetch functions) is not valid, or
     * null when it is. The forms: '*' (every name); a prefix of one to five ranks followed by '.*' (access.*,
     * access.session.*, content.node.remove.*), which matches the prefix itself and every name below it; or a
     * whole name (3 to 6 ranks). The first rank is a domain (content, access, system, commerce, data); a rank is
     * lower case letters, digits and '_', starting with a letter. A '*' anywhere else (access.session.login*,
     * access.*.failed) is refused rather than read as a literal, which would match nothing, or dropped, which
     * would match everything.
     *
     * @param mixed $pattern
     * @return string|null
     */
    public static function patternProblem( $pattern )
    {
        $forms = "allowed: *, a prefix of ranks ending in .* (access.*, access.session.*) or a whole name (access.session.login)";
        if ( !is_string( $pattern ) || trim( $pattern ) === '' )
            return "an empty name pattern; $forms";
        $p = trim( $pattern );
        $shown = "'" . ( strlen( $p ) > 80 ? substr( $p, 0, 80 ) . '...' : $p ) . "'";
        if ( strlen( $p ) > 128 )
            return "$shown is longer than 128 characters";
        if ( $p === '*' )
            return null;
        $wild = substr( $p, -2 ) === '.*';
        $body = $wild ? substr( $p, 0, -2 ) : $p;
        if ( strpos( $body, '*' ) !== false )
        {
            $hint = preg_replace( '/\.?\*+$/', '', $body );
            return "$shown: a * may only be the whole pattern or the last rank after a dot" .
                   ( $hint !== '' && strpos( $hint, '*' ) === false ? " (did you mean '$hint.*'?)" : '' ) . "; $forms";
        }
        $ranks = explode( '.', $body );
        foreach ( $ranks as $r )
            if ( !preg_match( '/^[a-z][a-z0-9_]*$/', $r ) )
                return "$shown: '$r' is not a rank (lower case letters, digits and _, starting with a letter); $forms";
        if ( !in_array( $ranks[0], array( 'content', 'access', 'system', 'commerce', 'data' ), true ) )
            return "$shown: '{$ranks[0]}' is not a domain (content, access, system, commerce, data)";
        if ( $wild )
            return count( $ranks ) <= 5 ? null : "$shown: a prefix has at most 5 ranks";
        if ( count( $ranks ) < 3 )
            return "$shown is not a whole name (3 to 6 ranks): for every name below it write '$body.*'";
        if ( count( $ranks ) > 6 )
            return "$shown: a name has at most 6 ranks";
        return null;
    }

    /** @return bool A valid name pattern of a filter (see patternProblem()) */
    public static function isValidPattern( $pattern )
    {
        return self::patternProblem( $pattern ) === null;
    }

    /**
     * A readable label from a name: content.node.remove.trash -> "Node remove trash". A catalogue entry with a
     * label of its own uses it (content.node.add -> "Location add").
     *
     * @param string $name
     * @return string
     */
    public static function label( $name )
    {
        if ( isset( self::$catalogue[$name]['label'] ) )
            return self::$catalogue[$name]['label'];
        $parts = explode( '.', $name );
        array_shift( $parts );
        return ucfirst( str_replace( '_', ' ', implode( ' ', $parts ) ) );
    }

    /**
     * Whether a pattern matches a name, and how specific it is.
     *
     * @param string $pattern content.*, content.node.remove.*, or a name
     * @param string $name
     * @return int -1 no match, else the number of literal ranks (a whole name: its ranks + 1, so it beats any *)
     */
    public static function match( $pattern, $name )
    {
        $pattern = trim( $pattern );
        if ( $pattern === '*' )
            return 0;
        if ( substr( $pattern, -2 ) === '.*' )
        {
            $prefix = substr( $pattern, 0, -2 );
            if ( $name === $prefix || strncmp( $name, $prefix . '.', strlen( $prefix ) + 1 ) === 0 )
                return substr_count( $prefix, '.' ) + 1;
            return -1;
        }
        return $pattern === $name ? substr_count( $name, '.' ) + 2 : -1;
    }

    /**
     * The best match of a list of patterns: later lines win ties.
     *
     * @param string[] $patterns
     * @param string $name
     * @return int -1 none, else the specificity
     */
    public static function bestMatch( array $patterns, $name )
    {
        $best = -1;
        foreach ( $patterns as $p )
        {
            $m = self::match( $p, $name );
            if ( $m >= $best && $m >= 0 )
                $best = $m;
        }
        return $best;
    }

    /**
     * What happens to a name.
     *
     * @param string $name
     * @param array|null $config expAuditConfig::get()
     * @return array on (bool), always (bool), sampled (bool), channel, severity, immediate (bool), valid (bool)
     */
    public static function decide( $name, ?array $config = null )
    {
        $config = $config ?: expAuditConfig::get();
        if ( self::$compiledFor !== $config['hash'] )
        {
            self::$compiled = array();
            self::$compiledFor = $config['hash'];
        }
        if ( isset( self::$compiled[$name] ) )
            return self::$compiled[$name];
        if ( count( self::$compiled ) > 2000 )
            self::$compiled = array();
        return self::$compiled[$name] = self::compile( $name, $config );
    }

    /**
     * @param string $name
     * @param array $config
     * @return array
     */
    protected static function compile( $name, array $config )
    {
        $off = array( 'on' => false, 'always' => false, 'sampled' => false, 'channel' => null, 'severity' => 'info',
                      'immediate' => false, 'valid' => self::isValidName( $name ) );
        if ( !$off['valid'] )
            return $off;
        $registry = self::registry( $config );
        $def = isset( $registry[$name] ) ? $registry[$name] : null;
        if ( $def === null && preg_match( '/^system\.audit\./', $name ) )
            $def = array( 'severity' => 'info', 'default' => 'always', 'channel' => '' );
        $default = $def ? $def['default'] : 'off';
        $always = $default === 'always';

        $enabled = self::bestMatch( $config['enabledPatterns'], $name );
        $disabled = self::bestMatch( $config['disabledPatterns'], $name );
        if ( $always )
            $on = true;
        elseif ( $default === 'sampled' )
            $on = $config['reads'] && $disabled < 0;
        elseif ( $enabled < 0 && $disabled < 0 )
            $on = $default === 'on';
        else
            $on = $enabled > $disabled;

        $severity = $def ? $def['severity'] : 'info';
        if ( !$always && self::rank( $severity ) > self::rank( $config['minSeverity'] ) )
            $on = false;

        return array(
            'on' => $on,
            'always' => $always,
            'sampled' => $default === 'sampled',
            'channel' => self::channel( $name, $def, $config ),
            'severity' => $severity,
            'immediate' => !$config['buffering'] || self::bestMatch( $config['immediate'], $name ) >= 0,
            'valid' => true,
        );
    }

    /**
     * The channel of a name: an exact Route[] entry, else the branch's own channel, else the most specific Route[]
     * pattern, else DefaultChannel; only channels in Channels[] (else DefaultChannel).
     *
     * @return string
     */
    public static function channel( $name, $def, array $config )
    {
        $channel = null;
        if ( isset( $config['routes'][$name] ) )
            $channel = $config['routes'][$name];
        elseif ( $def && !empty( $def['branch'] ) && $def['branch'] !== 'kernel' && $def['channel'] !== '' )
            $channel = $def['channel'];
        else
        {
            $best = -1;
            foreach ( $config['routes'] as $pattern => $c )
            {
                $m = self::match( $pattern, $name );
                if ( $m >= 0 && $m >= $best )
                {
                    $best = $m;
                    $channel = $c;
                }
            }
        }
        if ( $channel === null || !in_array( $channel, $config['channels'], true ) )
            $channel = $config['defaultChannel'];
        return $channel;
    }

    /**
     * @param string $severity
     * @return int 0 (emergency) ... 7 (debug); unknown = 6 (info)
     */
    public static function rank( $severity )
    {
        $i = array_search( strtolower( (string)$severity ), self::$severities, true );
        return $i === false ? 6 : $i;
    }

    /** Forgets the compiled answers and the registry (tests, a changed setting). */
    public static function reset()
    {
        self::$compiled = array();
        self::$compiledFor = null;
        self::$registry = null;
        self::$registryFor = null;
    }
}
