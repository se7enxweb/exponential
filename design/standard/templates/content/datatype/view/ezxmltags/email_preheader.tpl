{* Library tag email_preheader (content.ini [email_preheader]). The hidden preview text of a newsletter that mail programs show after the subject.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-email-preheader exp-cm__preheader" data-exp-tag="email_preheader" hidden>{$customtag.attr.text}</div>{$customtag.assets}
