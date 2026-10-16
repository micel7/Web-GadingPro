<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Property extends Model
{
    use HasFactory;

    const CATEGORYPROPERTY = [
        'Baru',
        'Secondary',
        'Aset Bank',
    ];

    const TYPES = [
        'Rumah',
        'Apartemen',
        'Tanah',
        'Gudang',
        'Ruko',
        'Hotel',
        'Villa',
        'Office',
        'Gedung',
        'Kios',
        'Pabrik',
        'Kost',
        'Condotel',
    ];

    const RECOMMENDATIONS = [
        'Butuh Cepat',
        'Harga Bawah Pasar',
        'Baru Renovasi',
    ];

    const SURROUNDINGS = [
        'Kawasan Perumahan',
        'Kawasan Pendidikan',
        'Kawasan Industri',
        'Kawasan Bisnis',
        'Kawasan Pergudangan',
        'Pinggir Jalan Utama',
    ];

    const FACINGS = [
        'Utara',
        'Timur Laut',
        'Timur',
        'Tenggara',
        'Selatan',
        'Barat Daya',
        'Barat',
        'Barat Laut',
    ];

    public function views()
    {
        return $this->hasMany(PropertyView::class);
    }

    const STATUSES = [
        'draft' => 'Draft',
        'active' => 'Aktif',
        'sold' => 'Terjual',
        'rented' => 'Tersewa',
        'inactive' => 'Nonaktif',
    ];

    const CERTIFICATES = ['SHM', 'HGB', 'SHMRS', 'Surat Ijo', 'PPJB', 'HPL', 'Lainnya'];

    const FURNISHINGS = ['Furnished', 'Semi Furnished', 'Unfurnished'];

    protected $guarded = ['id', 'agent_id', 'listing_code'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_featured' => 'boolean', 'published_at' => 'datetime'];
    }

    public function getCertificateAttribute($value): ?string
    {
        return $value === 'SHMSRS' ? 'SHMRS' : $value;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function images()
    {
        return $this->hasMany(PropertyImage::class)->orderByDesc('is_cover')->orderBy('sort_order');
    }

    public function facilities()
    {
        return $this->belongsToMany(Facility::class, 'property_facilities');
    }

    public function favoritedBy()
    {
        return $this->belongsToMany(User::class, 'favorites');
    }

    public function scopeVisible($q)
    {
        return $q
            ->where('approval_status', 'approved')
            ->whereIn('status', ['active', 'sold', 'rented']);
    }

    public function getWhatsappListingUrlAttribute(): ?string
    {
        if (! $this->agent->whatsapp_url) {
            return null;
        }

        return $this->agent->whatsapp_url.'?text='.urlencode('Halo, saya tertarik dengan '.$this->title.' ('.$this->listing_code.'). '.route('properties.show', $this));
    }

    public function getCoverUrlAttribute(): string
    {
        return $this->images->first()?->url ?? asset('images/property-1.svg');
    }

    public function getIsDemoAttribute(): bool
    {
        $cover = $this->images->first();

        return ! $cover || str_starts_with($cover->path, 'seed/');
    }

    public function getPriceLabelAttribute(): string
    {
        return 'Rp '.
            number_format((float) $this->price, 0, ',', '.').
            ($this->transaction_type === 'rent' ? ' / tahun' : '');
    }

    public function getTransactionLabelAttribute(): string
    {
        return $this->transaction_type === 'sell' ? 'Dijual' : 'Disewa';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
