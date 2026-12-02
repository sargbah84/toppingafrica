{{--
    Lightweight rich-text editor for public submissions: contenteditable plus a
    small toolbar (bold, italic, two heading levels, lists, quote). No links or
    images in the text. Pasted content arrives as plain paragraphs, and the
    server re-sanitizes everything (App\Support\SubmissionHtml).
--}}
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('submissionEditor', (initial = '') => ({
            html: '',
            words: 0,
            active: {},

            init() {
                this.$refs.editor.innerHTML = initial;
                document.execCommand('defaultParagraphSeparator', false, 'p');
                this.sync();
            },

            sync() {
                const text = this.$refs.editor.innerText.trim();
                this.words = text ? text.split(/\s+/).length : 0;
                this.html = text ? this.$refs.editor.innerHTML : '';
            },

            refresh() {
                const block = String(document.queryCommandValue('formatBlock') || '').toLowerCase().replace(/[<>]/g, '');
                this.active = {
                    bold: document.queryCommandState('bold'),
                    italic: document.queryCommandState('italic'),
                    ul: document.queryCommandState('insertUnorderedList'),
                    ol: document.queryCommandState('insertOrderedList'),
                    h2: block === 'h2',
                    h3: block === 'h3',
                    blockquote: block === 'blockquote',
                };
            },

            cmd(name, value = null) {
                this.$refs.editor.focus();
                document.execCommand(name, false, value);
                this.sync();
                this.refresh();
            },

            // Toggle a block format; clicking the active one turns it back into a paragraph.
            block(tag) {
                this.refresh();
                this.cmd('formatBlock', this.active[tag] ? '<p>' : `<${tag}>`);
            },

            clear() {
                this.cmd('removeFormat');
                this.cmd('formatBlock', '<p>');
            },

            paste(event) {
                event.preventDefault();
                const text = (event.clipboardData || window.clipboardData).getData('text/plain');
                const escape = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                const paragraphs = text.replace(/\r/g, '').split(/\n+/).map((p) => p.trim()).filter(Boolean);

                if (paragraphs.length <= 1) {
                    document.execCommand('insertText', false, paragraphs[0] ?? '');
                } else {
                    document.execCommand('insertHTML', false, paragraphs.map((p) => `<p>${escape(p)}</p>`).join(''));
                }

                this.sync();
            },
        }));
    });
</script>
