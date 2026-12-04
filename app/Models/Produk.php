<?php

namespace App\Models;

use App\Enums\KategoriProduk;
use App\Enums\StatusAkun;
use Database\Factories\ProdukFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property KategoriProduk $kategori
 * @property string $kode_produk
 * @property string $nama_produk
 * @property string $harga_jual
 * @property string $harga_modal
 * @property int $stok
 * @property string $satuan
 * @property StatusAkun $status
 */
class Produk extends Model
{
    /** @use HasFactory<ProdukFactory> */
    use HasFactory;

    protected $table = 'produk';

    /** @var list<string> */
    protected $fillable = [
        'kode_produk',
        'kategori',
        'nama_produk',
        'harga_jual',
        'harga_modal',
        'stok',
        'satuan',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kategori' => KategoriProduk::class,
            'harga_jual' => 'decimal:2',
            'harga_modal' => 'decimal:2',
            'stok' => 'integer',
            'status' => StatusAkun::class,
        ];
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', StatusAkun::Aktif->value);
    }

    /**
     * Produk Aktif dengan stok < ambang (BR-48).
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeStokMenipis(Builder $query, ?int $threshold = null): Builder
    {
        $limit = $threshold ?? (int) config('sorga.low_stock_threshold', 10);

        return $query->where('status', StatusAkun::Aktif->value)
            ->where('stok', '<', $limit);
    }

    /**
     * @return HasMany<TransaksiPosItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(TransaksiPosItem::class, 'produk_id');
    }
}
