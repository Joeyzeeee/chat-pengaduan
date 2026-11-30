import type { Config, Context } from '@netlify/functions';
import bcrypt from 'bcryptjs';
import { Hono } from 'hono';
import {
    checkRateLimit,
    clearSessionCookie,
    consumeFlash,
    createSessionCookie,
    getCurrentUser,
    setFlash,
    verifyCsrf,
} from '../lib/auth';
import { readPhotoBlob, validatePhotoFile, type ValidatedPhoto } from '../lib/blobs';
import { getDb } from '../lib/db';
import { appLayout } from '../lib/html';
import { renderForcePasswordPage, renderLoginPage, renderRegisterPage, renderWelcomePage } from '../lib/pages/public';
import {
    renderMahasiswaCreateReport,
    renderMahasiswaHome,
    renderMahasiswaReports,
    renderNotificationsPage,
    renderReportDetail,
    renderStafCategories,
    renderStafDashboard,
    renderStafLocations,
    renderStafQueue,
    renderStafSla,
    renderStafUsers,
    renderTeknisiTasks,
} from '../lib/pages/roles';
import {
    canAssignReport,
    canCommentReport,
    canCompleteReport,
    canProcessReport,
    canRateReport,
    canRejectReport,
    canViewReport,
    isReportLate,
} from '../lib/policies';
import {
    assignReportTx,
    completeReportTx,
    createReportTx,
    getSimilarOpenReports,
    getSlaMap,
    rejectReportTx,
    reopenReportTx,
    startProcessingTx,
} from '../lib/reports';
import { ensureSeeded } from '../lib/seed';
import {
    PRIORITIES,
    ROLES,
    STATUSES,
    type CategoryRow,
    type CommentRow,
    type LocationRow,
    type NotificationRow,
    type Priority,
    type RatingRow,
    type ReportPhotoRow,
    type ReportRow,
    type Role,
    type SlaSettingRow,
    type StatusLogRow,
    type UserRow,
} from '../lib/types';

type Env = {
    Variables: {
        user: UserRow | null;
        csrf: string;
        unreadCount: number;
    };
};

const app = new Hono<Env>();

app.use('*', async (c, next) => {
    await ensureSeeded();
    const { user, csrf } = await getCurrentUser(c);
    c.set('user', user);
    c.set('csrf', csrf);

    let unreadCount = 0;
    if (user) {
        const db = getDb();
        const rows = await db.sql<{ count: string }>`
            SELECT COUNT(*)::text AS count FROM notifications WHERE user_id = ${user.id} AND dibaca_at IS NULL
        `;
        unreadCount = Number(rows[0]?.count ?? 0);
    }
    c.set('unreadCount', unreadCount);
    await next();
    if (!c.res.headers.has('Cache-Control')) {
        c.res.headers.set('Cache-Control', 'no-store, private');
    }
});

async function requireRole(c: any, ...roles: Role[]): Promise<UserRow | Response> {
    const user: UserRow | null = c.get('user');
    if (!user) return c.redirect('/login');
    if (!user.aktif) {
        clearSessionCookie(c);
        setFlash(c, { error: 'Akun Anda telah dinonaktifkan.' });
        return c.redirect('/login');
    }
    if (user.must_change_password && !c.req.path.startsWith('/ganti-password-wajib') && c.req.path !== '/logout') {
        return c.redirect('/ganti-password-wajib');
    }
    if (roles.length > 0 && !roles.includes(user.peran)) {
        return c.text('403 - Anda tidak memiliki akses ke halaman ini.', 403);
    }
    return user;
}

function getClientIp(c: any): string {
    return c.req.header('x-nf-client-connection-ip') || c.req.header('x-forwarded-for') || 'unknown';
}

// ==========================================
// PUBLIC LANDING & AUTH ROUTES
// ==========================================

app.get('/', async (c) => {
    const db = getDb();
    const [totals] = await db.sql<{ total: string; completed: string }>`
        SELECT COUNT(*)::text AS total,
               COUNT(*) FILTER (WHERE status = 'Selesai')::text AS completed
        FROM reports
    `;
    const totalReports = Number(totals?.total ?? 0);
    const completedReports = Number(totals?.completed ?? 0);
    const completionRate = totalReports > 0 ? Math.round((completedReports / totalReports) * 1000) / 10 : 0;

    const [locCount] = await db.sql<{ count: string }>`SELECT COUNT(*)::text AS count FROM locations WHERE aktif = TRUE`;
    const [avgRow] = await db.sql<{ avg: string | null }>`SELECT AVG(skor)::text AS avg FROM ratings`;
    const categories = await db.sql<CategoryRow>`SELECT * FROM categories WHERE aktif = TRUE ORDER BY nama`;
    const recentRatings = await db.sql<{
        skor: number;
        ulasan: string | null;
        category_nama: string | null;
        gedung: string | null;
        ruang: string | null;
    }>`
        SELECT rt.skor, rt.ulasan, cat.nama AS category_nama, loc.gedung, loc.ruang
        FROM ratings rt
        JOIN reports r ON r.id = rt.report_id
        LEFT JOIN categories cat ON cat.id = r.category_id
        LEFT JOIN locations loc ON loc.id = r.location_id
        ORDER BY rt.created_at DESC
        LIMIT 3
    `;

    return c.html(
        renderWelcomePage({
            user: c.get('user'),
            totalReports,
            completionRate,
            avgRating: avgRow?.avg ? Math.round(Number(avgRow.avg) * 10) / 10 : null,
            activeLocations: Number(locCount?.count ?? 0),
            categories,
            recentRatings,
        })
    );
});

app.get('/login', (c) => {
    if (c.get('user')) return c.redirect('/dashboard');
    return c.html(renderLoginPage(c.get('csrf'), consumeFlash(c)));
});

app.post('/login', async (c) => {
    const body = await c.req.parseBody();
    const csrf = String(body._csrf ?? '');
    if (!verifyCsrf(c, csrf, c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const email = String(body.email ?? '').trim().toLowerCase();
    const password = String(body.password ?? '');

    const rl = checkRateLimit(`login:${email}|${getClientIp(c)}`, 5, 60_000);
    if (!rl.allowed) {
        setFlash(c, { error: `Terlalu banyak percobaan login. Coba lagi dalam ${rl.retryAfterSec} detik.`, old: { email } });
        return c.redirect('/login');
    }

    const db = getDb();
    const rows = await db.sql<UserRow>`SELECT * FROM users WHERE email = ${email} LIMIT 1`;
    const user = rows[0];
    if (!user || !bcrypt.compareSync(password, user.password)) {
        setFlash(c, { error: 'Email atau kata sandi salah.', old: { email } });
        return c.redirect('/login');
    }
    if (!user.aktif) {
        setFlash(c, { error: 'Akun Anda telah dinonaktifkan. Silakan hubungi staf sarpras.', old: { email } });
        return c.redirect('/login');
    }

    createSessionCookie(c, user.id);
    if (user.must_change_password) return c.redirect('/ganti-password-wajib');
    return c.redirect('/dashboard');
});

app.get('/register', (c) => {
    if (c.get('user')) return c.redirect('/dashboard');
    return c.html(renderRegisterPage(c.get('csrf'), consumeFlash(c)));
});

app.post('/register', async (c) => {
    const body = await c.req.parseBody();
    const csrf = String(body._csrf ?? '');
    if (!verifyCsrf(c, csrf, c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const rl = checkRateLimit(`register:${getClientIp(c)}`, 5, 60_000);
    if (!rl.allowed) {
        setFlash(c, { error: `Terlalu banyak percobaan registrasi. Coba lagi dalam ${rl.retryAfterSec} detik.` });
        return c.redirect('/register');
    }

    const nama = String(body.nama ?? '').trim();
    const email = String(body.email ?? '').trim().toLowerCase();
    const password = String(body.password ?? '');
    const passwordConfirmation = String(body.password_confirmation ?? '');

    const errors: string[] = [];
    if (!nama) errors.push('Nama lengkap wajib diisi.');
    if (!email || !email.includes('@')) errors.push('Format email tidak valid.');
    if (password.length < 8) errors.push('Kata sandi minimal 8 karakter.');
    if (password !== passwordConfirmation) errors.push('Konfirmasi kata sandi tidak cocok.');

    const db = getDb();
    if (email) {
        const dup = await db.sql<{ id: number }>`SELECT id FROM users WHERE email = ${email} LIMIT 1`;
        if (dup.length > 0) errors.push('Email ini sudah terdaftar.');
    }

    if (errors.length > 0) {
        setFlash(c, { errors, old: { nama, email } });
        return c.redirect('/register');
    }

    // Security: ALWAYS force peran = 'mahasiswa', never read role from input
    const hash = bcrypt.hashSync(password, 10);
    const [created] = await db.sql<{ id: number }>`
        INSERT INTO users (nama, email, password, peran, aktif, must_change_password)
        VALUES (${nama}, ${email}, ${hash}, 'mahasiswa', TRUE, FALSE)
        RETURNING id
    `;

    createSessionCookie(c, created.id);
    return c.redirect('/dashboard');
});

app.post('/logout', async (c) => {
    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);
    clearSessionCookie(c);
    return c.redirect('/');
});

app.get('/dashboard', async (c) => {
    const user = await requireRole(c);
    if (user instanceof Response) return user;
    if (user.peran === 'staf') return c.redirect('/staf/dashboard');
    if (user.peran === 'teknisi') return c.redirect('/teknisi/tugas');
    return c.redirect('/mahasiswa/beranda');
});

app.get('/ganti-password-wajib', async (c) => {
    const user = await requireRole(c);
    if (user instanceof Response) return user;
    if (!user.must_change_password) return c.redirect('/dashboard');
    return c.html(renderForcePasswordPage(c.get('csrf'), consumeFlash(c)));
});

app.post('/ganti-password-wajib', async (c) => {
    const user = await requireRole(c);
    if (user instanceof Response) return user;
    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const password = String(body.password ?? '');
    const confirm = String(body.password_confirmation ?? '');
    if (password.length < 8 || password !== confirm) {
        setFlash(c, { error: 'Kata sandi baru minimal 8 karakter dan konfirmasi harus cocok.' });
        return c.redirect('/ganti-password-wajib');
    }

    const db = getDb();
    await db.sql`UPDATE users SET password = ${bcrypt.hashSync(password, 10)}, must_change_password = FALSE, updated_at = NOW() WHERE id = ${user.id}`;
    setFlash(c, { success: 'Kata sandi berhasil diperbarui.' });
    return c.redirect('/dashboard');
});

// ==========================================
// MAHASISWA ROUTES
// ==========================================

app.get('/mahasiswa/beranda', async (c) => {
    const user = await requireRole(c, 'mahasiswa');
    if (user instanceof Response) return user;

    const db = getDb();
    const countRows = await db.sql<{ status: string; total: string }>`
        SELECT status, COUNT(*)::text AS total FROM reports WHERE user_id = ${user.id} GROUP BY status
    `;
    const counts: Record<string, number> = {};
    for (const r of countRows) counts[r.status] = Number(r.total);

    const recent = await db.sql<ReportRow>`
        SELECT r.*, loc.gedung, loc.ruang, cat.nama AS category_nama
        FROM reports r
        JOIN locations loc ON loc.id = r.location_id
        JOIN categories cat ON cat.id = r.category_id
        WHERE r.user_id = ${user.id}
        ORDER BY r.created_at DESC
        LIMIT 3
    `;

    return c.html(
        appLayout({
            title: 'Beranda Mahasiswa',
            user,
            currentPath: c.req.path,
            unreadCount: c.get('unreadCount'),
            csrf: c.get('csrf'),
            flash: consumeFlash(c),
            body: renderMahasiswaHome(counts, recent),
        })
    );
});

app.get('/mahasiswa/lapor', async (c) => {
    const user = await requireRole(c, 'mahasiswa');
    if (user instanceof Response) return user;

    const db = getDb();
    const locations = await db.sql<LocationRow>`SELECT * FROM locations WHERE aktif = TRUE ORDER BY gedung, ruang`;
    const categories = await db.sql<CategoryRow>`SELECT * FROM categories WHERE aktif = TRUE ORDER BY nama`;
    const flash = consumeFlash(c);
    const { html, scripts } = renderMahasiswaCreateReport(c.get('csrf'), locations, categories, flash.old);

    return c.html(
        appLayout({
            title: 'Buat Laporan',
            user,
            currentPath: c.req.path,
            unreadCount: c.get('unreadCount'),
            csrf: c.get('csrf'),
            flash,
            body: html,
            scripts,
        })
    );
});

app.get('/mahasiswa/lapor/serupa', async (c) => {
    const user = await requireRole(c, 'mahasiswa');
    if (user instanceof Response) return user;

    const locationId = Number(c.req.query('location_id') || 0);
    const categoryId = Number(c.req.query('category_id') || 0);
    if (!locationId || !categoryId) return c.json({ items: [] });

    const items = await getSimilarOpenReports(locationId, categoryId);
    return c.json({ items });
});

app.post('/mahasiswa/lapor', async (c) => {
    const user = await requireRole(c, 'mahasiswa');
    if (user instanceof Response) return user;

    const body = await c.req.parseBody({ all: true });
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const locationId = Number(body.location_id || 0);
    const categoryId = Number(body.category_id || 0);
    const deskripsi = String(body.deskripsi ?? '').trim();
    const prioritasUsulan = String(body.prioritas_usulan ?? '') as Priority;

    const errors: string[] = [];
    const db = getDb();
    if (!locationId) {
        errors.push('Lokasi gedung dan ruang wajib dipilih.');
    } else {
        const loc = await db.sql`SELECT id FROM locations WHERE id = ${locationId} AND aktif = TRUE`;
        if (loc.length === 0) errors.push('Lokasi yang dipilih tidak tersedia.');
    }
    if (!categoryId) {
        errors.push('Kategori kerusakan wajib dipilih.');
    } else {
        const cat = await db.sql`SELECT id FROM categories WHERE id = ${categoryId} AND aktif = TRUE`;
        if (cat.length === 0) errors.push('Kategori yang dipilih tidak tersedia.');
    }
    if (deskripsi.length < 10 || deskripsi.length > 1000) {
        errors.push('Deskripsi harus antara 10 hingga 1000 karakter.');
    }
    if (!PRIORITIES.includes(prioritasUsulan)) {
        errors.push('Usulan prioritas tidak valid.');
    }

    const rawPhotos = body.photos;
    const photoFiles: File[] = Array.isArray(rawPhotos)
        ? rawPhotos.filter((f): f is File => f instanceof File && f.size > 0)
        : rawPhotos instanceof File && rawPhotos.size > 0
        ? [rawPhotos]
        : [];

    if (photoFiles.length > 2) errors.push('Maksimal 2 foto yang dapat diunggah.');

    const validatedPhotos: ValidatedPhoto[] = [];
    for (const file of photoFiles) {
        const check = await validatePhotoFile(file);
        if (!check.ok) errors.push(check.error);
        else validatedPhotos.push(check.data);
    }

    if (errors.length > 0) {
        setFlash(c, {
            errors,
            old: {
                location_id: String(locationId || ''),
                category_id: String(categoryId || ''),
                deskripsi,
                prioritas_usulan: prioritasUsulan,
            },
        });
        return c.redirect('/mahasiswa/lapor');
    }

    const reportId = await createReportTx(
        user.id,
        { location_id: locationId, category_id: categoryId, deskripsi, prioritas_usulan: prioritasUsulan },
        validatedPhotos
    );

    setFlash(c, { success: `Laporan #${reportId} berhasil dikirim dan menunggu verifikasi staf.` });
    return c.redirect(`/laporan/${reportId}`);
});

app.get('/mahasiswa/laporan', async (c) => {
    const user = await requireRole(c, 'mahasiswa');
    if (user instanceof Response) return user;

    const q = String(c.req.query('q') ?? '').trim();
    const statusFilter = String(c.req.query('status') ?? '');
    const page = Math.max(1, Number(c.req.query('page') || 1));
    const perPage = 15;
    const offset = (page - 1) * perPage;

    const db = getDb();
    const conditions: string[] = ['r.user_id = $1'];
    const params: any[] = [user.id];

    if (statusFilter && STATUSES.includes(statusFilter as any)) {
        params.push(statusFilter);
        conditions.push(`r.status = $${params.length}`);
    }
    if (q) {
        params.push(`%${q}%`);
        const idx = params.length;
        conditions.push(`(r.deskripsi ILIKE $${idx} OR loc.gedung ILIKE $${idx} OR loc.ruang ILIKE $${idx} OR cat.nama ILIKE $${idx})`);
    }

    const whereSql = conditions.join(' AND ');
    const countRes = await db.pool.query<{ count: string }>(
        `SELECT COUNT(*)::text AS count
         FROM reports r
         JOIN locations loc ON loc.id = r.location_id
         JOIN categories cat ON cat.id = r.category_id
         WHERE ${whereSql}`,
        params
    );
    const total = Number(countRes.rows[0]?.count ?? 0);
    const totalPages = Math.max(1, Math.ceil(total / perPage));

    const dataRes = await db.pool.query<ReportRow>(
        `SELECT r.*, loc.gedung, loc.ruang, cat.nama AS category_nama, tek.nama AS technician_nama
         FROM reports r
         JOIN locations loc ON loc.id = r.location_id
         JOIN categories cat ON cat.id = r.category_id
         LEFT JOIN users tek ON tek.id = r.teknisi_id
         WHERE ${whereSql}
         ORDER BY r.created_at DESC
         LIMIT $${params.length + 1} OFFSET $${params.length + 2}`,
        [...params, perPage, offset]
    );

    const slaMap = await getSlaMap();
    return c.html(
        appLayout({
            title: 'Laporan Saya',
            user,
            currentPath: c.req.path,
            unreadCount: c.get('unreadCount'),
            csrf: c.get('csrf'),
            flash: consumeFlash(c),
            body: renderMahasiswaReports(dataRes.rows, slaMap, q, statusFilter, page, totalPages),
        })
    );
});

app.post('/mahasiswa/laporan/:id/reopen', async (c) => {
    const user = await requireRole(c, 'mahasiswa');
    if (user instanceof Response) return user;

    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const reportId = Number(c.req.param('id'));
    const catatan = String(body.catatan ?? '').trim() || null;

    try {
        await reopenReportTx(reportId, user.id, catatan);
        setFlash(c, { success: 'Laporan berhasil dibuka ulang dan dikirim kembali ke teknisi.' });
    } catch (err: any) {
        setFlash(c, { error: err?.message || 'Laporan gagal dibuka ulang.' });
    }
    return c.redirect(`/laporan/${reportId}`);
});

app.post('/mahasiswa/laporan/:id/rating', async (c) => {
    const user = await requireRole(c, 'mahasiswa');
    if (user instanceof Response) return user;

    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const reportId = Number(c.req.param('id'));
    const skor = Number(body.skor || 0);
    const ulasan = String(body.ulasan ?? '').trim() || null;

    const db = getDb();
    const repRows = await db.sql<ReportRow>`SELECT * FROM reports WHERE id = ${reportId} LIMIT 1`;
    const report = repRows[0];
    if (!report || report.user_id !== user.id) return c.text('403', 403);

    if (report.status !== 'Selesai') {
        setFlash(c, { error: 'Rating hanya dapat diberikan setelah laporan berstatus Selesai.' });
        return c.redirect(`/laporan/${reportId}`);
    }
    const existing = await db.sql`SELECT id FROM ratings WHERE report_id = ${reportId} LIMIT 1`;
    if (existing.length > 0) {
        setFlash(c, { error: 'Laporan ini sudah pernah diberi rating.' });
        return c.redirect(`/laporan/${reportId}`);
    }
    if (!Number.isInteger(skor) || skor < 1 || skor > 5) {
        setFlash(c, { error: 'Skor rating harus antara 1 sampai 5.' });
        return c.redirect(`/laporan/${reportId}`);
    }

    await db.sql`INSERT INTO ratings (report_id, skor, ulasan) VALUES (${reportId}, ${skor}, ${ulasan})`;
    setFlash(c, { success: 'Terima kasih, rating Anda telah disimpan.' });
    return c.redirect(`/laporan/${reportId}`);
});

// ==========================================
// UNIFIED DETAIL, COMMENTS, PHOTOS, NOTIFS
// ==========================================

app.get('/laporan/:id', async (c) => {
    const user = await requireRole(c);
    if (user instanceof Response) return user;

    const reportId = Number(c.req.param('id'));
    const db = getDb();
    const rows = await db.sql<ReportRow>`
        SELECT r.*, loc.gedung, loc.ruang, cat.nama AS category_nama,
               rep.nama AS reporter_nama, tek.nama AS technician_nama
        FROM reports r
        JOIN locations loc ON loc.id = r.location_id
        JOIN categories cat ON cat.id = r.category_id
        JOIN users rep ON rep.id = r.user_id
        LEFT JOIN users tek ON tek.id = r.teknisi_id
        WHERE r.id = ${reportId}
        LIMIT 1
    `;
    const report = rows[0];
    if (!report) return c.text('Laporan tidak ditemukan.', 404);
    if (!canViewReport(user, report)) return c.text('403 - Anda tidak memiliki akses ke laporan ini.', 403);

    const photos = await db.sql<ReportPhotoRow>`SELECT * FROM report_photos WHERE report_id = ${reportId} ORDER BY id`;
    const logs = await db.sql<StatusLogRow>`
        SELECT sl.*, u.nama AS actor_nama, u.peran AS actor_peran
        FROM status_logs sl
        JOIN users u ON u.id = sl.aktor_id
        WHERE sl.report_id = ${reportId}
        ORDER BY sl.created_at ASC, sl.id ASC
    `;
    const comments = await db.sql<CommentRow>`
        SELECT cm.*, u.nama AS author_nama, u.peran AS author_peran
        FROM comments cm
        JOIN users u ON u.id = cm.user_id
        WHERE cm.report_id = ${reportId}
        ORDER BY cm.created_at ASC, cm.id ASC
    `;
    const ratingRows = await db.sql<RatingRow>`SELECT * FROM ratings WHERE report_id = ${reportId} LIMIT 1`;
    const technicians =
        user.peran === 'staf'
            ? await db.sql<UserRow>`SELECT * FROM users WHERE peran = 'teknisi' AND aktif = TRUE ORDER BY nama`
            : [];
    const slaMap = await getSlaMap();

    return c.html(
        appLayout({
            title: `Detail Laporan #${report.id}`,
            user,
            currentPath: c.req.path,
            unreadCount: c.get('unreadCount'),
            csrf: c.get('csrf'),
            flash: consumeFlash(c),
            body: renderReportDetail({
                user,
                csrf: c.get('csrf'),
                report,
                slaMap,
                photos,
                logs,
                comments,
                rating: ratingRows[0] ?? null,
                technicians,
            }),
        })
    );
});

app.post('/laporan/:id/komentar', async (c) => {
    const user = await requireRole(c);
    if (user instanceof Response) return user;

    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const reportId = Number(c.req.param('id'));
    const db = getDb();
    const repRows = await db.sql<ReportRow>`SELECT * FROM reports WHERE id = ${reportId} LIMIT 1`;
    const report = repRows[0];
    if (!report) return c.text('Laporan tidak ditemukan.', 404);
    if (!canCommentReport(user, report)) return c.text('403 - Komentar tidak diizinkan.', 403);

    const isi = String(body.isi ?? '').trim();
    if (isi.length < 2 || isi.length > 1000) {
        setFlash(c, { error: 'Komentar harus antara 2 hingga 1000 karakter.' });
        return c.redirect(`/laporan/${reportId}`);
    }

    await db.sql`INSERT INTO comments (report_id, user_id, isi) VALUES (${reportId}, ${user.id}, ${isi})`;

    const recipients = new Set<number>();
    if (report.user_id !== user.id) recipients.add(report.user_id);
    if (report.teknisi_id && report.teknisi_id !== user.id) recipients.add(report.teknisi_id);
    if (user.peran !== 'staf') {
        const stafRows = await db.sql<{ id: number }>`SELECT id FROM users WHERE peran = 'staf' AND aktif = TRUE`;
        for (const s of stafRows) recipients.add(s.id);
    }
    for (const rid of recipients) {
        await db.sql`INSERT INTO notifications (user_id, report_id, pesan) VALUES (${rid}, ${reportId}, ${`Komentar baru pada laporan #${reportId} dari ${user.nama}.`})`;
    }

    setFlash(c, { success: 'Komentar berhasil dikirim.' });
    return c.redirect(`/laporan/${reportId}`);
});

app.get('/foto/:id', async (c) => {
    const user = await requireRole(c);
    if (user instanceof Response) return user;

    const photoId = Number(c.req.param('id'));
    const db = getDb();
    const rows = await db.sql<ReportPhotoRow & { report_user_id: number; report_teknisi_id: number | null }>`
        SELECT rp.*, r.user_id AS report_user_id, r.teknisi_id AS report_teknisi_id
        FROM report_photos rp
        JOIN reports r ON r.id = rp.report_id
        WHERE rp.id = ${photoId}
        LIMIT 1
    `;
    const row = rows[0];
    if (!row) return c.text('Foto tidak ditemukan.', 404);

    if (!canViewReport(user, { user_id: row.report_user_id, teknisi_id: row.report_teknisi_id } as ReportRow)) {
        return c.text('403 - Anda tidak memiliki akses ke foto ini.', 403);
    }

    const blob = await readPhotoBlob(row.path);
    if (!blob) return c.text('File foto tidak ditemukan.', 404);

    return new Response(blob.data, {
        headers: {
            'Content-Type': blob.contentType,
            'Cache-Control': 'private, max-age=3600',
        },
    });
});

app.get('/notifikasi', async (c) => {
    const user = await requireRole(c);
    if (user instanceof Response) return user;
    const db = getDb();
    const notifications = await db.sql<NotificationRow>`
        SELECT * FROM notifications WHERE user_id = ${user.id} ORDER BY created_at DESC LIMIT 30
    `;
    return c.html(
        appLayout({
            title: 'Notifikasi',
            user,
            currentPath: c.req.path,
            unreadCount: c.get('unreadCount'),
            csrf: c.get('csrf'),
            flash: consumeFlash(c),
            body: renderNotificationsPage(notifications, c.get('csrf')),
        })
    );
});

app.get('/notifikasi/unread-count', async (c) => {
    const user = c.get('user');
    if (!user) return c.json({ count: 0 }, 401);
    return c.json({ count: c.get('unreadCount') });
});

app.post('/notifikasi/:id/baca', async (c) => {
    const user = await requireRole(c);
    if (user instanceof Response) return user;
    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const notifId = Number(c.req.param('id'));
    const db = getDb();
    const rows = await db.sql<NotificationRow>`SELECT * FROM notifications WHERE id = ${notifId} LIMIT 1`;
    const notif = rows[0];
    if (!notif || notif.user_id !== user.id) return c.text('403', 403);

    if (!notif.dibaca_at) {
        await db.sql`UPDATE notifications SET dibaca_at = NOW() WHERE id = ${notifId}`;
    }
    return c.redirect(notif.report_id ? `/laporan/${notif.report_id}` : '/notifikasi');
});

app.post('/notifikasi/baca-semua', async (c) => {
    const user = await requireRole(c);
    if (user instanceof Response) return user;
    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const db = getDb();
    await db.sql`UPDATE notifications SET dibaca_at = NOW() WHERE user_id = ${user.id} AND dibaca_at IS NULL`;
    setFlash(c, { success: 'Semua notifikasi ditandai sudah dibaca.' });
    return c.redirect('/notifikasi');
});

// ==========================================
// STAF ROUTES
// ==========================================

app.get('/staf/dashboard', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;

    const db = getDb();
    const slaMap = await getSlaMap();
    const allReports = await db.sql<ReportRow>`
        SELECT r.*, loc.gedung, loc.ruang, cat.nama AS category_nama, tek.nama AS technician_nama
        FROM reports r
        JOIN locations loc ON loc.id = r.location_id
        JOIN categories cat ON cat.id = r.category_id
        LEFT JOIN users tek ON tek.id = r.teknisi_id
        ORDER BY r.created_at DESC
    `;

    const monthStart = new Date();
    monthStart.setUTCDate(1);
    monthStart.setUTCHours(0, 0, 0, 0);

    let baru = 0,
        ditugaskan = 0,
        diproses = 0,
        selesaiBulanIni = 0,
        totalHours = 0,
        completedWithDur = 0;
    const lateReports: ReportRow[] = [];

    for (const r of allReports) {
        if (r.status === 'Baru') baru++;
        if (r.status === 'Ditugaskan') ditugaskan++;
        if (r.status === 'Diproses') diproses++;
        if (r.status === 'Selesai' && r.selesai_at) {
            if (new Date(r.selesai_at) >= monthStart) selesaiBulanIni++;
            if (r.ditugaskan_at) {
                totalHours += Math.max(0, (new Date(r.selesai_at).getTime() - new Date(r.ditugaskan_at).getTime()) / 3600_000);
                completedWithDur++;
            }
        }
        if (isReportLate(r, slaMap)) lateReports.push(r);
    }

    const [avgRow] = await db.sql<{ avg: string | null }>`SELECT AVG(skor)::text AS avg FROM ratings`;
    const [tekCount] = await db.sql<{ count: string }>`SELECT COUNT(*)::text AS count FROM users WHERE peran = 'teknisi' AND aktif = TRUE`;

    const byCat = await db.sql<{ label: string; total: string }>`
        SELECT cat.nama AS label, COUNT(r.id)::text AS total
        FROM reports r JOIN categories cat ON cat.id = r.category_id
        GROUP BY cat.id, cat.nama ORDER BY COUNT(r.id) DESC
    `;
    const byBld = await db.sql<{ label: string; total: string }>`
        SELECT loc.gedung AS label, COUNT(r.id)::text AS total
        FROM reports r JOIN locations loc ON loc.id = r.location_id
        GROUP BY loc.gedung ORDER BY COUNT(r.id) DESC
    `;

    // 6-week buckets
    const buckets: Array<{ startMs: number; endMs: number; label: string; total: number }> = [];
    const now = new Date();
    const dayOfWeek = (now.getUTCDay() + 6) % 7;
    const thisWeekStart = new Date(Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate() - dayOfWeek));
    for (let i = 5; i >= 0; i--) {
        const s = new Date(thisWeekStart.getTime() - i * 7 * 86400_000);
        const e = new Date(s.getTime() + 7 * 86400_000);
        const lbl = new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', day: '2-digit', month: 'short' }).format(s);
        buckets.push({ startMs: s.getTime(), endMs: e.getTime(), label: lbl, total: 0 });
    }
    for (const r of allReports) {
        const ms = new Date(r.created_at).getTime();
        const b = buckets.find((x) => ms >= x.startMs && ms < x.endMs);
        if (b) b.total++;
    }

    const { html, scripts } = renderStafDashboard({
        kpis: {
            total: allReports.length,
            baru,
            ditugaskan,
            diproses,
            terlambat: lateReports.length,
            selesaiBulanIni,
            rataJam: completedWithDur > 0 ? Math.round((totalHours / completedWithDur) * 10) / 10 : null,
            rataRating: avgRow?.avg ? Math.round(Number(avgRow.avg) * 10) / 10 : null,
            teknisiAktif: Number(tekCount?.count ?? 0),
        },
        chartCategory: { labels: byCat.map((x) => x.label), values: byCat.map((x) => Number(x.total)) },
        chartBuilding: { labels: byBld.map((x) => x.label), values: byBld.map((x) => Number(x.total)) },
        chartWeekly: { labels: buckets.map((b) => b.label), values: buckets.map((b) => b.total) },
        lateReports: lateReports.slice(0, 5),
        latestReports: allReports.slice(0, 5),
    });

    return c.html(
        appLayout({
            title: 'Dashboard Staf',
            user,
            currentPath: c.req.path,
            unreadCount: c.get('unreadCount'),
            csrf: c.get('csrf'),
            flash: consumeFlash(c),
            body: html,
            scripts,
        })
    );
});

app.get('/staf/antrean', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;

    const filters = {
        q: String(c.req.query('q') ?? '').trim(),
        status: String(c.req.query('status') ?? ''),
        prioritas: String(c.req.query('prioritas') ?? ''),
        category_id: String(c.req.query('category_id') ?? ''),
        gedung: String(c.req.query('gedung') ?? ''),
        terlambat: c.req.query('terlambat') === '1',
    };
    const page = Math.max(1, Number(c.req.query('page') || 1));
    const perPage = 15;

    const db = getDb();
    const slaMap = await getSlaMap();
    const all = await db.sql<ReportRow>`
        SELECT r.*, loc.gedung, loc.ruang, cat.nama AS category_nama,
               rep.nama AS reporter_nama, tek.nama AS technician_nama
        FROM reports r
        JOIN locations loc ON loc.id = r.location_id
        JOIN categories cat ON cat.id = r.category_id
        JOIN users rep ON rep.id = r.user_id
        LEFT JOIN users tek ON tek.id = r.teknisi_id
        ORDER BY r.created_at DESC
    `;

    const filtered = all.filter((r) => {
        if (filters.status && r.status !== filters.status) return false;
        if (filters.prioritas && r.prioritas !== filters.prioritas) return false;
        if (filters.category_id && String(r.category_id) !== filters.category_id) return false;
        if (filters.gedung && r.gedung !== filters.gedung) return false;
        if (filters.terlambat && !isReportLate(r, slaMap)) return false;
        if (filters.q) {
            const ql = filters.q.toLowerCase();
            const hay = `${r.deskripsi} ${r.reporter_nama ?? ''} ${r.gedung ?? ''} ${r.ruang ?? ''}`.toLowerCase();
            if (!hay.includes(ql)) return false;
        }
        return true;
    });

    const totalPages = Math.max(1, Math.ceil(filtered.length / perPage));
    const paged = filtered.slice((page - 1) * perPage, page * perPage);
    const categories = await db.sql<CategoryRow>`SELECT * FROM categories ORDER BY nama`;
    const bldRows = await db.sql<{ gedung: string }>`SELECT DISTINCT gedung FROM locations ORDER BY gedung`;

    return c.html(
        appLayout({
            title: 'Antrean Laporan',
            user,
            currentPath: c.req.path,
            unreadCount: c.get('unreadCount'),
            csrf: c.get('csrf'),
            flash: consumeFlash(c),
            body: renderStafQueue({
                reports: paged,
                slaMap,
                categories,
                buildings: bldRows.map((b) => b.gedung),
                filters,
                page,
                totalPages,
            }),
        })
    );
});

app.post('/staf/laporan/:id/tugaskan', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;

    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const reportId = Number(c.req.param('id'));
    const prioritas = String(body.prioritas ?? '') as Priority;
    const teknisiId = Number(body.teknisi_id || 0);
    const catatan = String(body.catatan ?? '').trim() || null;

    if (!PRIORITIES.includes(prioritas) || !teknisiId) {
        setFlash(c, { error: 'Prioritas dan teknisi wajib dipilih.' });
        return c.redirect(`/laporan/${reportId}`);
    }

    try {
        await assignReportTx(reportId, user.id, prioritas, teknisiId, catatan);
        setFlash(c, { success: 'Prioritas dan penugasan teknisi berhasil disimpan.' });
    } catch (err: any) {
        setFlash(c, { error: err?.message || 'Gagal menugaskan laporan.' });
    }
    return c.redirect(`/laporan/${reportId}`);
});

app.post('/staf/laporan/:id/tolak', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;

    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const reportId = Number(c.req.param('id'));
    const alasan = String(body.alasan_ditolak ?? '').trim();
    if (alasan.length < 5) {
        setFlash(c, { error: 'Alasan penolakan wajib diisi minimal 5 karakter.' });
        return c.redirect(`/laporan/${reportId}`);
    }

    try {
        await rejectReportTx(reportId, user.id, alasan);
        setFlash(c, { success: 'Laporan telah ditolak dengan alasan tercatat.' });
    } catch (err: any) {
        setFlash(c, { error: err?.message || 'Gagal menolak laporan.' });
    }
    return c.redirect(`/laporan/${reportId}`);
});

// Master Data (Users, Locations, Categories, SLA)
app.get('/staf/pengguna', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;
    const db = getDb();
    const users = await db.sql<UserRow>`SELECT * FROM users ORDER BY peran, nama`;
    return c.html(
        appLayout({
            title: 'Kelola Pengguna',
            user,
            currentPath: c.req.path,
            unreadCount: c.get('unreadCount'),
            csrf: c.get('csrf'),
            flash: consumeFlash(c),
            body: renderStafUsers(users, user.id, c.get('csrf')),
        })
    );
});

app.post('/staf/pengguna', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;
    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const nama = String(body.nama ?? '').trim();
    const email = String(body.email ?? '').trim().toLowerCase();
    const peran = String(body.peran ?? '') as Role;
    const password = String(body.password ?? '');

    if (!nama || !email || !ROLES.includes(peran) || password.length < 8) {
        setFlash(c, { error: 'Semua kolom wajib diisi dan kata sandi minimal 8 karakter.' });
        return c.redirect('/staf/pengguna');
    }

    const db = getDb();
    const dup = await db.sql`SELECT id FROM users WHERE email = ${email}`;
    if (dup.length > 0) {
        setFlash(c, { error: 'Email sudah terdaftar.' });
        return c.redirect('/staf/pengguna');
    }

    await db.sql`
        INSERT INTO users (nama, email, password, peran, aktif, must_change_password)
        VALUES (${nama}, ${email}, ${bcrypt.hashSync(password, 10)}, ${peran}, TRUE, FALSE)
    `;
    setFlash(c, { success: `Akun ${nama} (${peran}) berhasil dibuat.` });
    return c.redirect('/staf/pengguna');
});

app.post('/staf/pengguna/:id/toggle', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;
    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const targetId = Number(c.req.param('id'));
    if (targetId === user.id) {
        setFlash(c, { error: 'Anda tidak dapat menonaktifkan akun sendiri.' });
        return c.redirect('/staf/pengguna');
    }

    const db = getDb();
    const rows = await db.sql<UserRow>`SELECT * FROM users WHERE id = ${targetId} LIMIT 1`;
    const target = rows[0];
    if (!target) return c.redirect('/staf/pengguna');

    if (target.aktif && target.peran === 'teknisi') {
        const open = await db.sql<{ count: string }>`
            SELECT COUNT(*)::text AS count FROM reports WHERE teknisi_id = ${target.id} AND status IN ('Ditugaskan', 'Diproses')
        `;
        const openCount = Number(open[0]?.count ?? 0);
        if (openCount > 0) {
            setFlash(c, { error: `Teknisi ${target.nama} masih memiliki ${openCount} laporan terbuka. Ganti teknisi terlebih dahulu.` });
            return c.redirect('/staf/pengguna');
        }
    }

    await db.sql`UPDATE users SET aktif = ${!target.aktif}, updated_at = NOW() WHERE id = ${target.id}`;
    setFlash(c, { success: `Akun ${target.nama} berhasil ${target.aktif ? 'dinonaktifkan' : 'diaktifkan'}.` });
    return c.redirect('/staf/pengguna');
});

app.post('/staf/pengguna/:id/reset-password', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;
    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const targetId = Number(c.req.param('id'));
    const db = getDb();
    const rows = await db.sql<UserRow>`SELECT * FROM users WHERE id = ${targetId} LIMIT 1`;
    const target = rows[0];
    if (!target) return c.redirect('/staf/pengguna');

    const temp = Math.random().toString(36).slice(2, 12);
    await db.sql`UPDATE users SET password = ${bcrypt.hashSync(temp, 10)}, must_change_password = TRUE, updated_at = NOW() WHERE id = ${target.id}`;
    setFlash(c, { success: `Password sementara untuk ${target.nama}: ${temp} (wajib diganti saat login berikutnya).` });
    return c.redirect('/staf/pengguna');
});

app.get('/staf/lokasi', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;
    const db = getDb();
    const locations = await db.sql<LocationRow>`SELECT * FROM locations ORDER BY gedung, ruang`;
    return c.html(
        appLayout({
            title: 'Kelola Lokasi',
            user,
            currentPath: c.req.path,
            unreadCount: c.get('unreadCount'),
            csrf: c.get('csrf'),
            flash: consumeFlash(c),
            body: renderStafLocations(locations, c.get('csrf')),
        })
    );
});

app.post('/staf/lokasi', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;
    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const gedung = String(body.gedung ?? '').trim();
    const ruang = String(body.ruang ?? '').trim();
    if (!gedung || !ruang) {
        setFlash(c, { error: 'Gedung dan ruang wajib diisi.' });
        return c.redirect('/staf/lokasi');
    }
    const db = getDb();
    try {
        await db.sql`INSERT INTO locations (gedung, ruang, aktif) VALUES (${gedung}, ${ruang}, TRUE)`;
        setFlash(c, { success: 'Lokasi berhasil ditambahkan.' });
    } catch {
        setFlash(c, { error: 'Kombinasi gedung dan ruang sudah terdaftar.' });
    }
    return c.redirect('/staf/lokasi');
});

app.post('/staf/lokasi/:id/toggle', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;
    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const id = Number(c.req.param('id'));
    const db = getDb();
    await db.sql`UPDATE locations SET aktif = NOT aktif, updated_at = NOW() WHERE id = ${id}`;
    setFlash(c, { success: 'Status lokasi berhasil diperbarui.' });
    return c.redirect('/staf/lokasi');
});

app.get('/staf/kategori', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;
    const db = getDb();
    const categories = await db.sql<CategoryRow>`SELECT * FROM categories ORDER BY nama`;
    return c.html(
        appLayout({
            title: 'Kelola Kategori',
            user,
            currentPath: c.req.path,
            unreadCount: c.get('unreadCount'),
            csrf: c.get('csrf'),
            flash: consumeFlash(c),
            body: renderStafCategories(categories, c.get('csrf')),
        })
    );
});

app.post('/staf/kategori', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;
    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const nama = String(body.nama ?? '').trim();
    if (!nama) {
        setFlash(c, { error: 'Nama kategori wajib diisi.' });
        return c.redirect('/staf/kategori');
    }
    const db = getDb();
    try {
        await db.sql`INSERT INTO categories (nama, aktif) VALUES (${nama}, TRUE)`;
        setFlash(c, { success: 'Kategori berhasil ditambahkan.' });
    } catch {
        setFlash(c, { error: 'Kategori ini sudah ada.' });
    }
    return c.redirect('/staf/kategori');
});

app.post('/staf/kategori/:id/toggle', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;
    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const id = Number(c.req.param('id'));
    const db = getDb();
    await db.sql`UPDATE categories SET aktif = NOT aktif, updated_at = NOW() WHERE id = ${id}`;
    setFlash(c, { success: 'Status kategori berhasil diperbarui.' });
    return c.redirect('/staf/kategori');
});

app.get('/staf/sla', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;
    const db = getDb();
    const settings = await db.sql<SlaSettingRow>`SELECT * FROM sla_settings ORDER BY batas_jam ASC`;
    return c.html(
        appLayout({
            title: 'Batas SLA',
            user,
            currentPath: c.req.path,
            unreadCount: c.get('unreadCount'),
            csrf: c.get('csrf'),
            flash: consumeFlash(c),
            body: renderStafSla(settings, c.get('csrf')),
        })
    );
});

app.post('/staf/sla', async (c) => {
    const user = await requireRole(c, 'staf');
    if (user instanceof Response) return user;
    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const db = getDb();
    for (const p of PRIORITIES) {
        const hours = Number(body[`batas_jam_${p}`] || 0);
        if (!Number.isInteger(hours) || hours < 1 || hours > 720) {
            setFlash(c, { error: 'Batas jam SLA harus bilangan bulat antara 1 dan 720.' });
            return c.redirect('/staf/sla');
        }
        await db.sql`
            INSERT INTO sla_settings (prioritas, batas_jam)
            VALUES (${p}, ${hours})
            ON CONFLICT (prioritas) DO UPDATE SET batas_jam = EXCLUDED.batas_jam, updated_at = NOW()
        `;
    }
    setFlash(c, { success: 'Batas SLA berhasil diperbarui.' });
    return c.redirect('/staf/sla');
});

// ==========================================
// TEKNISI ROUTES
// ==========================================

app.get('/teknisi/tugas', async (c) => {
    const user = await requireRole(c, 'teknisi');
    if (user instanceof Response) return user;

    const db = getDb();
    const slaMap = await getSlaMap();
    const active = await db.sql<ReportRow>`
        SELECT r.*, loc.gedung, loc.ruang, cat.nama AS category_nama
        FROM reports r
        JOIN locations loc ON loc.id = r.location_id
        JOIN categories cat ON cat.id = r.category_id
        WHERE r.teknisi_id = ${user.id} AND r.status IN ('Ditugaskan', 'Diproses')
    `;

    active.sort((a, b) => {
        const lateA = isReportLate(a, slaMap) ? 0 : 1;
        const lateB = isReportLate(b, slaMap) ? 0 : 1;
        if (lateA !== lateB) return lateA - lateB;
        const prioRank = (p: string | null) => (p === 'tinggi' ? 0 : p === 'sedang' ? 1 : 2);
        const pa = prioRank(a.prioritas);
        const pb = prioRank(b.prioritas);
        if (pa !== pb) return pa - pb;
        return new Date(a.ditugaskan_at || 0).getTime() - new Date(b.ditugaskan_at || 0).getTime();
    });

    const [doneRow] = await db.sql<{ count: string }>`
        SELECT COUNT(*)::text AS count FROM reports WHERE teknisi_id = ${user.id} AND status = 'Selesai'
    `;

    return c.html(
        appLayout({
            title: 'Tugas Saya',
            user,
            currentPath: c.req.path,
            unreadCount: c.get('unreadCount'),
            csrf: c.get('csrf'),
            flash: consumeFlash(c),
            body: renderTeknisiTasks(active, slaMap, {
                ditugaskan: active.filter((t) => t.status === 'Ditugaskan').length,
                diproses: active.filter((t) => t.status === 'Diproses').length,
                terlambat: active.filter((t) => isReportLate(t, slaMap)).length,
                selesai: Number(doneRow?.count ?? 0),
            }),
        })
    );
});

app.post('/teknisi/laporan/:id/proses', async (c) => {
    const user = await requireRole(c, 'teknisi');
    if (user instanceof Response) return user;
    const body = await c.req.parseBody();
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const reportId = Number(c.req.param('id'));
    try {
        await startProcessingTx(reportId, user.id);
        setFlash(c, { success: 'Status laporan diubah menjadi Diproses.' });
    } catch (err: any) {
        return c.text(err?.message || '403', 403);
    }
    return c.redirect(`/laporan/${reportId}`);
});

app.post('/teknisi/laporan/:id/selesai', async (c) => {
    const user = await requireRole(c, 'teknisi');
    if (user instanceof Response) return user;

    const body = await c.req.parseBody({ all: true });
    if (!verifyCsrf(c, String(body._csrf ?? ''), c.get('csrf'))) return c.text('CSRF token tidak valid.', 403);

    const reportId = Number(c.req.param('id'));
    const catatan = String(body.catatan ?? '').trim();
    const rawPhotos = body.photos;
    const photoFiles: File[] = Array.isArray(rawPhotos)
        ? rawPhotos.filter((f): f is File => f instanceof File && f.size > 0)
        : rawPhotos instanceof File && rawPhotos.size > 0
        ? [rawPhotos]
        : [];

    const errors: string[] = [];
    if (catatan.length < 5) errors.push('Catatan penyelesaian wajib diisi minimal 5 karakter.');
    if (photoFiles.length < 1) errors.push('Minimal 1 foto bukti penyelesaian wajib diunggah.');
    if (photoFiles.length > 2) errors.push('Maksimal 2 foto bukti.');

    const validatedPhotos: ValidatedPhoto[] = [];
    for (const file of photoFiles) {
        const check = await validatePhotoFile(file);
        if (!check.ok) errors.push(check.error);
        else validatedPhotos.push(check.data);
    }

    if (errors.length > 0) {
        setFlash(c, { errors });
        return c.redirect(`/laporan/${reportId}`);
    }

    try {
        await completeReportTx(reportId, user.id, catatan, validatedPhotos);
        setFlash(c, { success: 'Laporan telah diselesaikan dan foto bukti tersimpan.' });
    } catch (err: any) {
        setFlash(c, { error: err?.message || 'Gagal menyelesaikan laporan.' });
    }
    return c.redirect(`/laporan/${reportId}`);
});

export default async (req: Request, context: Context) => app.fetch(req, context);

export const config: Config = {
    path: '/*',
    preferStatic: true,
};
