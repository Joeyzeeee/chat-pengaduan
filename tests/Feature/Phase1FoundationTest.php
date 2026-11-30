<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Location;
use App\Models\Report;
use App\Models\SlaSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase1FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_middleware_blocks_unauthorized_roles(): void
    {
        $mahasiswa = User::factory()->create(['peran' => User::ROLE_MAHASISWA]);
        $teknisi = User::factory()->create(['peran' => User::ROLE_TEKNISI]);
        $staf = User::factory()->create(['peran' => User::ROLE_STAF]);

        $this->actingAs($mahasiswa)->get('/staf/dashboard')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/teknisi/tugas')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/mahasiswa/beranda')->assertOk();

        $this->actingAs($teknisi)->get('/staf/dashboard')->assertForbidden();
        $this->actingAs($teknisi)->get('/mahasiswa/beranda')->assertForbidden();
        $this->actingAs($teknisi)->get('/teknisi/tugas')->assertOk();

        $this->actingAs($staf)->get('/mahasiswa/beranda')->assertForbidden();
        $this->actingAs($staf)->get('/teknisi/tugas')->assertForbidden();
        $this->actingAs($staf)->get('/staf/dashboard')->assertOk();
    }

    public function test_demo_seeder_populates_expected_counts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::where('peran', User::ROLE_STAF)->count());
        $this->assertSame(2, User::where('peran', User::ROLE_TEKNISI)->count());
        $this->assertSame(3, User::where('peran', User::ROLE_MAHASISWA)->count());
        $this->assertSame(8, Location::count());
        $this->assertSame(5, Category::count());
        $this->assertSame(3, SlaSetting::count());
        $this->assertSame(15, Report::count());
    }
}
