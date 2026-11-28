<script setup>
import { Link } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted } from 'vue';

defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
});

const mobileMenuOpen = ref(false);
const activeSection = ref('beranda');

const navItems = [
    { id: 'beranda', label: 'Beranda' },
    { id: 'fakultas', label: 'Fakultas' },
    { id: 'faq', label: 'Bantuan' },
];

const updateActiveSection = () => {
    const scrollPosition = window.scrollY + 160;
    for (const item of [...navItems].reverse()) {
        const el = document.getElementById(item.id);
        if (el && el.offsetTop <= scrollPosition) {
            activeSection.value = item.id;
            return;
        }
    }
    activeSection.value = 'beranda';
};

onMounted(() => {
    window.addEventListener('scroll', updateActiveSection, { passive: true });
    updateActiveSection();
});

onUnmounted(() => {
    window.removeEventListener('scroll', updateActiveSection);
});
</script>

<template>
    <!-- Top Announcement Strip (Merah Putih) -->
    <div class="bg-gradient-to-r from-red-700 via-red-600 to-red-800 text-white text-xs font-semibold py-2 px-3 sm:px-4 shadow-sm">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-1.5 sm:gap-2">
            <div class="flex items-center gap-2 text-center sm:text-left flex-wrap justify-center sm:justify-start">
                <span class="inline-flex items-center justify-center px-2 py-0.5 rounded text-[10px] font-black bg-white text-red-700 tracking-wider shrink-0">
                    UKRI RESMI
                </span>
                <span class="text-white/95 text-[11px] sm:text-xs">
                    Portal Akademik Digital &bull; Semester Genap 2025/2026 Aktif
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
                <!-- Logo & Campus Title -->
                <a href="#beranda" class="flex items-center gap-2.5 sm:gap-3.5 min-w-0">
                    <img
                        src="/images/logo-ukri.png"
                        alt="Lambang UKRI"
                        class="h-9 w-9 sm:h-12 sm:w-12 shrink-0 object-contain drop-shadow transition-transform duration-200 hover:scale-105"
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
                                Digital Learning
                            </span>
                        </div>
                        <span class="text-[9px] sm:text-xs font-bold uppercase tracking-wider text-slate-600 truncate max-w-[190px] sm:max-w-none">
                            Universitas Kebangsaan Republik Indonesia
                        </span>
                    </div>
                </a>

                <!-- Desktop Nav Links with Active Color Indicator -->
                <nav class="hidden lg:flex items-center gap-2">
                    <a
                        v-for="item in navItems"
                        :key="item.id"
                        :href="'#' + item.id"
                        @click="activeSection = item.id"
                        :class="[
                            'relative px-4 py-2 text-sm font-black transition-all duration-200 rounded-xl',
                            activeSection === item.id
                                ? 'text-red-600 bg-red-50 shadow-sm'
                                : 'text-slate-700 hover:text-red-600 hover:bg-slate-50'
                        ]"
                    >
                        <span>{{ item.label }}</span>
                        <!-- Bottom active underline accent -->
                        <span
                            v-if="activeSection === item.id"
                            class="absolute -bottom-1 left-4 right-4 h-0.5 bg-red-600 rounded-full"
                        ></span>
                    </a>
                </nav>

                <!-- Auth Buttons -->
                <div v-if="canLogin" class="hidden sm:flex items-center gap-3">
                    <template v-if="$page.props.auth.user">
                        <Link
                            :href="route('dashboard')"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-sm shadow-md shadow-red-600/25 transition focus:ring-2 focus:ring-red-500"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                            </svg>
                            <span>Buka Dashboard</span>
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-sm shadow-md shadow-red-600/25 transition focus:ring-2 focus:ring-red-500"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                            </svg>
                            <span>Masuk Portal</span>
                        </Link>
                    </template>
                </div>

                <!-- Mobile Menu Button -->
                <button
                    type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    class="lg:hidden p-2 rounded-xl text-slate-700 hover:bg-red-50 hover:text-red-600 transition"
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

        <!-- Mobile Drawer Menu -->
        <div v-show="mobileMenuOpen" class="lg:hidden border-t border-red-100 bg-white px-4 py-6 shadow-xl">
            <nav class="flex flex-col gap-2">
                <a
                    v-for="item in navItems"
                    :key="item.id"
                    @click="mobileMenuOpen = false; activeSection = item.id"
                    :href="'#' + item.id"
                    :class="[
                        'px-4 py-2.5 rounded-xl text-sm font-black transition',
                        activeSection === item.id
                            ? 'bg-red-50 text-red-600 border-l-4 border-red-600'
                            : 'text-slate-700 hover:bg-slate-50 hover:text-red-600'
                    ]"
                >
                    {{ item.label }}
                </a>
            </nav>
            <div v-if="canLogin" class="mt-4 pt-4 border-t border-slate-100 flex flex-col gap-2">
                <template v-if="$page.props.auth.user">
                    <Link :href="route('dashboard')" class="w-full py-3 rounded-xl bg-red-600 text-white text-center font-bold text-sm shadow-md">
                        Buka Dashboard
                    </Link>
                </template>
                <template v-else>
                    <Link :href="route('login')" class="w-full py-3 rounded-xl bg-red-600 text-white text-center font-bold text-sm shadow-md">
                        Masuk Portal LMS
                    </Link>
                </template>
            </div>
        </div>
    </header>
</template>
