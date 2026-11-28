<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { router } from '@inertiajs/vue3';
import AppSidebar from '@/Components/AppSidebar.vue';
import AppTopbar from '@/Components/AppTopbar.vue';

const isMobileOpen = ref(false);
const isCollapsed = ref(false);

let unregisterRouterHook = null;

onMounted(() => {
    const savedState = localStorage.getItem('lms_sidebar_collapsed');
    if (savedState !== null) {
        isCollapsed.value = savedState === 'true';
    }

    // Auto-close mobile drawer on any page navigation
    unregisterRouterHook = router.on('navigate', () => {
        isMobileOpen.value = false;
    });
});

onUnmounted(() => {
    if (unregisterRouterHook) {
        unregisterRouterHook();
    }
});

const handleToggleSidebar = () => {
    if (typeof window !== 'undefined' && window.innerWidth < 1024) {
        isMobileOpen.value = !isMobileOpen.value;
    } else {
        isCollapsed.value = !isCollapsed.value;
        localStorage.setItem('lms_sidebar_collapsed', isCollapsed.value ? 'true' : 'false');
    }
};

const handleToggleCollapse = () => {
    isCollapsed.value = !isCollapsed.value;
    localStorage.setItem('lms_sidebar_collapsed', isCollapsed.value ? 'true' : 'false');
};
</script>

<template>
    <div class="h-screen overflow-hidden bg-slate-50 flex font-sans antialiased text-slate-800">
        <!-- SEPARATE MODULAR SIDEBAR (FIXED FULL HEIGHT) -->
        <AppSidebar
            :is-mobile-open="isMobileOpen"
            :is-collapsed="isCollapsed"
            @close-mobile="isMobileOpen = false"
            @toggle-collapse="handleToggleCollapse"
        />

        <!-- MAIN CONTENT AREA (FIXED HEIGHT, INNER SCROLL ON MAIN ONLY) -->
        <div class="flex flex-1 flex-col h-screen min-w-0 overflow-hidden transition-all duration-300">
            <!-- SEPARATE MODULAR TOPBAR (FIXED AT TOP) -->
            <AppTopbar
                class="shrink-0"
                :is-sidebar-collapsed="isCollapsed"
                @toggle-sidebar="handleToggleSidebar"
            />

            <!-- Page Heading (Optional, Stays Fixed) -->
            <header
                v-if="$slots.header"
                class="shrink-0 border-b border-red-100 bg-white py-4 sm:py-6 px-3 sm:px-6 lg:px-8 shadow-sm"
            >
                <div class="mx-auto max-w-[1600px]">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Main Content Body (ONLY THIS SCROLLS) -->
            <main class="flex-1 overflow-y-auto p-3 sm:p-6 lg:p-8">
                <div class="mx-auto max-w-[1600px]">
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
