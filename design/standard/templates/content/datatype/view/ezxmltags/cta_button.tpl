{* Library tag cta_button (content.ini [cta_button]). A single prominent button that links to the next step.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<p class="exp-tag exp-tag-cta-button exp-cm exp-cm--block exp-tag-cta-button--{$customtag.attr.emphasis} exp-cm--{$customtag.attr.emphasis} exp-tag-cta-button--{$customtag.attr.size} exp-cm--{$customtag.attr.size} exp-tag-cta-button--{$customtag.attr.alignment} exp-cm--{$customtag.attr.alignment}" data-exp-tag="cta_button">
{if $customtag.attr.url|ne( '' )}<a class="exp-cm__action exp-cm__action--{$customtag.attr.emphasis}" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Learn more'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a>{/if}
</p>{$customtag.assets}
