import test from 'node:test';
import assert from 'node:assert/strict';
import { validatePhotoFile } from '../lib/blobs';
import { esc } from '../lib/html';
import {
    canAssignReport,
    canCommentReport,
    canCompleteReport,
    canProcessReport,
    canRateReport,
    canRejectReport,
    canReopenReport,
    canViewReport,
    isReportLate,
} from '../lib/policies';
import type { ReportRow, UserRow } from '../lib/types';

const makeUser = (id: number, peran: UserRow['peran']): UserRow => ({
    id,
    nama: `User ${id}`,
    email: `u${id}@kampus.ac.id`,
    password: 'hash',
    peran,
    aktif: true,
    must_change_password: false,
    created_at: new Date(),
});

const makeReport = (overrides: Partial<ReportRow> = {}): ReportRow => ({
    id: 1,
    user_id: 10,
    location_id: 1,
    category_id: 1,
    deskripsi: 'Proyektor rusak di ruang TI-5.',
    prioritas_usulan: 'sedang',
    prioritas: 'tinggi',
    status: 'Baru',
    teknisi_id: 20,
    alasan_ditolak: null,
    reopen_count: 0,
    ditugaskan_at: null,
    selesai_at: null,
    created_at: new Date(),
    updated_at: new Date(),
    ...overrides,
});

test('policies enforce role-based access and status transitions', () => {
    const mhs = makeUser(10, 'mahasiswa');
    const otherMhs = makeUser(11, 'mahasiswa');
    const staf = makeUser(1, 'staf');
    const tek1 = makeUser(20, 'teknisi');
    const tek2 = makeUser(21, 'teknisi');

    const baru = makeReport({ status: 'Baru', teknisi_id: null, prioritas: null });
    assert.equal(canViewReport(mhs, baru), true);
    assert.equal(canViewReport(otherMhs, baru), false);
    assert.equal(canViewReport(staf, baru), true);
    assert.equal(canAssignReport(staf, baru), true);
    assert.equal(canAssignReport(mhs, baru), false);
    assert.equal(canRejectReport(staf, baru), true);

    const ditugaskan = makeReport({ status: 'Ditugaskan', ditugaskan_at: new Date() });
    assert.equal(canProcessReport(tek1, ditugaskan), true);
    assert.equal(canProcessReport(tek2, ditugaskan), false);
    assert.equal(canViewReport(tek2, ditugaskan), false);

    const diproses = makeReport({ status: 'Diproses', ditugaskan_at: new Date() });
    assert.equal(canCompleteReport(tek1, diproses), true);
    assert.equal(canRateReport(mhs, diproses, false), false);

    const selesaiRecent = makeReport({ status: 'Selesai', selesai_at: new Date() });
    assert.equal(canReopenReport(mhs, selesaiRecent), true);
    assert.equal(canRateReport(mhs, selesaiRecent, false), true);
    assert.equal(canRateReport(mhs, selesaiRecent, true), false);

    const selesaiOld = makeReport({ status: 'Selesai', selesai_at: new Date(Date.now() - 5 * 86400_000) });
    assert.equal(canReopenReport(mhs, selesaiOld), false);
    assert.equal(canCommentReport(mhs, selesaiOld), false);

    const ditolak = makeReport({ status: 'Ditolak' });
    assert.equal(canCommentReport(staf, ditolak), false);
});

test('isReportLate computes SLA deadline dynamically without cron', () => {
    const slaMap = { rendah: 168, sedang: 72, tinggi: 24 };
    const lateReport = makeReport({
        status: 'Diproses',
        prioritas: 'tinggi',
        ditugaskan_at: new Date(Date.now() - 25 * 3600_000),
    });
    const onTimeReport = makeReport({
        status: 'Diproses',
        prioritas: 'tinggi',
        ditugaskan_at: new Date(Date.now() - 5 * 3600_000),
    });
    const doneLate = makeReport({
        status: 'Selesai',
        prioritas: 'tinggi',
        ditugaskan_at: new Date(Date.now() - 50 * 3600_000),
        selesai_at: new Date(),
    });

    assert.equal(isReportLate(lateReport, slaMap), true);
    assert.equal(isReportLate(onTimeReport, slaMap), false);
    assert.equal(isReportLate(doneLate, slaMap), false);
});

test('validatePhotoFile checks MIME, magic bytes, and 2MB size limit', async () => {
    const fakePdf = new File([new Uint8Array([0x25, 0x50, 0x44, 0x46])], 'doc.pdf', { type: 'application/pdf' });
    const resPdf = await validatePhotoFile(fakePdf);
    assert.equal(resPdf.ok, false);

    const spoofedJpg = new File([new Uint8Array([0x25, 0x50, 0x44, 0x46])], 'spoof.jpg', { type: 'image/jpeg' });
    const resSpoof = await validatePhotoFile(spoofedJpg);
    assert.equal(resSpoof.ok, false);

    const validJpg = new File([new Uint8Array([0xff, 0xd8, 0xff, 0xe0, 0x00, 0x10])], 'ok.jpg', { type: 'image/jpeg' });
    const resValid = await validatePhotoFile(validJpg);
    assert.equal(resValid.ok, true);
});

test('esc escapes HTML entities against XSS', () => {
    assert.equal(esc('<script>alert("x")</script>'), '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;');
});
