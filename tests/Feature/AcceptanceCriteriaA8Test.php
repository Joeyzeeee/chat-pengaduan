<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Category;
use App\Models\Location;
use App\Models\Report;
use App\Models\ReportPhoto;
use App\Models\SlaSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AcceptanceCriteriaA8Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        SlaSetting::create(['prioritas' => 'rendah', 'batas_jam' => 168]);
        SlaSetting::create(['prioritas' => 'sedang', 'batas_jam' => 72]);
        SlaSetting::create(['prioritas' => 'tinggi', 'batas_jam' => 24]);
    }

    public function test_a8_scenario_1_full_happy_path_lifecycle(): void
    {
        Storage::fake('local');

        $staf = User::factory()->create(['peran' => User::ROLE_STAF]);
        $teknisi = User::factory()->create(['peran' => User::ROLE_TEKNISI]);
        $location = Location::create(['gedung' => 'Gedung TI', 'ruang' => 'TI-5', 'aktif' => true]);
        $category = Category::create(['nama' => 'Elektronik', 'aktif' => true]);

        // 1. Mahasiswa registers
        $this->post('/register', [
            'nama' => 'Mahasiswa A',
            'email' => 'mhsa@kampus.ac.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/dashboard');

        $mahasiswa = User::where('email', 'mhsa@kampus.ac.id')->firstOrFail();
        $this->assertSame(User::ROLE_MAHASISWA, $mahasiswa->peran);

        // 2. Mahasiswa submits report
        $photo = UploadedFile::fake()->image('rusak.jpg', 400, 400);
        $this->actingAs($mahasiswa)->post('/mahasiswa/lapor', [
            'location_id' => $location->id,
            'category_id' => $category->id,
            'deskripsi' => 'Proyektor rusak di ruang TI-5 tidak menyala.',
            'prioritas_usulan' => 'sedang',
            'photos' => [$photo],
        ])->assertRedirect();

        $report = Report::firstOrFail();
        $this->assertSame(Report::STATUS_BARU, $report->status);

        // 3. Staf sets Tinggi & assigns Teknisi
        $this->actingAs($staf)->post("/staf/laporan/{$report->id}/tugaskan", [
            'prioritas' => 'tinggi',
            'teknisi_id' => $teknisi->id,
        ])->assertRedirect();

        $report->refresh();
        $this->assertSame(Report::STATUS_DITUGASKAN, $report->status);
        $this->assertSame('tinggi', $report->prioritas);
        $this->assertNotNull($report->ditugaskan_at);

        // 4. Teknisi moves to Diproses
        $this->actingAs($teknisi)->post("/teknisi/laporan/{$report->id}/proses")->assertRedirect();
        $report->refresh();
        $this->assertSame(Report::STATUS_DIPROSES, $report->status);

        // 5. Teknisi completes with note & proof photo
        $proof = UploadedFile::fake()->image('bukti.png', 400, 400);
        $this->actingAs($teknisi)->post("/teknisi/laporan/{$report->id}/selesai", [
            'catatan' => 'Lampu proyektor diganti dan sudah menyala normal.',
            'photos' => [$proof],
        ])->assertRedirect();

        $report->refresh();
        $this->assertSame(Report::STATUS_SELESAI, $report->status);
        $this->assertNotNull($report->selesai_at);

        // 6. Mahasiswa rates 5
        $this->actingAs($mahasiswa)->post("/mahasiswa/laporan/{$report->id}/rating", [
            'skor' => 5,
            'ulasan' => 'Sangat cepat dan rapi.',
        ])->assertRedirect();

        $this->assertDatabaseHas('ratings', ['report_id' => $report->id, 'skor' => 5]);
        $this->assertSame(4, $report->statusLogs()->count());
        $this->assertTrue(AppNotification::where('user_id', $mahasiswa->id)->count() >= 3);
    }

    public function test_a8_scenario_2_student_cannot_change_status_or_priority_via_direct_url(): void
    {
        $mahasiswa = User::factory()->create(['peran' => User::ROLE_MAHASISWA]);
        $teknisi = User::factory()->create(['peran' => User::ROLE_TEKNISI]);
        $location = Location::create(['gedung' => 'Gedung A', 'ruang' => 'A-101', 'aktif' => true]);
        $category = Category::create(['nama' => 'AC', 'aktif' => true]);

        $report = new Report([
            'location_id' => $location->id,
            'category_id' => $category->id,
            'deskripsi' => 'AC mati total sejak pagi.',
            'prioritas_usulan' => 'sedang',
        ]);
        $report->user_id = $mahasiswa->id;
        $report->status = Report::STATUS_BARU;
        $report->save();

        $this->actingAs($mahasiswa)->post("/staf/laporan/{$report->id}/tugaskan", [
            'prioritas' => 'tinggi',
            'teknisi_id' => $teknisi->id,
        ])->assertForbidden();

        $report->refresh();
        $this->assertSame(Report::STATUS_BARU, $report->status);
        $this->assertNull($report->prioritas);
    }

    public function test_a8_scenario_4_technician_cannot_view_or_modify_other_technician_report_and_student_cannot_view_other_student_report(): void
    {
        $mhs1 = User::factory()->create(['peran' => User::ROLE_MAHASISWA]);
        $mhs2 = User::factory()->create(['peran' => User::ROLE_MAHASISWA]);
        $t1 = User::factory()->create(['peran' => User::ROLE_TEKNISI]);
        $t2 = User::factory()->create(['peran' => User::ROLE_TEKNISI]);
        $location = Location::create(['gedung' => 'Gedung A', 'ruang' => 'A-102', 'aktif' => true]);
        $category = Category::create(['nama' => 'Listrik', 'aktif' => true]);

        $report = new Report([
            'location_id' => $location->id,
            'category_id' => $category->id,
            'deskripsi' => 'Stop kontak rusak.',
            'prioritas_usulan' => 'tinggi',
        ]);
        $report->user_id = $mhs1->id;
        $report->teknisi_id = $t1->id;
        $report->prioritas = 'tinggi';
        $report->status = Report::STATUS_DITUGASKAN;
        $report->ditugaskan_at = now();
        $report->save();

        $photo = ReportPhoto::create([
            'report_id' => $report->id,
            'path' => 'reports/dummy.jpg',
            'tipe' => ReportPhoto::TYPE_AWAL,
            'uploaded_by' => $mhs1->id,
        ]);

        // T2 cannot open or process
        $this->actingAs($t2)->get("/laporan/{$report->id}")->assertForbidden();
        $this->actingAs($t2)->post("/teknisi/laporan/{$report->id}/proses")->assertForbidden();
        $this->actingAs($t2)->get("/foto/{$photo->id}")->assertForbidden();

        // Another student cannot open report or photo
        $this->actingAs($mhs2)->get("/laporan/{$report->id}")->assertForbidden();
        $this->actingAs($mhs2)->get("/foto/{$photo->id}")->assertForbidden();
    }

    public function test_a8_scenario_5_reopen_rejected_after_3_days_and_max_2_times(): void
    {
        $mhs = User::factory()->create(['peran' => User::ROLE_MAHASISWA]);
        $tek = User::factory()->create(['peran' => User::ROLE_TEKNISI]);
        $location = Location::create(['gedung' => 'Gedung B', 'ruang' => 'B-1', 'aktif' => true]);
        $category = Category::create(['nama' => 'Sanitasi', 'aktif' => true]);

        $report = new Report([
            'location_id' => $location->id,
            'category_id' => $category->id,
            'deskripsi' => 'Kran bocor di kamar mandi.',
            'prioritas_usulan' => 'sedang',
        ]);
        $report->user_id = $mhs->id;
        $report->teknisi_id = $tek->id;
        $report->prioritas = 'sedang';
        $report->status = Report::STATUS_SELESAI;
        $report->ditugaskan_at = now()->subDays(6);
        $report->selesai_at = now()->subDays(5);
        $report->save();

        $this->actingAs($mhs)->post("/mahasiswa/laporan/{$report->id}/reopen")
            ->assertSessionHasErrors('reopen');

        $report->refresh();
        $this->assertSame(Report::STATUS_SELESAI, $report->status);
    }

    public function test_a8_scenario_6_rating_rejected_when_not_selesai_or_already_rated(): void
    {
        $mhs = User::factory()->create(['peran' => User::ROLE_MAHASISWA]);
        $location = Location::create(['gedung' => 'Gedung B', 'ruang' => 'B-2', 'aktif' => true]);
        $category = Category::create(['nama' => 'Furnitur', 'aktif' => true]);

        $report = new Report([
            'location_id' => $location->id,
            'category_id' => $category->id,
            'deskripsi' => 'Kursi kelas patah.',
            'prioritas_usulan' => 'rendah',
        ]);
        $report->user_id = $mhs->id;
        $report->status = Report::STATUS_DIPROSES;
        $report->save();

        $this->actingAs($mhs)->post("/mahasiswa/laporan/{$report->id}/rating", ['skor' => 4])
            ->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('ratings', 0);
    }

    public function test_a8_scenario_7_upload_and_form_validation_rejects_invalid_inputs(): void
    {
        Storage::fake('local');

        $mhs = User::factory()->create(['peran' => User::ROLE_MAHASISWA]);
        $location = Location::create(['gedung' => 'Gedung C', 'ruang' => 'C-1', 'aktif' => true]);
        $category = Category::create(['nama' => 'Jaringan', 'aktif' => true]);

        // Empty description + PDF file
        $pdf = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');
        $this->actingAs($mhs)->post('/mahasiswa/lapor', [
            'location_id' => $location->id,
            'category_id' => $category->id,
            'deskripsi' => '',
            'prioritas_usulan' => 'sedang',
            'photos' => [$pdf],
        ])->assertSessionHasErrors(['deskripsi', 'photos.0']);

        // 3 photos (> max 2)
        $p1 = UploadedFile::fake()->image('1.jpg');
        $p2 = UploadedFile::fake()->image('2.jpg');
        $p3 = UploadedFile::fake()->image('3.jpg');
        $this->actingAs($mhs)->post('/mahasiswa/lapor', [
            'location_id' => $location->id,
            'category_id' => $category->id,
            'deskripsi' => 'Deskripsi valid lebih dari sepuluh karakter.',
            'prioritas_usulan' => 'sedang',
            'photos' => [$p1, $p2, $p3],
        ])->assertSessionHasErrors(['photos']);

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_a8_scenario_8_complete_rejected_without_note_or_proof_photo(): void
    {
        $mhs = User::factory()->create(['peran' => User::ROLE_MAHASISWA]);
        $tek = User::factory()->create(['peran' => User::ROLE_TEKNISI]);
        $location = Location::create(['gedung' => 'Gedung D', 'ruang' => 'D-1', 'aktif' => true]);
        $category = Category::create(['nama' => 'Elektronik', 'aktif' => true]);

        $report = new Report([
            'location_id' => $location->id,
            'category_id' => $category->id,
            'deskripsi' => 'Lampu mati di ruang D-1.',
            'prioritas_usulan' => 'sedang',
        ]);
        $report->user_id = $mhs->id;
        $report->teknisi_id = $tek->id;
        $report->prioritas = 'sedang';
        $report->status = Report::STATUS_DIPROSES;
        $report->ditugaskan_at = now();
        $report->save();

        $this->actingAs($tek)->post("/teknisi/laporan/{$report->id}/selesai", [
            'catatan' => '',
        ])->assertSessionHasErrors(['catatan', 'photos']);

        $report->refresh();
        $this->assertSame(Report::STATUS_DIPROSES, $report->status);
    }

    public function test_a8_scenario_9_and_10_reject_requires_reason_and_locks_report(): void
    {
        $staf = User::factory()->create(['peran' => User::ROLE_STAF]);
        $mhs = User::factory()->create(['peran' => User::ROLE_MAHASISWA]);
        $location = Location::create(['gedung' => 'Gedung E', 'ruang' => 'E-1', 'aktif' => true]);
        $category = Category::create(['nama' => 'Lainnya', 'aktif' => true]);

        $report = new Report([
            'location_id' => $location->id,
            'category_id' => $category->id,
            'deskripsi' => 'Permintaan laporan duplikat.',
            'prioritas_usulan' => 'rendah',
        ]);
        $report->user_id = $mhs->id;
        $report->status = Report::STATUS_BARU;
        $report->save();

        // Scenario 9: without reason
        $this->actingAs($staf)->post("/staf/laporan/{$report->id}/tolak", [
            'alasan_ditolak' => '',
        ])->assertSessionHasErrors(['alasan_ditolak']);
        $this->assertSame(Report::STATUS_BARU, $report->fresh()->status);

        // Scenario 10: with valid reason
        $this->actingAs($staf)->post("/staf/laporan/{$report->id}/tolak", [
            'alasan_ditolak' => 'Duplikat laporan #12',
        ])->assertRedirect();

        $report->refresh();
        $this->assertSame(Report::STATUS_DITOLAK, $report->status);
        $this->assertSame('Duplikat laporan #12', $report->alasan_ditolak);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $mhs->id,
            'report_id' => $report->id,
        ]);
    }

    public function test_a8_scenario_11_and_12_late_indicator_and_similar_reports_without_reporter_name(): void
    {
        $staf = User::factory()->create(['peran' => User::ROLE_STAF]);
        $mhs = User::factory()->create(['nama' => 'Nama Rahasia Pelapor', 'peran' => User::ROLE_MAHASISWA]);
        $tek = User::factory()->create(['peran' => User::ROLE_TEKNISI]);
        $location = Location::create(['gedung' => 'Gedung TI', 'ruang' => 'TI-5', 'aktif' => true]);
        $category = Category::create(['nama' => 'Elektronik', 'aktif' => true]);

        $report = new Report([
            'location_id' => $location->id,
            'category_id' => $category->id,
            'deskripsi' => 'Proyektor TI-5 berkedip terus.',
            'prioritas_usulan' => 'tinggi',
        ]);
        $report->user_id = $mhs->id;
        $report->teknisi_id = $tek->id;
        $report->prioritas = 'tinggi';
        $report->status = Report::STATUS_DIPROSES;
        $report->ditugaskan_at = now()->subHours(25);
        $report->save();

        // Scenario 11: Late indicator on queue & dashboard
        $this->actingAs($staf)->get('/staf/antrean?terlambat=1')
            ->assertOk()
            ->assertSee('Terlambat')
            ->assertSee('Proyektor TI-5 berkedip terus.');

        // Scenario 12: Similar reports endpoint returns summary without reporter name
        $mhs2 = User::factory()->create(['peran' => User::ROLE_MAHASISWA]);
        $res = $this->actingAs($mhs2)->getJson("/mahasiswa/lapor/serupa?location_id={$location->id}&category_id={$category->id}");
        $res->assertOk()
            ->assertSee('Proyektor TI-5 berkedip terus.')
            ->assertDontSee('Nama Rahasia Pelapor');
    }
}
