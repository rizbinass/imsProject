/* Interaksi ringan untuk halaman PHP native STOKPEDIA */
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const fmtNum = (n) => Number(n).toLocaleString('id-ID');

const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
const easeOut = (k) => 1 - Math.pow(1 - k, 3);
function tween(el, from, to, ms, fmt = (v) => v) {
  cancelAnimationFrame(el._r);
  if (reducedMotion || from === to) { el.textContent = fmt(to); return; }
  const t0 = performance.now();
  const step = (t) => {
    const k = Math.min(1, (t - t0) / ms);
    el.textContent = fmt(Math.round(from + (to - from) * easeOut(k)));
    if (k < 1) el._r = requestAnimationFrame(step);
  };
  el._r = requestAnimationFrame(step);
}
const numTo = (el, to) => tween(el, parseInt(el.textContent, 10) || 0, to, 350);

window.toast = function toast(msg, err) {
  const t = $('#toast');
  if (!t) return;
  t.textContent = msg;
  t.className = 'toast show' + (err ? ' err' : '');
  clearTimeout(toast.t);
  toast.t = setTimeout(() => (t.className = 'toast'), 2500);
};

function playIntro() {
  $$('.grid-stat, .grid-2, #tb, #nl').forEach((g) => [...g.children].forEach((c, i) => c.style.setProperty('--i', i)));
  $$('[data-count]').forEach((el) => tween(el, 0, +el.dataset.count, 900, fmtNum));
  const page = $('#page');
  if (page) setTimeout(() => page.classList.remove('intro'), 1400);
  requestAnimationFrame(() => requestAnimationFrame(() => $$('.bar').forEach((b) => (b.style.width = b.dataset.w + '%'))));
}

/* Tombol mata password */
const eyeIcons = {
  open: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>',
  closed: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="M3 3l18 18"/></svg>',
};
const eyeBtn = $('#eye');
if (eyeBtn) {
  eyeBtn.onclick = () => {
    const fields = (eyeBtn.dataset.eyeTargets || '').split(',').map((s) => $(s.trim())).filter(Boolean);
    const show = fields[0] && fields[0].type === 'password';
    fields.forEach((f) => (f.type = show ? 'text' : 'password'));
    eyeBtn.innerHTML = show ? eyeIcons.open : eyeIcons.closed;
    eyeBtn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
  };
}

/* Konfirmasi hapus via atribut data-confirm */
document.addEventListener('submit', (e) => {
  const msg = e.target instanceof HTMLFormElement ? e.target.dataset.confirm : '';
  if (msg && !confirm(msg)) e.preventDefault();
});

/* Tutup modal saat klik latar gelap */
$$('.overlay').forEach((o) => {
  o.addEventListener('click', (e) => {
    if (e.target !== o) return;
    const url = o.dataset.overlayUrl;
    if (url) {
      location.href = url;
      return;
    }
    const cancel = o.querySelector('a.cancel');
    if (cancel) location.href = cancel.getAttribute('href');
  });
});

/* Ekspor / cetak laporan */
$$('[data-export-csv]').forEach((a) => {
  a.addEventListener('click', () => {
    const o = a.closest('.overlay');
    if (o) o.remove();
    toast('Laporan diekspor');
  });
});
$$('[data-print]').forEach((b) => {
  b.addEventListener('click', () => {
    const o = b.closest('.overlay');
    if (o) o.remove();
    setTimeout(() => window.print(), 100);
  });
});

/* Pencarian/filter otomatis (tetap form GET biasa tanpa JS) */
$$('form[data-autosubmit]').forEach((form) => {
  let timer = null;
  form.addEventListener('change', () => form.submit());
  form.addEventListener('input', (e) => {
    if (!(e.target instanceof HTMLInputElement)) return;
    clearTimeout(timer);
    timer = setTimeout(() => form.submit(), 350);
  });
});

/* Pratinjau stok barang masuk/keluar */
const trxForm = $('#ft');
if (trxForm && $('#br') && $('#p1')) {
  const br = $('#br');
  const jm = $('#jm');
  const p1 = $('#p1');
  const p2 = $('#p2');
  const ps = $('#ps');
  const er = $('#er');
  const isMasuk = trxForm.dataset.jenis !== 'keluar';
  const preview = () => {
    const opt = br.options[br.selectedIndex];
    const stok = +(opt?.dataset.stok ?? 0);
    const min = +(opt?.dataset.min ?? 0);
    const n = parseInt(jm.value, 10);
    const validQty = Number.isInteger(n) && n > 0;
    const okStock = isMasuk || n <= stok;
    const qty = validQty ? n : 0;
    const after = stok + (isMasuk ? qty : -qty);
    p1.textContent = stok;
    numTo(p2, after);
    if (after <= 0) {
      ps.textContent = 'Habis';
      ps.className = 'inline-block mt-4 rounded-xl px-5 py-1.5 text-[18px] font-semibold bg-danger-100 text-danger-700';
    } else if (after <= min) {
      ps.textContent = `Di bawah minimum (${min})`;
      ps.className = 'inline-block mt-4 rounded-xl px-5 py-1.5 text-[18px] font-semibold bg-warn-100 text-warn-700';
    } else {
      ps.textContent = `Di atas minimum (${min})`;
      ps.className = 'inline-block mt-4 rounded-xl px-5 py-1.5 text-[18px] font-semibold bg-[#D6EBE3] text-[#3A7A55]';
    }
    er.classList.toggle('hidden', !jm.value || (validQty && okStock));
  };
  br.addEventListener('change', preview);
  jm.addEventListener('input', preview);
  preview();
}

/* Toggle notifikasi di Pengaturan */
const sn = $('#sn');
if (sn) {
  const hidden = $('#snotif');
  sn.onclick = () => {
    const next = sn.getAttribute('aria-checked') !== 'true';
    sn.setAttribute('aria-checked', next ? 'true' : 'false');
    if (hidden) hidden.value = next ? '1' : '0';
    sn.firstElementChild.outerHTML = next
      ? '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9.5"/><path d="M8 12.5l3 3 5-6"/></svg>'
      : '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9.5"/></svg>';
  };
}

/* Validasi file foto profil di sisi klien (server tetap memvalidasi) */
const fp = $('#fp');
if (fp) {
  fp.addEventListener('submit', (e) => {
    const f = $('#pf')?.files?.[0];
    if (!f) return;
    if (!f.type.startsWith('image/')) {
      e.preventDefault();
      toast('File harus berupa gambar', true);
    } else if (f.size > 300 * 1024) {
      e.preventDefault();
      toast('Ukuran foto maksimal 300 KB', true);
    }
  });
}

playIntro();
