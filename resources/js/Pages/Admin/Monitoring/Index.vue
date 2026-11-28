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
        default: () => ({ department: 'all', search: '' }),
    },
});

const searchQuery = ref(props.filters.search || '');
const selectedDept = ref(props.filters.department || 'all');

const applyFilter = () => {
    router.get(
        route('admin.monitoring.index'),
        {
            search: searchQuery.value,
            department: selectedDept.value,
        },
        { preserveState: true, replace: true }
    );
};
</script>

<template>
    <Head title="Monitoring Akademik 16 Pertemuan & Nilai BAAK" />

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
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-sky-100 text-sky-800 border border-sky-200">
                                Biro Administrasi Akademik &amp; Kemahasiswaan (BAAK)
                            </span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-3">
                            <span>🏛️</span>
                            <span>Monitoring Perkuliahan &amp; Kesiapan 16 Pertemuan</span>
                        </h1>
                        <p class="text-xs text-slate-500 max-w-2xl leading-relaxed">
                            Pemantauan institusional menyeluruh terhadap realisasi 16 pertemuan perkuliahan dosen, kelengkapan materi kuliah, tugas mahasiswa, serta status finalisasi nilai ke SIAKAD UKRI.
                        </p>
                    </div>

                    <!-- Quick Actions -->
                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <Link
                            :href="route('admin.provisioning')"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm"
                        >
                            <span>⚡ Provisioning SIAKAD</span>
                        </Link>
                        <Link
                            :href="route('admin.sync-logs')"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-red-700 hover:bg-red-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm"
                        >
                            <span>📊 Log Transmisi Nilai</span>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Stats Metric Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Stat 1 -->
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-slate-500 mb-2">
                            <span class="text-xs font-black uppercase tracking-wider">Realisasi 16 Pertemuan</span>
                            <span class="text-lg">📈</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black text-sky-700">{{ stats.session_completion_rate }}%</span>
                            <span class="text-xs font-bold text-slate-500">Kelengkapan</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3 pt-3 border-t border-slate-100">
                        {{ stats.total_sessions_created }} dari {{ stats.expected_sessions }} target sesi modul
                    </p>
                </div>

                <!-- Stat 2 -->
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-slate-500 mb-2">
                            <span class="text-xs font-black uppercase tracking-wider">Materi Kuliah Terunggah</span>
                            <span class="text-lg">📚</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black text-slate-900">{{ stats.total_materials }}</span>
                            <span class="text-xs font-bold text-emerald-700">Berkas / Slide / URL</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3 pt-3 border-t border-slate-100">
                        Didistribusikan oleh {{ stats.total_lecturers }} Dosen
                    </p>
                </div>

                <!-- Stat 3 -->
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-slate-500 mb-2">
                            <span class="text-xs font-black uppercase tracking-wider">Buku Nilai Dikunci</span>
                            <span class="text-lg">🔒</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black text-amber-700">{{ stats.courses_with_locked_grades }}</span>
                            <span class="text-xs font-bold text-slate-500">dari {{ stats.total_courses }} Kelas</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3 pt-3 border-t border-slate-100">
                        Nilai Akhir Terverifikasi Dosen
                    </p>
                </div>

                <!-- Stat 4 -->
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-slate-500 mb-2">
                            <span class="text-xs font-black uppercase tracking-wider">Sinkronisasi ke SIAKAD</span>
                            <span class="text-lg">🔄</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black text-emerald-700">{{ stats.courses_with_synced_grades }}</span>
                            <span class="text-xs font-bold text-emerald-600">Kelas Masuk SIAKAD</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3 pt-3 border-t border-slate-100">
                        {{ stats.total_sync_logs }} Transmisi Outbound Terverifikasi
                    </p>
                </div>
            </div>

            <!-- Monitoring Table -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="relative w-full sm:w-80">
                        <input
                            type="text"
                            v-model="searchQuery"
                            @keyup.enter="applyFilter"
                            placeholder="Cari Mata Kuliah atau Dosen..."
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

                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-600 border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Mata Kuliah &amp; Kelas</th>
                                <th class="py-3 px-4">Dosen Pengampu</th>
                                <th class="py-3 px-4">Progres 16 Pertemuan</th>
                                <th class="py-3 px-4">Tugas &amp; Evaluasi</th>
                                <th class="py-3 px-4">Status Nilai SIAKAD</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="courses.data.length === 0">
                                <td colspan="6" class="py-12 text-center text-slate-500">
                                    Tidak ada data monitoring ditemukan.
                                </td>
                            </tr>
                            <tr
                                v-for="course in courses.data"
                                :key="course.id"
                                class="hover:bg-slate-50/80 transition"
                            >
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-900">{{ course.name }}</div>
                                    <div class="text-[11px] text-slate-500 font-mono">
                                        {{ course.code }} &bull; Kelas {{ course.class_code }} &bull; {{ course.credits }} SKS
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5">
                                        {{ course.department }} &bull; {{ course.faculty }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-4">
                                    <p class="font-bold text-slate-900">{{ course.lecturer?.name || 'Belum Ditugaskan' }}</p>
                                    <p class="text-[10px] font-mono text-slate-400">NIP: {{ course.lecturer?.nip || '-' }}</p>
                                </td>

                                <!-- 16 Sessions Progress -->
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-28 bg-slate-100 rounded-full h-2 overflow-hidden border border-slate-200">
                                            <div
                                                class="bg-sky-600 h-full rounded-full transition-all duration-300"
                                                :style="{ width: `${Math.min(100, (course.total_sessions / 16) * 100)}%` }"
                                            ></div>
                                        </div>
                                        <span class="font-mono text-xs font-bold text-slate-700">
                                            {{ course.total_sessions }}/16
                                        </span>
                                    </div>
                                    <p class="text-[10px] text-slate-400 mt-0.5">
                                        {{ course.total_sessions >= 16 ? 'Syllabus Lengkap' : `${16 - course.total_sessions} pertemuan belum diisi` }}
                                    </p>
                                </td>

                                <!-- Assignments -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">
                                        <span>📝 {{ course.total_assignments }} Penugasan</span>
                                    </span>
                                </td>

                                <!-- Grade Sync Status -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span
                                        v-if="course.grade_synced_at"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200"
                                    >
                                        <span>✓ Terkirim ke SIAKAD</span>
                                    </span>
                                    <span
                                        v-else-if="course.grade_status === 'locked'"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200"
                                    >
                                        <span>🔒 Dikunci Dosen</span>
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600"
                                    >
                                        <span>Proses Perkuliahan</span>
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                    <Link
                                        :href="route('admin.rosters.show', course.id)"
                                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs transition"
                                    >
                                        Roster ({{ course.active_students_count }})
                                    </Link>
                                    <Link
                                        :href="route('admin.schedules.index', { search: course.code })"
                                        class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold text-xs transition"
                                    >
                                        Jadwal
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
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
