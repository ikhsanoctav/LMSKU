<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'npm',
    'nip',
    'nidn',
    'role',
    'phone',
    'faculty',
    'department',
    'academic_title',
    'gender',
    'birth_place',
    'birth_date',
    'address',
    'bio',
    'siakad_status',
    'avatar',
    'password',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'birth_date' => 'date',
            'password' => 'hashed',
        ];
    }

    public function teachingCourses()
    {
        return $this->hasMany(Course::class, 'lecturer_id');
    }

    public function enrolledCourses()
    {
        return $this->belongsToMany(Course::class, 'course_enrollments', 'student_id', 'course_id')
            ->withPivot('siakad_krs_id', 'status')
            ->withTimestamps();
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class, 'student_id');
    }

    public function notificationReads(): HasMany
    {
        return $this->hasMany(NotificationRead::class);
    }

    public const ROLE_MAHASISWA = 'mahasiswa';

    public const ROLE_DOSEN = 'dosen';

    public const ROLE_TU = 'tu';

    public const ROLE_AKADEMIK = 'akademik';

    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLES = [
        self::ROLE_MAHASISWA => 'Mahasiswa',
        self::ROLE_DOSEN => 'Dosen',
        self::ROLE_TU => 'Tata Usaha (TU)',
        self::ROLE_AKADEMIK => 'Bagian Akademik (BAAK)',
        self::ROLE_SUPERADMIN => 'Super Admin',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = ['role_label'];

    public function isStudent(): bool
    {
        return $this->role === self::ROLE_MAHASISWA;
    }

    public function isLecturer(): bool
    {
        return in_array($this->role, [self::ROLE_DOSEN, 'lecturer']);
    }

    public function isTU(): bool
    {
        return $this->role === self::ROLE_TU;
    }

    public function isAcademic(): bool
    {
        return $this->role === self::ROLE_AKADEMIK;
    }

    public function isSuperAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_SUPERADMIN, 'admin']);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, [
            self::ROLE_SUPERADMIN,
            'admin',
            self::ROLE_AKADEMIK,
            self::ROLE_TU,
        ]);
    }

    public function canManageCourse(Course $course): bool
    {
        // Super Admin dan Staf Akademik (BAAK) memiliki hak supervisi kurikulum
        if ($this->isSuperAdmin() || $this->isAcademic()) {
            return true;
        }

        // Dosen Pengampu hanya berhak mengelola mata kuliah yang ditugaskan kepadanya
        return $this->isLecturer() && (int) $course->lecturer_id === (int) $this->id;
    }

    public function hasRole(string|array ...$roles): bool
    {
        $flattened = [];
        foreach ($roles as $role) {
            if (is_array($role)) {
                $flattened = array_merge($flattened, $role);
            } else {
                $flattened[] = $role;
            }
        }

        if (in_array(self::ROLE_SUPERADMIN, $flattened, true) && ! in_array('admin', $flattened, true)) {
            $flattened[] = 'admin';
        }

        return in_array($this->role, $flattened, true);
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_MAHASISWA => 'Mahasiswa',
            self::ROLE_DOSEN, 'lecturer' => 'Dosen',
            self::ROLE_TU => 'Tata Usaha (TU)',
            self::ROLE_AKADEMIK => 'Bagian Akademik (BAAK)',
            self::ROLE_SUPERADMIN, 'admin' => 'Super Admin',
            default => ucfirst((string) $this->role),
        };
    }
}
