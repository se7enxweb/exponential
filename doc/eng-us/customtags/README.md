# The custom tags

The library custom tags of the kernel, one page each. Every page shows the definition, the stored rich text form
(ezxml), the tag typed by hand with the message of an invalid value, the online editor's dialog, and the output of
web, e-mail, print and the API. How tags are defined: [Custom tag definition reference](../reference/custom-tag-definition.md);
what the library is: [The custom tag library](../features/6.0/custom-tag-library.md).

| Tag | Family | What it is |
| --- | --- | --- |
| [Collapsible section](collapsible_section.md) (`collapsible_section`) | layout | A section the reader opens and closes; also renders the Jumper extension's `Ausklappbarer_Textabschnitt`. |
| [Callout](callout.md) (`callout`) | layout | A highlighted tip, warning or other note. |
| [Video player](video_player.md) (`video_player`) | media | A YouTube or Vimeo video behind the consent facade. |
| [Columns](columns.md) (`columns`) | layout | Content side by side in two to six columns that stack on small screens. |
| [Column](column.md) (`column`) | layout | One column of a columns layout. |
| [Grid](grid.md) (`grid`) | layout | A responsive grid that fits as many cells in a row as the width allows. |
| [Grid cell](grid_cell.md) (`grid_cell`) | layout | A cell of a grid that can span several columns or rows. |
| [Stack](stack.md) (`stack`) | layout | Blocks one below the other with an even space between them. |
| [Cluster](cluster.md) (`cluster`) | layout | Small items in a row that wrap onto the next line when space runs out. |
| [Switcher](switcher.md) (`switcher`) | layout | Equal parts in one row that switch to one column below a chosen width. |
| [Sidebar layout](sidebar_layout.md) (`sidebar_layout`) | layout | A narrow side part next to a wide main part; the first block inside is the side part. |
| [Media object](media_object.md) (`media_object`) | layout | A picture or icon beside a block of text; the first block inside is the media part. |
| [Aside box](aside_box.md) (`aside_box`) | layout | Related content beside the main text, such as background or a side story. |
| [Content width](content_width.md) (`content_width`) | layout | Limits the line length of a passage to a comfortable reading width. |
| [Full-width band](full_bleed.md) (`full_bleed`) | layout | A band that runs across the full width of the window, outside the text column. |
| [Centered block](centered_block.md) (`centered_block`) | layout | A narrower block centered in the text column, for a short statement or a call to read on. |
| [Inset block](inset_block.md) (`inset_block`) | layout | Indents a passage from both sides to set it apart from the surrounding text. |
| [Spacer](spacer.md) (`spacer`) | layout | Empty vertical space between two blocks. |
| [Divider](divider.md) (`divider`) | layout | A horizontal line that separates two parts of the text, with an optional label. |
| [Section break](section_break.md) (`section_break`) | layout | A decorative break, such as three asterisks, that marks a change of scene or topic. |
| [Panel](panel.md) (`panel`) | layout | A framed box that groups related content. |
| [Card](card.md) (`card`) | layout | A self-contained card with a heading and text, optionally linked as a whole. |
| [Float box](float_box.md) (`float_box`) | layout | A box beside which the following text flows, on the left or the right. |
| [End text flow](clear_float.md) (`clear_float`) | layout | Ends the flow of text around a floated box, so the next block starts below it. |
| [Line break](line_break.md) (`line_break`) | layout | Forces a line break inside a paragraph. |
| [Text columns](text_columns.md) (`text_columns`) | layout | Flows a long passage over several newspaper-style columns. |
| [Column break](column_break.md) (`column_break`) | layout | Starts a new column inside text columns. |
| [Scrolling row](scroll_row.md) (`scroll_row`) | layout | A row of items that scrolls sideways when it is wider than the page. |
| [Scroll box](scroll_box.md) (`scroll_box`) | layout | A box of limited height whose content scrolls, for long lists or legal text. |
| [Sticky block](sticky_block.md) (`sticky_block`) | layout | A block that stays in view at the top or bottom while the reader scrolls past its section. |
| [Named section](content_section.md) (`content_section`) | layout | A section with its own heading that screen readers list as a region. |
| [Tinted section](tinted_section.md) (`tinted_section`) | layout | A section on a colored background to set it apart. |
| [Cover block](cover_block.md) (`cover_block`) | layout | A tall block whose content is centered vertically, for an opening statement. |
| [Output visibility](output_visibility.md) (`output_visibility`) | layout | Shows a passage only on the web, only in e-mail or only in print, or hides it in one of them. |
| [Screen size visibility](responsive_visibility.md) (`responsive_visibility`) | layout | Shows a passage only on small or only on large screens. |
| [Keep together](keep_together.md) (`keep_together`) | layout | Keeps a block on one printed page and in one column instead of splitting it. |
| [Tabs](tabs.md) (`tabs`) | layout | Panels of content of which the reader sees one at a time, chosen by tabs. |
| [Tab panel](tab_panel.md) (`tab_panel`) | layout | One panel of a tabs tag; its title becomes the tab. |
| [Accordion](accordion.md) (`accordion`) | layout | A group of collapsible items, optionally with only one open at a time. |
| [Accordion item](accordion_item.md) (`accordion_item`) | layout | One collapsible item of an accordion. |
| [Collapsible on small screens](responsive_collapsible.md) (`responsive_collapsible`) | layout | A section that is open on large screens and collapsed behind its summary on small ones. |
| [Read more](read_more.md) (`read_more`) | layout | Shows the first lines of a long passage and the rest after the reader asks for it. |
| [Dialog box](dialog_box.md) (`dialog_box`) | layout | Content that opens in a dialog window from a button, such as terms or a longer explanation. |
| [Icon box](icon_box.md) (`icon_box`) | layout | A short text with a heading and a symbol above it, for features or key points. |
| [Progress steps](progress_steps.md) (`progress_steps`) | layout | Shows which step of a multi-part guide or process the reader is on. |
| [Scroll reveal](scroll_reveal.md) (`scroll_reveal`) | layout | Fades or slides a block into view as the reader scrolls to it, unless the reader prefers less motion. |
| [Back to top](back_to_top.md) (`back_to_top`) | layout | A link that takes the reader back to the top of the page. |
| [Jump links](jump_links.md) (`jump_links`) | layout | A short list of links to sections further down the page. |
| [Table of contents](table_of_contents.md) (`table_of_contents`) | layout | A list of the headings of the text, made on the server, with links to each. |
| [Reading progress](reading_progress.md) (`reading_progress`) | layout | A thin bar at the top of the window that shows how far the reader has scrolled through the text. |
| [Print button](print_link.md) (`print_link`) | layout | A button that opens the print dialog of the browser for the page. |
| [Key takeaway](key_takeaway.md) (`key_takeaway`) | layout | The one point the reader should remember, set apart from the text. |
| [Summary](summary_box.md) (`summary_box`) | layout | A short summary of a long text, placed at its start or end. |
| [Abstract](abstract.md) (`abstract`) | layout | The abstract of a paper or report. |
| [Lead paragraph](lead_paragraph.md) (`lead_paragraph`) | layout | The opening paragraph of an article, set larger than the body text. |
| [Pull quote](pull_quote.md) (`pull_quote`) | layout | A striking sentence from the text, repeated in large type to catch the eye. |
| [Epigraph](epigraph.md) (`epigraph`) | layout | A short quotation at the start of a text or chapter that sets its theme. |
| [Side note](sidenote.md) (`sidenote`) | layout | A short remark beside the text that the reader may skip. |
| [Footnote](footnote.md) (`footnote`) | layout | A note to a passage, gathered as a numbered list at the end of the text. |
| [Footnote list](footnote_list.md) (`footnote_list`) | layout | The place where the footnotes of the text are listed. |
| [Editor's note](editor_note.md) (`editor_note`) | layout | A note from the editors about the text, its context or how it was made. |
| [Update](update_notice.md) (`update_notice`) | layout | A dated notice that the text was updated, with what changed. |
| [Disclaimer](disclaimer.md) (`disclaimer`) | layout | A disclaimer or legal notice that limits what the text promises. |
| [Content warning](content_warning.md) (`content_warning`) | layout | Hides distressing content behind a warning that the reader opens deliberately. |
| [Version note](version_note.md) (`version_note`) | layout | Marks in which version something was added, changed, deprecated or removed. |
| [Before you begin](prerequisite_box.md) (`prerequisite_box`) | layout | What the reader needs before starting a guide: knowledge, tools or access. |
| [Learning objectives](objectives.md) (`objectives`) | layout | What the reader will be able to do after the lesson or guide. |
| [Example](example_box.md) (`example_box`) | layout | A worked example that illustrates the text around it. |
| [Exercise](exercise.md) (`exercise`) | layout | A task for the reader to practise what was explained. |
| [Solution](exercise_solution.md) (`exercise_solution`) | layout | The solution to an exercise, hidden until the reader opens it. |
| [Do and don't](do_dont.md) (`do_dont`) | layout | A pair of guidelines that contrasts what to do with what to avoid. |
| [Guideline](guideline.md) (`guideline`) | layout | One recommendation marked as do, don't or caution. |
| [Pros and cons](pros_cons.md) (`pros_cons`) | layout | Advantages and disadvantages side by side. |
| [Pros or cons list](pro_con_list.md) (`pro_con_list`) | layout | The list of advantages or of disadvantages in a pros and cons tag. |
| [Background](background_box.md) (`background_box`) | layout | Context the reader needs to understand the story, such as earlier events. |
| [Plain language summary](plain_language_summary.md) (`plain_language_summary`) | layout | A summary of the text in plain, easy words for readers who need it. |
| [Speakable section](speakable_section.md) (`speakable_section`) | layout | Marks the passage that voice assistants should read out, as schema.org speakable content. |
| [Fact check](fact_check.md) (`fact_check`) | layout | Checks a claim and states the verdict, with schema.org ClaimReview data. |
| [Requirement](requirement_item.md) (`requirement_item`) | layout | A numbered requirement of a specification with its priority. |
| [User story](user_story.md) (`user_story`) | layout | A requirement written from the user's view: who wants what, and why. |
| [Problem and solution](problem_solution.md) (`problem_solution`) | layout | A troubleshooting entry: the problem, its cause and the fix. |
| [Change entry](change_entry.md) (`change_entry`) | layout | One entry of a change log: added, updated, removed, renamed, fixed or security. |
| [Theorem](theorem.md) (`theorem`) | layout | A theorem, lemma, corollary, proposition, definition or conjecture in a mathematical text. |
| [Proof](proof.md) (`proof`) | layout | The proof of a theorem, ended with the end-of-proof mark. |
| [Clause](clause.md) (`clause`) | layout | A numbered clause of a contract, policy or statute. |
| [Memo header](memo_header.md) (`memo_header`) | layout | The header of a memo: to, from, date and subject. |
| [Signature](signature_block.md) (`signature_block`) | layout | The closing of a letter or statement with name, role, place and date. |
| [Postscript](postscript.md) (`postscript`) | layout | A postscript after the end of a letter or message. |
| [Book section](book_section.md) (`book_section`) | layout | A front or back part of a book or long document, such as preface, appendix or colophon. |
| [Chapter opener](chapter_opener.md) (`chapter_opener`) | layout | The opening of a chapter with its number, title and subtitle. |
| [Reflection prompt](reflection_prompt.md) (`reflection_prompt`) | layout | A question that invites the reader to stop and think about what they read. |
| [Time estimate](time_estimate.md) (`time_estimate`) | layout | How long a task or guide takes, such as "15 min". |
| [Audience label](audience_label.md) (`audience_label`) | layout | Says who a passage is for, such as "For administrators". |
| [Platform label](platform_label.md) (`platform_label`) | layout | Says on which system a passage applies, such as Linux, Windows or macOS. |
| [See also](see_also.md) (`see_also`) | layout | Links to related pages or sources at the end of a section. |
| [Long description](long_description.md) (`long_description`) | layout | A full text description of a complex chart or diagram, for readers who cannot see it. |
| [Flashcard](flashcard.md) (`flashcard`) | layout | A card with a question on the front and the answer on the back, for learning. |
| [Steps](steps.md) (`steps`) | layout | Numbered instructions that the reader follows in order. |
| [Step](step.md) (`step`) | layout | One step of a steps tag, with an optional short title. |
| [Checklist](checklist.md) (`checklist`) | layout | A list of items with a mark for each that is done. |
| [Checklist item](checklist_item.md) (`checklist_item`) | layout | One item of a checklist, done or open. |
| [Marker list](marker_list.md) (`marker_list`) | layout | A bulleted list with a chosen marker, such as check marks, arrows or stars. |
| [Marker list item](marker_item.md) (`marker_item`) | layout | One item of a marker list. |
| [Definition list](definition_list.md) (`definition_list`) | layout | Terms with their explanations, such as settings with what they do. |
| [Definition](definition_item.md) (`definition_item`) | layout | One term and its explanation in a definition list. |
| [Reference list](reference_list.md) (`reference_list`) | layout | The list of sources a text cites. |
| [Reference](reference_item.md) (`reference_item`) | layout | One source in a reference list, which citations can link to. |
| [Citation](citation.md) (`citation`) | layout | A short in-text reference, such as [1] or (Smith 2020), that links to an entry of the reference list. |
| [Tree list](tree_list.md) (`tree_list`) | layout | A nested list drawn as a tree, such as a folder structure or a hierarchy. |
| [Ranked list](ranked_list.md) (`ranked_list`) | layout | A ranking of items with large numbers, counting up or down. |
| [Ranked item](ranked_item.md) (`ranked_item`) | layout | One item of a ranked list, with its own heading. |
| [Process flow](process_flow.md) (`process_flow`) | layout | The stages of a process shown in a row with arrows between them. |
| [Process stage](process_stage.md) (`process_stage`) | layout | One stage of a process flow. |
| [Numbered outline](numbered_outline.md) (`numbered_outline`) | layout | A nested list numbered in legal or outline style, such as 1.1.2 or I. A. 1. |
| [Inline list](separated_list.md) (`separated_list`) | layout | A short list shown on one line with separators, such as "Home · About · Contact". |
| [Code block](code_block.md) (`code_block`) | layout | Program code shown in a fixed-width font, with its language, a file name and a copy button. |
| [Inline code](inline_code.md) (`inline_code`) | layout | A short piece of code, a command or an identifier inside a sentence. |
| [Terminal session](terminal_session.md) (`terminal_session`) | layout | Commands typed in a terminal and their output, with a prompt before each command. |
| [Code changes](diff_block.md) (`diff_block`) | layout | Changes to a file as a diff, with added and removed lines marked. |
| [Code group](code_group.md) (`code_group`) | layout | The same example in several languages or variants, shown one at a time by tabs. |
| [Code walkthrough](code_walkthrough.md) (`code_walkthrough`) | layout | Code next to its explanation, so the reader can follow both at once. |
| [Program output](code_output.md) (`code_output`) | layout | The output a program or command produced, set apart from the code. |
| [Command synopsis](command_synopsis.md) (`command_synopsis`) | layout | The syntax of a command with its options and arguments. |
| [Parameter](parameter_item.md) (`parameter_item`) | layout | One parameter, option or setting with its type, default and meaning. |
| [Expected result](expected_result.md) (`expected_result`) | layout | What the reader should see after a step, so they can check they got it right. |
| [Next steps](next_steps.md) (`next_steps`) | layout | Where to go from here: follow-up tasks and further guides at the end of a text. |
| [Safety notice](safety_notice.md) (`safety_notice`) | layout | A hazard notice with a signal word, the hazard, its consequence and how to avoid it. |
| [Change log](change_log.md) (`change_log`) | layout | A list of changes grouped by version, newest first. |
| [Preformatted text](preformatted.md) (`preformatted`) | layout | Text whose spaces and line breaks are kept exactly, such as text art or aligned columns. |
| [Verse](verse.md) (`verse`) | layout | A poem or song lyrics with their line breaks and indents kept. |
| [Lyrics with chords](chord_lyrics.md) (`chord_lyrics`) | layout | Song lyrics with chord names above the words, kept in their columns. |
| [Dialogue](dialogue.md) (`dialogue`) | layout | A conversation or interview, line by line, with the name of each speaker. |
| [Speaker line](speaker_line.md) (`speaker_line`) | layout | What one speaker says in a dialogue. |
| [Stage direction](stage_direction.md) (`stage_direction`) | layout | A stage direction or action note in a script, set apart from the spoken words. |
| [Scene heading](scene_heading.md) (`scene_heading`) | layout | The heading of a scene in a script, such as "INT. KITCHEN – DAY". |
| [Keyboard key](keyboard_key.md) (`keyboard_key`) | layout | A key or key combination the reader presses, such as Ctrl+C. |
| [Sample output](sample_output.md) (`sample_output`) | layout | A short piece of program output inside a sentence. |
| [User input](user_input.md) (`user_input`) | layout | Text the reader types in exactly as written. |
| [Variable](variable_name.md) (`variable_name`) | layout | The name of a variable in a formula or in code. |
| [Placeholder](placeholder_text.md) (`placeholder_text`) | layout | A placeholder the reader replaces with their own value, such as your-domain. |
| [Menu path](menu_path.md) (`menu_path`) | layout | A path through menus or tabs of a program, such as Setup > Custom tags. |
| [Interface label](gui_label.md) (`gui_label`) | layout | The exact name of a button, field or other element on screen. |
| [Input action](input_action.md) (`input_action`) | layout | A mouse or touch action, such as right-click or swipe, written the same way everywhere. |
| [File path](file_path.md) (`file_path`) | layout | The path of a file or folder. |
| [Copyable text](copy_snippet.md) (`copy_snippet`) | layout | A short text, such as a command or a code, with a button that copies it. |
| [Number marker](number_marker.md) (`number_marker`) | layout | A circled number that points to a matching place in a picture, a code example or a legend. |
| [Requirement keyword](requirement_keyword.md) (`requirement_keyword`) | layout | A keyword of a specification such as MUST, SHOULD or MAY, in the sense of RFC 2119. |
| [Word as a word](word_as_word.md) (`word_as_word`) | layout | Marks a word that is talked about rather than used, such as the word in "the word and is short". |
| [Trademark](trademark.md) (`trademark`) | layout | A product or company name with its trademark sign. |
| [Title of a work](cite_title.md) (`cite_title`) | layout | The title of a book, film, song or other work. |
| [Law reference](law_reference.md) (`law_reference`) | layout | A reference to a statute or regulation, such as § 5 (2) TMG, optionally linked to its text. |
| [Cross-reference](cross_reference.md) (`cross_reference`) | layout | A link to a numbered item elsewhere in the text, such as "see Figure 3". |
| [Margin number](margin_number.md) (`margin_number`) | layout | A paragraph number in the margin, as in commentaries and legal texts, that others can cite. |
| [Verse number](verse_number.md) (`verse_number`) | layout | The number of a verse or line in scripture, poetry or a numbered text. |
| [Print page marker](print_page_marker.md) (`print_page_marker`) | layout | Marks where a page of the printed edition begins, so readers can cite page numbers. |
| [Search keywords](search_keywords.md) (`search_keywords`) | layout | Extra words under which the search finds the page; they are not shown. |
| [Keep out of search snippets](no_snippet.md) (`no_snippet`) | layout | A passage that search engines may index but must not quote in their result snippets. |
| [Excerpt](excerpt_marker.md) (`excerpt_marker`) | layout | Marks the passage that lists and teasers show as the excerpt of the page. |
| [Teaser break](teaser_break.md) (`teaser_break`) | layout | Marks where the teaser of the text ends in lists and overviews. |
| [Do not translate](no_translate.md) (`no_translate`) | layout | Keeps names and terms unchanged when the page is machine-translated. |
| [Screen reader text](visually_hidden.md) (`visually_hidden`) | layout | Text that screen readers read out but that is not shown on the screen. |
| [Foreign phrase](foreign_phrase.md) (`foreign_phrase`) | layout | A word or phrase in another language, so screen readers pronounce it correctly. |
| [Text direction](text_direction.md) (`text_direction`) | layout | Isolates text written right to left, such as Arabic or Hebrew, inside left-to-right text, or the reverse. |
| [Ruby annotation](ruby_annotation.md) (`ruby_annotation`) | layout | A small reading aid above characters, such as furigana for Japanese kanji. |
| [Transliteration](transliteration.md) (`transliteration`) | layout | A word in Latin letters that comes from another script, with that script's language. |
| [Gloss](gloss.md) (`gloss`) | layout | A word followed by its meaning in quotation marks, as in language teaching. |
| [Abbreviation](abbreviation.md) (`abbreviation`) | layout | An abbreviation or acronym with its full form. |
| [Defined term](glossary_term.md) (`glossary_term`) | layout | The place where a term is defined, with a short definition for readers and search engines. |
| [Highlight](highlight.md) (`highlight`) | layout | Marks a passage as relevant, like a highlighter pen. |
| [Small print](small_print.md) (`small_print`) | layout | Side comments and fine print, such as conditions or copyright lines. |
| [Text change](text_change.md) (`text_change`) | layout | Marks text as inserted or deleted, with the date and reason of the change. |
| [Colored text](text_color.md) (`text_color`) | layout | Text in one of the design colors, for emphasis that matches the site. |
| [Text style](text_style.md) (`text_style`) | layout | A typographic style for a phrase: small capitals, upper case, lower case, fixed width, serif or tabular figures. |
| [Inline quotation](inline_quote.md) (`inline_quote`) | layout | A short quotation inside a sentence, with the quotation marks of the language. |
| [Date](date_time.md) (`date_time`) | layout | A date in the text, machine-readable for calendars and search engines. |
| [Badge](badge.md) (`badge`) | layout | A small label such as "New", "Beta" or a count. |
| [Status indicator](status_indicator.md) (`status_indicator`) | layout | A colored dot with a word for a state, such as online, busy or offline. |
| [Redacted text](redacted.md) (`redacted`) | layout | A blacked-out gap that shows where text was withheld. |
| [Sic](sic.md) (`sic`) | layout | Marks an error that is in the original source and was kept on purpose. |
| [Omission](omission.md) (`omission`) | layout | Marks where words were left out of a quotation: […]. |
| [Editorial insertion](editorial_insertion.md) (`editorial_insertion`) | layout | Words added by the editor inside a quotation, shown in square brackets. |
| [Annotation](annotation.md) (`annotation`) | layout | A marked passage with a short comment attached to it. |
| [Tooltip](tooltip.md) (`tooltip`) | layout | A word or phrase with a short explanation that opens when the reader activates it. |
| [Spoiler](spoiler.md) (`spoiler`) | layout | Hides a plot twist or answer until the reader chooses to reveal it. |
| [Expandable detail](stretch_text.md) (`stretch_text`) | layout | A short phrase that expands into a longer explanation in place when the reader asks for it. |
| [Gap word](cloze_gap.md) (`cloze_gap`) | layout | A word of a gap text that the learner reveals by clicking, to test themselves. |
| [Keep words together](keep_words_together.md) (`keep_words_together`) | layout | Keeps words on one line, such as a name, a number with its unit or a date. |
| [Word break opportunity](word_break.md) (`word_break`) | layout | A place where a long word or address may break onto the next line, with or without a hyphen. |
| [Fraction](fraction.md) (`fraction`) | layout | A fraction set with a small numerator over a denominator, such as ¾. |
| [Lead-in](lead_in.md) (`lead_in`) | layout | The first words of a paragraph set in bold small capitals to lead the eye in. |
| [Inline separator](inline_separator.md) (`inline_separator`) | layout | A small separator between items on one line, such as a middle dot. |
| [Label and value](key_value.md) (`key_value`) | layout | A short pair of a label and its value inside the text, such as "Status: open". |
| [Editor comment](editor_comment.md) (`editor_comment`) | layout | A comment for the editors that is stored with the text but never published. |
| [End mark](end_mark.md) (`end_mark`) | layout | A small symbol that marks the end of an article, as in magazines. |
| [Drop cap](drop_cap.md) (`drop_cap`) | layout | Sets the first letter of a passage as a large initial over several lines. |
| [Subtitle](subheading.md) (`subheading`) | layout | The subtitle that belongs to the title of a text or section. |
| [Eyebrow](eyebrow.md) (`eyebrow`) | layout | A short label above a heading that names the topic or section, also called a kicker. |
| [Dateline](dateline.md) (`dateline`) | layout | The place and date at the start of a news story, such as "HAMBURG, 26 December –". |
| [Display text](display_text.md) (`display_text`) | layout | A short statement set in very large type, such as a key message. |
| [Text alignment](text_align.md) (`text_align`) | layout | Aligns a passage to the start, center, end or both edges. |
| [Vertical text](vertical_text.md) (`vertical_text`) | layout | Text set top to bottom, as in traditional Chinese, Japanese or Korean layouts. |
| [Paragraph indents](paragraph_indent.md) (`paragraph_indent`) | layout | Book-style first-line indents or hanging indents for the paragraphs of a passage. |
| [Span all columns](column_span.md) (`column_span`) | layout | A block inside text columns that runs across all of them, such as an intermediate heading. |
| [Margin heading](margin_heading.md) (`margin_heading`) | layout | A short heading set in the margin beside its passage, as in reports and legal texts. |
| [Informal heading](rubric_heading.md) (`rubric_heading`) | layout | A heading-like line that structures a passage but stays out of the table of contents. |
| [Hidden heading](hidden_heading.md) (`hidden_heading`) | layout | A heading that screen readers use to navigate but that is not shown on the screen. |
| [Title page](title_page.md) (`title_page`) | layout | The title page of a report or long document: title, subtitle, author, organization and date. |
| [Split heading](split_heading.md) (`split_heading`) | layout | A heading in a narrow column beside its text in a wide one, a common layout for intro sections. |
| [Heading group](heading_group.md) (`heading_group`) | layout | A heading kept together with its tagline or alternative title. |
| [Text size control](text_size_control.md) (`text_size_control`) | layout | Buttons that let the reader make the text larger or smaller. |
| [Content switch](content_switch.md) (`content_switch`) | layout | Lets the reader switch between versions of the same content, such as metric and imperial or beginner and expert. |
| [Content option](content_option.md) (`content_option`) | layout | One version of the content in a content switch. |
| [Filterable list](filterable_list.md) (`filterable_list`) | layout | A long list with a search field that shows only the items that match what the reader types. |
| [Reading time](reading_time.md) (`reading_time`) | layout | An estimate of how long the text takes to read, counted in the browser. |
| [Printable section](printable_section.md) (`printable_section`) | layout | A passage with a button that prints only this passage, such as a form, a recipe card or directions. |
| [Full screen view](fullscreen_section.md) (`fullscreen_section`) | layout | A passage with a button that shows it full screen, for wide code, tables or diagrams. |
| [Walkthrough](walkthrough.md) (`walkthrough`) | layout | Steps shown one at a time with previous and next buttons, for guided tasks. |
| [Alphabet navigation](alphabet_nav.md) (`alphabet_nav`) | layout | A row of letters that jump to the entries of a glossary or index starting with that letter. |
| [Skip link](skip_link.md) (`skip_link`) | layout | A link before a long block, such as a large table or embedded content, that lets keyboard users skip past it. |
| [Language passage](language_block.md) (`language_block`) | layout | A passage in another language than the page, with its direction, so it is read out correctly. |
| [Parallel text](parallel_text.md) (`parallel_text`) | layout | An original and its translation side by side, passage by passage. |
| [Interlinear gloss](interlinear_gloss.md) (`interlinear_gloss`) | layout | A linguistic example with the original line, a word-by-word gloss and a free translation. |
| [Numbered example](numbered_example.md) (`numbered_example`) | layout | An example sentence numbered (1), (2) ... so the text can refer to it, as in linguistics. |
| [Text comparison](text_comparison.md) (`text_comparison`) | layout | An old and a new wording side by side, as in a synopsis of amendments. |
| [Document excerpt](document_excerpt.md) (`document_excerpt`) | layout | An excerpt reproduced from a document, letter or record, with its source. |
| [Wide block](wide_block.md) (`wide_block`) | layout | A block that is wider than the text column but not as wide as the window. |
| [Watermark](watermark_block.md) (`watermark_block`) | layout | Shows a word such as "Draft" or "Sample" faintly behind a block. |
| [Masonry grid](masonry_grid.md) (`masonry_grid`) | layout | Blocks of different heights packed into columns without gaps, like a pinboard. |
| [Group](group_block.md) (`group_block`) | layout | Groups several blocks so they move, nest and are styled together, without a visible frame. |
| [Shape divider](shape_divider.md) (`shape_divider`) | layout | A decorative wave, slant or curve between two sections. |
| [Credits](credits_section.md) (`credits_section`) | layout | Who contributed to a text or production: authors, photos, editing, translation. |
| [Continuation note](continuation_note.md) (`continuation_note`) | layout | Tells the reader where a text continues or where it was continued from. |
| [Series note](series_note.md) (`series_note`) | layout | Says that the text is part of a series, which part it is and links to the series. |
| [Language notice](language_notice.md) (`language_notice`) | layout | Says that a text is only available in one language, was machine-translated or may be outdated as a translation. |
| [Content origin notice](content_origin_notice.md) (`content_origin_notice`) | layout | Discloses how the content was made, such as generated or assisted by artificial intelligence. |
| [Outdated notice](outdated_notice.md) (`outdated_notice`) | layout | Tells readers that a text is older than a set number of years, worked out when the page is shown. |
| [Document status](document_status.md) (`document_status`) | layout | The review state of a document: draft, in review, approved or obsolete. |
| [Classification label](classification_label.md) (`classification_label`) | layout | The information security class of a document, such as public, internal or confidential. |
| [Change bar](change_bar.md) (`change_bar`) | layout | A bar in the margin that marks a passage changed since the last version of a document. |
| [Project status](project_status.md) (`project_status`) | layout | The state of a project or work stream: on track, at risk or off track, with a summary. |
| [Meeting notes](meeting_notes.md) (`meeting_notes`) | layout | Notes of a meeting with its date and attendees, holding decisions and action items. |
| [Marker legend](marker_legend.md) (`marker_legend`) | layout | Explains the numbered markers of a picture or code example, one line per number. |
| [Signature line](signature_line.md) (`signature_line`) | layout | A blank line for a handwritten signature on printouts, with a caption below. |
| [Scheduled content](scheduled_content.md) (`scheduled_content`) | layout | A passage shown only from a start date and until an end date. |
| [Language-specific content](locale_content.md) (`locale_content`) | layout | A passage shown only in the siteaccesses of one locale, such as a note for German readers. |
| [Emoji](emoji.md) (`emoji`) | layout | An emoji or symbol with a text alternative that screen readers announce instead of the character. |
| [Aspect ratio box](aspect_box.md) (`aspect_box`) | layout | A box that keeps a fixed ratio of width to height, for a picture or a short text. |
| [Translator's note](translator_note.md) (`translator_note`) | layout | A note from the translator about a word, a pun or a reference that does not carry over. |
| [Did you know](did_you_know.md) (`did_you_know`) | layout | A surprising or useful extra fact beside the main text. |
| [Interview question](interview_qa.md) (`interview_qa`) | layout | One question of an interview and the answer to it, with the names of both speakers. |
| [Letter address](letter_address.md) (`letter_address`) | layout | The address of the recipient at the top of a letter, one line per part. |
| [Myth and fact](myth_fact.md) (`myth_fact`) | layout | States a common mistaken belief and corrects it with the facts. |
| [Numbered formula](numbered_formula.md) (`numbered_formula`) | layout | A formula on its own line with a number that the text can refer to. |

The existing tags `factbox`, `quote`, `strike`, `sub`, `sup` and those of extensions keep their pages and behave as
before: [Templates for custom tags](../help/designers/templates/custom-tags-templates.md).

The pages of the tags with settings show the dialog of the online editor (`images/<id>-dialog.png`).
