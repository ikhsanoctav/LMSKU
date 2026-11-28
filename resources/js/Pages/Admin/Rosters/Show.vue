<script setup>
import { ref, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    course: {
        type: Object,
        required: true,
    },
    enrollments: {
        type: Array,
        required: true,
    },
    availableStudents: {
        type: Array,
        default: () => [],
    },
});

// Modals
const showCreateStudentModal = ref(false);
const showEnrollExistingModal = ref(false);
const showUnenrollModal = ref(false);
const studentToUnenroll = ref(null);

// Form Input Mahasiswa Baru ke Sistem & Masukkan ke Kelas
const newStudentForm = useForm({
    name: '',
    npm: '',
    email: '',
    faculty: props.course.faculty || 'Fakultas Sains dan Terapan',
    department: props.course.department || 'Teknik Informatika',
    phone: '',
    password: 'password',
});

// Form Daftarkan Mahasiswa yang Sudah Ada
const enrollForm = useForm({
    student_id: '',
});

const studentSearch = ref('');
const filteredAvailableStudents = computed(() => {
    if (!studentSearch.value) return props.availableStudents;
    const q = studentSearch.value.toLowerCase();
    return props.availableStudents.filter(s =>
        s.name.toLowerCase().includes(q) ||
        (s.npm && s.npm.toLowerCase().includes(q)) ||
        s.email.toLowerCase().includes(q)
    );
});

const submitCreateStudent = () => {
    newStudentForm.post(route('admin.rosters.store-student', props.course.id), {
        onSuccess: () => {
            showCreateStudentModal.value = false;
            newStudentForm.reset();
        },
    });
};

const submitEnrollExisting = () => {
    enrollForm.post(route('admin.rosters.enroll-existing', props.course.id), {
        onSuccess: () => {
            showEnrollExistingModal.value = false;
            enrollForm.reset();
        },
    });
};

const openUnenrollModal = (enrollment) => {
    studentToUnenroll.value = enrollment;
    showUnenrollModal.value = true;
};

const confirmUnenroll = () => {
    if (!studentToUnenroll.value) return;
    router.delete(route('admin.rosters.unenroll', [props.course.id, studentToUnenroll.value.student_id]), {
        onSuccess: () => {
            showUnenrollModal.value = false;
            studentToUnenroll.value = null;
        },
    });
};
</script>

<template>
    <Head :title="`Roster Mahasiswa: ${course.code} - ${course.name}`" />

    <AuthenticatedLayout>
        <div class="space-y-6 pb-12">
            <!-- Header Banner -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-2">
                        <div class="flex items-center gap-2">
                            <Link
                                :href="route('admin.rosters.index')"
                                class="text-xs font-bold text-slate-500 hover:text-slate-900 transition flex items-center gap-1"
                            >
                                <span>&larr;</span>
                                <span>Daftar Kelas Perkuliahan</span>
                            </Link>
                            <span class="text-slate-300">&bull;</span>
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-red-100 text-red-800 border border-red-200">
                                Roster Mahasiswa &bull; Kelas {{ course.class_code }}
                            </span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                            {{ course.name }}
                        </h1>
                        <p class="text-xs text-slate-500 max-w-2xl leading-relaxed">
                            Kode: <strong class="font-mono text-slate-800">{{ course.code }}</strong> &bull;
                            Pengampu: <strong class="text-slate-800">{{ course.lecturer?.name || 'Dosen Pengampu' }}</strong> &bull;
                            Jadwal: <strong class="text-slate-800">{{ course.schedule_day || 'Senin' }}, {{ course.schedule_time || '08:00 - 10:30 WIB' }}</strong> (Ruang: {{ course.room || 'Sesuai SIAKAD' }})
                        </p>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <button
                            type="button"
                            @click="showCreateStudentModal = true"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-red-700 hover:bg-red-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                            </svg>
                            <span>+ Input Mahasiswa Baru ke Sistem</span>
                        </button>
                        <button
                            type="button"
                            @click="showEnrollExistingModal = true"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm cursor-pointer"
                        >
                            <span>Masukkan Mahasiswa yang Ada</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Roster Table Container -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-black text-slate-900">
                            Daftar Mahasiswa Terdaftar ({{ enrollments.length }} Mahasiswa)
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Mahasiswa yang memiliki akses ke materi 16 pertemuan, tugas kuliah, dan presensi kelas ini.
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>Sinkron dengan LMS</span>
                    </span>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-600 border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">No</th>
                                <th class="py-3 px-4">Mahasiswa</th>
                                <th class="py-3 px-4">NPM</th>
                                <th class="py-3 px-4">Program Studi</th>
                                <th class="py-3 px-4">Status &amp; Referensi KRS</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="enrollments.length === 0">
                                <td colspan="6" class="py-12 text-center text-slate-500">
                                    Belum ada mahasiswa terdaftar di kelas ini. Klik tombol di atas untuk memasukkan mahasiswa baru atau yang sudah ada.
                                </td>
                            </tr>
                            <tr
                                v-for="(student, index) in enrollments"
                                :key="student.id"
                                class="hover:bg-slate-50/80 transition"
                            >
                                <td class="py-3.5 px-4 font-mono text-slate-400 font-bold">
                                    {{ index + 1 }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-900">{{ student.name }}</div>
                                    <div class="text-[11px] font-mono text-slate-400">{{ student.email }}</div>
                                </td>
                                <td class="py-3.5 px-4 font-mono font-bold text-slate-800">
                                    {{ student.npm }}
                                </td>
                                <td class="py-3.5 px-4 text-slate-600">
                                    {{ student.department }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 font-mono">
                                        {{ student.siakad_krs_id }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openUnenrollModal(student)"
                                        class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-bold text-xs transition cursor-pointer"
                                        title="Keluarkan dari kelas"
                                    >
                                        Keluarkan
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal 1: Input Mahasiswa Baru ke Sistem & Daftarkan ke Kelas -->
        <Modal :show="showCreateStudentModal" @close="showCreateStudentModal = false" max-width="lg">
            <div class="p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h2 class="text-base font-black text-slate-900">
                            Input Mahasiswa Baru ke Sistem
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Mahasiswa akan dibuatkan akun di sistem LMS &amp; langsung didaftarkan ke kelas {{ course.code }}.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showCreateStudentModal = false"
                        class="text-slate-400 hover:text-slate-600 transition"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitCreateStudent" class="space-y-4">
                    <!-- NPM -->
                    <div>
                        <InputLabel for="new_npm" value="NPM (Nomor Pokok Mahasiswa) *" />
                        <TextInput
                            id="new_npm"
                            type="text"
                            class="mt-1 block w-full font-mono"
                            v-model="newStudentForm.npm"
                            placeholder="Contoh: 2210631170099"
                            required
                        />
                        <InputError class="mt-1" :message="newStudentForm.errors.npm" />
                    </div>

                    <!-- Name -->
                    <div>
                        <InputLabel for="new_name" value="Nama Lengkap Mahasiswa *" />
                        <TextInput
                            id="new_name"
                            type="text"
                            class="mt-1 block w-full"
                            v-model="newStudentForm.name"
                            placeholder="Nama Lengkap Sesuai KTP/Ijazah"
                            required
                        />
                        <InputError class="mt-1" :message="newStudentForm.errors.name" />
                    </div>

                    <!-- Email -->
                    <div>
                        <InputLabel for="new_email" value="Alamat Email *" />
                        <TextInput
                            id="new_email"
                            type="email"
                            class="mt-1 block w-full"
                            v-model="newStudentForm.email"
                            placeholder="nama.mahasiswa@mhs.ukri.ac.id"
                            required
                        />
                        <InputError class="mt-1" :message="newStudentForm.errors.email" />
                    </div>

                    <!-- Department -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <InputLabel for="new_faculty" value="Fakultas" />
                            <TextInput
                                id="new_faculty"
                                type="text"
                                class="mt-1 block w-full"
                                v-model="newStudentForm.faculty"
                            />
                        </div>
                        <div>
                            <InputLabel for="new_dept" value="Program Studi" />
                            <TextInput
                                id="new_dept"
                                type="text"
                                class="mt-1 block w-full"
                                v-model="newStudentForm.department"
                            />
                        </div>
                    </div>

                    <!-- Default Password notice -->
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-[11px] text-slate-600">
                        <p class="font-bold text-slate-800">ℹ️ Kata Sandi Awal Default:</p>
                        <p class="mt-0.5">Kata sandi akun akan diset ke <code class="bg-white px-1.5 py-0.5 rounded border font-mono font-bold">password</code>. Mahasiswa dapat memperbaruinya setelah login.</p>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showCreateStudentModal = false"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="newStudentForm.processing"
                            class="px-4 py-2 rounded-xl bg-red-700 hover:bg-red-800 text-white font-bold text-xs uppercase tracking-wider transition disabled:opacity-50"
                        >
                            Simpan &amp; Masukkan ke Kelas
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Modal 2: Daftarkan Mahasiswa yang Sudah Ada di Sistem -->
        <Modal :show="showEnrollExistingModal" @close="showEnrollExistingModal = false" max-width="md">
            <div class="p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h2 class="text-base font-black text-slate-900">
                            Masukkan Mahasiswa ke Kelas
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Pilih mahasiswa yang sudah ada di sistem namun belum terdaftar di kelas ini.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showEnrollExistingModal = false"
                        class="text-slate-400 hover:text-slate-600 transition"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitEnrollExisting" class="space-y-4">
                    <!-- Search input -->
                    <div>
                        <InputLabel for="student_search" value="Cari Nama / NPM Mahasiswa" />
                        <TextInput
                            id="student_search"
                            type="text"
                            class="mt-1 block w-full text-xs"
                            v-model="studentSearch"
                            placeholder="Ketik untuk memfilter..."
                        />
                    </div>

                    <!-- Student Select Dropdown -->
                    <div>
                        <InputLabel for="student_select" value="Pilih Mahasiswa *" />
                        <select
                            id="student_select"
                            v-model="enrollForm.student_id"
                            class="mt-1 block w-full rounded-xl border border-slate-300 py-2.5 px-3 text-xs text-slate-900 font-bold focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                            required
                        >
                            <option value="" disabled>-- Pilih Mahasiswa --</option>
                            <option
                                v-for="s in filteredAvailableStudents"
                                :key="s.id"
                                :value="s.id"
                            >
                                {{ s.name }} (NPM: {{ s.npm || '-' }}) - {{ s.department || 'UKRI' }}
                            </option>
                        </select>
                        <p v-if="filteredAvailableStudents.length === 0" class="text-xs text-amber-600 mt-1">
                            Tidak ada mahasiswa lain yang tersedia untuk dimasukkan.
                        </p>
                        <InputError class="mt-1" :message="enrollForm.errors.student_id" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showEnrollExistingModal = false"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="enrollForm.processing || !enrollForm.student_id"
                            class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs uppercase tracking-wider transition disabled:opacity-50"
                        >
                            Daftarkan Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Modal 3: Konfirmasi Keluarkan Mahasiswa -->
        <Modal :show="showUnenrollModal" @close="showUnenrollModal = false" max-width="md">
            <div class="p-6">
                <div class="text-center space-y-3">
                    <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto text-xl font-bold">
                        ⚠️
                    </div>
                    <h2 class="text-base font-black text-slate-900">
                        Keluarkan Mahasiswa dari Kelas
                    </h2>
                    <p class="text-xs text-slate-500">
                        Apakah Anda yakin ingin mengeluarkan <strong>{{ studentToUnenroll?.name }}</strong> (NPM: {{ studentToUnenroll?.npm }}) dari kelas <strong>{{ course.name }}</strong>?
                    </p>
                </div>

                <div class="flex items-center justify-center gap-3 mt-6">
                    <button
                        type="button"
                        @click="showUnenrollModal = false"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="confirmUnenroll"
                        class="px-4 py-2 rounded-xl bg-red-700 hover:bg-red-800 text-white font-bold text-xs uppercase tracking-wider transition"
                    >
                        Ya, Keluarkan
                    </button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
