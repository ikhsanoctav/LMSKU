<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'course_session_id',
        'title',
        'description',
        'due_date',
        'late_submission_deadline',
        'allowed_file_types',
        'max_file_size_mb',
        'weight_percentage',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'datetime',
            'late_submission_deadline' => 'datetime',
            'max_file_size_mb' => 'integer',
            'weight_percentage' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CourseSession::class, 'course_session_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }
}
