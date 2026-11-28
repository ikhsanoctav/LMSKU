<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseMaterial extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_session_id',
        'title',
        'description',
        'type',
        'file_path',
        'file_name',
        'file_size_bytes',
        'file_ext',
        'video_url',
        'visibility',
        'scheduled_at',
    ];

    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'scheduled_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CourseSession::class, 'course_session_id');
    }
}
