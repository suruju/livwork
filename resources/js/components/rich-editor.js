import tinymce from 'tinymce/tinymce.min.js';

import 'tinymce/models/dom/model.min.js';
import 'tinymce/themes/silver/theme.min.js';
import 'tinymce/icons/default/icons.min.js';
import 'tinymce/plugins/lists/plugin.min.js';
import 'tinymce/plugins/link/plugin.min.js';
import 'tinymce/plugins/image/plugin.min.js';
import 'tinymce/plugins/table/plugin.min.js';
import 'tinymce/plugins/code/plugin.min.js';
import 'tinymce/plugins/wordcount/plugin.min.js';

export function initRichEditors() {
    if (!document.querySelector('textarea[data-rich-editor]')) {
        return;
    }

    tinymce.init({
        license_key: 'gpl',
        branding: false,
        promotion: false,
        selector: 'textarea[data-rich-editor]',
        // Skins are copied to public/tinymce by scripts/copy-tinymce-skins.mjs
        // (wired into `npm run build`); absolute URLs stop TinyMCE guessing a
        // base URL from the current admin route, which 404s.
        skin_url: '/tinymce/skins/ui/oxide',
        content_css: '/tinymce/skins/content/default/content.css',
        height: 520,
        menubar: false,
        plugins: 'lists link image table code wordcount',
        toolbar: 'undo redo | blocks | bold italic underline strikethrough | bullist numlist | link image table | blockquote code | removeformat',
        block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3; Heading 4=h4; Blockquote=blockquote; Code=pre',
        image_caption: true,
        relative_urls: false,
        remove_script_host: false,
        content_style: [
            'body { font-family: "Instrument Sans", ui-sans-serif, system-ui, sans-serif; font-size: 15px; line-height: 1.7; color: #14251e; margin: 1rem; }',
            'a { color: #047857; }',
            'table { border-collapse: collapse; width: 100%; }',
            'th, td { border: 1px solid #dde8e2; padding: 0.5rem 0.75rem; }',
            'blockquote { border-left: 3px solid #10b981; margin: 1rem; color: #5f736a; }',
            'img { max-width: 100%; height: auto; }',
        ].join('\n'),
        // Keep the backing textarea in sync so submits always carry the
        // editor content (the textarea itself is hidden by TinyMCE and
        // must not carry a native "required" constraint).
        setup: (editor) => {
            editor.on('change keyup', () => editor.save());
        },
    });
}
