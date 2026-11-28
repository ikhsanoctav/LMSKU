<script setup>
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';

const mobileMenuOpen = ref(false);
</script>

<template>
    <!-- Top Announcement Strip (Merah Putih Resmi UKRI) -->
    <div class="bg-gradient-to-r from-red-700 via-red-600 to-red-800 text-white text-xs font-semibold py-2 px-4 shadow-sm">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
            <div class="flex items-center gap-2 text-center sm:text-left">
                <span class="inline-flex items-center justify-center px-2 py-0.5 rounded text-[10px] font-black bg-white text-red-700 tracking-wider shadow-sm">
                    UKRI RESMI
                </span>
                <span class="text-white/95">
                    Portal Pembelajaran Digital (LMS) • Semester Perkuliahan 2025/2026 Aktif
                </span>
            </div>
            <div class="hidden md:flex items-center gap-4 text-white/90 text-xs">
                <span>Layanan Bantuan: <strong class="text-white font-bold">helpdesk@ukri.ac.id</strong></span>
                <span class="text-white/40">|</span>
                <span>Bandung, Jawa Barat</span>
            </div>
        </div>
    </div>

    <!-- Main Navigation Topbar -->
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-red-100 shadow-sm shadow-red-500/5">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 sm:h-20">
                <!-- Logo & Campus Identity -->
                <Link href="/" class="flex items-center gap-2.5 sm:gap-3.5 group transition min-w-0">
                    <img
                        src="/images/logo-ukri.png"
                        alt="Lambang UKRI"
                        class="h-9 w-9 sm:h-12 sm:w-12 shrink-0 object-contain drop-shadow transition-transform duration-200 group-hover:scale-105"
                    />

                    <div class="flex flex-col min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="text-lg sm:text-2xl font-black tracking-tight text-slate-900">
                                LMS
                            </span>
                            <span class="text-lg sm:text-2xl font-black tracking-tight text-red-600">
                                UKRI
                            </span>
                            <span class="hidden sm:inline-block text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-red-100 text-red-700 ml-1">
                                Portal Akses
                            </span>
                        </div>
                        <span class="text-[9px] sm:text-xs font-bold uppercase tracking-wider text-slate-600 truncate max-w-[190px] sm:max-w-none">
                            Universitas Kebangsaan Republik Indonesia
                        </span>
                    </div>
                </Link>

                <!-- Desktop Action Links -->
                <div class="hidden sm:flex items-center gap-3">
                    <a
                        href="https://wa.me/6287779723709?text=Halo%20Admin%20LMS%20UKRI%2C%20saya%20butuh%20bantuan%20terkait%20portal%20LMS"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-600 hover:text-red-600 hover:bg-red-50 transition border border-transparent hover:border-red-100"
                    >
                        <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <span>Pusat Bantuan</span>
                    </a>

                    <Link
                        href="/"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 hover:border-red-300 text-slate-700 hover:text-red-600 font-bold text-sm shadow-sm transition group"
                    >
                        <svg class="w-4 h-4 text-red-600 transition-transform group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        <span>Kembali ke Beranda</span>
                    </Link>
                </div>

                <!-- Mobile Menu Button -->
                <button
                    type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    class="sm:hidden p-2 rounded-xl text-slate-700 hover:bg-red-50 hover:text-red-600 transition"
                    aria-label="Toggle menu"
                >
                    <svg v-if="!mobileMenuOpen" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg v-else class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Drawer -->
        <div v-show="mobileMenuOpen" class="sm:hidden border-t border-red-100 bg-white px-4 py-4 shadow-xl">
            <div class="flex flex-col gap-2">
                <Link
                    href="/"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold text-slate-700 hover:bg-red-50 hover:text-red-600"
                >
                    <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>Kembali ke Beranda</span>
                </Link>
                <a
                    href="https://wa.me/6287779723709?text=Halo%20Admin%20LMS%20UKRI%2C%20saya%20butuh%20bantuan%20terkait%20portal%20LMS"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold text-slate-700 hover:bg-red-50 hover:text-red-600"
                >
                    <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <span>Pusat Bantuan (WhatsApp)</span>
                </a>
            </div>
        </div>
    </header>
</template>
