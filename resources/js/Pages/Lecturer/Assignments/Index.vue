<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    course: {
        type: Object,
        required: true,
    },
    sessions: {
        type: Array,
        required: true,
    },
    assignments: {
        type: Array,
        required: true,
    },
});

const isCreateModalOpen = ref(false);
const editingAssignment = ref(null);

const form = useForm({
    title: '',
    description: '',
    course_session_id: '',
    due_date: '',
    late_submission_deadline: '',
    allowed_file_types: 'pdf,zip',
    max_file_size_mb: 15,
    weight_percentage: 20,
});

const openCreateModal = () => {
    editingAssignment.value = null;
    form.reset();
    form.allowed_file_types = 'pdf,zip';
    form.max_file_size_mb = 15;
    form.weight_percentage = 20;
    isCreateModalOpen.value = true;
};

const openEditModal = (asg) => {
    editingAssignment.value = asg;
    form.title = asg.title;
    form.description = asg.description;
    form.course_session_id = asg.course_session_id || '';
    // Format tanggal ke input datetime-local format
    form.due_date = asg.due_date ? asg.due_date.replace(' ', 'T').slice(0, 16) : '';
    form.late_submission_deadline = asg.late_submission_deadline ? asg.late_submission_deadline.replace(' ', 'T').slice(0, 16) : '';
    form.allowed_file_types = asg.allowed_file_types;
    form.max_file_size_mb = asg.max_file_size_mb;
    form.weight_percentage = asg.weight_percentage;
    isCreateModalOpen.value = true;
};

const submitAssignment = () => {
    if (editingAssignment.value) {
        form.put(route('lecturer.assignments.update', editingAssignment.value.id), {
            onSuccess: () => {
                isCreateModalOpen.value = false;
                form.reset();
            },
        });
    } else {
        form.post(route('lecturer.courses.assignments.store', props.course.id), {
            onSuccess: () => {
                isCreateModalOpen.value = false;
                form.reset();
            },
        });
    }
};

const deleteAssignment = (asg) => {
    if (confirm(`Hapus tugas "${asg.title}" beserta seluruh data submisi mahasiswa?`)) {
        router.delete(route('lecturer.assignments.destroy', asg.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head :title="`Manajemen Tugas - ${course.code} - LMS UKRI`" />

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
                <span class="text-slate-900">Manajemen Penugasan</span>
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
                            {{ course.students_count }} Mahasiswa Terdaftar
                        </span>
                    </div>

                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                        Manajemen Tugas &amp; Evaluasi
                    </h1>
                    <p class="text-xs text-slate-600 mt-1">
                        Buat instruksi penugasan, atur tenggat waktu, dan buka ruang koreksi cepat untuk menilai berkas PDF mahasiswa.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="openCreateModal"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-red-700 hover:bg-red-800 text-white text-xs font-black uppercase tracking-wider transition shadow-sm"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Buat Tugas Baru</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Assignments Table / Cards (Solid Surface Minimalist) -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-black uppercase tracking-wider text-slate-900">
                        Daftar Penugasan Kuliah ({{ assignments.length }})
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Nilai tugas akan diakumulasikan otomatis pada Buku Nilai untuk disinkronkan ke SIAKAD.
                    </p>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="assignments.length === 0" class="text-center py-16 px-4">
                <span class="text-4xl block mb-2">📝</span>
                <h3 class="text-sm font-black text-slate-800">Belum ada tugas dibuat</h3>
                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                    Klik tombol "Buat Tugas Baru" di atas untuk menambahkan tugas dan proyek bagi mahasiswa kelas ini.
                </p>
                <button
                    type="button"
                    @click="openCreateModal"
                    class="mt-4 px-4 py-2 rounded-lg bg-slate-900 hover:bg-black text-white text-xs font-bold transition"
                >
                    Buat Tugas Pertama
                </button>
            </div>

            <!-- Table of Assignments -->
            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700 min-w-[700px]">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-900 font-black uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-5">Tugas &amp; Sesi</th>
                            <th class="py-3.5 px-4">Tenggat Waktu</th>
                            <th class="py-3.5 px-4 text-center">Ketentuan Berkas</th>
                            <th class="py-3.5 px-4 text-center">Bobot</th>
                            <th class="py-3.5 px-4 text-center">Progres Koreksi</th>
                            <th class="py-3.5 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="asg in assignments"
                            :key="asg.id"
                            class="hover:bg-slate-50/70 transition-colors"
                        >
                            <!-- Title & Session -->
                            <td class="py-4 px-5">
                                <div class="flex items-start gap-2.5">
                                    <span class="p-1.5 rounded bg-red-50 text-red-700 border border-red-200 font-mono text-[10px] font-black shrink-0 mt-0.5">
                                        {{ asg.session ? 'P' + asg.session.session_number : 'Umum' }}
                                    </span>
                                    <div>
                                        <p class="text-sm font-black text-slate-900 leading-snug">
                                            {{ asg.title }}
                                        </p>
                                        <p class="text-xs text-slate-500 line-clamp-1 mt-0.5">
                                            {{ asg.description }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <!-- Deadline -->
                            <td class="py-4 px-4 font-medium">
                                <div class="text-slate-900 font-bold">
                                    {{ asg.due_date }}
                                </div>
                                <div v-if="asg.late_submission_deadline" class="text-[11px] text-amber-700 font-medium mt-0.5">
                                    Toleransi s/d: {{ asg.late_submission_deadline }}
                                </div>
                            </td>

                            <!-- Allowed Files -->
                            <td class="py-4 px-4 text-center">
                                <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[11px] font-bold text-slate-700 uppercase">
                                    {{ asg.allowed_file_types }}
                                </span>
                                <div class="text-[10px] text-slate-400 mt-0.5">Maks {{ asg.max_file_size_mb }}MB</div>
                            </td>

                            <!-- Weight -->
                            <td class="py-4 px-4 text-center font-bold">
                                <span class="px-2 py-0.5 rounded bg-red-50 text-red-700 border border-red-200 text-xs font-black">
                                    {{ asg.weight_percentage }}%
                                </span>
                            </td>

                            <!-- Submissions Progress -->
                            <td class="py-4 px-4 text-center">
                                <div class="inline-flex flex-col items-center">
                                    <div class="flex items-center gap-1.5 text-xs font-bold">
                                        <span class="text-emerald-700">{{ asg.graded_submissions }} Dinilai</span>
                                        <span class="text-slate-300">/</span>
                                        <span class="text-slate-900">{{ asg.total_submissions }} Kumpul</span>
                                    </div>
                                    <span
                                        v-if="asg.pending_submissions > 0"
                                        class="mt-1 px-2 py-0.2 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300"
                                    >
                                        {{ asg.pending_submissions }} Menunggu Koreksi
                                    </span>
                                    <span v-else class="text-[10px] text-slate-400 mt-0.5">
                                        Semua Dinilai
                                    </span>
                                </div>
                            </td>

                            <!-- Actions -->
                            <td class="py-4 px-5 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <!-- Grading Workspace Button (Primary) -->
                                    <Link
                                        :href="route('lecturer.assignments.grade', asg.id)"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-red-700 hover:bg-red-800 text-white font-black text-xs transition shadow-sm"
                                        title="Buka Ruang Koreksi & Inline PDF Viewer"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>Ruang Koreksi</span>
                                    </Link>

                                    <!-- Edit Button -->
                                    <button
                                        type="button"
                                        @click="openEditModal(asg)"
                                        class="p-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-600 transition"
                                        title="Edit Tugas"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                    </button>

                                    <!-- Delete Button -->
                                    <button
                                        type="button"
                                        @click="deleteAssignment(asg)"
                                        class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition"
                                        title="Hapus Tugas"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Pembuat Tugas (Assignment Builder) -->
        <div
            v-if="isCreateModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4"
        >
            <div class="bg-white rounded-xl border border-slate-300 shadow-2xl max-w-2xl w-full p-6 overflow-hidden max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                    <h3 class="text-base font-black text-slate-900">
                        {{ editingAssignment ? 'Edit Penugasan Kuliah' : 'Buat Penugasan Baru' }}
                    </h3>
                    <button
                        type="button"
                        @click="isCreateModalOpen = false"
                        class="text-slate-400 hover:text-slate-600 font-black text-lg"
                    >
                        &times;
                    </button>
                </div>

                <form @submit.prevent="submitAssignment" class="mt-4 space-y-4">
                    <!-- Title -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Judul Tugas <span class="text-red-600">*</span>
                        </label>
                        <input
                            type="text"
                            v-model="form.title"
                            class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600 font-semibold"
                            placeholder="contoh: Tugas 1: Perancangan UI/UX & Responsive Web Layout"
                            required
                        />
                    </div>

                    <!-- Associated Session -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Terkait Pertemuan Silabus (Opsional)
                        </label>
                        <select
                            v-model="form.course_session_id"
                            class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600 font-semibold"
                        >
                            <option value="">-- Tugas Mandiri / Bebas Sesi --</option>
                            <option
                                v-for="s in sessions"
                                :key="s.id"
                                :value="s.id"
                            >
                                Pertemuan {{ s.session_number }}: {{ s.title }}
                            </option>
                        </select>
                    </div>

                    <!-- Description / Rich Instructions -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                            Instruksi &amp; Ketentuan Tugas (Rich Text) <span class="text-red-600">*</span>
                        </label>
                        <textarea
                            v-model="form.description"
                            rows="5"
                            class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600 font-mono text-xs"
                            placeholder="Jelaskan tujuan tugas, kriteria penilaian, dan instruksi pengerjaan yang harus dipenuhi mahasiswa..."
                            required
                        ></textarea>
                    </div>

                    <!-- Deadlines -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                Batas Waktu (Due Date) <span class="text-red-600">*</span>
                            </label>
                            <input
                                type="datetime-local"
                                v-model="form.due_date"
                                class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600"
                                required
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                Toleransi Keterlambatan
                            </label>
                            <input
                                type="datetime-local"
                                v-model="form.late_submission_deadline"
                                class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600"
                            />
                        </div>
                    </div>

                    <!-- File Restrictions & Weight -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                Ekstensi File Diizinkan
                            </label>
                            <input
                                type="text"
                                v-model="form.allowed_file_types"
                                class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600 font-mono"
                                placeholder="pdf,zip,docx"
                                required
                            />
                            <p class="text-[10px] text-slate-400 mt-0.5">Pisahkan dengan koma</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                Batas Ukuran (MB)
                            </label>
                            <input
                                type="number"
                                v-model="form.max_file_size_mb"
                                min="1"
                                max="100"
                                class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600"
                                required
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                Bobot Nilai (%)
                            </label>
                            <input
                                type="number"
                                v-model="form.weight_percentage"
                                min="1"
                                max="100"
                                step="0.5"
                                class="w-full rounded-lg border-slate-300 text-sm focus:ring-red-600 focus:border-red-600 font-bold"
                                required
                            />
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2 pt-4 border-t border-slate-200">
                        <button
                            type="button"
                            @click="isCreateModalOpen = false"
                            class="px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 transition text-center"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2.5 rounded-lg bg-red-700 hover:bg-red-800 text-white text-xs font-black uppercase tracking-wider transition shadow-sm text-center"
                            :disabled="form.processing"
                        >
                            {{ form.processing ? 'Menyimpan...' : (editingAssignment ? 'Perbarui Tugas' : 'Simpan Tugas Baru') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
