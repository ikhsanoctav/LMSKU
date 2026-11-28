<script setup>
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import AppNotifications from '@/Components/AppNotifications.vue';

defineProps({
    isSidebarCollapsed: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['toggle-sidebar']);
</script>

<template>
    <header class="sticky top-0 z-30 flex h-20 items-center justify-between border-b border-red-100 bg-white/95 px-4 backdrop-blur-md sm:px-6 lg:px-8 shadow-sm shadow-red-500/5">
        <!-- Left Side: Sidebar Toggle Button & Breadcrumb / Title -->
        <div class="flex items-center gap-4">
            <!-- Sidebar Toggle Button -->
            <button
                type="button"
                @click="$emit('toggle-sidebar')"
                class="rounded-xl border border-slate-200 p-2.5 text-slate-700 hover:border-red-300 hover:bg-red-50 hover:text-red-600 transition focus:outline-none shadow-sm"
                :title="isSidebarCollapsed ? 'Buka Sidebar' : 'Tutup / Ciutkan Sidebar'"
                aria-label="Toggle Sidebar"
            >
                <svg v-if="!isSidebarCollapsed" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 6h16M4 12h16M4 18h7" />
                </svg>
                <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <!-- Campus & System Badge -->
            <div class="hidden sm:flex items-center gap-2.5">
                <span class="rounded-lg bg-red-50 border border-red-200 px-3 py-1 text-xs font-black text-red-700">
                    LMS UKRI
                </span>
                <span class="text-xs font-semibold text-slate-500">
                    Sistem Pembelajaran Digital Terintegrasi
                </span>
            </div>
        </div>

        <!-- Right Side: Status, Notifikasi & User Dropdown -->
        <div class="flex items-center gap-3 sm:gap-4">
            <!-- Interactive Notification Center -->
            <AppNotifications />

            <!-- User Dropdown Menu -->
            <div class="relative">
                <Dropdown align="right" width="64">
                    <template #trigger>
                        <button
                            type="button"
                            class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white p-1.5 sm:px-3 sm:py-2 text-sm font-bold text-slate-800 hover:border-red-300 hover:bg-red-50/50 transition focus:outline-none"
                        >
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-red-600 text-xs font-black text-white shadow-sm overflow-hidden">
                                <img
                                    v-if="$page.props.auth.user.avatar"
                                    :src="$page.props.auth.user.avatar"
                                    :alt="$page.props.auth.user.name"
                                    class="h-full w-full object-cover"
                                />
                                <span v-else>{{ $page.props.auth.user.name.charAt(0) }}</span>
                            </div>
                            <span class="hidden md:inline-block max-w-[120px] truncate">
                                {{ $page.props.auth.user.name }}
                            </span>
                            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                    </template>

                    <template #content>
                        <div class="border-b border-slate-100 bg-slate-50/90 px-4 py-3">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Masuk sebagai</p>
                            <p class="truncate text-xs font-black text-slate-900 mt-0.5">{{ $page.props.auth.user.name }}</p>
                            <p class="truncate text-[11px] font-mono text-slate-500">{{ $page.props.auth.user.email }}</p>
                            <div class="mt-2 flex items-center gap-1.5">
                                <span
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[10px] font-bold border"
                                    :class="{
                                        'bg-purple-100 text-purple-800 border-purple-200': ['superadmin', 'admin'].includes($page.props.auth.user.role),
                                        'bg-sky-100 text-sky-800 border-sky-200': $page.props.auth.user.role === 'akademik',
                                        'bg-emerald-100 text-emerald-800 border-emerald-200': $page.props.auth.user.role === 'tu',
                                        'bg-red-100 text-red-800 border-red-200': ['dosen', 'lecturer'].includes($page.props.auth.user.role),
                                        'bg-indigo-100 text-indigo-800 border-indigo-200': $page.props.auth.user.role === 'mahasiswa',
                                    }"
                                >
                                    {{ $page.props.auth.user.role_label || $page.props.auth.user.role }}
                                </span>
                            </div>
                        </div>

                        <div class="p-1 space-y-0.5">
                            <DropdownLink
                                :href="route('profile.edit')"
                                class="rounded-xl flex items-center gap-2.5 font-bold text-slate-700 hover:text-red-700 hover:bg-red-50 px-3 py-2 text-xs transition"
                            >
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <span>Profil Saya</span>
                            </DropdownLink>
                            <div class="border-t border-slate-100 my-1"></div>
                            <DropdownLink
                                :href="route('logout')"
                                method="post"
                                as="button"
                                class="rounded-xl w-full text-left font-bold text-red-600 hover:text-red-700 hover:bg-red-50 px-3 py-2 text-xs flex items-center gap-2.5 transition"
                            >
                                <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                <span>Keluar Sistem</span>
                            </DropdownLink>
                        </div>
                    </template>
                </Dropdown>
            </div>
        </div>
    </header>
</template>
