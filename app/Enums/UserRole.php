<?php

namespace App\Enums;

enum UserRole: string
{
    case Mahasiswa = 'mahasiswa';
    case Dosen = 'dosen';
    case TU = 'tu';
    case Akademik = 'akademik';
    case SuperAdmin = 'superadmin';

    public function label(): string
    {
        return match ($this) {
            self::Mahasiswa => 'Mahasiswa',
            self::Dosen => 'Dosen',
            self::TU => 'Tata Usaha (TU)',
            self::Akademik => 'Bagian Akademik (BAAK)',
            self::SuperAdmin => 'Super Admin',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Mahasiswa => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            self::Dosen => 'bg-red-100 text-red-800 border-red-200',
            self::TU => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::Akademik => 'bg-sky-100 text-sky-800 border-sky-200',
            self::SuperAdmin => 'bg-purple-100 text-purple-800 border-purple-200',
        };
    }
}
