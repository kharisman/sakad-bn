<?php

use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Nilai;
use App\Models\Prodi;
use App\Models\User;
use App\Services\PenilaianService;

test('dosen can view penilaian index page', function () {
    $user = User::factory()->create(['role' => 'dosen']);
    $prodi = Prodi::factory()->create();
    Dosen::factory()->create([
        'user_id' => $user->id,
    ]);

    $response = $this->actingAs($user)->get(route('dosen.penilaian.index'));
    
    $response->assertStatus(200);
});

test('dosen cannot access admin routes', function () {
    $user = User::factory()->create(['role' => 'dosen']);
    Dosen::factory()->create([
        'user_id' => $user->id,
    ]);

    $response = $this->actingAs($user)->get(route('admin.dashboard'));
    
    $response->assertStatus(403);
});

test('mahasiswa cannot access penilaian routes', function () {
    $user = User::factory()->create(['role' => 'mahasiswa']);
    $prodi = Prodi::factory()->create();
    \App\Models\Mahasiswa::factory()->create([
        'user_id' => $user->id,
        'prodi_id' => $prodi->id,
    ]);

    $response = $this->actingAs($user)->get(route('dosen.penilaian.index'));
    
    $response->assertStatus(403);
});

test('penilaian service calculates configurable nilai components', function () {
    $prodi = Prodi::factory()->create();
    $dosen = Dosen::factory()->create(['prodi_id' => $prodi->id]);
    $mahasiswa = Mahasiswa::factory()->create(['prodi_id' => $prodi->id]);

    $mataKuliah = MataKuliah::create([
        'kode_mk' => 'TST101',
        'nama_mk' => 'Testing Penilaian',
        'sks' => 3,
        'semester' => 1,
        'prodi_id' => $prodi->id,
        'jenis_mk' => 'teori',
        'bobot_tugas' => 40,
        'bobot_uts' => 30,
        'bobot_uas' => 30,
        'bobot_tugas_kelas' => 60,
        'bobot_tugas_mandiri' => 40,
    ]);

    $kelas = Kelas::create([
        'mata_kuliah_id' => $mataKuliah->id,
        'dosen_id' => $dosen->id,
        'nama_kelas' => 'A',
        'kapasitas' => 40,
    ]);

    app(PenilaianService::class)->bulkInputNilaiKomponen($kelas->id, [
        $mahasiswa->id => [
            'tugas_kelas' => 80,
            'tugas_mandiri' => 90,
            'uts' => 70,
            'uas' => 80,
        ],
    ]);

    $nilai = Nilai::where('mahasiswa_id', $mahasiswa->id)
        ->where('kelas_id', $kelas->id)
        ->firstOrFail();

    expect($nilai->nilai_tugas)->toBe(84.0)
        ->and($nilai->nilai_angka)->toBe(78.6)
        ->and($nilai->nilai_huruf)->toBe('B+');
});
