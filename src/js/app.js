/* STOKPEDIA - Sistem Manajemen Inventaris
   Halaman: Login, Dashboard, Data Barang, Kategori, Supplier, Barang Masuk/Keluar, Riwayat Transaksi
   Akun demo: username "admin" / password "admin123" */

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

/* ---------- Animasi ---------- */
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const ease = (k) => 1 - Math.pow(1 - k, 3);
function tween(el, from, to, ms, fmt = (v) => v) {
  cancelAnimationFrame(el._r);
  if (reduced || from === to) { el.textContent = fmt(to); return; }
  const t0 = performance.now();
  const step = (t) => { const k = Math.min(1, (t - t0) / ms); el.textContent = fmt(Math.round(from + (to - from) * ease(k))); if (k < 1) el._r = requestAnimationFrame(step); };
  el._r = requestAnimationFrame(step);
}
const numTo = (el, to) => tween(el, parseInt(el.textContent, 10) || 0, to, 350);
function playIntro() {
  $$('.grid-stat, .grid-2, #tb, #nl').forEach((g) => [...g.children].forEach((c, i) => c.style.setProperty('--i', i)));
  $$('[data-count]').forEach((el) => tween(el, 0, +el.dataset.count, 900, fmtNum));
  const page = $('#page');
  if (page) setTimeout(() => page.classList.remove('intro'), 1400);
}

/* ---------- Ikon & logo ---------- */
const ico = {
  user: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>',
  lock: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><circle cx="12" cy="15.5" r="1" fill="currentColor"/></svg>',
  eye: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>',
  eyeOff: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="M3 3l18 18"/></svg>',
  bell: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.300 21a1.940 1.940 0 0 0 3.400 0"/></svg>',
  trash: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.200" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M6 6l1 14a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1l1-14M10 11v6M14 11v6"/></svg>',
  logout: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h4"/><path d="M10 12h10M16 8l4 4-4 4"/></svg>',
  search: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4-4"/></svg>',
  warn: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l10 18H2L12 3z"/><path d="M12 10v5M12 18v.5"/></svg>',
};
const logo = (s = 48) => `<img src="assets/logo.png" alt="Logo STOKPEDIA" width="${s}" height="${s}" class="rounded-full bg-white object-contain" style="width:${s}px;height:${s}px" />`;

/* ---------- Data (disimpan di localStorage) ---------- */
const seed = {
  kategori: [
    { nama: 'ATK' }, { nama: 'Elektronik' }, { nama: 'Perabot' }, { nama: 'Kebersihan' },
  ],
  barang: [
    { kode: 'BRG-001', nama: 'Kertas A4 80 gsm', kategori: 'ATK', lokasi: 'Rak A1', stok: 120, min: 24 },
    { kode: 'BRG-002', nama: 'Pulpen Hitam', kategori: 'ATK', lokasi: 'Rak A1', stok: 18, min: 24 },
    { kode: 'BRG-003', nama: 'Mouse Wireless', kategori: 'Elektronik', lokasi: 'Rak B1', stok: 35, min: 10 },
    { kode: 'BRG-004', nama: 'Kabel HDMI 2 m', kategori: 'Elektronik', lokasi: 'Rak B2', stok: 0, min: 12 },
    { kode: 'BRG-005', nama: 'Tinta Printer Hitam', kategori: 'Elektronik', lokasi: 'Rak B3', stok: 6, min: 10 },
    { kode: 'BRG-006', nama: 'Map Folder', kategori: 'ATK', lokasi: 'Rak A3', stok: 64, min: 20 },
    { kode: 'BRG-007', nama: 'Keyboard Wireless', kategori: 'Elektronik', lokasi: 'Rak B1', stok: 22, min: 8 },
  ],
  supplier: [
    { nama: 'PT Sumber Jaya', kontak: 'Udin', telepon: '0812-1111-2222', alamat: 'Jakarta' },
    { nama: 'PT Jaya Jakarta', kontak: 'Cerine', telepon: '0812-1234-5678', alamat: 'Bekasi' },
    { nama: 'UD Berkah Ajadi', kontak: 'Agus', telepon: '0812-0000-2154', alamat: 'Bogor' },
  ],
  transaksi: [
    { tgl: '2026-11-18T10:42', barang: 'Kertas A4 80 gsm', jenis: 'Masuk', jumlah: 50, petugas: 'Petugas A', ket: 'Pembelian Bulanan' },
    { tgl: '2026-11-18T09:15', barang: 'Pulpen Hitam', jenis: 'Keluar', jumlah: 12, petugas: 'Petugas A', ket: 'Dipakai kantor' },
    { tgl: '2026-11-17T16:03', barang: 'Mouse Wireless', jenis: 'Keluar', jumlah: 3, petugas: 'Petugas B', ket: 'Divisi IT' },
    { tgl: '2026-11-17T11:20', barang: 'Map Folder', jenis: 'Masuk', jumlah: 20, petugas: 'Petugas B', ket: 'Restok' },
    { tgl: '2026-11-16T14:05', barang: 'Keyboard Wireless', jenis: 'Keluar', jumlah: 7, petugas: 'Petugas B', ket: 'Divisi IT' },
  ],
};
seed.pengguna = [
  {
    nama: 'Admin Utama',
    username: 'rahma',
    loginUsername: 'admin',
    peran: 'Administrator',
    status: 'Aktif',
    password: 'admin123',
    email: '',
    foto: ''
  },
  {
    nama: 'Petugas Gudang',
    username: 'asep123',
    loginUsername: 'petugas',
    peran: 'Petugas',
    status: 'Aktif',
    password: 'petugas123',
    email: '',
    foto: ''
  },
  {
    nama: 'Pimpinan',
    username: 'yohan123',
    loginUsername: 'pimpinan',
    peran: 'Pimpinan',
    status: 'Aktif',
    password: 'pimpinan123',
    email: '',
    foto: ''
  },
];
seed.v = 2;
seed.setting = { min: 10, notif: true };
seed.profil = { nama: 'Admin Utama', email: '', foto: '', password: 'admin123' };
seed.lokasi = ['C1', 'C2', 'C3', 'C4', 'A1', 'A2', 'A3', 'A4', 'B1', 'B2', 'B3', 'B4'].map((k) => ({ kode: k, nama: 'Rak ' + k }));
let db;
try { db = JSON.parse(localStorage.getItem('stokpedia-db')) || structuredClone(seed); } catch { db = structuredClone(seed); }
db.pengguna ||= structuredClone(seed.pengguna);
db.setting ||= { ...seed.setting };
db.profil ||= { ...seed.profil };
if (!Array.isArray(db.lokasi) || db.lokasi.length === 0) {
  db.lokasi = structuredClone(seed.lokasi);
}
// Pastikan seluruh rak pada denah PDF tersedia, termasuk pada data lama yang
// sebelumnya menyimpan daftar lokasi kosong atau belum lengkap.
seed.lokasi.forEach((rak) => {
  if (!db.lokasi.some((lokasi) => lokasi.kode === rak.kode)) db.lokasi.push(structuredClone(rak));
});
if (db.v !== 2) { db.v = 2; db.pengguna = structuredClone(seed.pengguna); db.lokasi = structuredClone(seed.lokasi); }
db.pengguna.forEach((u) => { if (!u.password && u.username !== 'Admin') u.password = { 'Petugas 1': 'petugas123', Pimpinan: 'pimpinan123' }[u.username] || ''; });
db.pengguna.forEach((u) => {
  if (u.peran === 'Administrator') {
    u.loginUsername = 'admin';
    u.password = 'admin123';
  } else if (u.peran === 'Petugas') {
    u.loginUsername = 'petugas';
    u.password = 'petugas123';
  } else if (u.peran === 'Pimpinan') {
    u.loginUsername = 'pimpinan';
    u.password = 'pimpinan123';
    u.status = 'Aktif';
  }
});

localStorage.setItem('stokpedia-db', JSON.stringify(db));
const save = () => { try { localStorage.setItem('stokpedia-db', JSON.stringify(db)); } catch {} };
const getUser = () => { try { return JSON.parse(localStorage.getItem('stokpedia-user')); } catch { return null; } };
const me = () => db.pengguna.find((u) => u.username === (getUser() || {}).username) || {};

const status = (b) => (b.stok <= 0 ? 'Habis' : b.stok <= b.min ? 'Menipis' : 'Aman');
const fmtNum = (n) => Number(n).toLocaleString('id-ID');
const fmtTgl = (iso) => { const [d, t] = iso.split('T'); const [y, m, dd] = d.split('-'); return `${dd}/${m}/${y} ${t}`; };
const toast = (msg, err) => { const t = $('#toast'); t.textContent = msg; t.className = 'toast show' + (err ? ' err' : ''); clearTimeout(toast.t); toast.t = setTimeout(() => (t.className = 'toast'), 2500); };

/* ---------- Kerangka halaman ---------- */
const avatar = (s) => (me().foto ? `<img src="${me().foto}" alt="" class="rounded-full object-cover bg-white" style="width:${s}px;height:${s}px" />` : logo(s));
const menu = [
  ['dashboard', 'Dashboard'], ['barang', 'Data Barang'], ['kategori', 'Kategori Barang'], ['supplier', 'Data Supplier'],
  ['masuk', 'Barang Masuk'], ['keluar', 'Barang Keluar'], ['riwayat', 'Riwayat Transaksi'], ['laporan', 'Laporan Inventaris'],
  ['pengguna', 'Manajemen Pengguna'], ['pengaturan', 'Pengaturan'], ['gudang', 'Lokasi Gudang'],
];
const titles = { dashboard: 'Dashboard', barang: 'Data Barang', kategori: 'Kategori Barang', supplier: 'Data Supplier', masuk: 'Barang Masuk', keluar: 'Barang Keluar', riwayat: 'Riwayat Transaksi', laporan: 'Laporan Inventaris', notifikasi: 'Notifikasi', pengguna: 'Manajemen Pengguna', pengaturan: 'Pengaturan', lokasi: 'Lokasi Gudang' };

function shell(route, body) {
  const u = getUser() || { name: 'Nama Pengguna', role: 'userRole' };
  const title = titles[route] || (menu.find((m) => m[0] === route) || [0, 'Halaman'])[1];
  return `
  <div class="shell flex min-h-screen">
    <aside class="no-print sidebar w-[228px] shrink-0 bg-side border-r border-gray-700 flex flex-col sticky top-0 h-screen px-[22px] py-6">
      <div class="flex justify-center mb-8">${logo(52)}</div>
      <nav class="flex flex-col gap-[7px] overflow-y-auto">
        ${menu.filter(([k]) => u.role === 'Administrator' || !['pengguna'].includes(k)).map(([k, l]) => `<a href="#/${k}" class="nav-item ${k === route ? 'active' : ''}">${l}</a>`).join('')}
      </nav>
      <div class="mt-auto pt-6">
        <div class="bg-brand-900 text-white rounded-xl px-3 py-2.5 flex items-center gap-2.5">
          <span id="sb-av" class="shrink-0">${avatar(36)}</span>
          <div class="min-w-0"><div id="sb-name" class="text-[15px] leading-tight truncate">${esc(u.name)}</div><div class="text-[11px] text-white/70">${esc(u.role)}</div></div>
        </div>
      </div>
    </aside>
    <main class="flex-1 min-w-0">
      <header class="no-print bg-ink text-white h-[72px] px-[30px] flex items-center justify-between">
        <h1 class="text-[22px] font-semibold">${title}</h1>
        <div class="flex items-center gap-3"><a href="#/notifikasi" aria-label="Notifikasi" class="relative text-white">${ico.bell}${(db.setting.notif && db.barang.some((b) => status(b) !== 'Aman')) ? '<span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-danger-700"></span>' : ''}</a><button id="logout" title="Keluar" aria-label="Keluar" class="btn bg-danger-100 text-danger-700 border border-danger-700 w-8 h-7">${ico.logout}</button></div>
      </header>
      <section id="page" class="p-[30px] intro">${body}</section>
    </main>
  </div>`;
}

/* ---------- Login ---------- */
const eyeBtn = '<button type="button" id="eye" aria-label="Tampilkan password" class="text-gray-500">${ico.eyeOff}</button>';
function viewLogin() {
  return `
  <div class="min-h-screen flex items-center justify-center p-4">
    <form id="login" class="login-card bg-card rounded-[22px] w-[300px] px-[22px] pt-[24px] pb-[30px] shadow-[0_6px_20px_rgba(0,0,0,.08)]" novalidate>
      <div class="flex flex-col items-center text-center">${logo(44)}<h1 class="text-[22px] font-bold text-gray-900 mt-1">STOKPEDIA</h1><p class="text-[11px] text-gray-600 mt-1">Sistem Manajemen Inventaris</p></div>
      <div class="mt-8 flex flex-col gap-5">
        <label class="auth-field">${ico.user}<input id="lu" placeholder="Username" autocomplete="username" /></label>
        <div class="auth-field">${ico.lock}<input id="lp" type="password" placeholder="Password" autocomplete="current-password" />${eyeBtn.replace('${ico.eyeOff}', ico.eyeOff)}</div>
      </div>
      <p id="lerr" class="text-danger-700 text-[11px] mt-3 min-h-[16px] text-center"></p>
      <button class="btn btn-primary w-full h-9 mt-3 text-[13px] rounded-md">Login</button>
      <p class="text-center text-[11px] mt-3 text-gray-600">Tidak punya akun? <a href="#/daftar" class="font-bold text-gray-900">Buat</a></p>
    </form>
  </div>`;
}
function bindEye(fields) {
  $('#eye').onclick = () => {
    const show = $(fields[0]).type === 'password';
    fields.forEach((f) => ($(f).type = show ? 'text' : 'password'));
    $('#eye').innerHTML = show ? ico.eye : ico.eyeOff;
    $('#eye').setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
  };
}
const shake = () => { const f = $('form'); f.classList.remove('shake'); void f.offsetWidth; f.classList.add('shake'); };
function bindLogin() {
  bindEye(['#lp']);
  $('#login').onsubmit = (e) => {
    e.preventDefault();
    const u = $('#lu').value.trim(), p = $('#lp').value;
    const fail = (m) => { $('#lerr').textContent = m; shake(); };
    if (!u || !p) return fail('Username dan password wajib diisi.');
    const akun = db.pengguna.find((x) =>
  (x.loginUsername || x.username).toLowerCase() === u.toLowerCase());
    if (!akun || !akun.password || p !== akun.password) return fail('Username atau password salah.');
    if (akun.status !== 'Aktif') return fail('Akun nonaktif, hubungi Administrator.');
    localStorage.setItem('stokpedia-user', JSON.stringify({ name: akun.nama, role: akun.peran, username: akun.username }));
    location.hash = '#/dashboard';
  };
}
function viewDaftar() {
  return `
  <div class="min-h-screen flex items-center justify-center p-4">
    <form id="daftar" class="login-card bg-card rounded-[22px] w-[320px] px-[22px] pt-[24px] pb-[30px] shadow-[0_6px_20px_rgba(0,0,0,.08)]" novalidate>
      <div class="flex flex-col items-center text-center">${logo(44)}<h1 class="text-[22px] font-bold text-gray-900 mt-1">Buat Akun</h1><p class="text-[11px] text-gray-600 mt-1">Daftar untuk memakai STOKPEDIA</p></div>
      <div class="mt-6 flex flex-col gap-4">
        <label class="auth-field">${ico.user}<input id="dn" placeholder="Nama lengkap" autocomplete="name" /></label>
        <label class="auth-field">${ico.user}<input id="du" placeholder="Username" autocomplete="username" /></label>
        <div class="auth-field">${ico.lock}<input id="dp" type="password" placeholder="Password (min. 6 karakter)" autocomplete="new-password" />${eyeBtn.replace('${ico.eyeOff}', ico.eyeOff)}</div>
        <div class="auth-field">${ico.lock}<input id="dk" type="password" placeholder="Konfirmasi password" autocomplete="new-password" /></div>
      </div>
      <p id="derr" class="text-danger-700 text-[11px] mt-3 min-h-[16px] text-center"></p>
      <button class="btn btn-primary w-full h-9 mt-3 text-[13px] rounded-md">Daftar</button>
      <p class="text-center text-[11px] mt-3 text-gray-600">Sudah punya akun? <a href="#/login" class="font-bold text-gray-900">Masuk</a></p>
    </form>
  </div>`;
}
function bindDaftar() {
  bindEye(['#dp', '#dk']);
  $('#daftar').onsubmit = (e) => {
    e.preventDefault();
    const nama = $('#dn').value.trim(), u = $('#du').value.trim(), p = $('#dp').value, k = $('#dk').value;
    const fail = (m) => { $('#derr').textContent = m; shake(); };
    if (!nama || !u || !p || !k) return fail('Semua kolom wajib diisi.');
    if (!/^[A-Za-z0-9_]{4,20}$/.test(u)) return fail('Username 4-20 karakter: huruf, angka, atau _ (tanpa spasi).');
    if (db.pengguna.some((x) => x.username.toLowerCase() === u.toLowerCase())) return fail('Username sudah dipakai.');
    if (p.length < 6) return fail('Password minimal 6 karakter.');
    if (p !== k) return fail('Konfirmasi password tidak sama.');
    db.pengguna.push({ nama, username: u, peran: 'Petugas', status: 'Aktif', password: p, email: '', foto: '' });
    save(); location.hash = '#/login'; toast('Akun berhasil dibuat, silakan login');
  };
}

/* ---------- Dashboard ---------- */
function viewDashboard() {
  const tipis = db.barang.filter((b) => status(b) !== 'Aman');
  const paling = [...db.barang].sort((a, b) => a.stok - b.stok).slice(0, 5);
  const act = [...db.transaksi].sort((a, b) => b.tgl.localeCompare(a.tgl)).slice(0, 5);
  const today = new Date().toISOString().slice(0, 10);
  const trxHariIni = db.transaksi.filter((t) => t.tgl.startsWith(today)).length;
  const stat = (l, v, tag, cls) => `<div class="bg-card rounded-xl p-5"><div class="text-[15px] text-gray-600">${l}</div><div class="text-[32px] font-medium leading-tight my-1" data-count="${v}">${fmtNum(v)}</div><span class="pill !font-medium !text-[11px] !py-0 ${cls}">${tag}</span></div>`;
  const card = (t, rows) => `<div class="bg-card rounded-2xl px-7 py-7"><h2 class="text-[22px] font-semibold mb-4">${t}</h2>${rows}</div>`;
  const row = 'flex items-center border-b border-gray-800 py-3 text-[17px]';
  return `
  <div class="grid-stat grid grid-cols-4 gap-9 max-[1100px]:gap-4">
    ${stat('Jenis barang', db.barang.length, 'Terdaftar', 'bg-[#E3ECF4] text-[#2F5E8E]')}
    ${stat('Total Stock', db.barang.reduce((a, b) => a + b.stok, 0), 'Semua Barang', 'bg-[#E3ECF4] text-[#2F5E8E]')}
    ${stat('Stock Menipis', tipis.length, 'Restock', 'bg-warn-100 text-warn-700')}
    ${stat('Transaksi', trxHariIni || act.length, trxHariIni ? 'Hari ini' : 'Terbaru', 'bg-[#E3ECF4] text-[#2F5E8E]')}
  </div>
  <div class="bg-warn-100 text-warn-700 rounded-xl mt-7 px-7 py-4 flex items-center gap-4 justify-between">
    <div class="flex items-center gap-4">${ico.warn}<div><div class="font-semibold text-[15px]">${tipis.length} barang perlu di isi ulang</div><div class="text-[13px]">stok sudah mencapai atau di bawah batas maksimum</div></div></div>
    <a href="#/barang" class="btn btn-primary text-[15px] px-5 py-2 text-white">Data Barang</a>
  </div>
  <div class="grid-2 grid grid-cols-2 gap-9 mt-8 max-[1100px]:gap-4">
    ${card('Stok paling tipis', paling.map((b) => `<div class="${row} justify-between"><span>${esc(b.nama)}</span><span class="pill !bg-warn-100 !text-warn-700 !text-[16px] !px-3 !py-0">${b.stok}</span></div>`).join(''))}
    ${card('Aktivitas terbaru', act.map((t) => `<div class="${row}"><span class="flex-1">${esc(t.barang)}</span><span class="w-16 text-right mr-4">${t.jenis === 'Masuk' ? '+' : '-'}${t.jumlah}</span><span class="pill w-[90px] text-center ${t.jenis === 'Masuk' ? 'pill-white-ok' : 'pill-white-out'}">${t.jenis}</span></div>`).join(''))}
  </div>`;
}

/* ---------- Modal form generik ---------- */
function openForm({ title, fields, values = {}, onSave }) {
  const o = document.createElement('div');
  o.className = 'overlay';
  o.innerHTML = `<form class="modal" novalidate><h2 class="text-lg font-semibold mb-4">${title}</h2>
    ${fields.map((f) => `<label class="block mb-3 text-[13px] text-gray-600">${f.label}${f.type === 'select'
      ? `<select name="${f.k}" class="field mt-1">${f.options.map((x) => `<option ${x === values[f.k] ? 'selected' : ''}>${esc(x)}</option>`).join('')}</select>`
      : `<input name="${f.k}" type="${f.type || 'text'}" value="${esc(values[f.k] ?? '')}" class="field mt-1" />`}</label>`).join('')}
    <p class="err text-danger-700 text-[12px] min-h-[16px]"></p>
    <div class="flex justify-end gap-2 mt-2"><button type="button" class="btn btn-soft btn-md cancel">Batal</button><button class="btn btn-primary btn-md">Simpan</button></div></form>`;
  document.body.appendChild(o);
  const close = () => o.remove();
  $('.cancel', o).onclick = close;
  o.addEventListener('click', (e) => { if (e.target === o) close(); });
  $('form', o).onsubmit = (e) => {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(e.target));
    const miss = fields.find((f) => f.req !== false && !String(data[f.k] ?? '').trim());
    if (miss) return ($('.err', o).textContent = `${miss.label} wajib diisi.`);
    const msg = onSave(data);
    if (msg) return ($('.err', o).textContent = msg);
    close();
  };
  $('input,select', o)?.focus();
}
const confirmDel = (what) => confirm(`Hapus ${what}?`);

/* ---------- Data Barang ---------- */
const pg = { barang: 1, supplier: 1, riwayat: 1 };
function viewBarang() {
  return `
  <div class="flex flex-wrap gap-4 items-center">
    ${searchBox('q', 'Cari barang atau kode barang')}
    <select id="kat" class="field !w-auto !bg-brand-700 !text-white !border-0 !rounded-md !py-2 !px-4 text-[12px]"><option value="">Pilih Kategori</option>${db.kategori.map((k) => `<option>${esc(k.nama)}</option>`).join('')}</select>
    <button id="add" class="btn btn-primary btn-sm !py-2.5">Tambah Barang</button>
  </div>
  <div class="bg-[#EFF2F5] rounded-xl mt-9 overflow-hidden">
    <div class="table-wrap"><div id="tb"></div></div>
  </div>`;
}
function renderBarang() {
  const q = $('#q').value.toLowerCase(), kat = $('#kat').value;
  const list = db.barang.filter((b) => (!kat || b.kategori === kat) && (b.nama.toLowerCase().includes(q) || b.kode.toLowerCase().includes(q)));
  const per = 6, pages = Math.max(1, Math.ceil(list.length / per));
  pg.barang = Math.min(pg.barang, pages);
  const s = (pg.barang - 1) * per, rows = list.slice(s, s + per);
  const cols = 'grid-cols-[100px_1.6fr_1fr_90px_70px_110px_130px]';
  $('#tb').innerHTML = `
    <div class="thead grid ${cols} gap-2 px-4 py-2 text-[15px]"><span>Kode</span><span>Nama Barang</span><span>Kategori</span><span>Lokasi</span><span>Stok</span><span>Status</span><span class="text-center">Aksi</span></div>
    ${rows.map((b) => `<div class="trow grid ${cols} gap-2 px-4 py-3.5 items-center text-[15px]"><span>${esc(b.kode)}</span><span>${esc(b.nama)}</span><span>${esc(b.kategori)}</span><span>${esc(b.lokasi)}</span><span>${b.stok}</span><span><span class="pill pill-sq pill-${status(b).toLowerCase()}">${status(b)}</span></span>
      <span class="flex gap-2 justify-center"><button data-e="${esc(b.kode)}" class="btn btn-primary btn-sm">Ubah</button><button data-d="${esc(b.kode)}" class="btn-trash" aria-label="Hapus">${ico.trash}</button></span></div>`).join('') || '<p class="p-6 text-center text-gray-500 text-sm">Barang tidak ditemukan.</p>'}
    <div class="flex items-center justify-between p-4 text-[14px] text-gray-400"><span>Menampilkan ${list.length ? s + 1 : 0} sampai ${s + rows.length} dari ${list.length} barang</span>
      <span class="flex gap-2"><button id="prev" class="btn btn-outline btn-sm" ${pg.barang <= 1 ? 'disabled style="opacity:.5"' : ''}>Sebelumnya</button><button id="next" class="btn btn-primary btn-sm" ${pg.barang >= pages ? 'disabled style="opacity:.5"' : ''}>Berikutnya</button></span></div>`;
  $('#prev').onclick = () => { pg.barang--; renderBarang(); };
  $('#next').onclick = () => { pg.barang++; renderBarang(); };
  $$('[data-e]').forEach((b) => (b.onclick = () => formBarang(db.barang.find((x) => x.kode === b.dataset.e))));
  $$('[data-d]').forEach((b) => (b.onclick = () => { if (confirmDel('barang ini')) { db.barang = db.barang.filter((x) => x.kode !== b.dataset.d); save(); renderBarang(); toast('Barang dihapus'); } }));
}
function formBarang(item) {
  const nextKode = 'BRG-' + String(db.barang.length + 1).padStart(3, '0');
  openForm({
    title: item ? 'Ubah Barang' : 'Tambah Barang',
    values: item || { kode: nextKode, stok: 0, min: db.setting.min },
    fields: [
      { k: 'kode', label: 'Kode' }, { k: 'nama', label: 'Nama Barang' },
      { k: 'kategori', label: 'Kategori', type: 'select', options: db.kategori.map((k) => k.nama) },
      { k: 'lokasi', label: 'Lokasi' }, { k: 'stok', label: 'Stok', type: 'number' }, { k: 'min', label: 'Stok Minimum', type: 'number' },
    ],
    onSave: (d) => {
      if (+d.stok < 0 || +d.min < 0) return 'Stok tidak boleh negatif.';
      if (db.barang.some((b) => b.kode === d.kode && b !== item)) return 'Kode barang sudah dipakai.';
      const nb = { ...d, stok: +d.stok, min: +d.min };
      item ? Object.assign(item, nb) : db.barang.push(nb);
      save(); renderBarang(); toast('Barang disimpan');
    },
  });
}
function bindBarang() {
  $('#q').oninput = $('#kat').onchange = () => { pg.barang = 1; renderBarang(); };
  $('#add').onclick = () => formBarang();
  renderBarang();
}

/* ---------- Kategori ---------- */
const searchBox = (id, ph) => `<label class="flex-1 min-w-[200px] flex items-center gap-2 border border-gray-500 rounded-full px-4 py-2 text-gray-500">${ico.search}<input id="${id}" class="flex-1 bg-transparent outline-none text-[13px] text-gray-800 placeholder-gray-400" placeholder="${ph}" /></label>`;
function paginate(key, list, per) {
  const pages = Math.max(1, Math.ceil(list.length / per));
  pg[key] = Math.min(pg[key] || 1, pages);
  const s = (pg[key] - 1) * per, rows = list.slice(s, s + per);
  const foot = (noun, info = true) => `<div class="flex items-center justify-between mt-4 text-[15px] text-gray-400"><span>${info ? `Menampilkan ${list.length ? s + 1 : 0} sampai ${s + rows.length} dari ${list.length} ${noun}` : ''}</span><span class="flex gap-2"><button data-pg="prev" class="btn btn-outline btn-sm !bg-transparent" ${pg[key] <= 1 ? 'disabled style="opacity:.5"' : ''}>Sebelumnya</button><button data-pg="next" class="btn btn-primary btn-sm" ${pg[key] >= pages ? 'disabled style="opacity:.5"' : ''}>Berikutnya</button></span></div>`;
  const bind = (fn) => $$('[data-pg]').forEach((b) => (b.onclick = () => { pg[key] += b.dataset.pg === 'next' ? 1 : -1; fn(); }));
  return { rows, foot, bind };
}
const aksi = (e, d) => `<span class="flex gap-1 justify-center"><button data-e="${esc(e)}" class="btn btn-primary btn-sm">Ubah</button><button data-d="${esc(d)}" class="btn-trash" aria-label="Hapus">${ico.trash}</button></span>`;
const kosong = (t) => `<p class="p-6 text-center text-gray-500 text-sm">${t}</p>`;
function viewKategori() {
  return `<div class="flex flex-wrap gap-4 items-center -mt-2">${searchBox('q', 'Cari kategori')}<button id="add" class="btn btn-primary btn-sm !py-2.5">Tambah Kategori</button></div>
  <div class="mt-9 bg-[#EFF2F5] rounded-lg"><div class="table-wrap"><div id="tb"></div></div></div>`;
}
function renderKategori() {
  const q = $('#q').value.toLowerCase(), cnt = (n) => db.barang.filter((b) => b.kategori === n).length, cols = 'grid-cols-[1.6fr_1.2fr_.8fr]';
  const P = paginate('kategori', db.kategori.filter((k) => k.nama.toLowerCase().includes(q)), 5);
  $('#tb').innerHTML = `<div class="thead grid ${cols} px-4 py-3 text-[16px]"><span>Nama Kategori</span><span>Jumlah Barang</span><span class="text-center">Aksi</span></div>
    ${P.rows.map((k) => `<div class="trow grid ${cols} px-4 py-5 items-center text-[16px]"><span>${esc(k.nama)}</span><span>${cnt(k.nama)}</span>${aksi(k.nama, k.nama)}</div>`).join('') || kosong('Kategori tidak ditemukan.')}<div class="px-4 pb-4">${P.foot('Kategori')}</div>`;
  P.bind(renderKategori);
  $$('[data-e]').forEach((b) => (b.onclick = () => formKategori(db.kategori.find((x) => x.nama === b.dataset.e))));
  $$('[data-d]').forEach((b) => (b.onclick = () => {
    if (cnt(b.dataset.d)) return toast('Kategori masih dipakai oleh barang', true);
    if (confirmDel('kategori ini')) { db.kategori = db.kategori.filter((x) => x.nama !== b.dataset.d); save(); renderKategori(); toast('Kategori dihapus'); }
  }));
}
function formKategori(item) {
  openForm({ title: item ? 'Ubah Kategori' : 'Tambah Kategori', values: item || {}, fields: [{ k: 'nama', label: 'Nama Kategori' }], onSave: (d) => {
    if (db.kategori.some((x) => x.nama.toLowerCase() === d.nama.toLowerCase() && x !== item)) return 'Kategori sudah ada.';
    if (item) { db.barang.forEach((b) => b.kategori === item.nama && (b.kategori = d.nama)); item.nama = d.nama; } else db.kategori.push({ nama: d.nama });
    save(); renderKategori(); toast('Kategori disimpan');
  } });
}
function bindKategori() { $('#q').oninput = () => { pg.kategori = 1; renderKategori(); }; $('#add').onclick = () => formKategori(); renderKategori(); }

/* ---------- Supplier ---------- */
function viewSupplier() {
  return `<div class="flex flex-wrap gap-4 items-center -mt-2">${searchBox('q', 'Cari supplier')}<button id="add" class="btn btn-primary btn-sm !py-2.5">Tambah Supplier</button></div>
  <div class="mt-9 bg-[#EFF2F5] rounded-lg"><div class="table-wrap"><div id="tb"></div></div></div>`;
}
function renderSupplier() {
  const q = $('#q').value.toLowerCase(), cols = 'grid-cols-[1.4fr_1fr_1.3fr_1fr_.9fr]';
  const P = paginate('supplier', db.supplier.filter((s) => s.nama.toLowerCase().includes(q)), 3);
  $('#tb').innerHTML = `<div class="thead grid ${cols} px-4 py-3 text-[16px]"><span>Nama Supplier</span><span>Kontak</span><span>Telepon</span><span>Lokasi</span><span class="text-center">Aksi</span></div>
    ${P.rows.map((s) => `<div class="trow grid ${cols} px-4 py-5 items-center text-[16px]"><span>${esc(s.nama)}</span><span>${esc(s.kontak)}</span><span>${esc(s.telepon)}</span><span>${esc(s.alamat)}</span>${aksi(s.nama, s.nama)}</div>`).join('') || kosong('Supplier tidak ditemukan.')}<div class="px-4 pb-4">${P.foot('Supplier')}</div>`;
  P.bind(renderSupplier);
  $$('[data-e]').forEach((b) => (b.onclick = () => formSupplier(db.supplier.find((x) => x.nama === b.dataset.e))));
  $$('[data-d]').forEach((b) => (b.onclick = () => { if (confirmDel('supplier ini')) { db.supplier = db.supplier.filter((x) => x.nama !== b.dataset.d); save(); renderSupplier(); toast('Supplier dihapus'); } }));
}
function formSupplier(item) {
  openForm({ title: item ? 'Ubah Supplier' : 'Tambah Supplier', values: item || {}, fields: [{ k: 'nama', label: 'Nama Supplier' }, { k: 'kontak', label: 'Kontak' }, { k: 'telepon', label: 'Telepon' }, { k: 'alamat', label: 'Lokasi' }],
    onSave: (d) => { item ? Object.assign(item, d) : db.supplier.push(d); save(); renderSupplier(); toast('Supplier disimpan'); } });
}
function bindSupplier() { $('#q').oninput = () => { pg.supplier = 1; renderSupplier(); }; $('#add').onclick = () => formSupplier(); renderSupplier(); }

/* ---------- Barang Masuk / Keluar ---------- */
const jenisAktif = () => (location.hash.includes('keluar') ? 'Keluar' : 'Masuk');
function viewTransaksi() {
  const j = jenisAktif();
  return `
  <div class="grid grid-cols-[1fr_334px] gap-8 max-[1100px]:grid-cols-1 items-start -mt-2">
    <form id="ft" class="bg-slate2-100 rounded-xl p-[18px]" novalidate>
      <h2 class="text-[22px] font-semibold mb-5 mt-1">Form Barang ${j}</h2>
      <label class="block text-[17px] font-semibold mb-1.5">Barang</label>
      <select id="br" class="field !bg-[#F5F5F3] mb-4">${db.barang.map((b) => `<option value="${esc(b.kode)}">${esc(b.nama)} (${esc(b.kode)})</option>`).join('')}</select>
      <label class="block text-[17px] font-semibold mb-1.5">Jumlah</label>
      <input id="jm" type="number" min="1" class="field mb-4" placeholder="0" />
      <label class="block text-[17px] font-semibold mb-1.5">Keterangan</label>
      <textarea id="kt" rows="5" class="field mb-4 resize-none"></textarea>
      <div id="er" class="hidden bg-danger-100 text-[#A33A3A] border border-gray-300 rounded-md px-4 py-2 text-[16px] font-semibold mb-4">Jumlah tidak valid atau stok tidak cukup.</div>
      <button class="btn btn-primary text-[20px] px-4 py-2 rounded-md">Simpan Barang ${j}</button>
    </form>
    <div class="flex flex-col gap-5">
      <div class="bg-slate2-100 rounded-xl p-3.5">
        <h2 class="text-[22px] font-semibold mb-3">Pratinjau Stok</h2>
        <div class="flex items-end justify-between px-1"><div><div class="text-gray-500 text-[15px]">Stok saat ini</div><div id="p1" class="text-[32px] font-bold">0</div></div>
          <span class="text-[40px] leading-[1.6] text-gray-800">&#10230;</span>
          <div><div class="text-gray-500 text-[15px]">Setelah transaksi</div><div id="p2" class="text-[32px] font-bold">0</div></div></div>
        <div id="ps" class="inline-block mt-4 rounded-xl px-5 py-1.5 text-[18px] font-semibold"></div>
      </div>
      <div class="bg-slate2-100 rounded-xl p-3.5"><h2 class="text-[22px] font-semibold mb-2">Transaksi terakhir</h2><div id="last"></div></div>
    </div>
  </div>`;
}
function bindTransaksi() {
  const j = jenisAktif(), ok = j === 'Masuk';
  const cur = () => db.barang.find((b) => b.kode === $('#br').value);
  const qty = () => parseInt($('#jm').value, 10);
  const valid = () => { const n = qty(); return Number.isInteger(n) && n > 0 && (ok || n <= (cur()?.stok ?? 0)); };
  const preview = () => {
    const b = cur(); if (!b) return;
    const n = Number.isInteger(qty()) && qty() > 0 ? qty() : 0, after = b.stok + (ok ? n : -n);
    $('#p1').textContent = b.stok; numTo($('#p2'), after);
    const ps = $('#ps');
    if (after <= 0) { ps.textContent = 'Habis'; ps.className = 'inline-block mt-4 rounded-xl px-5 py-1.5 text-[18px] font-semibold bg-danger-100 text-danger-700'; }
    else if (after <= b.min) { ps.textContent = `Di bawah minimum (${b.min})`; ps.className = 'inline-block mt-4 rounded-xl px-5 py-1.5 text-[18px] font-semibold bg-warn-100 text-warn-700'; }
    else { ps.textContent = `Di atas minimum (${b.min})`; ps.className = 'inline-block mt-4 rounded-xl px-5 py-1.5 text-[18px] font-semibold bg-[#D6EBE3] text-[#3A7A55]'; }
    $('#er').classList.toggle('hidden', !$('#jm').value || valid());
  };
  const last = () => { $('#last').innerHTML = [...db.transaksi].sort((a, b) => b.tgl.localeCompare(a.tgl)).slice(0, 3).map((t) => `<div class="flex justify-between py-1 text-[16px] font-semibold text-gray-600"><span>${esc(t.barang)}</span><span>${t.jenis === 'Masuk' ? '+' : '-'}${t.jumlah}</span></div>`).join(''); };
  $('#br').onchange = $('#jm').oninput = preview;
  $('#ft').onsubmit = (e) => {
    e.preventDefault();
    if (!valid()) { $('#er').classList.remove('hidden'); return; }
    const b = cur(), n = qty(), u = getUser();
    b.stok += ok ? n : -n;
    const d = new Date(), p = (x) => String(x).padStart(2, '0');
    db.transaksi.push({ tgl: `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}T${p(d.getHours())}:${p(d.getMinutes())}`, barang: b.nama, jenis: j, jumlah: n, petugas: u?.name || 'Petugas', ket: $('#kt').value.trim() || '-' });
    save(); $('#jm').value = ''; $('#kt').value = ''; preview(); last(); toast(`Barang ${j.toLowerCase()} tersimpan`);
  };
  if (preselect) { $('#br').value = preselect; preselect = null; }
  preview(); last();
}

/* ---------- Riwayat Transaksi ---------- */
function viewRiwayat() {
  const lbl = 'block text-[16px] text-gray-900 mb-1.5';
  return `
  <div class="bg-card rounded-lg p-3 grid grid-cols-4 gap-6 max-[1100px]:grid-cols-2 -mt-2">
    <div><label class="${lbl}">Dari Tanggal</label><input id="fd" type="date" class="field !py-3" /></div>
    <div><label class="${lbl}">Sampai Tanggal</label><input id="fs" type="date" class="field !py-3" /></div>
    <div><label class="${lbl}">Status</label><select id="fj" class="field !py-3"><option value="">Semua</option><option>Masuk</option><option>Keluar</option></select></div>
    <div><label class="${lbl}">Cari Barang</label><input id="fq" class="field !py-3" placeholder="Nama barang" /></div>
  </div>
  <div class="bg-[#EFF2F5] rounded-lg mt-5"><div class="table-wrap"><div id="tb"></div></div></div>`;
}
function renderRiwayat() {
  const j = $('#fj').value, d1 = $('#fd').value, d2 = $('#fs').value, q = $('#fq').value.toLowerCase();
  const list = [...db.transaksi].sort((a, b) => b.tgl.localeCompare(a.tgl)).filter((t) => (!j || t.jenis === j) && (!d1 || t.tgl.slice(0, 10) >= d1) && (!d2 || t.tgl.slice(0, 10) <= d2) && t.barang.toLowerCase().includes(q));
  const P = paginate('riwayat', list, 5), cols = 'grid-cols-[1.1fr_1.3fr_.8fr_1fr_1fr_1.2fr]';
  $('#tb').innerHTML = `<div class="thead grid ${cols} px-4 py-3 text-[16px]"><span>Tanggal</span><span>Barang</span><span>Jumlah</span><span>Petugas</span><span>Status</span><span>Keterangan</span></div>
    ${P.rows.map((t) => { const [d, w] = t.tgl.split('T'); return `<div class="trow grid ${cols} px-4 py-4 items-center text-[16px]"><span>${fmtTgl(d + 'T' + w).split(' ')[0]}<br>${w}</span><span class="pr-2">${esc(t.barang)}</span><span>${t.jumlah}</span><span>${esc(t.petugas)}</span><span><span class="pill pill-sq pill-${t.jenis.toLowerCase()}">${t.jenis}</span></span><span>${esc(t.ket)}</span></div>`; }).join('') || kosong('Transaksi tidak ditemukan.')}<div class="px-4 pb-4">${P.foot('transaksi')}</div>`;
  P.bind(renderRiwayat);
}
function bindRiwayat() { $$('#fj,#fd,#fs,#fq').forEach((el) => (el.oninput = () => { pg.riwayat = 1; renderRiwayat(); })); renderRiwayat(); }

/* ---------- Laporan Inventaris ---------- */
let lapData = null;
function viewLaporan() {
  const lbl = 'block text-[17px] text-gray-600 mb-1.5';
  const dark = '!border-2 !border-gray-800 !py-2.5 !rounded-md';
  return `
  <div class="no-print bg-[#EFF2F5] rounded-xl p-4 flex flex-wrap items-end gap-6 -mt-2">
    <div class="flex-1 min-w-[170px]"><label class="${lbl}">Dari Tanggal</label><input id="ld1" type="date" class="field ${dark}" /></div>
    <div class="flex-1 min-w-[170px]"><label class="${lbl}">Sampai Tanggal</label><input id="ld2" type="date" class="field ${dark}" /></div>
    <div class="flex-1 min-w-[170px]"><label class="${lbl}">Kategori</label><select id="lk" class="field ${dark}"><option value="">Semua</option>${db.kategori.map((k) => `<option>${esc(k.nama)}</option>`).join('')}</select></div>
    <button id="ltampil" class="btn btn-primary btn-md !py-3">Tampilkan</button>
    <button id="lekspor" class="btn btn-outline btn-md !py-3 !border-2">Ekspor / Cetak</button>
  </div>
  <div id="lbody" class="mt-8"></div>`;
}
function renderLaporan() {
  const kat = $('#lk').value, d1 = $('#ld1').value, d2 = $('#ld2').value;
  if (d1 && d2 && d1 > d2) return toast('Tanggal awal tidak boleh melewati tanggal akhir', true);
  const items = db.barang.filter((b) => !kat || b.kategori === kat);
  const total = items.reduce((a, b) => a + b.stok, 0);
  const tipis = items.filter((b) => status(b) !== 'Aman').sort((a, b) => a.stok - b.stok);
  const katOf = (nama) => (db.barang.find((b) => b.nama === nama) || {}).kategori;
  const trx = db.transaksi.filter((t) => (!d1 || t.tgl.slice(0, 10) >= d1) && (!d2 || t.tgl.slice(0, 10) <= d2) && (!kat || katOf(t.barang) === kat));
  const perKat = db.kategori.filter((k) => !kat || k.nama === kat).map((k) => ({ nama: k.nama, stok: db.barang.filter((b) => b.kategori === k.nama).reduce((a, b) => a + b.stok, 0) }));
  const max = Math.max(1, ...perKat.map((k) => k.stok));
  lapData = { total, tipis, perKat, trx: trx.length, kat, d1, d2 };
  const stat = (l, v, tag, cls) => `<div class="bg-brand-900 text-white rounded-[10px] px-5 py-4"><div class="text-[16px] text-white/75">${l}</div><div class="text-[32px] font-medium leading-tight my-1" data-count="${v}">${fmtNum(v)}</div><span class="pill !font-medium !text-[11px] !py-0 ${cls}">${tag}</span></div>`;
  const cols = 'grid-cols-[1.6fr_.6fr_.6fr]';
  $('#lbody').innerHTML = `
  <div class="grid-stat grid grid-cols-3 gap-9 max-[1100px]:gap-4">
    ${stat('Total stok', total, 'Semua barang', 'bg-[#E3ECF4] text-[#2F5E8E]')}
    ${stat('Barang menipis', tipis.length, 'Perlu diisi ulang', 'bg-warn-100 text-warn-700')}
    ${stat('Total transaksi', trx.length, 'Sesuai filter', 'bg-[#E3ECF4] text-[#2F5E8E]')}
  </div>
  <div class="grid-2 grid grid-cols-2 gap-9 mt-8 max-[1100px]:gap-4">
    <div class="bg-[#EFF2F5] rounded-xl p-5">
      <h2 class="text-[19px] font-semibold mb-3">Stok per kategori</h2>
      ${perKat.map((k) => `<div class="flex items-center gap-4 py-2 text-[16px] font-semibold text-gray-600"><span class="w-[110px]">${esc(k.nama)}</span><div class="flex-1 h-1.5 rounded-full bg-[#C3CED8]"><div class="bar h-full rounded-full bg-brand-700" style="width:0" data-w="${Math.round((k.stok / max) * 100)}"></div></div><span class="w-14 text-right">${fmtNum(k.stok)}</span></div>`).join('') || '<p class="text-sm text-gray-500">Tidak ada data.</p>'}
    </div>
    <div class="bg-[#EFF2F5] rounded-xl p-5">
      <h2 class="text-[19px] font-semibold mb-3">Barang menipis</h2>
      <div class="thead !rounded-none !bg-[#D4E8E4] !text-brand-900 grid ${cols} px-3 py-2 text-[15px]"><span>Barang</span><span class="text-center">Stok</span><span class="text-right pr-3">Minimum</span></div>
      ${tipis.map((b) => `<div class="grid ${cols} px-3 py-2 text-[15px] font-semibold text-gray-600"><span>${esc(b.nama)}</span><span class="text-center">${b.stok}</span><span class="text-right pr-3">${b.min}</span></div>`).join('') || '<p class="p-3 text-sm text-gray-500">Tidak ada barang menipis.</p>'}
    </div>
  </div>`;
  requestAnimationFrame(() => requestAnimationFrame(() => $$('.bar').forEach((b) => (b.style.width = b.dataset.w + '%'))));
}
function exportLaporan() {
  if (!lapData) return;
  const o = document.createElement('div');
  o.className = 'overlay';
  o.innerHTML = `<div class="modal text-center"><h2 class="text-lg font-semibold mb-1">Ekspor / Cetak Laporan</h2><p class="text-[13px] text-gray-500 mb-5">Pilih cara menyimpan laporan ini.</p>
    <div class="flex gap-3 justify-center"><button id="xcsv" class="btn btn-primary btn-md">Ekspor CSV</button><button id="xprint" class="btn btn-outline btn-md">Cetak</button></div>
    <button id="xno" class="mt-4 text-[13px] text-gray-500 underline">Batal</button></div>`;
  document.body.appendChild(o);
  const close = () => o.remove();
  o.addEventListener('click', (e) => { if (e.target === o) close(); });
  $('#xno', o).onclick = close;
  $('#xprint', o).onclick = () => { close(); setTimeout(() => window.print(), 100); };
  $('#xcsv', o).onclick = () => {
    const d = lapData;
    const rows = [
      ['Laporan Inventaris'], ['Kategori', d.kat || 'Semua'], ['Dari tanggal', d.d1 || '-'], ['Sampai tanggal', d.d2 || '-'], [],
      ['Total stok', d.total], ['Barang menipis', d.tipis.length], ['Total transaksi', d.trx], [],
      ['Stok per kategori'], ['Kategori', 'Stok'], ...d.perKat.map((k) => [k.nama, k.stok]), [],
      ['Barang menipis'], ['Barang', 'Stok', 'Minimum'], ...d.tipis.map((b) => [b.nama, b.stok, b.min]),
    ];
    const csv = '\ufeff' + rows.map((r) => r.map((c) => `"${String(c).replace(/"/g, '""')}"`).join(',')).join('\r\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    a.download = 'laporan-inventaris.csv';
    a.click();
    URL.revokeObjectURL(a.href);
    close(); toast('Laporan diekspor');
  };
}
function bindLaporan() {
  $('#ltampil').onclick = renderLaporan;
  $('#lekspor').onclick = exportLaporan;
  renderLaporan();
}

/* ---------- Notifikasi ---------- */
let preselect = null;
const viewNotif = () => `<div id="nl" class="max-w-[930px] -mt-2"></div>`;
function bindNotif() {
  const box = $('#nl');
  if (!db.setting.notif) { box.innerHTML = '<p class="py-10 text-center text-gray-500 text-[14px]">Notifikasi stok minimum dimatikan. Aktifkan lagi di halaman Pengaturan.</p>'; return; }
  const list = db.barang.filter((b) => status(b) !== 'Aman').sort((a, b) => a.stok - b.stok);
  if (!list.length) { box.innerHTML = '<p class="py-10 text-center text-gray-500 text-[14px]">Semua stok aman, tidak ada notifikasi.</p>'; return; }
  box.innerHTML = list.map((b) => `
    <div class="flex items-center gap-4 py-7 border-b border-gray-500">
      <span class="text-warn-700 shrink-0">${ico.warn}</span>
      <div class="flex-1 min-w-0 text-[13px] text-gray-600 leading-snug"><div>${esc(b.nama)}</div><div>stok ${b.stok} - Minimum ${b.min} - ${esc(b.lokasi)}</div></div>
      <span class="pill pill-${status(b).toLowerCase()} !px-6">${status(b)}</span>
      <button data-fill="${esc(b.kode)}" class="btn btn-dark btn-sm mr-[8%] max-[900px]:mr-0">Isi Stok</button>
    </div>`).join('');
  $$('[data-fill]').forEach((btn) => (btn.onclick = () => { preselect = btn.dataset.fill; location.hash = '#/masuk'; }));
}

/* ---------- Manajemen Pengguna ---------- */
const roles = ['Administrator', 'Pimpinan', 'Petugas'];
const roleCls = { Administrator: 'bg-[#E3ECF4] text-[#2F5E8E]', Petugas: 'bg-[#DFE6EC] text-gray-800', Pimpinan: 'bg-warn-100 text-warn-700' };
function viewPengguna() {
  return `
  <div class="bg-white rounded-md p-3 max-w-[960px] flex flex-wrap gap-6 items-end -mt-2">
    <div class="flex-1 min-w-[220px]"><label class="block text-[13px] text-gray-900 mb-1">Cari Pengguna</label><input id="uq" class="field" placeholder="Nama atau username" /></div>
    <div class="flex-1 min-w-[220px]"><label class="block text-[13px] text-gray-900 mb-1">Peran</label><select id="up" class="field"><option value="">Semua</option>${roles.map((r) => `<option>${r}</option>`).join('')}</select></div>
    <button id="uadd" class="btn btn-primary btn-sm !py-2.5">Tambah Pengguna</button>
  </div>
  <div class="bg-[#EFF2F5] rounded-lg mt-5 max-w-[960px]"><div class="table-wrap"><div id="tb"></div></div></div>`;
}
function renderPengguna() {
  const q = $('#uq').value.toLowerCase(), p = $('#up').value, cols = 'grid-cols-[1.3fr_1fr_1.2fr_1fr_1fr]';
  const P = paginate('pengguna', db.pengguna.filter((u) => (!p || u.peran === p) && (u.nama.toLowerCase().includes(q) || u.username.toLowerCase().includes(q))), 5);
  $('#tb').innerHTML = `<div class="thead grid ${cols} px-4 py-3 text-[16px]"><span>Nama</span><span>Username</span><span>Peran</span><span>Status</span><span class="text-center">Aksi</span></div>
    ${P.rows.map((u) => `<div class="trow grid ${cols} px-4 py-5 items-center text-[16px]"><span>${esc(u.nama)}</span><span>${esc(u.username)}</span><span><span class="pill pill-sq ${roleCls[u.peran] || ''}">${esc(u.peran)}</span></span><span><span class="pill pill-sq ${u.status === 'Aktif' ? 'pill-aman' : 'pill-habis'}">${esc(u.status)}</span></span>${aksi(u.username, u.username)}</div>`).join('') || kosong('Pengguna tidak ditemukan.')}<div class="px-4 pb-4">${P.foot('Pengguna')}</div>`;
  P.bind(renderPengguna);
  $$('[data-e]').forEach((b) => (b.onclick = () => formPengguna(db.pengguna.find((x) => x.username === b.dataset.e))));
  $$('[data-d]').forEach((b) => (b.onclick = () => {
    const u = db.pengguna.find((x) => x.username === b.dataset.d);
    if (u.username === getUser().username) return toast('Akun yang sedang dipakai tidak bisa dihapus', true);
    if (u.peran === 'Administrator' && db.pengguna.filter((x) => x.peran === 'Administrator').length < 2) return toast('Harus ada minimal satu Administrator', true);
    if (confirmDel('pengguna ini')) { db.pengguna = db.pengguna.filter((x) => x !== u); save(); renderPengguna(); toast('Pengguna dihapus'); }
  }));
}
function formPengguna(item) {
  openForm({
    title: item ? 'Ubah Pengguna' : 'Tambah Pengguna',
    values: item || { peran: 'Petugas', status: 'Aktif' },
    fields: [{ k: 'nama', label: 'Nama' }, { k: 'username', label: 'Username' }, { k: 'peran', label: 'Peran', type: 'select', options: roles }, { k: 'status', label: 'Status', type: 'select', options: ['Aktif', 'Nonaktif'] }, ...(item ? [] : [{ k: 'password', label: 'Password awal', type: 'password' }])],
    onSave: (d) => {
      if (db.pengguna.some((u) => u.username.toLowerCase() === d.username.toLowerCase() && u !== item)) return 'Username sudah dipakai.';
      if (item && item.username === getUser().username && (d.status === 'Nonaktif' || d.peran !== 'Administrator')) return 'Akun yang sedang dipakai harus tetap Aktif dan Administrator.';
      if (!item && d.password.length < 6) return 'Password awal minimal 6 karakter.';
      item ? Object.assign(item, d) : db.pengguna.push({ ...d, email: '', foto: '' });
      save(); renderPengguna(); toast('Pengguna disimpan');
    },
  });
}
function bindPengguna() { $('#uq').oninput = $('#up').onchange = () => { pg.pengguna = 1; renderPengguna(); }; $('#uadd').onclick = () => formPengguna(); renderPengguna(); }

/* ---------- Pengaturan ---------- */
const checkIcon = (on) => `<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9.5"/>${on ? '<path d="M8 12.5l3 3 5-6"/>' : ''}</svg>`;
function viewPengaturan() {
  const p = me(), lb = 'block text-[13px] text-gray-900 mb-1';
  return `
  <div class="grid-2 grid grid-cols-[1.65fr_1fr] gap-8 max-[1100px]:grid-cols-1 -mt-2 items-start">
    <form id="fp" class="bg-card rounded-lg p-4" novalidate>
      <h2 class="text-[17px] mb-2">Profile</h2>
      <label class="${lb}">Nama</label><input id="pn" class="field mb-3" value="${esc(p.nama)}" />
      <label class="${lb}">Email</label><input id="pe" type="email" class="field mb-3" value="${esc(p.email)}" />
      <div class="border border-gray-300 rounded-md bg-white px-3 py-2 mb-3"><input id="pf" type="file" accept="image/*" class="text-[13px] file:mr-3 file:rounded file:border file:border-gray-500 file:bg-gray-200 file:px-2 file:py-0.5 file:text-[13px]" /></div>
      <button class="btn btn-primary btn-sm">Simpan Profil</button>
    </form>
    <form id="fpw" class="bg-white rounded-lg p-4" novalidate>
      <h2 class="text-[17px] mb-2">Ubah Password</h2>
      <label class="${lb}">Password lama</label><input id="pl" type="password" class="field mb-3 !border-gray-800" autocomplete="current-password" />
      <label class="${lb}">Password baru</label><input id="pb" type="password" class="field mb-3 !border-gray-800" autocomplete="new-password" />
      <button class="btn btn-primary btn-sm">Ubah Password</button>
    </form>
  </div>
  <form id="fs" class="bg-white rounded-lg p-4 mt-12" novalidate>
    <div class="text-[14px] font-bold mb-1">Pengaturan aplikasi</div>
    <label class="block text-[13px] text-gray-600 mb-1">Batas stok minimum bawaan</label>
    <input id="sm" type="number" min="0" class="field mb-3" value="${db.setting.min}" />
    <button type="button" id="sn" role="checkbox" aria-checked="${db.setting.notif}" class="flex items-center gap-2 text-[13px] text-brand-700 mb-4">${checkIcon(db.setting.notif)}<span>Aktifkan notifikasi stok minimum</span></button>
    <button class="btn btn-primary btn-sm">Simpan Pengaturan</button>
  </form>`;
}
function bindPengaturan() {
  let notif = db.setting.notif;
  $('#sn').onclick = () => { notif = !notif; $('#sn').setAttribute('aria-checked', notif); $('#sn').firstElementChild.outerHTML = checkIcon(notif); };
  $('#fp').onsubmit = (e) => {
    e.preventDefault();
    const nama = $('#pn').value.trim(), email = $('#pe').value.trim(), f = $('#pf').files[0];
    if (!nama) return toast('Nama wajib diisi', true);
    if (email && !/^\S+@\S+\.\S+$/.test(email)) return toast('Format email tidak valid', true);
    const done = (foto) => {
      const m = me(); m.nama = nama; m.email = email; if (foto) m.foto = foto; save();
      const u = getUser(); u.name = nama; localStorage.setItem('stokpedia-user', JSON.stringify(u));
      $('#sb-name').textContent = nama; if (foto) $('#sb-av').innerHTML = avatar(36);
      toast('Profil disimpan');
    };
    if (!f) return done();
    if (!f.type.startsWith('image/')) return toast('File harus berupa gambar', true);
    if (f.size > 300 * 1024) return toast('Ukuran foto maksimal 300 KB', true);
    const r = new FileReader(); r.onload = () => done(r.result); r.readAsDataURL(f);
  };
  $('#fpw').onsubmit = (e) => {
    e.preventDefault();
    const lama = $('#pl').value, baru = $('#pb').value, m = me();
    if (!lama || !baru) return toast('Isi password lama dan password baru', true);
    if (lama !== m.password) return toast('Password lama salah', true);
    if (baru.length < 6) return toast('Password baru minimal 6 karakter', true);
    if (baru === lama) return toast('Password baru harus berbeda', true);
    m.password = baru; save(); $('#pl').value = ''; $('#pb').value = ''; toast('Password berhasil diubah');
  };
  $('#fs').onsubmit = (e) => {
    e.preventDefault();
    if (getUser().role !== 'Administrator') return toast('Pengaturan aplikasi hanya untuk Administrator', true);
    const m = parseInt($('#sm').value, 10);
    if (!Number.isInteger(m) || m < 0) return toast('Batas minimum harus angka 0 atau lebih', true);
    db.setting.min = m; db.setting.notif = notif; save(); toast('Pengaturan disimpan');
  };
}

/* ---------- Lokasi Gudang ---------- */
const signed = (n) => (n > 0 ? '+' : '') + n;
const fmtTglSaja = (s) => s.split('-').reverse().join('/');
let rakDipilih = 'Rak B2';
function viewLokasi() {
  return `
  <div class="bg-card rounded-lg p-4 max-w-[860px] -mt-2">
    <h2 class="text-[16px] font-semibold mb-2">Cari lokasi</h2>
    <div class="flex gap-6 items-center"><label class="flex-1 flex items-center gap-3 bg-[#EEF0EB] rounded-md px-3 h-9 text-[12px] text-gray-600">${ico.search}<input id="q" class="flex-1 bg-transparent outline-none" placeholder="Kode atau nama lokasi" /></label><button id="add" class="btn btn-primary btn-sm !py-2.5">Tambah Lokasi</button></div>
  </div>
  <div class="grid-2 grid grid-cols-[.85fr_1fr] gap-6 mt-7 max-[1100px]:grid-cols-1 items-start">
    <div class="bg-[#EFF2F5] rounded-lg pb-4"><div class="table-wrap"><div id="tb"></div></div></div>
    <div class="bg-card rounded-lg p-5"><h2 class="text-[20px] font-semibold mb-3">Denah gudang</h2><div id="denah" class="grid grid-cols-4 gap-3"></div><p id="rakinfo" class="mt-3 text-[15px] font-semibold text-gray-600"></p></div>
  </div>`;
}
function renderLokasi() {
  const q = $('#q').value.toLowerCase(), cols = 'grid-cols-[.8fr_1fr_1.1fr]';
  const isi = (nama) => db.barang.filter((b) => b.lokasi === nama);
  const P = paginate('lokasi', [...db.lokasi].sort((a, b) => a.kode.localeCompare(b.kode)).filter((l) => l.kode.toLowerCase().includes(q) || l.nama.toLowerCase().includes(q)), 3);
  $('#tb').innerHTML = `<div class="thead grid ${cols} px-4 py-3 text-[16px]"><span>Kode Rak</span><span>Jenis Barang</span><span>Aksi</span></div>
    ${P.rows.map((l) => `<div class="trow grid ${cols} px-4 py-5 items-center text-[16px]"><span>${esc(l.kode)}</span><span>${isi(l.nama).length}</span>${aksi(l.kode, l.kode).replace('justify-center', 'justify-start')}</div>`).join('') || kosong('Lokasi tidak ditemukan.')}<div class="px-4">${P.foot('lokasi', false)}</div>`;
  P.bind(renderLokasi);
  $('#denah').innerHTML = db.lokasi.map((l) => `<button data-rak="${esc(l.nama)}" class="rak rounded-xl py-6 text-[16px] font-semibold transition ${l.nama === rakDipilih ? 'bg-slate2-500 text-white' : 'bg-[#EEF0EB] text-gray-600 hover:bg-brand-100'}">${esc(l.nama)}</button>`).join('');
  const n = isi(rakDipilih).map((b) => b.nama);
  $('#rakinfo').textContent = `${rakDipilih} terpilih: ${n.length ? n.join(', ') : 'belum ada barang'}.`;
  $$('[data-rak]').forEach((b) => (b.onclick = () => { rakDipilih = b.dataset.rak; renderLokasi(); }));
  $$('[data-e]').forEach((b) => (b.onclick = () => formLokasi(db.lokasi.find((x) => x.kode === b.dataset.e))));
  $$('[data-d]').forEach((b) => (b.onclick = () => {
    const l = db.lokasi.find((x) => x.kode === b.dataset.d);
    if (isi(l.nama).length) return toast('Lokasi masih dipakai oleh barang', true);
    if (confirmDel('lokasi ini')) { db.lokasi = db.lokasi.filter((x) => x !== l); save(); renderLokasi(); toast('Lokasi dihapus'); }
  }));
}
function formLokasi(item) {
  openForm({ title: item ? 'Ubah Lokasi' : 'Tambah Lokasi', values: item || {}, fields: [{ k: 'kode', label: 'Kode rak (contoh: A1)' }],
    onSave: (d) => {
      const kode = d.kode.trim().toUpperCase(), nama = 'Rak ' + kode;
      if (db.lokasi.some((l) => l.kode === kode && l !== item)) return 'Kode rak sudah dipakai.';
      if (item) { db.barang.forEach((b) => b.lokasi === item.nama && (b.lokasi = nama)); if (rakDipilih === item.nama) rakDipilih = nama; Object.assign(item, { kode, nama }); } else db.lokasi.push({ kode, nama });
      save(); renderLokasi(); toast('Lokasi disimpan');
    } });
}
function bindLokasi() { $('#q').oninput = () => { pg.lokasi = 1; renderLokasi(); }; $('#add').onclick = () => formLokasi(); renderLokasi(); }

/* ---------- Halaman yang belum dibuat ---------- */
const viewSoon = () => `<div class="bg-white rounded-xl p-10 text-center text-gray-500">Halaman ini belum dibuat.</div>`;

/* ---------- Router ---------- */
const routes = {
  dashboard: [viewDashboard], barang: [viewBarang, bindBarang], kategori: [viewKategori, bindKategori], supplier: [viewSupplier, bindSupplier],
  masuk: [viewTransaksi, bindTransaksi], keluar: [viewTransaksi, bindTransaksi], riwayat: [viewRiwayat, bindRiwayat],
  laporan: [viewLaporan, bindLaporan], notifikasi: [viewNotif, bindNotif], pengguna: [viewPengguna, bindPengguna], pengaturan: [viewPengaturan, bindPengaturan],
  lokasi: [viewLokasi, bindLokasi], gudang: [viewLokasi, bindLokasi],
};
function render() {
  const route = (location.hash.replace('#/', '') || '').split('?')[0];
  const app = $('#app');
  if (getUser() && !me().username) localStorage.removeItem('stokpedia-user');
  if (!getUser()) {
    if (route === 'daftar') { app.innerHTML = viewDaftar(); bindDaftar(); return; }
    if (route !== 'login') return (location.hash = '#/login');
    app.innerHTML = viewLogin(); bindLogin(); return;
  }
  if (route === 'login' || route === 'daftar' || !route) return (location.hash = '#/dashboard');
  if (['pengguna'].includes(route) && getUser().role !== 'Administrator') { toast('Halaman ini hanya untuk Administrator', true); return (location.hash = '#/dashboard'); }
  const [view, bind] = routes[route] || [viewSoon];
  const navScroll = ($('.sidebar nav') || {}).scrollTop || 0; // simpan posisi scroll menu sidebar
  app.innerHTML = shell(route, view());
  const nav = $('.sidebar nav'); if (nav) nav.scrollTop = navScroll; // balikin, biar gak lompat ke atas
  $('#logout').onclick = () => { localStorage.removeItem('stokpedia-user'); location.hash = '#/login'; };
  bind?.();
  playIntro();
  window.scrollTo(0, 0);
}
window.addEventListener('hashchange', render);
render();