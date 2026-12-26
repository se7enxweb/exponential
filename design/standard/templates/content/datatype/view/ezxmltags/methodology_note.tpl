{* Library tag methodology_note (content.ini [methodology_note], data family): Explains how data was gathered: the method, the period, the sample size and the margin of error.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/methodology_note.md). Override per design. *}
<aside class="exp-tag exp-tag-methodology-note exp-tag-data exp-tag-data--record" data-exp-tag="methodology_note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} role="note">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.method|ne( '' ), $customtag.attr.period|ne( '' ), $customtag.attr.sample|ne( '' ), $customtag.attr.margin|ne( '' ), $customtag.attr.conducted_by|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.method|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--method"><dt>{'Method'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.method}</dd></div>{/if}
{if $customtag.attr.period|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--period"><dt>{'Period'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.period}</dd></div>{/if}
{if $customtag.attr.sample|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--sample"><dt>{'Sample size'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.sample}</dd></div>{/if}
{if $customtag.attr.margin|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--margin"><dt>{'Margin of error'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.margin} {'percentage points'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.conducted_by|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--conducted-by"><dt>{'Conducted by'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.conducted_by}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</aside>{$customtag.assets}
