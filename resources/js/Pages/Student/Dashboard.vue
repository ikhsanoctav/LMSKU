<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    courses: {
        type: Array,
        required: true,
    },
    upcomingTasks: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || {});

// Filter pencarian atau tab mata kuliah
const searchQuery = ref('');
const selectedFilter = ref('all'); // all, with_tasks

const filteredCourses = computed(() => {
    let list = props.courses;

    if (searchQuery.value.trim() !== '') {
        const q = searchQuery.value.toLowerCase();
        list = list.filter(c =>
            c.name.toLowerCase().includes(q) ||
            c.code.toLowerCase().includes(q) ||
            (c.lecturer?.name && c.lecturer.name.toLowerCase().includes(q))
        );
    }

    if (selectedFilter.value === 'with_tasks') {
        list = list.filter(c => c.assignments_count > 0);
    }

    return list;
});

const urgentDeadlines = computed(() => {
    return props.upcomingTasks.filter(t => !t.is_submitted && (t.is_urgent || t.status_label === 'Belum Dikumpulkan')).slice(0, 4);
});
</script>

<template>
    <Head title="Dasbor Mahasiswa - LMS UKRI" />

    <AuthenticatedLayout>
        <!-- Page Header (Solid Surface Minimalist + Military Red Accent) -->
        <div class="mb-6">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-b border-slate-200 pb-5">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded text-xs font-black bg-slate-900 text-white tracking-wide">
                            PORTAL MAHASISWA
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                            KRS Terverifikasi SIAKAD
                        </span>
                        <span class="text-xs font-semibold text-slate-500">
                            Semester {{ stats.semester_type }} {{ stats.academic_year }}
                        </span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                        Selamat Datang, {{ user.name }}! 👋
                    </h1>
                    <p class="mt-1 text-xs sm:text-sm text-slate-600">
                        <span v-if="user.npm" class="font-mono font-bold text-slate-800 mr-2">NPM: {{ user.npm }}</span>
                        Universitas Kebangsaan Republik Indonesia &bull; Ruang belajar materi, tugas kuliah, dan transparansi evaluasi dosen.
                    </p>
                </div>

                <!-- Info Presensi SIAKAD Notice -->
                <div class="flex items-center gap-3">
                    <div class="rounded-xl border border-indigo-200 bg-indigo-50/80 px-4 py-2 text-left sm:text-right">
                        <span class="block text-[10px] font-black uppercase tracking-wider text-indigo-700">Presensi Mandiri</span>
                        <span class="text-xs font-bold text-slate-800">Absensi Harian Tercatat di Portal SIAKAD</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats Grid (4 Cards Data Dense) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
            <!-- Stat 1: SKS Diambil -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between text-slate-500 mb-2">
                        <span class="text-xs font-black uppercase tracking-wider">Beban Studi Semester</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-slate-100 text-slate-700 font-bold">
                            📚
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-black text-slate-900">{{ stats.total_credits }}</span>
                        <span class="text-xs font-bold text-slate-500">SKS Terdaftar</span>
                    </div>
                </div>
                <p class="text-xs text-slate-500 mt-3 pt-3 border-t border-slate-100">KRS disetujui Dosen Pembimbing Akademik</p>
            </div>

            <!-- Stat 2: Total Mata Kuliah -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between text-slate-500 mb-2">
                        <span class="text-xs font-black uppercase tracking-wider">Mata Kuliah Aktif</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-slate-100 text-slate-700 font-bold">
                            🏛️
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-black text-slate-900">{{ stats.total_courses }}</span>
                        <span class="text-xs font-bold text-slate-500">Kelas Perkuliahan</span>
                    </div>
                </div>
                <p class="text-xs text-slate-500 mt-3 pt-3 border-t border-slate-100">Otomatis tersedia tanpa kode kelas</p>
            </div>

            <!-- Stat 3: Tugas Menunggu Pengumpulan -->
            <div
                class="bg-white p-5 rounded-2xl border shadow-sm flex flex-col justify-between"
                :class="stats.pending_tasks_count > 0 ? 'border-amber-300 bg-amber-50/20 ring-1 ring-amber-200' : 'border-slate-200'"
            >
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span
                            class="text-xs font-black uppercase tracking-wider"
                            :class="stats.pending_tasks_count > 0 ? 'text-amber-800' : 'text-slate-500'"
                        >
                            Tugas Menunggu
                        </span>
                        <span
                            class="flex h-8 w-8 items-center justify-center rounded-xl font-bold"
                            :class="stats.pending_tasks_count > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700'"
                        >
                            📝
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span
                            class="text-3xl font-black"
                            :class="stats.pending_tasks_count > 0 ? 'text-amber-800' : 'text-slate-900'"
                        >
                            {{ stats.pending_tasks_count }}
                        </span>
                        <span class="text-xs font-bold text-slate-500">Perlu Dikumpulkan</span>
                    </div>
                </div>
                <p class="text-xs text-slate-500 mt-3 pt-3 border-t border-slate-100">Cek batas waktu pengumpulan tugas</p>
            </div>

            <!-- Stat 4: Kehadiran SIAKAD -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between text-slate-500 mb-2">
                        <span class="text-xs font-black uppercase tracking-wider">Kehadiran SIAKAD</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800 font-bold">
                            ✓
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-black text-emerald-700">{{ stats.overall_attendance_rate }}%</span>
                        <span class="text-xs font-bold text-slate-500">Rata-rata Presensi</span>
                    </div>
                </div>
                <p class="text-xs text-slate-500 mt-3 pt-3 border-t border-slate-100">Batas kelayakan ujian akhir: &ge;75%</p>
            </div>
        </div>

        <!-- Main 2-Column Section: Enrolled Courses & Upcoming Deadlines -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 mb-10">
            <!-- Left Column: Enrolled Courses (7 or 8 cols on desktop) -->
            <div class="xl:col-span-8 space-y-6">
                <!-- Section Header & Filter Controls -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
                    <div>
                        <h2 class="text-lg font-black text-slate-900 tracking-tight">
                            Mata Kuliah Semester Ini (KRS)
                        </h2>
                        <p class="text-xs text-slate-500">
                            Kelas perkuliahan resmi ditarik otomatis dari SIAKAD BAAK UKRI.
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full sm:w-auto">
                        <!-- Search Input -->
                        <div class="relative flex-1 sm:flex-initial">
                            <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center text-slate-400">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </span>
                            <input
                                type="text"
                                v-model="searchQuery"
                                placeholder="Cari mata kuliah / dosen..."
                                class="pl-8 pr-3 py-1.5 text-xs rounded-xl border-slate-200 focus:ring-red-600 focus:border-red-600 w-full sm:w-56"
                            />
                        </div>

                        <!-- Filter Toggle Button -->
                        <button
                            type="button"
                            @click="selectedFilter = selectedFilter === 'all' ? 'with_tasks' : 'all'"
                            :class="[
                                'px-3 py-1.5 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-1.5 shrink-0',
                                selectedFilter === 'with_tasks'
                                    ? 'bg-slate-900 text-white border-slate-900 shadow-sm'
                                    : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                            ]"
                        >
                            <span>Ada Tugas</span>
                        </button>
                    </div>
                </div>

                <!-- Course Cards Grid -->
                <div v-if="filteredCourses.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div
                        v-for="course in filteredCourses"
                        :key="course.id"
                        class="bg-white rounded-2xl border border-slate-200 hover:border-slate-300 shadow-sm hover:shadow-md transition-all flex flex-col justify-between overflow-hidden group"
                    >
                        <div class="p-6">
                            <!-- Top Badge row -->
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

                            <!-- Course Title & Lecturer -->
                            <h3 class="text-base font-black text-slate-900 leading-snug group-hover:text-red-700 transition">
                                {{ course.name }}
                            </h3>
                            <p class="text-xs font-bold text-slate-600 mt-1 flex items-center gap-1.5">
                                <span class="text-slate-400">👤</span>
                                <span>{{ course.lecturer?.name || 'Dosen Pengampu' }}</span>
                            </p>

                            <!-- Schedule & Room -->
                            <div class="mt-4 pt-3 border-t border-slate-100 space-y-1.5 text-xs text-slate-600">
                                <div class="flex items-center gap-2">
                                    <span class="text-slate-400">📅</span>
                                    <span class="font-bold text-slate-800">{{ course.schedule_day }}, {{ course.schedule_time }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-slate-400">📍</span>
                                    <span>{{ course.room }}</span>
                                </div>
                            </div>

                            <!-- Metrics & Attendance -->
                            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                                <div class="flex items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                        ✓ Presensi: {{ course.attendance_rate || 100 }}%
                                    </span>
                                </div>
                                <div class="text-[11px] font-bold text-slate-500">
                                    <span>{{ course.sessions_count || 16 }} Sesi</span> &bull;
                                    <span :class="course.assignments_count > 0 ? 'text-red-700' : 'text-slate-500'">
                                        {{ course.assignments_count }} Tugas
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Bottom Action Button -->
                        <div class="p-4 bg-slate-50 border-t border-slate-200">
                            <div class="flex items-center gap-2">
                                <Link
                                    :href="route('student.courses.show', course.id)"
                                    class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-red-700 hover:bg-red-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm"
                                    :title="`Buka Ruang Belajar ${course.name}`"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                    <span>Buka Materi Kuliah</span>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="bg-white rounded-2xl border border-slate-200 p-12 text-center">
                    <span class="text-4xl block mb-2">🔍</span>
                    <h3 class="text-base font-bold text-slate-800">Tidak ada mata kuliah yang cocok</h3>
                    <p class="text-xs text-slate-500 mt-1">Coba sesuaikan kata kunci pencarian atau setel ulang filter.</p>
                </div>
            </div>

            <!-- Right Column: Upcoming Deadlines & Helpdesk (4 cols on desktop) -->
            <div class="xl:col-span-4 space-y-6">
                <!-- Upcoming Deadlines Card -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h2 class="text-sm font-black uppercase tracking-wider text-slate-900 flex items-center gap-2">
                                <span class="text-red-600">⏰</span>
                                <span>Peringatan Tenggat Tugas</span>
                            </h2>
                            <p class="text-[11px] text-slate-500 mt-0.5">Pantau batas waktu pengerjaan tugas kuliah</p>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                            {{ upcomingTasks.length }} Total
                        </span>
                    </div>

                    <!-- List of Tasks -->
                    <div v-if="upcomingTasks.length > 0" class="space-y-3">
                        <div
                            v-for="task in upcomingTasks.slice(0, 5)"
                            :key="task.id"
                            class="p-3.5 rounded-xl border border-slate-200 hover:border-slate-300 bg-slate-50/50 hover:bg-slate-50 transition space-y-2"
                        >
                            <div class="flex items-center justify-between text-xs gap-2">
                                <span class="font-bold text-slate-600 truncate max-w-[170px]" :title="task.course_name">
                                    {{ task.course_code }} &bull; {{ task.course_name }}
                                </span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold shrink-0" :class="task.status_class">
                                    {{ task.status_label }}
                                </span>
                            </div>

                            <h4 class="text-xs font-bold text-slate-900 leading-snug">
                                {{ task.title }}
                            </h4>

                            <div class="pt-2 border-t border-slate-200/60 flex items-center justify-between text-[11px]">
                                <span class="text-slate-500 font-medium flex items-center gap-1">
                                    <span>📅</span>
                                    <span>{{ task.due_date_human }}</span>
                                </span>

                                <span v-if="task.score !== null" class="font-black text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">
                                    Nilai: {{ task.score }}/100
                                </span>
                                <Link
                                    v-else-if="!task.is_submitted"
                                    :href="route('student.courses.show', task.course_id)"
                                    class="font-black text-red-700 hover:text-red-800 hover:underline inline-flex items-center gap-1"
                                >
                                    <span>Kumpulkan</span>
                                    <span>&rarr;</span>
                                </Link>
                                <span v-else class="text-slate-500 font-bold">
                                    ✓ Terkumpul
                                </span>
                            </div>
                        </div>
                    </div>

                    <div v-else class="p-6 text-center text-slate-400 text-xs">
                        <span>🎉 Tidak ada tugas mendesak saat ini.</span>
                    </div>
                </div>

                <!-- Academic Helpdesk & SIAKAD Integration Card -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                    <div class="flex items-center gap-2 mb-1">
                        <div class="h-8 w-8 rounded-xl bg-red-100 text-red-700 font-black text-xs flex items-center justify-center shrink-0">
                            🏛️
                        </div>
                        <div>
                            <h3 class="text-xs font-black uppercase tracking-wider text-slate-900">
                                Layanan BAAK &amp; SIAKAD UKRI
                            </h3>
                            <p class="text-[11px] text-slate-500">Kendala sinkronisasi mata kuliah atau KRS?</p>
                        </div>
                    </div>

                    <div class="space-y-2 text-xs text-slate-600 pt-2 border-t border-slate-100">
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Gateway Presensi</span>
                            <span class="font-bold text-slate-800">SIAKAD UKRI (Read-Only)</span>
                        </div>
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Enrollment Kelas</span>
                            <span class="font-bold text-slate-800">Otomatis Terbit dari KRS</span>
                        </div>
                        <div class="flex items-center justify-between py-1">
                            <span class="text-slate-500">Pusat Bantuan / Helpdesk</span>
                            <a
                                href="https://wa.me/6287779723709?text=Halo%20Helpdesk%20LMS%20UKRI%2C%20saya%20butuh%20bantuan"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 font-bold text-emerald-700 hover:text-emerald-800 hover:underline"
                            >
                                <span>💬 Hubungi WA</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100">
                        <a
                            href="https://siakad.ukri.ac.id"
                            target="_blank"
                            rel="noopener"
                            class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition"
                        >
                            <span>Buka Portal SIAKAD UKRI</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
