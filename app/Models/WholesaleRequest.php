<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class WholesaleRequest extends Model
{
    use WholesaleSearchable;

    public const STATUSES = ['pending', 'approved', 'rejected'];

    /** Private disk the trade licence files live on (never publicly reachable). */
    public const LICENSE_DISK = 'local';

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'whatsapp', 'company_name', 'website', 'city',
        'trade_license_path', 'trade_license_name', 'message', 'status', 'user_id', 'admin_note', 'reviewed_at', 'ip',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** The wholesaler login created when this request was approved. */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted(): void
    {
        // Remove the uploaded licence together with the request.
        static::deleted(function (self $r) {
            if ($r->trade_license_path) {
                Storage::disk(self::LICENSE_DISK)->delete($r->trade_license_path);
            }
        });
    }

    public function scopeStatus($query, mixed $status)
    {
        return is_string($status) && in_array($status, self::STATUSES, true) ? $query->where('status', $status) : $query;
    }

    public function getHasLicenseAttribute(): bool
    {
        return filled($this->trade_license_path);
    }

    public function getLicenseIsImageAttribute(): bool
    {
        return in_array(strtolower(pathinfo((string) $this->trade_license_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'], true);
    }

    /** Website as a clickable URL (adds https:// when the visitor typed a bare domain). */
    public function getWebsiteUrlAttribute(): ?string
    {
        if (blank($this->website)) {
            return null;
        }

        return preg_match('#^https?://#i', $this->website) ? $this->website : 'https://'.$this->website;
    }

    /** wa.me link for the WhatsApp (or phone) number, Bangladesh numbers get the 88 prefix. */
    public function getWhatsappUrlAttribute(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) ($this->whatsapp ?: $this->phone));
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '01')) {
            $digits = '88'.$digits;
        }

        return 'https://wa.me/'.$digits;
    }
}
