{* Library tag endorsement (content.ini [endorsement]). A recommendation by an expert or known person, with photo and role.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<figure class="exp-tag exp-tag-endorsement exp-cm exp-cm--block" data-exp-tag="endorsement">
{if $customtag.attr.image|ne( '' )}<img class="exp-cm__image" src="{$customtag.attr.image}" alt="{$customtag.attr.alt}" loading="lazy" decoding="async">{/if}
{if $customtag.attr.quote|ne( '' )}<blockquote class="exp-cm__quote"><p>{$customtag.attr.quote|nl2br}</p></blockquote>{/if}
{if or( $customtag.attr.author|ne( '' ), $customtag.attr.job_title|ne( '' ) )}<figcaption class="exp-cm__attribution">{if $customtag.attr.author|ne( '' )}<span class="exp-cm__author">{$customtag.attr.author}</span>{/if}{if $customtag.attr.job_title|ne( '' )}, <span class="exp-cm__job-title">{$customtag.attr.job_title}</span>{/if}</figcaption>{/if}
</figure>{$customtag.assets}
