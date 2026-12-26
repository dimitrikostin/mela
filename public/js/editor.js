// Лёгкий WYSIWYG-редактор (жирный, курсив, подзаголовок, списки) для Livewire + Alpine.
// HTML дополнительно очищается на сервере (App\Support\Html), поэтому здесь только удобство ввода.
document.addEventListener('alpine:init', function () {
    // Просим браузер ставить обычные теги (<b>, <i>), а не style="font-weight:bold", и абзацы <p>
    var configure = function () {
        try { document.execCommand('styleWithCSS', false, false); } catch (e) {}
        try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}
    };

    // Вставка из Word / Google Docs / сайтов в статью: оставляем только смысловые теги
    var KEEP = { P: 'p', H2: 'h2', H3: 'h3', H4: 'h4', UL: 'ul', OL: 'ol', LI: 'li', STRONG: 'strong', B: 'strong',
        EM: 'em', I: 'em', U: 'u', S: 's', BLOCKQUOTE: 'blockquote', A: 'a', BR: 'br', HR: 'hr', H1: 'h2',
        TABLE: 'table', THEAD: 'thead', TBODY: 'tbody', TFOOT: 'tbody', TR: 'tr', TH: 'th', TD: 'td' };
    var cleanPaste = function (html) {
        var src = new DOMParser().parseFromString(html, 'text/html').body;
        var walk = function (node, out) {
            node.childNodes.forEach(function (n) {
                if (n.nodeType === 3) { out.appendChild(document.createTextNode(n.textContent)); return; }
                if (n.nodeType !== 1 || /^(SCRIPT|STYLE|META|TITLE|IMG|svg)$/i.test(n.tagName)) { return; }
                // Google Docs оборачивает всё в <b style="font-weight:normal"> — это не жирный
                var tag = KEEP[n.tagName];
                if (n.tagName === 'B' && /font-weight:\s*(normal|400)/.test(n.getAttribute('style') || '')) { tag = null; }
                // Google Docs и Word задают жирный и курсив стилем у <span>
                var st = n.getAttribute('style') || '';
                if (!tag && n.tagName === 'SPAN' && /font-weight:\s*(bold|[6-9]00)/.test(st)) { tag = 'strong'; }
                else if (!tag && n.tagName === 'SPAN' && /font-style:\s*italic/.test(st)) { tag = 'em'; }
                if (!tag) { walk(n, out); return; }
                var el = document.createElement(tag);
                if (tag === 'a' && n.getAttribute('href')) { el.setAttribute('href', n.getAttribute('href')); }
                walk(n, el);
                out.appendChild(el);
            });
            return out;
        };
        var box = walk(src, document.createElement('div'));
        return box.innerHTML;
    };

    Alpine.data('richEditor', function (prop) {
        return {
            init: function () {
                var ed = this.$refs.editor;
                var self = this;

                configure();
                ed.innerHTML = this.$wire[prop] || '';

                // Первая строка всегда внутри абзаца, чтобы Enter, заголовки и списки вели себя одинаково
                if (ed.innerHTML === '') {
                    ed.innerHTML = '<p><br></p>';
                }

                var sync = function () {
                    var html = ed.innerHTML;
                    var empty = ed.textContent.trim() === '' && !ed.querySelector('li');
                    self.$wire[prop] = empty ? '' : html;
                };

                ed.addEventListener('focus', configure);
                // Кнопки строк и столбцов видны, только когда курсор в таблице
                document.addEventListener('selectionchange', function () { self.watchTable(); });
                ed.addEventListener('input', sync);
                ed.addEventListener('keyup', sync);
                ed.addEventListener('blur', sync);

                // Вставляем только текст, чтобы не тащить чужую разметку
                ed.addEventListener('paste', function (e) {
                    e.preventDefault();
                    var data = e.clipboardData || window.clipboardData;
                    var html = ed.hasAttribute('data-article') ? data.getData('text/html') : '';
                    if (html) {
                        // Статья: сохраняем структуру (заголовки, списки, жирный, ссылки), остальное отбрасываем.
                        // Окончательно чистит сервер (App\Support\ArticleHtml).
                        document.execCommand('insertHTML', false, cleanPaste(html));
                    } else {
                        document.execCommand('insertText', false, data.getData('text/plain'));
                    }
                    sync();
                });
            },
            cmd: function (name, value) {
                var ed = this.$refs.editor;
                ed.focus();
                configure();
                document.execCommand(name, false, value === undefined ? null : value);
                ed.dispatchEvent(new Event('input'));
            },
            // Ссылка на выделенный текст: /путь на этом сайте или https://… (сервер оставит только безопасные адреса)
            link: function () {
                var url = window.prompt('Адрес ссылки: страница сайта (/rabota/vladimir) или https://…');
                if (url && url.trim()) { this.cmd('createLink', url.trim()); }
            },
            // Таблица: ячейка, в которой стоит курсор (или null)
            cell: function () {
                var sel = window.getSelection();
                var n = sel && sel.rangeCount ? sel.getRangeAt(0).startContainer : null;
                while (n && n !== this.$refs.editor) {
                    if (n.nodeType === 1 && (n.tagName === 'TD' || n.tagName === 'TH')) { return n; }
                    n = n.parentNode;
                }
                return null;
            },
            inTable: false,
            watchTable: function () {
                this.inTable = !!this.cell();
            },
            // Новая таблица: шапка + строки; размер спрашиваем как «3x4» (столбцы x строки без шапки)
            table: function () {
                var size = window.prompt('Размер таблицы: столбцы x строки (без шапки)', '3x3');
                if (!size) { return; }
                var m = size.match(/(\d+)\s*[xх×*]\s*(\d+)/i);
                var cols = Math.min(Math.max(m ? +m[1] : 3, 1), 8), rows = Math.min(Math.max(m ? +m[2] : 3, 1), 50);
                var row = function (t) { var r = '<tr>'; for (var i = 0; i < cols; i++) { r += '<' + t + '><br></' + t + '>'; } return r + '</tr>'; };
                var html = '<table><thead>' + row('th') + '</thead><tbody>';
                for (var j = 0; j < rows; j++) { html += row('td'); }
                html += '</tbody></table><p><br></p>';
                this.cmd('insertHTML', html);
            },
            addRow: function () {
                var c = this.cell(); if (!c) { return; }
                var tr = c.parentNode, table = tr.closest('table');
                var tbody = table.tBodies[0] || table.appendChild(document.createElement('tbody'));
                var n = document.createElement('tr');
                for (var i = 0; i < tr.cells.length; i++) { var td = document.createElement('td'); td.innerHTML = '<br>'; n.appendChild(td); }
                if (tr.parentNode.tagName === 'THEAD') { tbody.insertBefore(n, tbody.firstChild); } else { tr.parentNode.insertBefore(n, tr.nextSibling); }
                this.$refs.editor.dispatchEvent(new Event('input'));
            },
            delRow: function () {
                var c = this.cell(); if (!c) { return; }
                var tr = c.parentNode, table = tr.closest('table');
                tr.parentNode.removeChild(tr);
                if (!table.rows.length) { table.parentNode.removeChild(table); }
                this.inTable = false;
                this.$refs.editor.dispatchEvent(new Event('input'));
            },
            addCol: function () {
                var c = this.cell(); if (!c) { return; }
                var idx = c.cellIndex, table = c.closest('table');
                Array.prototype.forEach.call(table.rows, function (r) {
                    var n = document.createElement(r.parentNode.tagName === 'THEAD' ? 'th' : 'td');
                    n.innerHTML = '<br>';
                    r.insertBefore(n, r.cells[idx + 1] || null);
                });
                this.$refs.editor.dispatchEvent(new Event('input'));
            },
            delCol: function () {
                var c = this.cell(); if (!c) { return; }
                var idx = c.cellIndex, table = c.closest('table');
                Array.prototype.forEach.call(table.rows, function (r) { if (r.cells[idx]) { r.removeChild(r.cells[idx]); } });
                if (!table.rows[0] || !table.rows[0].cells.length) { table.parentNode.removeChild(table); }
                this.inTable = false;
                this.$refs.editor.dispatchEvent(new Event('input'));
            },
            clearFormat: function () {
                var ed = this.$refs.editor;
                ed.focus();
                configure();
                document.execCommand('removeFormat', false, null);
                document.execCommand('formatBlock', false, '<p>');
                ed.dispatchEvent(new Event('input'));
            }
        };
    });
});
