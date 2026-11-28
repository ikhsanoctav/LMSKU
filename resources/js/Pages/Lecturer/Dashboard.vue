<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AddSessionModal from '@/Components/AddSessionModal.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    courses: {
        type: Array,
        required: true,
    },
    pendingSubmissions: {
        type: Array,
        default: () => [],
    },
    recentSyncLogs: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        required: true,
    },
});

const coursesContainerRef = ref(null);

const isAddSessionModalOpen = ref(false);
const selectedCourseForModal = ref(null);

const openAddSessionModal = (course) => {
    selectedCourseForModal.value = course;
    isAddSessionModalOpen.value = true;
};

const scrollCourses = (direction) => {
    if (coursesContainerRef.value) {
        const card = coursesContainerRef.value.querySelector('.snap-start');
        const cardWidth = card ? card.offsetWidth + 24 : 400;
        coursesContainerRef.value.scrollBy({
            left: direction === 'left' ? -cardWidth : cardWidth,
            behavior: 'smooth',
        });
    }
};

const daysList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const indonesianDays = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const todayDayName = indonesianDays[new Date().getDay()] || 'Senin';

const allSchedules = computed(() => {
    return (props.courses || []).map(course => ({
        day: course.schedule_day || 'Senin',
        time: course.schedule_time || '08:00 - 10:30 WIB',
        room: course.room || 'Ruang Perkuliahan UKRI',
        code: course.code,
        name: course.name,
        class_code: course.class_code,
        credits: course.credits,
        students_count: course.students_count || 0,
        status: 'Terjadwal',
        course_id: course.id,
    }));
});

const daysWithClasses = computed(() => allSchedules.value.map(c => c.day));
const defaultDay = computed(() => {
    if (daysWithClasses.value.includes(todayDayName)) {
        return todayDayName;
    }
    return daysWithClasses.value[0] || (daysList.includes(todayDayName) ? todayDayName : 'Senin');
});

const selectedDay = ref(defaultDay.value);

const currentDaySchedules = computed(() => {
    return allSchedules.value.filter(s => s.day === selectedDay.value);
});
</script>

<template>
    <Head title="Dasbor Pengampu - LMS UKRI" />

    <AuthenticatedLayout>
        <!-- Page Header (Solid Surface Minimalist) -->
        <div class="mb-6">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-b border-slate-200 pb-5">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded text-xs font-bold bg-slate-900 text-white tracking-wide">
                            PORTAL DOSEN
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                            Terhubung SIAKAD Gateway
                        </span>
                        <span class="text-xs font-semibold text-slate-500">
                            Semester {{ stats.semester_type }} {{ stats.academic_year }}
                        </span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                        Dasbor Pengampu Perkuliahan
                    </h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Kelola silabus 16 pertemuan, modul ajar, koreksi tugas inline preview, dan pengesahan nilai ke SIAKAD.
                    </p>
                </div>

                <!-- SIAKAD Attendance Reminder Badge -->
                <div class="flex items-center gap-3">
                    <div class="rounded-xl border border-indigo-200 bg-indigo-50/70 px-4 py-2 text-right">
                        <span class="block text-[10px] font-black uppercase tracking-wider text-indigo-700">Integrasi Kehadiran</span>
                        <span class="text-xs font-bold text-slate-800">Presensi Harian Terkelola di SIAKAD</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats Cards (High Contrast Solid Surface) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
            <!-- Stat 1: Kelas Diampu -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between text-slate-500 mb-2">
                        <span class="text-xs font-black uppercase tracking-wider">Kelas Diampu</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-slate-100 text-slate-700 font-bold">
                            📚
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-black text-slate-900">{{ stats.total_courses }}</span>
                        <span class="text-xs font-bold text-slate-500">Kelas Aktif</span>
                    </div>
                </div>
                <p class="text-xs text-slate-500 mt-3 pt-3 border-t border-slate-100">Provisioning otomatis dari SIAKAD</p>
            </div>

            <!-- Stat 2: Total Mahasiswa KRS -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between text-slate-500 mb-2">
                        <span class="text-xs font-black uppercase tracking-wider">Mahasiswa KRS</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-slate-100 text-slate-700 font-bold">
                            👥
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-black text-slate-900">{{ stats.total_students }}</span>
                        <span class="text-xs font-bold text-slate-500">Mahasiswa Terdaftar</span>
                    </div>
                </div>
                <p class="text-xs text-slate-500 mt-3 pt-3 border-t border-slate-100">Sinkron data rencana studi valid</p>
            </div>

            <!-- Stat 3: Menunggu Penilaian -->
            <div
                class="bg-white p-5 rounded-2xl border shadow-sm flex flex-col justify-between"
                :class="stats.pending_grading > 0 ? 'border-red-300 bg-red-50/20 ring-1 ring-red-200' : 'border-slate-200'"
            >
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span
                            class="text-xs font-black uppercase tracking-wider"
                            :class="stats.pending_grading > 0 ? 'text-red-700' : 'text-slate-500'"
                        >
                            Perlu Dikoreksi
                        </span>
                        <span
                            class="flex h-8 w-8 items-center justify-center rounded-xl font-bold"
                            :class="stats.pending_grading > 0 ? 'bg-red-100 text-red-700' : 'bg-slate-100 text-slate-700'"
                        >
                            ✏️
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span
                            class="text-3xl font-black"
                            :class="stats.pending_grading > 0 ? 'text-red-700' : 'text-slate-900'"
                        >
                            {{ stats.pending_grading }}
                        </span>
                        <span class="text-xs font-bold text-slate-500">Submisi Menunggu</span>
                    </div>
                </div>
                <p class="text-xs text-slate-500 mt-3 pt-3 border-t border-slate-100">Koreksi langsung di browser (PDF viewer)</p>
            </div>

            <!-- Stat 4: Submisi Masuk -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between text-slate-500 mb-2">
                        <span class="text-xs font-black uppercase tracking-wider">Total Tugas Masuk</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-slate-100 text-slate-700 font-bold">
                            📑
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-black text-slate-900">{{ stats.total_submissions }}</span>
                        <span class="text-xs font-bold text-slate-500">Berkas Tugas</span>
                    </div>
                </div>
                <p class="text-xs text-slate-500 mt-3 pt-3 border-t border-slate-100">Diverifikasi sistem LMS UKRI</p>
            </div>
        </div>

        <!-- Section: Daftar Kelas Pengampu (Hasil Provisioning SIAKAD) -->
        <div class="mb-10">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-lg font-black text-slate-900 tracking-tight">
                        Daftar Kelas Perkuliahan Semester Berjalan
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Dosen tidak perlu membuat kelas manual. Data mata kuliah disinkronkan langsung dari SIAKAD BAAK UKRI.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <!-- Horizontal Scroll Controls (Visible when courses > 3) -->
                    <div v-if="courses.length > 3" class="flex items-center gap-1.5 mr-1">
                        <span class="hidden md:inline-block text-[11px] font-bold text-slate-400 mr-1">
                            Geser Kelas ({{ courses.length }})
                        </span>
                        <button
                            type="button"
                            @click="scrollCourses('left')"
                            class="h-8 w-8 rounded-xl border border-slate-200 bg-white text-slate-700 hover:border-red-300 hover:bg-red-50 hover:text-red-700 transition flex items-center justify-center shadow-sm"
                            title="Geser ke kiri"
                            aria-label="Geser ke kiri"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            @click="scrollCourses('right')"
                            class="h-8 w-8 rounded-xl border border-slate-200 bg-white text-slate-700 hover:border-red-300 hover:bg-red-50 hover:text-red-700 transition flex items-center justify-center shadow-sm"
                            title="Geser ke kanan"
                            aria-label="Geser ke kanan"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>

                    <span class="self-start sm:self-auto inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-slate-100 border border-slate-200 text-xs font-bold text-slate-700">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        Auto-Provisioned SIAKAD
                    </span>
                </div>
            </div>

            <!-- Course Cards Horizontal Scroll Container (Smooth Snap-X with Custom Scrollbar) -->
            <div
                ref="coursesContainerRef"
                class="flex gap-6 overflow-x-auto pb-4 pt-1 snap-x snap-mandatory scroll-smooth"
                style="scrollbar-width: thin; scrollbar-color: #cbd5e1 transparent;"
            >
                <div
                    v-for="course in courses"
                    :key="course.id"
                    class="w-[340px] sm:w-[380px] lg:w-[420px] xl:w-[calc(33.333%-1.05rem)] shrink-0 snap-start bg-white rounded-2xl border border-slate-200 shadow-sm hover:border-slate-400 hover:shadow-md transition-all flex flex-col justify-between overflow-hidden"
                >
                    <!-- Top Course Badge & Info -->
                    <div class="p-6">
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-mono text-xs font-black tracking-wider shadow-sm">
                                {{ course.code }}
                            </span>
                            <div class="flex items-center gap-1.5">
                                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                    Kelas {{ course.class_code }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-red-50 text-red-700 border border-red-200">
                                    {{ course.credits }} SKS
                                </span>
                            </div>
                        </div>

                        <h3 class="text-lg font-black text-slate-900 leading-snug">
                            {{ course.name }}
                        </h3>
                        <p class="text-xs font-medium text-slate-500 mt-1">
                            {{ course.faculty }} &bull; {{ course.department }}
                        </p>

                        <!-- Schedule & Room -->
                        <div class="mt-4 pt-4 border-t border-slate-100 space-y-2 text-xs text-slate-700">
                            <div class="flex items-center gap-2">
                                <span class="text-slate-400">📅</span>
                                <span class="font-bold">{{ course.schedule_day }}, {{ course.schedule_time }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-slate-400">📍</span>
                                <span>{{ course.room }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-slate-400">🔗</span>
                                <span class="font-mono text-[11px] text-slate-500">ID SIAKAD: {{ course.siakad_class_id }}</span>
                            </div>
                        </div>

                        <!-- Class Progress & Status Badges -->
                        <div class="mt-5 grid grid-cols-3 gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 text-center">
                            <div>
                                <span class="block text-[11px] font-bold text-slate-400 uppercase">Mahasiswa</span>
                                <span class="text-sm font-black text-slate-900">{{ course.students_count }}</span>
                            </div>
                            <div>
                                <span class="block text-[11px] font-bold text-slate-400 uppercase">Pertemuan</span>
                                <span class="text-sm font-black text-slate-900">{{ course.sessions_count || 16 }} Sesi</span>
                            </div>
                            <div>
                                <span class="block text-[11px] font-bold uppercase" :class="course.pending_grading_count > 0 ? 'text-red-600' : 'text-slate-400'">
                                    Koreksi
                                </span>
                                <span class="text-sm font-black" :class="course.pending_grading_count > 0 ? 'text-red-700' : 'text-slate-900'">
                                    {{ course.pending_grading_count }} Menunggu
                                </span>
                            </div>
                        </div>

                        <!-- SIAKAD Grade Status -->
                        <div class="mt-4 flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-500">Status Nilai:</span>
                            <span
                                v-if="course.grade_status === 'synced'"
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300"
                            >
                                ✓ Tersinkron SIAKAD
                            </span>
                            <span
                                v-else-if="course.grade_status === 'approved'"
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-300"
                            >
                                ✅ Disetujui BAAK
                            </span>
                            <span
                                v-else-if="course.grade_status === 'submitted'"
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-blue-100 text-blue-800 border border-blue-300"
                            >
                                ⏳ Menunggu BAAK
                            </span>
                            <span
                                v-else-if="course.grade_status === 'rejected'"
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-300"
                            >
                                ❌ Perlu Revisi
                            </span>
                            <span
                                v-else-if="course.grade_status === 'locked'"
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300"
                            >
                                🔒 Terkunci (Siap Kirim)
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200"
                            >
                                ✏️ Draf Penilaian
                            </span>
                        </div>
                    </div>

                    <!-- Bottom Action Buttons (Solid Surface) -->
                    <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-col gap-2">
                        <!-- Tombol Tambah Pertemuan Baru -->
                        <button
                            type="button"
                            @click="openAddSessionModal(course)"
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-black text-xs uppercase tracking-wider transition shadow-sm"
                        >
                            <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>+ Tambah Pertemuan &amp; Materi</span>
                        </button>

                        <Link
                            :href="route('lecturer.courses.show', course.id)"
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-red-700 hover:bg-red-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                            <span>Course Builder ({{ course.sessions_count || 16 }} Pertemuan)</span>
                        </Link>

                        <div class="grid grid-cols-2 gap-2">
                            <Link
                                :href="route('lecturer.courses.assignments', course.id)"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-800 font-bold text-xs border border-slate-300 transition"
                            >
                                <span>Tugas ({{ course.assignments_count }})</span>
                                <span v-if="course.pending_grading_count > 0" class="w-2 h-2 rounded-full bg-red-600"></span>
                            </Link>

                            <Link
                                :href="route('lecturer.courses.gradebook', course.id)"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-800 font-bold text-xs border border-slate-300 transition"
                            >
                                <span>Buku Nilai</span>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- NEW 2-COLUMN SECTION: Antrean Koreksi Mendesak & Jadwal/Sinkronisasi SIAKAD -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 mb-10">
            <!-- Left Column (7 cols): Antrean Koreksi Tugas Mendesak -->
            <div class="xl:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                        <div>
                            <h2 class="text-base font-black text-slate-900 tracking-tight">
                                Antrean Submisi Menunggu Penilaian
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Submisi tugas mahasiswa yang memerlukan evaluasi dan umpan balik dosen.
                            </p>
                        </div>
                        <Link
                            :href="route('lecturer.assignments.grade', 1)"
                            class="inline-flex items-center gap-1 text-xs font-bold text-red-700 hover:text-red-800 hover:underline"
                        >
                            <span>Buka Ruang Koreksi</span>
                            <span>&rarr;</span>
                        </Link>
                    </div>

                    <!-- Submissions List -->
                    <div v-if="pendingSubmissions.length > 0" class="divide-y divide-slate-100">
                        <div
                            v-for="sub in pendingSubmissions"
                            :key="sub.id"
                            class="py-3.5 flex items-center justify-between gap-4 hover:bg-slate-50/70 rounded-xl px-2.5 transition"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xs font-black text-slate-700 border border-slate-200">
                                    {{ sub.student?.name?.charAt(0) || 'M' }}
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-black text-slate-900 truncate">
                                        {{ sub.student?.name }}
                                        <span class="font-mono text-slate-400 font-normal">({{ sub.student?.npm }})</span>
                                    </p>
                                    <p class="text-[11px] text-slate-600 truncate mt-0.5">
                                        <span class="font-bold text-slate-800">{{ sub.assignment?.course?.code }}:</span>
                                        {{ sub.assignment?.title }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <span
                                    :class="[
                                        'px-2 py-0.5 rounded text-[10px] font-black border',
                                        sub.status === 'late'
                                            ? 'bg-amber-100 text-amber-800 border-amber-200'
                                            : 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    ]"
                                >
                                    {{ sub.status === 'late' ? 'Terlambat' : 'Tepat Waktu' }}
                                </span>

                                <Link
                                    :href="route('lecturer.assignments.grade', sub.assignment_id)"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-red-700 text-white text-xs font-bold transition shadow-sm"
                                >
                                    <span>Koreksi</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Empty state if all graded -->
                    <div v-else class="py-12 text-center">
                        <div class="text-3xl mb-2">🎉</div>
                        <p class="text-xs font-black text-slate-800">Semua submisi tugas telah dinilai</p>
                        <p class="text-[11px] text-slate-500 mt-1">Tidak ada tugas yang menunggu evaluasi dosen saat ini.</p>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                    <span>Penilaian langsung di browser menggunakan PDF viewer bawaan tanpa unduh berkas manual.</span>
                    <span class="font-bold text-slate-700">{{ stats.pending_grading }} Tertunda</span>
                </div>
            </div>

            <!-- Right Column (5 cols): Jadwal Perkuliahan & Integrasi SIAKAD -->
            <div class="xl:col-span-5 space-y-6">
                <!-- Card 1: Jadwal Mengajar Harian (Per Hari) -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-black text-slate-900 tracking-tight">
                                    Jadwal Mengajar Harian
                                </h2>
                                <span
                                    v-if="selectedDay === todayDayName"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                                    Hari Ini
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Pilih hari untuk melihat alokasi jam dan ruang perkuliahan SIAKAD.
                            </p>
                        </div>
                        <span class="text-xs font-black text-slate-800 bg-slate-100 border border-slate-200 px-2.5 py-1 rounded-xl self-start sm:self-auto">
                            {{ selectedDay }}
                        </span>
                    </div>

                    <!-- Day Selector Tabs -->
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-2 mb-4">
                        <button
                            v-for="d in daysList"
                            :key="d"
                            type="button"
                            @click="selectedDay = d"
                            :class="[
                                'px-3 py-1.5 rounded-xl text-xs font-bold transition shrink-0 flex items-center gap-1.5',
                                selectedDay === d
                                    ? 'bg-slate-900 text-white shadow-sm font-black'
                                    : 'bg-slate-50 text-slate-600 border border-slate-200 hover:bg-slate-100 hover:text-slate-900'
                            ]"
                        >
                            <span>{{ d }}</span>
                            <span
                                v-if="allSchedules.some(s => s.day === d)"
                                :class="[
                                    'w-1.5 h-1.5 rounded-full',
                                    selectedDay === d ? 'bg-red-500' : 'bg-slate-400'
                                ]"
                            ></span>
                        </button>
                    </div>

                    <!-- Active Day Schedule Content -->
                    <div v-if="currentDaySchedules.length > 0" class="space-y-3">
                        <div
                            v-for="(sched, idx) in currentDaySchedules"
                            :key="idx"
                            class="p-4 rounded-xl border border-slate-200 bg-slate-50/80 hover:bg-white hover:border-slate-300 transition space-y-3"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-black bg-slate-900 text-white">
                                    ⏱️ {{ sched.time }}
                                </span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-black bg-blue-100 text-blue-800 border border-blue-200">
                                    {{ sched.status }}
                                </span>
                            </div>

                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-black bg-red-100 text-red-800 border border-red-200">
                                        {{ sched.code }}
                                    </span>
                                    <span class="text-xs font-bold text-slate-500">
                                        Kelas {{ sched.class_code }} &bull; {{ sched.credits }} SKS
                                    </span>
                                </div>
                                <h3 class="text-sm font-black text-slate-900 leading-snug">
                                    {{ sched.name }}
                                </h3>
                            </div>

                            <div class="pt-2.5 border-t border-slate-200/70 flex flex-col gap-1 text-xs text-slate-600">
                                <div class="flex items-center gap-2">
                                    <span class="text-slate-400">📍</span>
                                    <span class="font-semibold text-slate-800">{{ sched.room }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-slate-400">👥</span>
                                    <span>{{ sched.students_count }} Mahasiswa terdaftar KRS</span>
                                </div>
                            </div>

                            <div class="pt-2 border-t border-slate-200/70 flex items-center justify-between">
                                <span class="text-[11px] font-medium text-slate-500">
                                    Presensi otomatis di gerbang SIAKAD
                                </span>
                                <Link
                                    :href="route('lecturer.courses.show', sched.course_id)"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-red-700 hover:text-red-800 hover:underline"
                                >
                                    <span>Masuk Kelas</span>
                                    <span>&rarr;</span>
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Empty State for Days with no classes -->
                    <div v-else class="py-8 text-center rounded-xl border border-dashed border-slate-200 bg-slate-50/50">
                        <div class="text-2xl mb-1.5">☕</div>
                        <p class="text-xs font-black text-slate-800">
                            Tidak ada jadwal mengajar pada hari {{ selectedDay }}
                        </p>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Gunakan hari ini untuk memeriksa submisi tugas atau menyusun modul ajar silabus.
                        </p>
                    </div>
                </div>

                <!-- Card 2: Status Gateway SIAKAD & BAAK UKRI -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-sm font-black text-slate-900">
                            Konektivitas SIAKAD UKRI
                        </h3>
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                            Online 200 OK
                        </span>
                    </div>

                    <div class="space-y-2 text-xs text-slate-600">
                        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Gateway API</span>
                            <span class="font-mono font-bold text-slate-800">api-siakad.ukri.ac.id/v2</span>
                        </div>
                        <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Presensi Kelas</span>
                            <span class="font-bold text-slate-800">Gerbang RFID &amp; Portal SIAKAD</span>
                        </div>
                        <div class="flex items-center justify-between py-1.5">
                            <span class="text-slate-500">Sinkronisasi Nilai</span>
                            <span class="font-bold text-slate-800">Background Worker (Queue)</span>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100">
                        <Link
                            :href="route('lecturer.courses.gradebook', courses[0]?.id || 1)"
                            class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition"
                        >
                            <span>Buka Rekap Nilai &amp; Pengesahan SIAKAD</span>
                            <span>&rarr;</span>
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Tambah Pertemuan & Materi untuk Mata Kuliah -->
        <AddSessionModal
            :show="isAddSessionModalOpen"
            :course="selectedCourseForModal"
            @close="isAddSessionModalOpen = false"
        />
    </AuthenticatedLayout>
</template>
