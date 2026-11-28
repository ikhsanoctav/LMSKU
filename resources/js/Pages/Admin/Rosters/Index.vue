<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    courses: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        required: true,
    },
    departments: {
        type: Array,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', department: 'all' }),
    },
});

const searchQuery = ref(props.filters.search || '');
const selectedDept = ref(props.filters.department || 'all');

const applyFilter = () => {
    router.get(
        route('admin.rosters.index'),
        {
            search: searchQuery.value,
            department: selectedDept.value,
        },
        { preserveState: true, replace: true }
    );
};
</script>

<template>
    <Head title="Kelola Roster & Input Mahasiswa ke Sistem" />

    <AuthenticatedLayout>
        <div class="space-y-6 pb-12">
            <!-- Header Banner -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-2">
                        <div class="flex items-center gap-2">
                            <Link
                                :href="route('admin.dashboard')"
                                class="text-xs font-bold text-slate-500 hover:text-slate-900 transition flex items-center gap-1"
                            >
                                <span>&larr;</span>
                                <span>Dasbor Administrator</span>
                            </Link>
                            <span class="text-slate-300">&bull;</span>
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200">
                                Tata Usaha (TU) &amp; BAAK
                            </span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-3">
                            <span>👥</span>
                            <span>Kelola Roster &amp; Input Mahasiswa ke Kelas</span>
                        </h1>
                        <p class="text-xs text-slate-500 max-w-2xl leading-relaxed">
                            Masukkan mahasiswa yang belum terdaftar di sistem SIAKAD/LMS dan kelola daftar peserta perkuliahan per kelas secara langsung.
                        </p>
                    </div>

                    <!-- Quick Navigation -->
                    <div class="flex items-center gap-3 shrink-0">
                        <Link
                            :href="route('admin.schedules.index')"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm"
                        >
                            <span>📅 Pengaturan Jadwal SIAKAD</span>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Stats Metric Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-slate-500 mb-2">
                            <span class="text-xs font-black uppercase tracking-wider">Total Kelas Tersedia</span>
                            <span class="text-lg">🏛️</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black text-slate-900">{{ stats.total_courses }}</span>
                            <span class="text-xs font-bold text-slate-500">Kelas Aktif</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3 pt-3 border-t border-slate-100">
                        Semester Genap 2025/2026
                    </p>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-slate-500 mb-2">
                            <span class="text-xs font-black uppercase tracking-wider">Enrollment Mahasiswa Aktif</span>
                            <span class="text-lg">📋</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black text-emerald-700">{{ stats.total_active_students }}</span>
                            <span class="text-xs font-bold text-emerald-600">Peserta Terdaftar</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3 pt-3 border-t border-slate-100">
                        KRS Disetujui &amp; Input TU
                    </p>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-slate-500 mb-2">
                            <span class="text-xs font-black uppercase tracking-wider">Total Mahasiswa di Sistem</span>
                            <span class="text-lg">🎓</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black text-indigo-700">{{ stats.total_students_in_system }}</span>
                            <span class="text-xs font-bold text-slate-500">Akun Mahasiswa</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3 pt-3 border-t border-slate-100">
                        Database Sivitas Akademika
                    </p>
                </div>
            </div>

            <!-- Toolbar & Class List -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="relative w-full sm:w-80">
                        <input
                            type="text"
                            v-model="searchQuery"
                            @keyup.enter="applyFilter"
                            placeholder="Cari Mata Kuliah, Kode, Dosen..."
                            class="block w-full rounded-xl border border-slate-300 pl-4 pr-4 py-2 text-xs sm:text-sm text-slate-900 focus:border-red-600 focus:ring-2 focus:ring-red-600/20 transition"
                        />
                    </div>

                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <select
                            v-model="selectedDept"
                            @change="applyFilter"
                            class="rounded-xl border border-slate-300 py-2 px-3 text-xs text-slate-700 font-bold focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                        >
                            <option value="all">Semua Program Studi</option>
                            <option v-for="d in departments" :key="d" :value="d">{{ d }}</option>
                        </select>
                    </div>
                </div>

                <!-- Classes Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div
                        v-for="course in courses.data"
                        :key="course.id"
                        class="p-5 rounded-2xl border border-slate-200 bg-white hover:border-red-200 hover:shadow-md transition flex flex-col justify-between"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-700">
                                    {{ course.code }}
                                </span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    Kelas {{ course.class_code }}
                                </span>
                            </div>

                            <h3 class="font-bold text-slate-900 text-sm leading-snug line-clamp-1">
                                {{ course.name }}
                            </h3>
                            <p class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
                                <span>👨‍🏫</span>
                                <span class="truncate">{{ course.lecturer?.name || 'Dosen Pengampu' }}</span>
                            </p>

                            <div class="mt-3 pt-3 border-t border-slate-100 text-[11px] text-slate-600 space-y-1">
                                <div class="flex items-center justify-between">
                                    <span>Jadwal SIAKAD:</span>
                                    <strong class="text-slate-800">{{ course.schedule_day || 'Belum diatur' }}, {{ course.schedule_time || '-' }}</strong>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span>Ruangan:</span>
                                    <strong class="text-slate-800">{{ course.room || 'Sesuai SIAKAD' }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-3">
                            <div>
                                <span class="text-xs font-black text-emerald-700">{{ course.active_students_count }}</span>
                                <span class="text-[11px] text-slate-500 ml-1">Mahasiswa</span>
                            </div>
                            <Link
                                :href="route('admin.rosters.show', course.id)"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-red-700 hover:bg-red-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm"
                            >
                                <span>Kelola Roster</span>
                                <span>&rarr;</span>
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="courses.links && courses.links.length > 3" class="flex items-center justify-between pt-4">
                    <p class="text-xs text-slate-500">
                        Menampilkan {{ courses.from || 0 }} - {{ courses.to || 0 }} dari total {{ courses.total }} kelas
                    </p>
                    <div class="flex items-center gap-1">
                        <Link
                            v-for="(link, i) in courses.links"
                            :key="i"
                            :href="link.url || '#'"
                            :class="[
                                'px-3 py-1.5 rounded-lg text-xs font-bold transition',
                                link.active ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200',
                                !link.url ? 'opacity-40 cursor-not-allowed pointer-events-none' : ''
                            ]"
                            v-html="link.label"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
