{* The account page (user/edit for the signed in user's own account, user/edit/<id> for another user's).

   An overview of the account (name, login, e-mail, groups, roles, last sign-in, when the password was last changed
   and the account's state), the security hints that apply (disabled or locked, failed sign-ins, two-step sign-in
   off, a password stored with an old method or not changed for a year, never signed in), then a card for each page
   the viewer may go on to: the profile, the password, the account settings, two-step sign-in, the devices signed in
   (user/sessions), API keys, bookmarks,
   notifications and e-mail preferences. The overview is expUserAccountOverview's ($account_overview).

   Every name the view reads is kept (EditButton, ChangePasswordButton, ChangeSettingButton, CancelButton,
   ContentObjectLanguageCode, RedirectIfDiscarded) and every template variable is still set. Cancel goes back to
   the page the editor came from (doc/eng-us/features/6.0/safe-redirects.md). This is an edit view, which admin4 draws
   without its main card; .exp-standalone gives the page its own. The same file is in design/admin and
   design/admin4. Guide: doc/eng-us/guides/security-and-audit.md, section 6 *}

{def $ov = first_set( $account_overview, false() )
     $acc = cond( $ov, $ov.account, hash( 'user_id', $userID, 'login', $userAccount.login, 'email', $userAccount.email,
                                           'name', $userAccount.contentobject.name, 'node_id', $userAccount.contentobject.main_node_id,
                                           'own', eq( $userID, fetch( 'user', 'current_user' ).contentobject_id ),
                                           'groups', array(), 'roles', array(), 'last_visit', false(), 'login_count', 0,
                                           'password_changed', false(), 'password_age_days', false() ) )
     $own = $acc.own
     $state_text = hash( 'active', 'Active'|i18n( 'design/admin/user/edit' ),
                         'disabled', 'Disabled'|i18n( 'design/admin/user/edit' ),
                         'locked', 'Locked'|i18n( 'design/admin/user/edit' ) )}

<form name="Edit" method="post" action={concat( $module.functions.edit.uri, '/', $userID )|ezurl} class="a4-page a4-standalone">

<div class="context-block">

<div class="box-header"><div class="box-ml">
<div class="a4-title-row">
<h1 class="context-title">{if $own}{'My account'|i18n( 'design/admin/user/edit' )}{else}{'User account: %name'|i18n( 'design/admin/user/edit',, hash( '%name', $acc.name ) )|wash}{/if}</h1>
<span class="a4-meta">{'ID %id'|i18n( 'design/admin/user/edit',, hash( '%id', $acc.user_id ) )}</span>
</div>
</div></div>

<div class="box-bc"><div class="box-ml"><div class="box-content">

<div class="a4-toolbar">
    <p class="a4-meta">{if $own}{'Your account at a glance, and every page to change it from.'|i18n( 'design/admin/user/edit' )}{else}{'The account of this user at a glance, and every page to change it from.'|i18n( 'design/admin/user/edit' )}{/if}</p>
    <div class="a4-actions">
        <button class="a4-btn a4-btn-primary" type="submit" name="EditButton" value="1"><span class="a4-icon a4-bi-pencil" aria-hidden="true"></span>{'Edit profile'|i18n( 'design/admin/user/edit' )}</button>
        {if $acc.node_id}<a class="a4-btn" href={concat( 'content/view/full/', $acc.node_id )|ezurl}><span class="a4-icon a4-bi-box-arrow-in-right" aria-hidden="true"></span>{'Show in the content tree'|i18n( 'design/admin/user/edit' )}</a>{/if}
        <button class="a4-btn" type="submit" name="CancelButton" value="1"><span class="a4-icon a4-bi-x-lg" aria-hidden="true"></span>{'Cancel'|i18n( 'design/admin/user/edit' )}</button>
    </div>
</div>

{* ---- Security hints ---- *}
{if and( $ov, $ov.hints|count )}
<ul class="a4-user-hints" aria-label="{'Security hints'|i18n( 'design/admin/user/edit' )}">
{foreach $ov.hints as $hint}
    <li class="a4-notice is-{$hint.level|wash}">
    {switch match=$hint.key}
    {case match='disabled'}<strong>{'Disabled.'|i18n( 'design/admin/user/edit' )}</strong> {'This account is disabled: its user cannot sign in. It is enabled again under Account settings.'|i18n( 'design/admin/user/edit' )}{/case}
    {case match='locked'}<strong>{'Locked.'|i18n( 'design/admin/user/edit' )}</strong> {'This account is locked after too many failed sign-ins. Resetting the count under Account settings lets its user sign in again.'|i18n( 'design/admin/user/edit' )}{/case}
    {case match='failed_attempts'}<strong>{'Failed sign-ins.'|i18n( 'design/admin/user/edit' )}</strong> {if $hint.max|gt( 0 )}{'%count failed sign-ins since the last successful one; the account is locked after %max.'|i18n( 'design/admin/user/edit',, hash( '%count', $hint.count, '%max', $hint.max ) )}{else}{'%count failed sign-ins since the last successful one.'|i18n( 'design/admin/user/edit',, hash( '%count', $hint.count ) )}{/if}{/case}
    {case match='twofactor_off'}<strong>{'Two-step sign-in is off.'|i18n( 'design/admin/user/edit' )}</strong> {if $own}{'A code from your phone at sign-in keeps your account safe even if your password leaks.'|i18n( 'design/admin/user/edit' )}{else}{'This user signs in with the password alone.'|i18n( 'design/admin/user/edit' )}{/if}{/case}
    {case match='no_password'}<strong>{'No password.'|i18n( 'design/admin/user/edit' )}</strong> {'This account has no password set: nobody can sign in with it until one is set.'|i18n( 'design/admin/user/edit' )}{/case}
    {case match='old_hash'}<strong>{'Old password storage.'|i18n( 'design/admin/user/edit' )}</strong> {'The password is stored with an older method. Changing it stores it with the current, stronger one.'|i18n( 'design/admin/user/edit' )}{/case}
    {case match='password_old'}<strong>{'Old password.'|i18n( 'design/admin/user/edit' )}</strong> {'The password was last changed %days days ago.'|i18n( 'design/admin/user/edit',, hash( '%days', $hint.days ) )}{/case}
    {case match='never_signed_in'}<strong>{'Never signed in.'|i18n( 'design/admin/user/edit' )}</strong> {'This account has not been used to sign in yet.'|i18n( 'design/admin/user/edit' )}{/case}
    {case}{/case}
    {/switch}
    </li>
{/foreach}
</ul>
{/if}

{* ---- The overview ---- *}
<section class="a4-section" aria-labelledby="account-overview-title">
<div class="a4-card">
    <div class="a4-user-who">
        <span class="a4-user-avatar" aria-hidden="true">{$acc.name|extract( 0, 1 )|upcase|wash}</span>
        <div class="a4-user-who-text">
            <h2 id="account-overview-title">{$acc.name|wash}</h2>
        </div>
        {if $ov}<span class="a4-badge is-{$ov.state.level|wash}">{$state_text[$ov.state.key]|wash}</span>{/if}
    </div>
    <dl class="a4-facts">
        <div><dt>{'Login'|i18n( 'design/admin/user/edit' )}</dt><dd>{$acc.login|wash}</dd></div>
        <div><dt>{'E-mail'|i18n( 'design/admin/user/edit' )}</dt><dd>{$acc.email|wash( email )}</dd></div>
        {if $ov}
        <div><dt>{'Groups'|i18n( 'design/admin/user/edit' )}</dt><dd>
            {if $acc.groups|count}<ul class="a4-user-inline">{foreach $acc.groups as $group}<li><a href={concat( 'content/view/full/', $group.node_id )|ezurl}>{$group.name|wash}</a></li>{/foreach}</ul>
            {else}<span class="a4-meta">{'None'|i18n( 'design/admin/user/edit' )}</span>{/if}</dd></div>
        <div><dt>{'Roles'|i18n( 'design/admin/user/edit' )}</dt><dd>
            {if $acc.roles|count}<ul class="a4-user-inline">{foreach $acc.roles as $role}<li>{if $ov.can_view_roles}<a href={concat( 'role/view/', $role.id )|ezurl}>{$role.name|wash}</a>{else}{$role.name|wash}{/if}</li>{/foreach}</ul>
            {else}<span class="a4-meta">{'None'|i18n( 'design/admin/user/edit' )}</span>{/if}</dd></div>
        <div><dt>{'Last sign-in'|i18n( 'design/admin/user/edit' )}</dt><dd>
            {if $acc.last_visit}{$acc.last_visit|l10n( 'shortdatetime' )}<span class="a4-meta">{'%count sign-ins in all'|i18n( 'design/admin/user/edit',, hash( '%count', $acc.login_count ) )}</span>
            {else}{'Never'|i18n( 'design/admin/user/edit' )}{/if}</dd></div>
        <div><dt>{'Password changed'|i18n( 'design/admin/user/edit' )}</dt><dd>
            {if $acc.password_changed}{$acc.password_changed|l10n( 'shortdate' )}<span class="a4-meta">{if $acc.password_age_days|eq( 0 )}{'today'|i18n( 'design/admin/user/edit' )}{else}{'%days days ago'|i18n( 'design/admin/user/edit',, hash( '%days', $acc.password_age_days ) )}{/if}</span>
            {else}<span class="a4-meta">{'Not recorded'|i18n( 'design/admin/user/edit' )}</span>{/if}</dd></div>
        {/if}
    </dl>
</div>
</section>

{* ---- Where to go on ---- *}
<section class="a4-section" aria-labelledby="account-actions-title">
<div class="a4-section-head"><h2 class="a4-h2" id="account-actions-title">{if $own}{'Manage your account'|i18n( 'design/admin/user/edit' )}{else}{'Manage this account'|i18n( 'design/admin/user/edit' )}{/if}</h2></div>
<ul class="a4-cards">
{if $ov}
{foreach $ov.actions as $action}
    {def $title = '' $text = '' $label = '' $badge = '' $icon = ''}
    {switch match=$action.key}
    {case match='profile'}
        {set $title = 'Profile'|i18n( 'design/admin/user/edit' )
             $text = cond( $own, 'Your name, e-mail address, image and the other fields of your user.'|i18n( 'design/admin/user/edit' ), 'The name, e-mail address, image and the other fields of this user.'|i18n( 'design/admin/user/edit' ) )
             $label = 'Edit profile'|i18n( 'design/admin/user/edit' )
             $icon = 'person'}
    {/case}
    {case match='password'}
        {set $title = 'Password'|i18n( 'design/admin/user/edit' )
             $text = cond( $own, 'Change the password you sign in with.'|i18n( 'design/admin/user/edit' ), 'Set a new password for this user.'|i18n( 'design/admin/user/edit' ) )
             $label = 'Change password'|i18n( 'design/admin/user/edit' )
             $icon = 'lock'}
    {/case}
    {case match='settings'}
        {set $title = 'Account settings'|i18n( 'design/admin/user/edit' )
             $text = 'Enable or disable the account, reset failed sign-ins, and see its API keys.'|i18n( 'design/admin/user/edit' )
             $label = 'Open settings'|i18n( 'design/admin/user/edit' )
             $badge = $state_text[$action.status.key]
             $icon = 'gear'}
    {/case}
    {case match='twofactor'}
        {set $title = 'Two-step sign-in'|i18n( 'design/admin/user/edit' )
             $text = cond( $own, 'A code from an authenticator app or by e-mail at sign-in, besides your password.'|i18n( 'design/admin/user/edit' ), 'Set in the profile of this user.'|i18n( 'design/admin/user/edit' ) )
             $label = cond( $own, cond( eq( $action.status.level, 'ok' ), 'Manage'|i18n( 'design/admin/user/edit' ), 'Turn on'|i18n( 'design/admin/user/edit' ) ), 'Edit profile'|i18n( 'design/admin/user/edit' ) )
             $badge = cond( eq( $action.status.key, 'on_app' ), 'On, authenticator app'|i18n( 'design/admin/user/edit' ),
                            eq( $action.status.key, 'on_email' ), 'On, e-mail codes'|i18n( 'design/admin/user/edit' ), 'Off'|i18n( 'design/admin/user/edit' ) )
             $icon = 'phone'}
    {/case}
    {case match='passkeys'}
        {set $title = 'Passkeys'|i18n( 'design/admin/user/edit' )
             $text = 'Sign in with your fingerprint, face, screen lock or security key instead of your password.'|i18n( 'design/admin/user/edit' )
             $label = cond( $action.status.total|gt( 0 ), 'Manage passkeys'|i18n( 'design/admin/user/edit' ), 'Add a passkey'|i18n( 'design/admin/user/edit' ) )
             $badge = cond( $action.status.total|gt( 0 ), '%count passkeys'|i18n( 'design/admin/user/edit',, hash( '%count', $action.status.total ) ), 'None yet'|i18n( 'design/admin/user/edit' ) )
             $icon = 'person-lock'}
    {/case}
    {case match='sessions'}
        {set $title = cond( $own, 'Your devices'|i18n( 'design/admin/user/edit' ), 'Sessions'|i18n( 'design/admin/user/edit' ) )
             $text = cond( $own, 'Where you are signed in: browser, system, place and time. Sign out a device you do not know.'|i18n( 'design/admin/user/edit' ), 'Where this user is signed in, and signing the user out everywhere.'|i18n( 'design/admin/user/edit' ) )
             $label = cond( $own, 'Manage devices'|i18n( 'design/admin/user/edit' ), 'Show sessions'|i18n( 'design/admin/user/edit' ) )
             $badge = cond( $action.status, '%count signed in'|i18n( 'design/admin/user/edit',, hash( '%count', $action.status.active ) ), '' )
             $icon = 'laptop'}
    {/case}
    {case match='security'}
        {set $title = 'Security activity'|i18n( 'design/admin/user/edit' )
             $text = cond( $own, 'Your recent sign-ins, failed attempts and changes to your password, e-mail address and two-step sign-in.'|i18n( 'design/admin/user/edit' ), 'The recent sign-ins, failed attempts and security changes of this account.'|i18n( 'design/admin/user/edit' ) )
             $label = 'Review activity'|i18n( 'design/admin/user/edit' )
             $badge = cond( $action.status.failures|gt( 0 ), '%count failed sign-ins'|i18n( 'design/admin/user/edit',, hash( '%count', $action.status.failures ) ), '' )
             $icon = 'shield-lock'}
    {/case}
    {case match='apikeys'}
        {set $title = 'API keys'|i18n( 'design/admin/user/edit' )
             $text = cond( $own, 'Personal keys for your own scripts and tools to publish through the REST interface.'|i18n( 'design/admin/user/edit' ), 'Show and revoke the API keys of this user.'|i18n( 'design/admin/user/edit' ) )
             $label = cond( $own, 'Manage my API keys'|i18n( 'design/admin/user/edit' ), 'Show API keys'|i18n( 'design/admin/user/edit' ) )
             $badge = cond( $action.status, '%active active, %total in all'|i18n( 'design/admin/user/edit',, hash( '%active', $action.status.active, '%total', $action.status.total ) ), '' )
             $icon = 'key'}
    {/case}
    {case match='bookmarks'}
        {set $title = 'Bookmarks'|i18n( 'design/admin/user/edit' )
             $text = 'Your bookmarks, in folders, for quick access to content.'|i18n( 'design/admin/user/edit' )
             $label = 'Open bookmarks'|i18n( 'design/admin/user/edit' )
             $icon = 'bookmark'}
    {/case}
    {case match='notifications'}
        {set $title = 'Notifications'|i18n( 'design/admin/user/edit' )
             $text = 'The content you follow, and how often you hear about changes to it.'|i18n( 'design/admin/user/edit' )
             $label = 'Notification settings'|i18n( 'design/admin/user/edit' )
             $icon = 'bell'}
    {/case}
    {case match='mail'}
        {set $title = 'E-mail preferences'|i18n( 'design/admin/user/edit' )
             $text = cond( $own, 'Choose which e-mail you get, download your e-mail data, or stop all optional e-mail.'|i18n( 'design/admin/user/edit' ), 'The e-mail preferences and consents of this user.'|i18n( 'design/admin/user/edit' ) )
             $label = 'Open e-mail preferences'|i18n( 'design/admin/user/edit' )
             $icon = 'envelope'}
    {/case}
    {case}{/case}
    {/switch}
    {if $title}
    <li class="a4-card{if and( $action.status, eq( $action.status.level, 'warn' ) )} is-attention{/if}" id="account-card-{$action.key|wash}">
        <div class="a4-card-head">
            <h3 class="a4-h3"><span class="a4-icon a4-bi-{$icon|wash} is-large" aria-hidden="true"></span>{$title|wash}</h3>
            {if $badge}<span class="a4-badge{if and( $action.status, ne( $action.status.level, 'none' ) )} is-{$action.status.level|wash}{/if}">{$badge|wash}</span>{/if}
        </div>
        <p>{$text|wash}</p>
        {if eq( $action.how, 'post' )}
        <button class="a4-btn" type="submit" name="{$action.button|wash}" value="1">{$label|wash}</button>
        {else}
        <a class="a4-btn" href={$action.url|ezurl}>{$label|wash}</a>
        {/if}
    </li>
    {/if}
    {undef $title $text $label $badge $icon}
{/foreach}
{else}
    <li class="a4-card"><div class="a4-card-head"><h3 class="a4-h3">{'Password'|i18n( 'design/admin/user/edit' )}</h3></div>
        <button class="a4-btn" type="submit" name="ChangePasswordButton" value="1"><span class="a4-icon a4-bi-key" aria-hidden="true"></span>{'Change password'|i18n( 'design/admin/user/edit' )}</button></li>
    <li class="a4-card"><div class="a4-card-head"><h3 class="a4-h3">{'Account settings'|i18n( 'design/admin/user/edit' )}</h3></div>
        <button class="a4-btn" type="submit" name="ChangeSettingButton" value="1"><span class="a4-icon a4-bi-gear" aria-hidden="true"></span>{'Open settings'|i18n( 'design/admin/user/edit' )}</button></li>
{/if}
</ul>
</section>

</div></div></div>

</div>

<input type="hidden" name="ContentObjectLanguageCode" value="{$userAccount.contentobject.initial_language_code|wash}" />
{if and( is_set( $redirect_if_discarded ), $redirect_if_discarded )}<input type="hidden" name="RedirectIfDiscarded" value="{$redirect_if_discarded|wash}" />{/if}
</form>
{undef $ov $acc $own $state_text}
