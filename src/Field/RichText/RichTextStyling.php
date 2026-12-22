<?php declare(strict_types=1);

namespace Torr\Storyblok\Field\RichText;

enum RichTextStyling : string
{
	case AddTable = "add-table";
	case Anchor = "anchor";
	case BlockQuote = "quote";
	case Bold = "bold";
	case Code = "code";
	case Color = "color";
	case Components = "blok";
	case Copy = "copy";
	case Cut = "cut";
	case DeleteColumn = "delete-column";
	case DeleteRow = "delete-row";
	case DeleteTable = "delete-table";
	case Emoji = "emoji";
	case H1 = "h1";
	case H2 = "h2";
	case H3 = "h3";
	case H4 = "h4";
	case H5 = "h5";
	case H6 = "h6";
	case Highlight = "highlight";
	case HorizontalLine = "hrule";
	case Image = "image";
	case InlineCode = "inlinecode";
	case InsertColumnAfter = "insert-column-after";
	case InsertColumnBefore = "insert-column-before";
	case InsertRowAbove = "insert-row-above";
	case InsertRowBelow = "insert-row-below";
	case Italic = "italic";
	case Link = "link";
	case MergeCells = "merge-cells";
	case OrderedList = "olist";
	case Paragraph = "paragraph";
	case PasteActions = "paste-action";
	case PasteMarkdown = "paste";
	case Redo = "redo";
	case SplitCell = "split-cells";
	case Strikethrough = "strike";
	case Subscript = "subscript";
	case Superscript = "superscript";
	case ToggleHeaderCell = "toggle-header-cell";
	case ToggleHeaderColumn = "toggle-header-column";
	case ToggleHeaderRow = "toggle-header-row";
	case Underline = "underline";
	case Undo = "undo";
	case UnorderedList = "list";
	case UnsetFormatting = "unset";
}
