<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const role = computed(() => user.value?.role || 'mahasiswa');
const isStudent = computed(() => role.value === 'mahasiswa');
const isAdmin = computed(() => role.value === 'admin');
const isLecturer = computed(() => role.value === 'dosen' || role.value === 'lecturer');

const isOpen = ref(false);
const activeTab = ref('all'); // 'all' | 'unread'
const dropdownRef = ref(null);

const storageKey = computed(() => `lms_ukri_read_notifs_${user.value?.id || 'guest'}`);

const getInitialNotificationsForRole = (currentRole) => {
    // 1. NOTIFIKASI KHUSUS SUPERADMIN
    if (currentRole === 'superadmin' || currentRole === 'admin') {
        return [
            {
                id: 'adm-0',
                type: 'roles',
                title: 'Manajemen 5 Role Sistem Aktif',
                message: 'Hak akses peran (Mahasiswa, Dosen, TU, Akademik, Superadmin) telah dikonfigurasi dan diverifikasi.',
                time: 'Baru saja',
                read: false,
                url: '/admin/users',
                badge: '5 Role Terverifikasi',
                badgeColor: 'bg-purple-50 text-purple-700 border-purple-200',
                icon: '🛡️',
            },
            {
                id: 'adm-1',
                type: 'provisioning',
                title: 'Auto-Provisioning SIAKAD Selesai',
                message: 'Sinkronisasi batch master kelas & KRS semester 2025/2026 Genap berhasil memproses 12 mata kuliah dan 148 enrollment mahasiswa.',
                time: '15 menit yang lalu',
                read: false,
                url: '/admin/provisioning',
                badge: 'Provisioning',
                badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                icon: '⚡',
            },
            {
                id: 'adm-2',
                type: 'queue',
                title: 'Transmisi Outbound Nilai Berhasil',
                message: 'Background Queue Worker telah mentransmisikan seluruh antrean nilai dosen ke API SIAKAD tanpa kegagalan.',
                time: '1 jam yang lalu',
                read: false,
                url: '/admin/sync-logs',
                badge: 'Queue Normal',
                badgeColor: 'bg-indigo-50 text-indigo-700 border-indigo-200',
                icon: '🔄',
            },
            {
                id: 'adm-3',
                type: 'audit',
                title: 'Audit Log Keamanan Sistem',
                message: 'Tidak ditemukan anomali autentikasi SSO atau transmisi data API SIAKAD dalam 24 jam terakhir.',
                time: '4 jam yang lalu',
                read: true,
                url: '/admin/dashboard',
                badge: 'Sistem Aman',
                badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                icon: '🛡️',
            },
        ];
    }

    // 1b. NOTIFIKASI KHUSUS BAGIAN AKADEMIK (BAAK)
    if (currentRole === 'akademik') {
        return [
            {
                id: 'akd-1',
                type: 'siakad',
                title: 'Validasi KRS Semester Genap Selesai',
                message: '148 Kartu Rencana Studi (KRS) mahasiswa telah diverifikasi dan disinkronkan ke LMS UKRI.',
                time: '20 menit yang lalu',
                read: false,
                url: '/admin/provisioning',
                badge: 'KRS Valid',
                badgeColor: 'bg-sky-50 text-sky-700 border-sky-200',
                icon: '🏛️',
            },
            {
                id: 'akd-2',
                type: 'logs',
                title: 'Log Sinkronisasi Nilai Dosen',
                message: 'Rekap nilai matakuliah Pemrograman Web Lanjut berhasil diterima dari dosen pengampu.',
                time: '1 jam yang lalu',
                read: false,
                url: '/admin/sync-logs',
                badge: 'Nilai Masuk',
                badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                icon: '📊',
            },
            {
                id: 'akd-3',
                type: 'roster',
                title: 'Jadwal Perkuliahan 16 Pertemuan',
                message: 'Jadwal tatap muka dan online semester genap telah terdistribusi ke seluruh modul dosen.',
                time: '3 jam yang lalu',
                read: true,
                url: '/admin/dashboard',
                badge: 'Jadwal Rilis',
                badgeColor: 'bg-indigo-50 text-indigo-700 border-indigo-200',
                icon: '📅',
            },
        ];
    }

    // 1c. NOTIFIKASI KHUSUS TATA USAHA (TU)
    if (currentRole === 'tu') {
        return [
            {
                id: 'tu-1',
                type: 'attendance',
                title: 'Rekap Presensi Perkuliahan Tersedia',
                message: 'Daftar kehadiran mahasiswa dan berita acara perkuliahan minggu ke-8 siap untuk dicetak dan diarsipkan.',
                time: '30 menit yang lalu',
                read: false,
                url: '/admin/dashboard',
                badge: 'Presensi Siap',
                badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                icon: '📋',
            },
            {
                id: 'tu-2',
                type: 'students',
                title: 'Verifikasi Berkas Mahasiswa',
                message: 'Terdapat pembaruan data biodata dan nomor induk 5 mahasiswa baru di FAST UKRI.',
                time: '2 jam yang lalu',
                read: false,
                url: '/admin/users',
                badge: 'Data Mahasiswa',
                badgeColor: 'bg-sky-50 text-sky-700 border-sky-200',
                icon: '👥',
            },
            {
                id: 'tu-3',
                type: 'roster',
                title: 'Roster Kelas FAST Semester Genap',
                message: 'Daftar pembagian kelas IF-22-A dan IF-22-B telah disinkronkan dengan BAAK.',
                time: '5 jam yang lalu',
                read: true,
                url: '/admin/provisioning',
                badge: 'Roster Aktif',
                badgeColor: 'bg-amber-50 text-amber-700 border-amber-200',
                icon: '🏛️',
            },
        ];
    }

    // 2. NOTIFIKASI KHUSUS DOSEN PENGAMPU
    if (currentRole === 'dosen' || currentRole === 'lecturer') {
        const firstCourseId = page.props.lecturer_courses?.[0]?.id || 1;
        return [
            {
                id: 'dsn-1',
                type: 'submission',
                title: 'Submisi Tugas Baru Masuk',
                message: 'Aditya Pratama (2210631170001) telah mengumpulkan Tugas 1: Perancangan UI/UX & Layout.',
                time: '10 menit yang lalu',
                read: false,
                url: '/lecturer/assignments/1/grade',
                badge: 'Tepat Waktu',
                badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                icon: '📝',
            },
            {
                id: 'dsn-2',
                type: 'siakad',
                title: 'Sinkronisasi Nilai SIAKAD Berhasil',
                message: 'Payload rekap nilai IF-301 Kelas IF-22-A berhasil diproses dan dikonfirmasi oleh background worker SIAKAD UKRI.',
                time: '35 menit yang lalu',
                read: false,
                url: `/lecturer/courses/${firstCourseId}/gradebook`,
                badge: 'SIAKAD Sukses',
                badgeColor: 'bg-indigo-50 text-indigo-700 border-indigo-200',
                icon: '🔄',
            },
            {
                id: 'dsn-3',
                type: 'late',
                title: 'Submisi Toleransi Keterlambatan',
                message: 'Dwi Lestari (2210631170004) mengumpulkan tugas melewati batas dengan toleransi keterlambatan sistem.',
                time: '2 jam yang lalu',
                read: false,
                url: '/lecturer/assignments/1/grade',
                badge: 'Terlambat',
                badgeColor: 'bg-amber-50 text-amber-700 border-amber-200',
                icon: '⚠️',
            },
            {
                id: 'dsn-4',
                type: 'academic',
                title: 'Jadwal Silabus Pertemuan 8 (UTS)',
                message: 'Batas akhir unggah RPS dan silabus perkuliahan pekan depan memasuki jadwal Ujian Tengah Semester.',
                time: '1 hari yang lalu',
                read: true,
                url: `/lecturer/courses/${firstCourseId}`,
                badge: 'Akademik BAAK',
                badgeColor: 'bg-slate-100 text-slate-700 border-slate-200',
                icon: '📅',
            },
            {
                id: 'dsn-5',
                type: 'attendance',
                title: 'Presensi Kelas Terverifikasi',
                message: 'Presensi Pertemuan 4 kelas Pemrograman Berbasis Web telah terekam lengkap (31 Hadir, 2 Izin).',
                time: '2 hari yang lalu',
                read: true,
                url: `/lecturer/courses/${firstCourseId}`,
                badge: 'Presensi Kelas',
                badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                icon: '👥',
            },
        ];
    }

    // 3. NOTIFIKASI KHUSUS MAHASISWA
    const studentCourseId1 = page.props.student_courses?.[0]?.id || 1;
    const studentCourseId2 = page.props.student_courses?.[1]?.id || studentCourseId1;
    return [
        {
            id: 'mhs-1',
            type: 'assignment',
            title: 'Tugas Baru Diterbitkan',
            message: 'Dr. Ir. Fauzi Hasan, M.Kom. telah menerbitkan Tugas 2: Pembuatan REST API & Database Migration pada kelas Pemrograman Berbasis Web.',
            time: '25 menit yang lalu',
            read: false,
            url: `/student/courses/${studentCourseId1}`,
            badge: 'Tugas Aktif',
            badgeColor: 'bg-red-50 text-red-700 border-red-200',
            icon: '📝',
        },
        {
            id: 'mhs-2',
            type: 'grade',
            title: 'Nilai Tugas Telah Diterbitkan',
            message: 'Nilai Tugas 1: Perancangan UI/UX & Layout Anda telah dinilai oleh Dosen. Skor: 92/100 (Catatan: "Implementasi CSS dan layout grid sangat rapi").',
            time: '2 jam yang lalu',
            read: false,
            url: `/student/courses/${studentCourseId1}`,
            badge: 'Nilai Masuk',
            badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
            icon: '🌟',
        },
        {
            id: 'mhs-3',
            type: 'material',
            title: 'Materi Pertemuan Baru Diunggah',
            message: 'Materi & modul perkuliahan Pertemuan 5: Arsitektur RESTful Service & JSON Web Token telah tersedia untuk dipelajari.',
            time: '5 jam yang lalu',
            read: false,
            url: `/student/courses/${studentCourseId1}`,
            badge: 'Materi Kuliah',
            badgeColor: 'bg-blue-50 text-blue-700 border-blue-200',
            icon: '📚',
        },
        {
            id: 'mhs-4',
            type: 'attendance',
            title: 'Presensi Kehadiran Terverifikasi',
            message: 'Presensi perkuliahan Pertemuan 4 telah tercatat Hadir (100%) dan tersinkronisasi otomatis dengan SIAKAD UKRI.',
            time: '1 hari yang lalu',
            read: true,
            url: `/student/courses/${studentCourseId2}`,
            badge: 'Hadir 100%',
            badgeColor: 'bg-indigo-50 text-indigo-700 border-indigo-200',
            icon: '✅',
        },
        {
            id: 'mhs-5',
            type: 'academic',
            title: 'Status Rencana Studi (KRS) BAAK',
            message: 'Rencana Studi (KRS) semester Genap Anda sebanyak 20 SKS telah disetujui resmi oleh Dosen Pembimbing Akademik dan BAAK.',
            time: '2 hari yang lalu',
            read: true,
            url: '/profile',
            badge: 'KRS Disetujui',
            badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
            icon: '🎓',
        },
    ];
};

const notifications = ref([]);

const initNotifications = () => {
    const currentRole = role.value;
    const items = getInitialNotificationsForRole(currentRole);

    try {
        if (typeof window !== 'undefined') {
            const saved = localStorage.getItem(storageKey.value);
            if (saved) {
                const readIds = JSON.parse(saved);
                if (Array.isArray(readIds)) {
                    items.forEach(n => {
                        if (readIds.includes(n.id)) {
                            n.read = true;
                        }
                    });
                }
            }
        }
    } catch (e) {
        console.error('Gagal memuat status notifikasi', e);
    }

    notifications.value = items;
};

const unreadCount = computed(() => notifications.value.filter(n => !n.read).length);

const filteredNotifications = computed(() => {
    if (activeTab.value === 'unread') {
        return notifications.value.filter(n => !n.read);
    }
    return notifications.value;
});

const saveReadStatus = () => {
    try {
        if (typeof window !== 'undefined') {
            const readIds = notifications.value.filter(n => n.read).map(n => n.id);
            localStorage.setItem(storageKey.value, JSON.stringify(readIds));
        }
    } catch (e) {
        console.error('Gagal menyimpan status notifikasi', e);
    }
};

const markAsRead = (id) => {
    const item = notifications.value.find(n => n.id === id);
    if (item && !item.read) {
        item.read = true;
        saveReadStatus();
    }
};

const markAllAsRead = () => {
    notifications.value.forEach(n => {
        n.read = true;
    });
    saveReadStatus();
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

watch(() => role.value, () => {
    initNotifications();
});

onMounted(() => {
    initNotifications();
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
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-black uppercase tracking-wider text-slate-900">
                                Notifikasi
                            </span>
                            <span
                                v-if="unreadCount > 0"
                                class="rounded bg-red-600 px-1.5 py-0.5 text-[10px] font-black text-white"
                            >
                                {{ unreadCount }} Baru
                            </span>
                        </div>
                        <button
                            v-if="unreadCount > 0"
                            type="button"
                            @click="markAllAsRead"
                            class="text-[11px] font-bold text-red-700 hover:text-red-800 hover:underline transition"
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
                                    @click="markAsRead(item.id); closeDropdown()"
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
                            {{
                                isStudent
                                    ? 'Semua materi kuliah dan penugasan telah Anda pantau.'
                                    : isAdmin
                                    ? 'Semua antrean transaksi dan log SIAKAD telah Anda pantau.'
                                    : 'Semua submisi dan progres perkuliahan telah Anda pantau.'
                            }}
                        </p>
                    </div>
                </div>

                <!-- Footer -->
                <div class="border-t border-slate-200 bg-slate-50 px-4 py-2.5 text-center">
                    <span class="text-[10px] font-bold text-slate-500">
                        {{
                            isStudent
                                ? 'Notifikasi akademik & penugasan tersinkronisasi dengan SIAKAD UKRI'
                                : isAdmin
                                ? 'Monitoring otomatis queue & background worker SIAKAD UKRI'
                                : 'Pemberitahuan aktivitas kelas tersinkronisasi dengan SIAKAD UKRI'
                        }}
                    </span>
                </div>
            </div>
        </Transition>
    </div>
</template>
