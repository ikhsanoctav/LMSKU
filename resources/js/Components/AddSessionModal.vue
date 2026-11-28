<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    course: {
        type: Object,
        default: null,
    },
    defaultSessionNumber: {
        type: Number,
        default: null,
    },
});

const emit = defineEmits(['close', 'success']);

const fileInputRef = ref(null);
const selectedFileInfo = ref(null);
const isDraggingFile = ref(false);

const form = useForm({
    session_number: 17,
    title: '',
    scheduled_at: new Date().toISOString().split('T')[0],
    description: '',
    is_uts: false,
    is_uas: false,
    sync_with_siakad: true,
    // Bagian Materi
    include_material: true,
    material_title: '',
    material_description: '',
    material_type: 'document', // document, slide, video, link
    material_file: null,
    material_video_url: '',
    material_visibility: 'published', // published, draft
});

// Format ukuran file ke format yang mudah dibaca (KB / MB)
const formatBytes = (bytes) => {
    if (!bytes || bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
};

const calculateNextSessionNumber = () => {
    if (props.defaultSessionNumber) {
        return props.defaultSessionNumber;
    }
    if (props.course?.sessions_count) {
        return Number(props.course.sessions_count) + 1;
    }
    return 17;
};

// Reset atau siapkan data saat modal dibuka
watch(
    () => props.show,
    (isOpen) => {
        if (isOpen && props.course) {
            const nextNum = calculateNextSessionNumber();
            form.reset();
            form.clearErrors();
            form.session_number = nextNum;
            form.title = `Pertemuan ${nextNum}: `;
            form.scheduled_at = new Date().toISOString().split('T')[0];
            form.description = '';
            form.is_uts = false;
            form.is_uas = false;
            form.sync_with_siakad = true;
            form.include_material = true;
            form.material_title = '';
            form.material_description = '';
            form.material_type = 'document';
            form.material_file = null;
            form.material_video_url = '';
            form.material_visibility = 'published';
            selectedFileInfo.value = null;
            if (fileInputRef.value) {
                fileInputRef.value.value = '';
            }
        }
    }
);

const onFileSelected = (file) => {
    if (!file) return;
    form.material_file = file;
    selectedFileInfo.value = {
        name: file.name,
        size: formatBytes(file.size),
        ext: file.name.split('.').pop()?.toUpperCase() || 'FILE',
    };
    // Auto isi judul materi jika masih kosong
    if (!form.material_title) {
        const cleanName = file.name.replace(/\.[^/.]+$/, '');
        form.material_title = cleanName.replace(/_/g, ' ');
    }
};

const handleFileInputChange = (e) => {
    const file = e.target.files[0] || null;
    onFileSelected(file);
};

const handleDrop = (e) => {
    isDraggingFile.value = false;
    const file = e.dataTransfer.files[0] || null;
    onFileSelected(file);
};

const removeSelectedFile = () => {
    form.material_file = null;
    selectedFileInfo.value = null;
    if (fileInputRef.value) {
        fileInputRef.value.value = '';
    }
};

const setSessionType = (type) => {
    if (type === 'uts') {
        form.is_uts = true;
        form.is_uas = false;
    } else if (type === 'uas') {
        form.is_uts = false;
        form.is_uas = true;
    } else {
        form.is_uts = false;
        form.is_uas = false;
    }
};

const currentSessionType = computed(() => {
    if (form.is_uts) return 'uts';
    if (form.is_uas) return 'uas';
    return 'regular';
});

const submit = () => {
    if (!props.course) return;

    form.post(route('lecturer.courses.sessions.store', props.course.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            emit('success');
            emit('close');
        },
    });
};
</script>

<template>
    <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4 overflow-y-auto"
        @click.self="emit('close')"
    >
        <div
            class="bg-white rounded-2xl border border-slate-300 shadow-2xl max-w-2xl w-full my-8 overflow-hidden transition-all flex flex-col max-h-[90vh]"
        >
            <!-- Modal Header -->
            <div class="p-5 sm:p-6 border-b border-slate-200 bg-slate-50 flex items-start justify-between gap-4 shrink-0">
                <div>
                    <div class="flex items-center gap-2 mb-2 flex-wrap">
                        <span class="px-2.5 py-0.5 rounded text-xs font-mono font-black bg-slate-900 text-white">
                            {{ course?.code }}
                        </span>
                        <span class="px-2 py-0.5 rounded text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                            Kelas {{ course?.class_code }}
                        </span>
                        <span class="text-xs text-slate-500 font-semibold">
                            {{ course?.faculty }}
                        </span>
                    </div>
                    <h3 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">
                        Tambah Pertemuan &amp; Materi Perkuliahan
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ course?.name }} &bull; Sesi pembelajaran silabus akademik LMS UKRI.
                    </p>
                </div>

                <button
                    type="button"
                    @click="emit('close')"
                    class="h-9 w-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center transition shrink-0"
                    title="Tutup Modal"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Modal Body (Scrollable) -->
            <form @submit.prevent="submit" class="overflow-y-auto p-5 sm:p-6 space-y-6">
                <!-- Two-Way SIAKAD Synchronization Integration Banner -->
                <div class="p-3.5 bg-indigo-50/80 rounded-2xl border border-indigo-200 flex items-start gap-3">
                    <div class="h-8 w-8 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center text-sm font-black shrink-0">
                        🔄
                    </div>
                    <div class="flex-1 min-w-0">
                        <label class="flex items-center gap-2 cursor-pointer font-black text-xs text-indigo-950">
                            <input
                                type="checkbox"
                                v-model="form.sync_with_siakad"
                                class="rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4"
                            />
                            <span>Sinkronkan Otomatis ke Gateway SIAKAD UKRI (BAP &amp; Silabus)</span>
                        </label>
                        <p class="text-[11px] text-indigo-700/90 mt-1 leading-relaxed">
                            Data pertemuan ini dapat diinput baik via SIAKAD maupun LMS. Jika opsi ini dicentang, sesi pertemuan dan modul otomatis tercatat pada Berita Acara Perkuliahan (BAP) SIAKAD dan berkasnya langsung aktif diakses mahasiswa LMS.
                        </p>
                    </div>
                </div>

                <!-- Section 1: Rincian Pertemuan -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <h4 class="text-xs font-black uppercase tracking-wider text-slate-900 flex items-center gap-2">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-red-100 text-red-700 text-[10px] font-black">1</span>
                            Data Pertemuan Perkuliahan
                        </h4>
                        <span class="text-[11px] font-bold text-slate-400">Silabus Akademik</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                        <!-- Nomor Pertemuan -->
                        <div class="sm:col-span-4">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                Pertemuan Ke- <span class="text-red-600">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-slate-400">
                                    P-
                                </span>
                                <input
                                    type="number"
                                    min="1"
                                    v-model.number="form.session_number"
                                    class="w-full pl-8 rounded-xl border-slate-300 text-sm font-black focus:ring-red-600 focus:border-red-600"
                                    required
                                />
                            </div>
                            <p v-if="form.errors.session_number" class="text-xs text-red-600 mt-1 font-semibold">
                                {{ form.errors.session_number }}
                            </p>
                        </div>

                        <!-- Tanggal Pelaksanaan -->
                        <div class="sm:col-span-8">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                Tanggal Pelaksanaan Sesi
                            </label>
                            <input
                                type="date"
                                v-model="form.scheduled_at"
                                class="w-full rounded-xl border-slate-300 text-sm focus:ring-red-600 focus:border-red-600"
                            />
                            <p v-if="form.errors.scheduled_at" class="text-xs text-red-600 mt-1 font-semibold">
                                {{ form.errors.scheduled_at }}
                            </p>
                        </div>
                    </div>

                    <!-- Judul Topik Pertemuan -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Judul / Topik Pertemuan <span class="text-red-600">*</span>
                        </label>
                        <input
                            type="text"
                            v-model="form.title"
                            placeholder="Contoh: Pertemuan 17: Pemantapan Proyek &amp; Integrasi API"
                            class="w-full rounded-xl border-slate-300 text-sm font-semibold focus:ring-red-600 focus:border-red-600 placeholder:text-slate-400 placeholder:font-normal"
                            required
                        />
                        <p v-if="form.errors.title" class="text-xs text-red-600 mt-1 font-semibold">
                            {{ form.errors.title }}
                        </p>
                    </div>

                    <!-- Tipe Sesi (Reguler / UTS / UAS) -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Kategori Sesi
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                type="button"
                                @click="setSessionType('regular')"
                                :class="[
                                    'py-2 px-3 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-1.5',
                                    currentSessionType === 'regular'
                                        ? 'bg-slate-900 text-white border-slate-900 shadow-sm'
                                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                                ]"
                            >
                                <span>Perkuliahan Biasa</span>
                            </button>
                            <button
                                type="button"
                                @click="setSessionType('uts')"
                                :class="[
                                    'py-2 px-3 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-1.5',
                                    currentSessionType === 'uts'
                                        ? 'bg-red-700 text-white border-red-700 shadow-sm'
                                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                                ]"
                            >
                                <span>Sesi UTS</span>
                            </button>
                            <button
                                type="button"
                                @click="setSessionType('uas')"
                                :class="[
                                    'py-2 px-3 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-1.5',
                                    currentSessionType === 'uas'
                                        ? 'bg-red-700 text-white border-red-700 shadow-sm'
                                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                                ]"
                            >
                                <span>Sesi UAS</span>
                            </button>
                        </div>
                    </div>

                    <!-- Deskripsi / Capaian Pembelajaran -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Capaian Pembelajaran / Deskripsi
                        </label>
                        <textarea
                            v-model="form.description"
                            rows="2"
                            placeholder="Jelaskan ringkasan materi, capaian kompetensi, atau instruksi awal bagi mahasiswa..."
                            class="w-full rounded-xl border-slate-300 text-sm focus:ring-red-600 focus:border-red-600 placeholder:text-slate-400"
                        ></textarea>
                    </div>
                </div>

                <!-- Section 2: Materi & Berkas Pembelajaran -->
                <div class="space-y-4 pt-4 border-t border-slate-200">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-black uppercase tracking-wider text-slate-900 flex items-center gap-2">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black">2</span>
                            Berkas &amp; Materi Pembelajaran
                        </h4>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input
                                type="checkbox"
                                v-model="form.include_material"
                                class="rounded border-slate-300 text-red-600 focus:ring-red-500 h-4 w-4"
                            />
                            <span class="text-xs font-bold text-slate-700">Sertakan materi sekarang</span>
                        </label>
                    </div>

                    <div v-if="form.include_material" class="bg-slate-50/70 p-4 rounded-2xl border border-slate-200 space-y-4">
                        <!-- Tipe Materi -->
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Tipe Materi
                            </label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <button
                                    type="button"
                                    @click="form.material_type = 'document'"
                                    :class="[
                                        'p-2.5 rounded-xl border text-xs font-bold transition flex flex-col items-center gap-1',
                                        form.material_type === 'document'
                                            ? 'bg-slate-900 text-white border-slate-900 shadow-sm'
                                            : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                                    ]"
                                >
                                    <span class="text-base">📄</span>
                                    <span>Dokumen / PDF</span>
                                </button>
                                <button
                                    type="button"
                                    @click="form.material_type = 'slide'"
                                    :class="[
                                        'p-2.5 rounded-xl border text-xs font-bold transition flex flex-col items-center gap-1',
                                        form.material_type === 'slide'
                                            ? 'bg-slate-900 text-white border-slate-900 shadow-sm'
                                            : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                                    ]"
                                >
                                    <span class="text-base">📊</span>
                                    <span>Slide Kuliah</span>
                                </button>
                                <button
                                    type="button"
                                    @click="form.material_type = 'video'"
                                    :class="[
                                        'p-2.5 rounded-xl border text-xs font-bold transition flex flex-col items-center gap-1',
                                        form.material_type === 'video'
                                            ? 'bg-slate-900 text-white border-slate-900 shadow-sm'
                                            : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                                    ]"
                                >
                                    <span class="text-base">🎥</span>
                                    <span>Video Tutorial</span>
                                </button>
                                <button
                                    type="button"
                                    @click="form.material_type = 'link'"
                                    :class="[
                                        'p-2.5 rounded-xl border text-xs font-bold transition flex flex-col items-center gap-1',
                                        form.material_type === 'link'
                                            ? 'bg-slate-900 text-white border-slate-900 shadow-sm'
                                            : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                                    ]"
                                >
                                    <span class="text-base">🔗</span>
                                    <span>Tautan Luar</span>
                                </button>
                            </div>
                        </div>

                        <!-- Judul Materi -->
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                Judul Berkas / Modul
                            </label>
                            <input
                                type="text"
                                v-model="form.material_title"
                                placeholder="Contoh: Modul Pembelajaran Praktikum Payment Gateway.pdf"
                                class="w-full rounded-xl border-slate-300 text-sm font-semibold focus:ring-red-600 focus:border-red-600 placeholder:text-slate-400 placeholder:font-normal"
                            />
                            <p v-if="form.errors.material_title" class="text-xs text-red-600 mt-1 font-semibold">
                                {{ form.errors.material_title }}
                            </p>
                        </div>

                        <!-- Input File Upload (Untuk Dokumen, Slide, atau Tambahan File) -->
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                Berkas Materi (PDF, PPTX, DOCX, ZIP - Maks. 25MB)
                            </label>

                            <!-- Hidden Native File Input -->
                            <input
                                ref="fileInputRef"
                                type="file"
                                accept=".pdf,.docx,.doc,.pptx,.ppt,.zip"
                                @change="handleFileInputChange"
                                class="hidden"
                            />

                            <!-- Drag & Drop / Click Zone -->
                            <div
                                v-if="!selectedFileInfo"
                                @dragover.prevent="isDraggingFile = true"
                                @dragleave.prevent="isDraggingFile = false"
                                @drop.prevent="handleDrop"
                                @click="fileInputRef?.click()"
                                :class="[
                                    'border-2 border-dashed rounded-xl p-5 text-center cursor-pointer transition flex flex-col items-center justify-center gap-2',
                                    isDraggingFile
                                        ? 'border-red-500 bg-red-50/50'
                                        : 'border-slate-300 bg-white hover:border-slate-400 hover:bg-slate-50'
                                ]"
                            >
                                <div class="h-10 w-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-600">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                    </svg>
                                </div>
                                <div>
                                    <span class="text-xs font-bold text-red-700 hover:underline">
                                        Klik untuk pilih file
                                    </span>
                                    <span class="text-xs text-slate-500"> atau seret file ke area ini</span>
                                </div>
                                <span class="text-[10px] text-slate-400 font-medium">Format: PDF, PPTX, DOCX, ZIP (Maks. 25MB)</span>
                            </div>

                            <!-- Selected File Card Preview -->
                            <div
                                v-else
                                class="p-3 bg-white rounded-xl border border-slate-300 shadow-sm flex items-center justify-between gap-3"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="h-10 w-10 rounded-lg bg-red-100 text-red-700 font-mono font-black text-xs flex items-center justify-center shrink-0">
                                        {{ selectedFileInfo.ext }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-900 truncate">
                                            {{ selectedFileInfo.name }}
                                        </p>
                                        <p class="text-[11px] text-slate-500 font-medium">
                                            {{ selectedFileInfo.size }} &bull; Siap diunggah ke materi
                                        </p>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    @click="removeSelectedFile"
                                    class="h-8 w-8 rounded-lg hover:bg-red-50 text-slate-400 hover:text-red-600 flex items-center justify-center transition shrink-0"
                                    title="Hapus berkas ini"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                            <p v-if="form.errors.material_file" class="text-xs text-red-600 mt-1 font-semibold">
                                {{ form.errors.material_file }}
                            </p>
                        </div>

                        <!-- Video URL / Link Luar (Muncul jika tipe video atau link) -->
                        <div v-if="form.material_type === 'video' || form.material_type === 'link'">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                {{ form.material_type === 'video' ? 'URL Video Pembelajaran (YouTube / GDrive)' : 'Tautan / Referensi Luar' }}
                            </label>
                            <input
                                type="url"
                                v-model="form.material_video_url"
                                placeholder="https://www.youtube.com/watch?v=..."
                                class="w-full rounded-xl border-slate-300 text-sm focus:ring-red-600 focus:border-red-600 placeholder:text-slate-400"
                            />
                            <p v-if="form.errors.material_video_url" class="text-xs text-red-600 mt-1 font-semibold">
                                {{ form.errors.material_video_url }}
                            </p>
                        </div>

                        <!-- Status Visibilitas Materi -->
                        <div class="flex items-center justify-between pt-2 border-t border-slate-200">
                            <div>
                                <span class="block text-xs font-bold text-slate-800">Status Publikasi Materi</span>
                                <span class="text-[11px] text-slate-500">
                                    {{ form.material_visibility === 'published' ? 'Mahasiswa dapat langsung mengunduh/melihat' : 'Hanya disimpan sebagai draf dosen' }}
                                </span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="form.material_visibility = 'published'"
                                    :class="[
                                        'px-2.5 py-1 rounded-lg text-xs font-bold border transition',
                                        form.material_visibility === 'published'
                                            ? 'bg-emerald-600 text-white border-emerald-600'
                                            : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'
                                    ]"
                                >
                                    Terbitkan
                                </button>
                                <button
                                    type="button"
                                    @click="form.material_visibility = 'draft'"
                                    :class="[
                                        'px-2.5 py-1 rounded-lg text-xs font-bold border transition',
                                        form.material_visibility === 'draft'
                                            ? 'bg-amber-600 text-white border-amber-600'
                                            : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'
                                    ]"
                                >
                                    Draf
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Actions Footer -->
                <div class="pt-4 border-t border-slate-200 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3">
                    <button
                        type="button"
                        @click="emit('close')"
                        class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition text-center"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-5 py-2.5 rounded-xl bg-red-700 hover:bg-red-800 text-white text-xs font-black uppercase tracking-wider transition shadow-sm inline-flex items-center gap-2 disabled:opacity-50"
                    >
                        <svg v-if="form.processing" class="animate-spin -ml-1 mr-1 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Pertemuan & Materi' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
