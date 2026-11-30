<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Location;
use App\Models\Report;
use App\Models\SlaSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StafMasterController extends Controller
{
    public function users(Request $request): View
    {
        $query = User::query();

        if ($request->filled('peran') && in_array($request->string('peran')->toString(), User::ROLES, true)) {
            $query->where('peran', $request->string('peran')->toString());
        }

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(fn ($sub) => $sub->where('nama', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"));
        }

        $users = $query->orderBy('peran')->orderBy('nama')->paginate(15)->withQueryString();

        return view('staf.users.index', ['users' => $users]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'peran' => ['required', Rule::in(User::ROLES)],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah terdaftar.',
            'peran.required' => 'Peran wajib dipilih.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $user = new User([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);
        $user->peran = $validated['peran'];
        $user->aktif = true;
        $user->must_change_password = false;
        $user->save();

        return back()->with('success', "Akun {$user->nama} ({$user->peran}) berhasil dibuat.");
    }

    public function toggleUser(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        if ($user->aktif && $user->isTeknisi()) {
            $openAssigned = Report::where('teknisi_id', $user->id)
                ->whereIn('status', [Report::STATUS_DITUGASKAN, Report::STATUS_DIPROSES])
                ->count();

            if ($openAssigned > 0) {
                return back()->with('error', "Teknisi {$user->nama} masih memiliki {$openAssigned} laporan terbuka. Ganti teknisi pada laporan tersebut terlebih dahulu sebelum menonaktifkan.");
            }
        }

        $user->aktif = ! $user->aktif;
        $user->save();

        $state = $user->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$user->nama} berhasil {$state}.");
    }

    public function resetPassword(User $user): RedirectResponse
    {
        $tempPassword = Str::random(10);

        $user->password = Hash::make($tempPassword);
        $user->must_change_password = true;
        $user->save();

        return back()->with('success', "Password sementara untuk {$user->nama}: {$tempPassword} (pengguna wajib mengganti saat login berikutnya).");
    }

    public function locations(): View
    {
        $locations = Location::orderBy('gedung')->orderBy('ruang')->paginate(15);

        return view('staf.locations.index', ['locations' => $locations]);
    }

    public function storeLocation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'gedung' => ['required', 'string', 'max:100'],
            'ruang' => [
                'required',
                'string',
                'max:100',
                Rule::unique('locations')->where(fn ($q) => $q->where('gedung', $request->string('gedung')->toString())),
            ],
        ], [
            'gedung.required' => 'Nama gedung wajib diisi.',
            'ruang.required' => 'Nama ruang wajib diisi.',
            'ruang.unique' => 'Kombinasi gedung dan ruang sudah terdaftar.',
        ]);

        Location::create([
            'gedung' => $validated['gedung'],
            'ruang' => $validated['ruang'],
            'aktif' => true,
        ]);

        return back()->with('success', 'Lokasi berhasil ditambahkan.');
    }

    public function toggleLocation(Location $location): RedirectResponse
    {
        $location->aktif = ! $location->aktif;
        $location->save();

        return back()->with('success', 'Status lokasi berhasil diperbarui.');
    }

    public function categories(): View
    {
        $categories = Category::orderBy('nama')->paginate(15);

        return view('staf.categories.index', ['categories' => $categories]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:categories,nama'],
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.unique' => 'Kategori ini sudah ada.',
        ]);

        Category::create([
            'nama' => $validated['nama'],
            'aktif' => true,
        ]);

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function toggleCategory(Category $category): RedirectResponse
    {
        $category->aktif = ! $category->aktif;
        $category->save();

        return back()->with('success', 'Status kategori berhasil diperbarui.');
    }

    public function sla(): View
    {
        $settings = SlaSetting::orderBy('batas_jam')->get();

        return view('staf.sla.index', ['settings' => $settings]);
    }

    public function updateSla(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'batas_jam' => ['required', 'array'],
            'batas_jam.rendah' => ['required', 'integer', 'min:1', 'max:720'],
            'batas_jam.sedang' => ['required', 'integer', 'min:1', 'max:720'],
            'batas_jam.tinggi' => ['required', 'integer', 'min:1', 'max:720'],
        ], [
            'batas_jam.*.required' => 'Batas jam wajib diisi.',
            'batas_jam.*.integer' => 'Batas jam harus berupa angka bulat.',
            'batas_jam.*.min' => 'Batas jam minimal 1 jam.',
            'batas_jam.*.max' => 'Batas jam maksimal 720 jam.',
        ]);

        foreach ($validated['batas_jam'] as $priority => $hours) {
            SlaSetting::updateOrCreate(
                ['prioritas' => $priority],
                ['batas_jam' => (int) $hours]
            );
        }

        return back()->with('success', 'Batas SLA berhasil diperbarui.');
    }
}
