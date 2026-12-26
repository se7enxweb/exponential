{* Shared base template of third-party library tags (Consent=<kind>): the consent facade. The page loads nothing from
   the provider. The button (shown by javascript/customtags/exp-consent-facade.js) loads the frame after the reader
   chose to; the link works without JavaScript. $customtag.consent is false when the address cannot be shown or its
   host is not in [CustomTagSettings] ConsentFrameHosts[]. Every value, the translated texts included
   (expCustomTagConsent::texts()), is escaped already. *}
<figure class="exp-tag exp-tag-consent" data-exp-tag="{$customtag.tag}">
{if $customtag.consent}<div class="exp-tag-consent__placeholder" data-exp-consent-frame="{$customtag.consent.frame}" data-exp-consent-title="{if is_set( $customtag.attr.title )}{$customtag.attr.title}{/if}" data-exp-consent-provider="{$customtag.consent.provider}">
<p class="exp-tag-consent__notice">{$customtag.consent.notice}</p>
<button type="button" class="exp-tag-consent__load" hidden>{$customtag.consent.load}</button>
<a class="exp-tag-consent__link" href="{$customtag.consent.link}" rel="noopener noreferrer">{if and( is_set( $customtag.attr.title ), $customtag.attr.title|ne( '' ) )}{$customtag.attr.title}{else}{$customtag.label}{/if} ({$customtag.consent.provider_name})</a>
</div>{else}<p class="exp-tag-consent__unavailable">{$customtag.consent_unavailable}</p>{/if}
{if $content|trim|ne( '' )}<figcaption class="exp-tag-consent__caption">{$content}</figcaption>{/if}
</figure>{$customtag.assets}{$customtag.jsonld}
