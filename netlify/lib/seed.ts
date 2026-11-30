import bcrypt from 'bcryptjs';
import { getDb } from './db';

let seedPromise: Promise<void> | null = null;

export async function ensureSeeded(): Promise<void> {
    if (!seedPromise) {
        seedPromise = runSeed().catch((err) => {
            seedPromise = null;
            throw err;
        });
    }
    return seedPromise;
}

async function runSeed(): Promise<void> {
    const db = getDb();

    // 1. SLA defaults (A5: 168, 72, 24)
    const slaDefaults: Array<[string, number]> = [
        ['rendah', 168],
        ['sedang', 72],
        ['tinggi', 24],
    ];
    for (const [prioritas, batasJam] of slaDefaults) {
        await db.sql`
            INSERT INTO sla_settings (prioritas, batas_jam)
            VALUES (${prioritas}, ${batasJam})
            ON CONFLICT (prioritas) DO NOTHING
        `;
    }

    const existingUsers = await db.sql<{ count: string }>`SELECT COUNT(*)::text AS count FROM users`;
    if (Number(existingUsers[0]?.count ?? 0) > 0) {
        return;
    }

    const passwordHash = bcrypt.hashSync('password', 10);

    // 2. Demo Users: 1 staf, 2 teknisi, 3 mahasiswa
    const [staf] = await db.sql<{ id: number }>`
        INSERT INTO users (nama, email, password, peran, aktif, must_change_password)
        VALUES ('Budi Santoso', 'staf@kampus.ac.id', ${passwordHash}, 'staf', TRUE, FALSE)
        RETURNING id
    `;
    const [tek1] = await db.sql<{ id: number }>`
        INSERT INTO users (nama, email, password, peran, aktif, must_change_password)
        VALUES ('Andi Wijaya', 'teknisi1@kampus.ac.id', ${passwordHash}, 'teknisi', TRUE, FALSE)
        RETURNING id
    `;
    const [tek2] = await db.sql<{ id: number }>`
        INSERT INTO users (nama, email, password, peran, aktif, must_change_password)
        VALUES ('Dedi Pratama', 'teknisi2@kampus.ac.id', ${passwordHash}, 'teknisi', TRUE, FALSE)
        RETURNING id
    `;
    const [mhs1] = await db.sql<{ id: number }>`
        INSERT INTO users (nama, email, password, peran, aktif, must_change_password)
        VALUES ('Siti Aminah', 'mahasiswa1@kampus.ac.id', ${passwordHash}, 'mahasiswa', TRUE, FALSE)
        RETURNING id
    `;
    const [mhs2] = await db.sql<{ id: number }>`
        INSERT INTO users (nama, email, password, peran, aktif, must_change_password)
        VALUES ('Rizky Maulana', 'mahasiswa2@kampus.ac.id', ${passwordHash}, 'mahasiswa', TRUE, FALSE)
        RETURNING id
    `;
    const [mhs3] = await db.sql<{ id: number }>`
        INSERT INTO users (nama, email, password, peran, aktif, must_change_password)
        VALUES ('Nadia Putri', 'mahasiswa3@kampus.ac.id', ${passwordHash}, 'mahasiswa', TRUE, FALSE)
        RETURNING id
    `;

    const students = [mhs1.id, mhs2.id, mhs3.id];
    const technicians = [
        { id: tek1.id, nama: 'Andi Wijaya' },
        { id: tek2.id, nama: 'Dedi Pratama' },
    ];

    // 3. 8 Locations
    const locData: Array<[string, string]> = [
        ['Gedung A', 'A-101'],
        ['Gedung A', 'A-203'],
        ['Gedung TI', 'TI-5'],
        ['Gedung TI', 'Lab Jaringan'],
        ['Gedung B', 'B-301'],
        ['Perpustakaan', 'Ruang Baca Lt. 2'],
        ['Rektorat', 'Aula Utama'],
        ['Gedung Lab', 'Lab Kimia Dasar'],
    ];
    const locationIds: number[] = [];
    for (const [gedung, ruang] of locData) {
        const [row] = await db.sql<{ id: number }>`
            INSERT INTO locations (gedung, ruang, aktif)
            VALUES (${gedung}, ${ruang}, TRUE)
            RETURNING id
        `;
        locationIds.push(row.id);
    }

    // 4. 5 Categories
    const catNames = [
        'Elektronik',
        'Pendingin Ruangan (AC)',
        'Sanitasi & Air',
        'Furnitur & Bangunan',
        'Jaringan & Listrik',
    ];
    const categoryIds: number[] = [];
    for (const nama of catNames) {
        const [row] = await db.sql<{ id: number }>`
            INSERT INTO categories (nama, aktif)
            VALUES (${nama}, TRUE)
            RETURNING id
        `;
        categoryIds.push(row.id);
    }

    // 5. 15 Reports with varied statuses
    const samples: Array<{
        status: string;
        usul: string;
        prio: string | null;
        tek: number | null;
        hoursAgo: number;
        desc: string;
        rating?: number;
        reject?: string;
    }> = [
        { status: 'Baru', usul: 'sedang', prio: null, tek: null, hoursAgo: 2, desc: 'Proyektor di ruang TI-5 tidak menyala sama sekali saat dihubungkan ke laptop.' },
        { status: 'Baru', usul: 'tinggi', prio: null, tek: null, hoursAgo: 4, desc: 'Kran wastafel di toilet lantai 2 bocor deras dan lantai menjadi licin.' },
        { status: 'Baru', usul: 'rendah', prio: null, tek: null, hoursAgo: 6, desc: 'Dua kursi kuliah di baris belakang patah bagian sandarannya.' },
        { status: 'Ditugaskan', usul: 'sedang', prio: 'sedang', tek: 0, hoursAgo: 10, desc: 'AC ruang A-101 hanya mengeluarkan angin hangat sejak pagi tadi.' },
        { status: 'Ditugaskan', usul: 'tinggi', prio: 'tinggi', tek: 1, hoursAgo: 30, desc: 'Stop kontak di meja dosen mengeluarkan percikan kecil saat dipakai.' },
        { status: 'Ditugaskan', usul: 'rendah', prio: 'rendah', tek: 0, hoursAgo: 15, desc: 'Pintu ruang kelas berbunyi keras dan sulit dikunci dari dalam.' },
        { status: 'Diproses', usul: 'tinggi', prio: 'tinggi', tek: 0, hoursAgo: 28, desc: 'Switch jaringan di Lab Jaringan mati sehingga seluruh PC tidak tersambung internet.' },
        { status: 'Diproses', usul: 'sedang', prio: 'sedang', tek: 1, hoursAgo: 20, desc: 'Lampu LED di tengah ruang baca perpustakaan berkedip terus-menerus.' },
        { status: 'Diproses', usul: 'sedang', prio: 'sedang', tek: 0, hoursAgo: 12, desc: 'Sound system aula utama berdengung keras saat mikrofon dinyalakan.' },
        { status: 'Selesai', usul: 'sedang', prio: 'sedang', tek: 0, hoursAgo: 96, desc: 'Kabel HDMI proyektor putus di bagian konektor dan tidak menampilkan gambar.', rating: 5 },
        { status: 'Selesai', usul: 'tinggi', prio: 'tinggi', tek: 1, hoursAgo: 120, desc: 'AC bocor menetes ke meja mahasiswa di sisi kanan ruangan.', rating: 4 },
        { status: 'Selesai', usul: 'rendah', prio: 'rendah', tek: 0, hoursAgo: 48, desc: 'Engsel jendela ruang B-301 lepas sehingga tidak bisa ditutup rapat.', rating: 5 },
        { status: 'Selesai', usul: 'sedang', prio: 'sedang', tek: 1, hoursAgo: 36, desc: 'Exhaust fan di Lab Kimia Dasar tidak berputar saat saklar dinyalakan.' },
        { status: 'Ditolak', usul: 'rendah', prio: null, tek: null, hoursAgo: 40, desc: 'Mohon tambah dispenser air minum di depan ruang A-203.', reject: 'Permintaan pengadaan fasilitas baru di luar cakupan perbaikan kerusakan.' },
        { status: 'Ditolak', usul: 'sedang', prio: null, tek: null, hoursAgo: 18, desc: 'AC di ruang TI-5 dingin sekali, tolong dikecilkan.', reject: 'Duplikat laporan sebelumnya dan pengaturan suhu dapat menggunakan remote di ruang dosen.' },
    ];

    const nowMs = Date.now();
    for (let i = 0; i < samples.length; i++) {
        const item = samples[i];
        const studentId = students[i % students.length];
        const locationId = locationIds[i % locationIds.length];
        const categoryId = categoryIds[i % categoryIds.length];
        const createdAt = new Date(nowMs - item.hoursAgo * 3600_000);
        const tech = item.tek !== null ? technicians[item.tek] : null;

        const assignedAt = ['Ditugaskan', 'Diproses', 'Selesai'].includes(item.status)
            ? new Date(createdAt.getTime() + 3600_000)
            : null;
        const completedAt = item.status === 'Selesai' ? new Date(createdAt.getTime() + 10 * 3600_000) : null;

        const [rep] = await db.sql<{ id: number }>`
            INSERT INTO reports (
                user_id, location_id, category_id, deskripsi, prioritas_usulan, prioritas,
                status, teknisi_id, alasan_ditolak, reopen_count, ditugaskan_at, selesai_at, created_at, updated_at
            )
            VALUES (
                ${studentId}, ${locationId}, ${categoryId}, ${item.desc}, ${item.usul}, ${item.prio},
                ${item.status}, ${tech?.id ?? null}, ${item.reject ?? null}, 0, ${assignedAt}, ${completedAt}, ${createdAt}, ${completedAt ?? assignedAt ?? createdAt}
            )
            RETURNING id
        `;

        await db.sql`
            INSERT INTO status_logs (report_id, dari_status, ke_status, catatan, aktor_id, created_at, updated_at)
            VALUES (${rep.id}, NULL, 'Baru', 'Laporan dibuat oleh pelapor.', ${studentId}, ${createdAt}, ${createdAt})
        `;

        if (assignedAt && tech) {
            await db.sql`
                INSERT INTO status_logs (report_id, dari_status, ke_status, catatan, aktor_id, created_at, updated_at)
                VALUES (${rep.id}, 'Baru', 'Ditugaskan', ${`Ditugaskan kepada ${tech.nama} dengan prioritas ${item.prio}.`}, ${staf.id}, ${assignedAt}, ${assignedAt})
            `;
        }

        if ((item.status === 'Diproses' || item.status === 'Selesai') && assignedAt && tech) {
            const procAt = new Date(assignedAt.getTime() + 2 * 3600_000);
            await db.sql`
                INSERT INTO status_logs (report_id, dari_status, ke_status, catatan, aktor_id, created_at, updated_at)
                VALUES (${rep.id}, 'Ditugaskan', 'Diproses', 'Teknisi mulai melakukan pemeriksaan di lokasi.', ${tech.id}, ${procAt}, ${procAt})
            `;
        }

        if (item.status === 'Selesai' && completedAt && tech) {
            await db.sql`
                INSERT INTO status_logs (report_id, dari_status, ke_status, catatan, aktor_id, created_at, updated_at)
                VALUES (${rep.id}, 'Diproses', 'Selesai', 'Perbaikan selesai dilakukan dan telah diuji coba berfungsi normal.', ${tech.id}, ${completedAt}, ${completedAt})
            `;
            if (item.rating) {
                await db.sql`
                    INSERT INTO ratings (report_id, skor, ulasan, created_at, updated_at)
                    VALUES (${rep.id}, ${item.rating}, 'Penanganan cepat dan fasilitas kembali berfungsi dengan baik.', ${completedAt}, ${completedAt})
                `;
            }
        }

        if (item.status === 'Ditolak') {
            const rejAt = new Date(createdAt.getTime() + 3600_000);
            await db.sql`
                INSERT INTO status_logs (report_id, dari_status, ke_status, catatan, aktor_id, created_at, updated_at)
                VALUES (${rep.id}, 'Baru', 'Ditolak', ${item.reject ?? ''}, ${staf.id}, ${rejAt}, ${rejAt})
            `;
        }
    }
}
