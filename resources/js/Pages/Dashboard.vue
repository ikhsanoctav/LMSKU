<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const stats = [
    { label: 'SKS Ditempuh', value: '20 SKS', desc: 'Semester Genap 2025/2026', icon: '📚' },
    { label: 'Kehadiran Kuliah', value: '94%', desc: 'Rata-rata 6 Kelas', icon: '✓', color: 'text-emerald-600' },
    { label: 'Tugas & Assesmen', value: '2 Tertunda', desc: 'Perlu diselesaikan', icon: '📝', color: 'text-red-600' },
    { label: 'Indeks Prestasi', value: '3.82', desc: 'IPK Sementara', icon: '⭐', color: 'text-amber-500' },
];

const activeCourses = [
    {
        code: 'IF-3201',
        title: 'Pemrograman Web Terdistribusi',
        lecturer: 'Dr. Ir. Hendra Gunawan, M.T.',
        schedule: 'Senin, 08:00 - 10:30 WIB',
        room: 'Lab Komputer 03',
        progress: 65,
    },
    {
        code: 'IF-3204',
        title: 'Rekayasa Perangkat Lunak Lanjut',
        lecturer: 'Dra. Siti Rahmawati, M.Kom.',
        schedule: 'Selasa, 10:45 - 13:15 WIB',
        room: 'Ruang Teori C-201',
        progress: 80,
    },
    {
        code: 'IF-3208',
        title: 'Sistem Manajemen Basis Data',
        lecturer: 'Ahmad Fauzi, S.T., M.Kom.',
        schedule: 'Kamis, 13:30 - 16:00 WIB',
        room: 'Lab Database 01',
        progress: 50,
    },
];

const upcomingTasks = [
    {
        course: 'Pemrograman Web Terdistribusi',
        title: 'Tugas 04: Implementasi Inertia.js + PostgreSQL',
        due: 'Besok, 23:59 WIB',
        status: 'Belum Dikumpulkan',
    },
    {
        course: 'Rekayasa Perangkat Lunak',
        title: 'Dokumen SRS & Diagram UML Sistem LMS',
        due: '3 Hari Lagi',
        status: 'Dalam Pengerjaan',
    },
];
</script>

<template>
    <Head title="Dashboard Mahasiswa" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-black tracking-tight text-slate-900">
                        Selamat Datang, {{ $page.props.auth.user.name }}! 👋
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">
                        Universitas Kebangsaan Republik Indonesia • Portal Mahasiswa Terintegrasi
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-red-50 text-red-700 border border-red-200">
                        <span class="h-2 w-2 rounded-full bg-red-600 animate-pulse"></span>
                        Semester Genap 2025/2026
                    </span>
                </div>
            </div>
        </template>

        <div class="space-y-8">
            <!-- 1. Stats Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div
                    v-for="(stat, idx) in stats"
                    :key="idx"
                    class="p-6 rounded-2xl bg-white border border-red-100/80 shadow-sm flex items-center justify-between"
                >
                    <div>
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">{{ stat.label }}</p>
                        <p class="text-2xl font-black text-slate-900 mt-1" :class="stat.color">{{ stat.value }}</p>
                        <p class="text-xs text-slate-400 mt-1">{{ stat.desc }}</p>
                    </div>
                    <div class="text-3xl p-3 bg-red-50/50 rounded-2xl border border-red-100/60">
                        {{ stat.icon }}
                    </div>
                </div>
            </div>

            <!-- 2. Main Two Column Section: Active Courses & Tasks -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <!-- Courses Left (8 Cols) -->
                <div class="lg:col-span-8 space-y-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-lg font-black text-slate-900">Mata Kuliah Semester Ini</h2>
                            <p class="text-xs text-slate-500">Kelas perkuliahan yang terdaftar pada KRS Anda</p>
                        </div>
                        <Link :href="route('dashboard')" class="text-xs font-bold text-red-600 hover:underline">
                            Lihat Semua &rarr;
                        </Link>
                    </div>

                    <div class="grid gap-4">
                        <div
                            v-for="(course, idx) in activeCourses"
                            :key="idx"
                            class="p-6 rounded-2xl bg-white border border-red-100/80 hover:border-red-300 shadow-sm hover:shadow-md transition flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                        >
                            <div class="space-y-1.5">
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black bg-red-600 text-white">
                                        {{ course.code }}
                                    </span>
                                    <span class="text-xs font-bold text-slate-500">{{ course.schedule }}</span>
                                </div>
                                <h3 class="text-base font-black text-slate-900">{{ course.title }}</h3>
                                <p class="text-xs text-slate-500">{{ course.lecturer }} • {{ course.room }}</p>
                            </div>

                            <div class="sm:text-right shrink-0">
                                <div class="text-xs font-bold text-slate-600 mb-1">
                                    Capaian: <span class="text-red-600 font-black">{{ course.progress }}%</span>
                                </div>
                                <div class="w-36 h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full bg-red-600 rounded-full" :style="{ width: `${course.progress}%` }"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Upcoming Tasks & Announcements Right (4 Cols) -->
                <div class="lg:col-span-4 space-y-6">
                    <h2 class="text-lg font-black text-slate-900">Tugas Terdekat</h2>

                    <div class="space-y-3">
                        <div
                            v-for="(task, tIdx) in upcomingTasks"
                            :key="tIdx"
                            class="p-4 rounded-2xl bg-white border border-red-100/80 shadow-sm space-y-2"
                        >
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-slate-500 truncate max-w-[160px]">{{ task.course }}</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-black bg-red-50 text-red-700 border border-red-200">
                                    {{ task.due }}
                                </span>
                            </div>
                            <h4 class="text-sm font-bold text-slate-900">{{ task.title }}</h4>
                            <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
                                <span class="text-[11px] font-semibold text-slate-400">{{ task.status }}</span>
                                <button class="text-xs font-black text-red-600 hover:underline">
                                    Kumpulkan &rarr;
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Campus Help Banner -->
                    <div class="p-5 rounded-2xl bg-gradient-to-br from-red-600 to-rose-700 text-white shadow-lg shadow-red-600/20">
                        <h4 class="text-sm font-black">Pusat Layanan IT UKRI</h4>
                        <p class="text-xs text-red-100 mt-1 leading-relaxed">
                            Kendala KRS, sinkronisasi mata kuliah, atau tugas? Hubungi tim support BAAK kampus.
                        </p>
                        <a
                            href="https://wa.me/6287779723709?text=Halo%20Helpdesk%20LMS%20UKRI%2C%20saya%20butuh%20bantuan"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-3.5 inline-block px-4 py-2 rounded-xl bg-white text-red-700 font-black text-xs hover:bg-red-50 transition"
                        >
                            Hubungi Helpdesk (WhatsApp)
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
