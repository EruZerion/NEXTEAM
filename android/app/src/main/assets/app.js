'use strict';

/* ============================================================
 *  NEXTEAM Offline - data lokal (localStorage) + TOPSIS di perangkat
 *  Tidak ada server, tidak ada koneksi internet.
 * ============================================================ */

const STORAGE_KEY = 'nexteam-offline-v1';

function contohData() {
  return {
    criteria: [
      { id: 'k1', code: 'K1', name: 'Keahlian Teknis', weight: 0.3 },
      { id: 'k2', code: 'K2', name: 'Komunikasi', weight: 0.25 },
      { id: 'k3', code: 'K3', name: 'Kerja Sama Tim', weight: 0.2 },
      { id: 'k4', code: 'K4', name: 'Tanggung Jawab', weight: 0.15 },
      { id: 'k5', code: 'K5', name: 'Kreativitas', weight: 0.1 },
    ],
    candidates: [
      { id: 'c1', nama: 'Contoh Kandidat A', nim: '2024001' },
      { id: 'c2', nama: 'Contoh Kandidat B', nim: '2024002' },
    ],
    scores: {}, // scores[candidateId][criteriaId] = 1..5
  };
}

let data = muat();

function uid(prefix) {
  return prefix + Math.random().toString(36).slice(2, 8);
}

function muat() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    if (raw) return JSON.parse(raw);
  } catch (err) {
    console.warn('Data lokal rusak, memakai contoh:', err);
  }
  return contohData();
}

function simpan() {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
}

function skor(candidateId, criteriaId) {
  return data.scores[candidateId]?.[criteriaId] ?? '';
}

function setSkor(candidateId, criteriaId, value) {
  data.scores[candidateId] = data.scores[candidateId] || {};
  if (value === '') delete data.scores[candidateId][criteriaId];
  else data.scores[candidateId][criteriaId] = Number(value);
  simpan();
}

/* ---------------- TOPSIS ---------------- */

function hitungTopsis() {
  const { candidates, criteria } = data;
  const masalah = [];

  if (candidates.length < 2) masalah.push('Minimal 2 kandidat.');
  if (criteria.length < 1) masalah.push('Minimal 1 kriteria.');

  const totalBobot = criteria.reduce((s, k) => s + Number(k.weight || 0), 0);
  if (Math.abs(totalBobot - 1) > 0.01) {
    masalah.push(`Total bobot ${totalBobot.toFixed(2)} - harus 1.00.`);
  }

  for (const c of candidates) {
    for (const k of criteria) {
      const v = skor(c.id, k.id);
      if (v === '' || v < 1 || v > 5) {
        masalah.push(`Nilai ${c.nama} untuk ${k.code} belum lengkap (1-5).`);
      }
    }
  }
  if (masalah.length) return { masalah, hasil: [] };

  const X = candidates.map((c) => criteria.map((k) => Number(skor(c.id, k.id))));
  const pembagi = criteria.map((_, j) => Math.sqrt(X.reduce((s, row) => s + row[j] ** 2, 0)) || 1);
  const W = criteria.map((k) => Number(k.weight));
  const Y = X.map((row) => row.map((v, j) => (v / pembagi[j]) * W[j]));

  const ideal = criteria.map((_, j) => Math.max(...Y.map((row) => row[j])));
  const anti = criteria.map((_, j) => Math.min(...Y.map((row) => row[j])));

  const hasil = candidates
    .map((c, i) => {
      const dPlus = Math.sqrt(Y[i].reduce((s, v, j) => s + (v - ideal[j]) ** 2, 0));
      const dMinus = Math.sqrt(Y[i].reduce((s, v, j) => s + (v - anti[j]) ** 2, 0));
      const ci = dPlus + dMinus > 0 ? dMinus / (dPlus + dMinus) : 0;
      return { nama: c.nama, nim: c.nim || '-', dPlus, dMinus, ci };
    })
    .sort((a, b) => b.ci - a.ci)
    .map((row, i) => ({ ...row, rank: i + 1 }));

  return { masalah: [], hasil };
}

/* ---------------- Render ---------------- */

const el = (id) => document.getElementById(id);

function renderKandidat() {
  el('list-kandidat').innerHTML = data.candidates
    .map(
      (c) => `<li>
        <span class="grow"><strong>${escapeHtml(c.nama)}</strong>
          <span class="sub"> · ${escapeHtml(c.nim || 'tanpa NIM')}</span></span>
        <button class="icon-btn danger" data-hapus-kandidat="${c.id}" title="Hapus">✕</button>
      </li>`
    )
    .join('') || '<li><span class="sub">Belum ada kandidat.</span></li>';
}

function renderKriteria() {
  el('list-kriteria').innerHTML = data.criteria
    .map(
      (k) => `<li>
        <strong style="width:36px">${escapeHtml(k.code)}</strong>
        <input class="grow" data-kriteria-nama="${k.id}" value="${escapeHtml(k.name)}" />
        <input type="number" step="0.01" min="0" max="1" style="width:80px"
               data-kriteria-bobot="${k.id}" value="${Number(k.weight).toFixed(2)}" />
        <button class="icon-btn danger" data-hapus-kriteria="${k.id}" title="Hapus">✕</button>
      </li>`
    )
    .join('');

  const total = data.criteria.reduce((s, k) => s + Number(k.weight || 0), 0);
  const badge = el('weight-total');
  badge.textContent = `Total bobot: ${total.toFixed(2)} ${Math.abs(total - 1) <= 0.01 ? '✓' : '✗ (harus 1.00)'}`;
  badge.className = 'weight-total ' + (Math.abs(total - 1) <= 0.01 ? 'good' : 'bad');
}

function renderPenilaian() {
  if (!data.candidates.length || !data.criteria.length) {
    el('tabel-penilaian').innerHTML = '<p class="hint">Tambahkan kandidat dan kriteria dulu.</p>';
    return;
  }
  const head = `<tr><th>Kandidat</th>${data.criteria.map((k) => `<th>${escapeHtml(k.code)}</th>`).join('')}</tr>`;
  const body = data.candidates
    .map(
      (c) => `<tr><td>${escapeHtml(c.nama)}</td>${data.criteria
        .map((k) => {
          const v = skor(c.id, k.id);
          return `<td><input type="number" min="1" max="5" value="${v}" data-skor-c="${c.id}" data-skor-k="${k.id}" /></td>`;
        })
        .join('')}</tr>`
    )
    .join('');
  el('tabel-penilaian').innerHTML = `<table>${head}${body}</table>`;
}

function renderHasil() {
  const { masalah, hasil } = hitungTopsis();
  el('hasil-warning').textContent = masalah.slice(0, 3).join(' ');
  if (!hasil.length) {
    el('tabel-hasil').innerHTML = '';
    return;
  }
  const rows = hasil
    .map(
      (h) => `<tr class="${h.rank === 1 ? 'rank-1' : ''}">
        <td>#${h.rank}</td><td>${escapeHtml(h.nama)}</td><td>${escapeHtml(h.nim)}</td>
        <td>${h.dPlus.toFixed(4)}</td><td>${h.dMinus.toFixed(4)}</td><td>${h.ci.toFixed(4)}</td>
      </tr>`
    )
    .join('');
  el('tabel-hasil').innerHTML = `<table>
      <tr><th>Rank</th><th>Kandidat</th><th>NIM</th><th>D+</th><th>D-</th><th>Ci</th></tr>
      ${rows}
    </table>`;
}

function renderAll() {
  renderKandidat();
  renderKriteria();
  renderPenilaian();
  renderHasil();
}

function escapeHtml(text) {
  return String(text ?? '').replace(/[&<>"']/g, (ch) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  }[ch]));
}

/* ---------------- Ekspor / Impor ---------------- */

function unduh(namaFile, isi, tipe) {
  // Di dalam APK: simpan lewat jembatan Android (WebView tidak mendukung unduhan blob).
  if (window.AndroidSaver && typeof window.AndroidSaver.save === 'function') {
    window.AndroidSaver.save(namaFile, isi);
    return;
  }
  const blob = new Blob([isi], { type: tipe });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = namaFile;
  document.body.appendChild(a);
  a.click();
  a.remove();
  URL.revokeObjectURL(url);
}

function keCSV() {
  const head = ['nim', 'nama', ...data.criteria.map((k) => k.code)];
  const rows = data.candidates.map((c) => [
    c.nim || '',
    c.nama,
    ...data.criteria.map((k) => skor(c.id, k.id)),
  ]);
  return [head, ...rows].map((row) => row.map(csvCell).join(',')).join('\r\n');
}

function csvCell(value) {
  const teks = String(value ?? '');
  return /[",\r\n]/.test(teks) ? '"' + teks.replace(/"/g, '""') + '"' : teks;
}

function parseCSV(text) {
  const rows = [];
  let row = [];
  let cell = '';
  let dalamKutip = false;
  for (let i = 0; i < text.length; i++) {
    const ch = text[i];
    if (dalamKutip) {
      if (ch === '"' && text[i + 1] === '"') { cell += '"'; i++; }
      else if (ch === '"') dalamKutip = false;
      else cell += ch;
    } else if (ch === '"') dalamKutip = true;
    else if (ch === ',') { row.push(cell); cell = ''; }
    else if (ch === '\n') { row.push(cell); rows.push(row); row = []; cell = ''; }
    else if (ch !== '\r') cell += ch;
  }
  if (cell !== '' || row.length) { row.push(cell); rows.push(row); }
  return rows.filter((r) => r.some((c) => c.trim() !== ''));
}

function imporCSV(text) {
  const rows = parseCSV(text.replace(/^\uFEFF/, ''));
  if (rows.length < 2) throw new Error('CSV kosong.');
  const head = rows[0].map((h) => h.trim().toLowerCase());
  const iNim = head.indexOf('nim');
  const iNama = head.indexOf('nama');
  if (iNama === -1) throw new Error('Kolom "nama" tidak ditemukan.');

  const criteria = head.slice(2).filter(Boolean).map((code, i) => ({
    id: uid('k'), code: code.toUpperCase(), name: code.toUpperCase(), weight: 0,
  }));
  const totalLama = data.criteria.length;
  criteria.forEach((k, i) => {
    k.weight = totalLama ? Number((data.criteria[i]?.weight ?? 0)) : 1 / criteria.length;
  });

  const candidates = [];
  const scores = {};
  for (const row of rows.slice(1)) {
    const id = uid('c');
    candidates.push({ id, nama: row[iNama] || '(tanpa nama)', nim: iNim >= 0 ? row[iNim] : '' });
    scores[id] = {};
    criteria.forEach((k, i) => {
      const v = Number(row[2 + i]);
      if (v >= 1 && v <= 5) scores[id][k.id] = v;
    });
  }
  data = { criteria, candidates, scores };
  simpan();
  renderAll();
}

/* ---------------- Event ---------------- */

el('tabs').addEventListener('click', (e) => {
  const tab = e.target.closest('.tab');
  if (!tab) return;
  document.querySelectorAll('.tab').forEach((t) => t.classList.toggle('active', t === tab));
  document.querySelectorAll('.panel').forEach((p) => p.classList.remove('active'));
  el('panel-' + tab.dataset.tab).classList.add('active');
});

el('form-kandidat').addEventListener('submit', (e) => {
  e.preventDefault();
  const nama = el('kandidat-nama').value.trim();
  const nim = el('kandidat-nim').value.trim();
  if (!nama) return;
  data.candidates.push({ id: uid('c'), nama, nim });
  el('kandidat-nama').value = '';
  el('kandidat-nim').value = '';
  simpan();
  renderAll();
});

document.addEventListener('click', (e) => {
  const hapusKandidat = e.target.closest('[data-hapus-kandidat]');
  if (hapusKandidat) {
    const id = hapusKandidat.dataset.hapusKandidat;
    data.candidates = data.candidates.filter((c) => c.id !== id);
    delete data.scores[id];
    simpan();
    renderAll();
    return;
  }
  const hapusKriteria = e.target.closest('[data-hapus-kriteria]');
  if (hapusKriteria) {
    const id = hapusKriteria.dataset.hapusKriteria;
    data.criteria = data.criteria.filter((k) => k.id !== id);
    Object.values(data.scores).forEach((row) => delete row[id]);
    simpan();
    renderAll();
  }
});

document.addEventListener('input', (e) => {
  const nama = e.target.dataset.kriteriaNama;
  const bobot = e.target.dataset.kriteriaBobot;
  const skorC = e.target.dataset.skorC;
  const skorK = e.target.dataset.skorK;

  if (nama) {
    const k = data.criteria.find((x) => x.id === nama);
    if (k) k.name = e.target.value;
    simpan();
  } else if (bobot) {
    const k = data.criteria.find((x) => x.id === bobot);
    if (k) k.weight = Number(e.target.value || 0);
    simpan();
    renderKriteria();
    renderHasil();
  } else if (skorC && skorK) {
    let v = e.target.value;
    if (v !== '' && (Number(v) < 1 || Number(v) > 5)) v = Math.min(5, Math.max(1, Number(v)));
    e.target.value = v;
    setSkor(skorC, skorK, v === '' ? '' : v);
    renderHasil();
  }
});

el('tambah-kriteria').addEventListener('click', () => {
  const n = data.criteria.length + 1;
  data.criteria.push({ id: uid('k'), code: 'K' + n, name: 'Kriteria ' + n, weight: 0 });
  simpan();
  renderAll();
});

el('hitung').addEventListener('click', renderHasil);

el('export-json').addEventListener('click', () => {
  unduh('nexteam-data.json', JSON.stringify(data, null, 2), 'application/json');
});

el('export-csv').addEventListener('click', () => {
  unduh('nexteam-penilaian.csv', '\uFEFF' + keCSV(), 'text/csv;charset=utf-8');
});

el('import-file').addEventListener('change', async (e) => {
  const file = e.target.files[0];
  if (!file) return;
  const text = await file.text();
  try {
    if (text.trim().startsWith('{')) {
      const parsed = JSON.parse(text);
      if (!parsed.candidates || !parsed.criteria) throw new Error('Struktur JSON tidak sesuai.');
      data = { scores: {}, ...parsed };
      simpan();
      renderAll();
      el('import-status').textContent = 'Impor JSON berhasil.';
    } else {
      imporCSV(text);
      el('import-status').textContent = 'Impor CSV berhasil.';
    }
  } catch (err) {
    el('import-status').textContent = 'Impor gagal: ' + err.message;
  }
  e.target.value = '';
});

el('reset').addEventListener('click', () => {
  if (!confirm('Hapus semua data lokal dan kembali ke contoh?')) return;
  data = contohData();
  simpan();
  renderAll();
  el('import-status').textContent = 'Data direset.';
});

renderAll();
