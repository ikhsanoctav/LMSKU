<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, Link, usePage, router } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';

const props = defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    academicRecord: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const isStudent = computed(() => user.value?.role === 'mahasiswa');
const isLecturer = computed(() => user.value?.role === 'dosen');
const isAdmin = computed(() => user.value?.role === 'admin');

const checkEditUrlParam = () => {
    if (typeof window === 'undefined') return false;
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get('edit') === '1' || urlParams.get('edit') === 'true';
};

const activeTab = ref('biodata'); // biodata, academic, security
const isEditingProfile = ref(checkEditUrlParam());
const editFormRef = ref(null);

const openEditProfile = () => {
    activeTab.value = 'biodata';
    isEditingProfile.value = !isEditingProfile.value;
    if (isEditingProfile.value) {
        setTimeout(() => {
            editFormRef.value?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }, 100);
    }
};

const handleProfileSaved = () => {
    isEditingProfile.value = false;
};

onMounted(() => {
    if (checkEditUrlParam()) {
        isEditingProfile.value = true;
        activeTab.value = 'biodata';
        setTimeout(() => {
            editFormRef.value?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }, 200);
    }
});

watch(() => page.url, () => {
    if (checkEditUrlParam()) {
        isEditingProfile.value = true;
        activeTab.value = 'biodata';
        setTimeout(() => {
            editFormRef.value?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }, 150);
    } else {
        isEditingProfile.value = false;
    }
});

// Avatar Upload & Management
const fileInput = ref(null);
const avatarPreview = ref(null);
const selectedAvatarFile = ref(null);
const isUploadingAvatar = ref(false);

const triggerFileInput = () => {
    fileInput.value.click();
};

const onAvatarSelected = (event) => {
    const file = event.target.files[0];
    if (!file) return;

    if (file.size > 2 * 1024 * 1024) {
        alert('Ukuran foto terlalu besar. Maksimal ukuran foto adalah 2 MB.');
        return;
    }

    selectedAvatarFile.value = file;
    const reader = new FileReader();
    reader.onload = (e) => {
        avatarPreview.value = e.target.result;
    };
    reader.readAsDataURL(file);
};

const cancelAvatarPreview = () => {
    avatarPreview.value = null;
    selectedAvatarFile.value = null;
    if (fileInput.value) fileInput.value.value = '';
};

const saveAvatar = () => {
    if (!selectedAvatarFile.value) return;

    isUploadingAvatar.value = true;
    const formData = new FormData();
    formData.append('avatar', selectedAvatarFile.value);

    router.post(route('profile.avatar.update'), formData, {
        preserveScroll: true,
        onSuccess: () => {
            avatarPreview.value = null;
            selectedAvatarFile.value = null;
        },
        onFinish: () => {
            isUploadingAvatar.value = false;
        },
    });
};

const removeAvatar = () => {
    if (confirm('Hapus foto profil dan gunakan inisial huruf?')) {
        router.delete(route('profile.avatar.destroy'), {
            preserveScroll: true,
        });
    }
};

const printProfile = () => {
    window.print();
};
</script>

<template>
    <Head title="Profil Sivitas Akademika - LMS UKRI" />

    <AuthenticatedLayout>
        <!-- Breadcrumb Bar -->
        <div class="mb-4">
            <div class="flex items-center gap-2 text-xs font-bold text-slate-500 mb-2">
                <Link :href="route('dashboard')" class="hover:text-red-700 transition">
                    Dasbor Utama
                </Link>
                <span>/</span>
                <span class="text-slate-900 font-bold">Profil Sivitas Akademika</span>
            </div>

            <!-- Profile Hero Banner (Solid Surface Minimalist UKRI Style) -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
                <!-- Top Dark Cover Header -->
                <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 px-6 sm:px-8 py-8 text-white relative">
                    <div class="absolute right-0 top-0 bottom-0 w-80 bg-red-700/10 -skew-x-12 pointer-events-none"></div>
                    
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6 relative z-10">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 sm:gap-5">
                            
                            <!-- Avatar with Upload Button Trigger -->
                            <div class="relative group">
                                <div class="h-20 w-20 sm:h-24 sm:w-24 rounded-2xl bg-white text-slate-900 font-black text-3xl sm:text-4xl flex items-center justify-center shrink-0 shadow-lg border-2 border-red-600 overflow-hidden">
                                    <!-- Temporary preview or saved avatar or initial -->
                                    <img
                                        v-if="avatarPreview || user.avatar"
                                        :src="avatarPreview || user.avatar"
                                        :alt="user.name"
                                        class="h-full w-full object-cover"
                                    />
                                    <span v-else>{{ user.name.charAt(0) }}</span>
                                </div>

                                <!-- Camera Trigger Button Overlay -->
                                <button
                                    type="button"
                                    @click="triggerFileInput"
                                    class="absolute -bottom-1 -right-1 p-2 rounded-xl bg-slate-900 hover:bg-black text-white shadow-md border border-slate-700 transition"
                                    title="Ganti Foto Profil"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </button>

                                <!-- Hidden Native File Input -->
                                <input
                                    ref="fileInput"
                                    type="file"
                                    accept="image/png, image/jpeg, image/jpg, image/webp"
                                    class="hidden"
                                    @change="onAvatarSelected"
                                />
                            </div>
                            
                            <!-- Name & Roles -->
                            <div>
                                <div class="flex items-center gap-2 flex-wrap mb-1">
                                    <span class="px-2.5 py-0.5 rounded bg-red-700 text-white font-mono text-xs font-bold uppercase tracking-wider">
                                        {{ academicRecord.role_label || (isStudent ? 'Mahasiswa Aktif' : (isAdmin ? 'Administrator' : 'Dosen Tetap')) }}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-xs font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                        {{ academicRecord.siakad_sso_status || user.siakad_status || 'SSO SIAKAD Terverifikasi' }}
                                    </span>
                                </div>
                                <h1 class="text-xl sm:text-2xl font-black tracking-tight text-white">
                                    {{ user.name }}
                                </h1>
                                <p class="text-xs sm:text-sm text-slate-300 mt-0.5 font-medium">
                                    <template v-if="isStudent">
                                        <span>NPM: <strong class="font-mono text-white">{{ user.npm || academicRecord.npm || '-' }}</strong></span> &bull;
                                        <span>{{ user.department || academicRecord.program_study || 'Teknik Informatika (S1)' }}</span> &bull;
                                        <span class="text-slate-400">{{ user.faculty || academicRecord.faculty || 'Fakultas Sains dan Terapan (FAST)' }}</span>
                                    </template>
                                    <template v-else-if="isAdmin">
                                        <span>{{ academicRecord.functional_title || 'Administrator Sistem LMS & SIAKAD' }}</span> &bull;
                                        <span class="text-slate-400">Pusat Data dan Informasi (PUSDATIN)</span>
                                    </template>
                                    <template v-else>
                                        <span>{{ user.academic_title || 'Lektor Kepala / Dosen Pengampu' }}</span> &bull;
                                        <span class="text-slate-400">{{ user.department || 'Teknik Informatika (S1)' }}</span>
                                    </template>
                                </p>
                            </div>
                        </div>

                        <!-- Header Action Buttons -->
                        <div class="flex items-center gap-2 shrink-0 flex-wrap">
                            <button
                                type="button"
                                @click="printProfile"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-bold border border-white/20 transition backdrop-blur-xs"
                                title="Cetak Ringkasan Profil Akademik"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                </svg>
                                <span>Cetak Profil</span>
                            </button>
                            
                            <button
                                type="button"
                                @click="triggerFileInput"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-bold border border-white/20 transition backdrop-blur-xs"
                            >
                                <svg class="w-3.5 h-3.5 text-slate-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span>Ubah Foto Profil</span>
                            </button>

                            <button
                                type="button"
                                @click="openEditProfile"
                                :class="[
                                    'inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold transition shadow-sm',
                                    isEditingProfile
                                        ? 'bg-red-600 hover:bg-red-700 text-white ring-2 ring-red-400'
                                        : 'bg-white hover:bg-slate-100 text-slate-900'
                                ]"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                </svg>
                                <span>{{ isEditingProfile ? 'Batal Edit Profil' : 'Edit Profil' }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Photo Upload Confirmation Banner (If photo selected) -->
                    <div
                        v-if="avatarPreview"
                        class="mt-5 p-3 rounded-xl bg-slate-800/90 border border-slate-700 flex items-center justify-between gap-4 text-xs animate-fadeIn"
                    >
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-400 animate-ping"></span>
                            <span>Pratinjau foto profil baru dipilih. Klik <strong>Simpan Foto</strong> untuk menerapkan.</span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                @click="cancelAvatarPreview"
                                class="px-3 py-1 rounded bg-slate-700 hover:bg-slate-600 text-slate-200 font-bold transition"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                @click="saveAvatar"
                                :disabled="isUploadingAvatar"
                                class="px-3.5 py-1 rounded bg-red-600 hover:bg-red-700 text-white font-bold transition shadow-sm disabled:opacity-50 flex items-center gap-1.5"
                            >
                                <svg v-if="isUploadingAvatar" class="animate-spin w-3 h-3 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>{{ isUploadingAvatar ? 'Menyimpan...' : 'Simpan Foto' }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Stats Summary Ribbon -->
                <div class="p-4 sm:p-5 bg-slate-50 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 text-xs">
                    <!-- If Student: Role-specific student metrics -->
                    <template v-if="isStudent">
                        <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-2xs">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">NPM Resmi Mahasiswa</span>
                            <span class="text-sm font-mono font-black text-slate-900 block mt-0.5 truncate">
                                {{ user.npm || academicRecord.npm || '-' }}
                            </span>
                            <span class="text-[10px] text-emerald-700 font-bold flex items-center gap-1 mt-0.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                SSO SIAKAD UKRI
                            </span>
                        </div>

                        <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-2xs">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Status &amp; Angkatan</span>
                            <span class="text-xs font-black text-slate-900 block mt-0.5 truncate">
                                {{ academicRecord.academic_status || 'Mahasiswa Aktif' }}
                            </span>
                            <span class="text-[10px] text-slate-500 font-medium">Angkatan {{ academicRecord.batch_year || '2022' }} &bull; Reguler</span>
                        </div>

                        <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-2xs">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Semester &amp; Beban SKS</span>
                            <span class="text-xs font-black text-slate-900 block mt-0.5 truncate">
                                {{ academicRecord.current_semester || 'Semester 4 (Genap)' }}
                            </span>
                            <span class="text-[10px] text-slate-500 font-medium">{{ academicRecord.total_sks_active || 20 }} SKS &bull; IPK {{ academicRecord.gpa_cumulative || '3.82' }}</span>
                        </div>

                        <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-2xs">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Program Studi &amp; Fakultas</span>
                            <span class="text-xs font-black text-slate-900 block mt-0.5 truncate">
                                {{ user.department || academicRecord.program_study || 'Teknik Informatika' }}
                            </span>
                            <span class="text-[10px] text-slate-500 truncate block">{{ user.faculty || academicRecord.faculty || 'Fakultas Sains dan Terapan (FAST)' }}</span>
                        </div>
                    </template>

                    <!-- If Lecturer / Admin: Lecturer/Admin metrics -->
                    <template v-else>
                        <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-2xs">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                {{ isAdmin ? 'NIP / ID Petugas' : 'NIP / NIDN Resmi' }}
                            </span>
                            <span class="text-sm font-mono font-black text-slate-900 block mt-0.5 truncate">
                                {{ user.nip || (isAdmin ? 'ADM-UKRI' : '-') }}
                            </span>
                            <span class="text-[10px] text-slate-500 font-mono">
                                {{ isAdmin ? 'Akses BAAK / Admin' : ('NIDN: ' + (user.nidn || '-')) }}
                            </span>
                        </div>

                        <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-2xs">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                {{ isAdmin ? 'Jabatan Struktural' : 'Jabatan Fungsional' }}
                            </span>
                            <span class="text-xs font-black text-slate-900 block mt-0.5 truncate">
                                {{ academicRecord.functional_title || (isAdmin ? 'Pengelola Sistem' : 'Lektor Kepala') }}
                            </span>
                            <span class="text-[10px] text-emerald-700 font-bold">
                                {{ isAdmin ? 'Administrator PUSDATIN' : (academicRecord.rank || 'Pembina Tingkat I (IV/b)') }}
                            </span>
                        </div>

                        <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-2xs">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                {{ isAdmin ? 'Unit Pengelola' : 'Kualifikasi Pendidikan' }}
                            </span>
                            <span class="text-xs font-black text-slate-900 block mt-0.5 truncate">
                                {{ academicRecord.education_level || 'S3 - Doktor Ilmu Komputer' }}
                            </span>
                            <span class="text-[10px] text-slate-500 font-medium">Lulusan Terverifikasi</span>
                        </div>

                        <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-2xs">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                {{ isAdmin ? 'Institusi Kampus' : 'Homebase Akademik' }}
                            </span>
                            <span class="text-xs font-black text-slate-900 block mt-0.5 truncate">
                                {{ user.department || 'Teknik Informatika' }}
                            </span>
                            <span class="text-[10px] text-slate-500 truncate block">{{ user.faculty || 'Fakultas Sains dan Terapan' }}</span>
                        </div>
                    </template>
                </div>

                <!-- 3 TAB NAVIGATION STRIP (Biodata, Rekam Akademik, Keamanan dan Sandi) -->
                <div class="flex items-center gap-1 px-4 sm:px-5 border-t border-slate-200 bg-white overflow-x-auto scrollbar-none">
                    <button
                        type="button"
                        @click="activeTab = 'biodata'"
                        :class="[
                            'px-5 py-3.5 text-xs font-bold border-b-2 transition flex items-center gap-2 whitespace-nowrap',
                            activeTab === 'biodata'
                                ? 'border-red-700 text-red-700 bg-red-50/50'
                                : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50'
                        ]"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span>Biodata &amp; Kontak</span>
                    </button>

                    <button
                        type="button"
                        @click="activeTab = 'academic'"
                        :class="[
                            'px-5 py-3.5 text-xs font-bold border-b-2 transition flex items-center gap-2 whitespace-nowrap',
                            activeTab === 'academic'
                                ? 'border-red-700 text-red-700 bg-red-50/50'
                                : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50'
                        ]"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                        </svg>
                        <span>Rekam Akademik (SIAKAD)</span>
                    </button>

                    <button
                        type="button"
                        @click="activeTab = 'security'"
                        :class="[
                            'px-5 py-3.5 text-xs font-bold border-b-2 transition flex items-center gap-2 whitespace-nowrap',
                            activeTab === 'security'
                                ? 'border-red-700 text-red-700 bg-red-50/50'
                                : 'border-transparent text-slate-600 hover:text-slate-900 hover:bg-slate-50'
                        ]"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>Keamanan &amp; Sandi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 1: BIODATA & KONTAK                    -->
        <!-- ========================================== -->
        <div v-if="activeTab === 'biodata'" class="space-y-6">
            <!-- Photo Management Card & Personal Info Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Left: Foto Profil Card -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col items-center text-center">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-3">Foto Profil Akun</span>
                    
                    <div class="h-28 w-28 rounded-2xl bg-slate-100 border-2 border-slate-300 shadow-md overflow-hidden flex items-center justify-center relative mb-4">
                        <img
                            v-if="avatarPreview || user.avatar"
                            :src="avatarPreview || user.avatar"
                            :alt="user.name"
                            class="h-full w-full object-cover"
                        />
                        <span v-else class="text-4xl font-black text-slate-800">{{ user.name.charAt(0) }}</span>
                    </div>

                    <div class="flex flex-col gap-2 w-full max-w-xs text-xs">
                        <button
                            type="button"
                            @click="triggerFileInput"
                            class="w-full py-2 px-3 rounded-lg bg-slate-900 hover:bg-black text-white font-bold transition flex items-center justify-center gap-1.5 shadow-2xs"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span>Pilih Foto Baru</span>
                        </button>

                        <button
                            v-if="user.avatar"
                            type="button"
                            @click="removeAvatar"
                            class="w-full py-2 px-3 rounded-lg bg-white hover:bg-red-50 text-red-700 border border-red-200 font-bold transition text-xs"
                        >
                            Hapus Foto (Gunakan Inisial)
                        </button>
                    </div>

                    <p class="text-[11px] text-slate-400 mt-3 leading-relaxed">
                        Format yang didukung: JPG, PNG, WEBP. Maksimal ukuran berkas 2 MB.
                    </p>
                </div>

                <!-- Right: Biodata Overview Card (2 cols) -->
                <div class="md:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                        <div class="flex items-center gap-2">
                            <span class="p-1.5 rounded-lg bg-red-50 text-red-700">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </span>
                            <h3 class="text-sm font-black text-slate-900">
                                Ringkasan Biodata Diri &amp; Kontak
                            </h3>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="openEditProfile"
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-slate-100 hover:bg-red-50 hover:text-red-700 text-slate-700 text-xs font-bold transition border border-slate-200 hover:border-red-200 shadow-2xs"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                </svg>
                                <span>{{ isEditingProfile ? 'Tutup Formulir' : 'Edit Profil' }}</span>
                            </button>
                            <span class="text-[10px] font-bold text-slate-400 uppercase font-mono">DATA PRIBADI</span>
                        </div>
                    </div>

                    <dl class="divide-y divide-slate-100 text-xs">
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">{{ isStudent ? 'Nama Lengkap Mahasiswa' : 'Nama Lengkap & Gelar' }}</dt>
                            <dd class="font-black text-slate-900 text-right">{{ user.name }}</dd>
                        </div>
                        <div v-if="isStudent" class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Nomor Pokok Mahasiswa (NPM)</dt>
                            <dd class="font-mono font-black text-slate-900 text-right">{{ user.npm || academicRecord.npm || '-' }}</dd>
                        </div>
                        <div v-else class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">{{ isAdmin ? 'NIP / ID Petugas' : 'NIP / NIDN Resmi' }}</dt>
                            <dd class="font-mono font-black text-slate-900 text-right">{{ user.nip || (isAdmin ? 'ADM-UKRI' : '-') }} / {{ user.nidn || '-' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">{{ isStudent ? 'Program Studi & Fakultas' : 'Homebase Akademik' }}</dt>
                            <dd class="font-bold text-slate-900 text-right">{{ user.department || academicRecord.program_study || 'Teknik Informatika' }} &bull; <span class="text-slate-500 font-medium">{{ user.faculty || academicRecord.faculty || 'FAST' }}</span></dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Jenis Kelamin</dt>
                            <dd class="font-medium text-slate-900 text-right">{{ user.gender || 'Laki-laki' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Tempat, Tanggal Lahir</dt>
                            <dd class="font-medium text-slate-900 text-right">
                                {{ user.birth_place || 'Bandung' }}, {{ user.birth_date ? new Date(user.birth_date).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : '12 Maret 2004' }}
                            </dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Email Resmi Kampus</dt>
                            <dd class="font-mono font-bold text-slate-900 text-right">{{ user.email }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Nomor WhatsApp / HP</dt>
                            <dd class="font-mono font-bold text-slate-900 text-right">{{ user.phone || '+62 812-2189-9800' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Alamat Domisili</dt>
                            <dd class="font-medium text-slate-700 text-right max-w-sm">
                                {{ user.address || 'Jl. Halimun No. 37, Malabar, Lengkong, Kota Bandung, Jawa Barat 40262' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Form Edit Biodata Component (Muncul hanya saat user klik Edit Profil) -->
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="transform -translate-y-2 opacity-0"
                enter-to-class="transform translate-y-0 opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="transform translate-y-0 opacity-100"
                leave-to-class="transform -translate-y-2 opacity-0"
            >
                <div v-if="isEditingProfile" ref="editFormRef" class="bg-white rounded-2xl border-2 border-red-200 shadow-md p-6 sm:p-8 animate-fadeIn">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        @cancel="isEditingProfile = false"
                        @saved="handleProfileSaved"
                    />
                </div>
            </Transition>
        </div>

        <!-- ========================================== -->
        <!-- TAB 2: REKAM AKADEMIK (SIAKAD)            -->
        <!-- ========================================== -->
        <div v-if="activeTab === 'academic'" class="space-y-6">
            <!-- Notice Box: Penugasan & KRS disinkronkan dari SIAKAD -->
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start gap-3">
                <svg class="w-5 h-5 text-amber-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="leading-relaxed">
                    <strong class="font-black block mb-0.5">
                        {{ isStudent ? 'Sinkronisasi Rencana Studi & Perkuliahan SIAKAD' : 'Tata Kelola Penugasan Kelas & Jadwal Perkuliahan' }}
                    </strong>
                    <template v-if="isStudent">
                        Data rencana studi (KRS), perwalian dosen pembimbing akademik, serta alokasi kelas perkuliahan disinkronkan secara otomatis dari <strong>SIAKAD UKRI</strong> setelah disetujui resmi oleh Dosen Pembimbing Akademik dan <strong>Bagian Administrasi Akademik &amp; Kemahasiswaan (BAAK)</strong>.
                    </template>
                    <template v-else>
                        Penetapan rombel kelas, alokasi mata kuliah, serta jadwal ruang perkuliahan dikelola secara terpusat oleh <strong>Bagian Akademik (BAAK)</strong> dan <strong>Tata Usaha (TU) Fakultas</strong> melalui SIAKAD UKRI. Halaman ini menyajikan rekam status kepegawaian dan kualifikasi akademik resmi Anda.
                    </template>
                </div>
            </div>

            <!-- IF MAHASISWA: REKAM AKADEMIK KHUSUS MAHASISWA -->
            <div v-if="isStudent" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Academic Identity & Advisory Card for Student -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                        <div class="flex items-center gap-2">
                            <span class="p-1.5 rounded-lg bg-blue-50 text-blue-700">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                                </svg>
                            </span>
                            <h3 class="text-sm font-black text-slate-900">
                                Status Registrasi &amp; Perwalian Akademik
                            </h3>
                        </div>
                        <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200 font-mono">
                            TERVERIFIKASI SIAKAD
                        </span>
                    </div>

                    <dl class="divide-y divide-slate-100 text-xs">
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Nomor Pokok Mahasiswa (NPM)</dt>
                            <dd class="font-mono font-black text-slate-900 text-right">{{ user.npm || academicRecord.npm || '-' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Jenjang Pendidikan</dt>
                            <dd class="font-bold text-slate-900 text-right">{{ academicRecord.degree || 'S1 (Sarjana Komputer)' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Program Studi</dt>
                            <dd class="font-bold text-slate-900 text-right">{{ user.department || academicRecord.program_study || 'Teknik Informatika' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Fakultas</dt>
                            <dd class="font-bold text-slate-900 text-right">{{ user.faculty || academicRecord.faculty || 'Fakultas Sains dan Terapan (FAST)' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Tahun Angkatan &amp; Semester</dt>
                            <dd class="font-bold text-slate-900 text-right">
                                Angkatan {{ academicRecord.batch_year || '2022' }} &bull; <span class="text-red-700 font-black">{{ academicRecord.current_semester || 'Semester 4 (Genap)' }}</span>
                            </dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Status Registrasi BAAK</dt>
                            <dd class="font-bold text-emerald-700 text-right flex items-center justify-end gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                {{ academicRecord.academic_status || 'Mahasiswa Reguler Aktif' }}
                            </dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Status Rencana Studi (KRS)</dt>
                            <dd class="font-bold text-emerald-800 text-right">{{ academicRecord.krs_status || 'KRS Disetujui Dosen Wali & BAAK' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Dosen Pembimbing Akademik</dt>
                            <dd class="font-black text-slate-900 text-right">{{ academicRecord.academic_advisor || 'Dr. Ir. Fauzi Hasan, M.Kom.' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">NIP Dosen Wali</dt>
                            <dd class="font-mono text-slate-700 text-right">{{ academicRecord.academic_advisor_nip || '198503122010121002' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Beban SKS Semester Ini</dt>
                            <dd class="font-mono font-black text-slate-900 text-right">{{ academicRecord.total_sks_active || 20 }} SKS Disetujui</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Total SKS Kumulatif Lulus</dt>
                            <dd class="font-mono font-bold text-slate-900 text-right">{{ academicRecord.total_sks_earned || 78 }} SKS</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Indeks Prestasi Kumulatif (IPK)</dt>
                            <dd class="font-mono font-black text-emerald-700 text-right">{{ academicRecord.gpa_cumulative || '3.82' }} / 4.00</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Kampus Perkuliahan</dt>
                            <dd class="font-medium text-slate-700 text-right">{{ academicRecord.campus_base || 'Kampus Halimun & Kampus Terpadu' }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Right Card: Active KRS Courses List from SIAKAD -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                            <div class="flex items-center gap-2">
                                <span class="p-1.5 rounded-lg bg-emerald-50 text-emerald-700">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </span>
                                <h3 class="text-sm font-black text-slate-900">
                                    KRS Terdaftar Semester Ini
                                </h3>
                            </div>
                            <span class="text-[10px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded font-mono">
                                {{ academicRecord.courses?.length || 0 }} MATA KULIAH &bull; {{ academicRecord.total_sks_active || 20 }} SKS
                            </span>
                        </div>

                        <!-- Course Enrolled Cards -->
                        <div class="space-y-2.5 max-h-[380px] overflow-y-auto pr-1">
                            <div
                                v-for="course in academicRecord.courses"
                                :key="course.id || course.code"
                                class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-slate-50 transition"
                            >
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono text-[10px] font-bold">
                                            {{ course.code }}
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-800 font-mono text-[10px] font-bold">
                                            Kelas {{ course.class_code }}
                                        </span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black">
                                        {{ course.credits }} SKS
                                    </span>
                                </div>
                                <h4 class="text-xs font-black text-slate-900 leading-snug">
                                    {{ course.name }}
                                </h4>
                                <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-500 gap-2">
                                    <span class="truncate flex items-center gap-1">
                                        <svg class="w-3 h-3 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        {{ course.lecturer }}
                                    </span>
                                    <span class="shrink-0 font-medium text-slate-600">
                                        {{ course.schedule }} &bull; {{ course.room }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Single Identity Verification Badge -->
                    <div class="mt-4 p-3 rounded-xl bg-slate-900 text-white flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                            <span class="font-bold">SSO SIAKAD UKRI Integrator</span>
                        </div>
                        <span class="font-mono text-[10px] text-slate-400">NPM: {{ user.npm || academicRecord.npm || '-' }}</span>
                    </div>
                </div>
            </div>

            <!-- IF DOSEN / ADMIN: DATA KEPEGAWAIAN & RISET -->
            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Academic Identity & Employment Card -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                        <div class="flex items-center gap-2">
                            <span class="p-1.5 rounded-lg bg-blue-50 text-blue-700">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                            </span>
                            <h3 class="text-sm font-black text-slate-900">
                                {{ isAdmin ? 'Data Penugasan Administrator & IT' : 'Data Kepegawaian & Kualifikasi' }}
                            </h3>
                        </div>
                        <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200 font-mono">
                            TERVERIFIKASI SIAKAD
                        </span>
                    </div>

                    <dl class="divide-y divide-slate-100 text-xs">
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">{{ isAdmin ? 'NIP / ID Petugas' : 'Nomor Induk Pegawai (NIP)' }}</dt>
                            <dd class="font-mono font-black text-slate-900 text-right">{{ user.nip || (isAdmin ? 'ADM-UKRI-001' : '198503122010121002') }}</dd>
                        </div>
                        <div v-if="!isAdmin" class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">NIDN Nasional (Dikti)</dt>
                            <dd class="font-mono font-black text-slate-900 text-right">{{ user.nidn || '0412038501' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Fakultas / Unit</dt>
                            <dd class="font-bold text-slate-900 text-right">{{ user.faculty || 'Fakultas Sains dan Terapan (FAST)' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Program Studi / Homebase</dt>
                            <dd class="font-bold text-slate-900 text-right">{{ user.department || 'Teknik Informatika (S1)' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">{{ isAdmin ? 'Jabatan Struktural' : 'Jabatan Fungsional Akademik' }}</dt>
                            <dd class="font-black text-slate-900 text-right">{{ academicRecord.functional_title || (isAdmin ? 'Pranata Komputer / Admin LMS' : 'Lektor Kepala') }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Kualifikasi Pendidikan Terakhir</dt>
                            <dd class="font-bold text-slate-900 text-right">{{ academicRecord.education_level || 'S3 - Doktor Ilmu Komputer' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Sertifikasi Kompetensi</dt>
                            <dd class="font-bold text-emerald-800 text-right">{{ academicRecord.certification_status || 'Tersertifikasi Pendidik Nasional' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Nomor SK Pengangkatan</dt>
                            <dd class="font-mono text-slate-700 text-right">{{ academicRecord.decree_number || 'SK-YAYASAN-UKRI/2018/D-0412' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Status Ikatan Kerja</dt>
                            <dd class="font-bold text-emerald-800 text-right">{{ academicRecord.employment_status || 'Dosen Tetap Yayasan UKRI' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="font-bold text-slate-500">Kampus Penugasan</dt>
                            <dd class="font-medium text-slate-700 text-right">{{ academicRecord.campus_base || 'Kampus Halimun & Kampus Terpadu' }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Research & Publication Profile Card -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                            <div class="flex items-center gap-2">
                                <span class="p-1.5 rounded-lg bg-amber-50 text-amber-700">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                    </svg>
                                </span>
                                <h3 class="text-sm font-black text-slate-900">
                                    {{ isAdmin ? 'Wewenang & Cakupan Pengelolaan Sistem' : 'Fokus Riset & Publikasi Ilmiah' }}
                                </h3>
                            </div>
                            <span class="text-[10px] font-bold text-slate-400 uppercase font-mono">
                                {{ isAdmin ? 'OTORITAS IT' : 'PORTAL RISET' }}
                            </span>
                        </div>

                        <div class="space-y-4 text-xs leading-relaxed text-slate-700 text-justify">
                            <p>
                                {{ user.bio || (isAdmin ? 'Pengelola operasional sistem terpadu Learning Management System (LMS) dan sinkronisasi SIAKAD Universitas Kebangsaan Republik Indonesia.' : 'Dosen Tetap Program Studi Teknik Informatika Universitas Kebangsaan Republik Indonesia dengan fokus bidang keilmuan pada Rekayasa Perangkat Lunak, Arsitektur Sistem Terdistribusi, Cloud Computing, dan Keamanan Sistem Informasi.') }}
                            </p>

                            <div v-if="!isAdmin" class="space-y-2 pt-2">
                                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between">
                                    <span class="font-bold text-slate-600">ID SINTA Kemendikbud:</span>
                                    <span class="font-mono font-black text-slate-900">6712039 (SINTA Score: 245)</span>
                                </div>
                                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between">
                                    <span class="font-bold text-slate-600">Google Scholar:</span>
                                    <span class="font-mono font-bold text-blue-700">Fauzi_UKRI_2026 (Citations: 180+)</span>
                                </div>
                                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between">
                                    <span class="font-bold text-slate-600">ORCID ID:</span>
                                    <span class="font-mono font-bold text-slate-800">0000-0002-8910-3341</span>
                                </div>
                            </div>
                            <div v-else class="space-y-2 pt-2">
                                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between">
                                    <span class="font-bold text-slate-600">Akses Modul:</span>
                                    <span class="font-bold text-slate-900">SIAKAD Sync, Provisioning &amp; Nilai</span>
                                </div>
                                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-between">
                                    <span class="font-bold text-slate-600">Unit Induk:</span>
                                    <span class="font-bold text-slate-900">BAAK &amp; PUSDATIN UKRI</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Single Identity Verification Badge -->
                    <div class="mt-6 p-3 rounded-xl bg-slate-900 text-white flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                            <span class="font-bold">SSO SIAKAD UKRI Integrator</span>
                        </div>
                        <span class="font-mono text-[10px] text-slate-400">ID: {{ user.nip || (isAdmin ? 'ADM-UKRI' : '198503122010121002') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- TAB 3: KEAMANAN & SANDI                    -->
        <!-- ========================================== -->
        <div v-if="activeTab === 'security'" class="space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
                <UpdatePasswordForm />
            </div>

            <!-- Login Security & Device Session Card -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex items-center gap-2 border-b border-slate-200 pb-3 mb-4">
                    <span class="p-1.5 rounded-lg bg-emerald-50 text-emerald-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </span>
                    <h3 class="text-sm font-black text-slate-900">
                        Keamanan Akun &amp; Sesi Aktif
                    </h3>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 text-xs">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span class="font-black text-slate-900">Sesi Saat Ini (Browser Brave / Windows)</span>
                        </div>
                        <p class="text-slate-500 text-[11px] mt-0.5">
                            IP: 127.0.0.1 &bull; Terhubung ke server LMS Kampus UKRI
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded bg-slate-100 text-slate-700 font-mono text-[11px] font-bold">
                        Aktif Sekarang
                    </span>
                </div>
            </div>

            <!-- Danger Zone: Delete Account -->
            <div class="bg-white rounded-2xl border border-red-200 shadow-sm p-6 sm:p-8">
                <DeleteUserForm />
            </div>
        </div>

    </AuthenticatedLayout>
</template>
