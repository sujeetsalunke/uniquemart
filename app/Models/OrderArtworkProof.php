<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderArtworkProof extends Model
{
    use HasFactory, TenancyScope;

    protected $fillable = [
        'company_id',
        'order_id',
        'uploaded_by_id',
        'title',
        'version_number',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'status',
        'notes',
        'approval_channel',
        'client_approved_by',
        'client_approval_evidence_path',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'file_size' => 'integer',
        'approved_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }
}
