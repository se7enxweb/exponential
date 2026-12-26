{* Library tag dataset (content.ini [dataset], data family): Describes a published dataset with its license, coverage, version and keywords, marked up as a schema.org Dataset.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/dataset.md). Override per design. *}
<article class="exp-tag exp-tag-dataset exp-tag-data exp-tag-data--record" data-exp-tag="dataset"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.publisher|ne( '' ), $customtag.attr.license|ne( '' ), $customtag.attr.temporal|ne( '' ), $customtag.attr.spatial|ne( '' ), $customtag.attr.version|ne( '' ), $customtag.attr.modified|ne( '' ), $customtag.attr.keywords|ne( '' ), $customtag.attr.url|ne( '' ), $customtag.attr.free|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.publisher|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--publisher"><dt>{'Publisher'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.publisher}</dd></div>{/if}
{if $customtag.attr.license|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--license"><dt>{'License address'|i18n( 'content/customtags' )}</dt><dd><a href="{$customtag.attr.license}" rel="noopener">{$customtag.attr.license}</a></dd></div>{/if}
{if $customtag.attr.temporal|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--temporal"><dt>{'Time covered'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.temporal}</dd></div>{/if}
{if $customtag.attr.spatial|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--spatial"><dt>{'Area covered'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.spatial}</dd></div>{/if}
{if $customtag.attr.version|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--version"><dt>{'Version'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.version}</dd></div>{/if}
{if $customtag.attr.modified|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--modified"><dt>{'Last updated'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.modified}">{$customtag.value.modified.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.keywords|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--keywords"><dt>{'Keywords'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.keywords}</dd></div>{/if}
{if $customtag.attr.url|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--url"><dt>{'Landing page'|i18n( 'content/customtags' )}</dt><dd><a href="{$customtag.attr.url}" rel="noopener">{$customtag.attr.url}</a></dd></div>{/if}
{if $customtag.attr.free|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--free"><dt>{'Free to use'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.free}{'Yes'|i18n( 'content/customtags' )}{else}{'No'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
