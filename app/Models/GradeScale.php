<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeScale extends Model
{
    protected $fillable = ['letter', 'min_score', 'max_score', 'weight'];

    protected $casts = [
        'min_score' => 'decimal:2',
        'max_score' => 'decimal:2',
        'weight' => 'decimal:2',
    ];

    public static function forScore(float $score): array
    {
        $scale = static::query()
            ->where('min_score', '<=', $score)
            ->where('max_score', '>=', $score)
            ->first();

        if ($scale) {
            return ['huruf' => $scale->letter, 'bobot' => (float) $scale->weight];
        }

        foreach (config('siakad.nilai_konversi', []) as $rule) {
            if ($score >= $rule['min'] && $score <= $rule['max']) {
                return $rule;
            }
        }

        return ['huruf' => 'E', 'bobot' => 0.0];
    }

    public static function weightFor(string $letter): float
    {
        return (float) (static::where('letter', $letter)->value('weight') ?? 0);
    }
}
