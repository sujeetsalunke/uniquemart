<?php

namespace App\Models;

use App\Traits\TenancyScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailCenterTemplate extends Model
{
    use TenancyScope;

    protected $fillable = ['company_id', 'template_key', 'legacy_template_id', 'published_version_id'];

    public function versions(): HasMany
    {
        return $this->hasMany(EmailCenterVersion::class, 'template_id');
    }

    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(EmailCenterVersion::class, 'published_version_id');
    }
}
