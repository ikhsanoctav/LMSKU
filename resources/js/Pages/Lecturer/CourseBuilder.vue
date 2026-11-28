<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AddSessionModal from '@/Components/AddSessionModal.vue';
import DocumentViewerModal from '@/Components/DocumentViewerModal.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

const props = defineProps({
    course: {
        type: Object,
        required: true,
    },
    sessions: {
        type: Array,
        required: true,
    },
    students: {
        type: Array,
        default: () => [],
    },
});

// State pertemuan aktif terpilih (default pertemuan 1)
const activeSession = ref(props.sessions[0] || null);

// In-App Document Viewer Modal state
const isViewerModalOpen = ref(false);
const activeViewerDoc = ref(null);

const previewDocument = (doc) => {
    activeViewerDoc.value = doc;
    isViewerModalOpen.value = true;
};

const closeViewerModal = () => {
    isViewerModalOpen.value = false;
    activeViewerDoc.value = null;
};

// Modal Tambah Pertemuan Baru
const isAddSessionModalOpen = ref(false);

const isSyncingSiakadSessions = ref(false);

const syncSessionsFromSiakad = () => {
    isSyncingSiakadSessions.value = true;
    router.post(route('lecturer.courses.sessions.siakad.sync', props.course.id), {}, {
        preserveScroll: true,
        onFinish: () => {
            isSyncingSiakadSessions.value = false;
        },
    });
};

const handleSessionAdded = () => {
    // Otomatis pilih pertemuan paling akhir yang baru dibuat
    if (props.sessions.length > 0) {
        activeSession.value = props.sessions[props.sessions.length - 1];
    }
};

watch(() => props.sessions, (newSessions) => {
    if (newSessions && newSessions.length > 0) {
        const found = newSessions.find(s => activeSession.value && s.id === activeSession.value.id);
        if (found) {
            activeSession.value = found;
        } else {
            activeSession.value = newSessions[newSessions.length - 1];
        }
    }
}, { deep: true });

// Modal Presensi Mahasiswa SIAKAD
const isAttendanceModalOpen = ref(false);
const selectedSessionForAttendance = ref(null);
const isSyncingAttendance = ref(false);

const openAttendanceModal = (session) => {
    selectedSessionForAttendance.value = session;
    isAttendanceModalOpen.value = true;
};

const syncAttendance = (session) => {
    if (!session) return;
    isSyncingAttendance.value = true;
    router.post(route('lecturer.courses.sessions.attendance.sync', [props.course.id, session.id]), {}, {
        preserveScroll: true,
        onSuccess: () => {
            // Perbarui sesi aktif dari props sessions yang baru
            const updated = props.sessions.find(s => s.id === session.id);
            if (updated) {
                if (activeSession.value && activeSession.value.id === updated.id) {
                    activeSession.value = updated;
                }
                selectedSessionForAttendance.value = updated;
            }
        },
        onFinish: () => {
            isSyncingAttendance.value = false;
        },
    });
};

const sessionAttendanceRoster = computed(() => {
    if (!selectedSessionForAttendance.value) return [];
    const atts = selectedSessionForAttendance.value.attendances || [];
    const attMap = new Map();
    atts.forEach(a => attMap.set(a.student_id, a));

    const enrolled = props.students && props.students.length > 0
        ? props.students
        : (props.course.students || []);

    return enrolled.map(std => {
        const a = attMap.get(std.id);
        return {
            ...std,
            attendance: a ? {
                status: a.status,
                status_label: a.status === 'hadir' ? 'Hadir di Kelas' : (a.status === 'sakit' ? 'Sakit' : (a.status === 'izin' ? 'Izin BAAK' : 'Tidak Hadir / Alpa')),
                check_in_at: a.check_in_at ? new Date(a.check_in_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB' : null,
                notes: a.notes,
                siakad_id: a.siakad_attendance_id,
            } : {
                status: 'alpa',
                status_label: 'Tidak Hadir / Alpa',
                check_in_at: null,
                notes: 'Belum ada data presensi SIAKAD',
                siakad_id: null,
            },
        };
    });
});

const attendanceStats = computed(() => {
    const roster = sessionAttendanceRoster.value;
    const total = roster.length;
    const hadir = roster.filter(s => s.attendance.status === 'hadir').length;
    const sakit = roster.filter(s => s.attendance.status === 'sakit').length;
    const izin = roster.filter(s => s.attendance.status === 'izin').length;
    const alpa = roster.filter(s => s.attendance.status === 'alpa').length;
    const percent = total > 0 ? Math.round((hadir / total) * 100) : 0;
    return { total, hadir, sakit, izin, alpa, percent };
});

// Modal Tambah Materi
const isMaterialModalOpen = ref(false);
const materialForm = useForm({
    title: '',
    description: '',
    type: 'slide', // slide, document, video, link
    visibility: 'published', // draft, published, scheduled
    scheduled_at: '',
    video_url: '',
    file: null,
});

const openMaterialModal = () => {
    materialForm.reset();
    isMaterialModalOpen.value = true;
};

const handleFileChange = (e) => {
    materialForm.file = e.target.files[0] || null;
};

const submitMaterial = () => {
    if (!activeSession.value) return;

    materialForm.post(route('lecturer.courses.sessions.materials.store', [props.course.id, activeSession.value.id]), {
        onSuccess: () => {
            isMaterialModalOpen.value = false;
            materialForm.reset();
            // Refresh activeSession dari sessions data
            const updated = props.sessions.find(s => s.id === activeSession.value.id);
            if (updated) activeSession.value = updated;
        },
    });
};

// Modal Edit Rincian Pertemuan
const isEditSessionModalOpen = ref(false);
const sessionEditForm = useForm({
    title: '',
    description: '',
    scheduled_at: '',
});

const openEditSessionModal = () => {
    if (!activeSession.value) return;
    sessionEditForm.title = activeSession.value.title;
    sessionEditForm.description = activeSession.value.description || '';
    sessionEditForm.scheduled_at = activeSession.value.scheduled_at || '';
    isEditSessionModalOpen.value = true;
};

const submitSessionEdit = () => {
    if (!activeSession.value) return;

    sessionEditForm.put(route('lecturer.courses.sessions.update', [props.course.id, activeSession.value.id]), {
        onSuccess: () => {
            isEditSessionModalOpen.value = false;
        },
    });
};

// Toggle Visibility Materi
const toggleVisibility = (material, newVisibility) => {
    router.patch(route('lecturer.materials.visibility', material.id), {
        visibility: newVisibility,
    }, {
        preserveScroll: true,
    });
};

// Hapus Materi
const deleteMaterial = (material) => {
    if (confirm(`Hapus materi "${material.title}"?`)) {
        router.delete(route('lecturer.materials.destroy', material.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head :title="`Course Builder - ${course.code} - LMS UKRI`" />

    <AuthenticatedLayout>
        <!-- Top Breadcrumb & Header -->
        <div class="mb-6">
            <div class="flex items-center gap-2 text-xs font-bold text-slate-500 mb-2">
                <Link :href="route('lecturer.dashboard')" class="hover:text-red-700 transition">
                    Dasbor Pengampu
                </Link>
                <span>/</span>
                <span class="text-slate-900 font-mono">{{ course.code }} (Kelas {{ course.class_code }})</span>
                <span>/</span>
                <span class="text-slate-900">Course Builder (16 Pertemuan)</span>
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
                        <span class="px-2 py-0.5 rounded text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                            {{ course.credits }} SKS
                        </span>
                        <span class="text-xs font-semibold text-slate-500">
                            ID SIAKAD: {{ course.siakad_class_id }}
                        </span>
                    </div>

                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                        {{ course.name }}
                    </h1>
                    <p class="text-xs text-slate-600 mt-1">
                        {{ course.faculty }} &bull; {{ course.department }} &bull; {{ course.schedule_day }}, {{ course.schedule_time }} &bull; {{ course.room }}
                    </p>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <!-- Tombol Tarik Silabus & Pertemuan dari SIAKAD -->
                    <button
                        type="button"
                        @click="syncSessionsFromSiakad"
                        :disabled="isSyncingSiakadSessions"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-900 text-xs font-bold border border-indigo-200 shadow-sm transition disabled:opacity-50"
                        title="Tarik dan perbarui silabus pertemuan dari gateway SIAKAD UKRI"
                    >
                        <svg class="w-3.5 h-3.5 text-indigo-600" :class="{ 'animate-spin': isSyncingSiakadSessions }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>{{ isSyncingSiakadSessions ? 'Sinkronisasi SIAKAD...' : 'Tarik dari SIAKAD' }}</span>
                    </button>

                    <Link
                        :href="route('lecturer.courses.assignments', course.id)"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-800 text-xs font-bold border border-slate-300 shadow-sm transition"
                    >
                        <span>Kelola Tugas</span>
                    </Link>
                    <Link
                        :href="route('lecturer.courses.gradebook', course.id)"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-800 text-xs font-bold border border-slate-300 shadow-sm transition"
                    >
                        <span>Buku Nilai &amp; SIAKAD</span>
                    </Link>
                </div>
            </div>
        </div>

        <!-- Main Layout: 16 Pertemuan Sidebar + Active Session Workspace -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- Left Column: Navigation 16 Pertemuan Silabus (4 cols on desktop) -->
            <div class="lg:col-span-4 space-y-3">
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-100 gap-2">
                        <div>
                            <h2 class="text-xs font-black uppercase tracking-wider text-slate-900">
                                Silabus Pertemuan
                            </h2>
                            <span class="text-[10px] font-bold text-slate-500">
                                {{ sessions.length }} Sesi Terjadwal
                            </span>
                        </div>
                        <button
                            type="button"
                            @click="isAddSessionModalOpen = true"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition shadow-sm"
                            title="Tambah Pertemuan &amp; Materi Baru"
                        >
                            <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>+ Pertemuan</span>
                        </button>
                    </div>

                    <!-- Scrollable list of 16 sessions -->
                    <div class="space-y-1.5 max-h-[300px] lg:max-h-[650px] overflow-y-auto pr-1">
                        <button
                            v-for="session in sessions"
                            :key="session.id"
                            type="button"
                            @click="activeSession = session"
                            :class="[
                                'w-full text-left p-3 rounded-lg border transition-all flex items-start gap-3',
                                activeSession && activeSession.id === session.id
                                    ? 'bg-slate-900 text-white border-slate-900 shadow-sm'
                                    : 'bg-white text-slate-800 border-slate-200 hover:border-slate-300 hover:bg-slate-50'
                            ]"
                        >
                            <!-- Session Number Badge -->
                            <span
                                :class="[
                                    'shrink-0 flex h-7 w-7 items-center justify-center rounded font-mono text-xs font-black',
                                    session.is_uts || session.is_uas
                                        ? 'bg-red-600 text-white'
                                        : (activeSession && activeSession.id === session.id ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-800')
                                ]"
                            >
                                P{{ session.session_number }}
                            </span>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-1">
                                    <p
                                        :class="[
                                            'text-xs font-black truncate leading-tight',
                                            activeSession && activeSession.id === session.id ? 'text-white' : 'text-slate-900'
                                        ]"
                                    >
                                        {{ session.title }}
                                    </p>
                                    <span v-if="session.is_uts" class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase bg-red-100 text-red-800 shrink-0">
                                        UTS
                                    </span>
                                    <span v-else-if="session.is_uas" class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase bg-red-100 text-red-800 shrink-0">
                                        UAS
                                    </span>
                                </div>
                                <div class="flex items-center gap-2 mt-1.5 text-[11px] flex-wrap" :class="activeSession && activeSession.id === session.id ? 'text-slate-300' : 'text-slate-500'">
                                    <span>{{ session.materials ? session.materials.length : 0 }} Modul</span>
                                    <span>&bull;</span>
                                    <span>{{ session.assignments ? session.assignments.length : 0 }} Tugas</span>
                                    <template v-if="session.attendances && session.attendances.length">
                                        <span>&bull;</span>
                                        <span class="inline-flex items-center gap-1 font-bold" :class="activeSession && activeSession.id === session.id ? 'text-emerald-300' : 'text-emerald-700'">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            {{ session.attendances.filter(a => a.status === 'hadir').length }} Hadir
                                        </span>
                                    </template>
                                    <template v-if="session.siakad_bap_id">
                                        <span>&bull;</span>
                                        <span class="inline-flex items-center gap-0.5 font-bold text-[10px]" :class="activeSession && activeSession.id === session.id ? 'text-indigo-200' : 'text-indigo-700'">
                                            SIAKAD
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right Column: Active Session Workspace (8 cols on desktop) -->
            <div class="lg:col-span-8 space-y-6">
                <div v-if="activeSession" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    
                    <!-- Session Header Bar -->
                    <div class="p-6 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2 mb-1 flex-wrap">
                                <span class="px-2.5 py-0.5 rounded text-xs font-black" :class="activeSession.is_uts || activeSession.is_uas ? 'bg-red-600 text-white' : 'bg-slate-900 text-white'">
                                    PERTEMUAN {{ activeSession.session_number }}
                                </span>
                                <span v-if="activeSession.is_uts" class="px-2 py-0.5 rounded text-xs font-bold bg-red-100 text-red-800 border border-red-300">
                                    Evaluasi Ujian Tengah Semester
                                </span>
                                <span v-else-if="activeSession.is_uas" class="px-2 py-0.5 rounded text-xs font-bold bg-red-100 text-red-800 border border-red-300">
                                    Evaluasi Ujian Akhir Semester
                                </span>
                                <span v-if="activeSession.scheduled_at" class="text-xs font-semibold text-slate-500">
                                    Jadwal: {{ activeSession.scheduled_at }}
                                </span>
                                <span v-if="activeSession.siakad_bap_id" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                                    BAP SIAKAD: {{ activeSession.siakad_bap_id }}
                                </span>
                            </div>
                            <h2 class="text-xl font-black text-slate-900">
                                {{ activeSession.title }}
                            </h2>
                            <p class="text-xs text-slate-600 mt-1 max-w-2xl leading-relaxed">
                                {{ activeSession.description || 'Belum ada ringkasan deskripsi silabus untuk pertemuan ini.' }}
                            </p>
                        </div>

                        <!-- Top Action Buttons -->
                        <div class="flex items-center gap-2 shrink-0 flex-wrap">
                            <!-- Presensi Mahasiswa SIAKAD Button -->
                            <button
                                type="button"
                                @click="openAttendanceModal(activeSession)"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold border border-emerald-300 transition shadow-2xs"
                                title="Lihat Daftar Mahasiswa & Presensi SIAKAD Pertemuan Ini"
                            >
                                <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Presensi SIAKAD</span>
                                <span v-if="activeSession.attendances && activeSession.attendances.length" class="px-1.5 py-0.2 rounded bg-emerald-700 text-white text-[10px] font-black">
                                    {{ activeSession.attendances.filter(a => a.status === 'hadir').length }}/{{ (props.students && props.students.length) || activeSession.attendances.length }}
                                </span>
                            </button>

                            <button
                                type="button"
                                @click="openEditSessionModal"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold border border-slate-300 transition"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                </svg>
                                <span>Edit Sesi</span>
                            </button>

                            <button
                                type="button"
                                @click="openMaterialModal"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-red-700 hover:bg-red-800 text-white text-xs font-black uppercase tracking-wider transition shadow-sm"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Tambah Materi</span>
                            </button>
                        </div>
                    </div>

                    <!-- Materials Content List -->
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">
                                Modul &amp; Bahan Perkuliahan (Multi-Format)
                            </h3>
                            <span class="text-xs text-slate-500 font-semibold">
                                {{ activeSession.materials ? activeSession.materials.length : 0 }} Modul Terunggah
                            </span>
                        </div>

                        <!-- Empty State -->
                        <div
                            v-if="!activeSession.materials || activeSession.materials.length === 0"
                            class="text-center py-12 px-4 border-2 border-dashed border-slate-200 rounded-xl"
                        >
                            <span class="text-3xl block mb-2">📁</span>
                            <h4 class="text-sm font-black text-slate-800">Belum ada materi untuk pertemuan ini</h4>
                            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                                Unggah slide presentasi (PPTX/PDF), modul praktikum (DOCX), atau sematkan video materi YouTube.
                            </p>
                            <button
                                type="button"
                                @click="openMaterialModal"
                                class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-900 hover:bg-black text-white text-xs font-bold transition"
                            >
                                <span>Unggah Materi Pertama</span>
                            </button>
                        </div>

                        <!-- Materials List Cards -->
                        <div v-else class="space-y-3">
                            <div
                                v-for="mat in activeSession.materials"
                                :key="mat.id"
                                class="p-4 rounded-xl border border-slate-200 bg-white hover:border-slate-300 transition-all flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4"
                            >
                                <div class="flex items-start gap-3">
                                    <!-- Icon by Type -->
                                    <div
                                        class="shrink-0 flex h-10 w-10 items-center justify-center rounded-lg font-black text-xs"
                                        :class="[
                                            mat.type === 'slide' ? 'bg-amber-100 text-amber-800 border border-amber-200' :
                                            mat.type === 'video' ? 'bg-red-100 text-red-800 border border-red-200' :
                                            'bg-blue-100 text-blue-800 border border-blue-200'
                                        ]"
                                    >
                                        <span v-if="mat.type === 'slide'">📊</span>
                                        <span v-else-if="mat.type === 'video'">🎥</span>
                                        <span v-else>📄</span>
                                    </div>

                                    <div>
                                        <div class="flex items-center gap-2">
                                            <h4 class="text-sm font-black text-slate-900">
                                                {{ mat.title }}
                                            </h4>
                                            <!-- Visibility Badge -->
                                            <span
                                                :class="[
                                                    'px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider',
                                                    mat.visibility === 'published' ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' :
                                                    mat.visibility === 'draft' ? 'bg-slate-100 text-slate-700 border border-slate-200' :
                                                    'bg-blue-100 text-blue-800 border border-blue-200'
                                                ]"
                                            >
                                                {{ mat.visibility === 'published' ? 'Diterbitkan' : (mat.visibility === 'draft' ? 'Draf' : 'Terjadwal') }}
                                            </span>
                                        </div>

                                        <p v-if="mat.description" class="text-xs text-slate-600 mt-1">
                                            {{ mat.description }}
                                        </p>

                                        <!-- Meta Info -->
                                        <div class="flex items-center gap-3 mt-1.5 text-xs text-slate-500 font-medium">
                                            <span v-if="mat.file_name" class="font-mono">{{ mat.file_name }}</span>
                                            <span v-if="mat.file_size_bytes">&bull; {{ Math.round(mat.file_size_bytes / 1024) }} KB</span>
                                            <span v-if="mat.video_url" class="text-red-700 underline truncate max-w-xs">{{ mat.video_url }}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Actions -->
                                <div class="flex items-center gap-2 self-end sm:self-center">
                                    <!-- Visibility Switcher -->
                                    <select
                                        :value="mat.visibility"
                                        @change="toggleVisibility(mat, $event.target.value)"
                                        class="rounded-lg border-slate-300 py-1 px-2 text-xs font-bold text-slate-700 focus:ring-red-600 focus:border-red-600"
                                    >
                                        <option value="published">Diterbitkan</option>
                                        <option value="draft">Draf</option>
                                        <option value="scheduled">Terjadwal</option>
                                    </select>

                                    <!-- Open/Preview In-App Modal -->
                                    <button
                                        type="button"
                                        v-if="mat.file_path || mat.video_url"
                                        @click="previewDocument({
                                            title: mat.title,
                                            file_url: mat.file_path,
                                            file_name: mat.file_name,
                                            file_size_bytes: mat.file_size_bytes,
                                            file_ext: mat.file_ext,
                                            type: mat.type,
                                            video_url: mat.video_url,
                                        })"
                                        class="p-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-red-700 transition"
                                        title="Pratinjau / Baca Berkas di Browser"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>

                                    <!-- Delete Button -->
                                    <button
                                        type="button"
                                        @click="deleteMaterial(mat)"
                                        class="p-2 rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600 transition"
                                        title="Hapus Materi"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Assignments linked to this session -->
                        <div class="mt-8 pt-6 border-t border-slate-200">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">
                                    Penugasan Sesi Pertemuan Ini
                                </h3>
                                <Link
                                    :href="route('lecturer.courses.assignments', course.id)"
                                    class="text-xs font-bold text-red-700 hover:underline"
                                >
                                    Buka Halaman Tugas &rarr;
                                </Link>
                            </div>

                            <div v-if="!activeSession.assignments || activeSession.assignments.length === 0" class="text-xs text-slate-500 italic p-3 rounded-lg bg-slate-50 border border-slate-100">
                                Belum ada tugas yang dikaitkan pada sesi pertemuan ini.
                            </div>
                            <div v-else class="space-y-2">
                                <div
                                    v-for="asg in activeSession.assignments"
                                    :key="asg.id"
                                    class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between"
                                >
                                    <div>
                                        <p class="text-xs font-black text-slate-900">{{ asg.title }}</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Deadline: {{ asg.due_date }} &bull; Bobot: {{ asg.weight_percentage }}%</p>
                                    </div>
                                    <Link
                                        :href="route('lecturer.assignments.grade', asg.id)"
                                        class="px-3 py-1.5 rounded bg-white hover:bg-slate-100 border border-slate-300 text-xs font-bold text-slate-800 transition"
                                    >
                                        Koreksi Tugas
                                    </Link>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        </div>

        <!-- Modal Tambah Materi (Multi-Format) -->
        <div
            v-if="isMaterialModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
        >
            <div class="bg-white rounded-xl border border-slate-300 shadow-2xl max-w-xl w-full p-6 overflow-hidden">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                    <h3 class="text-base font-black text-slate-900">
                        Tambah Materi: Pertemuan {{ activeSession.session_number }}
                    </h3>
                    <button
                        type="button"
                        @click="isMaterialModalOpen = false"
                        class="text-slate-400 hover:text-slate-600 font-black text-lg"
                    >
                        &times;
                    </button>
                </div>

                <form @submit.prevent="submitMaterial" class="mt-4 space-y-4">
                    <!-- Title -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Judul Materi <span class="text-red-600">*</span>
                        </label>
                        <input
                            type="text"
                            v-model="materialForm.title"
                            class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600 font-semibold"
                            placeholder="contoh: Slide Presentasi Modul 1"
                            required
                        />
                    </div>

                    <!-- Type Selector -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <label
                            v-for="t in [
                                { id: 'slide', label: 'Slide PPT/PDF', icon: '📊' },
                                { id: 'document', label: 'Modul / Doc', icon: '📄' },
                                { id: 'video', label: 'Video Kuliah', icon: '🎥' },
                                { id: 'link', label: 'Tautan / Link', icon: '🔗' },
                            ]"
                            :key="t.id"
                            :class="[
                                'p-2.5 rounded-lg border text-center cursor-pointer text-xs font-bold transition flex flex-col items-center gap-1',
                                materialForm.type === t.id
                                    ? 'bg-red-50 border-red-600 text-red-700 shadow-sm'
                                    : 'border-slate-200 text-slate-700 hover:bg-slate-50'
                            ]"
                        >
                            <input
                                type="radio"
                                v-model="materialForm.type"
                                :value="t.id"
                                class="hidden"
                            />
                            <span class="text-base">{{ t.icon }}</span>
                            <span>{{ t.label }}</span>
                        </label>
                    </div>

                    <!-- File Upload Input (if slide or document) -->
                    <div v-if="['slide', 'document'].includes(materialForm.type)">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Unggah Berkas (PDF, DOCX, PPTX maks 25MB)
                        </label>
                        <input
                            type="file"
                            @change="handleFileChange"
                            accept=".pdf,.docx,.doc,.pptx,.ppt,.zip"
                            class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border file:border-slate-300 file:text-xs file:font-bold file:bg-slate-50 hover:file:bg-slate-100"
                        />
                    </div>

                    <!-- Video URL Input (if video) -->
                    <div v-if="materialForm.type === 'video'">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Tautan Video (YouTube, Vimeo, atau URL MP4)
                        </label>
                        <input
                            type="url"
                            v-model="materialForm.video_url"
                            class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600 font-mono"
                            placeholder="https://www.youtube.com/watch?v=..."
                        />
                    </div>

                    <!-- Visibility -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                Status Visibilitas
                            </label>
                            <select
                                v-model="materialForm.visibility"
                                class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600 font-semibold"
                            >
                                <option value="published">Diterbitkan (Langsung Aktif)</option>
                                <option value="draft">Draf (Hanya Dosen)</option>
                                <option value="scheduled">Terjadwal</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                Tanggal Jadwal (Opsional)
                            </label>
                            <input
                                type="date"
                                v-model="materialForm.scheduled_at"
                                class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600"
                            />
                        </div>
                    </div>

                    <!-- Description -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Keterangan / Catatan Belajar
                        </label>
                        <textarea
                            v-model="materialForm.description"
                            rows="2"
                            class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600"
                            placeholder="Catatan petunjuk mahasiswa membaca modul ini..."
                        ></textarea>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            @click="isMaterialModalOpen = false"
                            class="px-4 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2 rounded-lg bg-red-700 hover:bg-red-800 text-white text-xs font-black uppercase tracking-wider transition shadow-sm"
                            :disabled="materialForm.processing"
                        >
                            {{ materialForm.processing ? 'Menyimpan...' : 'Simpan Materi' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Rincian Pertemuan -->
        <div
            v-if="isEditSessionModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
        >
            <div class="bg-white rounded-xl border border-slate-300 shadow-2xl max-w-lg w-full p-6 overflow-hidden">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                    <h3 class="text-base font-black text-slate-900">
                        Edit Rincian Pertemuan {{ activeSession.session_number }}
                    </h3>
                    <button
                        type="button"
                        @click="isEditSessionModalOpen = false"
                        class="text-slate-400 hover:text-slate-600 font-black text-lg"
                    >
                        &times;
                    </button>
                </div>

                <form @submit.prevent="submitSessionEdit" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Judul Topik Pertemuan <span class="text-red-600">*</span>
                        </label>
                        <input
                            type="text"
                            v-model="sessionEditForm.title"
                            class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600 font-semibold"
                            required
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Tanggal Sesi Perkuliahan
                        </label>
                        <input
                            type="date"
                            v-model="sessionEditForm.scheduled_at"
                            class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Capaian Pembelajaran / Deskripsi
                        </label>
                        <textarea
                            v-model="sessionEditForm.description"
                            rows="3"
                            class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600"
                            placeholder="Membahas capaian pembelajaran matakuliah..."
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200">
                        <button
                            type="button"
                            @click="isEditSessionModalOpen = false"
                            class="px-4 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2 rounded-lg bg-slate-900 hover:bg-black text-white text-xs font-bold transition shadow-sm"
                            :disabled="sessionEditForm.processing"
                        >
                            {{ sessionEditForm.processing ? 'Menyimpan...' : 'Perbarui Sesi' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Presensi Mahasiswa Terintegrasi SIAKAD -->
        <div
            v-if="isAttendanceModalOpen && selectedSessionForAttendance"
            class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 z-50"
            @click.self="isAttendanceModalOpen = false"
        >
            <div class="bg-white rounded-2xl max-w-4xl w-full border border-slate-300 shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
                
                <!-- Modal Header -->
                <div class="p-5 border-b border-slate-200 bg-slate-50 flex items-start justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 mb-1 flex-wrap">
                            <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono text-[10px] font-black uppercase tracking-wider">
                                SIAKAD Presensi Gateway
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10px] font-bold">
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-600"></span>
                                </span>
                                Otomatis Tersinkronisasi (Real-time)
                            </span>
                        </div>
                        <h3 class="text-base font-black text-slate-900">
                            Presensi Mahasiswa: Pertemuan {{ selectedSessionForAttendance.session_number }} &bull; {{ selectedSessionForAttendance.title }}
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Status kehadiran, administrasi akademik, dan jadwal perkuliahan otomatis tersinkronisasi dari gateway SIAKAD UKRI.
                        </p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            @click="syncAttendance(selectedSessionForAttendance)"
                            :disabled="isSyncingAttendance"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-bold transition shadow-2xs disabled:opacity-50"
                            title="Segarkan data presensi terbaru dari SIAKAD"
                        >
                            <svg class="w-3.5 h-3.5" :class="{ 'animate-spin': isSyncingAttendance }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span>{{ isSyncingAttendance ? 'Menyinkronkan...' : 'Segarkan Data' }}</span>
                        </button>

                        <button
                            type="button"
                            @click="isAttendanceModalOpen = false"
                            class="text-slate-400 hover:text-slate-600 font-black text-xl leading-none p-1"
                        >
                            &times;
                        </button>
                    </div>
                </div>

                <!-- Stats Summary Ribbon -->
                <div class="px-5 py-3 bg-slate-100 border-b border-slate-200 grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
                    <div class="bg-white p-2.5 rounded-lg border border-slate-200">
                        <span class="block text-[10px] font-bold text-slate-400 uppercase">Total Mahasiswa</span>
                        <span class="text-base font-black text-slate-900">{{ attendanceStats.total }}</span>
                    </div>
                    <div class="bg-emerald-50 p-2.5 rounded-lg border border-emerald-200">
                        <span class="block text-[10px] font-bold text-emerald-700 uppercase">Hadir di Kelas</span>
                        <div class="flex items-baseline gap-1">
                            <span class="text-base font-black text-emerald-800">{{ attendanceStats.hadir }}</span>
                            <span class="text-[11px] font-bold text-emerald-600">({{ attendanceStats.percent }}%)</span>
                        </div>
                    </div>
                    <div class="bg-blue-50 p-2.5 rounded-lg border border-blue-200">
                        <span class="block text-[10px] font-bold text-blue-700 uppercase">Sakit</span>
                        <span class="text-base font-black text-blue-800">{{ attendanceStats.sakit }}</span>
                    </div>
                    <div class="bg-amber-50 p-2.5 rounded-lg border border-amber-200">
                        <span class="block text-[10px] font-bold text-amber-700 uppercase">Izin / Tugas</span>
                        <span class="text-base font-black text-amber-800">{{ attendanceStats.izin }}</span>
                    </div>
                    <div class="bg-rose-50 p-2.5 rounded-lg border border-rose-200">
                        <span class="block text-[10px] font-bold text-rose-700 uppercase">Tidak Hadir (Alpa)</span>
                        <span class="text-base font-black text-rose-800">{{ attendanceStats.alpa }}</span>
                    </div>
                </div>

                <!-- Student Roster Table -->
                <div class="flex-1 overflow-y-auto p-5">
                    <div class="border border-slate-200 rounded-xl overflow-hidden bg-white shadow-2xs">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-black uppercase text-[10px] tracking-wider">
                                <tr>
                                    <th class="py-3 px-4 w-12 text-center">#</th>
                                    <th class="py-3 px-4">Mahasiswa</th>
                                    <th class="py-3 px-4">NPM</th>
                                    <th class="py-3 px-4">Status SIAKAD</th>
                                    <th class="py-3 px-4">Indikator Kehadiran</th>
                                    <th class="py-3 px-4">Waktu Check-In / Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium">
                                <tr
                                    v-for="(std, idx) in sessionAttendanceRoster"
                                    :key="std.id"
                                    class="hover:bg-slate-50 transition"
                                >
                                    <td class="py-3 px-4 text-center font-mono text-slate-400">
                                        {{ idx + 1 }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-2.5">
                                            <div class="h-7 w-7 rounded-full bg-slate-900 text-white font-black text-[11px] flex items-center justify-center shrink-0">
                                                {{ std.name.charAt(0) }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="font-black text-slate-900 truncate">
                                                    {{ std.name }}
                                                </div>
                                                <div class="text-[11px] text-slate-400 truncate">
                                                    {{ std.email }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 font-mono font-bold text-slate-700">
                                        {{ std.npm }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            KRS Aktif &bull; Lunas
                                        </span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span
                                            :class="[
                                                'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-black uppercase tracking-wider border',
                                                std.attendance.status === 'hadir' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' :
                                                std.attendance.status === 'sakit' ? 'bg-blue-50 text-blue-800 border-blue-200' :
                                                std.attendance.status === 'izin' ? 'bg-amber-50 text-amber-800 border-amber-200' :
                                                'bg-rose-50 text-rose-800 border-rose-200'
                                            ]"
                                        >
                                            <span v-if="std.attendance.status === 'hadir'">✓ Hadir</span>
                                            <span v-else-if="std.attendance.status === 'sakit'">⚕ Sakit</span>
                                            <span v-else-if="std.attendance.status === 'izin'">✉ Izin</span>
                                            <span v-else>✗ Tidak Hadir (Alpa)</span>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-slate-600">
                                        <div v-if="std.attendance.check_in_at" class="font-mono font-bold text-slate-900 flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <span>{{ std.attendance.check_in_at }}</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">
                                            {{ std.attendance.notes || '-' }}
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
                    <div class="flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Data presensi berstatus <strong>read-only</strong> tersinkronisasi otomatis dari SIAKAD UKRI.</span>
                    </div>
                    <button
                        type="button"
                        @click="isAttendanceModalOpen = false"
                        class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-black text-white text-xs font-bold transition shadow-sm"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Tambah Pertemuan & Materi untuk Mata Kuliah Ini -->
        <AddSessionModal
            :show="isAddSessionModalOpen"
            :course="course"
            :default-session-number="sessions.length > 0 ? (Math.max(...sessions.map(s => s.session_number)) + 1) : 1"
            @close="isAddSessionModalOpen = false"
            @success="handleSessionAdded"
        />

        <!-- In-App Document Viewer Modal (No Auto Download) -->
        <DocumentViewerModal
            :is-open="isViewerModalOpen"
            :document="activeViewerDoc"
            @close="closeViewerModal"
        />

    </AuthenticatedLayout>
</template>
