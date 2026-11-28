<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DocumentViewerModal from '@/Components/DocumentViewerModal.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    course: {
        type: Object,
        required: true,
    },
    sessions: {
        type: Array,
        required: true,
    },
    stats: {
        type: Object,
        required: true,
    },
});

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

// Filter pertemuan
const selectedFilter = ref('all'); // all, with_assignments, attended

const filteredSessions = computed(() => {
    if (selectedFilter.value === 'with_assignments') {
        return props.sessions.filter((s) => s.assignments && s.assignments.length > 0);
    }
    if (selectedFilter.value === 'attended') {
        return props.sessions.filter((s) => s.attendance?.status === 'hadir');
    }
    return props.sessions;
});

// Modal pengumpulan tugas
const isSubmitModalOpen = ref(false);
const activeAssignment = ref(null);
const fileInput = ref(null);

const form = useForm({
    file: null,
});

const openSubmitModal = (assignment) => {
    activeAssignment.value = assignment;
    form.reset();
    form.clearErrors();
    isSubmitModalOpen.value = true;
};

const closeSubmitModal = () => {
    isSubmitModalOpen.value = false;
    activeAssignment.value = null;
    form.reset();
    form.clearErrors();
};

const handleFileChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        form.file = file;
    }
};

const submitTask = () => {
    if (!activeAssignment.value) return;

    form.post(route('student.assignments.submit', activeAssignment.value.id), {
        onSuccess: () => {
            closeSubmitModal();
        },
    });
};

const formatBytes = (bytes) => {
    if (!bytes || bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
};
</script>

<template>
    <Head :title="`${course.code} - ${course.name} | Ruang Belajar Mahasiswa`" />

    <AuthenticatedLayout>
        <div class="space-y-6 pb-12">
            <!-- Breadcrumbs & Quick Back Link -->
            <div class="flex items-center justify-between">
                <nav class="flex items-center gap-2 text-xs font-bold text-slate-500">
                    <Link :href="route('student.dashboard')" class="hover:text-red-700 transition">
                        Dasbor Mahasiswa
                    </Link>
                    <span>/</span>
                    <span class="text-slate-900">{{ course.code }}</span>
                </nav>

                <Link
                    :href="route('student.dashboard')"
                    class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 hover:text-red-700 transition"
                >
                    <span>&larr;</span>
                    <span>Kembali ke Dasbor</span>
                </Link>
            </div>

            <!-- Course Header Card (Solid Surface) -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-6">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 rounded-lg bg-slate-900 text-white font-mono text-xs font-black tracking-wider shadow-sm">
                                {{ course.code }}
                            </span>
                            <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                Kelas {{ course.class_code }}
                            </span>
                            <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                                {{ course.credits }} SKS
                            </span>
                            <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                Terdaftar di SIAKAD
                            </span>
                        </div>

                        <div>
                            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                                {{ course.name }}
                            </h1>
                            <p class="text-xs text-slate-500 mt-1">
                                Semester {{ course.semester }} &bull; Tahun Akademik {{ course.academic_year }}
                            </p>
                        </div>

                        <!-- Schedule & Lecturer Details -->
                        <div class="flex flex-wrap items-center gap-4 sm:gap-6 pt-2 text-xs text-slate-600">
                            <div class="flex items-center gap-2">
                                <span class="text-slate-400">📅</span>
                                <span class="font-bold text-slate-800">{{ course.schedule_day }}, {{ course.schedule_time }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-slate-400">📍</span>
                                <span>Ruang: {{ course.room }}</span>
                            </div>
                            <div v-if="course.lecturer" class="flex items-center gap-2">
                                <span class="text-slate-400">👤</span>
                                <span>Dosen: <strong class="text-slate-800">{{ course.lecturer.name }}</strong> (NIP: {{ course.lecturer.nip }})</span>
                            </div>
                        </div>
                    </div>

                    <!-- Metrics Badges -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 shrink-0">
                        <!-- Presensi Card -->
                        <div class="p-3.5 rounded-xl border border-emerald-200 bg-emerald-50/50 flex flex-col justify-between">
                            <span class="text-[10px] font-black uppercase tracking-wider text-emerald-800">Presensi SIAKAD</span>
                            <div class="mt-2">
                                <div class="text-2xl font-black text-emerald-900">{{ stats.attendance_rate }}%</div>
                                <span class="text-[11px] font-bold text-emerald-700">
                                    {{ stats.total_attended }} dari {{ stats.total_recorded_sessions }} sesi tercatat
                                </span>
                            </div>
                        </div>

                        <!-- Tugas Card -->
                        <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/50 flex flex-col justify-between">
                            <span class="text-[10px] font-black uppercase tracking-wider text-slate-500">Tugas Terkumpul</span>
                            <div class="mt-2">
                                <div class="text-2xl font-black text-slate-900">
                                    {{ stats.submitted_assignments }}/{{ stats.total_assignments }}
                                </div>
                                <span class="text-[11px] font-bold text-slate-500">
                                    {{ stats.total_assignments - stats.submitted_assignments }} tugas menunggu
                                </span>
                            </div>
                        </div>

                        <!-- Nilai Rata-rata Card -->
                        <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/50 flex flex-col justify-between col-span-2 sm:col-span-1">
                            <span class="text-[10px] font-black uppercase tracking-wider text-slate-500">Rata-rata Nilai</span>
                            <div class="mt-2">
                                <div class="text-2xl font-black" :class="stats.average_score ? 'text-red-700' : 'text-slate-400'">
                                    {{ stats.average_score ? stats.average_score : '-' }}
                                </div>
                                <span class="text-[11px] font-bold text-slate-500">
                                    {{ stats.graded_assignments }} tugas telah dinilai
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter Tabs & Sessions List Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
                        <span>📚</span>
                        <span>Silabus &amp; Ruang Belajar 16 Pertemuan</span>
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Akses materi kuliah, unduh modul bacaan, dan kumpulkan tugas setiap pertemuan
                    </p>
                </div>

                <!-- Filter Controls -->
                <div class="flex items-center gap-1.5 p-1 bg-slate-100 rounded-xl border border-slate-200 self-start sm:self-auto overflow-x-auto max-w-full">
                    <button
                        type="button"
                        @click="selectedFilter = 'all'"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-xs font-bold transition',
                            selectedFilter === 'all'
                                ? 'bg-white text-slate-900 shadow-sm'
                                : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        Semua Sesi ({{ sessions.length }})
                    </button>
                    <button
                        type="button"
                        @click="selectedFilter = 'with_assignments'"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-xs font-bold transition',
                            selectedFilter === 'with_assignments'
                                ? 'bg-white text-slate-900 shadow-sm'
                                : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        Ada Tugas
                    </button>
                    <button
                        type="button"
                        @click="selectedFilter = 'attended'"
                        :class="[
                            'px-3 py-1.5 rounded-lg text-xs font-bold transition',
                            selectedFilter === 'attended'
                                ? 'bg-white text-slate-900 shadow-sm'
                                : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        Tercatat Hadir
                    </button>
                </div>
            </div>

            <!-- Sessions Timeline Accordion / List -->
            <div class="space-y-4">
                <div
                    v-for="session in filteredSessions"
                    :key="session.id"
                    class="bg-white rounded-2xl border transition-all overflow-hidden"
                    :class="[
                        session.is_uts || session.is_uas
                            ? 'border-red-300 ring-1 ring-red-100 shadow-sm'
                            : 'border-slate-200 hover:border-slate-300 shadow-sm'
                    ]"
                >
                    <!-- Session Card Header -->
                    <div class="p-5 sm:p-6 bg-slate-50/70 border-b border-slate-100">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                            <div class="space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="px-2.5 py-0.5 rounded text-[10px] font-black uppercase tracking-wider"
                                        :class="[
                                            session.is_uts || session.is_uas
                                                ? 'bg-red-700 text-white'
                                                : 'bg-slate-900 text-white'
                                        ]"
                                    >
                                        {{ session.is_uts ? 'Evaluasi UTS' : (session.is_uas ? 'Evaluasi UAS' : `Pertemuan ${session.session_number}`) }}
                                    </span>

                                    <span v-if="session.scheduled_at" class="text-xs text-slate-500 font-bold">
                                        📅 {{ session.scheduled_at }}
                                    </span>

                                    <!-- Indikator Presensi SIAKAD (Sesuai Permintaan User) -->
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-black"
                                        :class="{
                                            'bg-emerald-100 text-emerald-800 border border-emerald-300': session.attendance?.status === 'hadir',
                                            'bg-amber-100 text-amber-800 border border-amber-300': session.attendance?.status === 'sakit',
                                            'bg-blue-100 text-blue-800 border border-blue-300': session.attendance?.status === 'izin',
                                            'bg-red-100 text-red-800 border border-red-300': session.attendance?.status === 'alpa',
                                            'bg-slate-100 text-slate-600 border border-slate-200': session.attendance?.status === 'belum_mulai',
                                        }"
                                    >
                                        <span v-if="session.attendance?.status === 'hadir'">✓</span>
                                        <span v-else-if="session.attendance?.status === 'sakit'">🤒</span>
                                        <span v-else-if="session.attendance?.status === 'izin'">ℹ️</span>
                                        <span v-else-if="session.attendance?.status === 'alpa'">✕</span>
                                        <span v-else>⏳</span>
                                        <span>{{ session.attendance?.status_label }}</span>
                                        <span v-if="session.attendance?.check_in_at" class="text-[10px] opacity-75">
                                            ({{ session.attendance.check_in_at }})
                                        </span>
                                    </span>
                                </div>

                                <h3 class="text-base sm:text-lg font-black text-slate-900">
                                    {{ session.title }}
                                </h3>

                                <p v-if="session.description" class="text-xs text-slate-600 leading-relaxed max-w-3xl">
                                    {{ session.description }}
                                </p>
                            </div>

                            <!-- Session Quick Badges -->
                            <div class="flex items-center gap-2 self-start shrink-0">
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 text-xs font-bold shadow-xs">
                                    📖 {{ session.materials?.length || 0 }} Materi
                                </span>
                                <span
                                    class="px-2.5 py-1 rounded-lg text-xs font-bold shadow-xs"
                                    :class="session.assignments?.length > 0 ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-white border border-slate-200 text-slate-600'"
                                >
                                    📝 {{ session.assignments?.length || 0 }} Tugas
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Session Body: Materials & Assignments -->
                    <div class="p-5 sm:p-6 space-y-6">
                        <!-- 1. Materi Perkuliahan Section -->
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <h4 class="text-xs font-black uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                                    <span>📂</span>
                                    <span>Materi &amp; Bahan Ajar Perkuliahan</span>
                                </h4>
                                <span class="text-[11px] text-slate-400 font-medium">
                                    Diverifikasi Dosen Pengampu
                                </span>
                            </div>

                            <!-- List of Materials -->
                            <div v-if="session.materials && session.materials.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div
                                    v-for="material in session.materials"
                                    :key="material.id"
                                    class="p-4 rounded-xl border border-slate-200 bg-slate-50/40 hover:bg-slate-50 transition flex items-start justify-between gap-3 group"
                                >
                                    <div class="flex items-start gap-3 min-w-0">
                                        <div class="h-9 w-9 rounded-xl bg-white border border-slate-200 flex items-center justify-center shrink-0 font-bold text-slate-700 shadow-xs">
                                            <span v-if="material.type === 'pdf'">📄</span>
                                            <span v-else-if="material.type === 'video'">🎥</span>
                                            <span v-else-if="material.type === 'slide'">📊</span>
                                            <span v-else>🔗</span>
                                        </div>
                                        <div class="min-w-0">
                                            <h5 class="text-xs font-bold text-slate-900 truncate group-hover:text-red-700 transition">
                                                {{ material.title }}
                                            </h5>
                                            <p v-if="material.description" class="text-[11px] text-slate-500 line-clamp-1 mt-0.5">
                                                {{ material.description }}
                                            </p>
                                            <div class="flex items-center gap-2 mt-1.5 text-[10px] font-bold text-slate-400">
                                                <span class="uppercase font-mono">{{ material.file_ext || material.type }}</span>
                                                <span v-if="material.file_size_bytes">&bull; {{ formatBytes(material.file_size_bytes) }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Action Button: In-App Preview / Open / Download -->
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <!-- Tombol Baca / Pratinjau Langsung (In-App) -->
                                        <button
                                            type="button"
                                            @click="previewDocument({
                                                title: material.title,
                                                file_url: material.file_url || material.file_path,
                                                file_name: material.file_name,
                                                file_size_bytes: material.file_size_bytes,
                                                file_ext: material.file_ext,
                                                type: material.type,
                                                video_url: material.video_url,
                                            })"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-red-700 text-white font-bold text-[11px] transition shadow-xs"
                                            :title="material.type === 'video' ? 'Tonton Video' : 'Baca / Pratinjau Materi di Browser'"
                                        >
                                            <span v-if="material.type === 'video'">Tonton Video</span>
                                            <span v-else>Baca / Pratinjau</span>
                                            <span>&rarr;</span>
                                        </button>

                                        <!-- Opsi Unduh Manual (Bagi yang memang ingin mendownload) -->
                                        <a
                                            v-if="material.file_url || material.file_path"
                                            :href="material.file_url || material.file_path"
                                            :download="material.file_name || true"
                                            class="p-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-500 hover:text-slate-900 transition"
                                            title="Unduh Berkas Asli ke Komputer"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                            </svg>
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div v-else class="p-4 rounded-xl border border-dashed border-slate-200 text-center text-slate-400 text-xs">
                                <span>Belum ada modul atau berkas materi yang dirilis untuk pertemuan ini.</span>
                            </div>
                        </div>

                        <!-- 2. Penugasan & Praktikum Section -->
                        <div v-if="session.assignments && session.assignments.length > 0" class="pt-4 border-t border-slate-100">
                            <div class="flex items-center justify-between mb-3">
                                <h4 class="text-xs font-black uppercase tracking-wider text-slate-900 flex items-center gap-1.5">
                                    <span class="text-red-600">📝</span>
                                    <span>Tugas &amp; Penilaian Pertemuan Ini</span>
                                </h4>
                            </div>

                            <div class="space-y-3">
                                <div
                                    v-for="assignment in session.assignments"
                                    :key="assignment.id"
                                    class="p-5 rounded-xl border border-slate-200 bg-white shadow-xs space-y-4"
                                >
                                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2">
                                                <h5 class="text-sm font-black text-slate-900">
                                                    {{ assignment.title }}
                                                </h5>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-black bg-slate-100 text-slate-700 border border-slate-200">
                                                    Bobot: {{ assignment.weight_percentage }}%
                                                </span>
                                            </div>
                                            <p class="text-xs text-slate-600 leading-relaxed">
                                                {{ assignment.description }}
                                            </p>
                                        </div>

                                        <!-- Submission Status Badge -->
                                        <div class="shrink-0">
                                            <span
                                                v-if="assignment.submission"
                                                class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-black"
                                                :class="assignment.submission.status === 'late' ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-emerald-100 text-emerald-800 border border-emerald-300'"
                                            >
                                                ✓ {{ assignment.submission.status_label }}
                                            </span>
                                            <span
                                                v-else-if="assignment.is_passed_deadline"
                                                class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-black bg-red-100 text-red-800 border border-red-300"
                                            >
                                                ✕ Melewati Batas Waktu
                                            </span>
                                            <span
                                                v-else
                                                class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-black bg-slate-100 text-slate-700 border border-slate-200"
                                            >
                                                ⏳ Belum Dikumpulkan
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Deadlines & Details bar -->
                                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-100 flex flex-wrap items-center justify-between gap-3 text-xs">
                                        <div class="flex flex-wrap items-center gap-4 text-slate-600">
                                            <div>
                                                <span class="text-slate-400">Tenggat Waktu: </span>
                                                <strong class="text-slate-900">{{ assignment.due_date }}</strong>
                                                <span class="text-slate-500 text-[11px] ml-1">({{ assignment.due_date_human }})</span>
                                            </div>
                                            <div>
                                                <span class="text-slate-400">Format: </span>
                                                <strong class="font-mono text-slate-700">{{ assignment.allowed_file_types }}</strong>
                                            </div>
                                            <div>
                                                <span class="text-slate-400">Maksimal: </span>
                                                <strong class="text-slate-700">{{ assignment.max_file_size_mb }} MB</strong>
                                            </div>
                                        </div>

                                        <!-- Submit / Re-submit Button -->
                                        <div>
                                            <button
                                                type="button"
                                                @click="openSubmitModal(assignment)"
                                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold transition shadow-xs"
                                                :class="[
                                                    assignment.submission
                                                        ? 'bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200'
                                                        : 'bg-red-700 hover:bg-red-800 text-white'
                                                ]"
                                            >
                                                <span>{{ assignment.submission ? 'Unggah Ulang / Perbarui' : 'Kumpulkan Tugas Sekarang' }}</span>
                                                <span>&rarr;</span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- If already submitted: Details & Grade / Feedback -->
                                    <div
                                        v-if="assignment.submission"
                                        class="p-4 rounded-xl border"
                                        :class="assignment.submission.score !== null ? 'bg-emerald-50/40 border-emerald-200' : 'bg-slate-50/70 border-slate-200'"
                                    >
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                            <div class="space-y-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-xs font-bold text-slate-700">Berkas yang Dikumpulkan:</span>
                                                    <span class="font-mono text-xs font-bold text-slate-900">
                                                        {{ assignment.submission.file_name }}
                                                    </span>
                                                    <span class="text-[10px] text-slate-400">
                                                        ({{ formatBytes(assignment.submission.file_size_bytes) }})
                                                    </span>
                                                    <button
                                                        type="button"
                                                        @click="previewDocument({
                                                            title: `Tugas Saya: ${assignment.title}`,
                                                            file_url: assignment.submission.file_url || assignment.submission.file_path,
                                                            file_name: assignment.submission.file_name,
                                                            file_size_bytes: assignment.submission.file_size_bytes,
                                                            file_ext: assignment.submission.file_ext,
                                                            type: assignment.submission.file_ext,
                                                        })"
                                                        class="inline-flex items-center gap-1 text-[11px] font-bold text-red-700 hover:text-red-800 hover:underline ml-1"
                                                    >
                                                        <span>Lihat Berkas</span>
                                                        <span>&nearr;</span>
                                                    </button>
                                                </div>
                                                <p class="text-[11px] text-slate-500">
                                                    Dikirim pada: {{ assignment.submission.submitted_at }}
                                                </p>
                                            </div>

                                            <!-- Score display -->
                                            <div class="flex items-center gap-3 self-start sm:self-auto shrink-0">
                                                <div v-if="assignment.submission.score !== null" class="text-right">
                                                    <span class="text-[10px] font-black uppercase tracking-wider text-emerald-800 block">Nilai Dosen</span>
                                                    <span class="text-xl font-black text-emerald-900">
                                                        {{ assignment.submission.score }}/100
                                                    </span>
                                                </div>
                                                <span v-else class="px-3 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">
                                                    Menunggu Koreksi Dosen
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Feedback from Lecturer -->
                                        <div v-if="assignment.submission.feedback" class="mt-3 pt-3 border-t border-emerald-200/60 text-xs">
                                            <span class="font-black text-emerald-900 block mb-1">Catatan Koreksi Dosen:</span>
                                            <p class="text-slate-700 italic bg-white/80 p-2.5 rounded-lg border border-emerald-100">
                                                "{{ assignment.submission.feedback }}"
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Submit Assignment Modal Dialog -->
        <div
            v-if="isSubmitModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm animate-fade-in"
        >
            <div class="w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden max-h-[90vh] overflow-y-auto flex flex-col">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between shrink-0">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-wider text-red-600">Pengumpulan Tugas</span>
                        <h3 class="text-base font-black text-slate-900">
                            {{ activeAssignment?.title }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        @click="closeSubmitModal"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitTask" class="p-6 space-y-4 flex-1">
                    <!-- Deadline reminder -->
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Batas Waktu:</span>
                            <span class="font-bold text-slate-900">{{ activeAssignment?.due_date }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Format Diizinkan:</span>
                            <span class="font-mono font-bold text-slate-700">{{ activeAssignment?.allowed_file_types }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Ukuran Maksimal:</span>
                            <span class="font-bold text-slate-700">{{ activeAssignment?.max_file_size_mb }} MB</span>
                        </div>
                    </div>

                    <!-- File Upload Input -->
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-2">
                            Pilih Berkas Tugas
                        </label>
                        <div
                            class="border-2 border-dashed border-slate-300 hover:border-red-500 rounded-2xl p-6 text-center cursor-pointer transition bg-slate-50/50 hover:bg-red-50/10"
                            @click="$refs.fileInput.click()"
                        >
                            <input
                                ref="fileInput"
                                type="file"
                                class="hidden"
                                @change="handleFileChange"
                            />
                            <div class="space-y-2">
                                <span class="text-3xl block">📎</span>
                                <div v-if="!form.file" class="space-y-1">
                                    <p class="text-xs font-bold text-slate-700">
                                        Klik untuk memilih file dokumen tugas
                                    </p>
                                    <p class="text-[11px] text-slate-400">
                                        Pastikan ekstensi sesuai dengan yang diizinkan ({{ activeAssignment?.allowed_file_types }})
                                    </p>
                                </div>
                                <div v-else class="space-y-1">
                                    <p class="text-xs font-black text-red-700">
                                        {{ form.file.name }}
                                    </p>
                                    <p class="text-[11px] text-slate-500">
                                        Ukuran: {{ formatBytes(form.file.size) }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <p v-if="form.errors.file" class="text-xs font-bold text-red-600 mt-2">
                            {{ form.errors.file }}
                        </p>
                    </div>

                    <!-- Modal Actions -->
                    <div class="pt-4 border-t border-slate-100 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2">
                        <button
                            type="button"
                            @click="closeSubmitModal"
                            class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition text-center"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="!form.file || form.processing"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold bg-red-700 hover:bg-red-800 disabled:opacity-50 text-white transition shadow-sm text-center"
                        >
                            <span v-if="form.processing">Mengirim Berkas...</span>
                            <span v-else>Kirim Tugas Sekarang</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- In-App Document & PDF Viewer Modal (Zero Forced Auto-Download) -->
        <DocumentViewerModal
            :is-open="isViewerModalOpen"
            :document="activeViewerDoc"
            @close="closeViewerModal"
        />
    </AuthenticatedLayout>
</template>
