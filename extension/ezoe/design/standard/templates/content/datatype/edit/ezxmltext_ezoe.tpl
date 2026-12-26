{default input_handler=$attribute.content.input
         attribute_base='ContentObjectAttribute'
         editorRow=10}

{if gt($attribute.contentclass_attribute.data_int1,1)}
    {set editorRow=$attribute.contentclass_attribute.data_int1}
{/if}

{if $input_handler.is_editor_enabled}
{* Editor engine, from the registry (ezoe.ini [EditorSettings] Engines[]): user preference ezoe_engine, then the
   siteaccess / global EditorEngine, tinymce3 when the choice is unknown. An engine with a template renders itself;
   the built-in TinyMCE 3 editor follows below. *}
{def $ezoe_engine = $input_handler.engine}
{if $ezoe_engine.template}
    {include uri=$ezoe_engine.template
             attribute=$attribute
             input_handler=$input_handler
             attribute_base=$attribute_base
             editorRow=$editorRow}
{else}
<!-- Start editor -->

    {def $layout_settings = $input_handler.editor_layout_settings}

    {run-once}
    {* code that only run once (common for all xml blocks) *}

    {def $plugin_list = ezini('EditorSettings', 'Plugins', 'ezoe.ini',,true() )
         $skin        = ezini('EditorSettings', 'Skin', 'ezoe.ini',,true() )
         $skin_variant = ''
         $content_css_list_temp = ezini('StylesheetSettings', 'EditorCSSFileList', 'design.ini',,true())
         $content_css_list = array()
         $editor_css_list  = array( concat('skins/', $skin, '/ui.css') )
         $ez_locale        = ezini( 'RegionalSettings', 'Locale', 'site.ini')
         $language         = '-'|concat( $ez_locale )
         $dependency_js_list   = array( 'ezoe::i18n::'|concat( $language ) )
         $spell_languages = '+English=en'
         $directionality    = 'ltr'
         $toolbar_alignment = 'left'
    }
    {if ezini_hasvariable( 'EditorSettings', 'SkinVariant', 'ezoe.ini',,true() )}
        {set $skin_variant = ezini('EditorSettings', 'SkinVariant', 'ezoe.ini',,true() )}
    {/if}
    {if ezini_hasvariable( 'EditorSettings', 'Directionality', 'ezoe.ini',,true() )}
        {set $directionality = ezini('EditorSettings', 'Directionality', 'ezoe.ini',,true() )}
    {/if}
    {if ezini_hasvariable( 'EditorSettings', 'ToolbarAlign', 'ezoe.ini',,true() )}
        {set $toolbar_alignment = ezini('EditorSettings', 'ToolbarAlign', 'ezoe.ini',,true() )}
    {/if}
    {if $attribute.language_code|eq( $ez_locale )}
        {def $cur_locale = fetch( 'content', 'locale' )}
        {set $spell_languages = concat( '+', $cur_locale.intl_language_name, '=', $cur_locale.http_locale_code|explode('-')[0])}
        {undef $cur_locale}
    {else}
        {def $cur_locale = fetch( 'content', 'locale' )
             $atr_locale = fetch( 'content', 'locale', hash( 'locale_code', $attribute.language_code ) )}
        {set $spell_languages = concat( '+', $atr_locale.intl_language_name, '=', $atr_locale.http_locale_code|explode('-')[0])}
        {set $spell_languages = concat( $spell_languages, ',', $cur_locale.intl_language_name, '=', $cur_locale.http_locale_code|explode('-')[0])}
        {undef $cur_locale $atr_locale}
    {/if}

    {if $skin_variant}
        {set $editor_css_list = $editor_css_list|append( concat('skins/', $skin, '/ui_', $skin_variant, '.css') )}
    {/if}

    {foreach $content_css_list_temp as $css}
        {set $content_css_list = $content_css_list|append( $css|explode( '<skin>' )|implode( $skin ) )}
    {/foreach}

    {* ezoe.ini [EditorSettings] CustomTagControls=enabled: the custom tag controls plugin and its bar's stylesheet *}
    {def $custom_tag_controls = $input_handler.custom_tag_controls_enabled}
    {if and( $custom_tag_controls, $plugin_list|contains( 'exp_customtag_controls' )|not )}
        {set $plugin_list = $plugin_list|append( 'exp_customtag_controls' )}
    {/if}
    {if $custom_tag_controls}
        {ezcss_require( 'ezoe_customtags.css' )}
    {/if}

    {* ezoe.ini [EditorSettings] CustomTagCatalog: the shared custom tag catalog (exp_customtag_catalog plugin) *}
    {def $custom_tag_catalog = ezini( 'EditorSettings', 'CustomTagCatalog', 'ezoe.ini',,true() )|ne( 'disabled' )}
    {if and( $custom_tag_catalog, $plugin_list|contains( 'exp_customtag_catalog' )|not )}
        {set $plugin_list = $plugin_list|append( 'exp_customtag_catalog' )}
    {/if}

    {foreach $plugin_list as $plugin}
        {set $dependency_js_list = $dependency_js_list|append( concat( 'plugins/', $plugin|trim, '/editor_plugin.js' ))}
    {/foreach}

    <!-- Load TinyMCE code -->
    {ezscript_require( 'ezjsc::jquery' )}
    <script id="tinymce_script_loader" type="text/javascript" src={"javascript/tiny_mce_jquery.js"|ezdesign} charset="utf-8"></script>
    {ezscript( $dependency_js_list )}
    <!-- Init TinyMCE script -->
    <script type="text/javascript">
    var eZOeAttributeSettings, eZOeGlobalSettings = {ldelim}
        mode : "none",
        theme : "ez",
        width : '100%',
        language : '{$language}',
        skin : '{$skin}',
        skin_variant : '{$skin_variant}',
        plugins : "-{$plugin_list|implode(',-')}",
        directionality : '{$directionality}',
        theme_advanced_buttons2 : "",
        theme_advanced_buttons3 : "",
        theme_advanced_blockformats : "p,pre,h1,h2,h3,h4,h5,h6",// removes address tag, not suppored by ezxml
        theme_advanced_path_location : false,// ignore, use theme_advanced_statusbar_location
        theme_advanced_statusbar_location : "bottom",// correct value set by layout code bellow pr attribute
        theme_advanced_toolbar_location : "top",// correct value set by layout code bellow pr attribute
        theme_advanced_toolbar_align : "{$toolbar_alignment}",
        theme_advanced_toolbar_floating : true,
        theme_advanced_resize_horizontal : false,
        theme_advanced_resizing : true,
        valid_elements : "-strong/b[class|customattributes],-em/i[class|customattributes],span[id|type|class|title|customattributes|align|style|view|inline|alt],sub[class|type|customattributes|align],sup[class|type|customattributes|align],u[class|type|customattributes|align],pre[class|title|customattributes],ol[class|customattributes],ul[class|customattributes],li[class|customattributes],a[href|name|target|view|title|class|id|customattributes],p[class|customattributes|align|style],img[id|type|class|title|customattributes|align|style|view|inline|alt|src],table[class|border|width|id|title|customattributes|ezborder|bordercolor|align|style],tr[class|customattributes],th[class|width|rowspan|colspan|customattributes|align|style],td[class|width|rowspan|colspan|customattributes|align|style],div[id|type|class|title|customattributes|align|style|view|inline|alt],h1[class|customattributes|align|style],h2[class|customattributes|align|style],h3[class|customattributes|align|style],h4[class|customattributes|align|style],h5[class|customattributes|align|style],h6[class|customattributes|align|style],br",
        valid_child_elements : "a[%itrans_na],table[tr],tr[td|th],ol/ul[li],h1/h2/h3/h4/h5/h6/pre/strong/b/p/em/i/u/span/sub/sup/li[%itrans|#text]div/pre/td/th[%btrans|%itrans|#text]",
        // cleanup : false,
        // cleanup_serializer : 'xml',
        // entity_encoding : 'raw',
        entities : '160,nbsp', // We need to transform nonbreaking white space to encoded form, all other charthers as stored in raw unicode form.
        // remove_linebreaks : false,
        // apply_source_formatting : false,
        fix_list_elements : true,
        fix_table_elements : true,
        convert_urls : false,
        inline_styles : false,
        tab_focus : ':prev,:next',
        theme_ez_xml_alias_list : {$input_handler.json_xml_tag_alias},
        {if $custom_tag_controls}
        ez_custom_tags : {json_encode( $input_handler.custom_tag_definitions )},
        {/if}
        theme_ez_editor_css : '{ezcssfiles( $editor_css_list, 3, true() )|implode(',')}',
        theme_ez_content_css : '{ezcssfiles( $content_css_list, 3, true() )|implode(',')}',
        theme_ez_statusbar_open_dialog : {cond( ezini('EditorSettings', 'TagPathOpenDialog', 'ezoe.ini',,true())|eq('enabled'), 'true', 'false' )},
        popup_css : {concat("stylesheets/skins/", $skin, "/dialog.css")|ezdesign},
        //popup_css_add : {"stylesheets/core.css"|ezdesign},
        gecko_spellcheck : true,
        object_resizing : false,//disable firefox inline image/table resizing
        table_inline_editing : true, // table edit controlls in gecko
        save_enablewhendirty : true,
        ez_root_url : {'/'|ezroot},
        ez_extension_url : {'/ezoe/'|ezurl},
        ez_js_url : {'/extension/ezoe/design/standard/javascript/'|ezroot},
        /* Used by language pack / plugin url fixer bellow, do not change */
        ez_tinymce_url : {'javascript/tiny_mce.js'|ezdesign},
        ez_contentobject_id : {$attribute.contentobject_id},
        ez_contentobject_version : {$attribute.version},
        ez_form_token: "@$ezxFormToken@",
        ez_customtag_catalog : {ldelim}
            "enabled": {cond( $custom_tag_catalog, 'true', 'false' )},
            "script": {json_encode( 'javascript/customtags/exp-customtag-catalog.js'|ezdesign( 'no' ) )},
            "stylesheet": {json_encode( 'stylesheets/customtags/exp-customtag-catalog.css'|ezdesign( 'no' ) )},
            "preview_stylesheet": {json_encode( 'stylesheets/customtags/exp-customtag-preview.css'|ezdesign( 'no' ) )},
            "ezjscore_url": {json_encode( '/ezjscore/'|ezurl( 'no' ) )},
            "slash_insert": {cond( ezini( 'EditorSettings', 'CustomTagSlashInsert', 'ezoe.ini',,true() )|ne( 'disabled' ), 'true', 'false' )}
        {rdelim},
        spellchecker_rpc_url : {'/ezoe/spellcheck_rpc'|ezurl},
        spellchecker_languages : '{$spell_languages}',
        paste_text_linebreaktype : "br",
        paste_preprocess : function(pl, o) {ldelim}
            var ed = pl.editor, uid, elt, prev, bm;

            // Strip <a> HTML tags from clipboard content (Happens on Internet Explorer)
            o.content = o.content.replace( /(\s[a-z]+=")<a\s[^>]+>([^<]+)<\/a>/gi, '$1$2' );
            // Strip namespaced tags, avoids issues with Word's "Smart Tags"
            o.content = o.content.replace(/<\/?[^<>\s]+:[^<>]+>/g, '');

            {literal}
            // Workaround for https://jira.ez.no/browse/EZP-21903
            // http://www.tinymce.com/develop/bugtracker_view.php?id=6483
            if ( tinymce.isWebKit ) {
                uid = tinymce.DOM.uniqueId();
                ed.focus();
                bm = ed.selection.getBookmark();
                ed.execCommand('mceInsertContent', false, '<span id="' + uid + '"></span>');
                elt = ed.getDoc().getElementById(uid);

                if ( !elt.nextSibling || elt.nextSibling.nodeValue === "" ) {
                    // we are at the end of the line
                    // if it ends with only a non break space, we transform it into a normal space
                    prev = elt.previousSibling;

                    if ( prev && prev.nodeType === 3 && !prev.nodeValue.match(/ \u00a0$/) ) {
                        prev.nodeValue = prev.nodeValue.replace(/\u00a0$/, ' ');
                    }
                }
                ed.dom.remove(elt);
                ed.selection.moveToBookmark(bm);
            }
            {/literal}
        {rdelim},
        paste_postprocess: function(pl, o) {ldelim}
            // removes \n after <br>, this is for paste of text
            // with soft carriage return from Word in Firefox
            // see issue http://issues.ez.no/18702
            o.node.innerHTML = o.node.innerHTML.replace(/<br\s?.*\/?>\n/gi,'<br>'); 
            {literal}
            if (
                pl.editor.pasteAsPlainText
                && o.node.childNodes.length === 1
                && o.node.firstChild.tagName
                && o.node.firstChild.tagName.toLowerCase() === 'pre'
            ) {
                o.node.innerHTML = o.node.firstChild.innerHTML.replace(/\n/g, "<br>");
            }
            {/literal}
        {rdelim}

    {rdelim};

    {literal}

    // make sure TinyMCE doesn't try to load language pack
    // and set urls for plugins so their dialogs work correctly
    (function(){
        var uri = document.location.protocol + '//' + document.location.host + eZOeGlobalSettings.ez_tinymce_url, tps = eZOeGlobalSettings.plugins.split(','), pm = tinymce.PluginManager, tp;
        tinymce.ScriptLoader.markDone( uri.replace( 'tiny_mce', 'langs/' + eZOeGlobalSettings.language ) );
        for (var i = 0, l = tps.length; i < l; i++)
        {
            tp = tps[i].slice(1);
            pm.urls[ tp ] = uri.replace( 'tiny_mce.js', 'plugins/' + tp );
        }
    }())

    tinyMCE.init( eZOeGlobalSettings );

    function eZOeToggleEditor( id, settings )
    {
        var el = document.getElementById( id );
        if ( el )
        {
            if ( tinyMCE.getInstanceById( id ) == null )
                //tinyMCE.execCommand('mceAddControl', false, id);
                new tinymce.Editor(id, settings).render();
            else
                tinyMCE.execCommand( 'mceRemoveControl', false, id );
        }
    }

    {/literal}
    </script>
    {/run-once}



    {* lang and dir="rtl" of a text in a right-to-left content language, nothing for a left-to-right one *}
    {set-block variable=exp_text_attrs}{include uri='design:parts/exp_content_direction.tpl' exp_locale_code=$attribute.language_code}{/set-block}
    <div class="oe-window">
        <textarea class="box" id="{$attribute_base}_data_text_{$attribute.id}" name="{$attribute_base}_data_text_{$attribute.id}" cols="88" rows="{$editorRow}" aria-label="{$attribute.contentclass_attribute.name|wash}" data-exp-customtag-field="{concat( $attribute.object.class_identifier, '/', $attribute.contentclass_attribute.identifier )|wash}"{$exp_text_attrs}>{$input_handler.input_xml}</textarea>
    </div>

    <div class="block">
        {if $input_handler.can_disable}
            <input class="button{if $layout_settings['buttons']|contains('disable')} hide{/if}" type="submit" name="CustomActionButton[{$attribute.id}_disable_editor]" value="{'Disable editor'|i18n('design/standard/content/datatype')}" />
        {/if}
        {include uri='design:content/datatype/edit/ezxmltext_ezoe_engine_switch.tpl' attribute=$attribute input_handler=$input_handler}
        <script type="text/javascript">
        eZOeAttributeSettings = eZOeGlobalSettings;
        eZOeAttributeSettings['ez_attribute_id'] = {$attribute.id};
        eZOeAttributeSettings['theme_advanced_buttons1'] = "{$layout_settings['buttons']|implode(',')}";
        eZOeAttributeSettings['theme_advanced_statusbar_location'] = "{$layout_settings['path_location']}";
        eZOeAttributeSettings['theme_advanced_toolbar_location'] = "{$layout_settings['toolbar_location']}";
        // right to left for a text in a right-to-left content language, else the default of ezoe.ini
        if ( !( 'exp_default_directionality' in eZOeGlobalSettings ) ) eZOeGlobalSettings['exp_default_directionality'] = eZOeGlobalSettings['directionality'];
        eZOeAttributeSettings['directionality'] = {if $exp_text_attrs|ne( '' )}'rtl'{else}eZOeGlobalSettings['exp_default_directionality']{/if};

        eZOeToggleEditor( '{$attribute_base}_data_text_{$attribute.id}', eZOeAttributeSettings );
        </script>
        {undef $exp_text_attrs}
    </div>
<!-- End editor -->
{/if}
{undef $ezoe_engine}
{else}
    {* Require jQuery even when disabled to make sure user don't get cache issues when they enable editor; only for the
       built-in TinyMCE 3 (the engine without a template of its own), the one that runs on jQuery. TinyMCE 8 and
       Tiptap bring their own scripts and need none. *}
    {if $input_handler.engine.template|not}
        {ezscript_require( 'ezjsc::jquery' )}
    {/if}
    {let aliased_handler=$input_handler.aliased_handler}
    {include uri=concat("design:content/datatype/edit/",$aliased_handler.edit_template_name,".tpl") input_handler=$aliased_handler}
    <input class="button" type="submit" name="CustomActionButton[{$attribute.id}_enable_editor]" value="{'Enable editor'|i18n('design/standard/content/datatype')}" /><br>
    {/let}
{/if}
{/default}
