<?php

use App\Models\Kelas;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;

beforeEach(function () {
    // Create active tahun akademik
    TahunAkademik::factory()->create(['is_active' => true]);
});

test('mahasiswa can view krs page', function () {
    $user = User::factory()->create(['role' => 'mahasiswa']);
    $prodi = Prodi::factory()->create();
    Mahasiswa::factory()->create([
        'user_id' => $user->id,
        'prodi_id' => $prodi->id,
    ]);

    $response = $this->actingAs($user)->get(route('mahasiswa.krs.index'));
    
    $response->assertStatus(200);
});

test('mahasiswa cannot access admin routes', function () {
    $user = User::factory()->create(['role' => 'mahasiswa']);
    $prodi = Prodi::factory()->create();
    Mahasiswa::factory()->create([
        'user_id' => $user->id,
        'prodi_id' => $prodi->id,
    ]);

    $response = $this->actingAs($user)->get(route('admin.dashboard'));
    
    $response->assertStatus(403);
});

test('unauthenticated user is redirected to login', function () {
    $response = $this->get(route('mahasiswa.krs.index'));
    
    $response->assertRedirect(route('login'));
});

test('mahasiswa can activate approved krs when saldo is sufficient', function () {
    $user = User::factory()->create(['role' => 'mahasiswa']);
    $mahasiswa = Mahasiswa::factory()->create([
        'user_id' => $user->id,
        'saldo' => 1500000,
        'biaya_semester' => 1500000,
    ]);
    $tahunAkademik = TahunAkademik::where('is_active', true)->first();
    $krs = Krs::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tahun_akademik_id' => $tahunAkademik->id,
        'status' => 'approved',
    ]);

    $response = $this->actingAs($user)->post(route('mahasiswa.krs.activate'));

    $response->assertRedirect();
    $response->assertSessionHas('success');
    expect($krs->fresh()->activated_at)->not->toBeNull();
    expect((float) $mahasiswa->fresh()->saldo)->toBe(0.0);
});

test('mahasiswa cannot activate approved krs when saldo is insufficient', function () {
    $user = User::factory()->create(['role' => 'mahasiswa']);
    $mahasiswa = Mahasiswa::factory()->create([
        'user_id' => $user->id,
        'saldo' => 500000,
        'biaya_semester' => 1500000,
    ]);
    $tahunAkademik = TahunAkademik::where('is_active', true)->first();
    $krs = Krs::create([
        'mahasiswa_id' => $mahasiswa->id,
        'tahun_akademik_id' => $tahunAkademik->id,
        'status' => 'approved',
    ]);

    $response = $this->actingAs($user)->post(route('mahasiswa.krs.activate'));

    $response->assertRedirect();
    $response->assertSessionHas('error');
    expect($krs->fresh()->activated_at)->toBeNull();
    expect((float) $mahasiswa->fresh()->saldo)->toBe(500000.0);
});
