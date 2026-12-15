<?php

namespace App\Services;

use App\Models\User;
use App\Models\Mahasiswa;
use App\Models\Dosen;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function createUser(array $data)
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name'        => $data['name'],
                'email'       => $data['email'],
                'password'    => Hash::make($data['password']),
                'role'        => $data['role'],
            ]);


            if ($data['role'] === 'mahasiswa') {
                Mahasiswa::create([
                    'user_id'  => $user->id,
                    'nim'      => $data['nim'],
                    'prodi_id' => $data['prodi_id'],
                    'angkatan' => $data['angkatan'],
                    'status' => 'aktif',
                    'saldo' => 0,
                    'biaya_semester' => 0,
                ]);
            } elseif (in_array($data['role'], ['dosen', 'kaprodi'], true)) {
                Dosen::create([
                    'user_id'  => $user->id,
                    'nidn'     => $data['nidn'],
                    'prodi_id' => $data['prodi_id'],
                ]);
            }

            return $user;
        });
    }
}
