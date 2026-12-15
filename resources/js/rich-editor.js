// Quill dimuat terpisah (lazy) hanya di halaman yang memakai editor.
const loadQuill = () => Promise.all([import('quill'), import('quill/dist/quill.snow.css')]).then(([m]) => m.default);

/**
 * Editor teks (Quill) untuk form: <div x-data="richEditor"> dengan
 * x-ref="editor" (area tulis) dan x-ref="input" (hidden input yang dikirim).
 * Disimpan sebagai HTML semantik (ul/ol asli), lalu dibersihkan lagi di server.
 */
export default function richEditor(placeholder = '') {
    return {
        quill: null,
        async init() {
            const Quill = await loadQuill();
            this.quill = new Quill(this.$refs.editor, {
                theme: 'snow',
                placeholder,
                modules: {
                    toolbar: [
                        [{ header: [2, 3, false] }],
                        ['bold', 'italic', 'underline', 'strike'],
                        [{ list: 'ordered' }, { list: 'bullet' }, { indent: '-1' }, { indent: '+1' }],
                        [{ align: [] }],
                        ['blockquote', 'code-block', 'link'],
                        ['clean'],
                    ],
                },
            });

            const awal = this.$refs.input.value;
            if (awal) {
                this.quill.clipboard.dangerouslyPasteHTML(awal, 'silent');
            }

            const sync = () => {
                this.$refs.input.value = this.quill.getText().trim() === '' ? '' : this.quill.getSemanticHTML();
            };
            this.quill.on('text-change', sync);
            sync();
        },
    };
}
