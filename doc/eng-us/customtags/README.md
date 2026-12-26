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
| [Table of contents](table_of_contents.md) (`table_of_contents`) | layout | A list of the headings of the text, built in the browser, with links to each. |
| [Reading progress](reading_progress.md) (`reading_progress`) | layout | A thin bar at the top of the window that shows how far the reader has scrolled through the text. |
| [Print button](print_link.md) (`print_link`) | layout | A button that opens the print dialog of the browser for the page. |

The existing tags `factbox`, `quote`, `strike`, `sub`, `sup` and those of extensions keep their pages and behave as
before: [Templates for custom tags](../help/designers/templates/custom-tags-templates.md).

The screenshots of the dialogs (`images/<id>-dialog.png`) are added once a site runs 6.0.15.
