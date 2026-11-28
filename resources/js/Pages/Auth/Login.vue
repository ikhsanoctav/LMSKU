<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    canResetPassword: {
        type: Boolean,
        default: true,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);

const fillCredentials = (email, password = 'password') => {
    form.email = email;
    form.password = password;
};

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout :card="false">
        <Head title="Masuk Portal LMSKU" />

        <div class="w-full max-w-[860px] mx-auto my-auto -translate-y-4 sm:-translate-y-8 py-2 sm:py-4 px-2">
            <!-- Main Dual-Column Container (Compact & Balanced) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 bg-white rounded-2xl shadow-2xl shadow-slate-900/15 border border-slate-200/80 overflow-hidden">
                
                <!-- Left Visual & Identity Showcase (5 cols on desktop) -->
                <div class="lg:col-span-5 bg-gradient-to-br from-red-900 via-red-800 to-slate-900 text-white relative p-6 sm:p-8 flex flex-col justify-center overflow-hidden">
                    <!-- Subtle Background Image Overlay -->
                    <div
                        class="absolute inset-0 bg-cover bg-center opacity-20 mix-blend-overlay pointer-events-none"
                        style="background-image: url('/images/gedung-ukri.png');"
                    ></div>

                    <!-- Ambient Glow Circles -->
                    <div class="absolute -top-20 -left-20 w-60 h-60 bg-red-600/30 rounded-full blur-3xl pointer-events-none"></div>
                    <div class="absolute -bottom-20 -right-20 w-60 h-60 bg-red-500/20 rounded-full blur-3xl pointer-events-none"></div>

                    <!-- Content -->
                    <div class="relative z-10 py-4">
                        <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-white/15 backdrop-blur-md border border-white/25 text-xs font-bold text-white tracking-wide shadow-sm mb-5">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span>Portal LMSKU 2025/2026</span>
                        </div>

                        <div class="flex items-center gap-3.5 mb-5">
                            <img
                                src="/images/logo-ukri.png"
                                alt="Logo UKRI"
                                class="h-14 sm:h-15 w-auto object-contain drop-shadow bg-white/10 p-1.5 rounded-xl border border-white/20"
                            />
                            <div>
                                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white leading-tight">
                                    LMS<span class="text-red-400">KU</span>
                                </h1>
                                <p class="text-xs font-bold text-white/85 uppercase tracking-wider mt-0.5">
                                    Digital Learning Hub
                                </p>
                            </div>
                        </div>

                        <h2 class="text-lg sm:text-xl font-black text-white leading-snug tracking-tight">
                            Pendidikan Unggul &amp; Berkarakter Kebangsaan
                        </h2>

                        <p class="mt-2.5 text-xs text-white/85 leading-relaxed">
                            Akses materi kuliah daring, modul RPS interaktif, presensi real-time, dan kolaborasi civitas akademika UKRI.
                        </p>
                    </div>
                </div>

                <!-- Right Column: Login Form (7 cols on desktop) -->
                <div class="lg:col-span-7 p-6 sm:p-8 lg:p-9 flex flex-col justify-center bg-white">
                    <div class="w-full">
                        
                        <!-- Header Form -->
                        <div class="mb-5">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-red-50 text-red-700 text-[10px] font-black uppercase tracking-wider mb-2 border border-red-100">
                                Civitas Akademika
                            </span>
                            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                                Masuk ke Akun Anda
                            </h2>
                            <p class="mt-1 text-xs text-slate-500">
                                Silakan masukkan NPM, NIP, atau Email beserta kata sandi Anda untuk mengakses portal perkuliahan.
                            </p>
                        </div>

                        <!-- Status Notification -->
                        <div
                            v-if="status"
                            class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-xs font-semibold text-emerald-800 flex items-center gap-2.5"
                        >
                            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ status }}</span>
                        </div>

                        <!-- Login Form -->
                        <form @submit.prevent="submit" class="space-y-4">
                            <!-- NPM, NIP atau Email Input -->
                            <div>
                                <InputLabel for="email" class="text-slate-800 font-bold text-[11px] uppercase tracking-wider">
                                    NPM, NIP atau Email <span class="text-red-600">*</span>
                                </InputLabel>

                                <div class="relative mt-1">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                    </div>
                                    <input
                                        id="email"
                                        type="text"
                                        class="block w-full rounded-xl border border-slate-300 pl-9 pr-3.5 py-2.5 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-red-600 focus:ring-2 focus:ring-red-600/20 transition shadow-sm"
                                        placeholder="Masukkan NPM, NIP atau Email"
                                        v-model="form.email"
                                        required
                                        autofocus
                                        autocomplete="username"
                                    />
                                </div>
                                <InputError class="mt-1" :message="form.errors.email" />
                            </div>

                            <!-- Password Input -->
                            <div>
                                <InputLabel for="password" class="text-slate-800 font-bold text-[11px] uppercase tracking-wider">
                                    Kata Sandi <span class="text-red-600">*</span>
                                </InputLabel>

                                <div class="relative mt-1">
                                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                    </div>
                                    <input
                                        id="password"
                                        :type="showPassword ? 'text' : 'password'"
                                        class="block w-full rounded-xl border border-slate-300 pl-9 pr-10 py-2.5 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-red-600 focus:ring-2 focus:ring-red-600/20 transition shadow-sm"
                                        placeholder="••••••••"
                                        v-model="form.password"
                                        required
                                        autocomplete="current-password"
                                    />
                                    <button
                                        type="button"
                                        @click="showPassword = !showPassword"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 transition focus:outline-none"
                                        tabindex="-1"
                                        aria-label="Toggle password visibility"
                                    >
                                        <svg v-if="!showPassword" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg v-else class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                        </svg>
                                    </button>
                                </div>
                                <InputError class="mt-1" :message="form.errors.password" />
                            </div>

                            <!-- Options: Remember Me & Forgot Password -->
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 pt-0.5">
                                <label class="flex items-center cursor-pointer select-none">
                                    <Checkbox name="remember" v-model:checked="form.remember" />
                                    <span class="ms-2 text-xs font-semibold text-slate-600">
                                        Ingat saya di perangkat ini
                                    </span>
                                </label>

                                <Link
                                    v-if="canResetPassword"
                                    :href="route('password.request')"
                                    class="text-xs font-bold text-red-600 hover:text-red-700 hover:underline transition"
                                >
                                    Lupa kata sandi?
                                </Link>
                            </div>

                            <!-- Primary Submit Button -->
                            <button
                                type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 sm:py-3 rounded-xl bg-gradient-to-r from-red-600 via-red-600 to-red-700 hover:from-red-700 hover:to-red-800 text-white font-black text-xs sm:text-sm tracking-wide shadow-md shadow-red-600/30 hover:shadow-red-600/40 transition-all duration-200 transform hover:-translate-y-0.5 active:translate-y-0 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                                :disabled="form.processing"
                            >
                                <svg
                                    v-if="form.processing"
                                    class="animate-spin -ml-1 mr-2 h-4 w-4 text-white"
                                    xmlns="http://www.w3.org/2000/svg"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                                </svg>
                                <span>{{ form.processing ? 'Memverifikasi...' : 'Masuk ke Portal LMS' }}</span>
                            </button>
                        </form>

                        <!-- Quick Demo Login for 5 Roles -->
                        <div class="mt-4 pt-3 border-t border-slate-100">
                            <p class="text-[10px] font-black uppercase tracking-wider text-slate-400 mb-2">
                                Akses Cepat Demo (5 Role LMS):
                            </p>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5">
                                <button
                                    type="button"
                                    @click="fillCredentials('mahasiswa@ukri.ac.id')"
                                    class="px-2 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-900 border border-indigo-200 text-[11px] font-bold text-left transition flex items-center justify-between"
                                >
                                    <span>🎓 Mahasiswa</span>
                                    <span class="text-[9px] text-indigo-600 font-mono">221063...</span>
                                </button>
                                <button
                                    type="button"
                                    @click="fillCredentials('dosen@ukri.ac.id')"
                                    class="px-2 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-900 border border-red-200 text-[11px] font-bold text-left transition flex items-center justify-between"
                                >
                                    <span>👨‍🏫 Dosen</span>
                                    <span class="text-[9px] text-red-600 font-mono">198503...</span>
                                </button>
                                <button
                                    type="button"
                                    @click="fillCredentials('tu@ukri.ac.id')"
                                    class="px-2 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-900 border border-emerald-200 text-[11px] font-bold text-left transition flex items-center justify-between"
                                >
                                    <span>📋 TU FAST</span>
                                    <span class="text-[9px] text-emerald-600 font-mono">199008...</span>
                                </button>
                                <button
                                    type="button"
                                    @click="fillCredentials('akademik@ukri.ac.id')"
                                    class="px-2 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-900 border border-sky-200 text-[11px] font-bold text-left transition flex items-center justify-between"
                                >
                                    <span>🏛️ Akademik</span>
                                    <span class="text-[9px] text-sky-600 font-mono">198704...</span>
                                </button>
                                <button
                                    type="button"
                                    @click="fillCredentials('superadmin@ukri.ac.id')"
                                    class="px-2 py-1.5 rounded-lg bg-purple-50 hover:bg-purple-100 text-purple-900 border border-purple-200 text-[11px] font-bold text-left transition flex items-center justify-between col-span-2 sm:col-span-1"
                                >
                                    <span>🛡️ Super Admin</span>
                                    <span class="text-[9px] text-purple-600 font-mono">197905...</span>
                                </button>
                            </div>
                        </div>

                        <!-- Academic Support & Notice -->
                        <div class="mt-4 pt-3 border-t border-slate-100">
                            <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3">
                                <div class="flex items-start gap-2.5">
                                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-600 mt-0.5">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <div class="text-[11px]">
                                        <p class="font-bold text-slate-800">Bantuan Aktivasi Akun</p>
                                        <p class="text-slate-500 mt-0.5 leading-relaxed">
                                            Akun civitas didaftarkan oleh BAAK UKRI. Jika terkendala akses, hubungi 
                                            <a href="https://wa.me/6287779723709?text=Halo%20Admin%20LMS%20UKRI%2C%20saya%20terkendala%20akses%20login" target="_blank" rel="noopener noreferrer" class="font-bold text-red-600 hover:underline">
                                                WhatsApp Helpdesk UKRI
                                            </a>.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </GuestLayout>
</template>
