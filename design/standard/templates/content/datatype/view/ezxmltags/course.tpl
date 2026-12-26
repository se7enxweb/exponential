{* Library tag course (content.ini [course], data family): A course with its provider, code, level, duration, language and price, marked up as a schema.org Course.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/course.md). Override per design. *}
<article class="exp-tag exp-tag-course exp-tag-data exp-tag-data--record" data-exp-tag="course"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.provider|ne( '' ), $customtag.attr.code|ne( '' ), $customtag.attr.level|ne( '' ), $customtag.attr.hours|ne( '' ), $customtag.attr.language|ne( '' ), $customtag.attr.mode|ne( '' ), $customtag.attr.price|ne( '' ), $customtag.attr.url|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.provider|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--provider"><dt>{'Provider'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.provider}</dd></div>{/if}
{if $customtag.attr.code|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--code"><dt>{'Course code'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.code}</dd></div>{/if}
{if $customtag.attr.level|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--level"><dt>{'Level'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.level|eq( '' )}{'Any'|i18n( 'content/customtags' )}{/if}{if $customtag.value.level|eq( 'beginner' )}{'Beginner'|i18n( 'content/customtags' )}{/if}{if $customtag.value.level|eq( 'intermediate' )}{'Intermediate'|i18n( 'content/customtags' )}{/if}{if $customtag.value.level|eq( 'expert' )}{'Expert'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
{if $customtag.attr.hours|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--hours"><dt>{'Hours of study'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.hours} {'h'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.language|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--language"><dt>{'Language'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.language}</dd></div>{/if}
{if $customtag.attr.mode|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--mode"><dt>{'Mode'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.mode|eq( 'onsite' )}{'On site'|i18n( 'content/customtags' )}{/if}{if $customtag.value.mode|eq( 'online' )}{'Online'|i18n( 'content/customtags' )}{/if}{if $customtag.value.mode|eq( 'blended' )}{'Blended'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
{if $customtag.attr.price|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--price"><dt>{'Price'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.price}</dd></div>{/if}
{if $customtag.attr.url|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--url"><dt>{'Registration'|i18n( 'content/customtags' )}</dt><dd><a href="{$customtag.attr.url}" rel="noopener">{$customtag.attr.url}</a></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
