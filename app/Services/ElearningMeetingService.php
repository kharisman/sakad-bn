<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Pertemuan;
use Carbon\Carbon;

class ElearningMeetingService
{
    public const TOTAL_PERTEMUAN = 16;

    public function ensureSlots(Kelas $kelas): void
    {
        $kelas->loadMissing(['jadwal', 'tahunAkademik']);
        $jadwal = $kelas->jadwal->sortBy('id')->first();

        if (! $jadwal) {
            return;
        }

        $startDate = $kelas->tahunAkademik?->tanggal_mulai
            ? $kelas->tahunAkademik->tanggal_mulai->copy()
            : now();
        $firstMeetingDate = $this->nextDateForDay($startDate, $jadwal->hari);

        for ($pertemuanKe = 1; $pertemuanKe <= self::TOTAL_PERTEMUAN; $pertemuanKe++) {
            Pertemuan::firstOrCreate(
                [
                    'jadwal_kuliah_id' => $jadwal->id,
                    'pertemuan_ke' => $pertemuanKe,
                ],
                [
                    'tanggal' => $firstMeetingDate->copy()->addWeeks($pertemuanKe - 1)->toDateString(),
                    'status' => Pertemuan::STATUS_TERLAKSANA,
                ]
            );
        }
    }

    private function nextDateForDay(Carbon $date, ?string $hari): Carbon
    {
        $dayMap = [
            'senin' => Carbon::MONDAY,
            'selasa' => Carbon::TUESDAY,
            'rabu' => Carbon::WEDNESDAY,
            'kamis' => Carbon::THURSDAY,
            'jumat' => Carbon::FRIDAY,
            'jum\'at' => Carbon::FRIDAY,
            'sabtu' => Carbon::SATURDAY,
            'minggu' => Carbon::SUNDAY,
        ];

        $targetDay = $dayMap[strtolower((string) $hari)] ?? null;
        if ($targetDay === null) {
            return $date->copy();
        }

        $meetingDate = $date->copy();
        while ((int) $meetingDate->dayOfWeek !== $targetDay) {
            $meetingDate->addDay();
        }

        return $meetingDate;
    }
}
