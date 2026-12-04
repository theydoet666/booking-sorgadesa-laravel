<?php

namespace App\Models;

use App\Enums\StatusAkun;
use Database\Factories\GaleriFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Galeri extends Model
{
    /** @use HasFactory<GaleriFactory> */
    use HasFactory;

    protected $table = 'galeri';

    /** @var list<string> */
    protected $fillable = [
        'url_foto',
        'judul',
        'urutan',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'status' => StatusAkun::class,
        ];
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', StatusAkun::Aktif->value)->orderBy('urutan');
    }
}
