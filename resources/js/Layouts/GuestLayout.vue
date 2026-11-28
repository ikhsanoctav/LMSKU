<script setup>
import AuthNavbar from '@/Components/AuthNavbar.vue';
import { Link } from '@inertiajs/vue3';

defineProps({
    card: {
        type: Boolean,
        default: true,
    },
    maxWidth: {
        type: String,
        default: 'max-w-md',
    },
});
</script>

<template>
    <div class="min-h-screen flex flex-col bg-slate-100 selection:bg-red-600 selection:text-white font-sans relative">
        <!-- Topbar UKRI LMS -->
        <AuthNavbar />

        <!-- Main Content Area with Bright Campus Building Backdrop -->
        <main class="flex-1 relative flex flex-col justify-center items-center px-4 py-4 sm:px-6 lg:px-8 overflow-hidden">
            <!-- Fullscreen Campus Background Image (Cerah & Jelas) -->
            <div class="absolute inset-0 z-0 pointer-events-none">
                <img
                    src="/images/gedung-ukri.png"
                    alt="Gedung Kampus UKRI"
                    class="w-full h-full object-cover object-center"
                />
                <!-- Soft, Light Overlay so building remains clearly visible & daytime-bright -->
                <div class="absolute inset-0 bg-white/20"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-white/70 via-transparent to-white/40"></div>
            </div>

            <!-- Content Area (Above Background) -->
            <div class="relative z-10 w-full flex flex-col items-center">
                <template v-if="card">
                    <div class="flex flex-col items-center gap-3 mb-6">
                        <Link href="/" class="transition hover:scale-105">
                            <img src="/images/logo-ukri.png" alt="Logo UKRI" class="h-16 w-auto object-contain drop-shadow bg-white/90 p-2 rounded-2xl backdrop-blur-md border border-white/60 shadow-md" />
                        </Link>
                        <div class="text-center">
                            <h1 class="text-2xl font-black text-slate-900 tracking-tight drop-shadow-sm">
                                LMS <span class="text-red-600">UKRI</span>
                            </h1>
                            <p class="text-xs font-bold text-slate-700 uppercase tracking-wider mt-0.5 drop-shadow-sm">
                                Universitas Kebangsaan Republik Indonesia
                            </p>
                        </div>
                    </div>

                    <div
                        :class="[
                            'w-full overflow-hidden bg-white/95 backdrop-blur-md px-8 py-8 shadow-2xl shadow-slate-900/15 sm:rounded-2xl border border-white/60',
                            maxWidth
                        ]"
                    >
                        <slot />
                    </div>
                </template>
                <template v-else>
                    <slot />
                </template>
            </div>
        </main>

        <!-- Clean Bright Footer -->
        <footer class="relative z-10 border-t border-slate-200/80 bg-white/90 backdrop-blur-md py-4 px-4 text-center text-xs font-semibold text-slate-600">
            <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
                <span>&copy; {{ new Date().getFullYear() }} Universitas Kebangsaan Republik Indonesia. Hak Cipta Dilindungi.</span>
                <div class="flex items-center gap-4 text-slate-500">
                    <a href="https://ukri.ac.id" target="_blank" class="hover:text-red-600 transition">Portal Resmi UKRI</a>
                    <span>&bull;</span>
                    <a href="https://wa.me/6287779723709?text=Halo%20Helpdesk%20LMS%20UKRI%2C%20saya%20butuh%20bantuan" target="_blank" rel="noopener noreferrer" class="hover:text-red-600 transition">Helpdesk BAAK (WA)</a>
                </div>
            </div>
        </footer>
    </div>
</template>
