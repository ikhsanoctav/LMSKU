<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    logs: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ status: 'all', search: '' }),
    },
    stats: {
        type: Object,
        required: true,
    },
});

const currentFilter = ref(props.filters.status || 'all');
const searchQuery = ref(props.filters.search || '');

// JSON Inspector Modal state
const isModalOpen = ref(false);
const activeLog = ref(null);
const activeTab = ref('response'); // response, payload

const openInspector = (log) => {
    activeLog.value = log;
    activeTab.value = 'response';
    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
    activeLog.value = null;
};

const applyFilter = (status) => {
    currentFilter.value = status;
    router.get(
        route('admin.sync-logs'),
        { status: status, search: searchQuery.value },
        { preserveState: true, replace: true }
    );
};

const handleSearch = () => {
    router.get(
        route('admin.sync-logs'),
        { status: currentFilter.value, search: searchQuery.value },
        { preserveState: true, replace: true }
    );
};

// Force Re-sync Action
const isResyncing = ref({});
const triggerForceResync = (log) => {
    if (!confirm(`Kirim ulang (Force Re-sync) data nilai kelas ${log.course_code} - ${log.course_name} ke gateway SIAKAD?`)) {
        return;
    }

    isResyncing.value[log.id] = true;
    router.post(route('admin.sync-logs.resync', log.id), {}, {
        onFinish: () => {
            isResyncing.value[log.id] = false;
        },
    });
};
</script>

<template>
    <Head title="Audit Trail & Log Integrasi SIAKAD" />

    <AuthenticatedLayout>
        <div class="space-y-6 pb-12">
            <!-- Header Section -->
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
                            <span>📡</span>
                            <span>Audit Trail &amp; Log Integrasi SIAKAD</span>
                        </h1>
                        <p class="text-xs text-slate-500 max-w-2xl leading-relaxed">
                            Log lengkap transmisi nilai dari ruang koreksi dosen ke SIAKAD UKRI. Dilengkapi kode status HTTP (200 OK / 500), payload JSON audit trail, dan tombol <strong>Force Re-sync</strong>.
                        </p>
                    </div>

                    <!-- Metrics Badges -->
                    <div class="flex items-center gap-3 shrink-0">
                        <div class="px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-center">
                            <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block">Total Log</span>
                            <span class="text-xl font-black text-slate-900">{{ stats.total }}</span>
                        </div>
                        <div class="px-4 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-center">
                            <span class="text-[10px] font-black uppercase tracking-wider text-emerald-700 block">Berhasil (200)</span>
                            <span class="text-xl font-black text-emerald-900">{{ stats.success }}</span>
                        </div>
                        <div class="px-4 py-2.5 rounded-xl bg-red-50 border border-red-200 text-center">
                            <span class="text-[10px] font-black uppercase tracking-wider text-red-700 block">Gagal (500)</span>
                            <span class="text-xl font-black text-red-900">{{ stats.failed }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter & Search Toolbar -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                <!-- Status Filter Pills -->
                <div class="flex items-center gap-1.5 p-1 bg-slate-100 rounded-xl border border-slate-200 self-start md:self-auto overflow-x-auto max-w-full">
                    <button
                        type="button"
                        @click="applyFilter('all')"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-xs font-bold transition whitespace-nowrap',
                            currentFilter === 'all'
                                ? 'bg-white text-slate-900 shadow-sm'
                                : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        Semua Status ({{ stats.total }})
                    </button>
                    <button
                        type="button"
                        @click="applyFilter('success')"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-xs font-bold transition whitespace-nowrap',
                            currentFilter === 'success'
                                ? 'bg-white text-emerald-800 shadow-sm'
                                : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        ✓ Berhasil ({{ stats.success }})
                    </button>
                    <button
                        type="button"
                        @click="applyFilter('failed')"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-xs font-bold transition whitespace-nowrap',
                            currentFilter === 'failed'
                                ? 'bg-white text-red-800 shadow-sm'
                                : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        ✕ Gagal / Timeout ({{ stats.failed }})
                    </button>
                </div>

                <!-- Search Input -->
                <form @submit.prevent="handleSearch" class="flex items-center gap-2 w-full md:w-auto">
                    <div class="relative flex-1 md:flex-initial">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                            🔍
                        </span>
                        <input
                            type="text"
                            v-model="searchQuery"
                            placeholder="Cari mata kuliah / dosen..."
                            class="pl-9 pr-4 py-1.5 text-xs rounded-xl border-slate-200 focus:ring-red-600 focus:border-red-600 w-full sm:w-64"
                        />
                    </div>
                    <button
                        type="submit"
                        class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition shadow-sm shrink-0"
                    >
                        Cari
                    </button>
                </form>
            </div>

            <!-- Table Card -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs min-w-[720px]">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-500">
                                <th class="p-4">Waktu Transmisi</th>
                                <th class="p-4">Mata Kuliah / ID SIAKAD</th>
                                <th class="p-4">Dosen Pengirim</th>
                                <th class="p-4">Jumlah Nilai</th>
                                <th class="p-4">Status HTTP</th>
                                <th class="p-4">Nomor Referensi</th>
                                <th class="p-4 text-right">Aksi Audit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                            <tr
                                v-for="log in logs.data"
                                :key="log.id"
                                class="hover:bg-slate-50/70 transition"
                            >
                                <td class="p-4 whitespace-nowrap">
                                    <div class="font-bold text-slate-900">{{ log.synced_at }}</div>
                                    <span class="text-[10px] text-slate-400">{{ log.synced_at_human }}</span>
                                </td>

                                <td class="p-4">
                                    <div class="font-black text-slate-900">{{ log.course_code }} - {{ log.course_name }}</div>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <span class="text-[10px] font-mono text-slate-500 bg-slate-100 px-1.5 py-0.2 rounded border border-slate-200">
                                            {{ log.siakad_class_id }}
                                        </span>
                                        <span class="text-[10px] text-slate-400">Kelas {{ log.class_code }}</span>
                                    </div>
                                </td>

                                <td class="p-4">
                                    <div class="font-bold text-slate-900">{{ log.lecturer_name }}</div>
                                    <span class="text-[10px] text-slate-400 font-mono">NIP: {{ log.lecturer_nip }}</span>
                                </td>

                                <td class="p-4 font-bold text-slate-800">
                                    {{ log.total_students }} Mahasiswa
                                </td>

                                <td class="p-4">
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-[11px] font-black uppercase tracking-wider"
                                        :class="log.status === 'success' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-red-100 text-red-800 border border-red-300'"
                                    >
                                        <span v-if="log.status === 'success'">✓</span>
                                        <span v-else>✕</span>
                                        <span>{{ log.status_code }} {{ log.status === 'success' ? 'OK' : 'ERROR' }}</span>
                                    </span>
                                    <span v-if="log.error_message" class="block text-[10px] text-red-600 truncate max-w-xs mt-1" :title="log.error_message">
                                        {{ log.error_message }}
                                    </span>
                                </td>

                                <td class="p-4 font-mono text-[11px] text-slate-600">
                                    {{ log.reference_number }}
                                </td>

                                <td class="p-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <!-- Tombol Detail JSON -->
                                        <button
                                            type="button"
                                            @click="openInspector(log)"
                                            class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition"
                                            title="Lihat Detail Payload JSON & Respons"
                                        >
                                            Inspect JSON
                                        </button>

                                        <!-- Tombol Force Re-sync -->
                                        <button
                                            type="button"
                                            @click="triggerForceResync(log)"
                                            :disabled="isResyncing[log.id]"
                                            class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-red-700 hover:bg-red-800 disabled:opacity-50 text-white font-bold text-xs transition shadow-xs"
                                            title="Pemicu manual pengiriman ulang nilai ke gateway SIAKAD"
                                        >
                                            <span v-if="isResyncing[log.id]">Mengirim...</span>
                                            <span v-else>Force Re-sync</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="logs.data.length === 0" class="p-12 text-center text-slate-400 text-xs">
                    <span class="text-3xl block mb-2">🔍</span>
                    <h4 class="text-sm font-bold text-slate-700">Tidak ada log yang sesuai filter</h4>
                    <p class="text-[11px] text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau setel status ke Semua.</p>
                </div>
            </div>
        </div>

        <!-- JSON Inspector Modal Dialog -->
        <div
            v-if="isModalOpen && activeLog"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-sm animate-fade-in"
            role="dialog"
            aria-modal="true"
        >
            <div class="w-full max-w-3xl bg-slate-900 text-white rounded-2xl shadow-2xl border border-slate-700 overflow-hidden flex flex-col max-h-[85vh]">
                <!-- Modal Header -->
                <div class="p-5 border-b border-slate-800 flex items-center justify-between shrink-0">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span
                                class="px-2 py-0.5 rounded text-[10px] font-black uppercase font-mono"
                                :class="activeLog.status === 'success' ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white'"
                            >
                                HTTP {{ activeLog.status_code }}
                            </span>
                            <span class="text-xs text-slate-400 font-mono">{{ activeLog.reference_number }}</span>
                        </div>
                        <h3 class="text-sm font-black text-white">
                            {{ activeLog.course_code }} - {{ activeLog.course_name }} ({{ activeLog.siakad_class_id }})
                        </h3>
                    </div>

                    <button
                        type="button"
                        @click="closeModal"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition"
                    >
                        ✕
                    </button>
                </div>

                <!-- Tabs: Payload vs Response -->
                <div class="flex items-center gap-2 px-5 py-2.5 bg-slate-800/80 border-b border-slate-800 shrink-0 text-xs font-bold">
                    <button
                        type="button"
                        @click="activeTab = 'response'"
                        :class="[
                            'px-3 py-1.5 rounded-lg transition',
                            activeTab === 'response' ? 'bg-slate-700 text-white' : 'text-slate-400 hover:text-white'
                        ]"
                    >
                        HTTP Response Gateway
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'payload'"
                        :class="[
                            'px-3 py-1.5 rounded-lg transition',
                            activeTab === 'payload' ? 'bg-slate-700 text-white' : 'text-slate-400 hover:text-white'
                        ]"
                    >
                        Transmission Payload JSON ({{ activeLog.total_students }} Mahasiswa)
                    </button>
                </div>

                <!-- Code Block View -->
                <div class="flex-1 overflow-auto p-5 font-mono text-xs bg-slate-950 text-slate-200">
                    <pre v-if="activeTab === 'response'" class="whitespace-pre-wrap leading-relaxed text-emerald-400">
{{ JSON.stringify(activeLog.response, null, 2) }}
                    </pre>
                    <pre v-else class="whitespace-pre-wrap leading-relaxed text-sky-300">
{{ JSON.stringify(activeLog.payload, null, 2) }}
                    </pre>
                </div>

                <!-- Modal Footer -->
                <div class="p-4 border-t border-slate-800 bg-slate-900 flex items-center justify-between text-xs shrink-0">
                    <span class="text-slate-400 text-[11px]">Waktu Transmisi: {{ activeLog.synced_at }}</span>
                    <button
                        type="button"
                        @click="closeModal"
                        class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold transition"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
