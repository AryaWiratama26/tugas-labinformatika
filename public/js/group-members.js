/**
 * Baris anggota kelompok, dipakai form mahasiswa dan halaman nilai admin.
 * Indeks tiap baris tidak dipakai ulang, supaya name="members[N]" selalu unik.
 */
window.GroupMembers = function (container, options) {
    'use strict';

    var next = 0;
    var min = 0;
    var max = Infinity;

    function rows() {
        return container.querySelectorAll('[data-member-row]');
    }

    function field(index, key, label, value, maxLength) {
        var input = document.createElement('input');
        input.type = 'text';
        input.name = 'members[' + index + '][' + key + ']';
        input.value = value || '';
        input.required = true;
        input.maxLength = maxLength;
        input.placeholder = label;
        input.setAttribute('aria-label', label);
        input.className = options.inputClass;
        return input;
    }

    function refresh() {
        var list = rows();
        list.forEach(function (row) {
            row.querySelector('[data-member-remove]').classList.toggle('invisible', list.length <= min);
        });
        options.addButton.classList.toggle('hidden', list.length >= max);
    }

    function add(member) {
        var index = next++;
        var row = document.createElement('div');
        row.setAttribute('data-member-row', '');

        var line = document.createElement('div');
        line.className = 'flex items-center gap-2';
        var inputs = document.createElement('div');
        inputs.className = 'grid grid-cols-1 sm:grid-cols-2 gap-2 flex-1 min-w-0';
        inputs.appendChild(field(index, 'name', options.labels.name, member && member.name, 255));
        inputs.appendChild(field(index, 'nim', options.labels.nim, member && member.nim, 50));

        var remove = document.createElement('button');
        remove.type = 'button';
        remove.setAttribute('data-member-remove', '');
        remove.setAttribute('aria-label', options.labels.remove);
        remove.title = options.labels.remove;
        remove.className = 'p-2 rounded-lg text-red-500 hover:bg-red-50 transition-all flex-shrink-0 cursor-pointer';
        remove.innerHTML = '<i class="ph ph-trash text-lg"></i>';
        remove.addEventListener('click', function () {
            row.remove();
            refresh();
        });

        line.appendChild(inputs);
        line.appendChild(remove);
        row.appendChild(line);

        ((member && member.errors) || []).forEach(function (message) {
            var error = document.createElement('p');
            error.className = 'text-red-500 text-xs mt-1 ml-1';
            error.textContent = message;
            row.appendChild(error);
        });

        container.appendChild(row);
        refresh();
        return row;
    }

    options.addButton.addEventListener('click', function () {
        add().querySelector('input').focus();
    });

    return {
        /** Batas jumlah baris, tidak termasuk ketua. */
        setLimits: function (newMin, newMax) {
            min = newMin;
            max = newMax;
            while (rows().length < min) add();
            refresh();
        },
        add: add,
        count: function () { return rows().length; },
    };
};
