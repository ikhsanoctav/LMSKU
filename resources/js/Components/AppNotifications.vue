<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const role = computed(() => user.value?.role || 'mahasiswa');
const isStudent = computed(() => role.value === 'mahasiswa');
const isAdminStaff = computed(() => ['superadmin', 'admin', 'akademik', 'tu'].includes(role.value));

const isOpen = ref(false);
const activeTab = ref('all'); // 'all' | 'unread'
const dropdownRef = ref(null);
const localReadIds = ref(new Set());

const notificationPayload = computed(() => page.props.notifications || {
    items: [],
    unread_count: 0,
    footer_text: '',
    empty_text: '',
});

const notifications = computed(() => {
    const serverItems = notificationPayload.value.items || [];
    return serverItems.map((item) => ({
        ...item,
        read: Boolean(item.read) || localReadIds.value.has(item.id),
    }));
});

const unreadCount = computed(() => notifications.value.filter((n) => !n.read).length);

const filteredNotifications = computed(() => {
    if (activeTab.value === 'unread') {
        return notifications.value.filter((n) => !n.read);
    }
    return notifications.value;
});

const footerText = computed(() => {
    if (notificationPayload.value.footer_text) {
        return notificationPayload.value.footer_text;
    }
    if (isStudent.value) {
        return 'Notifikasi akademik & penugasan tersinkronisasi dengan SIAKAD';
    }
    if (isAdminStaff.value) {
        return 'Monitoring aktivitas akademik & integrasi SIAKAD';
    }
    return 'Pemberitahuan aktivitas kelas tersinkronisasi dengan SIAKAD';
});

const emptyText = computed(() => {
    if (notificationPayload.value.empty_text) {
        return notificationPayload.value.empty_text;
    }
    if (isStudent.value) {
        return 'Semua materi kuliah dan penugasan Anda telah dipantau.';
    }
    if (isAdminStaff.value) {
        return 'Semua antrean transaksi dan monitoring sistem telah Anda pantau.';
    }
    return 'Semua submisi dan progres perkuliahan kelas Anda telah dipantau.';
});

const roleLabel = computed(() => user.value?.role_label || role.value);

const markAsRead = (id) => {
    const item = notifications.value.find((n) => n.id === id);
    if (!item || item.read) {
        return;
    }

    const updated = new Set(localReadIds.value);
    updated.add(id);
    localReadIds.value = updated;

    if (typeof window !== 'undefined' && window.axios) {
        window.axios.post(route('notifications.read'), { id }).catch(() => {
            // Biarkan status baca tetap terkelola tanpa memblokir navigasi pengguna
        });
    }
};

const markAllAsRead = () => {
    const unreadIds = notifications.value.filter((n) => !n.read).map((n) => n.id);
    if (unreadIds.length === 0) {
        return;
    }

    const updated = new Set(localReadIds.value);
    unreadIds.forEach((id) => updated.add(id));
    localReadIds.value = updated;

    if (typeof window !== 'undefined' && window.axios) {
        window.axios.post(route('notifications.read-all'), { ids: unreadIds }).catch(() => {
            // Abaikan kegagalan sementara jaringan agar UI tetap responsif
        });
    }
};

const toggleDropdown = () => {
    isOpen.value = !isOpen.value;
};

const closeDropdown = () => {
    isOpen.value = false;
};

const handleClickOutside = (event) => {
    if (dropdownRef.value && !dropdownRef.value.contains(event.target)) {
        closeDropdown();
    }
};

const handleKeyDown = (event) => {
    if (event.key === 'Escape') {
        closeDropdown();
    }
};

watch(() => user.value?.id, () => {
    localReadIds.value = new Set();
    activeTab.value = 'all';
    closeDropdown();
});

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
    document.addEventListener('keydown', handleKeyDown);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
    document.removeEventListener('keydown', handleKeyDown);
});
</script>

<template>
    <div class="relative" ref="dropdownRef">
        <!-- Bell Icon Button -->
        <button
            type="button"
            @click.stop="toggleDropdown"
            :class="[
                'relative rounded-xl border p-2.5 transition focus:outline-none',
                isOpen
                    ? 'border-red-600 bg-red-50 text-red-700 ring-2 ring-red-500/20'
                    : 'border-slate-200 text-slate-700 hover:border-red-300 hover:bg-red-50/50 hover:text-red-700'
            ]"
            aria-label="Pusat Notifikasi"
            :aria-expanded="isOpen"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"
                />
            </svg>

            <!-- Unread Badge Counter -->
            <span
                v-if="unreadCount > 0"
                class="absolute -top-1 -right-1 flex h-5 min-w-[20px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-black text-white ring-2 ring-white shadow-sm"
            >
                {{ unreadCount }}
            </span>
        </button>

        <!-- Notification Panel / Dropdown (Solid Surface Minimalist) -->
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="transform scale-95 opacity-0"
            enter-to-class="transform scale-100 opacity-100"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="transform scale-100 opacity-100"
            leave-to-class="transform scale-95 opacity-0"
        >
            <div
                v-if="isOpen"
                class="fixed inset-x-3 top-20 sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-96 rounded-2xl border border-slate-200 bg-white shadow-2xl z-50 overflow-hidden font-sans max-h-[85vh] sm:max-h-[600px] flex flex-col"
            >
                <!-- Panel Header -->
                <div class="border-b border-slate-200 bg-slate-50 px-4 py-3 sm:px-5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="text-xs font-black uppercase tracking-wider text-slate-900">
                                Notifikasi
                            </span>
                            <span
                                v-if="unreadCount > 0"
                                class="rounded bg-red-600 px-1.5 py-0.5 text-[10px] font-black text-white shrink-0"
                            >
                                {{ unreadCount }} Baru
                            </span>
                            <span class="hidden sm:inline-flex max-w-[115px] truncate rounded bg-white border border-slate-200 px-1.5 py-0.5 text-[10px] font-bold text-slate-600">
                                {{ roleLabel }}
                            </span>
                        </div>
                        <button
                            v-if="unreadCount > 0"
                            type="button"
                            @click="markAllAsRead"
                            class="text-[11px] font-bold text-red-700 hover:text-red-800 hover:underline transition shrink-0"
                        >
                            Tandai semua dibaca
                        </button>
                    </div>

                    <!-- Filter Tabs -->
                    <div class="mt-3 flex gap-2">
                        <button
                            type="button"
                            @click="activeTab = 'all'"
                            :class="[
                                'rounded-lg px-2.5 py-1 text-xs font-black transition',
                                activeTab === 'all'
                                    ? 'bg-slate-900 text-white'
                                    : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100'
                            ]"
                        >
                            Semua ({{ notifications.length }})
                        </button>
                        <button
                            type="button"
                            @click="activeTab = 'unread'"
                            :class="[
                                'rounded-lg px-2.5 py-1 text-xs font-black transition',
                                activeTab === 'unread'
                                    ? 'bg-slate-900 text-white'
                                    : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100'
                            ]"
                        >
                            Belum Dibaca ({{ unreadCount }})
                        </button>
                    </div>
                </div>

                <!-- Notifications List -->
                <div class="max-h-[380px] overflow-y-auto divide-y divide-slate-100">
                    <div
                        v-for="item in filteredNotifications"
                        :key="item.id"
                        :class="[
                            'group flex items-start gap-3 p-4 transition hover:bg-slate-50/80 cursor-pointer',
                            !item.read ? 'bg-red-50/20' : 'bg-white'
                        ]"
                        @click="markAsRead(item.id)"
                    >
                        <!-- Icon -->
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 border border-slate-200 text-sm">
                            {{ item.icon }}
                        </div>

                        <!-- Content -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-black text-slate-900 truncate">
                                    {{ item.title }}
                                </p>
                                <span
                                    :class="[
                                        'shrink-0 text-[10px] font-black px-1.5 py-0.5 rounded border',
                                        item.badgeColor
                                    ]"
                                >
                                    {{ item.badge }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-600 leading-snug line-clamp-2">
                                {{ item.message }}
                            </p>
                            <div class="mt-2 flex items-center justify-between">
                                <span class="text-[10px] font-medium text-slate-400">
                                    {{ item.time }}
                                </span>
                                <Link
                                    v-if="item.url"
                                    :href="item.url"
                                    @click.stop="markAsRead(item.id); closeDropdown()"
                                    class="text-[11px] font-bold text-red-700 hover:underline flex items-center gap-1"
                                >
                                    <span>Buka</span>
                                    <span>&rarr;</span>
                                </Link>
                            </div>
                        </div>

                        <!-- Unread Dot -->
                        <div
                            v-if="!item.read"
                            class="h-2 w-2 shrink-0 rounded-full bg-red-600 mt-1.5"
                            title="Belum dibaca"
                        ></div>
                    </div>

                    <!-- Empty State -->
                    <div
                        v-if="filteredNotifications.length === 0"
                        class="p-8 text-center"
                    >
                        <div class="text-3xl mb-2">🎉</div>
                        <p class="text-xs font-black text-slate-800">
                            Tidak ada notifikasi baru
                        </p>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            {{ emptyText }}
                        </p>
                    </div>
                </div>

                <!-- Footer -->
                <div class="border-t border-slate-200 bg-slate-50 px-4 py-2.5 text-center">
                    <span class="block truncate text-[10px] font-bold text-slate-500">
                        {{ footerText }}
                    </span>
                </div>
            </div>
        </Transition>
    </div>
</template>
