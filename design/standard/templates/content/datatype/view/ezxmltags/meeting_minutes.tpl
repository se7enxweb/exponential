{* Library tag meeting_minutes (content.ini [meeting_minutes], data family): The minutes of a meeting: date, place, chair, attendees and apologies; agenda items, decisions and action items go inside.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/meeting_minutes.md). Override per design. *}
<article class="exp-tag exp-tag-meeting-minutes exp-tag-data exp-tag-data--record" data-exp-tag="meeting_minutes"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.date|ne( '' ), $customtag.attr.place|ne( '' ), $customtag.attr.chair|ne( '' ), $customtag.attr.minutes_by|ne( '' ), $customtag.attr.attendees|ne( '' ), $customtag.attr.apologies|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.date|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--date"><dt>{'Date'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.place|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--place"><dt>{'Place'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.place}</dd></div>{/if}
{if $customtag.attr.chair|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--chair"><dt>{'Chair'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.chair}</dd></div>{/if}
{if $customtag.attr.minutes_by|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--minutes-by"><dt>{'Minutes taken by'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.minutes_by}</dd></div>{/if}
{if $customtag.attr.attendees|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--attendees"><dt>{'Attendees'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.attendees}</dd></div>{/if}
{if $customtag.attr.apologies|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--apologies"><dt>{'Apologies'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.apologies}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
