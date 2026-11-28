<script setup>
import { ref, computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

defineProps({
    isMobileOpen: {
        type: Boolean,
        default: false,
    },
    isCollapsed: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['close-mobile', 'toggle-collapse']);

const page = usePage();
const showGuideModal = ref(false);

const user = computed(() => page.props.auth?.user || {});
const isSuperAdmin = computed(() => user.value.role === 'superadmin' || user.value.role === 'admin');
const isAcademic = computed(() => user.value.role === 'akademik');
const isTU = computed(() => user.value.role === 'tu');
const isAdmin = computed(() => isSuperAdmin.value || isAcademic.value || isTU.value);
const isStudent = computed(() => user.value.role === 'mahasiswa');
const isLecturer = computed(() => user.value.role === 'dosen' || user.value.role === 'lecturer');

const roleBadge = computed(() => {
    switch (user.value.role) {
        case 'superadmin':
        case 'admin':
            return {
                label: 'Super Admin',
                short: 'SUPER',
                class: 'bg-purple-100 text-purple-900 border-purple-300',
                subBrand: 'Panel Super Admin • SIAKAD'
            };
        case 'akademik':
            return {
                label: 'Akademik (BAAK)',
                short: 'AKADEMIK',
                class: 'bg-sky-100 text-sky-900 border-sky-300',
                subBrand: 'Panel Biro Akademik • SIAKAD'
            };
        case 'tu':
            return {
                label: 'Tata Usaha (TU)',
                short: 'TU FAST',
                class: 'bg-emerald-100 text-emerald-900 border-emerald-300',
                subBrand: 'Panel Tata Usaha • SIAKAD'
            };
        case 'dosen':
        case 'lecturer':
            return {
                label: 'Dosen Pengampu',
                short: 'DOSEN',
                class: 'bg-red-100 text-red-900 border-red-300',
                subBrand: 'Modul Dosen • SIAKAD'
            };
        case 'mahasiswa':
        default:
            return {
                label: 'Mahasiswa',
                short: 'MHS',
                class: 'bg-indigo-100 text-indigo-900 border-indigo-300',
                subBrand: 'Portal Mahasiswa • SIAKAD'
            };
    }
});

// Active course id from page props if currently in course sub-pages
const activeCourseId = computed(() => {
    return page.props.course?.id || page.props.assignment?.course_id || (page.props.lecturer_courses?.[0]?.id ?? 1);
});

// List of courses from SIAKAD
const courses = computed(() => {
    if (isStudent.value) {
        return page.props.student_courses || [];
    }
    return page.props.lecturer_courses || [
        { id: 1, code: 'IF-301', name: 'Rekayasa Perangkat Lunak', class_code: 'IF-22-A', credits: 3 },
        { id: 2, code: 'IF-304', name: 'Pemrograman Web Lanjut', class_code: 'IF-22-B', credits: 3 },
        { id: 3, code: 'IF-402', name: 'Kecerdasan Buatan', class_code: 'IF-21-A', credits: 3 },
    ];
});

const isCourseActive = (courseId) => {
    return page.url.includes(`/courses/${courseId}`) || (page.props.assignment?.course_id === courseId);
};
</script>

<template>
    <!-- Mobile Backdrop -->
    <div
        v-if="isMobileOpen"
        class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-sm lg:hidden transition-opacity"
        @click="$emit('close-mobile')"
    ></div>

    <!-- Sidebar Container (Solid Surface Minimalist + Data Dense) -->
    <aside
        :class="[
            'fixed top-0 bottom-0 left-0 z-50 flex flex-col h-screen shrink-0 border-r border-slate-200 bg-white transition-all duration-300 ease-in-out lg:static font-sans overflow-hidden',
            isCollapsed ? 'lg:w-20' : 'lg:w-64',
            isMobileOpen ? 'w-64 translate-x-0 shadow-2xl' : '-translate-x-full lg:translate-x-0 lg:shadow-none',
        ]"
    >
        <!-- Sidebar Brand / Logo Header -->
        <div
            :class="[
                'shrink-0 flex h-20 items-center border-b border-slate-200 bg-white transition-all duration-300',
                isCollapsed ? 'justify-center px-2' : 'justify-between px-5'
            ]"
        >
            <Link :href="isAdmin ? route('admin.dashboard') : (isStudent ? route('student.dashboard') : route('lecturer.dashboard'))" class="flex items-center gap-3 min-w-0">
                <img
                    src="/images/logo-ukri.png"
                    alt="Logo UKRI"
                    class="h-10 w-10 shrink-0 object-contain drop-shadow"
                />
                <div v-if="!isCollapsed" class="flex flex-col min-w-0 transition-opacity duration-200">
                    <span class="text-lg font-black tracking-tight text-slate-900 truncate">
                        LMS<span class="text-red-700">KU</span>
                    </span>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 truncate">
                        {{ roleBadge.subBrand }}
                    </span>
                </div>
            </Link>

            <!-- Close button for mobile -->
            <button
                type="button"
                @click="$emit('close-mobile')"
                class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-red-700 lg:hidden"
                aria-label="Tutup Menu"
            >
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Semester & User Role Badge -->
        <div
            :class="[
                'shrink-0 border-b border-slate-200 bg-slate-50 transition-all duration-300',
                isCollapsed ? 'py-2 px-2 text-center' : 'px-4 py-2.5'
            ]"
        >
            <div v-if="!isCollapsed" class="flex items-center justify-between">
                <div class="flex items-center gap-1.5">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-700">T.A. 2025/2026 Genap</span>
                </div>
                <span
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-black border"
                    :class="roleBadge.class"
                >
                    {{ roleBadge.label }}
                </span>
            </div>
            <div v-else class="flex justify-center" :title="`T.A. 2025/2026 Genap • ${roleBadge.label}`">
                <span
                    class="px-1.5 py-0.5 rounded text-[9px] font-black border"
                    :class="roleBadge.class"
                >
                    {{ roleBadge.short }}
                </span>
            </div>
        </div>

        <!-- Navigation Links Container -->
        <div class="flex-1 overflow-y-auto px-2 sm:px-3 py-3 space-y-4">
            <!-- SECTION 1: UTAMA / OVERVIEW -->
            <div>
                <div
                    v-if="!isCollapsed"
                    class="mb-1.5 px-3 text-[10px] font-black uppercase tracking-wider text-slate-400"
                >
                    Utama
                </div>
                <div v-else class="my-1.5 border-t border-slate-100"></div>

                <nav class="space-y-1">
                    <!-- Admin / TU / BAAK View Navigation -->
                    <template v-if="isAdmin">
                        <!-- Dasbor -->
                        <Link
                            :href="route('admin.dashboard')"
                            :class="[
                                'group relative flex items-center rounded-xl text-xs font-bold transition',
                                isCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5',
                                route().current('admin.dashboard')
                                    ? 'bg-slate-900 text-white font-black shadow-sm'
                                    : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                            ]"
                            :title="isSuperAdmin ? 'Dasbor Admin' : (isAcademic ? 'Dasbor Akademik' : 'Dasbor Tata Usaha')"
                        >
                            <div class="flex items-center gap-3">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                </svg>
                                <span v-if="!isCollapsed" class="truncate">
                                    {{ isSuperAdmin ? 'Dasbor Admin' : (isAcademic ? 'Dasbor Akademik' : 'Dasbor Tata Usaha') }}
                                </span>
                            </div>

                            <div
                                v-if="isCollapsed"
                                class="absolute left-full ml-3 hidden rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white shadow-xl group-hover:flex z-50 whitespace-nowrap"
                            >
                                {{ isSuperAdmin ? 'Dasbor Admin' : (isAcademic ? 'Dasbor Akademik' : 'Dasbor Tata Usaha') }}
                            </div>
                        </Link>

                        <!-- Pengaturan Jadwal Sesuai SIAKAD (TU, Akademik, Superadmin) -->
                        <Link
                            :href="route('admin.schedules.index')"
                            :class="[
                                'group relative flex items-center rounded-xl text-xs font-bold transition',
                                isCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5',
                                route().current('admin.schedules.*')
                                    ? 'bg-slate-900 text-white font-black shadow-sm'
                                    : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                            ]"
                            title="Pengaturan Jadwal Sesuai SIAKAD"
                        >
                            <div class="flex items-center gap-3">
                                <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span v-if="!isCollapsed" class="truncate">Jadwal Kuliah SIAKAD</span>
                            </div>

                            <div
                                v-if="isCollapsed"
                                class="absolute left-full ml-3 hidden rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white shadow-xl group-hover:flex z-50 whitespace-nowrap"
                            >
                                Jadwal Kuliah SIAKAD
                            </div>
                        </Link>

                        <!-- Input Mahasiswa & Kelola Roster (TU, Akademik, Superadmin) -->
                        <Link
                            :href="route('admin.rosters.index')"
                            :class="[
                                'group relative flex items-center rounded-xl text-xs font-bold transition',
                                isCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5',
                                route().current('admin.rosters.*')
                                    ? 'bg-slate-900 text-white font-black shadow-sm'
                                    : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                            ]"
                            title="Roster & Input Mahasiswa Baru"
                        >
                            <div class="flex items-center gap-3">
                                <svg class="h-4 w-4 shrink-0 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                <span v-if="!isCollapsed" class="truncate">Roster &amp; Input Mahasiswa</span>
                            </div>

                            <div
                                v-if="isCollapsed"
                                class="absolute left-full ml-3 hidden rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white shadow-xl group-hover:flex z-50 whitespace-nowrap"
                            >
                                Roster &amp; Input Mahasiswa
                            </div>
                        </Link>

                        <!-- Monitoring Akademik 16 Pertemuan (Akademik & Superadmin) -->
                        <Link
                            v-if="isAcademic || isSuperAdmin"
                            :href="route('admin.monitoring.index')"
                            :class="[
                                'group relative flex items-center rounded-xl text-xs font-bold transition',
                                isCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5',
                                route().current('admin.monitoring.*')
                                    ? 'bg-slate-900 text-white font-black shadow-sm'
                                    : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                            ]"
                            title="Monitoring Akademik 16 Pertemuan"
                        >
                            <div class="flex items-center gap-3">
                                <svg class="h-4 w-4 shrink-0 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                                <span v-if="!isCollapsed" class="truncate">Monitoring Perkuliahan</span>
                            </div>

                            <div
                                v-if="isCollapsed"
                                class="absolute left-full ml-3 hidden rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white shadow-xl group-hover:flex z-50 whitespace-nowrap"
                            >
                                Monitoring Perkuliahan
                            </div>
                        </Link>

                        <!-- Manajemen Pengguna & 5 Role (Khusus Super Admin) -->
                        <Link
                            v-if="isSuperAdmin"
                            :href="route('admin.users.index')"
                            :class="[
                                'group relative flex items-center rounded-xl text-xs font-bold transition',
                                isCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5',
                                route().current('admin.users.*')
                                    ? 'bg-slate-900 text-white font-black shadow-sm'
                                    : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                            ]"
                            title="Manajemen 5 Role & Pengguna"
                        >
                            <div class="flex items-center gap-3">
                                <svg class="h-4 w-4 shrink-0 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                <span v-if="!isCollapsed" class="truncate">Pengguna &amp; 5 Role</span>
                            </div>

                            <div
                                v-if="isCollapsed"
                                class="absolute left-full ml-3 hidden rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white shadow-xl group-hover:flex z-50 whitespace-nowrap"
                            >
                                Pengguna &amp; 5 Role
                            </div>
                        </Link>

                        <!-- Master Kelembagaan: Fakultas, Program Studi & Dosen (Superadmin & Akademik) -->
                        <Link
                            v-if="isAcademic || isSuperAdmin"
                            :href="route('admin.institutions.index')"
                            :class="[
                                'group relative flex items-center rounded-xl text-xs font-bold transition',
                                isCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5',
                                route().current('admin.institutions.*')
                                    ? 'bg-slate-900 text-white font-black shadow-sm'
                                    : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                            ]"
                            title="Master Data Fakultas, Program Studi & Dosen"
                        >
                            <div class="flex items-center gap-3">
                                <svg class="h-4 w-4 shrink-0 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                                <span v-if="!isCollapsed" class="truncate">Fakultas &amp; Prodi</span>
                            </div>

                            <div
                                v-if="isCollapsed"
                                class="absolute left-full ml-3 hidden rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white shadow-xl group-hover:flex z-50 whitespace-nowrap"
                            >
                                Fakultas &amp; Prodi
                            </div>
                        </Link>

                        <!-- Provisioning Kelas & Roster (Akademik & Superadmin) -->
                        <Link
                            v-if="isAcademic || isSuperAdmin"
                            :href="route('admin.provisioning')"
                            :class="[
                                'group relative flex items-center rounded-xl text-xs font-bold transition',
                                isCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5',
                                route().current('admin.provisioning')
                                    ? 'bg-slate-900 text-white font-black shadow-sm'
                                    : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                            ]"
                            title="Automated Provisioning"
                        >
                            <div class="flex items-center gap-3">
                                <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span v-if="!isCollapsed" class="truncate">Provisioning SIAKAD</span>
                            </div>

                            <div
                                v-if="isCollapsed"
                                class="absolute left-full ml-3 hidden rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white shadow-xl group-hover:flex z-50 whitespace-nowrap"
                            >
                                Provisioning SIAKAD
                            </div>
                        </Link>

                        <!-- Log Integrasi SIAKAD (Akademik & Superadmin) -->
                        <Link
                            v-if="isAcademic || isSuperAdmin"
                            :href="route('admin.sync-logs')"
                            :class="[
                                'group relative flex items-center rounded-xl text-xs font-bold transition',
                                isCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5',
                                route().current('admin.sync-logs')
                                    ? 'bg-slate-900 text-white font-black shadow-sm'
                                    : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                            ]"
                            title="Log Integrasi SIAKAD"
                        >
                            <div class="flex items-center gap-3">
                                <svg class="h-4 w-4 shrink-0 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span v-if="!isCollapsed" class="truncate">Log Integrasi SIAKAD</span>
                            </div>

                            <div
                                v-if="isCollapsed"
                                class="absolute left-full ml-3 hidden rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white shadow-xl group-hover:flex z-50 whitespace-nowrap"
                            >
                                Log Integrasi SIAKAD
                            </div>
                        </Link>

                        <!-- Supervisi Modul Dosen & Mahasiswa (Khusus Superadmin) -->
                        <div v-if="isSuperAdmin" class="pt-3 mt-3 border-t border-slate-100">
                            <div v-if="!isCollapsed" class="px-3 mb-1.5 text-[9px] font-black uppercase tracking-wider text-purple-700">
                                Supervisi Super Admin
                            </div>
                            <Link
                                :href="route('lecturer.dashboard')"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 hover:bg-red-50 hover:text-red-700 transition"
                            >
                                <span class="text-sm">👨‍🏫</span>
                                <span v-if="!isCollapsed" class="truncate">Buka Modul Dosen</span>
                            </Link>
                            <Link
                                :href="route('student.dashboard')"
                                class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 transition"
                            >
                                <span class="text-sm">🎓</span>
                                <span v-if="!isCollapsed" class="truncate">Buka Portal Mahasiswa</span>
                            </Link>
                        </div>
                    </template>

                    <!-- Student View Navigation -->
                    <template v-else-if="isStudent">
                        <Link
                            :href="route('student.dashboard')"
                            :class="[
                                'group relative flex items-center rounded-xl text-xs font-bold transition',
                                isCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5',
                                route().current('student.dashboard')
                                    ? 'bg-slate-900 text-white font-black shadow-sm'
                                    : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                            ]"
                            title="Dasbor Mahasiswa"
                        >
                            <div class="flex items-center gap-3">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                </svg>
                                <span v-if="!isCollapsed" class="truncate">Dasbor Mahasiswa</span>
                            </div>

                            <div
                                v-if="isCollapsed"
                                class="absolute left-full ml-3 hidden rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white shadow-xl group-hover:flex z-50 whitespace-nowrap"
                            >
                                Dasbor Mahasiswa
                            </div>
                        </Link>
                    </template>

                    <!-- Lecturer View Navigation -->
                    <template v-else>
                        <!-- Dasbor Pengampu -->
                        <Link
                            :href="route('lecturer.dashboard')"
                            :class="[
                                'group relative flex items-center rounded-xl text-xs font-bold transition',
                                isCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5',
                                route().current('lecturer.dashboard')
                                    ? 'bg-slate-900 text-white font-black shadow-sm'
                                    : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                            ]"
                            title="Dasbor Pengampu"
                        >
                            <div class="flex items-center gap-3">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                </svg>
                                <span v-if="!isCollapsed" class="truncate">Dasbor Pengampu</span>
                            </div>

                            <div
                                v-if="isCollapsed"
                                class="absolute left-full ml-3 hidden rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white shadow-xl group-hover:flex z-50 whitespace-nowrap"
                            >
                                Dasbor Pengampu
                            </div>
                        </Link>

                        <!-- Ruang Koreksi Cepat -->
                        <Link
                            :href="route('lecturer.assignments.grade', 1)"
                            :class="[
                                'group relative flex items-center rounded-xl text-xs font-bold transition',
                                isCollapsed ? 'justify-center p-3' : 'justify-between px-3 py-2.5',
                                route().current('lecturer.assignments.grade')
                                    ? 'bg-slate-900 text-white font-black shadow-sm'
                                    : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                            ]"
                            title="Ruang Koreksi & Penilaian"
                        >
                            <div class="flex items-center gap-3">
                                <svg class="h-4 w-4 shrink-0 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                </svg>
                                <span v-if="!isCollapsed" class="truncate">Ruang Koreksi</span>
                            </div>
                            <span
                                v-if="!isCollapsed"
                                class="rounded-full bg-red-100 text-red-800 border border-red-200 px-1.5 py-0.2 text-[10px] font-black"
                            >
                                Live
                            </span>

                            <div
                                v-if="isCollapsed"
                                class="absolute left-full ml-3 hidden rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white shadow-xl group-hover:flex z-50 whitespace-nowrap"
                            >
                                Ruang Koreksi & Penilaian
                            </div>
                        </Link>
                    </template>
                </nav>
            </div>

            <!-- SECTION 2: MATA KULIAH DIAMPU (PROVISIONING SIAKAD) -->
            <div>
                <div
                    v-if="!isCollapsed"
                    class="mb-1.5 flex items-center justify-between px-3 text-[10px] font-black uppercase tracking-wider text-slate-400"
                >
                    <span>{{ isAdmin ? 'Kelas Terbit SIAKAD' : (isStudent ? 'Mata Kuliah KRS' : 'Mata Kuliah Diampu') }}</span>
                    <span class="rounded bg-slate-100 px-1 py-0.5 text-[9px] text-slate-600 border border-slate-200">
                        {{ courses.length }} Kelas
                    </span>
                </div>
                <div v-else class="my-1.5 border-t border-slate-100"></div>

                <nav class="space-y-1">
                    <div
                        v-for="course in courses"
                        :key="course.id"
                        class="space-y-1"
                    >
                        <!-- Course Header Link -->
                        <Link
                            :href="isStudent ? route('student.courses.show', course.id) : route('lecturer.courses.show', course.id)"
                            :class="[
                                'group relative flex items-center rounded-xl transition',
                                isCollapsed
                                    ? (isCourseActive(course.id)
                                        ? 'justify-center p-1.5 bg-red-50 border border-red-200'
                                        : 'justify-center p-1.5 hover:bg-slate-100 border border-transparent')
                                    : (isCourseActive(course.id)
                                        ? 'justify-between px-3 py-2 text-xs font-bold bg-red-50 text-red-900 border border-red-200'
                                        : 'justify-between px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 hover:text-slate-900 border border-transparent')
                            ]"
                            :title="course.code + ' - ' + course.name"
                        >
                            <!-- Collapsed Mode Content -->
                            <template v-if="isCollapsed">
                                <span
                                    :class="[
                                        'px-2 py-1 rounded-lg text-[10px] font-mono font-black tracking-tight text-center leading-none transition shrink-0',
                                        isCourseActive(course.id)
                                            ? 'bg-red-700 text-white shadow-xs'
                                            : 'bg-slate-800 text-slate-100 group-hover:bg-slate-900'
                                    ]"
                                >
                                    {{ course.code }}
                                </span>
                            </template>

                            <!-- Expanded Mode Content -->
                            <template v-else>
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span
                                        :class="[
                                            'rounded text-[10px] font-mono font-black px-1.5 py-0.5 shrink-0 transition',
                                            isCourseActive(course.id) ? 'bg-red-700 text-white' : 'bg-slate-800 text-white'
                                        ]"
                                    >
                                        {{ course.code }}
                                    </span>
                                    <span class="truncate text-xs font-bold" :class="isCourseActive(course.id) ? 'text-red-950 font-black' : 'text-slate-800'">
                                        {{ course.name }}
                                    </span>
                                </div>
                                <span
                                    class="text-[10px] font-mono shrink-0 font-bold"
                                    :class="isCourseActive(course.id) ? 'text-red-600' : 'text-slate-400'"
                                >
                                    {{ course.class_code || course.class_name }}
                                </span>
                            </template>

                            <!-- Tooltip on Collapsed -->
                            <div
                                v-if="isCollapsed"
                                class="absolute left-full ml-3 hidden flex-col rounded-xl bg-slate-900 px-3 py-2 text-xs text-white shadow-2xl group-hover:flex z-50 whitespace-nowrap border border-slate-700 pointer-events-none"
                            >
                                <div class="flex items-center gap-2">
                                    <span class="font-black text-red-400 font-mono tracking-tight">{{ course.code }}</span>
                                    <span v-if="course.class_code || course.class_name" class="rounded bg-slate-800 px-1.5 py-0.5 text-[10px] text-slate-300 font-mono border border-slate-700">
                                        Kelas {{ course.class_code || course.class_name }}
                                    </span>
                                </div>
                                <span class="text-slate-200 text-xs mt-0.5 font-medium max-w-xs truncate">{{ course.name }}</span>
                            </div>
                        </Link>

                        <!-- Sub-menu for Active Course (Only shown when expanded and active) -->
                        <div
                            v-if="!isCollapsed && isCourseActive(course.id)"
                            class="ml-4 pl-3 border-l-2 border-red-200 space-y-1 py-1"
                        >
                            <!-- Student Active Sub-menu -->
                            <template v-if="isStudent">
                                <Link
                                    :href="route('student.courses.show', course.id)"
                                    :class="[
                                        'flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs transition',
                                        route().current('student.courses.show', course.id)
                                            ? 'bg-slate-900 text-white font-black'
                                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-semibold'
                                    ]"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                    <span>Ruang Belajar 16 Sesi</span>
                                </Link>
                            </template>

                            <!-- Lecturer Active Sub-menu -->
                            <template v-else>
                                <Link
                                    :href="route('lecturer.courses.show', course.id)"
                                    :class="[
                                        'flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs transition',
                                        route().current('lecturer.courses.show', course.id)
                                            ? 'bg-slate-900 text-white font-black'
                                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-semibold'
                                    ]"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                    <span>Silabus 16 Sesi</span>
                                </Link>

                                <Link
                                    :href="route('lecturer.courses.assignments', course.id)"
                                    :class="[
                                        'flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs transition',
                                        route().current('lecturer.courses.assignments', course.id)
                                            ? 'bg-slate-900 text-white font-black'
                                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-semibold'
                                    ]"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Penugasan & Tugas</span>
                                </Link>

                                <Link
                                    :href="route('lecturer.courses.gradebook', course.id)"
                                    :class="[
                                        'flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs transition',
                                        route().current('lecturer.courses.gradebook', course.id)
                                            ? 'bg-slate-900 text-white font-black'
                                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-semibold'
                                    ]"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Buku Nilai &amp; SIAKAD</span>
                                </Link>
                            </template>
                        </div>
                    </div>
                </nav>
            </div>



            <!-- SECTION 4: BANTUAN & PENGATURAN -->
            <div>
                <div
                    v-if="!isCollapsed"
                    class="mb-1.5 px-3 text-[10px] font-black uppercase tracking-wider text-slate-400"
                >
                    Sistem &amp; Bantuan
                </div>
                <div v-else class="my-1.5 border-t border-slate-100"></div>

                <div class="space-y-1 text-xs font-bold text-slate-700">
                    <button
                        type="button"
                        @click="showGuideModal = true"
                        :class="[
                            'group relative w-full flex items-center rounded-xl transition text-left',
                            isCollapsed ? 'justify-center p-3 hover:bg-slate-100' : 'gap-3 px-3 py-2.5 hover:bg-slate-100',
                        ]"
                        title="Panduan Dosen LMS"
                    >
                        <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                        <span v-if="!isCollapsed" class="truncate">Panduan Modul Dosen</span>

                        <!-- Tooltip on Collapsed -->
                        <div
                            v-if="isCollapsed"
                            class="absolute left-full ml-3 hidden rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white shadow-xl group-hover:flex z-50 whitespace-nowrap"
                        >
                            Panduan Modul Dosen
                        </div>
                    </button>

                    <Link
                        :href="route('profile.edit')"
                        :class="[
                            'group relative flex items-center rounded-xl transition',
                            isCollapsed
                                ? 'justify-center p-3 hover:bg-slate-100 text-slate-700'
                                : 'gap-3 px-3 py-2.5 hover:bg-slate-100',
                            route().current('profile.edit') ? 'bg-slate-100 text-slate-900 font-black' : ''
                        ]"
                        title="Pengaturan Profil"
                    >
                        <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span v-if="!isCollapsed" class="truncate">Pengaturan Akun</span>

                        <!-- Tooltip on Collapsed -->
                        <div
                            v-if="isCollapsed"
                            class="absolute left-full ml-3 hidden rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white shadow-xl group-hover:flex z-50 whitespace-nowrap"
                        >
                            Pengaturan Akun
                        </div>
                    </Link>

                    <a
                        href="https://wa.me/6287779723709?text=Halo%20Helpdesk%20LMS%20UKRI%2C%20saya%20butuh%20bantuan"
                        target="_blank"
                        rel="noopener noreferrer"
                        :class="[
                            'group relative flex items-center rounded-xl transition text-slate-700 hover:text-red-700',
                            isCollapsed
                                ? 'justify-center p-3 hover:bg-red-50/70'
                                : 'gap-3 px-3 py-2.5 hover:bg-red-50/70',
                        ]"
                        title="Pusat Bantuan & Helpdesk LMS UKRI (WhatsApp)"
                    >
                        <svg class="h-4 w-4 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <span v-if="!isCollapsed" class="truncate font-bold">Pusat Bantuan</span>
                        <span v-if="!isCollapsed" class="ml-auto text-[10px] font-bold text-emerald-700 bg-emerald-100 px-1.5 py-0.5 rounded">WA</span>

                        <!-- Tooltip on Collapsed -->
                        <div
                            v-if="isCollapsed"
                            class="absolute left-full ml-3 hidden rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white shadow-xl group-hover:flex z-50 whitespace-nowrap"
                        >
                            Pusat Bantuan (WhatsApp)
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <!-- Sidebar Footer / User Profile Card -->
        <div
            :class="[
                'shrink-0 border-t border-slate-200 bg-slate-50 transition-all duration-300',
                isCollapsed ? 'p-3 flex justify-center' : 'p-3.5'
            ]"
        >
            <div
                :class="[
                    'group relative flex items-center gap-3',
                    isCollapsed ? 'justify-center' : ''
                ]"
            >
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-red-700 text-xs font-black text-white shadow-sm">
                    {{ $page.props.auth.user.name.charAt(0) }}
                </div>
                <div v-if="!isCollapsed" class="min-w-0 flex-1">
                    <p class="truncate text-xs font-black text-slate-900 leading-tight">
                        {{ $page.props.auth.user.name }}
                    </p>
                    <p class="truncate text-[10px] font-mono text-slate-500 mt-0.5">
                        NIP: {{ $page.props.auth.user.nip || '-' }}
                    </p>
                </div>

                <!-- Collapsed Tooltip -->
                <div
                    v-if="isCollapsed"
                    class="absolute left-full ml-3 hidden flex-col rounded-lg bg-slate-900 px-3 py-1.5 text-xs text-white shadow-xl group-hover:flex z-50 whitespace-nowrap"
                >
                    <span class="font-bold">{{ $page.props.auth.user.name }}</span>
                    <span class="text-[10px] text-slate-400 font-mono">NIP: {{ $page.props.auth.user.nip || '-' }}</span>
                </div>
            </div>
        </div>



        <!-- Lecturer Guide Modal -->
        <div
            v-if="showGuideModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
        >
            <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h3 class="text-sm font-black text-slate-900">Panduan Modul Dosen LMS UKRI</h3>
                    <button
                        type="button"
                        @click="showGuideModal = false"
                        class="text-slate-400 hover:text-slate-700"
                    >
                        ✕
                    </button>
                </div>

                <div class="mt-4 space-y-3 text-xs text-slate-700">
                    <div class="p-3 rounded-xl bg-red-50 border border-red-200">
                        <p class="font-black text-red-900">1. Alur Sinkronisasi SIAKAD</p>
                        <p class="text-[11px] text-red-700 mt-0.5">
                            Semua kelas dan mahasiswa disediakan otomatis dari KRS SIAKAD. Anda tidak perlu mendaftarkan mahasiswa secara manual.
                        </p>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <p class="font-black text-slate-900">2. Silabus 16 Pertemuan</p>
                        <p class="text-[11px] text-slate-600 mt-0.5">
                            Pertemuan 8 merupakan slot Ujian Tengah Semester (UTS), dan Pertemuan 16 merupakan Ujian Akhir Semester (UAS).
                        </p>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <p class="font-black text-slate-900">3. Ruang Koreksi &amp; Nilai</p>
                        <p class="text-[11px] text-slate-600 mt-0.5">
                            Periksa berkas tugas PDF secara langsung di layar tanpa mengunduh, berikan nilai 0–100 dan umpan balik, lalu kirim ke SIAKAD sekali klik.
                        </p>
                    </div>
                </div>

                <div class="mt-5 flex justify-end">
                    <button
                        type="button"
                        @click="showGuideModal = false"
                        class="rounded-xl bg-red-700 px-4 py-2 text-xs font-bold text-white hover:bg-red-800 transition"
                    >
                        Saya Mengerti
                    </button>
                </div>
            </div>
        </div>
    </aside>
</template>
