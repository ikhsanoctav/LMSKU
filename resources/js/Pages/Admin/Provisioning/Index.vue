<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    courses: {
        type: Array,
        required: true,
    },
    stats: {
        type: Object,
        required: true,
    },
});

const isSyncing = ref(false);

const triggerProvisioning = () => {
    if (!confirm('Jalankan Automated Course & Roster Provisioning sekarang? Sistem akan menarik data kelas aktif dan mahasiswa KRS disetujui dari SIAKAD UKRI.')) {
        return;
    }

    isSyncing.value = true;
    router.post(route('admin.provisioning.trigger'), {}, {
        onFinish: () => {
            isSyncing.value = false;
        },
    });
};
</script>

<template>
    <Head title="Automated Course & Roster Provisioning SIAKAD" />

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
                                <span>Kembali ke Dasbor Admin</span>
                            </Link>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-3">
                            <span>🔄</span>
                            <span>Automated Course &amp; Roster Provisioning</span>
                        </h1>
                        <p class="text-xs text-slate-500 max-w-2xl leading-relaxed">
                            Sinkronisasi otomatis data kelas aktif, jadwal perkuliahan, penugasan dosen pengampu, dan daftar mahasiswa dari KRS yang disetujui BAAK SIAKAD UKRI.
                        </p>
                    </div>

                    <!-- Trigger Button -->
                    <div class="shrink-0">
                        <button
                            type="button"
                            @click="triggerProvisioning"
                            :disabled="isSyncing"
                            class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-slate-900 hover:bg-black disabled:opacity-50 text-white font-bold text-xs uppercase tracking-wider transition shadow-md"
                        >
                            <svg
                                class="w-4 h-4 text-emerald-400"
                                :class="{ 'animate-spin': isSyncing }"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span v-if="isSyncing">Menyinkronkan dari SIAKAD...</span>
                            <span v-else>Tarik Data Master SIAKAD</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Stats Metric Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block mb-1">Tahun Akademik</span>
                    <span class="text-xl font-black text-slate-900">T.A. {{ stats.academic_year }}</span>
                    <span class="text-xs font-bold text-slate-500 block mt-0.5">Semester {{ stats.semester }}</span>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block mb-1">Kelas Terbit</span>
                    <span class="text-2xl font-black text-slate-900">{{ stats.total_courses }}</span>
                    <span class="text-xs font-bold text-slate-500 block mt-0.5">Mata Kuliah Aktif</span>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-emerald-200 bg-emerald-50/30 shadow-sm">
                    <span class="text-[10px] font-black uppercase tracking-wider text-emerald-700 block mb-1">Roster Aktif (KRS)</span>
                    <span class="text-2xl font-black text-emerald-900">{{ stats.total_active_students }}</span>
                    <span class="text-xs font-bold text-emerald-700 block mt-0.5">Enrollment Disetujui</span>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-amber-200 bg-amber-50/30 shadow-sm">
                    <span class="text-[10px] font-black uppercase tracking-wider text-amber-700 block mb-1">Dropped (Batal Tambah)</span>
                    <span class="text-2xl font-black text-amber-900">{{ stats.total_dropped_students }}</span>
                    <span class="text-xs font-bold text-amber-700 block mt-0.5">Batal Mengontrak Kelas</span>
                </div>
            </div>

            <!-- Table of Provisioned Courses -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-black text-slate-900 flex items-center gap-2">
                            <span>📚</span>
                            <span>Daftar Kelas Perkuliahan Hasil Provisioning</span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Data kelas yang disinkronkan secara otomatis tanpa duplikasi akun atau kode kelas
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs min-w-[700px]">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-500">
                                <th class="p-4">Kode &amp; Nama Mata Kuliah</th>
                                <th class="p-4">ID Kelas SIAKAD</th>
                                <th class="p-4">Dosen Pengampu</th>
                                <th class="p-4">Jadwal &amp; Ruangan</th>
                                <th class="p-4">Mahasiswa Aktif</th>
                                <th class="p-4">Dropped</th>
                                <th class="p-4 text-right">Silabus</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                            <tr
                                v-for="course in courses"
                                :key="course.id"
                                class="hover:bg-slate-50/70 transition"
                            >
                                <td class="p-4">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono text-[10px] font-black">
                                            {{ course.code }}
                                        </span>
                                        <span class="font-black text-slate-900 text-sm">{{ course.name }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        Kelas {{ course.class_code }} &bull; {{ course.credits }} SKS
                                    </div>
                                </td>

                                <td class="p-4 font-mono text-slate-600">
                                    {{ course.siakad_class_id }}
                                </td>

                                <td class="p-4">
                                    <div class="font-bold text-slate-900">{{ course.lecturer?.name || 'Dosen Pengampu' }}</div>
                                    <span class="text-[10px] text-slate-400 font-mono">NIP: {{ course.lecturer?.nip || '-' }}</span>
                                </td>

                                <td class="p-4 text-slate-600">
                                    <div class="font-bold text-slate-800">{{ course.schedule_day }}, {{ course.schedule_time }}</div>
                                    <span class="text-[10px] text-slate-400">{{ course.room }}</span>
                                </td>

                                <td class="p-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        {{ course.active_students_count }} Mahasiswa
                                    </span>
                                </td>

                                <td class="p-4">
                                    <span
                                        v-if="course.dropped_students_count > 0"
                                        class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-amber-100 text-amber-800 border border-amber-300"
                                    >
                                        {{ course.dropped_students_count }} Batal
                                    </span>
                                    <span v-else class="text-slate-400 text-[11px]">-</span>
                                </td>

                                <td class="p-4 text-right">
                                    <span class="font-bold text-slate-700">
                                        {{ course.total_sessions || 16 }} Sesi
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
