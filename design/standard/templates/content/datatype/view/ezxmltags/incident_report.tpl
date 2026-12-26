{* Library tag incident_report (content.ini [incident_report], data family): A report on an incident: what was affected, when it began and ended, impact, cause and the steps taken.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/incident_report.md). Override per design. *}
<article class="exp-tag exp-tag-incident-report exp-tag-data exp-tag-data--record{if $customtag.attr.severity|ne( '' )} exp-tag-incident-report--{$customtag.attr.severity}{/if}" data-exp-tag="incident_report"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.affected|ne( '' ), $customtag.attr.began|ne( '' ), $customtag.attr.began_time|ne( '' ), $customtag.attr.resolved|ne( '' ), $customtag.attr.resolved_time|ne( '' ), $customtag.attr.cause|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.affected|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--affected"><dt>{'Affected'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.affected}</dd></div>{/if}
{if $customtag.attr.began|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--began"><dt>{'Began'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.began}">{$customtag.value.began.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.began_time|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--began-time"><dt>{'Time began'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.began_time}</dd></div>{/if}
{if $customtag.attr.resolved|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--resolved"><dt>{'Resolved'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.resolved}">{$customtag.value.resolved.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.resolved_time|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--resolved-time"><dt>{'Time resolved'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.resolved_time}</dd></div>{/if}
{if $customtag.attr.cause|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--cause"><dt>{'Cause'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.cause}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
