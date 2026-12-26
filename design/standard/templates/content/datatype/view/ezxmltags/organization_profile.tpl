{* Library tag organization_profile (content.ini [organization_profile], data family): The key facts of an organization: legal name, founding year, headquarters, size, sector and registration, marked up as a schema.org Organization.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/organization_profile.md). Override per design. *}
<section class="exp-tag exp-tag-organization-profile exp-tag-data exp-tag-data--record" data-exp-tag="organization_profile"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.legal_name|ne( '' ), $customtag.attr.founded|ne( '' ), $customtag.attr.headquarters|ne( '' ), $customtag.attr.employees|ne( '' ), $customtag.attr.sector|ne( '' ), $customtag.attr.registration|ne( '' ), $customtag.attr.url|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.legal_name|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--legal-name"><dt>{'Legal name'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.legal_name}</dd></div>{/if}
{if $customtag.attr.founded|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--founded"><dt>{'Founded'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.founded}</dd></div>{/if}
{if $customtag.attr.headquarters|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--headquarters"><dt>{'Headquarters'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.headquarters}</dd></div>{/if}
{if $customtag.attr.employees|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--employees"><dt>{'Employees'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.employees}</dd></div>{/if}
{if $customtag.attr.sector|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--sector"><dt>{'Sector'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.sector}</dd></div>{/if}
{if $customtag.attr.registration|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--registration"><dt>{'Registration'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.registration}</dd></div>{/if}
{if $customtag.attr.url|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--url"><dt>{'Website'|i18n( 'content/customtags' )}</dt><dd><a href="{$customtag.attr.url}" rel="noopener">{$customtag.attr.url}</a></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.jsonld}{$customtag.assets}
