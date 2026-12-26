{* Library tag heading_group (content.ini [heading_group], family layout): a heading kept together with its tagline or alternative title.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<hgroup class="exp-tag exp-tag-heading-group exp-tag-heading-group--level-{$customtag.attr.level}" data-exp-tag="heading_group"><{$customtag.attr.level} class="exp-tag-heading-group__title">{$customtag.attr.title}</{$customtag.attr.level}><p class="exp-tag-heading-group__tagline">{$customtag.attr.tagline}</p></hgroup>{$customtag.assets}
