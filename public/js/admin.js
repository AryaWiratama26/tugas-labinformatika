/**
 * Perilaku bersama panel admin, semuanya lewat atribut data-*: konfirmasi, menu baris,
 * aksi massal, salin, dan filter otomatis. Kalau CDN Swal gagal dimuat, konfirmasi
 * memakai dialog bawaan browser.
 */
(function () {
    'use strict';

    function bindFlash() {
        document.addEventListener('click', function (e) {
            var close = e.target.closest('[data-flash-close]');
            if (close) close.closest('[data-flash]').remove();
        });
    }

    /**
     * Dialog konfirmasi dari atribut data-confirm-*. Kalau `type` diisi, admin harus
     * mengetik kata itu dulu; dipakai untuk hapus yang ikut membuang tugas mahasiswa.
     */
    function ask(options, onConfirm) {
        if (typeof Swal === 'undefined') {
            var message = options.title + (options.text ? '\n' + options.text : '');
            var ok = options.type
                ? window.prompt(message + '\nKetik ' + options.type + ' untuk melanjutkan.') === options.type
                : window.confirm(message);
            if (ok) onConfirm();
            return;
        }

        var settings = {
            title: options.title,
            text: options.text || '',
            icon: options.icon || 'warning',
            showCancelButton: true,
            confirmButtonColor: options.icon === 'question' ? '#193CB8' : '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: options.button || 'Lanjutkan',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            focusCancel: !options.type,
        };
        if (options.type) {
            settings.input = 'text';
            settings.inputLabel = 'Ketik ' + options.type + ' untuk melanjutkan';
            settings.inputAttributes = { autocomplete: 'off', autocapitalize: 'characters' };
            settings.preConfirm = function (value) {
                if ((value || '').trim().toUpperCase() === options.type) return true;
                Swal.showValidationMessage('Ketik ' + options.type + ' dulu, atau pilih Batal.');
                return false;
            };
        }
        Swal.fire(settings).then(function (result) {
            if (result.isConfirmed) onConfirm();
        });
    }

    function confirmOptions(el, title, count) {
        function read(name) {
            return (el.getAttribute(name) || '').replace('{n}', count);
        }
        return {
            title: title.replace('{n}', count),
            text: read('data-confirm-text'),
            button: read('data-confirm-button'),
            icon: read('data-confirm-icon'),
            type: read('data-confirm-type'),
        };
    }

    function bindConfirms() {
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || !form.matches || !form.matches('form[data-confirm]')) return;
            e.preventDefault();
            // form.submit() tidak memicu event submit lagi, jadi tidak perlu penanda
            ask(confirmOptions(form, form.getAttribute('data-confirm'), 1), function () { form.submit(); });
        });
    }

    function bindMenus() {
        function openMenus() {
            return Array.prototype.slice.call(document.querySelectorAll('[data-menu][open]'));
        }
        function closeAll(except) {
            openMenus().forEach(function (menu) { if (menu !== except) menu.removeAttribute('open'); });
        }

        document.querySelectorAll('[data-menu]').forEach(function (menu) {
            menu.addEventListener('toggle', function () {
                if (!menu.open) return;
                closeAll(menu);
                var button = menu.querySelector('summary').getBoundingClientRect();
                var panel = menu.querySelector('[data-menu-panel]');
                var below = button.bottom + 4;
                var fits = below + panel.offsetHeight <= window.innerHeight - 8;
                panel.style.top = Math.max(8, fits ? below : button.top - panel.offsetHeight - 4) + 'px';
                panel.style.left = Math.max(8, Math.min(button.right - panel.offsetWidth, window.innerWidth - panel.offsetWidth - 8)) + 'px';
            });
        });
        document.addEventListener('click', function (e) {
            closeAll(e.target.closest('[data-menu]'));
        });
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            openMenus().forEach(function (menu) {
                menu.removeAttribute('open');
                menu.querySelector('summary').focus();
            });
        });
        // Panel memakai position: fixed, jadi tidak ikut bergeser saat halaman digulir
        window.addEventListener('scroll', function () { closeAll(); }, true);
        window.addEventListener('resize', function () { closeAll(); });
    }

    function bindAutoSubmit() {
        document.querySelectorAll('form[data-auto-submit]').forEach(function (form) {
            form.addEventListener('change', function (e) {
                if (e.target.tagName === 'SELECT') form.requestSubmit();
            });
        });
    }

    /** Tampilkan nama file yang dipilih; input file aslinya transparan. */
    function bindFileNames() {
        document.querySelectorAll('input[type=file][data-file-names]').forEach(function (input) {
            var target = document.getElementById(input.getAttribute('data-file-names'));
            if (!target) return;
            input.addEventListener('change', function () {
                target.textContent = Array.prototype.map.call(input.files, function (f) { return f.name; }).join(', ');
            });
        });
    }

    function bindCopy() {
        document.addEventListener('click', function (e) {
            var btn = e.target.closest ? e.target.closest('[data-copy]') : null;
            if (!btn) return;
            var text = btn.getAttribute('data-copy') || '';
            if (!text) return;

            function done() {
                if (typeof Swal !== 'undefined') {
                    Swal.mixin({
                        toast: true, position: 'top-end',
                        showConfirmButton: false, timer: 2000,
                    }).fire({ icon: 'success', title: 'Disalin ke clipboard' });
                }
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done).catch(function () {
                    fallbackCopy(text); done();
                });
            } else {
                fallbackCopy(text); done();
            }
        });

        function fallbackCopy(text) {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); } catch (err) { /* ignore */ }
            document.body.removeChild(ta);
        }
    }

    function bindBulk() {
        var bar = document.querySelector('[data-bulk-bar]');
        if (!bar) return;
        var form = document.querySelector(bar.getAttribute('data-bulk-form') || '#bulkForm');
        var countEl = bar.querySelector('[data-bulk-count]');
        var checkAll = document.getElementById('bulkCheckAll');

        function boxes() {
            return Array.prototype.slice.call(document.querySelectorAll('.js-bulk-check'));
        }
        function checked() {
            return boxes().filter(function (b) { return b.checked; });
        }
        // Form selalu memuat ID yang sedang dicentang, jadi aksi apa pun tinggal submit
        function syncIds() {
            var holder = form && form.querySelector('[data-bulk-ids]');
            if (!holder) return;
            holder.innerHTML = '';
            checked().forEach(function (box) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = box.value;
                holder.appendChild(input);
            });
        }
        function refresh() {
            var n = checked().length;
            var total = boxes().length;
            if (countEl) countEl.textContent = n;
            bar.classList.toggle('hidden', n === 0);
            boxes().forEach(function (b) {
                var tr = b.closest('tr');
                if (tr) tr.classList.toggle('bg-[#193CB8]/[0.04]', b.checked);
            });
            syncIds();
            if (checkAll) {
                checkAll.checked = total > 0 && n === total;
                checkAll.indeterminate = n > 0 && n < total;
            }
        }

        document.addEventListener('change', function (e) {
            if (e.target === checkAll) {
                boxes().forEach(function (b) { b.checked = checkAll.checked; });
                refresh();
            } else if (e.target.classList && e.target.classList.contains('js-bulk-check')) {
                refresh();
            }
        });

        bar.addEventListener('click', function (e) {
            var clear = e.target.closest('[data-bulk-clear]');
            if (clear) {
                boxes().forEach(function (b) { b.checked = false; });
                refresh();
                return;
            }
            var exp = e.target.closest('[data-bulk-export]');
            if (exp) {
                var ids = checked().map(function (b) { return b.value; });
                if (!ids.length) return;
                var url = exp.getAttribute('data-export-url');
                window.location.href = url + '?' + ids.map(function (id) {
                    return 'ids[]=' + encodeURIComponent(id);
                }).join('&');
                return;
            }
            var go = e.target.closest('[data-bulk-go]');
            if (!go || !form) return;
            var ids = checked().map(function (b) { return b.value; });
            if (!ids.length) return;
            form.querySelector('input[name="action"]').value = go.getAttribute('data-bulk-go');

            var title = go.getAttribute('data-confirm-title');
            if (!title) {
                form.submit();
                return;
            }
            ask(confirmOptions(go, title, ids.length), function () { form.submit(); });
        });

        refresh();
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindFlash();
        bindConfirms();
        bindCopy();
        bindBulk();
        bindMenus();
        bindAutoSubmit();
        bindFileNames();
    });
})();
