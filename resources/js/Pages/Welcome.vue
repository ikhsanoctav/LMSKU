<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import LandingNavbar from '@/Components/LandingNavbar.vue';
import LandingFooter from '@/Components/LandingFooter.vue';

const props = defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    laravelVersion: {
        type: String,
        default: '12.x',
    },
    phpVersion: {
        type: String,
        default: '8.5',
    },
    // Banner slides yang diinput dari Super Admin / Database
    bannerSlides: {
        type: Array,
        default: () => [],
    },
});

// =========================================================
// CAROUSEL BANNER SYSTEM (Behind Hero Content)
// Otomatis menyesuaikan jumlah slide yang diinput di Super Admin
// =========================================================
const currentSlide = ref(0);
const slideInterval = ref(null);
const isPaused = ref(false);

const defaultSlides = [
    {
        id: 1,
        title: 'Kampus Modern & Digital UKRI',
        subtitle: 'Mendukung Pembelajaran Daring & Fleksibel',
        image: '/images/slide-1.jpg',
        badge: 'Pembelajaran Terpadu',
    },
    {
        id: 2,
        title: 'Fasilitas Smart Learning Hub & Kolaborasi',
        subtitle: 'Akses Bahan Ajar, RPS & Modul Kuliah 24 Jam Nonstop',
        image: '/images/slide-2.jpg',
        badge: 'Akses Fleksibel',
    },
    {
        id: 3,
        title: 'Gedung Pusat Akademik & Inovasi Mahasiswa',
        subtitle: 'Evaluasi Tugas & Presensi Real-Time Civitas Kampus',
        image: '/images/slide-3.jpg',
        badge: 'Presensi Otomatis',
    },
];

// Jumlah slide 100% dinamis mengikuti data bannerSlides dari super admin
const carouselSlides = computed(() => {
    return props.bannerSlides && props.bannerSlides.length > 0
        ? props.bannerSlides
        : defaultSlides;
});

const nextSlide = () => {
    if (carouselSlides.value.length <= 1) return;
    currentSlide.value = (currentSlide.value + 1) % carouselSlides.value.length;
};

const prevSlide = () => {
    if (carouselSlides.value.length <= 1) return;
    currentSlide.value = (currentSlide.value - 1 + carouselSlides.value.length) % carouselSlides.value.length;
};

const goToSlide = (index) => {
    currentSlide.value = index;
};

const startAutoSlide = () => {
    stopAutoSlide();
    if (carouselSlides.value.length <= 1) return;
    slideInterval.value = setInterval(() => {
        if (!isPaused.value) {
            nextSlide();
        }
    }, 5000);
};

const stopAutoSlide = () => {
    if (slideInterval.value) {
        clearInterval(slideInterval.value);
        slideInterval.value = null;
    }
};

onMounted(() => {
    startAutoSlide();
    startFacultyAutoScroll();
});

onUnmounted(() => {
    stopAutoSlide();
    stopFacultyAutoScroll();
});

const activeFaq = ref(0);

const toggleFaq = (index) => {
    activeFaq.value = activeFaq.value === index ? null : index;
};

// =========================================================
// SLIDER FAKULTAS (Otomatis geser per kartu, diam beberapa detik)
// =========================================================
const facultyTrack = ref(null);
const isFacultyPaused = ref(false);
const facultyInterval = ref(null);

const scrollFaculty = (direction = 'right') => {
    if (!facultyTrack.value) return;
    const track = facultyTrack.value;
    const cardStep = 340; // lebar kartu + jarak antar kartu
    const maxScroll = track.scrollWidth - track.clientWidth;

    if (direction === 'right') {
        // Jika sudah di ujung kanan, kembali ke kartu awal
        if (track.scrollLeft >= maxScroll - 20) {
            track.scrollTo({ left: 0, behavior: 'smooth' });
        } else {
            track.scrollBy({ left: cardStep, behavior: 'smooth' });
        }
    } else {
        if (track.scrollLeft <= 20) {
            track.scrollTo({ left: maxScroll, behavior: 'smooth' });
        } else {
            track.scrollBy({ left: -cardStep, behavior: 'smooth' });
        }
    }
};

const startFacultyAutoScroll = () => {
    stopFacultyAutoScroll();
    facultyInterval.value = setInterval(() => {
        if (!isFacultyPaused.value) {
            scrollFaculty('right');
        }
    }, 4000); // Berhenti (diam) selama 4 detik, lalu otomatis bergeser halus
};

const stopFacultyAutoScroll = () => {
    if (facultyInterval.value) {
        clearInterval(facultyInterval.value);
        facultyInterval.value = null;
    }
};

const faculties = [
    {
        num: '01',
        code: 'FTI',
        name: 'Fakultas Teknologi Industri',
        desc: 'Berpusat pada Teknik Industri dan rekayasa yang menekankan efisiensi, produktivitas, dan kualitas di berbagai sektor industri.',
        prodi: 'Teknik Industri • Teknik Mesin • Teknik Elektro',
        count: '3 Program Studi',
    },
    {
        num: '02',
        code: 'FIKSI',
        name: 'Fakultas Ilmu Komputer & Sistem Informasi',
        desc: 'Rumpun sistem informasi dan informatika untuk kebutuhan digital masa kini dengan fondasi logika pemrograman modern.',
        prodi: 'Teknik Informatika • Sistem Informasi • Rekayasa Perangkat Lunak',
        count: '3 Program Studi',
    },
    {
        num: '03',
        code: 'FTSP',
        name: 'Fakultas Teknik Sipil & Perencanaan',
        desc: 'Teknik sipil dan perencanaan yang berorientasi solusi konstruksi, infrastruktur kokoh, dan pembangunan wilayah.',
        prodi: 'Teknik Sipil • Arsitektur • Perencanaan Wilayah & Kota',
        count: '3 Program Studi',
    },
    {
        num: '04',
        code: 'FASOS',
        name: 'Fakultas Ilmu Sosial & Sastra',
        desc: 'Menaungi bidang komunikasi dan sastra dengan prospek karier di media, kehumasan, diplomasi, dan pendidikan.',
        prodi: 'Ilmu Komunikasi • Hubungan Internasional • Sastra Inggris',
        count: '3 Program Studi',
    },
    {
        num: '05',
        code: 'FE',
        name: 'Fakultas Ekonomi',
        desc: 'Menyiapkan analis keuangan, manajer risiko, konsultan, dan profesional bisnis dengan dasar akuntansi & ekonomi yang rapi.',
        prodi: 'Manajemen • Akuntansi • Bisnis Digital',
        count: '3 Program Studi',
    },
    {
        num: '06',
        code: 'FMIPA',
        name: 'Fakultas Matematika & Ilmu Pengetahuan Alam',
        desc: 'Pusat pembelajaran matematika dan sains dengan wawasan kebangsaan, kajian fisika, dan ketajaman daya nalar berhitung.',
        prodi: 'Matematika • Fisika • Kimia',
        count: '3 Program Studi',
    },
    {
        num: '07',
        code: 'FAPERTA',
        name: 'Fakultas Pertanian',
        desc: 'Bidang pertanian yang menjawab ketahanan pangan nasional, dengan riset industri perbenihan dan sains agroteknologi.',
        prodi: 'Agroteknologi • Agribisnis',
        count: '2 Program Studi',
    },
    {
        num: '08',
        code: 'FH',
        name: 'Fakultas Hukum',
        desc: 'Membentuk sarjana hukum yang berintegritas, berwawasan kebangsaan, dan menguasai hukum perdata, pidana, serta hukum bisnis digital.',
        prodi: 'Ilmu Hukum (Hukum Bisnis, Pidana & Tata Negara)',
        count: 'Program Sarjana (S1)',
    },
];

const faqs = [
    {
        q: 'Apakah mahasiswa dan dosen perlu mendaftar akun secara mandiri?',
        a: 'Tidak perlu. Seluruh akun mahasiswa dan dosen didaftarkan serta diaktifkan langsung secara terpusat oleh Operator Program Studi atau Admin BAAK UKRI. Anda cukup langsung masuk menggunakan NIM atau NIDN resmi.',
    },
    {
        q: 'Bagaimana cara mahasiswa dan dosen login ke LMS UKRI?',
        a: 'Silakan gunakan NIM (untuk Mahasiswa) atau NIDN/NIP (untuk Dosen) yang telah terdaftar resmi di Pangkalan Data UKRI beserta kata sandi Anda.',
    },
    {
        q: 'Bagaimana jika mata kuliah yang dikontrak belum muncul di dashboard?',
        a: 'Mata kuliah akan otomatis sinkron setelah formulir KRS Anda disetujui (ACC) oleh Dosen Wali. Jika masih belum tampil dalam 1x24 jam, hubungi helpdesk akademik.',
    },
    {
        q: 'Bagaimana prosedur jika belum memiliki akun atau lupa kata sandi?',
        a: 'Jika belum terdaftar di kelas atau lupa password, silakan hubungi Operator BAAK / Layanan IT Helpdesk Gedung Rektorat UKRI di helpdesk@ukri.ac.id.',
    },
];
</script>

<template>
    <Head title="LMSKU - Universitas Kebangsaan Republik Indonesia" />

    <!-- Pure Merah Putih Premium Layout -->
    <div class="min-h-screen bg-white text-slate-900 font-sans antialiased selection:bg-red-600 selection:text-white">

        <!-- ================================================= -->
        <!-- MODULAR TOPBAR / NAVBAR                           -->
        <!-- ================================================= -->
        <LandingNavbar :can-login="canLogin" />

        <!-- ================================================= -->
        <!-- 3. HERO SECTION DENGAN CAROUSEL DI BELAKANG KONTEN  -->
        <!-- ================================================= -->
        <section
            id="beranda"
            class="relative overflow-hidden bg-slate-50/30 min-h-[640px] sm:min-h-[720px] lg:min-h-[780px] xl:min-h-[820px] flex items-center pt-16 pb-20 sm:pt-20 sm:pb-24 lg:pt-24 lg:pb-28"
            @mouseenter="isPaused = true"
            @mouseleave="isPaused = false"
        >
            <!-- ============================================= -->
            <!-- BACKGROUND CAROUSEL DI BELAKANG KONTEN        -->
            <!-- ============================================= -->
            <div class="absolute inset-0 z-0 overflow-hidden pointer-events-none">
                <transition-group
                    enter-active-class="transition-opacity duration-1000 ease-in-out"
                    enter-from-class="opacity-0"
                    enter-to-class="opacity-100"
                    leave-active-class="transition-opacity duration-1000 ease-in-out absolute inset-0"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                >
                    <div
                        v-for="(slide, index) in carouselSlides"
                        :key="slide.id || index"
                        v-show="currentSlide === index"
                        class="absolute inset-0 w-full h-full"
                    >
                        <img
                            :src="slide.image"
                            :alt="slide.title"
                            class="w-full h-full object-cover object-center scale-105 transition-transform duration-10000 ease-out opacity-85"
                        />
                    </div>
                </transition-group>

                <!-- Soft Clear Overlay: menjaga keterbacaan teks tanpa menutupi gambar latar -->
                <div class="absolute inset-0 bg-gradient-to-r from-white/90 via-white/55 to-white/20"></div>
                <div class="absolute inset-0 bg-gradient-to-b from-white/30 via-transparent to-white/70"></div>
            </div>

            <!-- ============================================= -->
            <!-- FOREGROUND CONTENT: PROPORSI ASLI SEPERTI SEMULA -->
            <!-- ============================================= -->
            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
                <div class="grid items-center gap-12 lg:grid-cols-12 lg:gap-8">
                    <!-- Left Hero Content (lg:col-span-6 proporsional seperti semula) -->
                    <div class="lg:col-span-6 text-center lg:text-left">
                        <!-- Badge -->
                        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-red-50 border border-red-200 text-red-700 text-[10px] sm:text-xs font-black shadow-sm mb-4 sm:mb-6 max-w-full">
                            <span class="flex h-2 w-2 rounded-full bg-red-600 animate-ping shrink-0"></span>
                            <span class="truncate">SISTEM INFORMASI &amp; PEMBELAJARAN TERPADU UKRI</span>
                        </div>

                        <!-- Headline -->
                        <h1 class="text-3xl sm:text-5xl lg:text-[54px] font-black tracking-tight text-slate-900 leading-[1.2] sm:leading-[1.15]">
                            Selamat Datang di
                            <span class="text-red-600 block mt-1">E-Learning UKRI</span>
                        </h1>

                        <!-- Description -->
                        <p class="mt-4 sm:mt-6 text-sm sm:text-lg text-slate-600 leading-relaxed max-w-xl mx-auto lg:mx-0">
                            Portal resmi perkuliahan daring Universitas Kebangsaan Republik Indonesia. Memudahkan mahasiswa dan dosen dalam mendistribusikan ilmu, mengerjakan tugas, presensi, dan berdiskusi akademik secara interaktif.
                        </p>

                        <!-- CTA Action Buttons -->
                        <div class="mt-6 sm:mt-8 flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3 sm:gap-4">
                            <Link
                                v-if="canLogin && !$page.props.auth.user"
                                :href="route('login')"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-6 sm:px-8 py-3.5 sm:py-4 rounded-xl bg-red-600 hover:bg-red-700 text-white font-black text-sm sm:text-base shadow-xl shadow-red-600/30 transition hover:-translate-y-0.5 focus:ring-2 focus:ring-red-500 text-center"
                            >
                                <span>Masuk ke E-Learning</span>
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </Link>
                            <Link
                                v-else-if="canLogin && $page.props.auth.user"
                                :href="route('dashboard')"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-6 sm:px-8 py-3.5 sm:py-4 rounded-xl bg-red-600 hover:bg-red-700 text-white font-black text-sm sm:text-base shadow-xl shadow-red-600/30 transition hover:-translate-y-0.5 text-center"
                            >
                                <span>Buka Dashboard Perkuliahan</span>
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </Link>

                            <a
                                href="#faq"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 sm:px-7 py-3.5 sm:py-4 rounded-xl border-2 border-slate-300 bg-white hover:border-red-600 hover:bg-red-50/50 text-slate-800 hover:text-red-600 font-bold text-sm sm:text-base transition shadow-sm text-center"
                            >
                                <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Bantuan &amp; FAQ</span>
                            </a>
                        </div>
                    </div>

                    <!-- Right Hero Showcase (lg:col-span-6 proporsional statis seperti semula) -->
                    <div class="lg:col-span-6 relative mt-6 lg:mt-0">
                        <div class="relative mx-auto max-w-sm sm:max-w-lg lg:max-w-none px-1 sm:px-0">
                            <!-- Hero Image Frame with Red & White Glow -->
                            <div class="relative rounded-3xl p-2 bg-gradient-to-tr from-red-600 via-rose-500 to-amber-400 shadow-2xl shadow-red-600/20">
                                <img
                                    src="/images/hero.jpg"
                                    alt="LMS UKRI Digital Campus"
                                    class="w-full h-auto rounded-[20px] object-cover shadow-inner"
                                />

                                <!-- Floating Glass Badge 1: Mahasiswa Online -->
                                <div class="absolute -top-3 left-1 sm:-top-4 sm:-left-4 bg-white/95 backdrop-blur-md border-2 border-red-200 rounded-xl sm:rounded-2xl p-2 sm:p-3 shadow-xl flex items-center gap-2 sm:gap-3">
                                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg sm:rounded-xl bg-red-600 flex items-center justify-center text-white font-black text-sm sm:text-lg shadow-md shadow-red-600/30">
                                        🎓
                                    </div>
                                    <div>
                                        <div class="text-[9px] sm:text-[11px] font-bold text-slate-500 uppercase tracking-wider">Akses Mandiri</div>
                                        <div class="text-xs sm:text-sm font-black text-slate-900">1,500+ Mahasiswa Aktif</div>
                                    </div>
                                </div>

                                <!-- Floating Glass Badge 2: Kehadiran -->
                                <div class="absolute -bottom-3 right-1 sm:-bottom-5 sm:-right-4 bg-white/95 backdrop-blur-md border-2 border-red-200 rounded-xl sm:rounded-2xl p-2 sm:p-3.5 shadow-xl flex items-center gap-2 sm:gap-3">
                                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg sm:rounded-xl bg-emerald-500 flex items-center justify-center text-white font-black text-sm sm:text-lg">
                                        ✓
                                    </div>
                                    <div>
                                        <div class="text-[9px] sm:text-[11px] font-bold text-slate-500 uppercase tracking-wider">Presensi Real-time</div>
                                        <div class="text-xs sm:text-sm font-black text-emerald-600">Presensi Otomatis UKRI</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Floating Background Carousel Slide Dots (Hanya muncul jika slide > 1) -->
            <div
                v-if="carouselSlides.length > 1"
                class="absolute bottom-6 lg:bottom-8 left-1/2 -translate-x-1/2 z-20 flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/85 backdrop-blur-md border border-slate-200/80 shadow-md"
            >
                <button
                    v-for="(slide, index) in carouselSlides"
                    :key="slide.id || index"
                    @click="goToSlide(index)"
                    type="button"
                    :class="[
                        'h-2 rounded-full transition-all duration-300',
                        currentSlide === index ? 'w-6 bg-red-600' : 'w-2 bg-slate-300 hover:bg-red-400'
                    ]"
                    :title="'Slide Background ' + (index + 1)"
                    :aria-label="'Slide Background ' + (index + 1)"
                />
            </div>
        </section>


        <!-- ================================================= -->
        <!-- 6. FAKULTAS UKRI (Slider Auto-Scroll Bertahap)    -->
        <!-- ================================================= -->
        <section id="fakultas" class="py-16 sm:py-20 bg-slate-50 border-t border-red-100 overflow-hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row items-start md:items-end justify-between gap-4 mb-6 sm:mb-8">
                    <div>
                        <span class="text-xs font-black uppercase tracking-wider text-red-600">Fakultas & Program Studi</span>
                        <h2 class="mt-1 text-2xl sm:text-3xl font-black text-slate-900">
                            Fakultas di Lingkungan UKRI
                        </h2>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="hidden sm:inline-block text-sm font-bold text-slate-500">
                            Pendidikan Berkualitas Berwawasan Kebangsaan
                        </span>
                        <!-- Tombol Navigasi Geser Manual -->
                        <div class="flex items-center gap-2">
                            <button
                                @click="scrollFaculty('left')"
                                type="button"
                                class="w-9 h-9 rounded-full border border-slate-200 bg-white hover:bg-red-50 hover:text-red-600 hover:border-red-300 flex items-center justify-center text-slate-600 shadow-sm transition active:scale-95"
                                title="Geser ke Kiri"
                                aria-label="Geser ke Kiri"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                                </svg>
                            </button>
                            <button
                                @click="scrollFaculty('right')"
                                type="button"
                                class="w-9 h-9 rounded-full border border-slate-200 bg-white hover:bg-red-50 hover:text-red-600 hover:border-red-300 flex items-center justify-center text-slate-600 shadow-sm transition active:scale-95"
                                title="Geser ke Kanan"
                                aria-label="Geser ke Kanan"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Horizontal Stepped Slider Track (Tanpa gradient penutup teks, berhenti sejenak sebelum bergeser) -->
                <div
                    ref="facultyTrack"
                    class="relative w-full overflow-x-auto no-scrollbar scroll-smooth snap-x snap-mandatory py-3"
                    @mouseenter="isFacultyPaused = true"
                    @mouseleave="isFacultyPaused = false"
                >
                    <div class="flex gap-5 py-1">
                        <div
                            v-for="(fac, fIdx) in faculties"
                            :key="fIdx"
                            class="snap-start w-[280px] sm:w-[320px] shrink-0 group p-5 rounded-2xl bg-white border border-slate-200 hover:border-red-600 shadow-sm hover:shadow-xl hover:shadow-red-600/10 transition duration-300 hover:-translate-y-1 flex flex-col justify-between select-none"
                        >
                            <div>
                                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                    <span class="px-2.5 py-1 rounded-lg bg-red-600 text-white font-black text-[11px] tracking-wider shadow-sm">
                                        {{ fac.code }}
                                    </span>
                                    <span class="text-xs font-black text-slate-400 group-hover:text-red-600 transition">
                                        {{ fac.num }}
                                    </span>
                                </div>
                                <h3 class="mt-3.5 text-[15px] font-black text-slate-900 group-hover:text-red-600 transition leading-snug">
                                    {{ fac.name }}
                                </h3>
                                <p class="mt-2 text-xs text-slate-600 leading-relaxed">
                                    {{ fac.desc }}
                                </p>
                                <div class="mt-3.5 p-3 rounded-xl bg-slate-50 border border-slate-100 text-[11px] font-bold text-slate-700 leading-relaxed min-h-[56px]">
                                    <span class="text-red-600 font-black block mb-0.5 text-[10px] uppercase tracking-wider">Program Studi:</span>
                                    {{ fac.prodi }}
                                </div>
                            </div>
                            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-black text-red-600">
                                <span>{{ fac.count }}</span>
                                <span class="text-slate-400 group-hover:text-red-600 group-hover:translate-x-1 transition font-bold">&rarr;</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================================================= -->
        <!-- 7. PUSAT BANTUAN & FAQ                            -->
        <!-- ================================================= -->
        <section id="faq" class="py-20 bg-white">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center">
                    <span class="text-xs font-black uppercase tracking-wider text-red-600">Pusat Bantuan</span>
                    <h2 class="mt-2 text-3xl sm:text-4xl font-black text-slate-900">
                        Pertanyaan yang Sering Diajukan
                    </h2>
                </div>

                <div class="mt-12 space-y-4">
                    <div
                        v-for="(faq, fIdx) in faqs"
                        :key="fIdx"
                        class="rounded-2xl border-2 border-slate-100 hover:border-red-200 bg-white overflow-hidden transition shadow-sm"
                    >
                        <button
                            type="button"
                            @click="toggleFaq(fIdx)"
                            class="w-full px-6 py-5 text-left font-black text-slate-900 hover:text-red-600 flex items-center justify-between transition"
                        >
                            <span>{{ faq.q }}</span>
                            <span
                                class="w-7 h-7 rounded-full bg-red-50 text-red-600 flex items-center justify-center shrink-0 font-black text-sm transform transition-transform"
                                :class="{ 'rotate-180': activeFaq === fIdx }"
                            >
                                ↓
                            </span>
                        </button>
                        <div
                            v-show="activeFaq === fIdx"
                            class="px-6 pb-5 pt-1 text-sm text-slate-600 leading-relaxed border-t border-slate-100 bg-red-50/20"
                        >
                            {{ faq.a }}
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================================================= -->
        <!-- 8. CALL TO ACTION BANNER                          -->
        <!-- ================================================= -->
        <section class="py-20 bg-gradient-to-r from-red-700 via-red-600 to-red-800 text-white relative overflow-hidden shadow-2xl">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center relative z-10">
                <span class="inline-block px-3.5 py-1 rounded-full bg-white/20 text-white text-xs font-black uppercase tracking-wider mb-4">
                    Civitas Akademika UKRI
                </span>
                <h2 class="text-3xl sm:text-5xl font-black tracking-tight">
                    Siap Memulai Perkuliahan Hari Ini?
                </h2>
                <p class="mt-4 text-base sm:text-lg text-white/90 max-w-2xl mx-auto leading-relaxed">
                    Masuk ke akun Anda sekarang untuk mengakses jadwal kuliah, modul ajar, dan tugas terkini di lingkungan Universitas Kebangsaan Republik Indonesia.
                </p>
                <div class="mt-8 flex flex-col sm:flex-row justify-center items-center gap-4">
                    <Link
                        v-if="canLogin && !$page.props.auth.user"
                        :href="route('login')"
                        class="w-full sm:w-auto px-8 py-4 rounded-xl bg-white hover:bg-slate-100 text-red-700 font-black text-base shadow-2xl transition hover:-translate-y-0.5"
                    >
                        Masuk ke Portal LMS
                    </Link>
                    <Link
                        v-else-if="canLogin && $page.props.auth.user"
                        :href="route('dashboard')"
                        class="w-full sm:w-auto px-8 py-4 rounded-xl bg-white hover:bg-slate-100 text-red-700 font-black text-base shadow-2xl transition hover:-translate-y-0.5"
                    >
                        Buka Dashboard Mahasiswa
                    </Link>
                </div>
            </div>
        </section>

        <!-- ================================================= -->
        <!-- MODULAR FOOTER                                    -->
        <!-- ================================================= -->
        <LandingFooter />

    </div>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
