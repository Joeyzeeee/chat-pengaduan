<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Location;
use App\Models\Rating;
use App\Models\Report;
use App\Models\SlaSetting;
use App\Models\StatusLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. SLA Settings (A5: rendah 168, sedang 72, tinggi 24)
        $slaDefaults = [
            Report::PRIORITY_RENDAH => 168,
            Report::PRIORITY_SEDANG => 72,
            Report::PRIORITY_TINGGI => 24,
        ];

        foreach ($slaDefaults as $priority => $hours) {
            SlaSetting::updateOrCreate(
                ['prioritas' => $priority],
                ['batas_jam' => $hours]
            );
        }

        // 2. Demo Users: 1 staf, 2 teknisi, 3 mahasiswa
        $staf = $this->createUser('Budi Santoso', 'staf@kampus.ac.id', User::ROLE_STAF);

        $teknisi1 = $this->createUser('Andi Wijaya', 'teknisi1@kampus.ac.id', User::ROLE_TEKNISI);
        $teknisi2 = $this->createUser('Dedi Pratama', 'teknisi2@kampus.ac.id', User::ROLE_TEKNISI);

        $mhs1 = $this->createUser('Siti Aminah', 'mahasiswa1@kampus.ac.id', User::ROLE_MAHASISWA);
        $mhs2 = $this->createUser('Rizky Maulana', 'mahasiswa2@kampus.ac.id', User::ROLE_MAHASISWA);
        $mhs3 = $this->createUser('Nadia Putri', 'mahasiswa3@kampus.ac.id', User::ROLE_MAHASISWA);

        $students = [$mhs1, $mhs2, $mhs3];
        $technicians = [$teknisi1, $teknisi2];

        // 3. 8 Locations (gedung/ruang)
        $locationData = [
            ['gedung' => 'Gedung A', 'ruang' => 'A-101'],
            ['gedung' => 'Gedung A', 'ruang' => 'A-203'],
            ['gedung' => 'Gedung TI', 'ruang' => 'TI-5'],
            ['gedung' => 'Gedung TI', 'ruang' => 'Lab Jaringan'],
            ['gedung' => 'Gedung B', 'ruang' => 'B-301'],
            ['gedung' => 'Perpustakaan', 'ruang' => 'Ruang Baca Lt. 2'],
            ['gedung' => 'Rektorat', 'ruang' => 'Aula Utama'],
            ['gedung' => 'Gedung Lab', 'ruang' => 'Lab Kimia Dasar'],
        ];

        $locations = [];
        foreach ($locationData as $loc) {
            $locations[] = Location::firstOrCreate($loc, ['aktif' => true]);
        }

        // 4. 5 Categories
        $categoryNames = [
            'Elektronik',
            'Pendingin Ruangan (AC)',
            'Sanitasi & Air',
            'Furnitur & Bangunan',
            'Jaringan & Listrik',
        ];

        $categories = [];
        foreach ($categoryNames as $name) {
            $categories[] = Category::firstOrCreate(['nama' => $name], ['aktif' => true]);
        }

        // 5. 15 Reports with varied statuses
        if (Report::count() > 0) {
            return;
        }

        $samples = [
            ['status' => Report::STATUS_BARU, 'usul' => 'sedang', 'prio' => null, 'tek' => null, 'hours_ago' => 2, 'desc' => 'Proyektor di ruang TI-5 tidak menyala sama sekali saat dihubungkan ke laptop.'],
            ['status' => Report::STATUS_BARU, 'usul' => 'tinggi', 'prio' => null, 'tek' => null, 'hours_ago' => 4, 'desc' => 'Kran wastafel di toilet lantai 2 bocor deras dan lantai menjadi licin.'],
            ['status' => Report::STATUS_BARU, 'usul' => 'rendah', 'prio' => null, 'tek' => null, 'hours_ago' => 6, 'desc' => 'Dua kursi kuliah di baris belakang patah bagian sandarannya.'],
            ['status' => Report::STATUS_DITUGASKAN, 'usul' => 'sedang', 'prio' => 'sedang', 'tek' => 0, 'hours_ago' => 10, 'desc' => 'AC ruang A-101 hanya mengeluarkan angin hangat sejak pagi tadi.'],
            ['status' => Report::STATUS_DITUGASKAN, 'usul' => 'tinggi', 'prio' => 'tinggi', 'tek' => 1, 'hours_ago' => 30, 'desc' => 'Stop kontak di meja dosen mengeluarkan percikan kecil saat dipakai.'],
            ['status' => Report::STATUS_DITUGASKAN, 'usul' => 'rendah', 'prio' => 'rendah', 'tek' => 0, 'hours_ago' => 15, 'desc' => 'Pintu ruang kelas berbunyi keras dan sulit dikunci dari dalam.'],
            ['status' => Report::STATUS_DIPROSES, 'usul' => 'tinggi', 'prio' => 'tinggi', 'tek' => 0, 'hours_ago' => 28, 'desc' => 'Switch jaringan di Lab Jaringan mati sehingga seluruh PC tidak tersambung internet.'],
            ['status' => Report::STATUS_DIPROSES, 'usul' => 'sedang', 'prio' => 'sedang', 'tek' => 1, 'hours_ago' => 20, 'desc' => 'Lampu LED di tengah ruang baca perpustakaan berkedip terus-menerus.'],
            ['status' => Report::STATUS_DIPROSES, 'usul' => 'sedang', 'prio' => 'sedang', 'tek' => 0, 'hours_ago' => 12, 'desc' => 'Sound system aula utama berdengung keras saat mikrofon dinyalakan.'],
            ['status' => Report::STATUS_SELESAI, 'usul' => 'sedang', 'prio' => 'sedang', 'tek' => 0, 'hours_ago' => 96, 'desc' => 'Kabel HDMI proyektor putus di bagian konektor dan tidak menampilkan gambar.', 'rating' => 5],
            ['status' => Report::STATUS_SELESAI, 'usul' => 'tinggi', 'prio' => 'tinggi', 'tek' => 1, 'hours_ago' => 120, 'desc' => 'AC bocor menetes ke meja mahasiswa di sisi kanan ruangan.', 'rating' => 4],
            ['status' => Report::STATUS_SELESAI, 'usul' => 'rendah', 'prio' => 'rendah', 'tek' => 0, 'hours_ago' => 48, 'desc' => 'Engsel jendela ruang B-301 lepas sehingga tidak bisa ditutup rapat.', 'rating' => 5],
            ['status' => Report::STATUS_SELESAI, 'usul' => 'sedang', 'prio' => 'sedang', 'tek' => 1, 'hours_ago' => 36, 'desc' => 'Exhaust fan di Lab Kimia Dasar tidak berputar saat saklar dinyalakan.', 'rating' => null],
            ['status' => Report::STATUS_DITOLAK, 'usul' => 'rendah', 'prio' => null, 'tek' => null, 'hours_ago' => 40, 'desc' => 'Mohon tambah dispenser air minum di depan ruang A-203.', 'reject' => 'Permintaan pengadaan fasilitas baru di luar cakupan perbaikan kerusakan.'],
            ['status' => Report::STATUS_DITOLAK, 'usul' => 'sedang', 'prio' => null, 'tek' => null, 'hours_ago' => 18, 'desc' => 'AC di ruang TI-5 dingin sekali, tolong dikecilkan.', 'reject' => 'Duplikat laporan sebelumnya dan pengaturan suhu dapat menggunakan remote di ruang dosen.'],
        ];

        foreach ($samples as $index => $item) {
            $student = $students[$index % count($students)];
            $location = $locations[$index % count($locations)];
            $category = $categories[$index % count($categories)];
            $createdAt = now()->subHours($item['hours_ago']);
            $technician = $item['tek'] !== null ? $technicians[$item['tek']] : null;

            $assignedAt = in_array($item['status'], [Report::STATUS_DITUGASKAN, Report::STATUS_DIPROSES, Report::STATUS_SELESAI], true)
                ? $createdAt->copy()->addHour()
                : null;

            $completedAt = $item['status'] === Report::STATUS_SELESAI
                ? $createdAt->copy()->addHours(10)
                : null;

            $report = new Report([
                'location_id' => $location->id,
                'category_id' => $category->id,
                'deskripsi' => $item['desc'],
                'prioritas_usulan' => $item['usul'],
            ]);
            $report->user_id = $student->id;
            $report->prioritas = $item['prio'];
            $report->status = $item['status'];
            $report->teknisi_id = $technician?->id;
            $report->alasan_ditolak = $item['reject'] ?? null;
            $report->reopen_count = 0;
            $report->ditugaskan_at = $assignedAt;
            $report->selesai_at = $completedAt;
            $report->created_at = $createdAt;
            $report->updated_at = $completedAt ?? $assignedAt ?? $createdAt;
            $report->save();

            StatusLog::create([
                'report_id' => $report->id,
                'dari_status' => null,
                'ke_status' => Report::STATUS_BARU,
                'catatan' => 'Laporan dibuat oleh pelapor.',
                'aktor_id' => $student->id,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            if ($assignedAt && $technician) {
                StatusLog::create([
                    'report_id' => $report->id,
                    'dari_status' => Report::STATUS_BARU,
                    'ke_status' => Report::STATUS_DITUGASKAN,
                    'catatan' => "Ditugaskan kepada {$technician->nama} dengan prioritas {$item['prio']}.",
                    'aktor_id' => $staf->id,
                    'created_at' => $assignedAt,
                    'updated_at' => $assignedAt,
                ]);
            }

            if (in_array($item['status'], [Report::STATUS_DIPROSES, Report::STATUS_SELESAI], true) && $technician) {
                $processedAt = $assignedAt->copy()->addHours(2);
                StatusLog::create([
                    'report_id' => $report->id,
                    'dari_status' => Report::STATUS_DITUGASKAN,
                    'ke_status' => Report::STATUS_DIPROSES,
                    'catatan' => 'Teknisi mulai melakukan pemeriksaan di lokasi.',
                    'aktor_id' => $technician->id,
                    'created_at' => $processedAt,
                    'updated_at' => $processedAt,
                ]);
            }

            if ($item['status'] === Report::STATUS_SELESAI && $completedAt && $technician) {
                StatusLog::create([
                    'report_id' => $report->id,
                    'dari_status' => Report::STATUS_DIPROSES,
                    'ke_status' => Report::STATUS_SELESAI,
                    'catatan' => 'Perbaikan selesai dilakukan dan telah diuji coba berfungsi normal.',
                    'aktor_id' => $technician->id,
                    'created_at' => $completedAt,
                    'updated_at' => $completedAt,
                ]);

                if (! empty($item['rating'])) {
                    Rating::create([
                        'report_id' => $report->id,
                        'skor' => $item['rating'],
                        'ulasan' => 'Penanganan cepat dan fasilitas kembali berfungsi dengan baik.',
                    ]);
                }
            }

            if ($item['status'] === Report::STATUS_DITOLAK) {
                StatusLog::create([
                    'report_id' => $report->id,
                    'dari_status' => Report::STATUS_BARU,
                    'ke_status' => Report::STATUS_DITOLAK,
                    'catatan' => $item['reject'],
                    'aktor_id' => $staf->id,
                    'created_at' => $createdAt->copy()->addHour(),
                    'updated_at' => $createdAt->copy()->addHour(),
                ]);
            }
        }

        // Sample comment & notification
        $firstAssigned = Report::where('status', Report::STATUS_DIPROSES)->first();
        if ($firstAssigned) {
            Comment::create([
                'report_id' => $firstAssigned->id,
                'user_id' => $teknisi1->id,
                'isi' => 'Sedang kami cek komponen utamanya di lokasi.',
            ]);

            AppNotification::create([
                'user_id' => $firstAssigned->user_id,
                'report_id' => $firstAssigned->id,
                'pesan' => "Laporan #{$firstAssigned->id} sedang diproses oleh teknisi.",
            ]);
        }
    }

    private function createUser(string $nama, string $email, string $peran): User
    {
        $existing = User::where('email', $email)->first();
        if ($existing) {
            return $existing;
        }

        $user = new User([
            'nama' => $nama,
            'email' => $email,
            'password' => Hash::make('password'),
        ]);
        $user->peran = $peran;
        $user->aktif = true;
        $user->must_change_password = false;
        $user->save();

        return $user;
    }
}
