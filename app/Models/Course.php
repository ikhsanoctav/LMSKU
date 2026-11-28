<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'class_code',
        'credits',
        'academic_year',
        'semester_type',
        'faculty',
        'department',
        'schedule_day',
        'schedule_time',
        'room',
        'lecturer_id',
        'siakad_class_id',
        'grade_status',
        'grade_submitted_at',
        'grade_approved_at',
        'grade_rejection_notes',
        'grade_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'credits' => 'integer',
            'grade_submitted_at' => 'datetime',
            'grade_approved_at' => 'datetime',
            'grade_synced_at' => 'datetime',
        ];
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_enrollments', 'course_id', 'student_id')
            ->withPivot('siakad_krs_id', 'status')
            ->withTimestamps();
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(CourseSession::class)->orderBy('session_number');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function submissions(): HasManyThrough
    {
        return $this->hasManyThrough(AssignmentSubmission::class, Assignment::class);
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(GradeSyncLog::class)->latest('synced_at');
    }
}
