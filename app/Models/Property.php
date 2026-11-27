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

    public function getUsesPerSquareMetrePriceAttribute(): bool
    {
        return $this->property_type === 'Tanah' && $this->price_basis === 'per_m2';
    }

    public function getEstimatedTotalPriceAttribute(): float
    {
        return (float) $this->price * ($this->uses_per_square_metre_price ? (float) $this->land_area : 1);
    }

    public function getEstimatedTotalPriceLabelAttribute(): string
    {
        return 'Rp '.number_format($this->estimated_total_price, 0, ',', '.')
            .($this->transaction_type === 'rent' ? ' / tahun' : '');
    }

    public function getPriceLabelAttribute(): string
    {
        return 'Rp '.number_format((float) $this->price, 0, ',', '.')
            .($this->uses_per_square_metre_price ? ' / m²' : '')
            .($this->transaction_type === 'rent' ? ' / tahun' : '');
    }

    public static function totalPriceSql(): string
    {
        return "CASE WHEN properties.property_type = 'Tanah' AND properties.price_basis = 'per_m2' "
            ."THEN properties.price * properties.land_area ELSE properties.price END";
    }

    public function getShareTextAttribute(): string
    {
        return $this->shareTextFor(auth()->user());
    }

    public function sharingAgent(?User $sharer = null): User
    {
        return in_array($sharer?->role, ['agent', 'admin'], true) ? $sharer : $this->agent;
    }

    public function shareContactUrl(?User $sharer = null): string
    {
        $contact = $this->sharingAgent($sharer);

        return $contact->role === 'agent'
            ? route('agents.show', ['agent' => $contact->public_id])
            : route('contact');
    }

    public function shareTextFor(?User $sharer = null): string
    {
        $contact = $this->sharingAgent($sharer);
        $area = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
        $lines = [
            mb_strtoupper($this->title),
            ($this->transaction_type === 'rent' ? 'Sewa ' : 'Jual ').$this->property_type,
            $this->area.' - '.$this->city,
            'LT '.$area($this->land_area).' LB '.$area($this->building_area),
            'KT '.$this->bedrooms.' KM '.$this->bathrooms,
        ];
        if ($this->land_dimensions) {
            $lines[] = 'Dimensi '.$this->land_dimensions;
        }
        if ($this->electricity !== null) {
            $lines[] = 'Listrik '.$this->electricity;
        }
        $lines[] = $this->price_label;
        if ($this->uses_per_square_metre_price) {
            $lines[] = 'Estimasi total '.$this->estimated_total_price_label;
        }
        $lines[] = $this->certificate;
        if ($this->facing) {
            $lines[] = 'Hadap '.$this->facing;
        }
        $lines[] = '';
        $lines[] = trim(strip_tags($this->description));
        $lines[] = '';
        $lines[] = 'Hubungi:';
        $lines[] = $contact->name.($contact->phone ? ' - '.$contact->phone : '');
        $lines[] = 'GadingPro Surabaya';
        $lines[] = $this->shareContactUrl($contact);
        $lines[] = '';
        $lines[] = 'Kode: '.$this->listing_code;

        return implode("\n", $lines);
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
