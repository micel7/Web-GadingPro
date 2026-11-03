<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->public_id = bin2hex(random_bytes(16));
        });
    }

    protected $attributes = ['role' => 'customer'];

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'position',
        'bio',
        'photo',
        'joined_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['joined_at' => 'date', 'password' => 'hashed', 'email_verified_at' => 'datetime'];
    }

    public function getRoleLabelAttribute(): string
    {
        return [
            'customer' => 'Customer',
            'external_agent' => 'Agent eksternal / Co-broke',
            'agent' => 'Agent GadingPro',
            'admin' => 'Admin',
        ][$this->role] ?? $this->role;
    }

    public function listingViews()
    {
        return $this->hasMany(PropertyView::class);
    }

    public function revenues()
    {
        return $this->hasMany(AgentRevenue::class, 'agent_id');
    }

    public function properties()
    {
        return $this->hasMany(Property::class, 'agent_id');
    }

    public function favorites()
    {
        return $this->belongsToMany(Property::class, 'favorites')->withPivot('created_at');
    }

    public function sessionsCleanup(): void
    {
        if (config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $this->id)->delete();
        }
    }

    public function dashboardUrl(): string
    {
        return in_array($this->role, ['customer', 'external_agent'], true)
            ? '/'
            : '/'.$this->role.'/dashboard';
    }

    public function getPhotoUrlAttribute(): string
    {
        return $this->photo
            ? Storage::disk('public')->url($this->photo)
            : asset('images/agent.svg');
    }

    public function getWhatsappUrlAttribute(): ?string
    {
        if (! $this->phone) {
            return null;
        }
        $phone = preg_replace('/\D/', '', $this->phone);
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }

        return 'https://wa.me/'.$phone;
    }
}
