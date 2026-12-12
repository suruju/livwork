import Alpine from 'alpinejs';
import cityAutocomplete from './components/city-autocomplete';

window.Alpine = Alpine;

Alpine.data('cityAutocomplete', cityAutocomplete);

Alpine.start();

// Load the rich-text editor (and TinyMCE) only on pages that need it.
if (document.querySelector('textarea[data-rich-editor]')) {
    import('./components/rich-editor')
        .then(({ initRichEditors }) => initRichEditors())
        .catch((error) => {
            // The underlying textarea stays usable without the editor.
            console.error('Failed to load the rich text editor.', error);
        });
}
