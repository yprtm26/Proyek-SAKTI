/**
 * B-25: Pembaruan indikator status pengajuan secara berkala tanpa refresh manual.
 *
 * Backend memakai polling (BROADCAST_CONNECTION=log, tanpa server WebSocket).
 * Endpoint yang dipakai adalah /api/riwayat-surat yang sudah dilindungi
 * middleware role:mahasiswa,dosen dan membatasi data ke user_id yang login.
 *
 * Fungsi murni diekspor agar dapat diuji dengan node --test tanpa DOM.
 */

export const STATUS_ENDPOINT = '/api/riwayat-surat';
export const POLL_INTERVAL_MS = 15000;

export const STAGES = [
    { key: 'tu', label: 'Admin TU' },
    { key: 'kaprodi', label: 'Kaprodi' },
    { key: 'sekfak', label: 'SekFak' },
    { key: 'dekan', label: 'Dekan' },
    { key: 'selesai', label: 'Selesai' },
];

const STAGE_KEYS = STAGES.map((stage) => stage.key);

const STATUS_TO_STAGE = {
    draf: 'draf',
    menunggu: 'tu',
    diverifikasi_tu: 'tu',
    perlu_revisi: 'revisi',
    menunggu_kaprodi: 'kaprodi',
    disetujui_kaprodi: 'kaprodi',
    menunggu_dekan: 'dekan',
    menunggu_admin_final: 'selesai',
    disetujui_final: 'selesai',
    ditolak: 'ditolak',
};

const CATATAN_STATUSES = ['draf', 'perlu_revisi', 'ditolak'];

// Alias nilai JenisSurat.alur ke kunci tahap UI (sama dengan status-stepper.blade.php).
const ALIAS_ALUR = {
    admin: 'tu',
    tu: 'tu',
    admin_tu: 'tu',
    kaprodi: 'kaprodi',
    sekfak: 'sekfak',
    sek_fakultas: 'sekfak',
    sekfakultas: 'sekfak',
    dekan: 'dekan',
};

/** Kunci tahap yang dilalui template. Template tanpa alur dianggap lewat Admin TU. */
export function alurKeys(alur = []) {
    const keys = {};
    for (const item of Array.isArray(alur) ? alur : []) {
        if (typeof item !== 'string') continue;
        const normal = item.trim().toLowerCase().replace(/[ -]/g, '_');
        const key = ALIAS_ALUR[normal];
        if (key) keys[key] = true;
    }
    if (Object.keys(keys).length === 0) keys.tu = true;
    return keys;
}

/** Hanya tahap sesuai alur surat (+ tahap aktif dan Selesai) yang ditampilkan. */
export function visibleStages(status, alur = []) {
    const active = statusToStage(status);
    const keys = alurKeys(alur);
    return STAGE_KEYS.filter((key) => key === 'selesai' || keys[key] || key === active);
}

/** Status -> kunci tahap timeline. Sama dengan statusTahap() di StatusHelper.php. */
export function statusToStage(status) {
    return STATUS_TO_STAGE[String(status ?? '')] ?? 'tu';
}

/**
 * Hitung state tiap tahap untuk satu status + alur template.
 * Status 'sekfak' sengaja tetap muncul walaupun B-22 belum tersedia.
 */
export function resolveTimelineState(status, alur = []) {
    const active = statusToStage(status);
    const activeIndex = STAGE_KEYS.indexOf(active);
    const selesai = status === 'disetujui_final';
    const routes = alurKeys(alur);
    const states = {};

    STAGES.forEach((stage, index) => {
        let na = false;
        if (stage.key === 'sekfak') {
            na = !routes.sekfak && stage.key !== active;
        } else if (stage.key === 'kaprodi' || stage.key === 'dekan') {
            na = !selesai && !routes[stage.key] && stage.key !== active;
        }

        let state;
        if (selesai) {
            state = 'done';
        } else if (na) {
            state = 'na';
        } else if (activeIndex !== -1 && index < activeIndex) {
            state = 'done';
        } else if (activeIndex !== -1 && index === activeIndex) {
            state = 'current';
        } else {
            state = 'upcoming';
        }

        states[stage.key] = state;
    });

    return {
        active,
        activeIndex,
        states,
        visible: visibleStages(status, alur),
        catatan: CATATAN_STATUSES.includes(active) ? active : null,
    };
}

/** Ubah array respons API menjadi Map id -> item. */
export function buildStatusMap(items = []) {
    const map = new Map();
    for (const item of Array.isArray(items) ? items : []) {
        if (item && item.id !== undefined && item.id !== null) {
            map.set(String(item.id), item);
        }
    }
    return map;
}

/**
 * Gabungkan status terakhir yang tersimpan dengan data baru.
 * Saat respons baru tidak memuat status/label, nilai lama dipertahankan
 * supaya indikator tidak kosong saat koneksi sedang bermasalah (AC-3).
 */
export function mergeStatus(previous = new Map(), fresh = []) {
    const next = new Map(previous instanceof Map ? previous : buildStatusMap(previous));

    for (const item of Array.isArray(fresh) ? fresh : []) {
        if (!item || item.id === undefined || item.id === null) continue;
        const key = String(item.id);
        const old = next.get(key);
        if (old && (!item.status || !item.status_label)) {
            next.set(key, { ...old, ...item, status: old.status, status_label: old.status_label });
        } else {
            next.set(key, item);
        }
    }

    return next;
}

/**
 * B-29: apakah tombol unduh PDF resmi boleh aktif untuk item ini?
 * Mengembalikan null bila data API lama belum memuat unduh_url,
 * sehingga perilaku lama sengaja dipertahankan.
 */
export function unduhState(data) {
    if (!data || !Object.prototype.hasOwnProperty.call(data, 'unduh_url')) {
        return null;
    }
    return Boolean(data.unduh_url);
}

/** Tentukan apakah polling boleh dijalankan sekarang. */
export function shouldSync({
    online = true,
    visible = true,
    lastSyncAt = 0,
    now = Date.now(),
    intervalMs = POLL_INTERVAL_MS,
} = {}) {
    if (!online || !visible) return false;
    return now - lastSyncAt >= intervalMs;
}

/** Status yang masih dianggap aktif/diproses (belum selesai dan belum ditolak). */
const AKTIF_STATUSES = new Set([
    'draf',
    'menunggu',
    'diverifikasi_tu',
    'perlu_revisi',
    'menunggu_kaprodi',
    'disetujui_kaprodi',
    'menunggu_dekan',
    'menunggu_admin_final',
]);

/** Jumlah pengajuan aktif dari data polling. */
export function countActiveStatuses(items = []) {
    return (Array.isArray(items) ? items : []).filter(
        (item) => item && AKTIF_STATUSES.has(String(item.status ?? ''))
    ).length;
}

/** Perbarui badge angka pada tab "Status Pengajuan" tanpa reload halaman. */
export function updateActiveCount(items = [], scope = typeof document !== 'undefined' ? document : null) {
    if (!scope) return 0;

    const jumlah = countActiveStatuses(items);
    scope.querySelectorAll('[data-active-count]').forEach((el) => {
        el.textContent = String(jumlah);
        el.hidden = jumlah === 0;
    });

    return jumlah;
}

/** Label waktu sinkronisasi ringkas (HH:mm atau HH.mm sesuai locale). */
export function formatSyncTime(date = new Date()) {
    try {
        return new Intl.DateTimeFormat('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
        }).format(date);
    } catch {
        return '';
    }
}

function readAlur(element) {
    try {
        const parsed = JSON.parse(element?.getAttribute('data-alur') || '[]');
        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
}

function markerFor(state) {
    return state === 'done' ? '✓' : state === 'current' ? '●' : state === 'na' ? '–' : '○';
}

/** Marker untuk stepper visual: lingkaran berikutnya sengaja dikosongkan. */
function stepperMarkerFor(state) {
    if (state === 'done') return '✓';
    if (state === 'current') return '●';
    if (state === 'na') return '–';
    return '';
}

function noteFor(state, stageKey) {
    if (state === 'current') return '(Tahap saat ini)';
    if (state === 'na') return stageKey === 'sekfak' ? '(belum tersedia)' : '(tidak dalam alur)';
    return '';
}

function stepperNoteFor(state) {
    return state === 'current' ? 'Sedang diproses' : '';
}

function applyTimeline(timeline, data) {
    if (!timeline) return;

    const alur = Array.isArray(data.alur) ? data.alur : readAlur(timeline);
    timeline.setAttribute('data-status', String(data.status ?? ''));
    timeline.setAttribute('data-alur', JSON.stringify(alur));

    const { states, visible } = resolveTimelineState(String(data.status ?? ''), alur);
    const isStepper = timeline.getAttribute('data-visual') === 'stepper';
    const tampil = visible.concat('pengajuan');

    timeline.querySelectorAll('[data-stage]').forEach((step) => {
        const stageKey = step.getAttribute('data-stage');
        // Sembunyikan tahap yang tidak ada di alur surat.
        step.style.display = tampil.includes(stageKey) ? '' : 'none';
        // "Pengajuan" adalah langkah visual awal dan selalu selesai.
        const state = stageKey === 'pengajuan'
            ? 'done'
            : states[stageKey] || 'upcoming';
        step.setAttribute('data-state', state);

        const marker = step.querySelector('.sakti-timeline-marker');
        if (marker) marker.textContent = isStepper ? stepperMarkerFor(state) : markerFor(state);

        if (state === 'current') {
            step.setAttribute('aria-current', 'step');
        } else {
            step.removeAttribute('aria-current');
        }

        const note = step.querySelector('[data-stage-note]');
        if (note) note.textContent = isStepper ? stepperNoteFor(state) : noteFor(state, stageKey);
    });

    const catatan = timeline.querySelector('.sakti-timeline-catatan');
    if (catatan) {
        const tampil = CATATAN_STATUSES.includes(String(data.status ?? ''));
        catatan.hidden = !tampil;
        catatan.setAttribute('data-state', tampil ? 'current' : 'idle');
        if (tampil) {
            catatan.setAttribute('aria-current', 'step');
        } else {
            catatan.removeAttribute('aria-current');
        }
        const label = catatan.querySelector('[data-stage-note]');
        if (label && data.status_label) label.textContent = data.status_label;
    }
}

function applyNote(itemEl, kind, text, prefix) {
    let el = itemEl.querySelector(`[data-note="${kind}"]`);

    if (!text) {
        if (el) el.hidden = true;
        return;
    }

    if (!el) {
        el = itemEl.ownerDocument.createElement('p');
        el.setAttribute('data-note', kind);
        el.className = 'mt-1 text-xs font-medium '
            + (kind === 'revisi' ? 'text-amber-900' : 'text-red-900');
        const kontainer = itemEl.tagName === 'TR' ? itemEl.querySelector('td') : itemEl;
        if (kontainer) kontainer.appendChild(el);
    }

    el.hidden = false;
    el.textContent = prefix + text;
}

/** Terapkan satu item data API ke elemen HTML yang bertanda data-surat-id. */
export function applyStatusToItem(itemEl, data) {
    if (!itemEl || !data) return false;

    itemEl.setAttribute('data-status', String(data.status ?? ''));
    itemEl.setAttribute('data-updated-at', String(data.updated_at ?? ''));

    const badge = itemEl.querySelector('[data-status-badge]');
    if (badge && data.status_label) badge.textContent = data.status_label;

    applyTimeline(itemEl.querySelector('[data-status-timeline]'), data);
    applyNote(itemEl, 'revisi', data.catatan_revisi, 'Catatan Revisi: ');
    applyNote(itemEl, 'tolak', data.alasan_tolak, 'Alasan Penolakan: ');

    // B-29: aktifkan tombol unduh begitu status berubah menjadi selesai.
    // Data lama yang tidak punya unduh_url sengaja dibiarkan apa adanya.
    const unduhLink = itemEl.querySelector('[data-unduh-pdf]');
    const unduhNonaktif = itemEl.querySelector('[data-unduh-pdf-nonaktif]');
    const tersedia = unduhState(data);
    if (unduhLink && unduhNonaktif && tersedia !== null) {
        unduhLink.style.display = tersedia ? '' : 'none';
        unduhNonaktif.style.display = tersedia ? 'none' : '';
        if (tersedia) {
            unduhLink.setAttribute('href', data.unduh_url);
        } else {
            unduhLink.removeAttribute('href');
        }
    }

    return true;
}

/** Terapkan seluruh hasil polling ke satu wadah halaman. */
export function applyStatuses(root, items = []) {
    if (!root) return 0;
    const map = buildStatusMap(items);
    let changed = 0;

    root.querySelectorAll('[data-surat-id]').forEach((el) => {
        const data = map.get(String(el.getAttribute('data-surat-id')));
        if (!data) return;
        if (el.getAttribute('data-status') !== String(data.status ?? '')
            || el.getAttribute('data-updated-at') !== String(data.updated_at ?? '')) {
            changed += 1;
        }
        applyStatusToItem(el, data);
    });

    return changed;
}

/** Ambil data status dari endpoint. Melempar error bila respons tidak sesuai. */
export async function fetchStatuses(fetchImpl = fetch, endpoint = STATUS_ENDPOINT) {
    const response = await fetchImpl(endpoint, {
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
    });

    if (!response.ok) throw new Error('HTTP ' + response.status);

    const payload = await response.json();
    if (!payload || payload.status !== 'success' || !Array.isArray(payload.data)) {
        throw new Error('Format respons status tidak dikenali');
    }

    return payload.data;
}

/**
 * Pasang polling pada semua wadah [data-status-realtime].
 * Mengembalikan fungsi dispose untuk membersihkan timer & listener.
 */
export function initStatusRealtime(scope = document, options = {}) {
    if (typeof document === 'undefined' || typeof window === 'undefined') return () => {};

    const roots = Array.from(scope.querySelectorAll('[data-status-realtime]'));
    if (roots.length === 0) return () => {};

    const endpoint = options.endpoint || STATUS_ENDPOINT;
    const intervalMs = options.intervalMs || POLL_INTERVAL_MS;
    const doFetch = options.fetch || fetch;
    const lastKnown = new WeakMap();
    let lastSyncAt = 0;
    let inFlight = false;
    let disposed = false;

    function setSync(state, text) {
        roots.forEach((root) => {
            const el = root.querySelector('[data-sync-status]');
            if (!el) return;
            el.setAttribute('data-sync-state', state);
            el.textContent = text;
        });
    }

    async function refresh(force = false) {
        if (disposed || inFlight) return;

        const online = navigator.onLine !== false;
        const visible = document.visibilityState !== 'hidden';

        if (!online || !visible) {
            setSync('pending', 'Sinkronisasi tertunda — menampilkan status terakhir.');
            return;
        }

        if (!force && !shouldSync({
            online,
            visible,
            lastSyncAt,
            now: Date.now(),
            intervalMs,
        })) {
            return;
        }

        inFlight = true;
        setSync('pending', 'Menyinkronkan status…');

        try {
            const items = await fetchStatuses(doFetch, endpoint);
            updateActiveCount(items);
            roots.forEach((root) => {
                const merged = mergeStatus(lastKnown.get(root), items);
                lastKnown.set(root, merged);
                applyStatuses(root, Array.from(merged.values()));
            });
            lastSyncAt = Date.now();
            setSync('ok', `Disinkronkan pukul ${formatSyncTime()}.`);
        } catch {
            // Sengaja tidak menghapus status terakhir yang sudah tampil (AC-3).
            setSync('error', 'Sinkronisasi gagal — menampilkan status terakhir.');
        } finally {
            inFlight = false;
        }
    }

    const onOnline = () => {
        lastSyncAt = 0;
        refresh(true);
    };
    const onOffline = () => setSync('pending', 'Sinkronisasi tertunda — menampilkan status terakhir.');
    const onVisibility = () => {
        if (document.visibilityState === 'visible') {
            lastSyncAt = 0;
            refresh(true);
        } else {
            onOffline();
        }
    };

    window.addEventListener('online', onOnline);
    window.addEventListener('offline', onOffline);
    document.addEventListener('visibilitychange', onVisibility);

    const timer = setInterval(() => refresh(false), intervalMs);
    refresh(false);

    return function dispose() {
        disposed = true;
        clearInterval(timer);
        window.removeEventListener('online', onOnline);
        window.removeEventListener('offline', onOffline);
        document.removeEventListener('visibilitychange', onVisibility);
    };
}

if (typeof window !== 'undefined') {
    window.SaktiStatusRealtime = {
        init: initStatusRealtime,
        statusToStage,
        resolveTimelineState,
        buildStatusMap,
        mergeStatus,
        shouldSync,
        alurKeys,
        visibleStages,
        unduhState,
        applyStatuses,
        fetchStatuses,
        countActiveStatuses,
        updateActiveCount,
    };

    const boot = () => initStatusRealtime(document);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
}
