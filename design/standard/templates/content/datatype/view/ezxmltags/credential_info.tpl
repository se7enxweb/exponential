{* Library tag credential_info (content.ini [credential_info], data family): A degree, certificate or badge someone holds, with its issuer, date and an address to verify it.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/credential_info.md). Override per design. *}
<section class="exp-tag exp-tag-credential-info exp-tag-data exp-tag-data--card" data-exp-tag="credential_info"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/EducationalOccupationalCredential">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.category|ne( '' ), $customtag.attr.issuer|ne( '' ), $customtag.attr.issued|ne( '' ), $customtag.attr.expires|ne( '' ), $customtag.attr.verify|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.category|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--category"><dt>{'Kind'|i18n( 'content/customtags' )}</dt><dd itemprop="credentialCategory">{if $customtag.value.category|eq( 'degree' )}{'Degree'|i18n( 'content/customtags' )}{/if}{if $customtag.value.category|eq( 'certificate' )}{'Certificate'|i18n( 'content/customtags' )}{/if}{if $customtag.value.category|eq( 'license' )}{'License'|i18n( 'content/customtags' )}{/if}{if $customtag.value.category|eq( 'badge' )}{'Badge'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
{if $customtag.attr.issuer|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--issuer"><dt>{'Issued by'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.issuer}</dd></div>{/if}
{if $customtag.attr.issued|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--issued"><dt>{'Issued on'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.issued}">{$customtag.value.issued.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.expires|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--expires"><dt>{'Valid until'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.expires}">{$customtag.value.expires.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.verify|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--verify"><dt>{'Verification address'|i18n( 'content/customtags' )}</dt><dd itemprop="url"><a href="{$customtag.attr.verify}" rel="noopener">{$customtag.attr.verify}</a></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
