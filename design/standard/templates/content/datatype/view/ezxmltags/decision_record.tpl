{* Library tag decision_record (content.ini [decision_record], data family): Records a decision: its status, date, the people deciding, the context, the options considered and the consequences inside.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/decision_record.md). Override per design. *}
<article class="exp-tag exp-tag-decision-record exp-tag-data exp-tag-data--record{if $customtag.attr.status|ne( '' )} exp-tag-decision-record--{$customtag.attr.status}{/if}" data-exp-tag="decision_record"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.number|ne( '' ), $customtag.attr.date|ne( '' ), $customtag.attr.deciders|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.number|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--number"><dt>{'Number'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.number}</dd></div>{/if}
{if $customtag.attr.date|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--date"><dt>{'Decided on'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.deciders|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--deciders"><dt>{'Decided by'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.deciders}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
