<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;

class EmailRecipientPreference extends Model
{
    use TenancyScope;

    protected $fillable = ['company_id', 'recipient_hash', 'channel', 'purpose', 'state', 'source', 'recorded_at', 'recorded_by'];

    protected $casts = ['recorded_at' => 'datetime'];

    public static function hashAddress(string $address): string
    {
        if (! config('app.key')) {
            throw new \RuntimeException('An application key is required to protect recipient preferences.');
        }

        return hash_hmac('sha256', mb_strtolower(trim($address)), (string) config('app.key'));
    }
}
