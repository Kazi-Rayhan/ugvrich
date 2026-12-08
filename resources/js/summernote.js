import $ from 'jquery';
import 'summernote/dist/summernote-lite.js';
import 'summernote/dist/summernote-lite.css';
import '../css/summernote.css';

export default function mountSummernote(element, setState) {
    const editor = $(element);

    editor.summernote({
        minHeight: 115,
        disableDragAndDrop: true,
        toolbar: [
            ['format', ['bold', 'italic', 'underline', 'clear']],
            ['lists', ['ul', 'ol']],
            ['history', ['undo', 'redo']],
        ],
        callbacks: {
            onChange: (html) => setState(html),
            onPaste(event) {
                const clipboard = event.originalEvent.clipboardData;
                event.preventDefault();
                editor.summernote('insertText', clipboard.getData('text/plain'));
            },
        },
    });

    editor.next('.note-editor').find('.note-editable').attr({
        'aria-label': element.getAttribute('aria-label'),
        'aria-multiline': 'true',
        role: 'textbox',
    });

    return () => editor.summernote('destroy');
}
