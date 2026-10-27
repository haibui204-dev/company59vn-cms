<?php

namespace App\Models;

use App\Support\PublicFormWorkflow;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    use HasFactory;

    public const STATUS_NEW = PublicFormWorkflow::CONTACT_NEW;
    public const STATUS_READ = PublicFormWorkflow::CONTACT_READ;
    public const STATUS_REPLIED = PublicFormWorkflow::CONTACT_REPLIED;

    protected $table = 'contact';
    protected $primaryKey = 'contact_id';
    protected $fillable = [
        'fullname',
        'email',
        'phone',
        'subject',
        'message',
        'ip_address',
        'status',
        'status_note',
        'status_changed_at',
        'status_changed_by',
        'consent_at',
        'consent_version',
    ];

    protected $casts = [
        'status'            => 'integer',
        'consent_at'        => 'datetime',
        'status_changed_at' => 'datetime',
    ];

    public function statusLabel(): string
    {
        return PublicFormWorkflow::contactLabel((int) $this->status);
    }

    public function statusTone(): string
    {
        return PublicFormWorkflow::contactTone((int) $this->status);
    }

    /**
     * @return array<int, array{label: string, tone: string}>
     */
    public function allowedStatuses(): array
    {
        return array_filter(
            PublicFormWorkflow::contactStatuses(),
            fn (array $meta, int $status): bool => PublicFormWorkflow::canTransitionContact((int) $this->status, $status),
            ARRAY_FILTER_USE_BOTH
        );
    }
}
