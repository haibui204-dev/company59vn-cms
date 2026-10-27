<?php

namespace App\Models;

use App\Support\PublicFormWorkflow;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Formtuyendung extends Model
{
    use HasFactory;

    public const STATUS_NEW = PublicFormWorkflow::CANDIDATE_NEW;
    public const STATUS_REVIEWING = PublicFormWorkflow::CANDIDATE_REVIEWING;
    public const STATUS_INTERVIEWED = PublicFormWorkflow::CANDIDATE_INTERVIEWED;
    public const STATUS_REJECTED = PublicFormWorkflow::CANDIDATE_REJECTED;

    protected $table = 'formtuyendung';
    protected $primaryKey = 'formtuyendung_id';
    protected $fillable = [
        'recruitment_id',
        'fullname',
        'phone',
        'email',
        'position',
        'cv_file',
        'note',
        'status',
        'admin_note',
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

    public function recruitment()
    {
        return $this->belongsTo(Recruitment::class, 'recruitment_id', 'recruitment_id');
    }

    public function statusLabel(): string
    {
        return PublicFormWorkflow::candidateLabel((int) $this->status);
    }

    public function statusTone(): string
    {
        return PublicFormWorkflow::candidateTone((int) $this->status);
    }

    /**
     * @return array<int, array{label: string, tone: string}>
     */
    public function allowedStatuses(): array
    {
        return array_filter(
            PublicFormWorkflow::candidateStatuses(),
            fn (array $meta, int $status): bool => PublicFormWorkflow::canTransitionCandidate((int) $this->status, $status),
            ARRAY_FILTER_USE_BOTH
        );
    }
}
