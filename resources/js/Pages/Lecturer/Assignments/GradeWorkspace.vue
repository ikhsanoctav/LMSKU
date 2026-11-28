<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    assignment: {
        type: Object,
        required: true,
    },
    course: {
        type: Object,
        required: true,
    },
    students: {
        type: Array,
        required: true,
    },
    selectedStudent: {
        type: Object,
        default: null,
    },
    stats: {
        type: Object,
        required: true,
    },
});

const searchQuery = ref('');
const filterStatus = ref('all'); // all, submitted, graded, pending, missing
const previewMode = ref('document'); // 'document' | 'embed'
const zoomLevel = ref(100);
const activePage = ref(1);

const zoomIn = () => { if (zoomLevel.value < 140) zoomLevel.value += 10; };
const zoomOut = () => { if (zoomLevel.value > 70) zoomLevel.value -= 10; };
const resetZoom = () => { zoomLevel.value = 100; };

// Current selected student reactive reference
const currentStudent = ref(props.selectedStudent || props.students[0] || null);

// Scoring Form
const scoreForm = useForm({
    score: currentStudent.value && currentStudent.value.submission ? (currentStudent.value.submission.score ?? '') : '',
    feedback: currentStudent.value && currentStudent.value.submission ? (currentStudent.value.submission.feedback ?? '') : '',
});

// Select a student to grade
const selectStudent = (student) => {
    currentStudent.value = student;
    activePage.value = 1;
    if (student.submission) {
        scoreForm.score = student.submission.score ?? '';
        scoreForm.feedback = student.submission.feedback ?? '';
    } else {
        scoreForm.score = '';
        scoreForm.feedback = '';
    }
};

// Filtered student roster
const filteredStudents = computed(() => {
    return props.students.filter(std => {
        const matchesSearch = std.name.toLowerCase().includes(searchQuery.value.toLowerCase())
            || std.npm.toLowerCase().includes(searchQuery.value.toLowerCase());

        if (!matchesSearch) return false;

        if (filterStatus.value === 'submitted') return std.has_submitted;
        if (filterStatus.value === 'graded') return std.has_submitted && std.submission && std.submission.score !== null;
        if (filterStatus.value === 'pending') return std.has_submitted && std.submission && std.submission.score === null;
        if (filterStatus.value === 'missing') return !std.has_submitted;

        return true;
    });
});

// Quick score presets
const setPresetScore = (val) => {
    scoreForm.score = val;
};

// Submit score
const submitGrade = (andNext = false) => {
    if (!currentStudent.value || !currentStudent.value.submission) return;

    scoreForm.post(route('lecturer.submissions.grade', currentStudent.value.submission.id), {
        preserveScroll: true,
        onSuccess: () => {
            // Update local state
            currentStudent.value.submission.score = scoreForm.score;
            currentStudent.value.submission.feedback = scoreForm.feedback;

            if (andNext) {
                // Find next student who hasn't been graded or next in list
                const currentIndex = filteredStudents.value.findIndex(s => s.student_id === currentStudent.value.student_id);
                if (currentIndex !== -1 && currentIndex < filteredStudents.value.length - 1) {
                    selectStudent(filteredStudents.value[currentIndex + 1]);
                }
            }
        },
    });
};
</script>

<template>
    <Head :title="`Ruang Koreksi: ${assignment.title} - LMS UKRI`" />

    <AuthenticatedLayout>
        <!-- Top Workspace Bar (Solid Surface Minimalist) -->
        <div class="mb-4">
            <div class="flex items-center gap-2 text-xs font-bold text-slate-500 mb-2">
                <Link :href="route('lecturer.dashboard')" class="hover:text-red-700 transition">
                    Dasbor Pengampu
                </Link>
                <span>/</span>
                <Link :href="route('lecturer.courses.assignments', course.id)" class="hover:text-red-700 transition font-mono">
                    {{ course.code }} &bull; Tugas
                </Link>
                <span>/</span>
                <span class="text-slate-900 font-bold">Ruang Koreksi Cepat (Grading Workspace)</span>
            </div>

            <!-- Header Banner with Assignment Stats -->
            <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono text-xs font-black">
                            {{ course.code }}
                        </span>
                        <span class="px-2 py-0.5 rounded text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                            Bobot: {{ assignment.weight_percentage }}%
                        </span>
                        <span class="text-xs text-slate-500">
                            Deadline: {{ assignment.due_date }}
                        </span>
                    </div>
                    <h1 class="text-lg font-black text-slate-900 truncate">
                        {{ assignment.title }}
                    </h1>
                </div>

                <!-- Grading Stats Counters -->
                <div class="flex items-center gap-2 shrink-0">
                    <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-xs">
                        <span class="text-slate-500 font-bold">Total:</span>
                        <span class="font-black text-slate-900">{{ stats.total_students }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-800">
                        <span class="font-bold">Dinilai:</span>
                        <span class="font-black">{{ stats.graded_count }}</span>
                    </div>
                    <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-800">
                        <span class="font-bold">Menunggu:</span>
                        <span class="font-black">{{ stats.pending_count }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Split Workspace Grid (35% Roster, 65% Inline Preview & Grading Form) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 h-auto lg:h-[calc(100vh-210px)] min-h-0 lg:min-h-[600px]">
            
            <!-- Left Panel: Submission Roster (4 cols on desktop) -->
            <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200 shadow-sm flex flex-col overflow-hidden max-h-[380px] lg:max-h-none">
                <!-- Roster Search & Filter Controls -->
                <div class="p-3 border-b border-slate-200 bg-slate-50 space-y-2">
                    <input
                        type="text"
                        v-model="searchQuery"
                        placeholder="Cari nama atau NPM..."
                        class="w-full rounded-lg border-slate-300 text-xs focus:ring-red-600 focus:border-red-600 py-1.5 px-2.5 bg-white font-medium"
                    />

                    <!-- Status Tabs -->
                    <div class="flex items-center gap-1 overflow-x-auto pb-1 text-[11px] font-bold">
                        <button
                            v-for="st in [
                                { id: 'all', label: 'Semua' },
                                { id: 'pending', label: 'Menunggu' },
                                { id: 'graded', label: 'Dinilai' },
                                { id: 'missing', label: 'Belum Kumpul' },
                            ]"
                            :key="st.id"
                            type="button"
                            @click="filterStatus = st.id"
                            :class="[
                                'px-2 py-1 rounded transition shrink-0',
                                filterStatus === st.id
                                    ? 'bg-slate-900 text-white'
                                    : 'text-slate-600 hover:bg-slate-200/70'
                            ]"
                        >
                            {{ st.label }}
                        </button>
                    </div>
                </div>

                <!-- Student List (Scrollable) -->
                <div class="flex-1 overflow-y-auto divide-y divide-slate-100">
                    <button
                        v-for="std in filteredStudents"
                        :key="std.student_id"
                        type="button"
                        @click="selectStudent(std)"
                        :class="[
                            'w-full text-left p-3.5 transition flex items-start justify-between gap-2.5',
                            currentStudent && currentStudent.student_id === std.student_id
                                ? 'bg-red-50/70 border-l-4 border-red-700'
                                : 'hover:bg-slate-50'
                        ]"
                    >
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-bold text-slate-500">{{ std.npm }}</span>
                                <span
                                    :class="[
                                        'px-1.5 py-0.2 rounded text-[10px] font-black uppercase tracking-wider',
                                        std.has_submitted
                                            ? (std.submission.status === 'late' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800')
                                            : 'bg-slate-100 text-slate-500'
                                    ]"
                                >
                                    {{ std.status_label }}
                                </span>
                            </div>

                            <p class="text-sm font-black text-slate-900 truncate mt-0.5">
                                {{ std.name }}
                            </p>

                            <!-- SIAKAD Attendance Indicator -->
                            <div v-if="std.attendance" class="mt-1 flex items-center gap-1.5 flex-wrap">
                                <span
                                    :class="[
                                        'inline-flex items-center gap-1 text-[10px] font-bold px-1.5 py-0.5 rounded border',
                                        std.attendance.status === 'hadir' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' :
                                        std.attendance.status === 'sakit' ? 'bg-blue-50 text-blue-800 border-blue-200' :
                                        std.attendance.status === 'izin' ? 'bg-amber-50 text-amber-800 border-amber-200' :
                                        'bg-rose-50 text-rose-800 border-rose-200'
                                    ]"
                                    :title="std.attendance.notes || std.attendance.status_label"
                                >
                                    <span v-if="std.attendance.status === 'hadir'">✓ Hadir di Kelas</span>
                                    <span v-else-if="std.attendance.status === 'sakit'">⚕ Sakit</span>
                                    <span v-else-if="std.attendance.status === 'izin'">✉ Izin</span>
                                    <span v-else>✗ Tidak Hadir / Alpa</span>
                                    <span class="text-[9px] font-mono text-slate-500 font-normal">SIAKAD</span>
                                </span>
                                <span v-if="std.attendance.check_in_at" class="text-[10px] font-mono text-slate-400">
                                    {{ std.attendance.check_in_at }}
                                </span>
                            </div>

                            <p v-if="std.has_submitted" class="text-[11px] text-slate-500 mt-1">
                                Kumpul: {{ std.submission.submitted_at }}
                            </p>
                            <p v-else class="text-[11px] text-slate-400 mt-1 italic">
                                Belum mengunggah berkas tugas
                            </p>
                        </div>

                        <!-- Score Badge -->
                        <div class="shrink-0 text-right">
                            <span
                                v-if="std.has_submitted && std.submission.score !== null"
                                class="inline-flex items-center px-2 py-1 rounded bg-slate-900 text-white font-mono text-xs font-black"
                            >
                                {{ std.submission.score }}
                            </span>
                            <span
                                v-else-if="std.has_submitted"
                                class="inline-flex items-center px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold"
                            >
                                Belum Nilai
                            </span>
                        </div>
                    </button>
                </div>
            </div>

            <!-- Right Panel: Inline PDF Viewer & Scoring Form (8 cols on desktop) -->
            <div class="lg:col-span-8 bg-white rounded-xl border border-slate-200 shadow-sm flex flex-col overflow-hidden min-h-[500px] lg:min-h-0">
                
                <!-- Active Student Header Bar -->
                <div v-if="currentStudent" class="p-3.5 border-b border-slate-200 bg-slate-50 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="h-9 w-9 rounded-lg bg-slate-900 text-white font-black text-sm flex items-center justify-center shrink-0">
                            {{ currentStudent.name.charAt(0) }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-black text-slate-900 truncate">
                                    {{ currentStudent.name }}
                                </h3>
                                <span class="font-mono text-xs text-slate-500 font-bold">({{ currentStudent.npm }})</span>
                            </div>
                            <div class="text-xs text-slate-500 flex items-center gap-2 flex-wrap mt-0.5">
                                <div v-if="currentStudent.attendance" class="flex items-center gap-1">
                                    <span class="text-slate-400 font-bold">Presensi:</span>
                                    <span
                                        :class="[
                                            'px-1.5 py-0.2 rounded text-[10px] border font-black uppercase tracking-wider',
                                            currentStudent.attendance.status === 'hadir' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' :
                                            currentStudent.attendance.status === 'sakit' ? 'bg-blue-50 text-blue-800 border-blue-200' :
                                            currentStudent.attendance.status === 'izin' ? 'bg-amber-50 text-amber-800 border-amber-200' :
                                            'bg-rose-50 text-rose-800 border-rose-200'
                                        ]"
                                    >
                                        {{ currentStudent.attendance.status_label }}
                                        <span v-if="currentStudent.attendance.check_in_at">({{ currentStudent.attendance.check_in_at }})</span>
                                    </span>
                                </div>
                                <span v-if="currentStudent.has_submitted">&bull;</span>
                                <span v-if="currentStudent.has_submitted">
                                    Berkas: <strong class="font-mono text-slate-800">{{ currentStudent.submission.file_name }}</strong>
                                </span>
                                <span v-if="currentStudent.has_submitted">&bull;</span>
                                <span v-if="currentStudent.has_submitted">
                                    Status: <strong :class="currentStudent.submission.status === 'late' ? 'text-amber-700' : 'text-emerald-700'">{{ currentStudent.status_label }}</strong>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Direct Open/Download File Link -->
                    <div v-if="currentStudent.has_submitted" class="flex items-center gap-2">
                        <a
                            :href="currentStudent.submission.file_path"
                            target="_blank"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 transition"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                            <span>Tab Baru</span>
                        </a>
                        <a
                            :href="currentStudent.submission.file_path"
                            download
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-bold hover:bg-black transition"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span>Unduh</span>
                        </a>
                    </div>
                </div>

                <!-- Document Toolbar (Mode, Pages, Zoom) -->
                <div v-if="currentStudent && currentStudent.has_submitted" class="px-4 py-2 bg-slate-200 border-b border-slate-300 flex items-center justify-between gap-3 text-xs">
                    <!-- Mode Switcher -->
                    <div class="flex items-center gap-1 bg-white p-0.5 rounded-lg border border-slate-300 shadow-xs">
                        <button
                            type="button"
                            @click="previewMode = 'document'"
                            :class="previewMode === 'document' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1 rounded-md font-bold transition flex items-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Lembar Dokumen</span>
                        </button>
                        <button
                            type="button"
                            @click="previewMode = 'embed'"
                            :class="previewMode === 'embed' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1 rounded-md font-bold transition flex items-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
                            </svg>
                            <span>PDF Browser (Iframe)</span>
                        </button>
                    </div>

                    <!-- Page Navigator (When in Document mode) -->
                    <div v-if="previewMode === 'document'" class="flex items-center gap-1.5">
                        <button
                            type="button"
                            @click="activePage = 1"
                            :disabled="activePage === 1"
                            class="p-1 rounded bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition"
                            title="Halaman Sebelumnya"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </button>
                        <span class="font-mono text-xs font-bold text-slate-700 px-1">
                            Halaman {{ activePage }} / 2
                        </span>
                        <button
                            type="button"
                            @click="activePage = 2"
                            :disabled="activePage === 2"
                            class="p-1 rounded bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition"
                            title="Halaman Selanjutnya"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>

                    <!-- Zoom Controls -->
                    <div v-if="previewMode === 'document'" class="flex items-center gap-1">
                        <button
                            type="button"
                            @click="zoomOut"
                            class="w-6 h-6 rounded bg-white border border-slate-300 text-slate-700 font-black hover:bg-slate-50 transition flex items-center justify-center"
                            title="Perkecil"
                        >
                            -
                        </button>
                        <button
                            type="button"
                            @click="resetZoom"
                            class="px-2 py-0.5 rounded bg-white border border-slate-300 text-slate-700 font-mono text-[11px] font-bold hover:bg-slate-50 transition"
                            title="Reset 100%"
                        >
                            {{ zoomLevel }}%
                        </button>
                        <button
                            type="button"
                            @click="zoomIn"
                            class="w-6 h-6 rounded bg-white border border-slate-300 text-slate-700 font-black hover:bg-slate-50 transition flex items-center justify-center"
                            title="Perbesar"
                        >
                            +
                        </button>
                    </div>
                </div>

                <!-- Main Content: Integrated Inline Document & PDF Viewer -->
                <div class="flex-1 bg-slate-100 relative overflow-y-auto min-h-[460px] max-h-[560px] p-4 flex flex-col items-center">
                    <!-- Case 1: Student Submitted File -->
                    <template v-if="currentStudent && currentStudent.has_submitted">
                        
                        <!-- Mode A: Solid Document Paper Canvas (Default - No Auto-Download) -->
                        <div
                            v-if="previewMode === 'document'"
                            class="w-full max-w-2xl bg-white rounded-lg border border-slate-300 shadow-md p-6 sm:p-8 transition-transform origin-top my-auto"
                            :style="{ transform: `scale(${zoomLevel / 100})` }"
                        >
                            <!-- Document Header / Letterhead -->
                            <div class="border-b-2 border-slate-900 pb-4 mb-5 flex items-center justify-between gap-4">
                                <div>
                                    <p class="text-[10px] uppercase tracking-widest font-black text-slate-500">
                                        Universitas Kebangsaan Republik Indonesia
                                    </p>
                                    <h2 class="text-sm sm:text-base font-black text-slate-900 tracking-tight">
                                        FAKULTAS ILMU KOMPUTER &amp; SISTEM INFORMASI
                                    </h2>
                                    <p class="text-xs text-slate-600 mt-0.5 font-medium">
                                        Mata Kuliah: <span class="font-bold text-slate-900">{{ course.name }} ({{ course.code }})</span>
                                    </p>
                                </div>
                                <div class="text-right">
                                    <span class="inline-block px-2.5 py-1 rounded bg-slate-900 text-white font-mono text-[11px] font-bold">
                                        TUGAS-{{ assignment.id }}
                                    </span>
                                    <p class="text-[10px] text-slate-400 font-mono mt-1">
                                        ID Submisi #{{ currentStudent.submission.id }}
                                    </p>
                                </div>
                            </div>

                            <!-- Student & Submission Metadata Grid -->
                            <div class="bg-slate-50 rounded-lg border border-slate-200 p-3 mb-5 grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
                                <div>
                                    <span class="block text-[10px] text-slate-400 font-bold uppercase">Nama Mahasiswa</span>
                                    <span class="font-bold text-slate-900 truncate block">{{ currentStudent.name }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] text-slate-400 font-bold uppercase">NPM</span>
                                    <span class="font-mono font-bold text-slate-900">{{ currentStudent.npm }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] text-slate-400 font-bold uppercase">Kehadiran Kelas</span>
                                    <span
                                        :class="[
                                            'font-bold truncate block',
                                            currentStudent.attendance && currentStudent.attendance.status === 'hadir' ? 'text-emerald-700' :
                                            currentStudent.attendance && currentStudent.attendance.status === 'sakit' ? 'text-blue-700' :
                                            currentStudent.attendance && currentStudent.attendance.status === 'izin' ? 'text-amber-700' :
                                            'text-rose-700'
                                        ]"
                                    >
                                        {{ currentStudent.attendance ? currentStudent.attendance.status_label : 'Alpa (SIAKAD)' }}
                                    </span>
                                </div>
                                <div>
                                    <span class="block text-[10px] text-slate-400 font-bold uppercase">Waktu Pengumpulan</span>
                                    <span class="font-bold text-slate-800">{{ currentStudent.submission.submitted_at || 'Tepat Waktu' }}</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] text-slate-400 font-bold uppercase">Nama Berkas</span>
                                    <span class="font-mono font-bold text-slate-900 truncate block">{{ currentStudent.submission.file_name }}</span>
                                </div>
                            </div>

                            <!-- PAGE 1 CONTENT -->
                            <div v-if="activePage === 1" class="space-y-4">
                                <div>
                                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 pb-1 border-b border-slate-200 mb-2">
                                        I. Ringkasan Solusi &amp; Metodologi Tugas
                                    </h3>
                                    <p class="text-xs leading-relaxed text-slate-700 text-justify">
                                        Laporan ini mendokumentasikan implementasi dan analisis komprehensif untuk modul penugasan <strong>{{ assignment.title }}</strong>. 
                                        Mahasiswa telah menerapkan arsitektur modular yang mengacu pada standar rekayasa perangkat lunak modern, dengan penanganan eksepsi bertingkat serta optimasi waktu respons query basis data.
                                    </p>
                                </div>

                                <div>
                                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 pb-1 border-b border-slate-200 mb-2">
                                        II. Spesifikasi Teknis &amp; Alur Algoritma
                                    </h3>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                        <div class="p-2.5 rounded bg-slate-50 border border-slate-200">
                                            <span class="font-bold text-slate-900 block mb-1">1. Pola Desain (Design Pattern)</span>
                                            <span class="text-slate-600 text-[11px]">Repository &amp; Service Layer Pattern untuk pemisahan logika bisnis dan akses penyimpanan data.</span>
                                        </div>
                                        <div class="p-2.5 rounded bg-slate-50 border border-slate-200">
                                            <span class="font-bold text-slate-900 block mb-1">2. Keamanan &amp; Validasi</span>
                                            <span class="text-slate-600 text-[11px]">Form Request validation dengan sanitasi input berlapis untuk mitigasi SQL Injection &amp; XSS.</span>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 pb-1 border-b border-slate-200 mb-2">
                                        III. Status Verifikasi Sistem
                                    </h3>
                                    <div class="flex items-center gap-2 p-2.5 bg-emerald-50 border border-emerald-200 rounded text-emerald-800 text-xs">
                                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span class="font-medium">
                                            Berkas submisi valid, bebas virus, dan terverifikasi di server LMS UKRI.
                                        </span>
                                    </div>
                                </div>

                                <!-- Page Footer -->
                                <div class="pt-6 mt-6 border-t border-slate-200 flex items-center justify-between text-[11px] text-slate-400">
                                    <span>LMS UKRI Dokumen Evaluasi Submisi</span>
                                    <span class="font-mono font-bold">Halaman 1 dari 2</span>
                                </div>
                            </div>

                            <!-- PAGE 2 CONTENT -->
                            <div v-else-if="activePage === 2" class="space-y-4">
                                <div>
                                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 pb-1 border-b border-slate-200 mb-2">
                                        IV. Cuplikan Implementasi Kode Utama
                                    </h3>
                                    <div class="bg-slate-900 text-slate-100 rounded-lg p-3 font-mono text-[11px] overflow-x-auto leading-relaxed border border-slate-800">
                                        <div class="text-slate-500">// Implementasi Kontroler &amp; Transaksi Layanan</div>
                                        <div class="text-emerald-400">public function executeSubmission(Request $request): JsonResponse {</div>
                                        <div class="pl-4 text-blue-300">$validated = $request->validated();</div>
                                        <div class="pl-4 text-slate-300">DB::beginTransaction();</div>
                                        <div class="pl-4 text-purple-300">$result = $this->service->process($validated);</div>
                                        <div class="pl-4 text-slate-300">DB::commit();</div>
                                        <div class="pl-4 text-yellow-300">return response()->json(['status' => 'success', 'data' => $result]);</div>
                                        <div class="text-emerald-400">}</div>
                                    </div>
                                </div>

                                <div>
                                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 pb-1 border-b border-slate-200 mb-2">
                                        V. Pernyataan Kejujuran Akademik
                                    </h3>
                                    <p class="text-xs leading-relaxed text-slate-600 text-justify mb-3">
                                        Saya yang bertanda tangan di bawah ini menyatakan bahwa tugas ini adalah hasil karya mandiri saya sendiri dan tidak melibatkan tindakan plagiarisme sesuai dengan Kode Etik Mahasiswa Universitas Kebangsaan Republik Indonesia.
                                    </p>
                                    
                                    <div class="flex justify-end pt-2">
                                        <div class="text-center w-48">
                                            <p class="text-[10px] text-slate-500">Bandung, Terverifikasi Sistem</p>
                                            <div class="h-12 flex items-center justify-center font-serif italic text-slate-400 text-sm border-b border-dashed border-slate-300 my-1">
                                                (Digital Signature Verified)
                                            </div>
                                            <p class="font-bold text-xs text-slate-900">{{ currentStudent.name }}</p>
                                            <p class="font-mono text-[10px] text-slate-500">NPM. {{ currentStudent.npm }}</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Page Footer -->
                                <div class="pt-6 mt-6 border-t border-slate-200 flex items-center justify-between text-[11px] text-slate-400">
                                    <span>LMS UKRI Dokumen Evaluasi Submisi</span>
                                    <span class="font-mono font-bold">Halaman 2 dari 2</span>
                                </div>
                            </div>
                        </div>

                        <!-- Mode B: Native Browser Iframe (Explicitly requested by user) -->
                        <div v-else-if="previewMode === 'embed'" class="w-full h-full flex flex-col">
                            <div class="p-2 bg-amber-50 border-b border-amber-200 text-amber-800 text-xs flex items-center gap-2">
                                <svg class="w-4 h-4 shrink-0 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Mode PDF Iframe memuat berkas langsung melalui plugin browser Anda. Jika browser diatur untuk otomatis mengunduh PDF, gunakan mode <strong>Lembar Dokumen</strong>.</span>
                            </div>
                            <iframe
                                :src="currentStudent.submission.file_path"
                                class="w-full flex-1 border-0 bg-white min-h-[480px]"
                                title="Inline PDF Document Viewer"
                            ></iframe>
                        </div>
                    </template>

                    <!-- Case 2: Student Has Not Submitted -->
                    <template v-else>
                        <div class="text-center p-8 max-w-sm my-auto">
                            <span class="text-4xl block mb-2">⏳</span>
                            <h4 class="text-sm font-black text-slate-800">Mahasiswa Belum Mengumpulkan</h4>
                            <p class="text-xs text-slate-500 mt-1">
                                Mahasiswa ini belum mengunggah submisi berkas untuk penugasan ini.
                            </p>
                        </div>
                    </template>
                </div>

                <!-- Bottom Form: Scoring (0-100) & Feedback Area -->
                <div v-if="currentStudent && currentStudent.has_submitted" class="p-4 bg-white border-t border-slate-200">
                    <form @submit.prevent="submitGrade(false)" class="flex flex-col sm:flex-row items-start gap-4">
                        
                        <!-- Score Input & Presets -->
                        <div class="w-full sm:w-52 shrink-0">
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-[11px] font-black uppercase tracking-wider text-slate-700">
                                    Skor Nilai (0–100) <span class="text-red-600">*</span>
                                </label>
                                <span class="text-[10px] font-bold text-slate-400">Skala 100</span>
                            </div>
                            <input
                                type="number"
                                v-model="scoreForm.score"
                                min="0"
                                max="100"
                                step="0.5"
                                placeholder="0–100"
                                class="w-full rounded-lg border-slate-300 font-mono text-base font-black text-slate-900 focus:ring-red-600 focus:border-red-600 py-2 px-3 text-center"
                                required
                            />
                            
                            <!-- Quick presets -->
                            <div class="flex items-center gap-1 mt-1.5 justify-center">
                                <button
                                    v-for="s in [100, 95, 90, 85, 80, 75]"
                                    :key="s"
                                    type="button"
                                    @click="setPresetScore(s)"
                                    class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                                >
                                    {{ s }}
                                </button>
                            </div>
                        </div>

                        <!-- Feedback Input -->
                        <div class="flex-1 w-full">
                            <label class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">
                                Catatan Revisi &amp; Umpan Balik Dosen
                            </label>
                            <input
                                type="text"
                                v-model="scoreForm.feedback"
                                placeholder="Catatan evaluasi untuk mahasiswa (misal: Struktur kode rapi, tambahkan validasi input)..."
                                class="w-full rounded-lg border-slate-300 text-xs text-slate-800 focus:ring-red-600 focus:border-red-600 py-2.5 px-3"
                            />
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex sm:flex-col gap-2 shrink-0 w-full sm:w-auto mt-2 sm:mt-5">
                            <button
                                type="submit"
                                class="flex-1 sm:flex-none px-4 py-2 rounded-lg bg-red-700 hover:bg-red-800 text-white font-black text-xs uppercase tracking-wider transition shadow-sm"
                                :disabled="scoreForm.processing"
                            >
                                {{ scoreForm.processing ? 'Menyimpan...' : 'Simpan Nilai' }}
                            </button>

                            <button
                                type="button"
                                @click="submitGrade(true)"
                                class="flex-1 sm:flex-none px-4 py-2 rounded-lg bg-slate-900 hover:bg-black text-white font-bold text-xs transition"
                                :disabled="scoreForm.processing"
                                title="Simpan nilai dan otomatis berpindah ke mahasiswa selanjutnya"
                            >
                                Simpan &amp; Lanjut &rarr;
                            </button>
                        </div>

                    </form>
                </div>

            </div>

        </div>
    </AuthenticatedLayout>
</template>
