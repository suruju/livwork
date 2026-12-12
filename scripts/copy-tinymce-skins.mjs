import { cpSync, existsSync } from 'node:fs';
import { join } from 'node:path';

// TinyMCE resolves its skins relative to a base URL at runtime; when bundled
// by Vite that guess lands on the current page path. Copy the needed skins
// into public/ so the editor can load them from absolute URLs
// (/tinymce/skins/...) regardless of the admin route being edited.
const sourceSkins = join(process.cwd(), 'node_modules', 'tinymce', 'skins');
const targetSkins = join(process.cwd(), 'public', 'tinymce', 'skins');

if (!existsSync(sourceSkins)) {
    console.warn('[copy-tinymce-skins] node_modules/tinymce/skins not found, skipping.');
    process.exit(0);
}

for (const relative of [join('ui', 'oxide'), join('content', 'default')]) {
    cpSync(join(sourceSkins, relative), join(targetSkins, relative), { recursive: true });
    console.log(`[copy-tinymce-skins] copied ${relative}`);
}
