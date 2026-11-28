<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const emit = defineEmits(['cancel', 'saved']);

const user = computed(() => usePage().props.auth.user);
const isStudent = computed(() => user.value.role === 'mahasiswa');
const isAdmin = computed(() => user.value.role === 'admin');

const getInitialAcademicTitle = () => {
    if (isStudent.value && (!user.value.academic_title || user.value.academic_title === 'Mahasiswa')) {
        return '';
    }
    return user.value.academic_title || '';
};

const form = useForm({
    name: user.value.name || '',
    email: user.value.email || '',
    phone: user.value.phone || '',
    academic_title: getInitialAcademicTitle(),
    address: user.value.address || '',
    bio: user.value.bio || '',
    birth_place: user.value.birth_place || '',
    birth_date: user.value.birth_date ? user.value.birth_date.substring(0, 10) : '',
    gender: user.value.gender || 'Laki-laki',
});

const submit = () => {
    form.patch(route('profile.update'), {
        preserveScroll: true,
        onSuccess: () => {
            emit('saved');
        },
    });
};
</script>

<template>
    <section>
        <header class="border-b border-slate-200 pb-4 mb-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-black text-slate-900">
                        Perbarui Data Personal &amp; Kontak
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Informasi kontak ini digunakan untuk komunikasi resmi perkuliahan, notifikasi penugasan, dan layanan LMS UKRI.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                        SIAKAD Single Identity
                    </span>
                    <button
                        type="button"
                        @click="$emit('cancel')"
                        class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-700 transition"
                        title="Tutup Formulir Edit"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </header>

        <form
            @submit.prevent="submit"
            class="space-y-6"
        >
            <!-- Read-only Academic Master Data from SIAKAD -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div class="flex items-center gap-2 mb-3">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span class="text-xs font-black uppercase tracking-wider text-slate-700">
                        Data Master Akademik (Terverifikasi &amp; Terkunci Otomatis oleh SIAKAD UKRI)
                    </span>
                </div>

                <!-- If Student -->
                <div v-if="isStudent" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">NPM Resmi</span>
                        <span class="font-mono font-black text-slate-900">{{ user.npm || '-' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">Fakultas</span>
                        <span class="font-bold text-slate-900">{{ user.faculty || 'Fakultas Sains dan Terapan (FAST)' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">Program Studi</span>
                        <span class="font-bold text-slate-900">{{ user.department || 'Teknik Informatika' }} (S1)</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">Status Mahasiswa</span>
                        <span class="inline-flex items-center gap-1 font-bold text-emerald-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            {{ user.siakad_status || 'Mahasiswa Aktif (BAAK)' }}
                        </span>
                    </div>
                </div>

                <!-- If Lecturer / Admin -->
                <div v-else class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">
                            {{ isAdmin ? 'NIP / ID Petugas' : 'NIP / NIDN' }}
                        </span>
                        <span class="font-mono font-black text-slate-900">
                            {{ user.nip || (isAdmin ? 'ADM-UKRI' : '-') }} / {{ user.nidn || '-' }}
                        </span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">Fakultas / Unit</span>
                        <span class="font-bold text-slate-900">{{ user.faculty || 'Fakultas Sains dan Terapan' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">Program Studi / Homebase</span>
                        <span class="font-bold text-slate-900">{{ user.department || 'Teknik Informatika' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">Status Kepegawaian</span>
                        <span class="inline-flex items-center gap-1 font-bold text-emerald-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            {{ user.siakad_status || (isAdmin ? 'Admin Aktif' : 'Aktif Mengajar') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Editable Fields Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Left Column -->
                <div class="space-y-4">
                    <div>
                        <InputLabel
                            for="name"
                            :value="isStudent ? 'Nama Lengkap Mahasiswa' : 'Nama Lengkap Beserta Gelar'"
                            class="text-xs font-bold text-slate-700"
                        />
                        <TextInput
                            id="name"
                            type="text"
                            class="mt-1 block w-full text-xs font-bold text-slate-900 rounded-lg border-slate-300 focus:ring-red-600 focus:border-red-600"
                            v-model="form.name"
                            required
                            autofocus
                            autocomplete="name"
                            :placeholder="isStudent ? 'Nama lengkap sesuai KTP / Ijazah' : 'Contoh: Dr. Ir. H. Ahmad Fauzi, M.T.'"
                        />
                        <InputError class="mt-1" :message="form.errors.name" />
                    </div>

                    <div>
                        <InputLabel for="email" value="Email Resmi Kampus (@ukri.ac.id / @mhs.ukri.ac.id)" class="text-xs font-bold text-slate-700" />
                        <TextInput
                            id="email"
                            type="email"
                            class="mt-1 block w-full text-xs text-slate-900 rounded-lg border-slate-300 focus:ring-red-600 focus:border-red-600"
                            v-model="form.email"
                            required
                            autocomplete="username"
                        />
                        <InputError class="mt-1" :message="form.errors.email" />
                    </div>

                    <div>
                        <InputLabel for="phone" value="Nomor WhatsApp / Handphone" class="text-xs font-bold text-slate-700" />
                        <TextInput
                            id="phone"
                            type="text"
                            class="mt-1 block w-full text-xs text-slate-900 rounded-lg border-slate-300 focus:ring-red-600 focus:border-red-600 font-mono"
                            v-model="form.phone"
                            placeholder="+62 812-xxxx-xxxx"
                        />
                        <InputError class="mt-1" :message="form.errors.phone" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <InputLabel for="birth_place" value="Tempat Lahir" class="text-xs font-bold text-slate-700" />
                            <TextInput
                                id="birth_place"
                                type="text"
                                class="mt-1 block w-full text-xs text-slate-900 rounded-lg border-slate-300 focus:ring-red-600 focus:border-red-600"
                                v-model="form.birth_place"
                                placeholder="Bandung"
                            />
                        </div>
                        <div>
                            <InputLabel for="birth_date" value="Tanggal Lahir" class="text-xs font-bold text-slate-700" />
                            <TextInput
                                id="birth_date"
                                type="date"
                                class="mt-1 block w-full text-xs text-slate-900 rounded-lg border-slate-300 focus:ring-red-600 focus:border-red-600 font-mono"
                                v-model="form.birth_date"
                            />
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="space-y-4">
                    <div>
                        <InputLabel
                            for="academic_title"
                            :value="isStudent ? 'Peminatan / Konsentrasi Bidang Studi' : 'Jabatan Fungsional / Gelar Akademik'"
                            class="text-xs font-bold text-slate-700"
                        />
                        <TextInput
                            id="academic_title"
                            type="text"
                            class="mt-1 block w-full text-xs text-slate-900 rounded-lg border-slate-300 focus:ring-red-600 focus:border-red-600"
                            v-model="form.academic_title"
                            :placeholder="isStudent ? 'Contoh: Rekayasa Perangkat Lunak / Cyber Security / AI' : 'Contoh: Lektor Kepala / Pembina Utama Muda'"
                        />
                        <InputError class="mt-1" :message="form.errors.academic_title" />
                    </div>

                    <div>
                        <InputLabel for="address" value="Alamat Domisili Resmi" class="text-xs font-bold text-slate-700" />
                        <textarea
                            id="address"
                            rows="2"
                            class="mt-1 block w-full text-xs text-slate-900 rounded-lg border-slate-300 focus:ring-red-600 focus:border-red-600"
                            v-model="form.address"
                            placeholder="Alamat lengkap tempat tinggal domisili..."
                        ></textarea>
                        <InputError class="mt-1" :message="form.errors.address" />
                    </div>

                    <div>
                        <InputLabel
                            for="bio"
                            :value="isStudent ? 'Minat Keahlian / Deskripsi Singkat Diri' : 'Ringkasan Biografi / Fokus Riset &amp; Pengajaran'"
                            class="text-xs font-bold text-slate-700"
                        />
                        <textarea
                            id="bio"
                            rows="3"
                            class="mt-1 block w-full text-xs text-slate-900 rounded-lg border-slate-300 focus:ring-red-600 focus:border-red-600 leading-relaxed"
                            v-model="form.bio"
                            :placeholder="isStudent ? 'Minat bidang studi, teknologi pemrograman, atau proyek akademik yang diminati...' : 'Fokus bidang keahlian, riset ilmiah, dan mata kuliah yang diampu...'"
                        ></textarea>
                        <InputError class="mt-1" :message="form.errors.bio" />
                    </div>
                </div>
            </div>

            <!-- Email Verification Notice -->
            <div v-if="mustVerifyEmail && user.email_verified_at === null" class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs">
                <p class="text-amber-800 font-bold">
                    Alamat email resmi kampus Anda belum diverifikasi.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="ml-1 underline font-black text-amber-900 hover:text-black"
                    >
                        Kirim ulang tautan verifikasi email.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-xs font-bold text-emerald-700"
                >
                    Tautan verifikasi baru telah dikirimkan ke email kampus Anda.
                </div>
            </div>

            <!-- Submit Button & Feedback -->
            <div class="flex items-center gap-3 pt-4 border-t border-slate-200">
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-lg bg-red-700 hover:bg-red-800 text-white font-black text-xs uppercase tracking-wider transition shadow-sm disabled:opacity-50 flex items-center gap-2"
                    :disabled="form.processing"
                >
                    <svg v-if="form.processing" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>{{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan Profil' }}</span>
                </button>

                <button
                    type="button"
                    @click="$emit('cancel')"
                    class="px-4 py-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs uppercase tracking-wider transition"
                >
                    Batal
                </button>

                <Transition
                    enter-active-class="transition ease-in-out duration-300"
                    enter-from-class="opacity-0 translate-y-1"
                    leave-active-class="transition ease-in-out duration-300"
                    leave-to-class="opacity-0"
                >
                    <span
                        v-if="form.recentlySuccessful"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold"
                    >
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Data profil berhasil diperbarui!</span>
                    </span>
                </Transition>
            </div>
        </form>
    </section>
</template>
