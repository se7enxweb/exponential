{* Assign a role with a section limitation, first step: the section (role/assign/<role>/section).

   One choice per section; OK (AssignSectionID) goes on to choosing the users and groups in the content browser,
   Cancel (AssignSectionCancelButton) back to the role. Every name is the one the view has always read (SectionID,
   AssignSectionID, AssignSectionCancelButton). The same file is in design/admin and design/admin4.
   Guide: doc/eng-us/guides/roles-and-policies.md *}

<form method="post" action={concat( '/role/assign/', $role_id, '/', $limit_ident|wash( url ) )|ezurl} class="a4-page">
<div class="context-block">
<div class="box-header"><div class="box-ml">
<h1 class="context-title">{if is_set( $role )}{'Assign <%role_name> in one section'|i18n( 'design/admin/role/assign_limited_section',, hash( '%role_name', $role.name ) )|wash}{else}{'Select section'|i18n( 'design/admin/role/assign_limited_section' )}{/if}</h1>
</div></div>
<div class="box-bc"><div class="box-ml"><div class="box-content">

<ol class="a4-steps" aria-label="{'Steps'|i18n( 'design/admin/role/assign_limited_section' )}">
    <li class="is-current" aria-current="step">{'Select section'|i18n( 'design/admin/role/assign_limited_section' )}</li>
    <li>{'Users and groups'|i18n( 'design/admin/role/assign_limited_section' )}</li>
</ol>

<p class="a4-intro">{'The role will apply to the users and groups you choose next only for content in this section.'|i18n( 'design/admin/role/assign_limited_section' )}</p>

{if $section_array}
<fieldset class="a4-field">
<legend class="a4-sr-only">{'Select section'|i18n( 'design/admin/role/assign_limited_section' )}</legend>
<ul class="a4-radios">
{foreach $section_array as $index => $section}
    <li><label><input type="radio" name="SectionID" value="{$section.id}"{if eq( $index, 0 )} checked="checked"{/if} /> <span>{$section.name|wash} <span class="a4-muted">({'ID'|i18n( 'design/admin/role/assign_limited_section' )} {$section.id})</span></span></label></li>
{/foreach}
</ul>
</fieldset>
{else}
<p class="a4-empty">{'There are no sections on the system.'|i18n( 'design/admin/role/assign_limited_section' )}</p>
{/if}

<div class="a4-toolbar is-bottom">
    <div class="a4-actions">
        <button class="a4-btn a4-btn-primary" type="submit" name="AssignSectionID" value="1"{if not( $section_array )} disabled="disabled"{/if}><span class="a4-icon a4-bi-link-45deg" aria-hidden="true"></span>{'OK'|i18n( 'design/admin/role/assign_limited_section' )}</button>
        <button class="a4-btn" type="submit" name="AssignSectionCancelButton" value="1"><span class="a4-icon a4-bi-link-45deg" aria-hidden="true"></span>{'Cancel'|i18n( 'design/admin/role/assign_limited_section' )}</button>
    </div>
</div>

</div></div></div>
</div>
</form>
