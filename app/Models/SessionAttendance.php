<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionAttendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_session_id',
        'student_id',
        'status', // hadir, sakit, izin, alpa
        'siakad_attendance_id',
        'check_in_at',
        'notes',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'check_in_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CourseSession::class, 'course_session_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
