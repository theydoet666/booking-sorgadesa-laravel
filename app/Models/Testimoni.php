<?php

namespace App\Models;

use App\Enums\PlatformTestimoni;
use App\Enums\StatusPublikasi;
use Database\Factories\TestimoniFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Testimoni extends Model
{
    /** @use HasFactory<TestimoniFactory> */
    use HasFactory;

    protected $table = 'testimoni';

    /** @var list<string> */
    protected $fillable = [
        'nama',
        'platform',
        'avatar_url',
        'rating',
        'komentar',
        'urutan',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'platform' => PlatformTestimoni::class,
            'rating' => 'integer',
            'urutan' => 'integer',
            'status' => StatusPublikasi::class,
        ];
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', StatusPublikasi::Aktif->value)->orderBy('urutan');
    }
}
