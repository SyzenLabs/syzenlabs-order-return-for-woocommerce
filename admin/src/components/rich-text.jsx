import { useEffect } from "react";
import { EditorContent, useEditor, useEditorState } from "@tiptap/react";
import StarterKit from "@tiptap/starter-kit";
import { Bold, Italic, List, ListOrdered, Redo2, Undo2 } from "lucide-react";
import { Button } from "./ui/button";
import { __ } from "@/lib/utils";

export function RichText({ value, onChange, disabled = false }) {
  const editor = useEditor({
    extensions: [
      StarterKit.configure({
        heading: false,
        blockquote: false,
        codeBlock: false,
        code: false,
        strike: false,
        horizontalRule: false,
        underline: false,
        link: { openOnClick: false, autolink: false },
      }),
    ],
    content: value,
    editable: !disabled,
    editorProps: {
      attributes: {
        role: "textbox",
        "aria-label": __("Instructions shown after approval"),
        "aria-multiline": "true",
        class: "rich-text-content",
      },
    },
    onUpdate: ({ editor: current }) => onChange(current.getHTML()),
  });
  useEffect(() => {
    if (editor && value !== editor.getHTML())
      editor.commands.setContent(value, { emitUpdate: false });
  }, [value, editor]);
  useEffect(() => {
    editor?.setEditable(!disabled, false);
  }, [editor, disabled]);
  const active = useEditorState({
    editor,
    selector: ({ editor: current }) => ({
      bold: current?.isActive("bold"),
      italic: current?.isActive("italic"),
      bullet: current?.isActive("bulletList"),
      ordered: current?.isActive("orderedList"),
    }),
  });
  return (
    <div className="rich-text-editor">
      <div
        className="rich-text-toolbar"
        role="group"
        aria-label={__("Text formatting")}
      >
        {[
          [Bold, __("Bold"), "bold", "toggleBold"],
          [Italic, __("Italic"), "italic", "toggleItalic"],
          [List, __("Bullet list"), "bullet", "toggleBulletList"],
          [ListOrdered, __("Numbered list"), "ordered", "toggleOrderedList"],
          [Undo2, __("Undo"), null, "undo"],
          [Redo2, __("Redo"), null, "redo"],
        ].map(([Icon, label, key, command]) => (
          <Button
            key={command}
            variant="ghost"
            size="icon"
            aria-label={label}
            aria-pressed={key ? !!active?.[key] : undefined}
            disabled={!editor}
            onClick={() => editor.chain().focus()[command]().run()}
          >
            <Icon />
          </Button>
        ))}
      </div>
      <EditorContent editor={editor} />
    </div>
  );
}
