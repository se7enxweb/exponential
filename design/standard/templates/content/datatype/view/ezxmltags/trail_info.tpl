{* Library tag trail_info (content.ini [trail_info], data family): A hiking or cycling route with length, ascent, duration, difficulty, start and finish.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/trail_info.md). Override per design. *}
<article class="exp-tag exp-tag-trail-info exp-tag-data exp-tag-data--record{if $customtag.attr.difficulty|ne( '' )} exp-tag-trail-info--{$customtag.attr.difficulty}{/if}" data-exp-tag="trail_info"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.length|ne( '' ), $customtag.attr.ascent|ne( '' ), $customtag.attr.hours|ne( '' ), $customtag.attr.start|ne( '' ), $customtag.attr.finish|ne( '' ), $customtag.attr.circular|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.length|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--length"><dt>{'Length'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.length} {'km'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.ascent|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--ascent"><dt>{'Ascent'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.ascent} {'m'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.hours|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--hours"><dt>{'Duration'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.hours} {'h'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.start|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--start"><dt>{'Start'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.start}</dd></div>{/if}
{if $customtag.attr.finish|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--finish"><dt>{'Finish'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.finish}</dd></div>{/if}
{if $customtag.attr.circular|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--circular"><dt>{'Circular'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.circular}{'Yes'|i18n( 'content/customtags' )}{else}{'No'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
