<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_page_renders_live_stats(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Kampus Lebih Nyaman');
        $response->assertSee('Total Laporan Masuk');
        $response->assertSee('15');
    }

    public function test_staf_dashboard_displays_kpis_and_chart_datasets(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staf = User::where('peran', User::ROLE_STAF)->firstOrFail();

        $response = $this->actingAs($staf)->get('/staf/dashboard');

        $response->assertOk();
        $response->assertSee('Dashboard Sarpras Kampus');
        $response->assertSee('Terlambat SLA');
        $response->assertSee('Laporan per Kategori');
        $response->assertSee('Laporan per Gedung');
        $response->assertSee('Tren Mingguan');
    }

    public function test_mahasiswa_home_displays_status_summary_and_recent_reports(): void
    {
        $this->seed(DatabaseSeeder::class);
        $mahasiswa = User::where('peran', User::ROLE_MAHASISWA)->firstOrFail();

        $response = $this->actingAs($mahasiswa)->get('/mahasiswa/beranda');

        $response->assertOk();
        $response->assertSee('Buat Laporan');
        $response->assertSee('3 Laporan Terbaru Anda');
    }

    public function test_teknisi_tasks_displays_assigned_tasks(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teknisi = User::where('peran', User::ROLE_TEKNISI)->firstOrFail();

        $response = $this->actingAs($teknisi)->get('/teknisi/tugas');

        $response->assertOk();
        $response->assertSee('Tugas Saya');
        $response->assertSee('Ditugaskan');
    }
}
