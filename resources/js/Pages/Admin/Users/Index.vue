<script setup>
import { ref, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ role: 'all', search: '' }),
    },
    stats: {
        type: Object,
        required: true,
    },
    rolesList: {
        type: Array,
        required: true,
    },
    facultyDepartmentMap: {
        type: Object,
        default: () => ({}),
    },
    lecturersList: {
        type: Array,
        default: () => ([]),
    },
});

const searchQuery = ref(props.filters.search || '');
const currentRole = ref(props.filters.role || 'all');

// Master Data Fakultas & Prodi (Cascading Master Data)
const facultiesMap = ref({
    ...props.facultyDepartmentMap,
});

// Daftar nama fakultas
const facultiesList = computed(() => Object.keys(facultiesMap.value));

// Daftar seluruh dosen terdaftar
const allLecturers = computed(() => props.lecturersList || []);

// Input kustom Fakultas / Prodi baru di Modal Create
const isCustomFacultyCreate = ref(false);
const customFacultyInputCreate = ref('');
const isCustomDeptCreate = ref(false);
const customDeptInputCreate = ref('');

// Input kustom Fakultas / Prodi baru di Modal Edit
const isCustomFacultyEdit = ref(false);
const customFacultyInputEdit = ref('');
const isCustomDeptEdit = ref(false);
const customDeptInputEdit = ref('');

// Modal Master Data Explorer
const showMasterDataModal = ref(false);
const selectedMasterFaculty = ref(facultiesList.value[0] || 'Fakultas Sains dan Terapan (FAST)');
const newFacultyName = ref('');
const newDeptName = ref('');

const masterAvailableDepartments = computed(() => {
    return facultiesMap.value[selectedMasterFaculty.value] || [];
});

const masterLecturersInSelectedFaculty = computed(() => {
    return allLecturers.value.filter(l => (l.faculty || '').toLowerCase().includes((selectedMasterFaculty.value || '').toLowerCase()));
});

// Program studi tersedia untuk CreateForm sesuai Fakultas terpilih
const createAvailableDepartments = computed(() => {
    return facultiesMap.value[createForm.faculty] || [];
});

// Dosen tersedia untuk CreateForm sesuai Prodi / Fakultas
const createAvailableLecturers = computed(() => {
    if (!createForm.department) {
        return allLecturers.value;
    }
    const filtered = allLecturers.value.filter(l => l.department === createForm.department);
    return filtered.length > 0 ? filtered : allLecturers.value;
});

// Program studi tersedia untuk EditForm sesuai Fakultas terpilih
const editAvailableDepartments = computed(() => {
    return facultiesMap.value[editForm.faculty] || [];
});

// Handler Pemilihan Fakultas di Form Create
const handleCreateFacultyChange = (e) => {
    const val = e.target.value;
    if (val === '__add_new__') {
        isCustomFacultyCreate.value = true;
        customFacultyInputCreate.value = '';
        createForm.faculty = '';
        createForm.department = '';
    } else {
        isCustomFacultyCreate.value = false;
        createForm.faculty = val;
        const depts = facultiesMap.value[val] || [];
        createForm.department = depts.length > 0 ? depts[0] : '';
        isCustomDeptCreate.value = false;
    }
};

const saveCustomFacultyCreate = () => {
    const trimmed = customFacultyInputCreate.value.trim();
    if (!trimmed) return;
    if (!facultiesMap.value[trimmed]) {
        facultiesMap.value[trimmed] = [];
    }
    createForm.faculty = trimmed;
    isCustomFacultyCreate.value = false;
    isCustomDeptCreate.value = true;
    customDeptInputCreate.value = '';
};

// Handler Pemilihan Program Studi di Form Create
const handleCreateDeptChange = (e) => {
    const val = e.target.value;
    if (val === '__add_new__') {
        isCustomDeptCreate.value = true;
        customDeptInputCreate.value = '';
        createForm.department = '';
    } else {
        isCustomDeptCreate.value = false;
        createForm.department = val;
    }
};

const saveCustomDeptCreate = () => {
    const trimmed = customDeptInputCreate.value.trim();
    if (!trimmed) return;
    const currentFac = createForm.faculty;
    if (currentFac) {
        if (!facultiesMap.value[currentFac]) {
            facultiesMap.value[currentFac] = [];
        }
        if (!facultiesMap.value[currentFac].includes(trimmed)) {
            facultiesMap.value[currentFac].push(trimmed);
        }
    }
    createForm.department = trimmed;
    isCustomDeptCreate.value = false;
};

// Handler Pemilihan Fakultas di Form Edit
const handleEditFacultyChange = (e) => {
    const val = e.target.value;
    if (val === '__add_new__') {
        isCustomFacultyEdit.value = true;
        customFacultyInputEdit.value = '';
        editForm.faculty = '';
        editForm.department = '';
    } else {
        isCustomFacultyEdit.value = false;
        editForm.faculty = val;
        const depts = facultiesMap.value[val] || [];
        editForm.department = depts.length > 0 ? depts[0] : '';
        isCustomDeptEdit.value = false;
    }
};

const saveCustomFacultyEdit = () => {
    const trimmed = customFacultyInputEdit.value.trim();
    if (!trimmed) return;
    if (!facultiesMap.value[trimmed]) {
        facultiesMap.value[trimmed] = [];
    }
    editForm.faculty = trimmed;
    isCustomFacultyEdit.value = false;
    isCustomDeptEdit.value = true;
    customDeptInputEdit.value = '';
};

// Handler Pemilihan Program Studi di Form Edit
const handleEditDeptChange = (e) => {
    const val = e.target.value;
    if (val === '__add_new__') {
        isCustomDeptEdit.value = true;
        customDeptInputEdit.value = '';
        editForm.department = '';
    } else {
        isCustomDeptEdit.value = false;
        editForm.department = val;
    }
};

const saveCustomDeptEdit = () => {
    const trimmed = customDeptInputEdit.value.trim();
    if (!trimmed) return;
    const currentFac = editForm.faculty;
    if (currentFac) {
        if (!facultiesMap.value[currentFac]) {
            facultiesMap.value[currentFac] = [];
        }
        if (!facultiesMap.value[currentFac].includes(trimmed)) {
            facultiesMap.value[currentFac].push(trimmed);
        }
    }
    editForm.department = trimmed;
    isCustomDeptEdit.value = false;
};

// Tambah Fakultas / Prodi lewat Master Data Modal
const addMasterFaculty = () => {
    const trimmed = newFacultyName.value.trim();
    if (!trimmed) return;
    if (!facultiesMap.value[trimmed]) {
        facultiesMap.value[trimmed] = [];
    }
    selectedMasterFaculty.value = trimmed;
    newFacultyName.value = '';
};

const addMasterDept = () => {
    const trimmed = newDeptName.value.trim();
    if (!trimmed || !selectedMasterFaculty.value) return;
    if (!facultiesMap.value[selectedMasterFaculty.value]) {
        facultiesMap.value[selectedMasterFaculty.value] = [];
    }
    if (!facultiesMap.value[selectedMasterFaculty.value].includes(trimmed)) {
        facultiesMap.value[selectedMasterFaculty.value].push(trimmed);
    }
    newDeptName.value = '';
};

const openMasterDataModal = () => {
    if (!selectedMasterFaculty.value && facultiesList.value.length > 0) {
        selectedMasterFaculty.value = facultiesList.value[0];
    }
    showMasterDataModal.value = true;
};

const quickAddLecturerForFaculty = (faculty, dept) => {
    showMasterDataModal.value = false;
    createForm.reset();
    createForm.role = 'dosen';
    applyRoleDefaults(createForm, 'dosen');
    createForm.faculty = faculty;
    createForm.department = dept || (facultiesMap.value[faculty]?.[0] || '');
    showCreateModal.value = true;
};

const handleSearch = () => {
    router.get(
        route('admin.users.index'),
        {
            role: currentRole.value,
            search: searchQuery.value,
        },
        { preserveState: true, replace: true }
    );
};

const filterByRole = (role) => {
    currentRole.value = role;
    router.get(
        route('admin.users.index'),
        {
            role: role,
            search: searchQuery.value,
        },
        { preserveState: true, replace: true }
    );
};

// Modals State
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const userToEdit = ref(null);
const userToDelete = ref(null);

// Form Create
const createForm = useForm({
    name: '',
    email: '',
    role: 'mahasiswa',
    npm: '',
    nip: '',
    nidn: '',
    faculty: 'Fakultas Sains dan Terapan (FAST)',
    department: 'Teknik Informatika (S1)',
    academic_title: '',
    bio: '',
    siakad_status: 'Terverifikasi Aktif (KRS SIAKAD)',
    phone: '',
    password: 'password',
});

// Form Edit
const editForm = useForm({
    id: null,
    name: '',
    email: '',
    role: 'mahasiswa',
    npm: '',
    nip: '',
    nidn: '',
    faculty: '',
    department: '',
    academic_title: '',
    bio: '',
    siakad_status: '',
    phone: '',
    password: '',
});

const applyRoleDefaults = (form, role) => {
    if (role === 'mahasiswa') {
        form.faculty = form.faculty || 'Fakultas Sains dan Terapan (FAST)';
        form.department = form.department || 'Teknik Informatika (S1)';
        form.siakad_status = 'Terverifikasi Aktif (KRS SIAKAD)';
        form.nip = '';
        form.nidn = '';
        form.academic_title = '';
    } else if (role === 'dosen') {
        form.faculty = form.faculty || 'Fakultas Sains dan Terapan (FAST)';
        form.department = form.department || 'Teknik Informatika (S1)';
        form.academic_title = form.academic_title || 'M.T.';
        form.siakad_status = 'Dosen Tetap Terverifikasi (SIAKAD)';
        form.npm = '';
    } else if (role === 'tu') {
        form.faculty = 'Fakultas Sains dan Terapan (FAST)';
        form.department = 'Tata Usaha & Pelayanan Perkuliahan';
        form.academic_title = 'Pengadministrasi Akademik & Kemahasiswaan';
        form.siakad_status = 'Staf TU Aktif (SSO SIAKAD UKRI)';
        form.npm = '';
        form.nidn = '';
    } else if (role === 'akademik') {
        form.faculty = 'Biro Administrasi Akademik & Kemahasiswaan (BAAK)';
        form.department = 'Layanan Akademik & Roster Perkuliahan';
        form.academic_title = 'Pengelola Administrasi Akademik';
        form.siakad_status = 'Staf BAAK Aktif (SSO SIAKAD UKRI)';
        form.npm = '';
        form.nidn = '';
    } else if (role === 'superadmin' || role === 'admin') {
        form.faculty = 'Pusat Data dan Informasi (PUSDATIN)';
        form.department = 'Tata Kelola Sistem Digital & Keamanan';
        form.academic_title = 'Super Administrator / Ahli Utama';
        form.siakad_status = 'Super Administrator (SSO SIAKAD UKRI)';
        form.npm = '';
        form.nidn = '';
    }
};

const handleCreateRoleChange = () => {
    applyRoleDefaults(createForm, createForm.role);
    isCustomFacultyCreate.value = false;
    isCustomDeptCreate.value = false;
};

const handleEditRoleChange = () => {
    applyRoleDefaults(editForm, editForm.role);
    isCustomFacultyEdit.value = false;
    isCustomDeptEdit.value = false;
};

const openCreateModal = () => {
    createForm.reset();
    createForm.role = currentRole.value !== 'all' ? currentRole.value : 'mahasiswa';
    applyRoleDefaults(createForm, createForm.role);
    isCustomFacultyCreate.value = false;
    isCustomDeptCreate.value = false;
    showCreateModal.value = true;
};

const submitCreate = () => {
    createForm.post(route('admin.users.store'), {
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
        },
    });
};

const openEditModal = (user) => {
    userToEdit.value = user;
    editForm.id = user.id;
    editForm.name = user.name;
    editForm.email = user.email;
    editForm.role = user.role === 'admin' ? 'superadmin' : user.role;
    editForm.npm = user.npm || '';
    editForm.nip = user.nip || '';
    editForm.nidn = user.nidn || '';
    editForm.faculty = user.faculty || '';
    editForm.department = user.department || '';
    editForm.academic_title = user.academic_title || '';
    editForm.bio = user.bio || '';
    editForm.siakad_status = user.siakad_status || '';
    editForm.phone = user.phone || '';
    editForm.password = '';
    isCustomFacultyEdit.value = false;
    isCustomDeptEdit.value = false;
    showEditModal.value = true;
};

const submitEdit = () => {
    editForm.put(route('admin.users.update', editForm.id), {
        onSuccess: () => {
            showEditModal.value = false;
            editForm.reset();
        },
    });
};

const openDeleteModal = (user) => {
    userToDelete.value = user;
    showDeleteModal.value = true;
};

const confirmDelete = () => {
    if (!userToDelete.value) return;
    router.delete(route('admin.users.destroy', userToDelete.value.id), {
        onSuccess: () => {
            showDeleteModal.value = false;
            userToDelete.value = null;
        },
    });
};

const getRoleBadgeClasses = (role) => {
    switch (role) {
        case 'superadmin':
        case 'admin':
            return 'bg-purple-100 text-purple-900 border-purple-300';
        case 'akademik':
            return 'bg-sky-100 text-sky-900 border-sky-300';
        case 'tu':
            return 'bg-emerald-100 text-emerald-900 border-emerald-300';
        case 'dosen':
        case 'lecturer':
            return 'bg-red-100 text-red-900 border-red-300';
        case 'mahasiswa':
        default:
            return 'bg-indigo-100 text-indigo-900 border-indigo-300';
    }
};

const getRoleLabel = (role) => {
    switch (role) {
        case 'superadmin':
        case 'admin':
            return 'Super Admin';
        case 'akademik':
            return 'Akademik (BAAK)';
        case 'tu':
            return 'Tata Usaha (TU)';
        case 'dosen':
        case 'lecturer':
            return 'Dosen';
        case 'mahasiswa':
        default:
            return 'Mahasiswa';
    }
};
</script>

<template>
    <Head title="Manajemen 5 Role Civitas LMS UKRI" />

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
                                5 Hak Akses Peran
                            </span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-3">
                            <span>👥</span>
                            <span>Manajemen Pengguna &amp; 5 Role LMS</span>
                        </h1>
                        <p class="text-xs text-slate-500 max-w-2xl leading-relaxed">
                            Kelola seluruh civitas akademika UKRI yang terbagi dalam 5 peran utama: <strong>Mahasiswa</strong>, <strong>Dosen</strong>, <strong>Tata Usaha (TU)</strong>, <strong>Bagian Akademik (BAAK)</strong>, dan <strong>Super Admin</strong>.
                        </p>
                    </div>

                    <!-- Action Button -->
                    <div class="flex items-center gap-3 shrink-0 flex-wrap">
                        <Link
                            :href="route('admin.institutions.index')"
                            class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs uppercase tracking-wider transition shadow-sm cursor-pointer border border-slate-200"
                        >
                            <span>🏛️</span>
                            <span>Master Fakultas, Prodi &amp; Dosen</span>
                        </Link>

                        <button
                            type="button"
                            @click="openCreateModal"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-red-700 hover:bg-red-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Tambah Pengguna</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- 5 Role Summary Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
                <!-- Total -->
                <div
                    @click="filterByRole('all')"
                    :class="[
                        'p-4 rounded-xl border transition cursor-pointer select-none',
                        currentRole === 'all' ? 'bg-slate-900 text-white border-slate-900 shadow-md ring-2 ring-slate-900/20' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                    ]"
                >
                    <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider mb-1">
                        <span>Total Civitas</span>
                        <span>🌐</span>
                    </div>
                    <div class="text-2xl font-black">{{ stats.total }}</div>
                    <p :class="['text-[10px] mt-1', currentRole === 'all' ? 'text-slate-300' : 'text-slate-500']">Semua Pengguna</p>
                </div>

                <!-- Mahasiswa -->
                <div
                    @click="filterByRole('mahasiswa')"
                    :class="[
                        'p-4 rounded-xl border transition cursor-pointer select-none',
                        currentRole === 'mahasiswa' ? 'bg-indigo-600 text-white border-indigo-600 shadow-md ring-2 ring-indigo-600/20' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                    ]"
                >
                    <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider mb-1">
                        <span>Mahasiswa</span>
                        <span>🎓</span>
                    </div>
                    <div class="text-2xl font-black">{{ stats.mahasiswa }}</div>
                    <p :class="['text-[10px] mt-1', currentRole === 'mahasiswa' ? 'text-indigo-100' : 'text-slate-500']">Peserta Kuliah</p>
                </div>

                <!-- Dosen -->
                <div
                    @click="filterByRole('dosen')"
                    :class="[
                        'p-4 rounded-xl border transition cursor-pointer select-none',
                        currentRole === 'dosen' ? 'bg-red-700 text-white border-red-700 shadow-md ring-2 ring-red-700/20' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                    ]"
                >
                    <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider mb-1">
                        <span>Dosen</span>
                        <span>👨‍🏫</span>
                    </div>
                    <div class="text-2xl font-black">{{ stats.dosen }}</div>
                    <p :class="['text-[10px] mt-1', currentRole === 'dosen' ? 'text-red-100' : 'text-slate-500']">Tenaga Pendidik</p>
                </div>

                <!-- TU -->
                <div
                    @click="filterByRole('tu')"
                    :class="[
                        'p-4 rounded-xl border transition cursor-pointer select-none',
                        currentRole === 'tu' ? 'bg-emerald-600 text-white border-emerald-600 shadow-md ring-2 ring-emerald-600/20' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                    ]"
                >
                    <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider mb-1">
                        <span>Tata Usaha</span>
                        <span>📋</span>
                    </div>
                    <div class="text-2xl font-black">{{ stats.tu }}</div>
                    <p :class="['text-[10px] mt-1', currentRole === 'tu' ? 'text-emerald-100' : 'text-slate-500']">TU Fakultas/Prodi</p>
                </div>

                <!-- Akademik -->
                <div
                    @click="filterByRole('akademik')"
                    :class="[
                        'p-4 rounded-xl border transition cursor-pointer select-none',
                        currentRole === 'akademik' ? 'bg-sky-600 text-white border-sky-600 shadow-md ring-2 ring-sky-600/20' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                    ]"
                >
                    <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider mb-1">
                        <span>Akademik</span>
                        <span>🏛️</span>
                    </div>
                    <div class="text-2xl font-black">{{ stats.akademik }}</div>
                    <p :class="['text-[10px] mt-1', currentRole === 'akademik' ? 'text-sky-100' : 'text-slate-500']">BAAK UKRI</p>
                </div>

                <!-- Superadmin -->
                <div
                    @click="filterByRole('superadmin')"
                    :class="[
                        'p-4 rounded-xl border transition cursor-pointer select-none',
                        currentRole === 'superadmin' ? 'bg-purple-700 text-white border-purple-700 shadow-md ring-2 ring-purple-700/20' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                    ]"
                >
                    <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider mb-1">
                        <span>Super Admin</span>
                        <span>🛡️</span>
                    </div>
                    <div class="text-2xl font-black">{{ stats.superadmin }}</div>
                    <p :class="['text-[10px] mt-1', currentRole === 'superadmin' ? 'text-purple-100' : 'text-slate-500']">Akses Penuh</p>
                </div>
            </div>

            <!-- Filters & Search Toolbar -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <!-- Search Input -->
                    <div class="relative w-full sm:w-96">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input
                            type="text"
                            v-model="searchQuery"
                            @keyup.enter="handleSearch"
                            placeholder="Cari Nama, Email, NPM, atau NIP..."
                            class="block w-full rounded-xl border border-slate-300 pl-10 pr-4 py-2 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-red-600 focus:ring-2 focus:ring-red-600/20 transition"
                        />
                    </div>

                    <!-- Role Filter Tabs -->
                    <div class="flex items-center gap-1.5 overflow-x-auto w-full sm:w-auto pb-1 sm:pb-0">
                        <button
                            type="button"
                            @click="filterByRole('all')"
                            :class="[
                                'px-3 py-1.5 rounded-lg text-xs font-bold transition whitespace-nowrap cursor-pointer',
                                currentRole === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            ]"
                        >
                            Semua ({{ stats.total }})
                        </button>
                        <button
                            type="button"
                            @click="filterByRole('mahasiswa')"
                            :class="[
                                'px-3 py-1.5 rounded-lg text-xs font-bold transition whitespace-nowrap cursor-pointer',
                                currentRole === 'mahasiswa' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            ]"
                        >
                            Mahasiswa
                        </button>
                        <button
                            type="button"
                            @click="filterByRole('dosen')"
                            :class="[
                                'px-3 py-1.5 rounded-lg text-xs font-bold transition whitespace-nowrap cursor-pointer',
                                currentRole === 'dosen' ? 'bg-red-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            ]"
                        >
                            Dosen
                        </button>
                        <button
                            type="button"
                            @click="filterByRole('tu')"
                            :class="[
                                'px-3 py-1.5 rounded-lg text-xs font-bold transition whitespace-nowrap cursor-pointer',
                                currentRole === 'tu' ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            ]"
                        >
                            TU
                        </button>
                        <button
                            type="button"
                            @click="filterByRole('akademik')"
                            :class="[
                                'px-3 py-1.5 rounded-lg text-xs font-bold transition whitespace-nowrap cursor-pointer',
                                currentRole === 'akademik' ? 'bg-sky-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            ]"
                        >
                            Akademik
                        </button>
                        <button
                            type="button"
                            @click="filterByRole('superadmin')"
                            :class="[
                                'px-3 py-1.5 rounded-lg text-xs font-bold transition whitespace-nowrap cursor-pointer',
                                currentRole === 'superadmin' ? 'bg-purple-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            ]"
                        >
                            Super Admin
                        </button>
                    </div>
                </div>

                <!-- Table of Users -->
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-600 border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Pengguna</th>
                                <th class="py-3 px-4">Role Hak Akses</th>
                                <th class="py-3 px-4">Nomor Induk (NPM/NIP)</th>
                                <th class="py-3 px-4">Unit / Program Studi</th>
                                <th class="py-3 px-4">Status SIAKAD</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="users.data.length === 0">
                                <td colspan="6" class="py-12 text-center text-slate-500">
                                    Tidak ada data pengguna ditemukan dengan kriteria pencarian ini.
                                </td>
                            </tr>
                            <tr
                                v-for="user in users.data"
                                :key="user.id"
                                class="hover:bg-slate-50/80 transition"
                            >
                                <!-- Name & Email -->
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-slate-200 flex items-center justify-center font-bold text-slate-700 shrink-0 text-xs overflow-hidden">
                                            <img
                                                v-if="user.avatar"
                                                :src="user.avatar"
                                                :alt="user.name"
                                                class="w-full h-full object-cover"
                                            />
                                            <span v-else>{{ user.name.charAt(0) }}</span>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-bold text-slate-900 truncate">{{ user.name }}</p>
                                            <p class="text-[11px] font-mono text-slate-500 truncate">{{ user.email }}</p>
                                        </div>
                                    </div>
                                </td>

                                <!-- Role Badge -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-bold border',
                                            getRoleBadgeClasses(user.role)
                                        ]"
                                    >
                                        <span>{{ getRoleLabel(user.role) }}</span>
                                    </span>
                                </td>

                                <!-- NPM / NIP -->
                                <td class="py-3.5 px-4 font-mono text-slate-700 whitespace-nowrap">
                                    <span v-if="user.npm">NPM: {{ user.npm }}</span>
                                    <span v-else-if="user.nip">NIP: {{ user.nip }}</span>
                                    <span v-else-if="user.nidn">NIDN: {{ user.nidn }}</span>
                                    <span v-else class="text-slate-400">-</span>
                                </td>

                                <!-- Unit / Department -->
                                <td class="py-3.5 px-4 text-slate-600">
                                    <div class="truncate max-w-[200px]" :title="user.department || user.faculty || '-'">
                                        <p class="font-medium text-slate-800 truncate">{{ user.department || '-' }}</p>
                                        <p class="text-[10px] text-slate-400 truncate">{{ user.faculty || '-' }}</p>
                                    </div>
                                </td>

                                <!-- Status SIAKAD -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>{{ user.siakad_status || 'Aktif' }}</span>
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                    <button
                                        type="button"
                                        @click="openEditModal(user)"
                                        class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer"
                                        title="Edit Pengguna & Ubah Role"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        @click="openDeleteModal(user)"
                                        class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-bold text-xs transition cursor-pointer"
                                        title="Hapus Pengguna"
                                    >
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Links -->
                <div v-if="users.links && users.links.length > 3" class="flex items-center justify-between pt-2">
                    <p class="text-xs text-slate-500">
                        Menampilkan {{ users.from || 0 }} - {{ users.to || 0 }} dari total {{ users.total }} pengguna
                    </p>
                    <div class="flex items-center gap-1">
                        <Link
                            v-for="(link, i) in users.links"
                            :key="i"
                            :href="link.url || '#'"
                            :class="[
                                'px-3 py-1.5 rounded-lg text-xs font-bold transition',
                                link.active ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200',
                                !link.url ? 'opacity-40 cursor-not-allowed pointer-events-none' : ''
                            ]"
                            v-html="link.label"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- Create User Modal -->
        <Modal :show="showCreateModal" @close="showCreateModal = false" max-width="2xl">
            <div class="p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h2 class="text-base font-black text-slate-900">
                            Tambah Pengguna Baru
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Formulir otomatis disesuaikan berdasarkan peran civitas akademika yang dipilih.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showCreateModal = false"
                        class="text-slate-400 hover:text-slate-600 transition"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitCreate" class="space-y-4">
                    <!-- Error Alert Banner -->
                    <div v-if="createForm.hasErrors" class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs">
                        <div class="font-bold flex items-center gap-1.5 mb-1 text-red-900">
                            <span>⚠️ Gagal menyimpan pengguna. Silakan periksa kolom berikut:</span>
                        </div>
                        <ul class="list-disc list-inside space-y-0.5 text-[11px] text-red-700">
                            <li v-for="(err, field) in createForm.errors" :key="field">{{ err }}</li>
                        </ul>
                    </div>

                    <!-- 1. Role Selector (The 5 Roles) -->
                    <div>
                        <InputLabel for="create-role" value="Pilih Role / Hak Akses *" />
                        <select
                            id="create-role"
                            v-model="createForm.role"
                            @change="handleCreateRoleChange"
                            class="mt-1 block w-full rounded-xl border border-slate-300 py-2.5 px-3 text-xs sm:text-sm text-slate-900 font-bold focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                            required
                        >
                            <option value="mahasiswa">🎓 1. Mahasiswa (Akses Portal Mahasiswa, KRS, Materi, Tugas)</option>
                            <option value="dosen">👨‍🏫 2. Dosen (Modul Pengampu, 16 Sesi RPS, Tugas, Buku Nilai)</option>
                            <option value="tu">📋 3. Tata Usaha (TU Fakultas, Jadwal SIAKAD, Roster Mahasiswa)</option>
                            <option value="akademik">🏛️ 4. Bagian Akademik (BAAK, Monitoring 16 Sesi, Nilai, SIAKAD)</option>
                            <option value="superadmin">🛡️ 5. Super Admin (Akses Penuh Seluruh Sistem &amp; Role)</option>
                        </select>
                        <InputError class="mt-1" :message="createForm.errors.role" />
                    </div>

                    <!-- Role Info Card Banner -->
                    <div
                        :class="[
                            'p-3.5 rounded-xl border flex items-start gap-3 transition-colors',
                            createForm.role === 'mahasiswa' ? 'bg-indigo-50/70 border-indigo-200 text-indigo-950' :
                            createForm.role === 'dosen' ? 'bg-red-50/70 border-red-200 text-red-950' :
                            createForm.role === 'tu' ? 'bg-emerald-50/70 border-emerald-200 text-emerald-950' :
                            createForm.role === 'akademik' ? 'bg-sky-50/70 border-sky-200 text-sky-950' :
                            'bg-purple-50/70 border-purple-200 text-purple-950'
                        ]"
                    >
                        <span class="text-xl shrink-0">
                            {{
                                createForm.role === 'mahasiswa' ? '🎓' :
                                createForm.role === 'dosen' ? '👨‍🏫' :
                                createForm.role === 'tu' ? '📋' :
                                createForm.role === 'akademik' ? '🏛️' : '🛡️'
                            }}
                        </span>
                        <div class="text-xs">
                            <p class="font-bold">
                                {{
                                    createForm.role === 'mahasiswa' ? 'Formulir Data Mahasiswa' :
                                    createForm.role === 'dosen' ? 'Formulir Data Dosen Pengampu' :
                                    createForm.role === 'tu' ? 'Formulir Data Staf Tata Usaha (TU Fakultas)' :
                                    createForm.role === 'akademik' ? 'Formulir Data Staf Bagian Akademik (BAAK)' :
                                    'Formulir Data Super Administrator Sistem'
                                }}
                            </p>
                            <p class="mt-0.5 opacity-90 leading-relaxed text-[11px]">
                                {{
                                    createForm.role === 'mahasiswa' ? 'Isi NPM dan data program studi mahasiswa untuk keperluan sinkronisasi KRS dan ruang penyerahan tugas.' :
                                    createForm.role === 'dosen' ? 'Isi NIDN Dikti, NIP, serta homebase dosen untuk pengelolaan 16 sesi perkuliahan dan entri nilai SIAKAD.' :
                                    createForm.role === 'tu' ? 'Isi NIP dan unit TU fakultas untuk penugasan pengaturan jadwal ruangan SIAKAD dan pendaftaran roster mahasiswa.' :
                                    createForm.role === 'akademik' ? 'Isi data staf BAAK untuk monitoring 16 pertemuan universitas, sinkronisasi log nilai, dan validasi kelulusan.' :
                                    'Super Administrator memiliki wewenang tertinggi untuk mengatur konfigurasi seluruh modul, manajemen pengguna, dan hak akses.'
                                }}
                            </p>
                        </div>
                    </div>

                    <!-- 2. Data Umum (Nama & Email) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <InputLabel for="create-name" value="Nama Lengkap *" />
                            <TextInput
                                id="create-name"
                                type="text"
                                class="mt-1 block w-full"
                                v-model="createForm.name"
                                :placeholder="createForm.role === 'dosen' ? 'Dr. Ir. Ahmad Fauzi, M.T.' : 'Nama Lengkap Civitas'"
                                required
                            />
                            <InputError class="mt-1" :message="createForm.errors.name" />
                        </div>
                        <div>
                            <InputLabel for="create-email" value="Alamat Email Akun *" />
                            <TextInput
                                id="create-email"
                                type="email"
                                class="mt-1 block w-full"
                                v-model="createForm.email"
                                :placeholder="createForm.role === 'mahasiswa' ? 'npm@mhs.ukri.ac.id' : 'nama@ukri.ac.id'"
                                required
                            />
                            <InputError class="mt-1" :message="createForm.errors.email" />
                        </div>
                    </div>

                    <!-- 3. Field Khusus MAHASISWA -->
                    <div v-if="createForm.role === 'mahasiswa'" class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                        <div class="flex items-center gap-2 text-indigo-900 font-bold text-xs uppercase tracking-wider">
                            <span>🎓 Data Akademik Mahasiswa</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <InputLabel for="create-npm" value="NPM (Nomor Pokok Mahasiswa) *" />
                                <TextInput
                                    id="create-npm"
                                    type="text"
                                    class="mt-1 block w-full font-mono font-bold"
                                    v-model="createForm.npm"
                                    placeholder="Contoh: 2210631170099"
                                    required
                                />
                                <InputError class="mt-1" :message="createForm.errors.npm" />
                            </div>
                            <div>
                                <InputLabel for="create-phone-mhs" value="No. WhatsApp / HP Mahasiswa" />
                                <TextInput
                                    id="create-phone-mhs"
                                    type="text"
                                    class="mt-1 block w-full font-mono"
                                    v-model="createForm.phone"
                                    placeholder="+62 812-xxxx-xxxx"
                                />
                            </div>

                            <!-- Cascading Dropdown Fakultas Mahasiswa -->
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <InputLabel value="Fakultas Mahasiswa *" />
                                    <button
                                        v-if="!isCustomFacultyCreate"
                                        type="button"
                                        @click="isCustomFacultyCreate = true; customFacultyInputCreate = '';"
                                        class="text-[10px] font-bold text-red-600 hover:text-red-700 underline"
                                    >
                                        + Tambah Fakultas Baru
                                    </button>
                                </div>
                                <div v-if="!isCustomFacultyCreate">
                                    <select
                                        :value="createForm.faculty"
                                        @change="handleCreateFacultyChange"
                                        class="block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                        required
                                    >
                                        <option value="" disabled>-- Pilih Fakultas --</option>
                                        <option v-for="fac in facultiesList" :key="fac" :value="fac">
                                            {{ fac }}
                                        </option>
                                        <option value="__add_new__" class="font-bold text-red-600">
                                            ➕ + Tambah Fakultas Baru...
                                        </option>
                                    </select>
                                </div>
                                <div v-else class="flex items-center gap-1.5 mt-1">
                                    <TextInput
                                        type="text"
                                        class="block w-full text-xs"
                                        v-model="customFacultyInputCreate"
                                        placeholder="Ketik nama fakultas baru..."
                                        autofocus
                                    />
                                    <button
                                        type="button"
                                        @click="saveCustomFacultyCreate"
                                        class="px-2.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shrink-0 cursor-pointer"
                                    >
                                        Simpan
                                    </button>
                                    <button
                                        type="button"
                                        @click="isCustomFacultyCreate = false"
                                        class="px-2 py-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs shrink-0 cursor-pointer"
                                    >
                                        Batal
                                    </button>
                                </div>
                            </div>

                            <!-- Cascading Dropdown Program Studi Mahasiswa (Otomatis Filter sesuai Fakultas) -->
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <InputLabel value="Program Studi (Prodi) *" />
                                    <button
                                        v-if="!isCustomDeptCreate"
                                        type="button"
                                        @click="isCustomDeptCreate = true; customDeptInputCreate = '';"
                                        class="text-[10px] font-bold text-red-600 hover:text-red-700 underline"
                                    >
                                        + Tambah Prodi Baru
                                    </button>
                                </div>
                                <div v-if="!isCustomDeptCreate">
                                    <select
                                        :value="createForm.department"
                                        @change="handleCreateDeptChange"
                                        class="block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                        required
                                    >
                                        <option value="" disabled>-- Pilih Program Studi --</option>
                                        <option v-for="dept in createAvailableDepartments" :key="dept" :value="dept">
                                            {{ dept }}
                                        </option>
                                        <option value="__add_new__" class="font-bold text-red-600">
                                            ➕ + Tambah Prodi Baru...
                                        </option>
                                    </select>
                                </div>
                                <div v-else class="flex items-center gap-1.5 mt-1">
                                    <TextInput
                                        type="text"
                                        class="block w-full text-xs"
                                        v-model="customDeptInputCreate"
                                        placeholder="Ketik nama prodi baru..."
                                        autofocus
                                    />
                                    <button
                                        type="button"
                                        @click="saveCustomDeptCreate"
                                        class="px-2.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shrink-0 cursor-pointer"
                                    >
                                        Simpan
                                    </button>
                                    <button
                                        type="button"
                                        @click="isCustomDeptCreate = false"
                                        class="px-2 py-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs shrink-0 cursor-pointer"
                                    >
                                        Batal
                                    </button>
                                </div>
                            </div>

                            <!-- Dropdown Dosen Pembimbing Akademik / DPA (Pilih dari List Dosen Terdaftar) -->
                            <div class="sm:col-span-2">
                                <div class="flex items-center justify-between mb-1">
                                    <InputLabel value="Dosen Wali / Pembimbing Akademik (DPA)" />
                                    <button
                                        type="button"
                                        @click="quickAddLecturerForFaculty(createForm.faculty, createForm.department)"
                                        class="text-[10px] font-bold text-red-600 hover:text-red-700 underline"
                                    >
                                        + Dosen Belum Ada? Tambah Dosen Baru
                                    </button>
                                </div>
                                <select
                                    class="block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                >
                                    <option value="">-- Pilih Dosen Wali (Opsional) --</option>
                                    <option v-for="lec in createAvailableLecturers" :key="lec.id" :value="lec.id">
                                        {{ lec.name }} {{ lec.nidn ? `(NIDN: ${lec.nidn})` : '' }} - {{ lec.department || lec.faculty }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Field Khusus DOSEN -->
                    <div v-else-if="createForm.role === 'dosen'" class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                        <div class="flex items-center gap-2 text-red-900 font-bold text-xs uppercase tracking-wider">
                            <span>👨‍🏫 Identitas &amp; Homebase Dosen Pengampu</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <InputLabel for="create-nidn" value="NIDN (Nomor Induk Dosen)" />
                                <TextInput
                                    id="create-nidn"
                                    type="text"
                                    class="mt-1 block w-full font-mono font-bold"
                                    v-model="createForm.nidn"
                                    placeholder="0412038501"
                                />
                                <InputError class="mt-1" :message="createForm.errors.nidn" />
                            </div>
                            <div>
                                <InputLabel for="create-nip-dosen" value="NIP Pegawai Dosen" />
                                <TextInput
                                    id="create-nip-dosen"
                                    type="text"
                                    class="mt-1 block w-full font-mono"
                                    v-model="createForm.nip"
                                    placeholder="198503122010121002"
                                />
                                <InputError class="mt-1" :message="createForm.errors.nip" />
                            </div>
                            <div>
                                <InputLabel for="create-title-dosen" value="Gelar Akademik" />
                                <TextInput
                                    id="create-title-dosen"
                                    type="text"
                                    class="mt-1 block w-full"
                                    v-model="createForm.academic_title"
                                    placeholder="Contoh: M.T. / Dr."
                                />
                                <InputError class="mt-1" :message="createForm.errors.academic_title" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <!-- Dropdown Homebase Fakultas Dosen -->
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <InputLabel value="Homebase Fakultas *" />
                                    <button
                                        v-if="!isCustomFacultyCreate"
                                        type="button"
                                        @click="isCustomFacultyCreate = true; customFacultyInputCreate = '';"
                                        class="text-[10px] font-bold text-red-600 hover:text-red-700 underline"
                                    >
                                        + Tambah Baru
                                    </button>
                                </div>
                                <div v-if="!isCustomFacultyCreate">
                                    <select
                                        :value="createForm.faculty"
                                        @change="handleCreateFacultyChange"
                                        class="block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                        required
                                    >
                                        <option value="" disabled>-- Pilih Homebase Fakultas --</option>
                                        <option v-for="fac in facultiesList" :key="fac" :value="fac">
                                            {{ fac }}
                                        </option>
                                        <option value="__add_new__" class="font-bold text-red-600">
                                            ➕ + Tambah Fakultas Baru...
                                        </option>
                                    </select>
                                </div>
                                <div v-else class="flex items-center gap-1.5 mt-1">
                                    <TextInput
                                        type="text"
                                        class="block w-full text-xs"
                                        v-model="customFacultyInputCreate"
                                        placeholder="Ketik nama fakultas baru..."
                                        autofocus
                                    />
                                    <button
                                        type="button"
                                        @click="saveCustomFacultyCreate"
                                        class="px-2.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shrink-0 cursor-pointer"
                                    >
                                        Simpan
                                    </button>
                                    <button
                                        type="button"
                                        @click="isCustomFacultyCreate = false"
                                        class="px-2 py-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs shrink-0 cursor-pointer"
                                    >
                                        Batal
                                    </button>
                                </div>
                            </div>

                            <!-- Dropdown Homebase Program Studi Dosen (Cascading) -->
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <InputLabel value="Homebase Program Studi *" />
                                    <button
                                        v-if="!isCustomDeptCreate"
                                        type="button"
                                        @click="isCustomDeptCreate = true; customDeptInputCreate = '';"
                                        class="text-[10px] font-bold text-red-600 hover:text-red-700 underline"
                                    >
                                        + Tambah Baru
                                    </button>
                                </div>
                                <div v-if="!isCustomDeptCreate">
                                    <select
                                        :value="createForm.department"
                                        @change="handleCreateDeptChange"
                                        class="block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                        required
                                    >
                                        <option value="" disabled>-- Pilih Program Studi --</option>
                                        <option v-for="dept in createAvailableDepartments" :key="dept" :value="dept">
                                            {{ dept }}
                                        </option>
                                        <option value="__add_new__" class="font-bold text-red-600">
                                            ➕ + Tambah Prodi Baru...
                                        </option>
                                    </select>
                                </div>
                                <div v-else class="flex items-center gap-1.5 mt-1">
                                    <TextInput
                                        type="text"
                                        class="block w-full text-xs"
                                        v-model="customDeptInputCreate"
                                        placeholder="Ketik nama prodi baru..."
                                        autofocus
                                    />
                                    <button
                                        type="button"
                                        @click="saveCustomDeptCreate"
                                        class="px-2.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shrink-0 cursor-pointer"
                                    >
                                        Simpan
                                    </button>
                                    <button
                                        type="button"
                                        @click="isCustomDeptCreate = false"
                                        class="px-2 py-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs shrink-0 cursor-pointer"
                                    >
                                        Batal
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div>
                            <InputLabel for="create-bio-dosen" value="Bidang Keahlian / Riset Perkuliahan" />
                            <TextInput
                                id="create-bio-dosen"
                                type="text"
                                class="mt-1 block w-full"
                                v-model="createForm.bio"
                                placeholder="Contoh: Rekayasa Perangkat Lunak, Arsitektur Terdistribusi, Cyber Security"
                            />
                        </div>
                    </div>

                    <!-- 5. Field Khusus TATA USAHA (TU) -->
                    <div v-else-if="createForm.role === 'tu'" class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                        <div class="flex items-center gap-2 text-emerald-900 font-bold text-xs uppercase tracking-wider">
                            <span>📋 Penugasan Staf Tata Usaha Fakultas</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <InputLabel for="create-nip-tu" value="NIP Pegawai TU" />
                                <TextInput
                                    id="create-nip-tu"
                                    type="text"
                                    class="mt-1 block w-full font-mono font-bold"
                                    v-model="createForm.nip"
                                    placeholder="199008202015041002"
                                />
                                <InputError class="mt-1" :message="createForm.errors.nip" />
                            </div>
                            <div>
                                <InputLabel for="create-phone-tu" value="No. WhatsApp / Telepon Layanan TU" />
                                <TextInput
                                    id="create-phone-tu"
                                    type="text"
                                    class="mt-1 block w-full font-mono"
                                    v-model="createForm.phone"
                                    placeholder="+62 813-xxxx-xxxx"
                                />
                            </div>
                            <div>
                                <InputLabel value="Fakultas Penugasan TU *" />
                                <select
                                    :value="createForm.faculty"
                                    @change="handleCreateFacultyChange"
                                    class="mt-1 block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                    required
                                >
                                    <option v-for="fac in facultiesList" :key="fac" :value="fac">
                                        {{ fac }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <InputLabel value="Bagian / Unit Pelayanan TU *" />
                                <select
                                    :value="createForm.department"
                                    @change="handleCreateDeptChange"
                                    class="mt-1 block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                    required
                                >
                                    <option v-for="dept in createAvailableDepartments" :key="dept" :value="dept">
                                        {{ dept }}
                                    </option>
                                    <option value="Tata Usaha & Pelayanan Perkuliahan">Tata Usaha &amp; Pelayanan Perkuliahan</option>
                                    <option value="Administrasi Ujian & Presensi">Administrasi Ujian &amp; Presensi</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <InputLabel for="create-title-tu" value="Jabatan Administrasi" />
                                <TextInput
                                    id="create-title-tu"
                                    type="text"
                                    class="mt-1 block w-full"
                                    v-model="createForm.academic_title"
                                    placeholder="Pengadministrasi Akademik & Kemahasiswaan"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- 6. Field Khusus BAGIAN AKADEMIK (BAAK) -->
                    <div v-else-if="createForm.role === 'akademik'" class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                        <div class="flex items-center gap-2 text-sky-900 font-bold text-xs uppercase tracking-wider">
                            <span>🏛️ Unit Kerja Bagian Akademik (BAAK)</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <InputLabel for="create-nip-akd" value="NIP Staf BAAK" />
                                <TextInput
                                    id="create-nip-akd"
                                    type="text"
                                    class="mt-1 block w-full font-mono font-bold"
                                    v-model="createForm.nip"
                                    placeholder="198704152012032001"
                                />
                                <InputError class="mt-1" :message="createForm.errors.nip" />
                            </div>
                            <div>
                                <InputLabel for="create-phone-akd" value="No. Kontak / Ext Layanan BAAK" />
                                <TextInput
                                    id="create-phone-akd"
                                    type="text"
                                    class="mt-1 block w-full font-mono"
                                    v-model="createForm.phone"
                                    placeholder="+62 812-xxxx-xxxx"
                                />
                            </div>
                            <div>
                                <InputLabel value="Biro Administrasi Pusat *" />
                                <select
                                    v-model="createForm.faculty"
                                    class="mt-1 block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                >
                                    <option value="Biro Administrasi Akademik & Kemahasiswaan (BAAK)">Biro Administrasi Akademik &amp; Kemahasiswaan (BAAK)</option>
                                    <option value="Lembaga Penjaminan Mutu (LPM)">Lembaga Penjaminan Mutu (LPM)</option>
                                    <option value="Biro Administrasi Umum & Keuangan (BAUK)">Biro Administrasi Umum &amp; Keuangan (BAUK)</option>
                                </select>
                            </div>
                            <div>
                                <InputLabel value="Sub-Bagian / Divisi Layanan *" />
                                <select
                                    v-model="createForm.department"
                                    class="mt-1 block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                >
                                    <option value="Layanan Akademik & Roster Perkuliahan">Layanan Akademik &amp; Roster Perkuliahan</option>
                                    <option value="Subbag Registrasi & SIAKAD">Subbag Registrasi &amp; SIAKAD</option>
                                    <option value="Subbag Evaluasi & Nilai Akhir">Subbag Evaluasi &amp; Nilai Akhir</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <InputLabel for="create-title-akd" value="Jabatan Fungsional / Struktural" />
                                <TextInput
                                    id="create-title-akd"
                                    type="text"
                                    class="mt-1 block w-full"
                                    v-model="createForm.academic_title"
                                    placeholder="Pengelola Administrasi Akademik & SIAKAD"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- 7. Field Khusus SUPER ADMIN -->
                    <div v-else-if="createForm.role === 'superadmin'" class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                        <div class="flex items-center gap-2 text-purple-900 font-bold text-xs uppercase tracking-wider">
                            <span>🛡️ Unit Pengelola IT &amp; Administrator Sistem</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <InputLabel for="create-nip-admin" value="NIP / ID Administrator" />
                                <TextInput
                                    id="create-nip-admin"
                                    type="text"
                                    class="mt-1 block w-full font-mono font-bold"
                                    v-model="createForm.nip"
                                    placeholder="197905152003121001"
                                />
                                <InputError class="mt-1" :message="createForm.errors.nip" />
                            </div>
                            <div>
                                <InputLabel for="create-phone-admin" value="Kontak Darurat Tim IT" />
                                <TextInput
                                    id="create-phone-admin"
                                    type="text"
                                    class="mt-1 block w-full font-mono"
                                    v-model="createForm.phone"
                                    placeholder="+62 811-xxxx-xxxx"
                                />
                            </div>
                            <div>
                                <InputLabel value="Unit / Pusat Komputasi *" />
                                <select
                                    v-model="createForm.faculty"
                                    class="mt-1 block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                >
                                    <option value="Pusat Data dan Informasi (PUSDATIN)">Pusat Data dan Informasi (PUSDATIN)</option>
                                    <option value="Pusat Keamanan Siber & Jaringan UKRI">Pusat Keamanan Siber &amp; Jaringan UKRI</option>
                                </select>
                            </div>
                            <div>
                                <InputLabel value="Divisi / Bidang Wewenang *" />
                                <select
                                    v-model="createForm.department"
                                    class="mt-1 block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                >
                                    <option value="Tata Kelola Sistem Digital & Keamanan">Tata Kelola Sistem Digital &amp; Keamanan</option>
                                    <option value="Infrastruktur Server & Jaringan">Infrastruktur Server &amp; Jaringan</option>
                                    <option value="Pengembangan Aplikasi & Integrasi">Pengembangan Aplikasi &amp; Integrasi</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- 8. Password & Status SIAKAD -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                        <div>
                            <InputLabel for="create-password" value="Kata Sandi Akun" />
                            <TextInput
                                id="create-password"
                                type="password"
                                class="mt-1 block w-full"
                                v-model="createForm.password"
                                placeholder="Minimal 6 karakter (kosongkan untuk default: password)"
                            />
                            <InputError class="mt-1" :message="createForm.errors.password" />
                        </div>
                        <div>
                            <InputLabel for="create-status" value="Status Integrasi SIAKAD" />
                            <TextInput
                                id="create-status"
                                type="text"
                                class="mt-1 block w-full"
                                v-model="createForm.siakad_status"
                                placeholder="Terverifikasi Aktif (SSO SIAKAD)"
                            />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showCreateModal = false"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="createForm.processing"
                            class="px-5 py-2.5 rounded-xl bg-red-700 hover:bg-red-800 text-white font-bold text-xs uppercase tracking-wider transition disabled:opacity-50 cursor-pointer shadow-sm"
                        >
                            {{ createForm.processing ? 'Menyimpan...' : 'Simpan Pengguna Baru' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Edit User Modal (dengan Cascading Dropdown) -->
        <Modal :show="showEditModal" @close="showEditModal = false" max-width="2xl">
            <div class="p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h2 class="text-base font-black text-slate-900">
                            Edit Pengguna &amp; Hak Akses Peran
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Menyesuaikan data spesifik pengguna: <span class="font-bold text-slate-800">{{ userToEdit?.name }}</span>
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showEditModal = false"
                        class="text-slate-400 hover:text-slate-600 transition"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitEdit" class="space-y-4">
                    <!-- Alert Error Validasi Global (Edit) -->
                    <div
                        v-if="editForm.hasErrors"
                        class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs space-y-1 shadow-sm"
                    >
                        <div class="flex items-center gap-2 font-black text-red-900">
                            <span>⚠️</span>
                            <span>Gagal memperbarui pengguna. Silakan periksa kolom berikut:</span>
                        </div>
                        <ul class="list-disc list-inside space-y-0.5 pl-1 text-[11px] text-red-700">
                            <li v-for="(errMsg, errField) in editForm.errors" :key="errField">
                                <strong>{{ errField }}:</strong> {{ errMsg }}
                            </li>
                        </ul>
                    </div>
                    <!-- 1. Role Selector (The 5 Roles) -->
                    <div>
                        <InputLabel for="edit-role" value="Ubah Role / Hak Akses *" />
                        <select
                            id="edit-role"
                            v-model="editForm.role"
                            @change="handleEditRoleChange"
                            class="mt-1 block w-full rounded-xl border border-slate-300 py-2.5 px-3 text-xs sm:text-sm text-slate-900 font-bold focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                            required
                        >
                            <option value="mahasiswa">🎓 1. Mahasiswa (Akses Portal Mahasiswa, KRS, Materi, Tugas)</option>
                            <option value="dosen">👨‍🏫 2. Dosen (Modul Pengampu, 16 Sesi RPS, Tugas, Buku Nilai)</option>
                            <option value="tu">📋 3. Tata Usaha (TU Fakultas, Jadwal SIAKAD, Roster Mahasiswa)</option>
                            <option value="akademik">🏛️ 4. Bagian Akademik (BAAK, Monitoring 16 Sesi, Nilai, SIAKAD)</option>
                            <option value="superadmin">🛡️ 5. Super Admin (Akses Penuh Seluruh Sistem &amp; Role)</option>
                        </select>
                        <InputError class="mt-1" :message="editForm.errors.role" />
                    </div>

                    <!-- Role Info Card Banner -->
                    <div
                        :class="[
                            'p-3.5 rounded-xl border flex items-start gap-3 transition-colors',
                            editForm.role === 'mahasiswa' ? 'bg-indigo-50/70 border-indigo-200 text-indigo-950' :
                            editForm.role === 'dosen' ? 'bg-red-50/70 border-red-200 text-red-950' :
                            editForm.role === 'tu' ? 'bg-emerald-50/70 border-emerald-200 text-emerald-950' :
                            editForm.role === 'akademik' ? 'bg-sky-50/70 border-sky-200 text-sky-950' :
                            'bg-purple-50/70 border-purple-200 text-purple-950'
                        ]"
                    >
                        <span class="text-xl shrink-0">
                            {{
                                editForm.role === 'mahasiswa' ? '🎓' :
                                editForm.role === 'dosen' ? '👨‍🏫' :
                                editForm.role === 'tu' ? '📋' :
                                editForm.role === 'akademik' ? '🏛️' : '🛡️'
                            }}
                        </span>
                        <div class="text-xs">
                            <p class="font-bold">
                                {{
                                    editForm.role === 'mahasiswa' ? 'Peran Aktif: Mahasiswa' :
                                    editForm.role === 'dosen' ? 'Peran Aktif: Dosen Pengampu' :
                                    editForm.role === 'tu' ? 'Peran Aktif: Tata Usaha (TU Fakultas)' :
                                    editForm.role === 'akademik' ? 'Peran Aktif: Bagian Akademik (BAAK)' :
                                    'Peran Aktif: Super Administrator'
                                }}
                            </p>
                            <p class="mt-0.5 opacity-90 leading-relaxed text-[11px]">
                                Mengubah peran pengguna akan otomatis memperbarui tampilan menu navigasi, wewenang akses modul, dan pengalihan dasbor utama.
                            </p>
                        </div>
                    </div>

                    <!-- 2. Data Umum (Nama & Email) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <InputLabel for="edit-name" value="Nama Lengkap *" />
                            <TextInput
                                id="edit-name"
                                type="text"
                                class="mt-1 block w-full"
                                v-model="editForm.name"
                                required
                            />
                            <InputError class="mt-1" :message="editForm.errors.name" />
                        </div>
                        <div>
                            <InputLabel for="edit-email" value="Alamat Email Akun *" />
                            <TextInput
                                id="edit-email"
                                type="email"
                                class="mt-1 block w-full"
                                v-model="editForm.email"
                                required
                            />
                            <InputError class="mt-1" :message="editForm.errors.email" />
                        </div>
                    </div>

                    <!-- 3. Field Khusus MAHASISWA (Edit) -->
                    <div v-if="editForm.role === 'mahasiswa'" class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                        <div class="flex items-center gap-2 text-indigo-900 font-bold text-xs uppercase tracking-wider">
                            <span>🎓 Data Akademik Mahasiswa</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <InputLabel for="edit-npm" value="NPM (Nomor Pokok Mahasiswa)" />
                                <TextInput
                                    id="edit-npm"
                                    type="text"
                                    class="mt-1 block w-full font-mono font-bold"
                                    v-model="editForm.npm"
                                    placeholder="Contoh: 2210631170099"
                                />
                                <InputError class="mt-1" :message="editForm.errors.npm" />
                            </div>
                            <div>
                                <InputLabel for="edit-phone-mhs" value="No. WhatsApp / HP" />
                                <TextInput
                                    id="edit-phone-mhs"
                                    type="text"
                                    class="mt-1 block w-full font-mono"
                                    v-model="editForm.phone"
                                />
                            </div>
                            <!-- Cascading Dropdown Fakultas Mahasiswa (Edit) -->
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <InputLabel value="Fakultas Mahasiswa *" />
                                    <button
                                        v-if="!isCustomFacultyEdit"
                                        type="button"
                                        @click="isCustomFacultyEdit = true; customFacultyInputEdit = '';"
                                        class="text-[10px] font-bold text-red-600 hover:text-red-700 underline"
                                    >
                                        + Tambah Baru
                                    </button>
                                </div>
                                <div v-if="!isCustomFacultyEdit">
                                    <select
                                        :value="editForm.faculty"
                                        @change="handleEditFacultyChange"
                                        class="block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                        required
                                    >
                                        <option value="" disabled>-- Pilih Fakultas --</option>
                                        <option v-for="fac in facultiesList" :key="fac" :value="fac">
                                            {{ fac }}
                                        </option>
                                        <option value="__add_new__" class="font-bold text-red-600">
                                            ➕ + Tambah Fakultas Baru...
                                        </option>
                                    </select>
                                </div>
                                <div v-else class="flex items-center gap-1.5 mt-1">
                                    <TextInput
                                        type="text"
                                        class="block w-full text-xs"
                                        v-model="customFacultyInputEdit"
                                        placeholder="Ketik nama fakultas baru..."
                                        autofocus
                                    />
                                    <button
                                        type="button"
                                        @click="saveCustomFacultyEdit"
                                        class="px-2.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shrink-0 cursor-pointer"
                                    >
                                        Simpan
                                    </button>
                                    <button
                                        type="button"
                                        @click="isCustomFacultyEdit = false"
                                        class="px-2 py-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs shrink-0 cursor-pointer"
                                    >
                                        Batal
                                    </button>
                                </div>
                            </div>
                            <!-- Cascading Dropdown Prodi Mahasiswa (Edit) -->
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <InputLabel value="Program Studi (Prodi) *" />
                                    <button
                                        v-if="!isCustomDeptEdit"
                                        type="button"
                                        @click="isCustomDeptEdit = true; customDeptInputEdit = '';"
                                        class="text-[10px] font-bold text-red-600 hover:text-red-700 underline"
                                    >
                                        + Tambah Baru
                                    </button>
                                </div>
                                <div v-if="!isCustomDeptEdit">
                                    <select
                                        :value="editForm.department"
                                        @change="handleEditDeptChange"
                                        class="block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                        required
                                    >
                                        <option value="" disabled>-- Pilih Program Studi --</option>
                                        <option v-for="dept in editAvailableDepartments" :key="dept" :value="dept">
                                            {{ dept }}
                                        </option>
                                        <option value="__add_new__" class="font-bold text-red-600">
                                            ➕ + Tambah Prodi Baru...
                                        </option>
                                    </select>
                                </div>
                                <div v-else class="flex items-center gap-1.5 mt-1">
                                    <TextInput
                                        type="text"
                                        class="block w-full text-xs"
                                        v-model="customDeptInputEdit"
                                        placeholder="Ketik nama prodi baru..."
                                        autofocus
                                    />
                                    <button
                                        type="button"
                                        @click="saveCustomDeptEdit"
                                        class="px-2.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shrink-0 cursor-pointer"
                                    >
                                        Simpan
                                    </button>
                                    <button
                                        type="button"
                                        @click="isCustomDeptEdit = false"
                                        class="px-2 py-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs shrink-0 cursor-pointer"
                                    >
                                        Batal
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Field Khusus DOSEN (Edit) -->
                    <div v-else-if="editForm.role === 'dosen' || editForm.role === 'lecturer'" class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                        <div class="flex items-center gap-2 text-red-900 font-bold text-xs uppercase tracking-wider">
                            <span>👨‍🏫 Identitas &amp; Homebase Dosen</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <InputLabel for="edit-nidn" value="NIDN Dosen" />
                                <TextInput
                                    id="edit-nidn"
                                    type="text"
                                    class="mt-1 block w-full font-mono font-bold"
                                    v-model="editForm.nidn"
                                />
                                <InputError class="mt-1" :message="editForm.errors.nidn" />
                            </div>
                            <div>
                                <InputLabel for="edit-nip-dosen" value="NIP Pegawai" />
                                <TextInput
                                    id="edit-nip-dosen"
                                    type="text"
                                    class="mt-1 block w-full font-mono"
                                    v-model="editForm.nip"
                                />
                                <InputError class="mt-1" :message="editForm.errors.nip" />
                            </div>
                            <div>
                                <InputLabel for="edit-title-dosen" value="Gelar Akademik" />
                                <TextInput
                                    id="edit-title-dosen"
                                    type="text"
                                    class="mt-1 block w-full"
                                    v-model="editForm.academic_title"
                                />
                                <InputError class="mt-1" :message="editForm.errors.academic_title" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <!-- Dropdown Homebase Fakultas Dosen (Edit) -->
                            <div>
                                <InputLabel value="Homebase Fakultas *" />
                                <select
                                    :value="editForm.faculty"
                                    @change="handleEditFacultyChange"
                                    class="mt-1 block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                    required
                                >
                                    <option v-for="fac in facultiesList" :key="fac" :value="fac">
                                        {{ fac }}
                                    </option>
                                    <option value="__add_new__">➕ + Tambah Fakultas Baru...</option>
                                </select>
                            </div>
                            <!-- Dropdown Homebase Prodi Dosen (Edit) -->
                            <div>
                                <InputLabel value="Homebase Prodi *" />
                                <select
                                    :value="editForm.department"
                                    @change="handleEditDeptChange"
                                    class="mt-1 block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                    required
                                >
                                    <option v-for="dept in editAvailableDepartments" :key="dept" :value="dept">
                                        {{ dept }}
                                    </option>
                                    <option value="__add_new__">➕ + Tambah Prodi Baru...</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <InputLabel for="edit-bio-dosen" value="Bidang Keahlian / Riset" />
                            <TextInput
                                id="edit-bio-dosen"
                                type="text"
                                class="mt-1 block w-full"
                                v-model="editForm.bio"
                            />
                        </div>
                    </div>

                    <!-- 5. Field Khusus TATA USAHA (TU) (Edit) -->
                    <div v-else-if="editForm.role === 'tu'" class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                        <div class="flex items-center gap-2 text-emerald-900 font-bold text-xs uppercase tracking-wider">
                            <span>📋 Penugasan Staf Tata Usaha Fakultas</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <InputLabel for="edit-nip-tu" value="NIP Pegawai TU" />
                                <TextInput
                                    id="edit-nip-tu"
                                    type="text"
                                    class="mt-1 block w-full font-mono font-bold"
                                    v-model="editForm.nip"
                                />
                                <InputError class="mt-1" :message="editForm.errors.nip" />
                            </div>
                            <div>
                                <InputLabel for="edit-phone-tu" value="No. WhatsApp / Telepon Layanan" />
                                <TextInput
                                    id="edit-phone-tu"
                                    type="text"
                                    class="mt-1 block w-full font-mono"
                                    v-model="editForm.phone"
                                />
                            </div>
                            <div>
                                <InputLabel value="Fakultas Penugasan TU *" />
                                <select
                                    :value="editForm.faculty"
                                    @change="handleEditFacultyChange"
                                    class="mt-1 block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                >
                                    <option v-for="fac in facultiesList" :key="fac" :value="fac">
                                        {{ fac }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <InputLabel value="Bagian / Unit Pelayanan TU *" />
                                <select
                                    :value="editForm.department"
                                    @change="handleEditDeptChange"
                                    class="mt-1 block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                >
                                    <option v-for="dept in editAvailableDepartments" :key="dept" :value="dept">
                                        {{ dept }}
                                    </option>
                                    <option value="Tata Usaha & Pelayanan Perkuliahan">Tata Usaha &amp; Pelayanan Perkuliahan</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <InputLabel for="edit-title-tu" value="Jabatan Administrasi" />
                                <TextInput
                                    id="edit-title-tu"
                                    type="text"
                                    class="mt-1 block w-full"
                                    v-model="editForm.academic_title"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- 6. Field Khusus BAGIAN AKADEMIK (BAAK) (Edit) -->
                    <div v-else-if="editForm.role === 'akademik'" class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                        <div class="flex items-center gap-2 text-sky-900 font-bold text-xs uppercase tracking-wider">
                            <span>🏛️ Unit Kerja Bagian Akademik (BAAK)</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <InputLabel for="edit-nip-akd" value="NIP Staf BAAK" />
                                <TextInput
                                    id="edit-nip-akd"
                                    type="text"
                                    class="mt-1 block w-full font-mono font-bold"
                                    v-model="editForm.nip"
                                />
                                <InputError class="mt-1" :message="editForm.errors.nip" />
                            </div>
                            <div>
                                <InputLabel for="edit-phone-akd" value="No. Kontak / Ext Layanan BAAK" />
                                <TextInput
                                    id="edit-phone-akd"
                                    type="text"
                                    class="mt-1 block w-full font-mono"
                                    v-model="editForm.phone"
                                />
                            </div>
                            <div>
                                <InputLabel value="Biro Administrasi Pusat" />
                                <select
                                    v-model="editForm.faculty"
                                    class="mt-1 block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                >
                                    <option value="Biro Administrasi Akademik & Kemahasiswaan (BAAK)">Biro Administrasi Akademik &amp; Kemahasiswaan (BAAK)</option>
                                    <option value="Lembaga Penjaminan Mutu (LPM)">Lembaga Penjaminan Mutu (LPM)</option>
                                </select>
                            </div>
                            <div>
                                <InputLabel value="Sub-Bagian / Divisi Layanan" />
                                <select
                                    v-model="editForm.department"
                                    class="mt-1 block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                >
                                    <option value="Layanan Akademik & Roster Perkuliahan">Layanan Akademik &amp; Roster Perkuliahan</option>
                                    <option value="Subbag Registrasi & SIAKAD">Subbag Registrasi &amp; SIAKAD</option>
                                    <option value="Subbag Evaluasi & Nilai Akhir">Subbag Evaluasi &amp; Nilai Akhir</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <InputLabel for="edit-title-akd" value="Jabatan Fungsional / Struktural" />
                                <TextInput
                                    id="edit-title-akd"
                                    type="text"
                                    class="mt-1 block w-full"
                                    v-model="editForm.academic_title"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- 7. Field Khusus SUPER ADMIN (Edit) -->
                    <div v-else-if="editForm.role === 'superadmin' || editForm.role === 'admin'" class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl space-y-3">
                        <div class="flex items-center gap-2 text-purple-900 font-bold text-xs uppercase tracking-wider">
                            <span>🛡️ Unit Pengelola IT &amp; Administrator Sistem</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <InputLabel for="edit-nip-admin" value="NIP / ID Administrator" />
                                <TextInput
                                    id="edit-nip-admin"
                                    type="text"
                                    class="mt-1 block w-full font-mono font-bold"
                                    v-model="editForm.nip"
                                />
                                <InputError class="mt-1" :message="editForm.errors.nip" />
                            </div>
                            <div>
                                <InputLabel for="edit-phone-admin" value="Kontak Tim IT" />
                                <TextInput
                                    id="edit-phone-admin"
                                    type="text"
                                    class="mt-1 block w-full font-mono"
                                    v-model="editForm.phone"
                                />
                            </div>
                            <div>
                                <InputLabel value="Unit / Pusat Komputasi" />
                                <select
                                    v-model="editForm.faculty"
                                    class="mt-1 block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                >
                                    <option value="Pusat Data dan Informasi (PUSDATIN)">Pusat Data dan Informasi (PUSDATIN)</option>
                                    <option value="Pusat Keamanan Siber & Jaringan UKRI">Pusat Keamanan Siber &amp; Jaringan UKRI</option>
                                </select>
                            </div>
                            <div>
                                <InputLabel value="Divisi / Bidang Wewenang" />
                                <select
                                    v-model="editForm.department"
                                    class="mt-1 block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 font-medium focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                                >
                                    <option value="Tata Kelola Sistem Digital & Keamanan">Tata Kelola Sistem Digital &amp; Keamanan</option>
                                    <option value="Infrastruktur Server & Jaringan">Infrastruktur Server &amp; Jaringan</option>
                                    <option value="Pengembangan Aplikasi & Integrasi">Pengembangan Aplikasi &amp; Integrasi</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- 8. Password optional & Status SIAKAD -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                        <div>
                            <InputLabel for="edit-password" value="Kata Sandi Baru (Kosongkan bila tidak diubah)" />
                            <TextInput
                                id="edit-password"
                                type="password"
                                class="mt-1 block w-full"
                                v-model="editForm.password"
                                placeholder="Biarkan kosong jika tetap sandi lama"
                            />
                            <InputError class="mt-1" :message="editForm.errors.password" />
                        </div>
                        <div>
                            <InputLabel for="edit-status" value="Status Integrasi SIAKAD" />
                            <TextInput
                                id="edit-status"
                                type="text"
                                class="mt-1 block w-full"
                                v-model="editForm.siakad_status"
                                placeholder="Terverifikasi Aktif (SSO SIAKAD)"
                            />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showEditModal = false"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="editForm.processing"
                            class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs uppercase tracking-wider transition disabled:opacity-50 cursor-pointer shadow-sm"
                        >
                            {{ editForm.processing ? 'Menyimpan...' : 'Perbarui Data Pengguna' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Master Data Fakultas, Prodi & Dosen Modal (SUPER ADMIN MASTER EXPLORER) -->
        <Modal :show="showMasterDataModal" @close="showMasterDataModal = false" max-width="4xl">
            <div class="p-6">
                <!-- Modal Header -->
                <div class="flex items-center justify-between border-b border-slate-200 pb-4 mb-5">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xl">🏛️</span>
                            <h2 class="text-lg font-black text-slate-900 tracking-tight">
                                Master Data Fakultas, Program Studi &amp; Dosen UKRI
                            </h2>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">
                            Pusat data kelembagaan untuk Super Admin. Kelola fakultas, asosiasi program studi, serta pemetaan tenaga pengajar (dosen) yang bernaung.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showMasterDataModal = false"
                        class="text-slate-400 hover:text-slate-600 transition text-lg"
                    >
                        ✕
                    </button>
                </div>

                <!-- 2-Column Master Explorer -->
                <div class="grid grid-cols-1 md:grid-cols-12 gap-5">
                    <!-- Left Column: Daftar Fakultas (5 cols) -->
                    <div class="md:col-span-5 space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-black uppercase tracking-wider text-slate-700">
                                Daftar Fakultas UKRI ({{ facultiesList.length }})
                            </h3>
                        </div>

                        <!-- Fakultas List Cards -->
                        <div class="space-y-1.5 max-h-[360px] overflow-y-auto pr-1">
                            <div
                                v-for="fac in facultiesList"
                                :key="fac"
                                @click="selectedMasterFaculty = fac"
                                :class="[
                                    'p-3 rounded-xl border text-left cursor-pointer transition select-none flex items-center justify-between',
                                    selectedMasterFaculty === fac
                                        ? 'bg-red-50/80 border-red-300 ring-2 ring-red-600/20 text-red-950 font-bold shadow-sm'
                                        : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'
                                ]"
                            >
                                <div class="min-w-0 pr-2">
                                    <p class="text-xs truncate font-bold">{{ fac }}</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">
                                        {{ (facultiesMap[fac] || []).length }} Program Studi
                                    </p>
                                </div>
                                <span class="text-xs shrink-0 text-slate-400">&rarr;</span>
                            </div>
                        </div>

                        <!-- Form Tambah Fakultas Baru -->
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
                            <label class="block text-[11px] font-bold text-slate-700">
                                ➕ Tambah Fakultas Baru
                            </label>
                            <div class="flex items-center gap-1.5">
                                <TextInput
                                    type="text"
                                    class="block w-full text-xs"
                                    v-model="newFacultyName"
                                    placeholder="Nama fakultas baru..."
                                />
                                <button
                                    type="button"
                                    @click="addMasterFaculty"
                                    class="px-3 py-2 rounded-lg bg-red-700 hover:bg-red-800 text-white font-bold text-xs shrink-0 cursor-pointer"
                                >
                                    Tambah
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Detail Program Studi & Dosen Terkait (7 cols) -->
                    <div class="md:col-span-7 space-y-5">
                        <!-- Fakultas Info Banner -->
                        <div class="p-4 rounded-xl bg-slate-900 text-white shadow-sm">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-black uppercase tracking-wider text-red-400 bg-red-950/80 px-2 py-0.5 rounded border border-red-800">
                                    Fakultas Terpilih
                                </span>
                                <span class="text-xs text-slate-300">
                                    {{ masterAvailableDepartments.length }} Prodi &bull; {{ masterLecturersInSelectedFaculty.length }} Dosen
                                </span>
                            </div>
                            <h3 class="text-sm sm:text-base font-black text-white mt-1.5 leading-snug">
                                {{ selectedMasterFaculty }}
                            </h3>
                        </div>

                        <!-- 1. Daftar Program Studi -->
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-black uppercase tracking-wider text-slate-700">
                                    Program Studi di Fakultas Ini:
                                </h4>
                            </div>

                            <div v-if="masterAvailableDepartments.length === 0" class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-500 text-center">
                                Belum ada program studi yang didaftarkan ke fakultas ini.
                            </div>
                            <div v-else class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="dept in masterAvailableDepartments"
                                    :key="dept"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-800"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>
                                    <span>{{ dept }}</span>
                                </span>
                            </div>

                            <!-- Form Tambah Program Studi ke Fakultas Ini -->
                            <div class="flex items-center gap-1.5 pt-1">
                                <TextInput
                                    type="text"
                                    class="block w-full text-xs"
                                    v-model="newDeptName"
                                    placeholder="Tambah program studi baru ke fakultas ini..."
                                />
                                <button
                                    type="button"
                                    @click="addMasterDept"
                                    class="px-3 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shrink-0 cursor-pointer"
                                >
                                    + Tambah Prodi
                                </button>
                            </div>
                        </div>

                        <!-- 2. Daftar Dosen yang Bernaung di Fakultas Ini -->
                        <div class="space-y-2.5 pt-2 border-t border-slate-100">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-black uppercase tracking-wider text-slate-700">
                                    Tenaga Pengajar (Dosen) Terdaftar:
                                </h4>
                                <button
                                    type="button"
                                    @click="quickAddLecturerForFaculty(selectedMasterFaculty)"
                                    class="text-xs font-bold text-red-600 hover:text-red-700 underline flex items-center gap-1"
                                >
                                    <span>+ Daftarkan Dosen Baru</span>
                                </button>
                            </div>

                            <div v-if="masterLecturersInSelectedFaculty.length === 0" class="p-4 bg-slate-50 border border-slate-200 rounded-xl text-center space-y-2">
                                <p class="text-xs text-slate-500">
                                    Belum ada dosen yang terdaftar di <strong>{{ selectedMasterFaculty }}</strong>.
                                </p>
                                <button
                                    type="button"
                                    @click="quickAddLecturerForFaculty(selectedMasterFaculty)"
                                    class="px-3 py-1.5 rounded-lg bg-red-700 hover:bg-red-800 text-white font-bold text-xs"
                                >
                                    + Tambah Dosen untuk Fakultas Ini
                                </button>
                            </div>
                            <div v-else class="space-y-1.5 max-h-[180px] overflow-y-auto pr-1">
                                <div
                                    v-for="lec in masterLecturersInSelectedFaculty"
                                    :key="lec.id"
                                    class="p-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition flex items-center justify-between text-xs"
                                >
                                    <div>
                                        <p class="font-bold text-slate-900">{{ lec.name }}</p>
                                        <p class="text-[10px] text-slate-500 font-mono">
                                            {{ lec.nidn ? `NIDN: ${lec.nidn}` : (lec.nip ? `NIP: ${lec.nip}` : '') }} &bull; {{ lec.department || selectedMasterFaculty }}
                                        </p>
                                    </div>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-red-50 text-red-700 border border-red-200">
                                        Dosen Aktif
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between">
                    <p class="text-xs text-slate-400">
                        Data yang ditambahkan otomatis tersedia di semua dropdown formulir pendaftaran.
                    </p>
                    <button
                        type="button"
                        @click="showMasterDataModal = false"
                        class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs uppercase tracking-wider transition"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </Modal>

        <!-- Delete User Modal -->
        <Modal :show="showDeleteModal" @close="showDeleteModal = false" max-width="md">
            <div class="p-6">
                <div class="text-center space-y-3">
                    <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto text-xl font-bold">
                        ⚠️
                    </div>
                    <h2 class="text-base font-black text-slate-900">
                        Konfirmasi Hapus Pengguna
                    </h2>
                    <p class="text-xs text-slate-500">
                        Apakah Anda yakin ingin menghapus pengguna <strong>{{ userToDelete?.name }}</strong> ({{ userToDelete?.email }})? Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>

                <div class="flex items-center justify-center gap-3 mt-6">
                    <button
                        type="button"
                        @click="showDeleteModal = false"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="confirmDelete"
                        class="px-4 py-2 rounded-xl bg-red-700 hover:bg-red-800 text-white font-bold text-xs uppercase tracking-wider transition"
                    >
                        Ya, Hapus Pengguna
                    </button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
