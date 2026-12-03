<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MatchFormat extends Model
{
    use HasFactory;

    protected $table = 'tb_match_format';

    protected $primaryKey = 'match_format_id';

    public $timestamps = false;

    protected $fillable = [
        'sport_id',
        'nama_format',
        'deskripsi',
    ];

    /**
     * Cari match_format_id untuk nama format (mis. "Mexicano / Double"); fallback Americano / Team Americano.
     */
    public static function resolveIdForFormat(?string $format): int
    {
        $name = trim(explode('/', (string) $format)[0]);
        $fallback = str_contains(strtolower($name), 'team') ? 4 : 1;
        if ($name === '') {
            return $fallback;
        }

        try {
            $id = static::query()->whereRaw('LOWER(nama_format) = ?', [strtolower($name)])->value('match_format_id');
        } catch (\Throwable $e) {
            $id = null;
        }

        return $id !== null ? (int) $id : $fallback;
    }

    public function sport()
    {
        return $this->belongsTo(Sport::class, 'sport_id', 'sport_id');
    }

    public function drawings()
    {
        return $this->hasMany(Drawing::class, 'match_format_id', 'match_format_id');
    }
}
