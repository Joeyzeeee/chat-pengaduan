import { getDb, diffForHumansId } from './db';
import { savePhotoBlob, type ValidatedPhoto } from './blobs';
import type { SlaMap } from './policies';
import type { Priority, ReportRow, ReportStatus } from './types';

export async function getSlaMap(): Promise<SlaMap> {
    const db = getDb();
    const rows = await db.sql<{ prioritas: Priority; batas_jam: number }>`SELECT prioritas, batas_jam FROM sla_settings`;
    const map: SlaMap = { rendah: 168, sedang: 72, tinggi: 24 };
    for (const r of rows) {
        map[r.prioritas] = Number(r.batas_jam);
    }
    return map;
}

export async function getSimilarOpenReports(locationId: number, categoryId: number) {
    const db = getDb();
    const rows = await db.sql<{ id: number; deskripsi: string; status: ReportStatus; created_at: Date }>`
        SELECT id, deskripsi, status, created_at
        FROM reports
        WHERE location_id = ${locationId}
          AND category_id = ${categoryId}
          AND status IN ('Baru', 'Ditugaskan', 'Diproses')
        ORDER BY created_at DESC
        LIMIT 3
    `;
    return rows.map((r) => ({
        id: r.id,
        deskripsi: r.deskripsi.length > 110 ? r.deskripsi.slice(0, 107) + '...' : r.deskripsi,
        status: r.status,
        umur: diffForHumansId(r.created_at),
    }));
}

export async function createReportTx(
    studentId: number,
    data: { location_id: number; category_id: number; deskripsi: string; prioritas_usulan: Priority },
    photos: ValidatedPhoto[]
): Promise<number> {
    const db = getDb();
    const client = await db.pool.connect();
    try {
        await client.query('BEGIN');

        const repRes = await client.query<{ id: number }>(
            `INSERT INTO reports (user_id, location_id, category_id, deskripsi, prioritas_usulan, status, reopen_count)
             VALUES ($1, $2, $3, $4, $5, 'Baru', 0)
             RETURNING id`,
            [studentId, data.location_id, data.category_id, data.deskripsi, data.prioritas_usulan]
        );
        const reportId = repRes.rows[0].id;

        for (const photo of photos) {
            const path = await savePhotoBlob(reportId, photo);
            await client.query(
                `INSERT INTO report_photos (report_id, path, tipe, uploaded_by) VALUES ($1, $2, 'awal', $3)`,
                [reportId, path, studentId]
            );
        }

        await client.query(
            `INSERT INTO status_logs (report_id, dari_status, ke_status, catatan, aktor_id)
             VALUES ($1, NULL, 'Baru', 'Laporan dibuat oleh pelapor.', $2)`,
            [reportId, studentId]
        );

        const staffRes = await client.query<{ id: number }>(
            `SELECT id FROM users WHERE peran = 'staf' AND aktif = TRUE`
        );
        for (const s of staffRes.rows) {
            await client.query(
                `INSERT INTO notifications (user_id, report_id, pesan) VALUES ($1, $2, $3)`,
                [s.id, reportId, `Laporan baru #${reportId} menunggu verifikasi.`]
            );
        }

        await client.query('COMMIT');
        return reportId;
    } catch (err) {
        await client.query('ROLLBACK');
        throw err;
    } finally {
        client.release();
    }
}

export async function assignReportTx(
    reportId: number,
    staffId: number,
    priority: Priority,
    technicianId: number,
    note: string | null
): Promise<void> {
    const db = getDb();
    const client = await db.pool.connect();
    try {
        await client.query('BEGIN');

        const repRes = await client.query<ReportRow>(
            `SELECT * FROM reports WHERE id = $1 FOR UPDATE`,
            [reportId]
        );
        const fresh = repRes.rows[0];
        if (!fresh || !['Baru', 'Ditugaskan', 'Diproses'].includes(fresh.status)) {
            throw new Error('Laporan ini tidak dapat ditugaskan karena statusnya sudah berubah.');
        }

        const tekRes = await client.query<{ id: number; nama: string }>(
            `SELECT id, nama FROM users WHERE id = $1 AND peran = 'teknisi' AND aktif = TRUE`,
            [technicianId]
        );
        const tech = tekRes.rows[0];
        if (!tech) {
            throw new Error('Teknisi tidak ditemukan atau sedang nonaktif.');
        }

        const isInitial = fresh.status === 'Baru';
        const nextStatus: ReportStatus = isInitial ? 'Ditugaskan' : fresh.status;

        if (isInitial) {
            await client.query(
                `UPDATE reports SET prioritas = $1, teknisi_id = $2, status = 'Ditugaskan', ditugaskan_at = NOW(), updated_at = NOW() WHERE id = $3`,
                [priority, tech.id, reportId]
            );
        } else {
            await client.query(
                `UPDATE reports SET prioritas = $1, teknisi_id = $2, updated_at = NOW() WHERE id = $3`,
                [priority, tech.id, reportId]
            );
        }

        let logNote = isInitial
            ? `Ditugaskan kepada ${tech.nama} (prioritas ${priority}).`
            : `Teknisi diganti menjadi ${tech.nama} (prioritas ${priority}).`;
        if (note) logNote += ` Catatan: ${note}`;

        await client.query(
            `INSERT INTO status_logs (report_id, dari_status, ke_status, catatan, aktor_id) VALUES ($1, $2, $3, $4, $5)`,
            [reportId, fresh.status, nextStatus, logNote, staffId]
        );

        await client.query(
            `INSERT INTO notifications (user_id, report_id, pesan) VALUES ($1, $2, $3)`,
            [tech.id, reportId, `Anda ditugaskan untuk menangani laporan #${reportId}.`]
        );
        await client.query(
            `INSERT INTO notifications (user_id, report_id, pesan) VALUES ($1, $2, $3)`,
            [fresh.user_id, reportId, `Laporan #${reportId} telah ditugaskan kepada ${tech.nama}.`]
        );

        await client.query('COMMIT');
    } catch (err) {
        await client.query('ROLLBACK');
        throw err;
    } finally {
        client.release();
    }
}

export async function rejectReportTx(reportId: number, staffId: number, reason: string): Promise<void> {
    const db = getDb();
    const client = await db.pool.connect();
    try {
        await client.query('BEGIN');

        const repRes = await client.query<ReportRow>(`SELECT * FROM reports WHERE id = $1 FOR UPDATE`, [reportId]);
        const fresh = repRes.rows[0];
        if (!fresh || fresh.status !== 'Baru') {
            throw new Error('Hanya laporan berstatus Baru yang dapat ditolak.');
        }

        await client.query(
            `UPDATE reports SET status = 'Ditolak', alasan_ditolak = $1, updated_at = NOW() WHERE id = $2`,
            [reason, reportId]
        );
        await client.query(
            `INSERT INTO status_logs (report_id, dari_status, ke_status, catatan, aktor_id) VALUES ($1, 'Baru', 'Ditolak', $2, $3)`,
            [reportId, reason, staffId]
        );
        await client.query(
            `INSERT INTO notifications (user_id, report_id, pesan) VALUES ($1, $2, $3)`,
            [fresh.user_id, reportId, `Laporan #${reportId} ditolak: ${reason}`]
        );

        await client.query('COMMIT');
    } catch (err) {
        await client.query('ROLLBACK');
        throw err;
    } finally {
        client.release();
    }
}

export async function startProcessingTx(reportId: number, techId: number): Promise<void> {
    const db = getDb();
    const client = await db.pool.connect();
    try {
        await client.query('BEGIN');

        const repRes = await client.query<ReportRow>(`SELECT * FROM reports WHERE id = $1 FOR UPDATE`, [reportId]);
        const fresh = repRes.rows[0];
        if (!fresh || fresh.status !== 'Ditugaskan' || fresh.teknisi_id !== techId) {
            throw new Error('Laporan tidak dalam status Ditugaskan untuk Anda.');
        }

        await client.query(
            `UPDATE reports SET status = 'Diproses', updated_at = NOW() WHERE id = $1`,
            [reportId]
        );
        await client.query(
            `INSERT INTO status_logs (report_id, dari_status, ke_status, catatan, aktor_id) VALUES ($1, 'Ditugaskan', 'Diproses', 'Teknisi mulai mengerjakan perbaikan.', $2)`,
            [reportId, techId]
        );
        await client.query(
            `INSERT INTO notifications (user_id, report_id, pesan) VALUES ($1, $2, $3)`,
            [fresh.user_id, reportId, `Laporan #${reportId} sedang diproses oleh teknisi.`]
        );

        await client.query('COMMIT');
    } catch (err) {
        await client.query('ROLLBACK');
        throw err;
    } finally {
        client.release();
    }
}

export async function completeReportTx(
    reportId: number,
    techId: number,
    note: string,
    photos: ValidatedPhoto[]
): Promise<void> {
    const db = getDb();
    const client = await db.pool.connect();
    try {
        await client.query('BEGIN');

        const repRes = await client.query<ReportRow>(`SELECT * FROM reports WHERE id = $1 FOR UPDATE`, [reportId]);
        const fresh = repRes.rows[0];
        if (!fresh || fresh.status !== 'Diproses' || fresh.teknisi_id !== techId) {
            throw new Error('Laporan harus berstatus Diproses oleh Anda sebelum diselesaikan.');
        }

        for (const photo of photos) {
            const path = await savePhotoBlob(reportId, photo);
            await client.query(
                `INSERT INTO report_photos (report_id, path, tipe, uploaded_by) VALUES ($1, $2, 'bukti', $3)`,
                [reportId, path, techId]
            );
        }

        await client.query(
            `UPDATE reports SET status = 'Selesai', selesai_at = NOW(), updated_at = NOW() WHERE id = $1`,
            [reportId]
        );
        await client.query(
            `INSERT INTO status_logs (report_id, dari_status, ke_status, catatan, aktor_id) VALUES ($1, 'Diproses', 'Selesai', $2, $3)`,
            [reportId, note, techId]
        );
        await client.query(
            `INSERT INTO notifications (user_id, report_id, pesan) VALUES ($1, $2, $3)`,
            [fresh.user_id, reportId, `Laporan #${reportId} telah selesai dikerjakan. Silakan periksa dan beri rating.`]
        );

        await client.query('COMMIT');
    } catch (err) {
        await client.query('ROLLBACK');
        throw err;
    } finally {
        client.release();
    }
}

export async function reopenReportTx(reportId: number, studentId: number, note: string | null): Promise<void> {
    const db = getDb();
    const client = await db.pool.connect();
    try {
        await client.query('BEGIN');

        const repRes = await client.query<ReportRow>(`SELECT * FROM reports WHERE id = $1 FOR UPDATE`, [reportId]);
        const fresh = repRes.rows[0];
        if (!fresh || fresh.status !== 'Selesai' || fresh.user_id !== studentId) {
            throw new Error('Laporan ini tidak dapat dibuka ulang.');
        }
        if (fresh.reopen_count >= 2) {
            throw new Error('Batas maksimal buka ulang (2 kali) telah tercapai. Silakan buat laporan baru.');
        }
        const deadlineMs = fresh.selesai_at ? new Date(fresh.selesai_at).getTime() + 3 * 24 * 3600_000 : 0;
        if (deadlineMs < Date.now()) {
            throw new Error('Batas waktu buka ulang (3 hari setelah selesai) telah berakhir. Silakan buat laporan baru.');
        }

        await client.query(
            `UPDATE reports
             SET status = 'Ditugaskan', reopen_count = reopen_count + 1, ditugaskan_at = NOW(), selesai_at = NULL, updated_at = NOW()
             WHERE id = $1`,
            [reportId]
        );
        await client.query(
            `INSERT INTO status_logs (report_id, dari_status, ke_status, catatan, aktor_id)
             VALUES ($1, 'Selesai', 'Ditugaskan', $2, $3)`,
            [reportId, note ? `Dibuka ulang oleh pelapor: ${note}` : 'Dibuka ulang oleh pelapor.', studentId]
        );

        const staffRes = await client.query<{ id: number }>(`SELECT id FROM users WHERE peran = 'staf' AND aktif = TRUE`);
        for (const s of staffRes.rows) {
            await client.query(
                `INSERT INTO notifications (user_id, report_id, pesan) VALUES ($1, $2, $3)`,
                [s.id, reportId, `Laporan #${reportId} dibuka ulang oleh pelapor.`]
            );
        }
        if (fresh.teknisi_id) {
            await client.query(
                `INSERT INTO notifications (user_id, report_id, pesan) VALUES ($1, $2, $3)`,
                [fresh.teknisi_id, reportId, `Laporan #${reportId} dibuka ulang oleh pelapor dan kembali ke daftar tugas Anda.`]
            );
        }

        await client.query('COMMIT');
    } catch (err) {
        await client.query('ROLLBACK');
        throw err;
    } finally {
        client.release();
    }
}
