<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
    recentLogs: {
        type: Array,
        default: () => [],
    },
    gatewayStatus: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <Head title="Dasbor Administrator & Integrasi SIAKAD" />

    <AuthenticatedLayout>
        <div class="space-y-6 pb-12">
            <!-- Header Banner -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-slate-900 text-white">
                                Panel Super Administrator
                            </span>
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-300 flex items-center gap-1">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                                Gateway Terhubung
                            </span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                            Pusat Integrasi &amp; Data Master SIAKAD
                        </h1>
                        <p class="text-xs text-slate-500 max-w-2xl leading-relaxed">
                            Pantau antrean pengiriman nilai ke SIAKAD, riwayat audit trail (HTTP 200/500), serta pengelolaan data master kelas dan mahasiswa (Automated Provisioning).
                        </p>
                    </div>

                    <!-- Quick Actions -->
                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <Link
                            :href="route('admin.users.index')"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-purple-700 hover:bg-purple-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <span>Kelola 5 Role &amp; Pengguna</span>
                        </Link>
                        <Link
                            :href="route('admin.provisioning')"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm"
                        >
                            <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span>Kelola Provisioning</span>
                        </Link>
                        <Link
                            :href="route('admin.sync-logs')"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-red-700 hover:bg-red-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Audit Log Transmisi</span>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Stats Metric Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Stat 1: Kelas Aktif -->
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-slate-500 mb-2">
                            <span class="text-xs font-black uppercase tracking-wider">Kelas Ter-provisioning</span>
                            <span class="text-lg">🏛️</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black text-slate-900">{{ stats.total_courses }}</span>
                            <span class="text-xs font-bold text-slate-500">Kelas Aktif</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3 pt-3 border-t border-slate-100">
                        Diampu oleh {{ stats.total_lecturers }} Dosen Tetap
                    </p>
                </div>

                <!-- Stat 2: Mahasiswa Aktif -->
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-slate-500 mb-2">
                            <span class="text-xs font-black uppercase tracking-wider">Roster Mahasiswa</span>
                            <span class="text-lg">👥</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black text-slate-900">{{ stats.active_enrollments }}</span>
                            <span class="text-xs font-bold text-emerald-700">KRS Aktif</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3 pt-3 border-t border-slate-100 flex items-center justify-between">
                        <span>Dropped (Batal Tambah):</span>
                        <strong class="text-amber-700">{{ stats.dropped_enrollments }}</strong>
                    </p>
                </div>

                <!-- Stat 3: Transmisi Nilai Berhasil -->
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-slate-500 mb-2">
                            <span class="text-xs font-black uppercase tracking-wider">Transmisi Nilai (200 OK)</span>
                            <span class="text-lg">📡</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black text-emerald-800">{{ stats.success_sync_logs }}</span>
                            <span class="text-xs font-bold text-slate-500">Log Sukses</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3 pt-3 border-t border-slate-100">
                        Tingkat Keberhasilan: <strong>{{ stats.sync_success_rate }}%</strong>
                    </p>
                </div>

                <!-- Stat 4: Antrean Gagal / Retry -->
                <div
                    class="bg-white p-5 rounded-2xl border shadow-sm flex flex-col justify-between"
                    :class="stats.failed_sync_logs > 0 ? 'border-red-300 bg-red-50/20' : 'border-slate-200'"
                >
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-black uppercase tracking-wider" :class="stats.failed_sync_logs > 0 ? 'text-red-800' : 'text-slate-500'">
                                Transmisi Gagal (Retry)
                            </span>
                            <span class="text-lg">⚠️</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black" :class="stats.failed_sync_logs > 0 ? 'text-red-700' : 'text-slate-900'">
                                {{ stats.failed_sync_logs }}
                            </span>
                            <span class="text-xs font-bold text-slate-500">Perlu Force Re-sync</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3 pt-3 border-t border-slate-100">
                        Otomatis coba ulang hingga 3x
                    </p>
                </div>
            </div>

            <!-- 5 Peran Civitas Akademika (Role Distribution) -->
            <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
                    <div>
                        <h2 class="text-sm font-black uppercase tracking-wider text-slate-900 flex items-center gap-2">
                            <span>👥</span>
                            <span>Distribusi 5 Peran Civitas LMS UKRI</span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Total {{ stats.total_users || 0 }} akun terdaftar aktif dalam ekosistem LMS &amp; SIAKAD UKRI.
                        </p>
                    </div>
                    <Link
                        :href="route('admin.users.index')"
                        class="text-xs font-bold text-red-700 hover:text-red-800 hover:underline flex items-center gap-1 self-start sm:self-auto"
                    >
                        <span>Kelola Seluruh Pengguna</span>
                        <span>&rarr;</span>
                    </Link>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                    <!-- Mahasiswa -->
                    <Link
                        :href="route('admin.users.index', { role: 'mahasiswa' })"
                        class="p-3.5 rounded-xl bg-indigo-50/60 border border-indigo-100 hover:bg-indigo-100/60 transition"
                    >
                        <div class="flex items-center justify-between text-indigo-900 text-xs font-bold mb-1">
                            <span>Mahasiswa</span>
                            <span>🎓</span>
                        </div>
                        <div class="text-2xl font-black text-indigo-950">{{ stats.total_students }}</div>
                        <span class="text-[10px] text-indigo-700 font-semibold">Peserta Kuliah</span>
                    </Link>

                    <!-- Dosen -->
                    <Link
                        :href="route('admin.users.index', { role: 'dosen' })"
                        class="p-3.5 rounded-xl bg-red-50/60 border border-red-100 hover:bg-red-100/60 transition"
                    >
                        <div class="flex items-center justify-between text-red-900 text-xs font-bold mb-1">
                            <span>Dosen</span>
                            <span>👨‍🏫</span>
                        </div>
                        <div class="text-2xl font-black text-red-950">{{ stats.total_lecturers }}</div>
                        <span class="text-[10px] text-red-700 font-semibold">Dosen Pengampu</span>
                    </Link>

                    <!-- TU -->
                    <Link
                        :href="route('admin.users.index', { role: 'tu' })"
                        class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-100 hover:bg-emerald-100/60 transition"
                    >
                        <div class="flex items-center justify-between text-emerald-900 text-xs font-bold mb-1">
                            <span>Tata Usaha</span>
                            <span>📋</span>
                        </div>
                        <div class="text-2xl font-black text-emerald-950">{{ stats.total_tu || 0 }}</div>
                        <span class="text-[10px] text-emerald-700 font-semibold">Staf TU Fakultas</span>
                    </Link>

                    <!-- Akademik -->
                    <Link
                        :href="route('admin.users.index', { role: 'akademik' })"
                        class="p-3.5 rounded-xl bg-sky-50/60 border border-sky-100 hover:bg-sky-100/60 transition"
                    >
                        <div class="flex items-center justify-between text-sky-900 text-xs font-bold mb-1">
                            <span>Akademik</span>
                            <span>🏛️</span>
                        </div>
                        <div class="text-2xl font-black text-sky-950">{{ stats.total_academic || 0 }}</div>
                        <span class="text-[10px] text-sky-700 font-semibold">BAAK &amp; Roster</span>
                    </Link>

                    <!-- Superadmin -->
                    <Link
                        :href="route('admin.users.index', { role: 'superadmin' })"
                        class="p-3.5 rounded-xl bg-purple-50/60 border border-purple-100 hover:bg-purple-100/60 transition col-span-2 sm:col-span-1"
                    >
                        <div class="flex items-center justify-between text-purple-900 text-xs font-bold mb-1">
                            <span>Super Admin</span>
                            <span>🛡️</span>
                        </div>
                        <div class="text-2xl font-black text-purple-950">{{ stats.total_superadmins || 0 }}</div>
                        <span class="text-[10px] text-purple-700 font-semibold">Akses Penuh</span>
                    </Link>
                </div>
            </div>

            <!-- Gateway Health & Architecture Info -->
            <div class="bg-slate-900 text-white rounded-2xl p-6 sm:p-7 shadow-xl">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-6 border-b border-slate-800">
                    <div class="flex items-center gap-4">
                        <div class="h-12 w-12 rounded-2xl bg-emerald-500/20 border border-emerald-500/40 text-emerald-400 flex items-center justify-center text-xl shrink-0">
                            ⚡
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-black text-white">{{ gatewayStatus.name }}</h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                                    {{ gatewayStatus.status }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">
                                Protokol: {{ gatewayStatus.protocol }} &bull; Latensi Rata-rata: {{ gatewayStatus.latency }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="text-right">
                            <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block">Detak Terakhir</span>
                            <span class="text-xs font-mono font-bold text-emerald-400">{{ gatewayStatus.last_heartbeat }}</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-6 text-xs">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block mb-1">A. Inbound Provisioning</span>
                        <p class="text-slate-300 leading-relaxed">
                            Penarikan data kelas aktif, jadwal, dan mahasiswa KRS disetujui melalui operasi upsert (updateOrCreate) tanpa redundansi akun.
                        </p>
                    </div>
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block mb-1">B. Outbound Grade Sync</span>
                        <p class="text-slate-300 leading-relaxed">
                            Pengiriman rekap nilai akhir dosen diproses via antrean asinkron (Background Queue Worker) dengan 3x Retry Mechanism.
                        </p>
                    </div>
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block mb-1">C. Audit Trail &amp; Re-sync</span>
                        <p class="text-slate-300 leading-relaxed">
                            Setiap transmisi dicatat lengkap dengan respons HTTP (200/500) dan dapat dipicu ulang sewaktu-waktu oleh admin.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Recent Outbound Sync Logs Table -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-black text-slate-900 flex items-center gap-2">
                            <span>📋</span>
                            <span>Riwayat Transmisi Nilai Terkini (Outbound Sync)</span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Menampilkan 5 transmisi nilai terakhir dari ruang buku nilai dosen ke SIAKAD
                        </p>
                    </div>

                    <Link
                        :href="route('admin.sync-logs')"
                        class="text-xs font-bold text-red-700 hover:text-red-800 hover:underline flex items-center gap-1"
                    >
                        <span>Lihat Semua Log</span>
                        <span>&rarr;</span>
                    </Link>
                </div>

                <!-- Table -->
                <div v-if="recentLogs.length > 0" class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-500">
                                <th class="p-3">Waktu Transmisi</th>
                                <th class="p-3">Mata Kuliah / Kelas</th>
                                <th class="p-3">Dosen Pengirim</th>
                                <th class="p-3">Status HTTP</th>
                                <th class="p-3">No. Referensi</th>
                                <th class="p-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                            <tr
                                v-for="log in recentLogs"
                                :key="log.id"
                                class="hover:bg-slate-50/60 transition"
                            >
                                <td class="p-3 whitespace-nowrap">
                                    <div class="font-bold text-slate-900">{{ log.synced_at }}</div>
                                    <span class="text-[10px] text-slate-400">{{ log.synced_at_human }}</span>
                                </td>
                                <td class="p-3">
                                    <div class="font-black text-slate-900">{{ log.course_code }} - {{ log.course_name }}</div>
                                    <span class="text-[10px] font-mono text-slate-500">{{ log.siakad_class_id }} (Kelas {{ log.class_code }})</span>
                                </td>
                                <td class="p-3">
                                    <div class="font-bold text-slate-900">{{ log.lecturer_name }}</div>
                                </td>
                                <td class="p-3">
                                    <span
                                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-[10px] font-black uppercase tracking-wider"
                                        :class="log.status === 'success' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-red-100 text-red-800 border border-red-300'"
                                    >
                                        {{ log.status_code }} {{ log.status === 'success' ? 'OK' : 'FAIL' }}
                                    </span>
                                </td>
                                <td class="p-3 font-mono text-slate-600">
                                    {{ log.reference_number }}
                                </td>
                                <td class="p-3 text-right">
                                    <Link
                                        :href="route('admin.sync-logs')"
                                        class="font-bold text-red-700 hover:text-red-800 hover:underline text-xs"
                                    >
                                        Detail &rarr;
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="p-8 text-center text-slate-400 text-xs">
                    <span>Belum ada log transmisi nilai yang tercatat.</span>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
