{* Library tag language_info (content.ini [language_info], data family): The key facts of a language: family, speakers, script, where it is spoken and its ISO code, marked up as a schema.org Language.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/language_info.md). Override per design. *}
<section class="exp-tag exp-tag-language-info exp-tag-data exp-tag-data--card" data-exp-tag="language_info"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/Language">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.native|ne( '' ), $customtag.attr.family|ne( '' ), $customtag.attr.speakers|ne( '' ), $customtag.attr.script|ne( '' ), $customtag.attr.spoken_in|ne( '' ), $customtag.attr.iso|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.native|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--native"><dt>{'Native name'|i18n( 'content/customtags' )}</dt><dd itemprop="alternateName">{$customtag.attr.native}</dd></div>{/if}
{if $customtag.attr.family|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--family"><dt>{'Family'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.family}</dd></div>{/if}
{if $customtag.attr.speakers|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--speakers"><dt>{'Speakers'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.speakers}</dd></div>{/if}
{if $customtag.attr.script|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--script"><dt>{'Script'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.script}</dd></div>{/if}
{if $customtag.attr.spoken_in|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--spoken-in"><dt>{'Spoken in'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.spoken_in}</dd></div>{/if}
{if $customtag.attr.iso|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--iso"><dt>{'ISO 639 code'|i18n( 'content/customtags' )}</dt><dd itemprop="identifier">{$customtag.attr.iso}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
