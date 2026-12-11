import test from 'node:test';
import assert from 'node:assert/strict';

import {
    statusToStage,
    resolveTimelineState,
    buildStatusMap,
    mergeStatus,
    shouldSync,
    alurKeys,
    visibleStages,
    unduhState,
    POLL_INTERVAL_MS,
} from '../../public/js/status-realtime.js';

test('statusToStage mengikuti pemetaan statusTahap() di StatusHelper.php', () => {
    const expected = {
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

    for (const [status, tahap] of Object.entries(expected)) {
        assert.equal(statusToStage(status), tahap, status);
    }
});

test('resolveTimelineState menandai tahap aktif dan SekFak belum tersedia (AC-2)', () => {
    const hasil = resolveTimelineState('menunggu_kaprodi', ['admin', 'kaprodi', 'dekan']);

    assert.deepEqual(hasil.states, {
        tu: 'done',
        kaprodi: 'current',
        sekfak: 'na',
        dekan: 'upcoming',
        selesai: 'upcoming',
    });
    assert.equal(hasil.active, 'kaprodi');
    assert.equal(hasil.catatan, null);
});

test('resolveTimelineState menandai seluruh tahap selesai dan status ditolak', () => {
    const selesai = resolveTimelineState('disetujui_final', ['admin', 'dekan']);
    assert.equal(Object.values(selesai.states).every((state) => state === 'done'), true);

    const ditolak = resolveTimelineState('ditolak', ['admin', 'dekan']);
    assert.equal(ditolak.catatan, 'ditolak');
    assert.equal(ditolak.states.selesai, 'upcoming');
});

test('buildStatusMap mengabaikan item tanpa id', () => {
    const map = buildStatusMap([
        { id: 7, status: 'menunggu' },
        { status: 'diverifikasi_tu' },
        { id: '8', status: 'menunggu_dekan' },
    ]);

    assert.equal(map.size, 2);
    assert.equal(map.get('7').status, 'menunggu');
    assert.equal(map.get('8').status, 'menunggu_dekan');
});

test('mergeStatus mempertahankan status terakhir saat data baru tidak memilikinya (AC-3)', () => {
    const lama = buildStatusMap([{ id: 3, status: 'diverifikasi_tu', status_label: 'Diverifikasi TU' }]);
    const hasil = mergeStatus(lama, [{ id: 3, catatan_revisi: 'Lengkapi lampiran' }]);

    assert.equal(hasil.get('3').status, 'diverifikasi_tu');
    assert.equal(hasil.get('3').status_label, 'Diverifikasi TU');
    assert.equal(hasil.get('3').catatan_revisi, 'Lengkapi lampiran');

    const diperbarui = mergeStatus(hasil, [{ id: 3, status: 'perlu_revisi', status_label: 'Perlu Revisi' }]);
    assert.equal(diperbarui.get('3').status, 'perlu_revisi');
});

test('visibleStages hanya menampilkan tahap sesuai alur surat', () => {
    assert.deepEqual(visibleStages('menunggu_kaprodi', ['admin', 'kaprodi']), ['tu', 'kaprodi', 'selesai']);
    assert.deepEqual(visibleStages('menunggu_dekan', ['admin', 'dekan']), ['tu', 'dekan', 'selesai']);
    assert.deepEqual(visibleStages('menunggu', ['admin']), ['tu', 'selesai']);
    // Tanpa alur, tetap melalui Admin TU (data lama).
    assert.deepEqual(visibleStages('menunggu', []), ['tu', 'selesai']);
    // Tahap aktif tetap tampil walaupun tidak ada di alur.
    assert.deepEqual(visibleStages('menunggu_dekan', ['admin']), ['tu', 'dekan', 'selesai']);
    assert.deepEqual(alurKeys(['admin', 'Sek Fakultas']), { tu: true, sekfak: true });
});

test('unduhState hanya mengaktifkan unduh bila unduh_url tersedia (B-29)', () => {
    assert.equal(unduhState({ unduh_url: '/surat/1/unduh-pdf' }), true);
    assert.equal(unduhState({ unduh_url: null }), false);
    assert.equal(unduhState({ status: 'menunggu' }), null);
    assert.equal(unduhState(null), null);
});

test('shouldSync menolak offline, tab tersembunyi, dan interval belum terlampaui', () => {
    assert.equal(shouldSync({ online: false, visible: true, lastSyncAt: 0 }), false);
    assert.equal(shouldSync({ online: true, visible: false, lastSyncAt: 0 }), false);
    assert.equal(shouldSync({ online: true, visible: true, lastSyncAt: 1000, now: 1000 }), false);
    assert.equal(
        shouldSync({ online: true, visible: true, lastSyncAt: 1000, now: 1000 + POLL_INTERVAL_MS }),
        true,
    );
});
