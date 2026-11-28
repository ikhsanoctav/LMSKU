<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    course: {
        type: Object,
        required: true,
    },
    assignments: {
        type: Array,
        required: true,
    },
    gradebookRows: {
        type: Array,
        required: true,
    },
    totalWeight: {
        type: Number,
        default: 100,
    },
    syncLogs: {
        type: Array,
        default: () => [],
    },
});

const isSyncing = ref(false);
const isConfirmModalOpen = ref(false);
const selectedPayload = ref(null);

// Kunci / Buka Kunci Nilai
const toggleLock = () => {
    const action = props.course.grade_status === 'locked' ? 'membuka kunci' : 'mengunci';
    if (confirm(`Apakah Anda yakin ingin ${action} buku nilai kelas ini?`)) {
        router.post(route('lecturer.courses.gradebook.lock', props.course.id), {}, {
            preserveScroll: true,
        });
    }
};

const isSubmittingApproval = ref(false);

// Ajukan Nilai ke BAAK
const submitForApproval = () => {
    if (confirm('Ajukan rekapitulasi nilai kelas ini ke BAAK untuk diverifikasi dan disahkan?')) {
        isSubmittingApproval.value = true;
        router.post(route('lecturer.courses.gradebook.submit-approval', props.course.id), {}, {
            preserveScroll: true,
            onFinish: () => {
                isSubmittingApproval.value = false;
            },
        });
    }
};

// Kirim ke SIAKAD Sekali Klik
const openSyncModal = () => {
    isConfirmModalOpen.value = true;
};

const executeSyncToSiakad = () => {
    isSyncing.value = true;
    router.post(route('lecturer.courses.gradebook.sync', props.course.id), {}, {
        preserveScroll: true,
        onFinish: () => {
            isSyncing.value = false;
            isConfirmModalOpen.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`Buku Nilai & SIAKAD - ${course.code} - LMS UKRI`" />

    <AuthenticatedLayout>
        <!-- Top Breadcrumb -->
        <div class="mb-6">
            <div class="flex items-center gap-2 text-xs font-bold text-slate-500 mb-2">
                <Link :href="route('lecturer.dashboard')" class="hover:text-red-700 transition">
                    Dasbor Pengampu
                </Link>
                <span>/</span>
                <Link :href="route('lecturer.courses.show', course.id)" class="hover:text-red-700 transition font-mono">
                    {{ course.code }}
                </Link>
                <span>/</span>
                <span class="text-slate-900 font-bold">Buku Nilai &amp; Sinkronisasi SIAKAD</span>
            </div>

            <!-- Solid Surface Header Card -->
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1.5">
                        <span class="px-2.5 py-0.5 rounded bg-slate-900 text-white font-mono text-xs font-black">
                            {{ course.code }}
                        </span>
                        <span class="px-2 py-0.5 rounded text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                            Kelas {{ course.class_code }}
                        </span>
                        <span class="text-xs font-semibold text-slate-500">
                            ID SIAKAD: {{ course.siakad_class_id }}
                        </span>
                    </div>

                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                        Buku Nilai &amp; Sinkronisasi SIAKAD
                    </h1>
                    <p class="text-xs text-slate-600 mt-1">
                        Kalkulasi otomatis akumulasi nilai tugas berbobot dan pengesahan nilai ke gateway akademik SIAKAD UKRI sekali klik.
                    </p>
                </div>

                <!-- Status & Action Buttons -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <!-- Status Indicator Badge -->
                    <div class="flex items-center gap-1.5 px-3 py-2 rounded-lg border text-xs font-black"
                        :class="[
                            course.grade_status === 'synced' ? 'bg-emerald-50 text-emerald-800 border-emerald-300' :
                            course.grade_status === 'approved' ? 'bg-indigo-50 text-indigo-800 border-indigo-300' :
                            course.grade_status === 'submitted' ? 'bg-blue-50 text-blue-800 border-blue-300' :
                            course.grade_status === 'rejected' ? 'bg-rose-50 text-rose-800 border-rose-300' :
                            course.grade_status === 'locked' ? 'bg-amber-50 text-amber-800 border-amber-300' :
                            'bg-slate-100 text-slate-700 border-slate-300'
                        ]"
                    >
                        <span v-if="course.grade_status === 'synced'">✓ Tersinkronisasi SIAKAD</span>
                        <span v-else-if="course.grade_status === 'approved'">✅ Disetujui BAAK (Siap Kirim)</span>
                        <span v-else-if="course.grade_status === 'submitted'">⏳ Menunggu Persetujuan BAAK</span>
                        <span v-else-if="course.grade_status === 'rejected'">❌ Perlu Revisi</span>
                        <span v-else-if="course.grade_status === 'locked'">🔒 Terkunci (Read-Only)</span>
                        <span v-else>✏️ Draf Penilaian</span>
                    </div>

                    <!-- Lock / Unlock Button -->
                    <button
                        v-if="course.grade_status !== 'synced' && course.grade_status !== 'submitted'"
                        type="button"
                        @click="toggleLock"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-slate-800 text-xs font-bold transition shadow-sm"
                    >
                        <span>{{ course.grade_status === 'locked' ? 'Buka Kunci' : 'Kunci Nilai' }}</span>
                    </button>

                    <!-- Ajukan ke BAAK Button -->
                    <button
                        v-if="course.grade_status === 'draft' || course.grade_status === 'locked' || course.grade_status === 'rejected'"
                        type="button"
                        @click="submitForApproval"
                        :disabled="isSubmittingApproval"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-xs font-bold transition shadow-sm"
                    >
                        <span>📤 Ajukan ke BAAK</span>
                    </button>

                    <!-- One-Click Sync to SIAKAD Button -->
                    <button
                        type="button"
                        @click="openSyncModal"
                        :disabled="course.grade_status === 'synced' || isSyncing"
                        class="inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-red-700 hover:bg-red-800 disabled:opacity-50 text-white font-black text-xs uppercase tracking-wider transition shadow-sm"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        <span>{{ course.grade_status === 'synced' ? 'Sudah Tersinkron' : 'Kirim ke SIAKAD Sekali Klik' }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Rejection Notes Alert if any -->
        <div v-if="course.grade_status === 'rejected' && course.grade_rejection_notes" class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 text-sm">
            <div class="font-black flex items-center gap-2 mb-1 text-rose-800">
                <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>Catatan Revisi dari BAAK:</span>
            </div>
            <p class="text-xs text-rose-700 pl-7">{{ course.grade_rejection_notes }}</p>
        </div>

        <!-- Gradebook Table (Solid Surface Minimalist Data Density) -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-8">
            <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">
                        Rekapitulasi Nilai Akhir Mahasiswa ({{ gradebookRows.length }} Peserta KRS)
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Total Bobot Tugas Terkonfigurasi: <strong class="text-slate-800">{{ totalWeight }}%</strong>
                    </p>
                </div>

                <div class="flex items-center gap-2 text-xs font-bold text-slate-600">
                    <span class="inline-block w-3 h-3 rounded bg-emerald-500"></span>
                    <span>A / B (Lulus Kompeten)</span>
                    <span class="inline-block w-3 h-3 rounded bg-red-500 ml-2"></span>
                    <span>D / E (Perlu Remedial)</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700 min-w-[760px]">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-900 font-black uppercase tracking-wider">
                        <tr>
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4">NPM</th>
                            <th class="py-3 px-4">Nama Mahasiswa</th>
                            <!-- Columns for each assignment -->
                            <th
                                v-for="asg in assignments"
                                :key="asg.id"
                                class="py-3 px-4 text-center font-mono whitespace-nowrap"
                            >
                                <span class="block truncate max-w-[130px]">{{ asg.title }}</span>
                                <span class="text-[10px] text-red-700 font-bold block mt-0.5">({{ asg.weight_percentage }}%)</span>
                            </th>
                            <th class="py-3 px-4 text-center bg-slate-100 font-black">Nilai Akhir (0-100)</th>
                            <th class="py-3 px-4 text-center bg-slate-100 font-black">Grade Huruf</th>
                            <th class="py-3 px-4 text-center bg-slate-100 font-black">Bobot IPK</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="(row, idx) in gradebookRows"
                            :key="row.student_id"
                            class="hover:bg-slate-50/70 transition-colors"
                        >
                            <td class="py-3 px-4 text-center font-bold text-slate-400">{{ idx + 1 }}</td>
                            <td class="py-3 px-4 font-mono font-bold text-slate-900">{{ row.npm }}</td>
                            <td class="py-3 px-4 font-bold text-slate-900 whitespace-nowrap">{{ row.name }}</td>

                            <!-- Dynamic Assignment Scores -->
                            <td
                                v-for="asg in row.assignments"
                                :key="asg.assignment_id"
                                class="py-3 px-4 text-center font-mono text-xs"
                            >
                                <span
                                    v-if="asg.score !== null"
                                    class="font-black text-slate-900"
                                >
                                    {{ asg.score }}
                                </span>
                                <span v-else class="text-slate-300 font-bold">-</span>
                            </td>

                            <!-- Final Score (Weighted Average) -->
                            <td class="py-3 px-4 text-center font-mono text-sm font-black bg-slate-50/80 text-slate-900">
                                {{ row.final_score }}
                            </td>

                            <!-- Letter Grade Badge -->
                            <td class="py-3 px-4 text-center bg-slate-50/80">
                                <span
                                    :class="[
                                        'inline-flex items-center justify-center w-8 h-6 rounded font-black text-xs font-mono',
                                        ['A', 'A-', 'B+', 'B'].includes(row.letter_grade) ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' :
                                        ['B-', 'C+', 'C'].includes(row.letter_grade) ? 'bg-blue-100 text-blue-800 border border-blue-300' :
                                        'bg-red-100 text-red-800 border border-red-300'
                                    ]"
                                >
                                    {{ row.letter_grade }}
                                </span>
                            </td>

                            <!-- Grade Point (Bobot IPK) -->
                            <td class="py-3 px-4 text-center font-mono font-bold text-slate-600 bg-slate-50/80">
                                {{ row.grade_point.toFixed(1) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Section: SIAKAD Sync Audit Logs -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-4 pb-2 border-b border-slate-100">
                <div>
                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">
                        Riwayat Log Sinkronisasi SIAKAD UKRI
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Jejak audit payload pengiriman nilai ke background worker SIAKAD dengan nomor referensi transaksi.
                    </p>
                </div>
            </div>

            <div v-if="syncLogs.length === 0" class="text-xs text-slate-500 italic py-4">
                Belum ada transaksi pengiriman nilai ke SIAKAD untuk kelas ini.
            </div>

            <div v-else class="space-y-3">
                <div
                    v-for="log in syncLogs"
                    :key="log.id"
                    class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs"
                >
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 border border-emerald-300">
                                {{ log.status }}
                            </span>
                            <span class="font-mono font-bold text-slate-900">
                                Ref: {{ log.response && log.response.reference_number ? log.response.reference_number : 'SYNC-UKRI' }}
                            </span>
                            <span class="text-slate-400">&bull;</span>
                            <span class="text-slate-500">{{ log.synced_at }}</span>
                        </div>
                        <p class="text-slate-600">
                            {{ log.response && log.response.message ? log.response.message : 'Sinkronisasi berhasil dijalankan.' }}
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="selectedPayload = log.payload"
                        class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-100 transition self-start sm:self-center shrink-0"
                    >
                        Lihat Detail Payload JSON
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Konfirmasi Kirim Nilai ke SIAKAD -->
        <div
            v-if="isConfirmModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
        >
            <div class="bg-white rounded-xl border border-slate-300 shadow-2xl max-w-md w-full p-6 overflow-hidden">
                <div class="flex items-center gap-3 mb-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-slate-900">
                            Pengesahan Nilai ke SIAKAD
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Konfirmasi pengiriman rekapitulasi nilai mahasiswa
                        </p>
                    </div>
                </div>

                <div class="text-xs text-slate-600 space-y-2 mb-6 p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <p>
                        Anda akan mengirimkan nilai akhir untuk <strong>{{ gradebookRows.length }} mahasiswa</strong> pada kelas:
                    </p>
                    <p class="font-mono font-bold text-slate-900">
                        {{ course.code }} - {{ course.name }} (Kelas {{ course.class_code }})
                    </p>
                    <p class="text-[11px] text-amber-800 bg-amber-50 p-2 rounded border border-amber-200">
                        Setelah disinkronkan, status kelas akan berubah menjadi <strong>Tersinkron (Read-Only)</strong> di SIAKAD UKRI.
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200">
                    <button
                        type="button"
                        @click="isConfirmModalOpen = false"
                        class="px-4 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 transition"
                        :disabled="isSyncing"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="executeSyncToSiakad"
                        class="px-5 py-2 rounded-lg bg-red-700 hover:bg-red-800 text-white text-xs font-black uppercase tracking-wider transition shadow-sm"
                        :disabled="isSyncing"
                    >
                        {{ isSyncing ? 'Mengirim ke SIAKAD...' : 'Ya, Kirim Sekarang' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Lihat Payload JSON -->
        <div
            v-if="selectedPayload"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
        >
            <div class="bg-white rounded-xl border border-slate-300 shadow-2xl max-w-2xl w-full p-6 overflow-hidden max-h-[85vh] flex flex-col">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                    <h3 class="text-sm font-black text-slate-900 font-mono">
                        Payload Transaksi SIAKAD
                    </h3>
                    <button
                        type="button"
                        @click="selectedPayload = null"
                        class="text-slate-400 hover:text-slate-600 font-black text-lg"
                    >
                        &times;
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto mt-4 p-3 rounded-lg bg-slate-900 text-emerald-400 font-mono text-xs">
                    <pre>{{ JSON.stringify(selectedPayload, null, 2) }}</pre>
                </div>

                <div class="flex items-center justify-end pt-3 border-t border-slate-200 mt-4">
                    <button
                        type="button"
                        @click="selectedPayload = null"
                        class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-bold"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
