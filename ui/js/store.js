/* store.js — lapisan data antarmuka (localStorage).
 *
 * Catatan: ini PROTOTIPE UI. Penyimpanan dan autentikasi sebenarnya
 * berada di sisi server (lihat PRD, bagian "di luar cakupan"). Data
 * disimpan di peramban hanya agar antarmuka dapat dicoba tanpa backend.
 */
(function (global) {
    'use strict';

    var KEY = 'perpus_db_v1';

    function iso(d) { return d.toISOString().slice(0, 10); }
    function daysAgo(n) {
        var d = new Date();
        d.setHours(12, 0, 0, 0);
        d.setDate(d.getDate() - n);
        return iso(d);
    }

    function seed() {
        var kategori = ['Fiksi', 'Non-Fiksi', 'Pelajaran', 'Teknologi', 'Sejarah', 'Sains', 'Agama']
            .map(function (n, i) { return { id: i + 1, nama: n }; });
        var byName = function (n) { return kategori.filter(function (k) { return k.nama === n; })[0].id; };

        var bukuRaw = [
            ['Laskar Pelangi', 'Fiksi'], ['Bumi Manusia', 'Fiksi'], ['Negeri 5 Menara', 'Fiksi'],
            ['Atomic Habits', 'Non-Fiksi'], ['Filosofi Teras', 'Non-Fiksi'],
            ['Sapiens: Riwayat Singkat Umat Manusia', 'Sejarah'], ['Sejarah Indonesia Modern', 'Sejarah'],
            ['Pemrograman Web dengan PHP & MySQL', 'Teknologi'], ['Algoritma dan Struktur Data', 'Teknologi'],
            ['Dasar-Dasar Pemrograman Python', 'Teknologi'],
            ['Matematika untuk SMA Kelas XII', 'Pelajaran'], ['Fisika Dasar untuk Perguruan Tinggi', 'Sains']
        ];
        var buku = bukuRaw.map(function (b, i) { return { id: i + 1, judul: b[0], idKategori: byName(b[1]) }; });

        var anggota = ['Budi Santoso', 'Siti Nurhaliza', 'Ahmad Fauzi', 'Dewi Lestari', 'Rizki Ramadhan',
            'Putri Maharani', 'Eko Prasetyo', 'Indah Permatasari', 'Agus Salim', 'Maya Anggraini']
            .map(function (n, i) { return { id: i + 1, nama: n }; });

        var user = [
            { id: 1, nama: 'Administrator', username: 'admin', password: 'admin123' },
            { id: 2, nama: 'Staf Sirkulasi', username: 'petugas', password: 'petugas123' }
        ];

        var T = function (idBuku, idAnggota, pinjam, kembali) {
            return {
                idBuku: idBuku, idAnggota: idAnggota,
                tglPinjam: daysAgo(pinjam),
                tglKembali: kembali == null ? null : daysAgo(kembali),
                status: kembali == null ? 'dipinjam' : 'dikembalikan'
            };
        };
        var tx = [T(1, 1, 3, null), T(8, 2, 5, null), T(4, 3, 2, null), T(11, 5, 14, 7),
            T(6, 4, 20, 12), T(9, 7, 1, null), T(3, 6, 30, 23), T(12, 8, 9, null)]
            .map(function (t, i) { t.id = i + 1; return t; });

        return {
            kategori: kategori, buku: buku, anggota: anggota, user: user, transaksi: tx,
            seq: { kategori: 7, buku: 12, anggota: 10, user: 2, transaksi: 8 }
        };
    }

    var db;
    try {
        var raw = localStorage.getItem(KEY);
        db = raw ? JSON.parse(raw) : seed();
    } catch (e) { db = seed(); }

    function save() { localStorage.setItem(KEY, JSON.stringify(db)); }
    if (!localStorage.getItem(KEY)) { save(); }

    var clone = function (o) { return JSON.parse(JSON.stringify(o)); };

    global.Store = {
        all: function (ent) { return clone(db[ent]); },
        find: function (ent, id) {
            var r = db[ent].filter(function (x) { return x.id == id; })[0];
            return r ? clone(r) : null;
        },
        create: function (ent, obj) {
            db.seq[ent] = (db.seq[ent] || 0) + 1;
            obj.id = db.seq[ent];
            db[ent].push(obj);
            save();
            return obj;
        },
        update: function (ent, id, patch) {
            for (var i = 0; i < db[ent].length; i++) {
                if (db[ent][i].id == id) {
                    Object.keys(patch).forEach(function (k) { db[ent][i][k] = patch[k]; });
                    save();
                    return;
                }
            }
        },
        remove: function (ent, id) {
            db[ent] = db[ent].filter(function (x) { return x.id != id; });
            // Bersihkan relasi mengikuti perilaku ON DELETE SET NULL.
            if (ent === 'kategori') { db.buku.forEach(function (b) { if (b.idKategori == id) b.idKategori = null; }); }
            if (ent === 'buku') { db.transaksi.forEach(function (t) { if (t.idBuku == id) t.idBuku = null; }); }
            if (ent === 'anggota') { db.transaksi.forEach(function (t) { if (t.idAnggota == id) t.idAnggota = null; }); }
            save();
        },
        reset: function () { db = seed(); save(); }
    };

    global.Auth = {
        login: function (u, p) {
            var f = db.user.filter(function (x) { return x.username === u && x.password === p; })[0];
            if (f) {
                sessionStorage.setItem('perpus_auth', JSON.stringify({ id: f.id, nama: f.nama, username: f.username }));
                return true;
            }
            return false;
        },
        user: function () {
            try { return JSON.parse(sessionStorage.getItem('perpus_auth')); } catch (e) { return null; }
        },
        logout: function () { sessionStorage.removeItem('perpus_auth'); }
    };
})(window);
