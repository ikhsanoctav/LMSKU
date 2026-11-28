<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'session_number',
        'title',
        'description',
        'scheduled_at',
        'is_uts',
        'is_uas',
        'attendance_token',
        'attendance_open_until',
        'is_attendance_open',
        'siakad_bap_id',
        'siakad_synced_at',
        'sync_source',
    ];

    protected function casts(): array
    {
        return [
            'session_number' => 'integer',
            'scheduled_at' => 'date',
            'is_uts' => 'boolean',
            'is_uas' => 'boolean',
            'attendance_open_until' => 'datetime',
            'is_attendance_open' => 'boolean',
            'siakad_synced_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(CourseMaterial::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(SessionAttendance::class);
    }

    /**
     * Cek apakah sesi presensi mandiri mahasiswa sedang aktif dibuka.
     */
    public function isAttendanceActive(): bool
    {
        return (bool) ($this->is_attendance_open && $this->attendance_open_until && now()->lt($this->attendance_open_until));
    }
}
