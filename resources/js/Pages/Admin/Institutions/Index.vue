<script setup>
import { ref, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    facultyDepartmentMap: {
        type: Object,
        required: true,
    },
    lecturers: {
        type: Array,
        required: true,
    },
    stats: {
        type: Object,
        required: true,
    },
    selectedFacultyQuery: {
        type: String,
        default: '',
    },
});

// Master state lokal fakultas dan program studi
const facultiesMap = ref({ ...props.facultyDepartmentMap });
const facultiesList = computed(() => Object.keys(facultiesMap.value));

// Fakultas yang sedang aktif dipilih
const selectedFaculty = ref(
    props.selectedFacultyQuery && facultiesMap.value[props.selectedFacultyQuery]
        ? props.selectedFacultyQuery
        : (facultiesList.value[0] || 'Fakultas Sains dan Terapan (FAST)')
);

// Program studi dari fakultas terpilih
const departmentsInSelectedFaculty = computed(() => {
    return facultiesMap.value[selectedFaculty.value] || [];
});

// Dosen yang berhomebase di fakultas terpilih
const lecturersInSelectedFaculty = computed(() => {
    return props.lecturers.filter(l => {
        return (l.faculty || '').toLowerCase().includes(selectedFaculty.value.toLowerCase()) ||
               (departmentsInSelectedFaculty.value.some(dept => (l.department || '').toLowerCase() === dept.toLowerCase()));
    });
});

// Filter prodi spesifik di fakultas terpilih
const selectedDepartmentFilter = ref('all');
const searchQuery = ref('');

const filteredLecturers = computed(() => {
    let result = lecturersInSelectedFaculty.value;

    if (selectedDepartmentFilter.value !== 'all') {
        result = result.filter(l => (l.department || '').toLowerCase() === selectedDepartmentFilter.value.toLowerCase());
    }

    if (searchQuery.value.trim()) {
        const q = searchQuery.value.toLowerCase();
        result = result.filter(l =>
            (l.name || '').toLowerCase().includes(q) ||
            (l.nidn || '').includes(q) ||
            (l.nip || '').includes(q) ||
            (l.email || '').toLowerCase().includes(q)
        );
    }

    return result;
});

// Modal Tambah Fakultas Baru
const showAddFacultyModal = ref(false);
const newFacultyName = ref('');

const submitAddFaculty = () => {
    const trimmed = newFacultyName.value.trim();
    if (!trimmed) return;

    if (!facultiesMap.value[trimmed]) {
        facultiesMap.value[trimmed] = [];
    }
    selectedFaculty.value = trimmed;
    newFacultyName.value = '';
    showAddFacultyModal.value = false;
};

// Form Tambah Program Studi Baru ke Fakultas Terpilih
const newDeptName = ref('');
const submitAddDepartment = () => {
    const trimmed = newDeptName.value.trim();
    if (!trimmed || !selectedFaculty.value) return;

    if (!facultiesMap.value[selectedFaculty.value]) {
        facultiesMap.value[selectedFaculty.value] = [];
    }

    if (!facultiesMap.value[selectedFaculty.value].includes(trimmed)) {
        facultiesMap.value[selectedFaculty.value].push(trimmed);
    }

    newDeptName.value = '';
};

const selectFaculty = (fac) => {
    selectedFaculty.value = fac;
    selectedDepartmentFilter.value = 'all';
    searchQuery.value = '';
};
</script>

<template>
    <Head title="Master Fakultas, Program Studi & Dosen UKRI" />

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
                                <span>Dasbor Administrator</span>
                            </Link>
                            <span class="text-slate-300">&bull;</span>
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-red-100 text-red-800 border border-red-200">
                                Master Kelembagaan
                            </span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-3">
                            <span>🏛️</span>
                            <span>Master Fakultas, Program Studi &amp; Dosen</span>
                        </h1>
                        <p class="text-xs text-slate-500 max-w-2xl leading-relaxed">
                            Pusat data struktur hierarki kelembagaan akademik Universitas Kebangsaan Republik Indonesia (UKRI). Pantau fakultas, prodi, dan daftar tenaga pendidik aktif.
                        </p>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center gap-3 shrink-0 flex-wrap">
                        <button
                            type="button"
                            @click="showAddFacultyModal = true"
                            class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm cursor-pointer"
                        >
                            <span>➕</span>
                            <span>Tambah Fakultas Baru</span>
                        </button>

                        <Link
                            :href="route('admin.users.index', { role: 'dosen' })"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-red-700 hover:bg-red-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm cursor-pointer"
                        >
                            <span>👨‍🏫</span>
                            <span>Daftarkan Dosen Baru</span>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Stats Overview Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">
                        <span>Fakultas &amp; Unit</span>
                        <span>🏛️</span>
                    </div>
                    <div class="text-2xl font-black text-slate-900">{{ stats.totalFaculties }}</div>
                    <p class="text-[10px] text-slate-400 mt-1">Fakultas Aktif UKRI</p>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">
                        <span>Program Studi</span>
                        <span>📚</span>
                    </div>
                    <div class="text-2xl font-black text-indigo-700">{{ stats.totalDepartments }}</div>
                    <p class="text-[10px] text-slate-400 mt-1">Jenjang S1 &amp; Rumpun Terdaftar</p>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">
                        <span>Dosen Pengampu</span>
                        <span>👨‍🏫</span>
                    </div>
                    <div class="text-2xl font-black text-red-700">{{ stats.totalLecturers }}</div>
                    <p class="text-[10px] text-slate-400 mt-1">Tenaga Pengajar Aktif</p>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                    <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">
                        <span>Mahasiswa Aktif</span>
                        <span>🎓</span>
                    </div>
                    <div class="text-2xl font-black text-emerald-700">{{ stats.totalStudents }}</div>
                    <p class="text-[10px] text-slate-400 mt-1">Peserta Kuliah KRS SIAKAD</p>
                </div>
            </div>

            <!-- Main Content: 2 Columns Hierarchy Explorer -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                
                <!-- Left Panel: Daftar Fakultas (4 cols) -->
                <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div>
                            <h2 class="text-sm font-black text-slate-900 uppercase tracking-wider">
                                Daftar Fakultas ({{ facultiesList.length }})
                            </h2>
                            <p class="text-[11px] text-slate-400 mt-0.5">Pilih untuk melihat prodi &amp; dosen</p>
                        </div>
                        <button
                            type="button"
                            @click="showAddFacultyModal = true"
                            class="text-xs font-bold text-red-600 hover:text-red-700 underline"
                        >
                            + Baru
                        </button>
                    </div>

                    <!-- Faculties List Navigation -->
                    <div class="space-y-2 max-h-[560px] overflow-y-auto pr-1">
                        <div
                            v-for="fac in facultiesList"
                            :key="fac"
                            @click="selectFaculty(fac)"
                            :class="[
                                'p-3.5 rounded-xl border text-left cursor-pointer transition select-none flex items-center justify-between group',
                                selectedFaculty === fac
                                    ? 'bg-red-700 text-white border-red-700 shadow-md ring-2 ring-red-700/20'
                                    : 'bg-slate-50/60 border-slate-200/80 text-slate-700 hover:bg-slate-100 hover:border-slate-300'
                            ]"
                        >
                            <div class="min-w-0 pr-2">
                                <p :class="['text-xs font-bold truncate leading-tight', selectedFaculty === fac ? 'text-white' : 'text-slate-900']">
                                    {{ fac }}
                                </p>
                                <div class="flex items-center gap-2 mt-1 text-[10px]">
                                    <span :class="selectedFaculty === fac ? 'text-red-200' : 'text-slate-500'">
                                        {{ (facultiesMap[fac] || []).length }} Prodi
                                    </span>
                                </div>
                            </div>
                            <span :class="['text-xs shrink-0 transition transform group-hover:translate-x-0.5', selectedFaculty === fac ? 'text-white' : 'text-slate-400']">
                                &rarr;
                            </span>
                        </div>
                    </div>

                    <!-- Inline Quick Add Faculty -->
                    <div class="pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showAddFacultyModal = true"
                            class="w-full py-2.5 px-3 rounded-xl border border-dashed border-slate-300 hover:border-red-600 text-slate-600 hover:text-red-700 font-bold text-xs transition flex items-center justify-center gap-2"
                        >
                            <span>➕</span>
                            <span>Tambah Fakultas Baru...</span>
                        </button>
                    </div>
                </div>

                <!-- Right Panel: Detail Fakultas Terpilih (8 cols) -->
                <div class="lg:col-span-8 space-y-6">
                    
                    <!-- Selected Faculty Hero Card -->
                    <div class="bg-gradient-to-r from-slate-900 via-slate-900 to-red-950 rounded-2xl p-6 text-white shadow-sm border border-slate-800">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <span class="px-2.5 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-red-600 text-white shadow-sm inline-block mb-2">
                                    Fakultas Terpilih
                                </span>
                                <h2 class="text-xl sm:text-2xl font-black text-white leading-tight">
                                    {{ selectedFaculty }}
                                </h2>
                                <p class="text-xs text-slate-300 mt-1">
                                    Menaungi {{ departmentsInSelectedFaculty.length }} Program Studi &bull; {{ lecturersInSelectedFaculty.length }} Dosen Pengampu Terdaftar
                                </p>
                            </div>
                            
                            <Link
                                :href="route('admin.users.index', { role: 'dosen' })"
                                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs backdrop-blur-sm border border-white/20 transition shrink-0"
                            >
                                <span>👨‍🏫</span>
                                <span>+ Tambah Dosen ke Fakultas Ini</span>
                            </Link>
                        </div>
                    </div>

                    <!-- 1. Program Studi Section -->
                    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider flex items-center gap-2">
                                    <span>📚</span>
                                    <span>Program Studi di {{ selectedFaculty }}</span>
                                </h3>
                                <p class="text-xs text-slate-400 mt-0.5">
                                    Klik salah satu prodi untuk menyaring tenaga pengajar di bawahnya.
                                </p>
                            </div>
                            <span class="text-xs font-bold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-lg">
                                Total: {{ departmentsInSelectedFaculty.length }} Prodi
                            </span>
                        </div>

                        <!-- Department Filter Pills -->
                        <div class="flex flex-wrap gap-2 pt-1">
                            <button
                                type="button"
                                @click="selectedDepartmentFilter = 'all'"
                                :class="[
                                    'px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer',
                                    selectedDepartmentFilter === 'all'
                                        ? 'bg-slate-900 text-white shadow-sm'
                                        : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                                ]"
                            >
                                Semua Prodi ({{ lecturersInSelectedFaculty.length }} Dosen)
                            </button>

                            <button
                                v-for="dept in departmentsInSelectedFaculty"
                                :key="dept"
                                type="button"
                                @click="selectedDepartmentFilter = dept"
                                :class="[
                                    'px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5',
                                    selectedDepartmentFilter === dept
                                        ? 'bg-red-700 text-white shadow-sm'
                                        : 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                                ]"
                            >
                                <span>{{ dept }}</span>
                                <span class="text-[10px] opacity-75">
                                    ({{ props.lecturers.filter(l => (l.department || '').toLowerCase() === dept.toLowerCase()).length }})
                                </span>
                            </button>
                        </div>

                        <!-- Add Department Form -->
                        <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                            <TextInput
                                type="text"
                                class="block w-full text-xs"
                                v-model="newDeptName"
                                placeholder="Ketik nama Program Studi baru untuk ditambahkan ke fakultas ini..."
                                @keyup.enter="submitAddDepartment"
                            />
                            <button
                                type="button"
                                @click="submitAddDepartment"
                                class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs uppercase tracking-wider transition shrink-0 cursor-pointer"
                            >
                                + Tambah Prodi
                            </button>
                        </div>
                    </div>

                    <!-- 2. Dosen Pengampu Section -->
                    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider flex items-center gap-2">
                                    <span>👨‍🏫</span>
                                    <span>Daftar Dosen Pengampu Terdaftar</span>
                                </h3>
                                <p class="text-xs text-slate-400 mt-0.5">
                                    Tenaga pengajar di <strong>{{ selectedFaculty }}</strong> {{ selectedDepartmentFilter !== 'all' ? `• Prodi: ${selectedDepartmentFilter}` : '' }}
                                </p>
                            </div>

                            <!-- Search Filter -->
                            <div class="w-full sm:w-64">
                                <TextInput
                                    type="text"
                                    class="block w-full text-xs"
                                    v-model="searchQuery"
                                    placeholder="Cari nama, NIDN, NIP dosen..."
                                />
                            </div>
                        </div>

                        <!-- Empty State -->
                        <div
                            v-if="filteredLecturers.length === 0"
                            class="py-12 px-4 rounded-xl border border-dashed border-slate-200 bg-slate-50 text-center space-y-3"
                        >
                            <span class="text-3xl block">👨‍🏫</span>
                            <p class="text-xs text-slate-600 font-medium">
                                Belum ada dosen yang terdaftar di program studi / fakultas ini.
                            </p>
                            <Link
                                :href="route('admin.users.index', { role: 'dosen' })"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-red-700 hover:bg-red-800 text-white font-bold text-xs transition"
                            >
                                <span>+ Daftarkan Dosen Baru Sekarang</span>
                            </Link>
                        </div>

                        <!-- Lecturers Grid -->
                        <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div
                                v-for="lec in filteredLecturers"
                                :key="lec.id"
                                class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 hover:bg-white hover:border-slate-300 hover:shadow-sm transition flex items-start gap-3.5"
                            >
                                <!-- Avatar -->
                                <div class="w-10 h-10 rounded-full bg-red-100 text-red-800 flex items-center justify-center font-bold text-xs shrink-0 overflow-hidden border border-red-200">
                                    <img
                                        v-if="lec.avatar"
                                        :src="lec.avatar"
                                        :alt="lec.name"
                                        class="w-full h-full object-cover"
                                    />
                                    <span v-else>{{ lec.name.charAt(0) }}</span>
                                </div>

                                <!-- Details -->
                                <div class="min-w-0 flex-1">
                                    <h4 class="text-xs font-bold text-slate-900 truncate" :title="lec.name">
                                        {{ lec.name }}
                                    </h4>
                                    <p class="text-[11px] text-red-700 font-mono mt-0.5 truncate">
                                        {{ lec.nidn ? `NIDN: ${lec.nidn}` : (lec.nip ? `NIP: ${lec.nip}` : 'Dosen UKRI') }}
                                    </p>
                                    <p class="text-[10px] text-slate-500 truncate mt-1">
                                        {{ lec.department || selectedFaculty }}
                                    </p>
                                    <div class="flex items-center gap-2 mt-2 pt-2 border-t border-slate-200/60">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Aktif SIAKAD
                                        </span>
                                        <span class="text-[10px] font-mono text-slate-400 truncate">
                                            {{ lec.email }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Tambah Fakultas Baru -->
        <Modal :show="showAddFacultyModal" @close="showAddFacultyModal = false" max-width="md">
            <div class="p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <h2 class="text-base font-black text-slate-900 flex items-center gap-2">
                        <span>🏛️</span>
                        <span>Tambah Fakultas Baru ke Sistem</span>
                    </h2>
                    <button
                        type="button"
                        @click="showAddFacultyModal = false"
                        class="text-slate-400 hover:text-slate-600 transition"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitAddFaculty" class="space-y-4">
                    <div>
                        <InputLabel value="Nama Fakultas Lengkap *" />
                        <TextInput
                            type="text"
                            class="mt-1 block w-full"
                            v-model="newFacultyName"
                            placeholder="Contoh: Fakultas Kedokteran & Kesehatan"
                            required
                            autofocus
                        />
                        <p class="text-[11px] text-slate-400 mt-1">
                            Fakultas yang ditambahkan akan otomatis muncul di seluruh dropdown formulir sistem.
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showAddFacultyModal = false"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2.5 rounded-xl bg-red-700 hover:bg-red-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm"
                        >
                            Simpan Fakultas
                        </button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
