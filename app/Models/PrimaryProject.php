<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class PrimaryProject extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['images' => 'array', 'starting_price' => 'decimal:2'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getWhatsappUrlAttribute(): ?string
    {
        if (! $this->contact_phone) {
            return null;
        }
        $phone = preg_replace('/\D/', '', $this->contact_phone);
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }

        return 'https://wa.me/'.
            $phone.
            '?text='.
            urlencode(
                'Halo, saya tertarik proyek '.$this->title.'. '.route('projects.show', $this),
            );
    }

    public function getCoverUrlAttribute(): string
    {
        return count($this->images ?? [])
            ? Storage::disk('public')->url($this->images[0])
            : asset('images/property-1.svg');
    }

    public function getPriceLabelAttribute(): string
    {
        return 'Rp '.number_format((float) $this->starting_price, 0, ',', '.');
    }
}
