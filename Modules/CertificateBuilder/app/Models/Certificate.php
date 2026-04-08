<?php

namespace Modules\CertificateBuilder\app\Models;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Certificate extends Model
{
    use HasFactory;

    protected $fillable = [
        'certificate_id',
        'student_id',
        'course_id',
        'template_id',
        'issue_type',
        'issue_date',
        'pdf_path',
        'status',
        'revoked_at',
        'revoked_reason',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'revoked_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id', 'id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id', 'id')->withTrashed();
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(CertificateTemplate::class, 'template_id', 'id');
    }
}

