<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiPosItem extends Model
{
    protected $table = 'transaksi_pos_item';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'transaksi_pos_id',
        'produk_id',
        'qty',
        'harga_satuan',
        'harga_modal_satuan',
        'subtotal',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'harga_satuan' => 'decimal:2',
            'harga_modal_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<TransaksiPos, $this>
     */
    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(TransaksiPos::class, 'transaksi_pos_id');
    }

    /**
     * @return BelongsTo<Produk, $this>
     */
    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}
