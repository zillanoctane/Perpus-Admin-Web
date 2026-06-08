/* app.js — kerangka panel admin (SPA): layout, routing, dan seluruh view.
 * Bergantung pada icons.js (icon) dan store.js (Store, Auth). */
(function () {
    'use strict';

    // ---- Penjaga sesi ----
    var me = Auth.user();
    if (!me) { location.replace('login.html'); return; }

    // ---- Pembantu ----
    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
    function esc(s) { var d = document.createElement('div'); d.textContent = (s == null ? '' : String(s)); return d.innerHTML; }
    function nf(n) { return new Intl.NumberFormat('id-ID').format(Number(n) || 0); }
    function todayISO() { var d = new Date(); d.setHours(12, 0, 0, 0); return d.toISOString().slice(0, 10); }
    var BULAN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    function fmtDate(d) {
        if (!d) { return '—'; }
        var p = String(d).split('-');
        if (p.length !== 3) { return esc(d); }
        return p[2] + ' ' + (BULAN[+p[1]] || '') + ' ' + p[0];
    }
    var PER_PAGE = 8;

    // ---- Lookup relasi ----
    function katNama(id) { var k = Store.find('kategori', id); return k ? k.nama : null; }
    function bukuJudul(id) { var b = Store.find('buku', id); return b ? b.judul : '(buku dihapus)'; }
    function anggotaNama(id) { var a = Store.find('anggota', id); return a ? a.nama : '(anggota dihapus)'; }

    // ---- Notifikasi ----
    function toast(type, msg) {
        var host = $('#toaster');
        if (!host) { host = document.createElement('div'); host.id = 'toaster'; host.className = 'toaster'; document.body.appendChild(host); }
        var ic = type === 'success' ? 'check' : (type === 'error' ? 'alert' : 'clock');
        var t = document.createElement('div');
        t.className = 'toast toast-' + type;
        t.innerHTML = icon(ic) + '<span>' + esc(msg) + '</span>';
        host.appendChild(t);
        var kill = function () { t.classList.add('hide'); setTimeout(function () { t.remove(); }, 240); };
        t.addEventListener('click', kill);
        setTimeout(kill, 4200);
    }

    // ---- Modal ----
    function openModal(node) {
        document.body.appendChild(node);
        requestAnimationFrame(function () { node.classList.add('open'); });
        node.addEventListener('mousedown', function (e) { if (e.target === node) { closeModal(node); } });
        var first = node.querySelector('input:not([type=hidden]),select,textarea');
        if (first) { setTimeout(function () { first.focus(); }, 60); }
    }
    function closeModal(node) { node.classList.remove('open'); setTimeout(function () { node.remove(); }, 180); }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { var m = $('.modal-backdrop.open'); if (m) { closeModal(m); } }
    });

    function confirmDialog(text) {
        return new Promise(function (resolve) {
            var bd = document.createElement('div');
            bd.className = 'modal-backdrop';
            bd.innerHTML =
                '<div class="modal modal-sm"><div class="modal-head"><div class="modal-ic danger">' + icon('alert', 20) +
                '</div><div><h3>Konfirmasi</h3><p class="modal-sub">' + esc(text) + '</p></div></div>' +
                '<div class="modal-foot"><button class="btn btn-ghost" data-no>Batal</button>' +
                '<button class="btn btn-danger-ghost" data-yes>' + icon('trash', 16) + ' Ya, Hapus</button></div></div>';
            openModal(bd);
            bd.querySelector('[data-no]').onclick = function () { closeModal(bd); resolve(false); };
            bd.querySelector('[data-yes]').onclick = function () { closeModal(bd); resolve(true); };
        });
    }

    function fieldHtml(f, val) {
        val = val == null ? '' : val;
        if (f.type === 'select') {
            var opts = (typeof f.options === 'function' ? f.options() : f.options) || [];
            var o = opts.map(function (op) { return '<option value="' + esc(op.value) + '">' + esc(op.label) + '</option>'; }).join('');
            return '<div class="field"><label>' + esc(f.label) + '</label><select name="' + f.name + '"' +
                (f.required ? ' required' : '') + '>' + o + '</select></div>';
        }
        var hint = f.hint ? '<div class="hint">' + esc(f.hint) + '</div>' : '';
        return '<div class="field"><label>' + esc(f.label) + '</label><input type="' + (f.type || 'text') +
            '" name="' + f.name + '" value="' + esc(val) + '"' + (f.required ? ' required' : '') +
            (f.max ? ' maxlength="' + f.max + '"' : '') + ' placeholder="' + esc(f.placeholder || '') +
            '" autocomplete="off">' + hint + '</div>';
    }

    function formModal(opt) {
        var bd = document.createElement('div');
        bd.className = 'modal-backdrop';
        var body = opt.fields.map(function (f) { return fieldHtml(f, opt.values ? opt.values[f.name] : ''); }).join('');
        bd.innerHTML =
            '<div class="modal"><form><div class="modal-head"><div class="modal-ic">' + icon(opt.icon, 20) +
            '</div><div><h3>' + esc(opt.title) + '</h3><p class="modal-sub">' + esc(opt.sub || '') + '</p></div></div>' +
            '<div class="modal-body">' + body + '</div>' +
            '<div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button>' +
            '<button type="submit" class="btn btn-primary">' + icon('check', 16) + ' Simpan</button></div></form></div>';
        openModal(bd);
        // Set nilai elemen <select> (atribut value tidak bisa lewat template).
        opt.fields.forEach(function (f) {
            if (f.type === 'select' && opt.values && opt.values[f.name] != null) {
                var sel = bd.querySelector('[name="' + f.name + '"]');
                if (sel) { sel.value = opt.values[f.name]; }
            }
        });
        bd.querySelector('[data-close]').onclick = function () { closeModal(bd); };
        bd.querySelector('form').addEventListener('submit', function (e) {
            e.preventDefault();
            var fd = new FormData(e.target), obj = {};
            opt.fields.forEach(function (f) { obj[f.name] = (fd.get(f.name) == null ? '' : String(fd.get(f.name))); });
            var err = opt.onSave(obj);
            if (err) { toast('error', err); } else { closeModal(bd); }
        });
    }

    function pagination(total, page, pages, onGo) {
        var from = total === 0 ? 0 : (page - 1) * PER_PAGE + 1;
        var to = Math.min(total, page * PER_PAGE);
        var wrap = document.createElement('div');
        wrap.className = 'table-foot';
        var nav = '';
        if (pages > 1) {
            var link = function (n, label) { return '<a href="#" data-go="' + n + '">' + label + '</a>'; };
            var nums = [1], i;
            for (i = page - 1; i <= page + 1; i++) { if (i > 1 && i < pages) { nums.push(i); } }
            nums.push(pages);
            nums = nums.filter(function (v, idx) { return nums.indexOf(v) === idx; }).sort(function (a, b) { return a - b; });
            var parts = [page > 1 ? link(page - 1, '‹') : '<span class="disabled">‹</span>'];
            var prev = 0;
            nums.forEach(function (n) {
                if (prev && n - prev > 1) { parts.push('<span class="gap">…</span>'); }
                parts.push(n === page ? '<span class="current">' + n + '</span>' : link(n, n));
                prev = n;
            });
            parts.push(page < pages ? link(page + 1, '›') : '<span class="disabled">›</span>');
            nav = '<nav class="pagination">' + parts.join('') + '</nav>';
        }
        wrap.innerHTML = '<div class="info">Menampilkan <strong>' + nf(from) + '</strong>–<strong>' + nf(to) +
            '</strong> dari <strong>' + nf(total) + '</strong> data</div>' + nav;
        $$('[data-go]', wrap).forEach(function (a) {
            a.addEventListener('click', function (e) { e.preventDefault(); onGo(+a.dataset.go); });
        });
        return wrap;
    }

    // ---- Pabrik view CRUD ----
    var viewState = {};
    function crudView(host, cfg) {
        var st = viewState[cfg.name] || (viewState[cfg.name] = { q: '', page: 1, focus: false });

        var rows = Store.all(cfg.name).sort(function (a, b) { return b.id - a.id; });
        if (st.q) {
            var q = st.q.toLowerCase();
            rows = rows.filter(function (r) { return cfg.search(r).toLowerCase().indexOf(q) !== -1; });
        }
        var total = rows.length;
        var pages = Math.max(1, Math.ceil(total / PER_PAGE));
        if (st.page > pages) { st.page = pages; }
        var pageRows = rows.slice((st.page - 1) * PER_PAGE, st.page * PER_PAGE);

        host.innerHTML =
            '<div class="page-head"><h1>' + esc(cfg.title) + '</h1><p>' + esc(cfg.subtitle) + '</p></div>' +
            '<div class="card"><div class="card-head"><div><h2>' + esc(cfg.panel) + '</h2>' +
            '<div class="sub">' + nf(total) + ' ' + esc(cfg.unit) + (st.q ? ' &middot; hasil pencarian' : '') + '</div></div>' +
            '<div class="search-box">' + icon('search', 16) +
            '<input type="text" placeholder="' + esc(cfg.searchPlaceholder) + '" value="' + esc(st.q) + '">' +
            (st.q ? '<a class="search-clear" href="#" title="Hapus pencarian">×</a>' : '') + '</div>' +
            '<div class="spacer"></div>' +
            '<button class="btn btn-primary" data-add>' + icon('plus', 16) + ' ' + esc(cfg.addLabel) + '</button>' +
            '</div><div data-list></div></div>';

        var listEl = $('[data-list]', host);

        if (!pageRows.length) {
            listEl.innerHTML = '<div class="empty"><div class="empty-icon">' + icon(cfg.icon) + '</div>' +
                (st.q
                    ? '<p>Tidak ada data cocok dengan “' + esc(st.q) + '”.</p>' +
                      '<button class="btn btn-ghost" data-clear>' + icon('x', 16) + ' Hapus pencarian</button>'
                    : '<p>' + esc(cfg.emptyText) + '</p>' +
                      '<button class="btn btn-ghost" data-add>' + icon('plus', 16) + ' ' + esc(cfg.addLabel) + '</button>') +
                '</div>';
        } else {
            var thead = cfg.columns.map(function (c) { return '<th class="' + (c.cls || '') + '">' + esc(c.h) + '</th>'; }).join('') +
                '<th class="col-act">Aksi</th>';
            var trs = pageRows.map(function (r) {
                var tds = cfg.columns.map(function (c) { return '<td class="' + (c.cls || '') + '">' + c.render(r) + '</td>'; }).join('');
                var extra = (cfg.extraActions ? cfg.extraActions(r) : []).map(function (a, i) {
                    return '<button class="btn ' + a.cls + ' btn-sm" data-extra="' + r.id + ':' + i + '">' + icon(a.icon, 15) + ' ' + esc(a.label) + '</button>';
                }).join('');
                var del = (!cfg.canDelete || cfg.canDelete(r))
                    ? '<button class="btn btn-danger-ghost btn-sm" data-del="' + r.id + '">' + icon('trash', 15) + ' Hapus</button>' : '';
                return '<tr>' + tds + '<td class="col-act"><div class="row-actions">' + extra +
                    '<button class="btn btn-ghost btn-sm" data-edit="' + r.id + '">' + icon('edit', 15) + ' Ubah</button>' +
                    del + '</div></td></tr>';
            }).join('');
            listEl.innerHTML = '<div class="table-wrap"><table class="data"><thead><tr>' + thead +
                '</tr></thead><tbody>' + trs + '</tbody></table></div>';
            listEl.appendChild(pagination(total, st.page, pages, function (n) { st.page = n; crudView(host, cfg); }));
        }

        // Pencarian langsung (mempertahankan fokus).
        var input = $('.search-box input', host);
        input.addEventListener('input', function () {
            st.q = input.value.trim(); st.page = 1; st.focus = true; crudView(host, cfg);
        });
        if (st.focus) { st.focus = false; input.focus(); var v = input.value; input.value = ''; input.value = v; }

        $$('.search-clear, [data-clear]', host).forEach(function (clr) {
            clr.addEventListener('click', function (e) { e.preventDefault(); st.q = ''; st.page = 1; crudView(host, cfg); });
        });

        $$('[data-add]', host).forEach(function (b) { b.onclick = function () { openForm(cfg, null, host); }; });
        $$('[data-edit]', host).forEach(function (b) { b.onclick = function () { openForm(cfg, Store.find(cfg.name, b.dataset.edit), host); }; });
        $$('[data-del]', host).forEach(function (b) {
            b.onclick = function () {
                var r = Store.find(cfg.name, b.dataset.del);
                var block = cfg.beforeDelete ? cfg.beforeDelete(r) : null;
                if (block) { toast('error', block); return; }
                confirmDialog(cfg.confirmText(r)).then(function (ok) {
                    if (ok) { Store.remove(cfg.name, r.id); toast('success', cfg.deletedText); crudView(host, cfg); }
                });
            };
        });
        $$('[data-extra]', host).forEach(function (b) {
            b.onclick = function () {
                var parts = b.dataset.extra.split(':'), r = Store.find(cfg.name, parts[0]);
                cfg.extraActions(r)[+parts[1]].onClick(r, function () { crudView(host, cfg); });
            };
        });
    }

    function openForm(cfg, record, host) {
        var isEdit = !!record;
        formModal({
            title: isEdit ? cfg.editTitle : cfg.addLabel,
            sub: cfg.formSub,
            icon: cfg.icon,
            fields: cfg.formFields(isEdit),
            values: isEdit ? cfg.toForm(record) : (cfg.defaults ? cfg.defaults() : {}),
            onSave: function (form) {
                var err = cfg.validate ? cfg.validate(form, isEdit, record) : null;
                if (err) { return err; }
                var obj = cfg.fromForm(form, isEdit, record);
                if (isEdit) { Store.update(cfg.name, record.id, obj); } else { Store.create(cfg.name, obj); }
                toast('success', isEdit ? cfg.updatedText : cfg.createdText);
                crudView(host, cfg);
                return null;
            }
        });
    }

    // ---- Konfigurasi tiap entitas ----
    var katOptions = function () {
        return [{ value: '', label: '— Tanpa kategori —' }].concat(
            Store.all('kategori').map(function (k) { return { value: k.id, label: k.nama }; }));
    };

    var CFG = {
        anggota: {
            name: 'anggota', icon: 'users',
            title: 'Kelola Anggota', subtitle: 'Manajemen data master kartu anggota perpustakaan.',
            panel: 'Daftar Anggota', unit: 'anggota', addLabel: 'Tambah Anggota', editTitle: 'Ubah Anggota',
            formSub: 'Lengkapi nama anggota perpustakaan.',
            searchPlaceholder: 'Cari nama anggota…', emptyText: 'Belum ada data anggota.',
            createdText: 'Anggota baru berhasil ditambahkan.', updatedText: 'Data anggota berhasil diperbarui.',
            deletedText: 'Data anggota berhasil dihapus.',
            columns: [
                { h: 'ID', cls: 'col-id', render: function (r) { return '#' + r.id; } },
                { h: 'Nama Anggota', cls: 'strong', render: function (r) { return esc(r.nama); } }
            ],
            search: function (r) { return r.nama; },
            confirmText: function (r) { return 'Hapus anggota “' + r.nama + '”? Tindakan ini tidak dapat dibatalkan.'; },
            formFields: function () { return [{ name: 'nama', label: 'Nama Anggota', max: 100, required: true, placeholder: 'mis. Budi Santoso' }]; },
            toForm: function (r) { return { nama: r.nama }; },
            fromForm: function (f) { return { nama: f.nama.trim() }; },
            validate: function (f) { return f.nama.trim() ? null : 'Nama anggota wajib diisi.'; }
        },

        kategori: {
            name: 'kategori', icon: 'layers',
            title: 'Kelola Kategori', subtitle: 'Manajemen data master kategori koleksi buku.',
            panel: 'Daftar Kategori', unit: 'kategori', addLabel: 'Tambah Kategori', editTitle: 'Ubah Kategori',
            formSub: 'Beri nama kategori koleksi.',
            searchPlaceholder: 'Cari kategori…', emptyText: 'Belum ada data kategori.',
            createdText: 'Kategori baru berhasil ditambahkan.', updatedText: 'Kategori berhasil diperbarui.',
            deletedText: 'Kategori berhasil dihapus.',
            columns: [
                { h: 'ID', cls: 'col-id', render: function (r) { return '#' + r.id; } },
                { h: 'Kategori', cls: 'strong', render: function (r) { return esc(r.nama); } },
                { h: 'Jumlah Buku', render: function (r) {
                    var n = Store.all('buku').filter(function (b) { return b.idKategori == r.id; }).length;
                    return '<span class="badge badge-muted">' + n + ' buku</span>';
                } }
            ],
            search: function (r) { return r.nama; },
            confirmText: function (r) { return 'Hapus kategori “' + r.nama + '”? Buku terkait akan menjadi tanpa kategori.'; },
            formFields: function () { return [{ name: 'nama', label: 'Nama Kategori', max: 50, required: true, placeholder: 'mis. Fiksi' }]; },
            toForm: function (r) { return { nama: r.nama }; },
            fromForm: function (f) { return { nama: f.nama.trim() }; },
            validate: function (f) { return f.nama.trim() ? null : 'Nama kategori wajib diisi.'; }
        },

        buku: {
            name: 'buku', icon: 'book',
            title: 'Kelola Buku', subtitle: 'Manajemen data master koleksi buku perpustakaan.',
            panel: 'Daftar Buku', unit: 'judul', addLabel: 'Tambah Buku', editTitle: 'Ubah Buku',
            formSub: 'Lengkapi judul dan kategori buku.',
            searchPlaceholder: 'Cari judul atau kategori…', emptyText: 'Belum ada data buku.',
            createdText: 'Buku baru berhasil ditambahkan.', updatedText: 'Data buku berhasil diperbarui.',
            deletedText: 'Buku berhasil dihapus.',
            columns: [
                { h: 'ID', cls: 'col-id', render: function (r) { return '#' + r.id; } },
                { h: 'Judul', cls: 'strong', render: function (r) { return esc(r.judul); } },
                { h: 'Kategori', render: function (r) {
                    var n = katNama(r.idKategori);
                    return n ? '<span class="badge badge-blue">' + esc(n) + '</span>' : '<span class="badge badge-muted">Tanpa kategori</span>';
                } }
            ],
            search: function (r) { return r.judul + ' ' + (katNama(r.idKategori) || ''); },
            confirmText: function (r) { return 'Hapus buku “' + r.judul + '”? Tindakan ini tidak dapat dibatalkan.'; },
            formFields: function () {
                return [
                    { name: 'judul', label: 'Judul Buku', max: 150, required: true, placeholder: 'mis. Laskar Pelangi' },
                    { name: 'idKategori', label: 'Kategori', type: 'select', options: katOptions }
                ];
            },
            toForm: function (r) { return { judul: r.judul, idKategori: r.idKategori == null ? '' : r.idKategori }; },
            fromForm: function (f) { return { judul: f.judul.trim(), idKategori: f.idKategori === '' ? null : +f.idKategori }; },
            validate: function (f) { return f.judul.trim() ? null : 'Judul buku wajib diisi.'; }
        },

        user: {
            name: 'user', icon: 'shield',
            title: 'Kelola User', subtitle: 'Manajemen akun pengguna yang dapat mengakses panel admin.',
            panel: 'Daftar User', unit: 'akun', addLabel: 'Tambah User', editTitle: 'Ubah User',
            formSub: 'Akun untuk mengakses panel admin.',
            searchPlaceholder: 'Cari nama atau username…', emptyText: 'Belum ada data user.',
            createdText: 'User baru berhasil ditambahkan.', updatedText: 'Data user berhasil diperbarui.',
            deletedText: 'User berhasil dihapus.',
            columns: [
                { h: 'ID', cls: 'col-id', render: function (r) { return '#' + r.id; } },
                { h: 'Nama User', cls: 'strong', render: function (r) {
                    return esc(r.nama) + (r.id === me.id ? ' <span class="badge badge-green" style="margin-left:6px">Anda</span>' : '');
                } },
                { h: 'Username', render: function (r) { return '<span class="badge badge-muted">@' + esc(r.username) + '</span>'; } }
            ],
            search: function (r) { return r.nama + ' ' + r.username; },
            canDelete: function (r) { return r.id !== me.id; },
            beforeDelete: function (r) { return r.id === me.id ? 'Anda tidak dapat menghapus akun yang sedang digunakan.' : null; },
            confirmText: function (r) { return 'Hapus user “' + r.nama + '”? Akun tidak akan bisa masuk lagi.'; },
            formFields: function (isEdit) {
                return [
                    { name: 'nama', label: 'Nama User', max: 50, required: true, placeholder: 'mis. Administrator' },
                    { name: 'username', label: 'Username', max: 50, required: true, placeholder: 'mis. admin' },
                    { name: 'password', label: 'Kata Sandi', type: 'password', required: !isEdit,
                      placeholder: '••••••••',
                      hint: isEdit ? 'Kosongkan bila tidak ingin mengganti kata sandi.' : '' }
                ];
            },
            toForm: function (r) { return { nama: r.nama, username: r.username, password: '' }; },
            fromForm: function (f) {
                var o = { nama: f.nama.trim(), username: f.username.trim() };
                if (f.password) { o.password = f.password; }
                return o;
            },
            validate: function (f, isEdit, rec) {
                if (!f.nama.trim() || !f.username.trim()) { return 'Nama dan username wajib diisi.'; }
                if (!isEdit && !f.password) { return 'Kata sandi wajib diisi untuk user baru.'; }
                var u = f.username.trim().toLowerCase();
                var dup = Store.all('user').filter(function (x) { return x.username.toLowerCase() === u && (!isEdit || x.id !== rec.id); }).length;
                return dup ? 'Username sudah dipakai. Silakan gunakan username lain.' : null;
            }
        },

        transaksi: {
            name: 'transaksi', icon: 'repeat',
            title: 'Kelola Transaksi', subtitle: 'Pencatatan peminjaman dan pengembalian buku oleh anggota.',
            panel: 'Daftar Transaksi', unit: 'transaksi', addLabel: 'Catat Peminjaman', editTitle: 'Ubah Transaksi',
            formSub: 'Pilih buku dan anggota, lalu tetapkan tanggal.',
            searchPlaceholder: 'Cari buku atau anggota…', emptyText: 'Belum ada data transaksi.',
            createdText: 'Peminjaman baru berhasil dicatat.', updatedText: 'Transaksi berhasil diperbarui.',
            deletedText: 'Transaksi berhasil dihapus.',
            columns: [
                { h: 'ID', cls: 'col-id', render: function (r) { return '#' + r.id; } },
                { h: 'Buku', cls: 'strong', render: function (r) { return esc(bukuJudul(r.idBuku)); } },
                { h: 'Anggota', render: function (r) { return esc(anggotaNama(r.idAnggota)); } },
                { h: 'Tgl Pinjam', render: function (r) { return fmtDate(r.tglPinjam); } },
                { h: 'Tgl Kembali', render: function (r) { return fmtDate(r.tglKembali); } },
                { h: 'Status', render: function (r) {
                    return r.status === 'dipinjam'
                        ? '<span class="badge badge-amber">Dipinjam</span>'
                        : '<span class="badge badge-green">Dikembalikan</span>';
                } }
            ],
            search: function (r) { return bukuJudul(r.idBuku) + ' ' + anggotaNama(r.idAnggota); },
            confirmText: function (r) { return 'Hapus transaksi #' + r.id + '? Tindakan ini tidak dapat dibatalkan.'; },
            extraActions: function (r) {
                if (r.status !== 'dipinjam') { return []; }
                return [{ label: 'Kembalikan', icon: 'undo', cls: 'btn-success', onClick: function (rec, refresh) {
                    Store.update('transaksi', rec.id, { status: 'dikembalikan', tglKembali: todayISO() });
                    toast('success', 'Buku ditandai sudah dikembalikan.'); refresh();
                } }];
            },
            formFields: function () {
                return [
                    { name: 'idBuku', label: 'Buku', type: 'select', required: true, options: function () {
                        return [{ value: '', label: '— Pilih buku —' }].concat(
                            Store.all('buku').sort(byJudul).map(function (b) { return { value: b.id, label: b.judul }; })); } },
                    { name: 'idAnggota', label: 'Anggota', type: 'select', required: true, options: function () {
                        return [{ value: '', label: '— Pilih anggota —' }].concat(
                            Store.all('anggota').sort(byNama).map(function (a) { return { value: a.id, label: a.nama }; })); } },
                    { name: 'tglPinjam', label: 'Tanggal Pinjam', type: 'date', required: true },
                    { name: 'tglKembali', label: 'Tanggal Kembali', type: 'date' },
                    { name: 'status', label: 'Status', type: 'select', options: [
                        { value: 'dipinjam', label: 'Dipinjam' }, { value: 'dikembalikan', label: 'Dikembalikan' }] }
                ];
            },
            defaults: function () { return { tglPinjam: todayISO(), status: 'dipinjam' }; },
            toForm: function (r) {
                return { idBuku: r.idBuku, idAnggota: r.idAnggota, tglPinjam: r.tglPinjam,
                    tglKembali: r.tglKembali || '', status: r.status };
            },
            fromForm: function (f) {
                var status = f.status === 'dikembalikan' ? 'dikembalikan' : 'dipinjam';
                var kembali = f.tglKembali ? f.tglKembali : null;
                if (status === 'dikembalikan' && !kembali) { kembali = todayISO(); }
                if (status === 'dipinjam') { kembali = null; }
                return { idBuku: +f.idBuku, idAnggota: +f.idAnggota, tglPinjam: f.tglPinjam, tglKembali: kembali, status: status };
            },
            validate: function (f) {
                if (!f.idBuku || !f.idAnggota || !f.tglPinjam) { return 'Buku, anggota, dan tanggal pinjam wajib diisi.'; }
                return null;
            }
        }
    };
    function byJudul(a, b) { return a.judul.localeCompare(b.judul); }
    function byNama(a, b) { return a.nama.localeCompare(b.nama); }

    // ---- Beranda ----
    function renderBeranda(host) {
        var a = Store.all('anggota').length, b = Store.all('buku').length, k = Store.all('kategori').length;
        var dipinjam = Store.all('transaksi').filter(function (t) { return t.status === 'dipinjam'; }).length;
        var recent = Store.all('transaksi').sort(function (x, y) { return y.id - x.id; }).slice(0, 6);
        var perKat = Store.all('kategori').map(function (kt) {
            return { nama: kt.nama, jml: Store.all('buku').filter(function (bk) { return bk.idKategori == kt.id; }).length };
        }).sort(function (x, y) { return y.jml - x.jml; }).slice(0, 6);
        var maxK = Math.max.apply(null, [1].concat(perKat.map(function (p) { return p.jml; })));
        var hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][new Date().getDay()];

        var stat = function (cls, ic, num, lbl) {
            return '<div class="stat"><div class="stat-ic ' + cls + '">' + icon(ic) +
                '</div><div><div class="num">' + nf(num) + '</div><div class="lbl">' + lbl + '</div></div></div>';
        };
        var recentRows = recent.length ? recent.map(function (r) {
            var badge = r.status === 'dipinjam' ? 'badge-amber">Dipinjam' : 'badge-green">Dikembalikan';
            return '<tr><td class="strong">' + esc(bukuJudul(r.idBuku)) + '</td><td>' + esc(anggotaNama(r.idAnggota)) +
                '</td><td>' + fmtDate(r.tglPinjam) + '</td><td><span class="badge ' + badge + '</span></td></tr>';
        }).join('') : '';
        var bars = perKat.map(function (p) {
            var pct = Math.max(4, Math.round(p.jml / maxK * 100));
            return '<div class="row"><div class="top"><span>' + esc(p.nama) + '</span><span>' + nf(p.jml) +
                ' buku</span></div><div class="track"><div class="fill" style="width:' + pct + '%"></div></div></div>';
        }).join('');

        host.innerHTML =
            '<div class="page-head"><h1>Beranda</h1><p>Halo, ' + esc(me.nama) +
            '! Berikut ringkasan aktivitas perpustakaan — ' + hari + ', ' + fmtDate(todayISO()) + '.</p></div>' +
            '<div class="stats">' +
            stat('i1', 'users', a, 'Total Anggota') + stat('i2', 'book', b, 'Total Buku') +
            stat('i3', 'layers', k, 'Total Kategori') + stat('i4', 'repeat', dipinjam, 'Sedang Dipinjam') +
            '</div><div class="grid-2"><div class="card"><div class="card-head"><h2>Peminjaman Terbaru</h2>' +
            '<div class="spacer"></div><a href="transaksi.html" class="btn btn-ghost btn-sm">Lihat semua</a></div>' +
            (recent.length
                ? '<div class="table-wrap"><table class="data"><thead><tr><th>Buku</th><th>Anggota</th><th>Tgl Pinjam</th><th>Status</th></tr></thead><tbody>' + recentRows + '</tbody></table></div>'
                : '<div class="empty"><div class="empty-icon">' + icon('repeat') + '</div><p>Belum ada transaksi peminjaman.</p></div>') +
            '</div><div class="card"><div class="card-head"><h2>Koleksi per Kategori</h2></div>' +
            (perKat.length ? '<div class="barlist">' + bars + '</div>' : '<div class="empty"><p>Belum ada kategori.</p></div>') +
            '<div class="card-pad" style="border-top:1px solid var(--line);display:flex;gap:10px;flex-wrap:wrap">' +
            '<a href="anggota.html" class="btn btn-ghost btn-sm">' + icon('users', 15) + ' Tambah Anggota</a>' +
            '<a href="buku.html" class="btn btn-ghost btn-sm">' + icon('book', 15) + ' Tambah Buku</a>' +
            '<a href="transaksi.html" class="btn btn-ghost btn-sm">' + icon('repeat', 15) + ' Catat Pinjam</a>' +
            '</div></div></div>';
    }

    // ---- Laporan ----
    function renderLaporan(host) {
        var st = viewState.laporan || (viewState.laporan = { dari: '', sampai: '', status: '' });
        var rows = Store.all('transaksi').slice().sort(function (x, y) { return y.tglPinjam < x.tglPinjam ? -1 : 1; });
        rows = rows.filter(function (r) {
            if (st.dari && r.tglPinjam < st.dari) { return false; }
            if (st.sampai && r.tglPinjam > st.sampai) { return false; }
            if (st.status && r.status !== st.status) { return false; }
            return true;
        });
        var total = rows.length;
        var pinjam = rows.filter(function (r) { return r.status === 'dipinjam'; }).length;
        var kembali = total - pinjam;
        var anggotaSet = {}; rows.forEach(function (r) { if (r.idAnggota) { anggotaSet[r.idAnggota] = 1; } });
        var perKat = {};
        rows.forEach(function (r) { var n = katNama(Store.find('buku', r.idBuku) ? Store.find('buku', r.idBuku).idKategori : null) || 'Tanpa kategori'; perKat[n] = (perKat[n] || 0) + 1; });
        var katArr = Object.keys(perKat).map(function (n) { return { nama: n, jml: perKat[n] }; }).sort(function (a, b) { return b.jml - a.jml; });
        var maxK = Math.max.apply(null, [1].concat(katArr.map(function (p) { return p.jml; })));

        var stat = function (cls, ic, num, lbl) {
            return '<div class="stat"><div class="stat-ic ' + cls + '">' + icon(ic) +
                '</div><div><div class="num">' + nf(num) + '</div><div class="lbl">' + lbl + '</div></div></div>';
        };
        var tableRows = rows.length ? rows.map(function (r) {
            var badge = r.status === 'dipinjam' ? 'badge-amber">Dipinjam' : 'badge-green">Dikembalikan';
            return '<tr><td class="col-id">#' + r.id + '</td><td class="strong">' + esc(bukuJudul(r.idBuku)) +
                '</td><td>' + esc(anggotaNama(r.idAnggota)) + '</td><td>' + fmtDate(r.tglPinjam) + '</td><td>' +
                fmtDate(r.tglKembali) + '</td><td><span class="badge ' + badge + '</span></td></tr>';
        }).join('') : '';
        var bars = katArr.map(function (p) {
            var pct = Math.round(p.jml / maxK * 100);
            return '<div class="row"><div class="top"><span>' + esc(p.nama) + '</span><span>' + nf(p.jml) +
                '×</span></div><div class="track"><div class="fill" style="width:' + pct + '%"></div></div></div>';
        }).join('');

        host.innerHTML =
            '<div class="page-head"><h1>Laporan Peminjaman</h1><p>Rekapitulasi sirkulasi buku berdasarkan rentang tanggal dan status.</p></div>' +
            '<div class="card no-print"><div class="card-pad"><div class="filterbar">' +
            '<div class="field"><label>Dari Tanggal</label><input type="date" id="f_dari" value="' + esc(st.dari) + '"></div>' +
            '<div class="field"><label>Sampai Tanggal</label><input type="date" id="f_sampai" value="' + esc(st.sampai) + '"></div>' +
            '<div class="field"><label>Status</label><select id="f_status">' +
            '<option value="">Semua status</option>' +
            '<option value="dipinjam"' + (st.status === 'dipinjam' ? ' selected' : '') + '>Dipinjam</option>' +
            '<option value="dikembalikan"' + (st.status === 'dikembalikan' ? ' selected' : '') + '>Dikembalikan</option>' +
            '</select></div>' +
            '<button class="btn btn-primary" id="f_apply">' + icon('search', 16) + ' Terapkan</button>' +
            '<button class="btn btn-ghost" id="f_reset">Reset</button>' +
            '<button class="btn btn-ghost" id="f_print">' + icon('printer', 16) + ' Cetak</button>' +
            '</div></div></div>' +
            '<div class="stats">' +
            stat('i1', 'repeat', total, 'Total Peminjaman') + stat('i4', 'clock', pinjam, 'Sedang Dipinjam') +
            stat('i3', 'check', kembali, 'Sudah Dikembalikan') + stat('i2', 'users', Object.keys(anggotaSet).length, 'Anggota Terlibat') +
            '</div><div class="grid-2"><div class="card"><div class="card-head"><h2>Rincian Transaksi</h2>' +
            '<div class="spacer"></div><div class="sub">' + fmtDate(st.dari) + ' – ' + fmtDate(st.sampai) + '</div></div>' +
            (rows.length
                ? '<div class="table-wrap"><table class="data"><thead><tr><th class="col-id">ID</th><th>Buku</th><th>Anggota</th><th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Status</th></tr></thead><tbody>' + tableRows + '</tbody></table></div>'
                : '<div class="empty"><div class="empty-icon">' + icon('chart') + '</div><p>Tidak ada transaksi pada rentang/status yang dipilih.</p></div>') +
            '</div><div class="card"><div class="card-head"><h2>Peminjaman per Kategori</h2></div>' +
            (katArr.length ? '<div class="barlist">' + bars + '</div>' : '<div class="empty"><p>Belum ada data.</p></div>') +
            '</div></div>';

        $('#f_apply', host).onclick = function () {
            st.dari = $('#f_dari', host).value; st.sampai = $('#f_sampai', host).value; st.status = $('#f_status', host).value;
            renderLaporan(host);
        };
        $('#f_reset', host).onclick = function () { viewState.laporan = { dari: '', sampai: '', status: '' }; renderLaporan(host); };
        $('#f_print', host).onclick = function () { window.print(); };
    }

    // ---- Kerangka (sidebar + topbar) ----
    function buildChrome(current) {
        var nav = [
            ['beranda', 'home', 'Beranda', 'index.html', null],
            ['anggota', 'users', 'Kelola Anggota', 'anggota.html', 'Data Master'],
            ['buku', 'book', 'Kelola Buku', 'buku.html', null],
            ['kategori', 'layers', 'Kelola Kategori', 'kategori.html', null],
            ['user', 'shield', 'Kelola User', 'user.html', null],
            ['transaksi', 'repeat', 'Kelola Transaksi', 'transaksi.html', 'Sirkulasi'],
            ['laporan', 'chart', 'Laporan Peminjaman', 'laporan.html', 'Reporting']
        ];
        var items = nav.map(function (n) {
            var group = n[4] ? '<div class="nav-group">' + n[4] + '</div>' : '';
            var active = n[0] === current ? ' active' : '';
            return group + '<a class="nav-item' + active + '" href="' + n[3] + '">' + icon(n[1]) + ' ' + n[2] + '</a>';
        }).join('');

        var initial = (me.nama || 'A').charAt(0).toUpperCase();
        var app = document.createElement('div');
        app.className = 'app';
        app.id = 'app';
        app.innerHTML =
            '<aside class="sidebar" id="sidebar"><div class="sidebar-head"><span class="brand-mark">' + icon('book-open', 20) +
            '</span><div class="brand-text"><strong>Perpus Admin</strong><small>Panel Administrator</small></div></div>' +
            '<nav class="nav">' + items + '</nav>' +
            '<div class="sidebar-foot">&copy; ' + new Date().getFullYear() + ' Perpustakaan &middot; v1.0</div></aside>' +
            '<div class="sidebar-overlay" id="sidebarOverlay"></div>' +
            '<div class="main"><header class="topbar">' +
            '<button class="icon-btn" id="sidebarToggle" type="button" aria-label="Buka atau tutup menu">' + icon('menu', 20) + '</button>' +
            '<a class="topbar-brand" href="index.html"><span class="brand-mark">' + icon('book-open', 18) + '</span> Perpus Admin</a>' +
            '<div class="topbar-right"><div class="user-chip"><span class="user-avatar">' + esc(initial) +
            '</span><span class="user-meta"><span class="user-name">' + esc(me.nama) +
            '</span><span class="user-role">Administrator</span></span></div>' +
            '<a class="logout-link" id="logout" href="#">' + icon('logout', 17) + ' Keluar</a></div></header>' +
            '<main class="content" id="view"></main></div>';
        document.body.appendChild(app);

        var wide = window.matchMedia('(min-width: 1025px)');
        $('#sidebarToggle').addEventListener('click', function () {
            app.classList.toggle(wide.matches ? 'nav-collapsed' : 'nav-open');
        });
        $('#sidebarOverlay').addEventListener('click', function () { app.classList.remove('nav-open'); });
        $('#logout').addEventListener('click', function (e) {
            e.preventDefault(); Auth.logout(); location.replace('login.html');
        });
    }

    // ---- Dispatch halaman (multi-file) ----
    var pages = {
        beranda: renderBeranda,
        anggota: function (h) { crudView(h, CFG.anggota); },
        buku: function (h) { crudView(h, CFG.buku); },
        kategori: function (h) { crudView(h, CFG.kategori); },
        user: function (h) { crudView(h, CFG.user); },
        transaksi: function (h) { crudView(h, CFG.transaksi); },
        laporan: renderLaporan
    };
    var PAGE = document.body.getAttribute('data-page') || 'beranda';
    if (!pages[PAGE]) { PAGE = 'beranda'; }

    buildChrome(PAGE);
    pages[PAGE]($('#view'));
})();
