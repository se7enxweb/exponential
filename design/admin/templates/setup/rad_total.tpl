{* The extension points in numbers, the same on setup/rad and setup/radsurvey: the total first, then the points
   explained by hand, then the groups the total is the sum of, then what was read as well and is not added to it.

   Input: $rad_numbers (expRADNumbers::page(): numbers as text in the locale's form, labels translated) *}
<div class="a4-setup-rad-survey-note">
<div class="a4-setup-wz-summary">
    <span><b class="a4-setup-rad-survey-count">{$rad_numbers.total|wash}</b> {'extension points in this installation'|i18n( 'design/admin/setup/rad' )}</span>
    <span><b>{$rad_numbers.explained|wash}</b> {'explained one by one'|i18n( 'design/admin/setup/rad' )}</span>
    <span><b>{$rad_numbers.with_tool|wash}</b> {'with a tool'|i18n( 'design/admin/setup/rad' )}</span>
</div>

<p id="radTotalGroups">{'The total is the sum of these groups:'|i18n( 'design/admin/setup/rad' )}</p>
<ul class="a4-tabs a4-setup-rad-survey-groups" aria-labelledby="radTotalGroups">
{foreach $rad_numbers.groups as $rad_count}
    <li><a href={concat( 'setup/radsurvey/(show)/', $rad_count.section )|ezurl}><b>{$rad_count.text|wash}</b> {$rad_count.label|wash}</a></li>
{/foreach}
</ul>

<p id="radTotalOther">{'Also read, not added to the total:'|i18n( 'design/admin/setup/rad' )}</p>
<ul class="a4-tabs a4-setup-rad-survey-groups" aria-labelledby="radTotalOther">
    <li class="is-inside"><a href={'setup/radsurvey/(show)/settings'|ezurl}><b>{$rad_numbers.ini|wash}</b> {'ini files read'|i18n( 'design/admin/setup/rad/survey' )}</a></li>
    <li class="is-inside"><a href={'setup/radsurvey/(show)/registries'|ezurl}><b>{$rad_numbers.registry_entries|wash}</b> {'registry entries'|i18n( 'design/admin/setup/rad' )} <span class="a4-meta">({'%counted of them counted as settings'|i18n( 'design/admin/setup/rad',, hash( '%counted', $rad_numbers.registry_settings ) )|wash})</span></a></li>
{foreach $rad_numbers.registries as $rad_count}
    <li class="is-inside"><a href={concat( 'setup/radsurvey/(show)/', $rad_count.section )|ezurl}{if $rad_count.description} title="{$rad_count.description|wash}"{/if}><b>{$rad_count.text|wash}</b> {$rad_count.label|wash}{if $rad_count.counted} <span class="a4-meta">({'%counted of them counted as settings'|i18n( 'design/admin/setup/rad',, hash( '%counted', $rad_count.counted ) )|wash})</span>{/if}</a></li>
{/foreach}
</ul>
{if $rad_numbers.waiting}<p class="a4-meta"><a href={'setup/radsurvey/(show)/registries'|ezurl}><b>{$rad_numbers.waiting|wash}</b> {'registry entries waiting for an extension that is not active'|i18n( 'design/admin/setup/rad' )}</a></p>{/if}

{if $rad_numbers.broken}<p class="a4-meta"><a href={'setup/radsurvey/(show)/registries'|ezurl}>{'%broken registry entries cannot work and are shown as broken in the survey.'|i18n( 'design/admin/setup/rad',, hash( '%broken', $rad_numbers.broken ) )|wash}</a></p>{/if}
</div>
