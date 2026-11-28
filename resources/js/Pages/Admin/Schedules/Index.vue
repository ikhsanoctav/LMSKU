<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    courses: {
        type: Object,
        required: true,
    },
    lecturers: {
        type: Array,
        required: true,
    },
    departments: {
        type: Array,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ day: 'all', department: 'all', search: '' }),
    },
    stats: {
        type: Object,
        required: true,
    },
    daysList: {
        type: Array,
        required: true,
    },
});

const searchQuery = ref(props.filters.search || '');
const selectedDay = ref(props.filters.day || 'all');
const selectedDept = ref(props.filters.department || 'all');

const applyFilters = () => {
    router.get(
        route('admin.schedules.index'),
        {
            day: selectedDay.value,
            department: selectedDept.value,
            search: searchQuery.value,
        },
        { preserveState: true, replace: true }
    );
};

// Edit Schedule Modal
const showEditModal = ref(false);
const courseToEdit = ref(null);

// List of Standard Rooms at UKRI
const roomGroups = [
    {
        label: 'Laboratorium Komputer & Teknologi (Halimun & FAST)',
        rooms: [
            'Lab Komputer 301 (Kampus Halimun)',
            'Lab Komputer 302 (Kampus Halimun)',
            'Lab Jaringan & Keamanan Komputer',
            'Lab Rekayasa Perangkat Lunak (FAST)',
            'Lab Kecerdasan Buatan & Multimedia',
        ],
    },
    {
        label: 'Smart Classroom & Teater',
        rooms: [
            'Smart Classroom 201',
            'Smart Classroom 202',
            'Auditorium Utama UKRI (Lt. 3)',
        ],
    },
    {
        label: 'Ruang Perkuliahan Teori Kampus UKRI',
        rooms: [
            'Ruang 304 Gedung A UKRI',
            'Ruang 405 Gedung B UKRI',
            'Ruang 203 Gedung Rektorat UKRI',
            'Ruang 101 Gedung A UKRI',
            'Ruang 102 Gedung A UKRI',
            'Ruang 201 Gedung B UKRI',
            'Ruang 202 Gedung B UKRI',
        ],
    },
];

const allKnownRooms = roomGroups.flatMap(g => g.rooms);
const selectedRoomType = ref('preset'); // 'preset' or 'custom'
const customRoomInput = ref('');

const onRoomSelectChange = (e) => {
    const val = e.target.value;
    if (val === '__custom__') {
        selectedRoomType.value = 'custom';
        form.room = customRoomInput.value || '';
    } else {
        selectedRoomType.value = 'preset';
        form.room = val;
    }
};

const onCustomRoomInput = () => {
    form.room = customRoomInput.value;
};

// Clock / Time Picker Handling
const timeStart = ref('08:00');
const timeEnd = ref('10:30');

const syncScheduleTime = () => {
    if (timeStart.value && timeEnd.value) {
        form.schedule_time = `${timeStart.value} - ${timeEnd.value} WIB`;
    }
};

const presetTimeSlots = [
    { label: 'Pagi 1 (08:00 - 10:30)', start: '08:00', end: '10:30' },
    { label: 'Pagi 2 (10:30 - 13:00)', start: '10:30', end: '13:00' },
    { label: 'Siang (13:00 - 15:30)', start: '13:00', end: '15:30' },
    { label: 'Sore (15:30 - 18:00)', start: '15:30', end: '18:00' },
    { label: 'Malam (18:30 - 21:00)', start: '18:30', end: '21:00' },
];

const setPresetTime = (slot) => {
    timeStart.value = slot.start;
    timeEnd.value = slot.end;
    syncScheduleTime();
};

const form = useForm({
    id: null,
    schedule_day: 'Senin',
    schedule_time: '08:00 - 10:30 WIB',
    room: 'Lab Komputer 301 (Kampus Halimun)',
    class_code: '',
    lecturer_id: null,
    siakad_class_id: '',
});

const openEditModal = (course) => {
    courseToEdit.value = course;
    form.id = course.id;
    form.schedule_day = course.schedule_day || 'Senin';
    form.class_code = course.class_code || 'IF-22-A';
    form.lecturer_id = course.lecturer_id;
    form.siakad_class_id = course.siakad_class_id || `SKD-20252-${course.code.replace('-', '')}`;

    // Initialize Room Dropdown
    const currentRoom = course.room || 'Lab Komputer 301 (Kampus Halimun)';
    form.room = currentRoom;
    if (allKnownRooms.includes(currentRoom)) {
        selectedRoomType.value = 'preset';
        customRoomInput.value = '';
    } else {
        selectedRoomType.value = 'custom';
        customRoomInput.value = currentRoom;
    }

    // Initialize Time (parse HH:MM - HH:MM)
    const rawTime = course.schedule_time || '08:00 - 10:30 WIB';
    form.schedule_time = rawTime;
    const timeMatch = rawTime.match(/(\d{1,2}:\d{2})\s*-\s*(\d{1,2}:\d{2})/);
    if (timeMatch) {
        timeStart.value = timeMatch[1].padStart(5, '0');
        timeEnd.value = timeMatch[2].padStart(5, '0');
    } else {
        timeStart.value = '08:00';
        timeEnd.value = '10:30';
    }
    syncScheduleTime();

    showEditModal.value = true;
};

const submitEdit = () => {
    form.put(route('admin.schedules.update', form.id), {
        onSuccess: () => {
            showEditModal.value = false;
            form.reset();
        },
    });
};
</script>

<template>
    <Head title="Pengaturan Jadwal Perkuliahan Sesuai SIAKAD" />

    <AuthenticatedLayout>
        <div class="space-y-6 pb-12">
            <!-- Header Banner -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-2">
                        <div class="flex items-center gap-2">
                            <Link
                                :href="route('admin.dashboard')"
                                class="text-xs font-bold text-slate-500 hover:text-slate-900 transition flex items-center gap-1"
                            >
                                <span>&larr;</span>
                                <span>Kembali ke Dasbor</span>
                            </Link>
                            <span class="text-slate-300">&bull;</span>
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200">
                                Modul Tata Usaha (TU) &amp; Akademik
                            </span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-3">
                            <span>📅</span>
                            <span>Pengaturan Jadwal Perkuliahan Sesuai SIAKAD</span>
                        </h1>
                        <p class="text-xs text-slate-500 max-w-2xl leading-relaxed">
                            Atur jadwal hari, jam perkuliahan, alokasi ruangan kelas/lab, dan dosen pengampu yang diselaraskan secara akurat dengan sistem informasi akademik (SIAKAD UKRI).
                        </p>
                    </div>

                    <!-- Quick Navigation -->
                    <div class="flex items-center gap-3 shrink-0">
                        <Link
                            :href="route('admin.rosters.index')"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-sm"
                        >
                            <span>👥 Kelola Roster Mahasiswa</span>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Stats Metric Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-slate-500 mb-2">
                            <span class="text-xs font-black uppercase tracking-wider">Total Kelas Matakuliah</span>
                            <span class="text-lg">🏛️</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black text-slate-900">{{ stats.total_classes }}</span>
                            <span class="text-xs font-bold text-slate-500">Kelas Aktif</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3 pt-3 border-t border-slate-100">
                        Semester 2025/2026 Genap
                    </p>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-slate-500 mb-2">
                            <span class="text-xs font-black uppercase tracking-wider">Terjadwal SIAKAD</span>
                            <span class="text-lg">✅</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black text-emerald-700">{{ stats.scheduled_classes }}</span>
                            <span class="text-xs font-bold text-emerald-600">Lengkap</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3 pt-3 border-t border-slate-100">
                        Hari, Jam &amp; Ruang Terisi
                    </p>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-slate-500 mb-2">
                            <span class="text-xs font-black uppercase tracking-wider">Ruang Perkuliahan</span>
                            <span class="text-lg">🏢</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black text-indigo-700">{{ stats.total_rooms }}</span>
                            <span class="text-xs font-bold text-slate-500">Ruang Digunakan</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3 pt-3 border-t border-slate-100">
                        Kampus Halimun &amp; Terpadu UKRI
                    </p>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between text-slate-500 mb-2">
                            <span class="text-xs font-black uppercase tracking-wider">Dosen Pengampu</span>
                            <span class="text-lg">👨‍🏫</span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-black text-red-700">{{ lecturers.length }}</span>
                            <span class="text-xs font-bold text-slate-500">Dosen Siap Mengajar</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3 pt-3 border-t border-slate-100">
                        Pengampu 16 Pertemuan
                    </p>
                </div>
            </div>

            <!-- Toolbar & Filters -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <!-- Search Input -->
                    <div class="relative w-full sm:w-80">
                        <input
                            type="text"
                            v-model="searchQuery"
                            @keyup.enter="applyFilters"
                            placeholder="Cari Mata Kuliah, Ruang, Dosen..."
                            class="block w-full rounded-xl border border-slate-300 pl-4 pr-4 py-2 text-xs sm:text-sm text-slate-900 focus:border-red-600 focus:ring-2 focus:ring-red-600/20 transition"
                        />
                    </div>

                    <!-- Dropdowns -->
                    <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                        <!-- Day Filter -->
                        <select
                            v-model="selectedDay"
                            @change="applyFilters"
                            class="rounded-xl border border-slate-300 py-2 px-3 text-xs text-slate-700 font-bold focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                        >
                            <option value="all">Semua Hari</option>
                            <option v-for="d in daysList" :key="d" :value="d">{{ d }}</option>
                        </select>

                        <!-- Department Filter -->
                        <select
                            v-model="selectedDept"
                            @change="applyFilters"
                            class="rounded-xl border border-slate-300 py-2 px-3 text-xs text-slate-700 font-bold focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                        >
                            <option value="all">Semua Program Studi</option>
                            <option v-for="dept in departments" :key="dept" :value="dept">{{ dept }}</option>
                        </select>
                    </div>
                </div>

                <!-- Schedule Table -->
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] font-black uppercase tracking-wider text-slate-600 border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-4">Mata Kuliah &amp; Kelas</th>
                                <th class="py-3 px-4">Hari &amp; Jam Perkuliahan</th>
                                <th class="py-3 px-4">Ruang Kuliah</th>
                                <th class="py-3 px-4">Dosen Pengampu</th>
                                <th class="py-3 px-4">Roster Mahasiswa</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="courses.data.length === 0">
                                <td colspan="6" class="py-12 text-center text-slate-500">
                                    Tidak ada data jadwal ditemukan.
                                </td>
                            </tr>
                            <tr
                                v-for="course in courses.data"
                                :key="course.id"
                                class="hover:bg-slate-50/80 transition"
                            >
                                <!-- Course Name & Code -->
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-900">{{ course.name }}</div>
                                    <div class="flex items-center gap-1.5 mt-0.5 text-[11px] text-slate-500 font-mono">
                                        <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-700 font-bold">{{ course.code }}</span>
                                        <span>&bull;</span>
                                        <span class="font-bold text-indigo-700">Kelas {{ course.class_code }}</span>
                                        <span>&bull;</span>
                                        <span>{{ course.credits }} SKS</span>
                                    </div>
                                    <span v-if="course.siakad_class_id" class="inline-block mt-1 text-[10px] font-mono text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">
                                        SIAKAD ID: {{ course.siakad_class_id }}
                                    </span>
                                </td>

                                <!-- Day & Time -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div v-if="course.schedule_day" class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-slate-900 text-white">
                                            {{ course.schedule_day }}
                                        </span>
                                        <span class="font-mono text-slate-800 font-bold">{{ course.schedule_time }}</span>
                                    </div>
                                    <span v-else class="text-amber-600 font-semibold italic">Belum dijadwalkan</span>
                                </td>

                                <!-- Room -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-slate-400">📍</span>
                                        <span class="font-bold text-slate-800">{{ course.room || 'Sesuai SIAKAD' }}</span>
                                    </div>
                                </td>

                                <!-- Lecturer -->
                                <td class="py-3.5 px-4">
                                    <p class="font-bold text-slate-900 truncate max-w-[180px]">{{ course.lecturer?.name || 'Belum Ditugaskan' }}</p>
                                    <p class="text-[10px] font-mono text-slate-400">NIP: {{ course.lecturer?.nip || '-' }}</p>
                                </td>

                                <!-- Students Count -->
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">
                                        <span>👥 {{ course.active_students_count }} Mahasiswa</span>
                                    </span>
                                </td>

                                <!-- Action Buttons -->
                                <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                    <button
                                        type="button"
                                        @click="openEditModal(course)"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition cursor-pointer"
                                        title="Atur Jadwal & Ruang Sesuai SIAKAD"
                                    >
                                        Atur Jadwal
                                    </button>
                                    <Link
                                        :href="route('admin.rosters.show', course.id)"
                                        class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs transition"
                                    >
                                        Roster
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Links -->
                <div v-if="courses.links && courses.links.length > 3" class="flex items-center justify-between pt-2">
                    <p class="text-xs text-slate-500">
                        Menampilkan {{ courses.from || 0 }} - {{ courses.to || 0 }} dari total {{ courses.total }} kelas
                    </p>
                    <div class="flex items-center gap-1">
                        <Link
                            v-for="(link, i) in courses.links"
                            :key="i"
                            :href="link.url || '#'"
                            :class="[
                                'px-3 py-1.5 rounded-lg text-xs font-bold transition',
                                link.active ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200',
                                !link.url ? 'opacity-40 cursor-not-allowed pointer-events-none' : ''
                            ]"
                            v-html="link.label"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Schedule Modal -->
        <Modal :show="showEditModal" @close="showEditModal = false" max-width="md">
            <div class="p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div>
                        <h2 class="text-base font-black text-slate-900">
                            Atur Jadwal &amp; Ruang Perkuliahan
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ courseToEdit?.name }} ({{ courseToEdit?.code }})
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showEditModal = false"
                        class="text-slate-400 hover:text-slate-600 transition"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitEdit" class="space-y-4">
                    <!-- Day Selection -->
                    <div>
                        <InputLabel for="schedule_day" value="Hari Perkuliahan *" />
                        <select
                            id="schedule_day"
                            v-model="form.schedule_day"
                            class="mt-1 block w-full rounded-xl border border-slate-300 py-2.5 px-3 text-xs sm:text-sm font-bold text-slate-900 focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                            required
                        >
                            <option v-for="d in daysList" :key="d" :value="d">{{ d }}</option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.schedule_day" />
                    </div>

                    <!-- Time Selection with Interactive Clock Picker -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <InputLabel for="time_start" value="Jam / Sesi Perkuliahan *" />
                            <span class="inline-flex items-center gap-1 text-[11px] font-mono font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200 shadow-xs">
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>{{ form.schedule_time }}</span>
                            </span>
                        </div>

                        <!-- 2 Clock inputs: Jam Mulai & Jam Selesai -->
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label for="time_start" class="block text-[11px] font-bold text-slate-500 mb-1">
                                    Jam Mulai (Clock)
                                </label>
                                <div class="relative">
                                    <input
                                        id="time_start"
                                        type="time"
                                        v-model="timeStart"
                                        @input="syncScheduleTime"
                                        class="block w-full rounded-xl border border-slate-300 py-2.5 px-3 text-xs sm:text-sm font-mono font-bold text-slate-900 focus:border-red-600 focus:ring-2 focus:ring-red-600/20 shadow-sm"
                                        required
                                    />
                                </div>
                            </div>
                            <div>
                                <label for="time_end" class="block text-[11px] font-bold text-slate-500 mb-1">
                                    Jam Selesai (Clock)
                                </label>
                                <div class="relative">
                                    <input
                                        id="time_end"
                                        type="time"
                                        v-model="timeEnd"
                                        @input="syncScheduleTime"
                                        class="block w-full rounded-xl border border-slate-300 py-2.5 px-3 text-xs sm:text-sm font-mono font-bold text-slate-900 focus:border-red-600 focus:ring-2 focus:ring-red-600/20 shadow-sm"
                                        required
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Quick Preset Slots (UKRI Standard) -->
                        <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mr-1">Slot Sesi:</span>
                            <button
                                v-for="slot in presetTimeSlots"
                                :key="slot.start"
                                type="button"
                                @click="setPresetTime(slot)"
                                :class="[
                                    'px-2 py-0.5 rounded-lg text-[10px] font-mono font-bold border transition cursor-pointer',
                                    timeStart === slot.start && timeEnd === slot.end
                                        ? 'bg-red-700 text-white border-red-700 shadow-xs'
                                        : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200'
                                ]"
                            >
                                {{ slot.start }}–{{ slot.end }}
                            </button>
                        </div>
                        <InputError class="mt-1" :message="form.errors.schedule_time" />
                    </div>

                    <!-- Room Selection as Dropdown -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <InputLabel for="room_select" value="Ruangan Kuliah / Lab *" />
                            <span v-if="selectedRoomType === 'custom'" class="text-[10px] font-bold text-red-600">
                                Mode Input Manual
                            </span>
                        </div>

                        <select
                            id="room_select"
                            :value="selectedRoomType === 'custom' ? '__custom__' : form.room"
                            @change="onRoomSelectChange"
                            class="block w-full rounded-xl border border-slate-300 py-2.5 px-3 text-xs sm:text-sm font-bold text-slate-900 focus:border-red-600 focus:ring-2 focus:ring-red-600/20 shadow-sm"
                            required
                        >
                            <optgroup
                                v-for="group in roomGroups"
                                :key="group.label"
                                :label="group.label"
                            >
                                <option
                                    v-for="r in group.rooms"
                                    :key="r"
                                    :value="r"
                                >
                                    {{ r }}
                                </option>
                            </optgroup>
                            <optgroup label="Opsi Khusus">
                                <option value="__custom__">➕ Ruangan / Lokasi Lainnya (Input Manual)...</option>
                            </optgroup>
                        </select>

                        <!-- Extra Input if Custom is Selected -->
                        <div v-if="selectedRoomType === 'custom'" class="mt-2">
                            <TextInput
                                id="custom_room"
                                type="text"
                                class="block w-full text-xs sm:text-sm"
                                v-model="customRoomInput"
                                @input="onCustomRoomInput"
                                placeholder="Tuliskan nama ruangan / lab / kampus..."
                                required
                            />
                            <p class="text-[10px] text-slate-400 mt-1">
                                Masukkan nama ruangan spesifik jika tidak ada di dalam daftar dropdown.
                            </p>
                        </div>
                        <InputError class="mt-1" :message="form.errors.room" />
                    </div>

                    <!-- Class Code -->
                    <div>
                        <InputLabel for="class_code" value="Kode Kelas (Rombel) *" />
                        <TextInput
                            id="class_code"
                            type="text"
                            class="mt-1 block w-full font-mono uppercase"
                            v-model="form.class_code"
                            placeholder="Contoh: IF-22-A"
                            required
                        />
                        <InputError class="mt-1" :message="form.errors.class_code" />
                    </div>

                    <!-- Lecturer -->
                    <div>
                        <InputLabel for="lecturer_id" value="Dosen Pengampu Matakuliah" />
                        <select
                            id="lecturer_id"
                            v-model="form.lecturer_id"
                            class="mt-1 block w-full rounded-xl border border-slate-300 py-2 px-3 text-xs sm:text-sm text-slate-900 focus:border-red-600 focus:ring-2 focus:ring-red-600/20"
                        >
                            <option :value="null">-- Belum Dipilih --</option>
                            <option v-for="lec in lecturers" :key="lec.id" :value="lec.id">
                                {{ lec.name }} (NIP: {{ lec.nip || lec.nidn || '-' }})
                            </option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.lecturer_id" />
                    </div>

                    <!-- SIAKAD Class ID -->
                    <div>
                        <InputLabel for="siakad_class_id" value="SIAKAD Class ID (Sinkronisasi Otomatis)" />
                        <TextInput
                            id="siakad_class_id"
                            type="text"
                            class="mt-1 block w-full font-mono"
                            v-model="form.siakad_class_id"
                            placeholder="Contoh: SKD-20252-IF301A"
                        />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button
                            type="button"
                            @click="showEditModal = false"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs uppercase tracking-wider transition disabled:opacity-50"
                        >
                            Simpan Jadwal SIAKAD
                        </button>
                    </div>
                </form>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
