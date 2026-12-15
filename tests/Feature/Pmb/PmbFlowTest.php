<?php

use App\Models\Mahasiswa;
use App\Models\PmbBerkas;
use App\Models\PmbGelombang;
use App\Models\PmbPembayaran;
use App\Models\PmbPendaftar;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

test('guest opening pmb dashboard is redirected to pmb login', function () {
    $this->get(route('pmb.dashboard'))
        ->assertRedirect(route('pmb.login'));
});

test('pmb user using default login is redirected to pmb dashboard', function () {
    $user = User::factory()->create([
        'role' => 'pmb',
        'password' => Hash::make('password'),
    ]);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('pmb.dashboard', absolute: false));
});

test('pmb user can submit pendaftaran', function () {
    $user = User::factory()->create(['role' => 'pmb']);
    $prodi = Prodi::factory()->create();
    $gelombang = PmbGelombang::create([
        'nama_gelombang' => 'Gelombang 1',
        'tahun_ajaran' => '2026/2027',
        'tanggal_mulai' => now()->subDay(),
        'tanggal_selesai' => now()->addMonth(),
        'biaya_pendaftaran' => 250000,
        'status' => 'aktif',
    ]);

    $response = $this->actingAs($user)->post(route('pmb.pendaftaran.store'), [
        'nama_lengkap' => 'Calon Mahasiswa',
        'email' => 'calon@example.test',
        'prodi_pilihan_1' => $prodi->id,
        'gelombang_id' => $gelombang->id,
    ]);

    $response->assertRedirect(route('pmb.dashboard'));
    $this->assertDatabaseHas('pmb_pendaftar', [
        'user_id' => $user->id,
        'nama_lengkap' => 'Calon Mahasiswa',
        'status' => 'submit',
    ]);
});

test('pmb user can upload berkas and submit pembayaran', function () {
    Storage::fake('public');

    $user = User::factory()->create(['role' => 'pmb']);
    $gelombang = PmbGelombang::create([
        'nama_gelombang' => 'Gelombang Pembayaran',
        'tahun_ajaran' => '2026/2027',
        'tanggal_mulai' => now()->subDay(),
        'tanggal_selesai' => now()->addMonth(),
        'biaya_pendaftaran' => 275000,
        'status' => 'aktif',
    ]);
    $pendaftar = PmbPendaftar::create([
        'user_id' => $user->id,
        'no_pendaftaran' => 'PMB202605140001',
        'nama_lengkap' => 'Calon Mahasiswa',
        'email' => 'calon@example.test',
        'gelombang_id' => $gelombang->id,
        'status' => 'submit',
    ]);

    $berkasResponse = $this->actingAs($user)->post(route('pmb.berkas.store'), [
        'jenis_berkas' => 'KTP',
        'file' => UploadedFile::fake()->image('ktp.jpg'),
    ]);

    $berkasResponse->assertRedirect(route('pmb.berkas.index'));
    expect($pendaftar->fresh()->berkas)->toHaveCount(1);

    $this->actingAs($user)->get(route('pmb.pembayaran.edit'))
        ->assertOk()
        ->assertSee(config('pmb.payment.bank_name'))
        ->assertSee(config('pmb.payment.account_number'))
        ->assertSee('Rp 275.000');

    $pembayaranResponse = $this->actingAs($user)->post(route('pmb.pembayaran.update'), [
        'nominal' => 1,
        'metode' => 'Transfer',
        'tanggal_bayar' => now()->format('Y-m-d'),
        'bukti_bayar' => UploadedFile::fake()->image('bukti.jpg'),
    ]);

    $pembayaranResponse->assertRedirect(route('pmb.dashboard'));
    $this->assertDatabaseHas('pmb_pembayaran', [
        'pendaftar_id' => $pendaftar->id,
        'nominal' => 275000,
        'status' => 'pending',
    ]);
});

test('pmb payment requires selected gelombang', function () {
    $user = User::factory()->create(['role' => 'pmb']);
    PmbPendaftar::create([
        'user_id' => $user->id,
        'no_pendaftaran' => 'PMB202605140099',
        'nama_lengkap' => 'Calon Tanpa Gelombang',
        'email' => 'tanpa-gelombang@example.test',
        'status' => 'submit',
    ]);

    $this->actingAs($user)->get(route('pmb.pembayaran.edit'))
        ->assertRedirect(route('pmb.dashboard'));

    $this->actingAs($user)->post(route('pmb.pembayaran.update'), [
        'metode' => 'Transfer',
        'tanggal_bayar' => now()->format('Y-m-d'),
    ])->assertRedirect(route('pmb.dashboard'));

    $this->assertDatabaseMissing('pmb_pembayaran', [
        'pendaftar_id' => PmbPendaftar::where('user_id', $user->id)->value('id'),
    ]);
});

test('admin can manage pmb verification and selection', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $user = User::factory()->create(['role' => 'pmb']);
    $prodi = Prodi::factory()->create();
    $pendaftar = PmbPendaftar::create([
        'user_id' => $user->id,
        'no_pendaftaran' => 'PMB202605140002',
        'nama_lengkap' => 'Calon Mahasiswa',
        'email' => 'calon2@example.test',
        'prodi_pilihan_1' => $prodi->id,
        'status' => 'submit',
    ]);
    $berkas = PmbBerkas::create([
        'pendaftar_id' => $pendaftar->id,
        'jenis_berkas' => 'KTP',
        'file_path' => 'pmb/berkas/ktp.jpg',
        'status_verifikasi' => 'pending',
    ]);
    $pembayaran = PmbPembayaran::create([
        'pendaftar_id' => $pendaftar->id,
        'nominal' => 250000,
        'tanggal_bayar' => now(),
        'bukti_bayar' => 'pmb/pembayaran/bukti-admin.jpg',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)->get(route('admin.pmb.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.pmb.show', $pendaftar))->assertOk();

    $this->actingAs($admin)->patch(route('admin.pmb.status.update', $pendaftar), [
        'status' => 'verifikasi',
    ])->assertRedirect();
    $this->assertDatabaseHas('pmb_pendaftar', ['id' => $pendaftar->id, 'status' => 'verifikasi']);

    $this->actingAs($admin)->patch(route('admin.pmb.berkas.update', $berkas), [
        'status_verifikasi' => 'valid',
        'catatan' => 'Lengkap',
    ])->assertRedirect();
    $this->assertDatabaseHas('pmb_berkas', ['id' => $berkas->id, 'status_verifikasi' => 'valid']);

    $this->actingAs($admin)->patch(route('admin.pmb.pembayaran.update', $pembayaran), [
        'status' => 'valid',
    ])->assertRedirect();
    $this->assertDatabaseHas('pmb_pembayaran', ['id' => $pembayaran->id, 'status' => 'valid', 'verified_by' => $admin->id]);

    $this->actingAs($admin)->post(route('admin.pmb.seleksi.store', $pendaftar), [
        'nilai_ujian' => 88,
        'hasil' => 'lulus',
        'tanggal_pengumuman' => now()->format('Y-m-d'),
        'catatan' => 'Diterima',
    ])->assertRedirect();
    $this->assertDatabaseHas('pmb_seleksi', ['pendaftar_id' => $pendaftar->id, 'hasil' => 'lulus']);
    $this->assertDatabaseHas('pmb_pendaftar', ['id' => $pendaftar->id, 'status' => 'lulus']);
    $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'mahasiswa']);
    $this->assertDatabaseHas('mahasiswa', [
        'user_id' => $user->id,
        'prodi_id' => $prodi->id,
        'angkatan' => now()->year,
        'status' => 'aktif',
    ]);
    $this->assertStringStartsWith(
        now()->year . str_pad((string) $prodi->id, 3, '0', STR_PAD_LEFT),
        Mahasiswa::where('user_id', $user->id)->value('nim')
    );
});

test('admin setting pmb status to lulus creates mahasiswa', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);
    $user = User::factory()->create(['role' => 'pmb']);
    $prodi = Prodi::factory()->create();
    $pendaftar = PmbPendaftar::create([
        'user_id' => $user->id,
        'no_pendaftaran' => 'PMB202605140004',
        'nama_lengkap' => 'Calon Status',
        'email' => 'status@example.test',
        'prodi_pilihan_1' => $prodi->id,
        'status' => 'submit',
    ]);

    $this->actingAs($admin)->patch(route('admin.pmb.status.update', $pendaftar), [
        'status' => 'lulus',
    ])->assertRedirect();

    $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'mahasiswa']);
    $this->assertDatabaseHas('mahasiswa', [
        'user_id' => $user->id,
        'prodi_id' => $prodi->id,
        'status' => 'aktif',
    ]);
});

test('admin can view pmb uploaded files through protected routes', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => 'superadmin']);
    $pendaftar = PmbPendaftar::create([
        'no_pendaftaran' => 'PMB202605140003',
        'nama_lengkap' => 'Calon File',
        'email' => 'file@example.test',
        'status' => 'submit',
    ]);
    $berkas = PmbBerkas::create([
        'pendaftar_id' => $pendaftar->id,
        'jenis_berkas' => 'KTP',
        'file_path' => 'pmb/berkas/ktp-admin.jpg',
        'status_verifikasi' => 'pending',
    ]);
    $pembayaran = PmbPembayaran::create([
        'pendaftar_id' => $pendaftar->id,
        'nominal' => 250000,
        'tanggal_bayar' => now(),
        'bukti_bayar' => 'pmb/pembayaran/bukti-admin.jpg',
        'status' => 'pending',
    ]);

    Storage::disk('public')->put($berkas->file_path, 'berkas');
    Storage::disk('public')->put($pembayaran->bukti_bayar, 'bukti');

    $this->actingAs($admin)->get(route('admin.pmb.berkas.file', $berkas))->assertOk();
    $this->actingAs($admin)->get(route('admin.pmb.pembayaran.bukti', $pembayaran))->assertOk();
});

test('admin can manage pmb gelombang', function () {
    $admin = User::factory()->create(['role' => 'superadmin']);

    $this->actingAs($admin)->get(route('admin.pmb.gelombang.index'))->assertOk();

    $this->actingAs($admin)->post(route('admin.pmb.gelombang.store'), [
        'nama_gelombang' => 'Gelombang Reguler',
        'tahun_ajaran' => '2026/2027',
        'tanggal_mulai' => '2026-05-01',
        'tanggal_selesai' => '2026-06-30',
        'biaya_pendaftaran' => 300000,
        'status' => 'aktif',
    ])->assertRedirect(route('admin.pmb.gelombang.index'));

    $gelombang = PmbGelombang::where('nama_gelombang', 'Gelombang Reguler')->firstOrFail();

    $this->actingAs($admin)->put(route('admin.pmb.gelombang.update', $gelombang), [
        'nama_gelombang' => 'Gelombang Reguler Update',
        'tahun_ajaran' => '2026/2027',
        'tanggal_mulai' => '2026-05-01',
        'tanggal_selesai' => '2026-07-15',
        'biaya_pendaftaran' => 350000,
        'status' => 'nonaktif',
    ])->assertRedirect(route('admin.pmb.gelombang.index'));

    $this->assertDatabaseHas('pmb_gelombang', [
        'id' => $gelombang->id,
        'nama_gelombang' => 'Gelombang Reguler Update',
        'status' => 'nonaktif',
    ]);

    $this->actingAs($admin)->delete(route('admin.pmb.gelombang.destroy', $gelombang))
        ->assertRedirect(route('admin.pmb.gelombang.index'));
    $this->assertDatabaseMissing('pmb_gelombang', ['id' => $gelombang->id]);
});
