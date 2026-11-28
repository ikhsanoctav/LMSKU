<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
    isOpen: {
        type: Boolean,
        default: false,
    },
    document: {
        type: Object,
        default: null, // { title, file_url, file_name, file_size_bytes, file_ext, type, video_url }
    },
});

const emit = defineEmits(['close']);

const isFullscreen = ref(false);
const zoomLevel = ref(100);
const iframeError = ref(false);

const toggleFullscreen = () => {
    isFullscreen.value = !isFullscreen.value;
};

const zoomIn = () => {
    if (zoomLevel.value < 200) zoomLevel.value += 25;
};

const zoomOut = () => {
    if (zoomLevel.value > 50) zoomLevel.value -= 25;
};

const resetZoom = () => {
    zoomLevel.value = 100;
};

const fileExt = computed(() => {
    if (!props.document) return '';
    if (props.document.file_ext) return props.document.file_ext.toLowerCase();
    if (props.document.file_name) {
        const parts = props.document.file_name.split('.');
        return parts.length > 1 ? parts.pop().toLowerCase() : '';
    }
    return '';
});

const isPdf = computed(() => {
    return fileExt.value === 'pdf' || props.document?.type === 'pdf';
});

const isImage = computed(() => {
    return ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'].includes(fileExt.value);
});

const isVideo = computed(() => {
    return props.document?.type === 'video' || !!props.document?.video_url || ['mp4', 'webm', 'mov'].includes(fileExt.value);
});

const isOfficeDoc = computed(() => {
    return ['doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx'].includes(fileExt.value);
});

// Format YouTube Embed URL if applicable
const embeddedVideoUrl = computed(() => {
    const url = props.document?.video_url;
    if (!url) return '';

    // Handle youtube.com/watch?v=... and youtu.be/...
    const ytMatch = url.match(/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=))([\w-]{11})/);
    if (ytMatch && ytMatch[1]) {
        return `https://www.youtube-nocookie.com/embed/${ytMatch[1]}?autoplay=0`;
    }

    return url;
});

const formatBytes = (bytes) => {
    if (!bytes || bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
};

const handleKeyDown = (e) => {
    if (e.key === 'Escape' && props.isOpen) {
        emit('close');
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeyDown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeyDown);
});
</script>

<template>
    <div
        v-if="isOpen && document"
        class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4 bg-slate-900/80 backdrop-blur-sm animate-fade-in"
        role="dialog"
        aria-modal="true"
    >
        <!-- Modal Window Container -->
        <div
            :class="[
                'flex flex-col bg-slate-900 text-white rounded-2xl shadow-2xl border border-slate-700 overflow-hidden transition-all duration-200',
                isFullscreen ? 'fixed inset-2 z-50 rounded-xl' : 'w-full max-w-5xl h-[88vh]'
            ]"
        >
            <!-- Top Toolbar -->
            <div class="flex items-center justify-between px-4 sm:px-6 py-3.5 bg-slate-800/90 border-b border-slate-700/80 shrink-0">
                <!-- Left: Title & File Badge -->
                <div class="flex items-center gap-3 min-w-0 pr-4">
                    <span
                        class="px-2.5 py-1 rounded text-[10px] font-black uppercase tracking-wider font-mono shrink-0"
                        :class="[
                            isPdf ? 'bg-red-600 text-white' :
                            isImage ? 'bg-purple-600 text-white' :
                            isVideo ? 'bg-amber-600 text-white' :
                            'bg-slate-700 text-slate-200'
                        ]"
                    >
                        {{ fileExt ? fileExt.toUpperCase() : (document.type || 'BERKAS').toUpperCase() }}
                    </span>

                    <div class="min-w-0">
                        <h3 class="text-sm font-black truncate text-white leading-tight">
                            {{ document.title || document.file_name || 'Pratinjau Dokumen' }}
                        </h3>
                        <p class="text-[11px] text-slate-400 truncate mt-0.5 flex items-center gap-2">
                            <span v-if="document.file_name" class="font-mono text-slate-300">{{ document.file_name }}</span>
                            <span v-if="document.file_size_bytes">&bull; {{ formatBytes(document.file_size_bytes) }}</span>
                            <span>&bull; Pratinjau Langsung (In-App)</span>
                        </p>
                    </div>
                </div>

                <!-- Right: Action Controls -->
                <div class="flex items-center gap-1.5 shrink-0">
                    <!-- Zoom Controls for Images -->
                    <template v-if="isImage">
                        <button
                            type="button"
                            @click="zoomOut"
                            class="p-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-slate-700 transition"
                            title="Perkecil (-)"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" />
                            </svg>
                        </button>
                        <span class="text-xs font-mono font-bold text-slate-400 w-12 text-center select-none">
                            {{ zoomLevel }}%
                        </span>
                        <button
                            type="button"
                            @click="zoomIn"
                            class="p-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-slate-700 transition"
                            title="Perbesar (+)"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            @click="resetZoom"
                            class="px-2 py-1 text-[10px] font-bold rounded-lg text-slate-300 hover:text-white hover:bg-slate-700 transition"
                            title="Reset Ukuran"
                        >
                            Reset
                        </button>
                        <div class="h-4 w-px bg-slate-700 mx-1"></div>
                    </template>

                    <!-- Open in New Tab -->
                    <a
                        v-if="document.file_url || document.video_url"
                        :href="document.file_url || document.video_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-slate-200 text-xs font-bold transition"
                        title="Buka di Jendela Baru"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                        <span>Buka Tab Baru</span>
                    </a>

                    <!-- Download Option (Manual) -->
                    <a
                        v-if="document.file_url"
                        :href="document.file_url"
                        :download="document.file_name || true"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-700 hover:bg-red-800 text-white text-xs font-bold transition shadow-xs"
                        title="Unduh Berkas Asli"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span class="hidden sm:inline">Unduh</span>
                    </a>

                    <!-- Toggle Fullscreen -->
                    <button
                        type="button"
                        @click="toggleFullscreen"
                        class="p-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-700 transition"
                        :title="isFullscreen ? 'Kecilkan Layar' : 'Layar Penuh'"
                    >
                        <svg v-if="!isFullscreen" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                        </svg>
                        <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>

                    <!-- Close Modal Button -->
                    <button
                        type="button"
                        @click="$emit('close')"
                        class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-red-700 transition"
                        title="Tutup Pratinjau (Esc)"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Main Viewer Canvas -->
            <div class="flex-1 bg-slate-950 relative overflow-hidden flex items-center justify-center">
                <!-- 1. PDF VIEWER (Direct Browser Object/Iframe) -->
                <template v-if="isPdf && document.file_url">
                    <object
                        :data="document.file_url + '#toolbar=1&navpanes=1&scrollbar=1'"
                        type="application/pdf"
                        class="w-full h-full border-0 bg-slate-800"
                    >
                        <iframe
                            :src="document.file_url"
                            class="w-full h-full border-0 bg-slate-800"
                        >
                            <!-- Fallback if iframe fails to render PDF -->
                            <div class="flex flex-col items-center justify-center h-full p-8 text-center space-y-4">
                                <span class="text-5xl">📄</span>
                                <div class="max-w-md">
                                    <h4 class="text-base font-bold text-white">Browser Anda Mengunduh File Secara Otomatis</h4>
                                    <p class="text-xs text-slate-400 mt-1">
                                        Pengaturan browser Anda saat ini mungkin diatur untuk otomatis mengunduh berkas PDF alih-alih menampilkannya di tab.
                                    </p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <a
                                        :href="document.file_url"
                                        target="_blank"
                                        class="px-4 py-2 rounded-xl bg-slate-700 hover:bg-slate-600 text-white text-xs font-bold transition"
                                    >
                                        Buka di Tab Baru &nearr;
                                    </a>
                                    <a
                                        :href="document.file_url"
                                        download
                                        class="px-4 py-2 rounded-xl bg-red-700 hover:bg-red-800 text-white text-xs font-bold transition"
                                    >
                                        Unduh File Sekarang &darr;
                                    </a>
                                </div>
                            </div>
                        </iframe>
                    </object>
                </template>

                <!-- 2. IMAGE VIEWER -->
                <template v-else-if="isImage && document.file_url">
                    <div class="w-full h-full overflow-auto flex items-center justify-center p-4">
                        <img
                            :src="document.file_url"
                            :alt="document.title || 'Gambar Dokumen'"
                            class="max-w-none transition-transform duration-150 rounded-lg shadow-2xl object-contain select-none"
                            :style="{
                                width: `${zoomLevel}%`,
                                maxHeight: zoomLevel <= 100 ? '100%' : 'none'
                            }"
                        />
                    </div>
                </template>

                <!-- 3. VIDEO VIEWER -->
                <template v-else-if="isVideo">
                    <div class="w-full h-full flex items-center justify-center p-2 sm:p-6 bg-black">
                        <!-- If YouTube / Embed Video -->
                        <iframe
                            v-if="embeddedVideoUrl"
                            :src="embeddedVideoUrl"
                            class="w-full h-full max-w-4xl max-h-[80vh] rounded-xl border border-slate-800 shadow-2xl"
                            frameborder="0"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen
                        ></iframe>

                        <!-- Direct Video File (MP4) -->
                        <video
                            v-else-if="document.file_url"
                            :src="document.file_url"
                            controls
                            autoplay
                            class="w-full h-full max-w-4xl max-h-[80vh] rounded-xl shadow-2xl"
                        >
                            Browser Anda tidak mendukung tag video HTML5.
                        </video>
                    </div>
                </template>

                <!-- 4. OFFICE / OTHER DOCUMENT (Fallback with Google Viewer or Download) -->
                <template v-else>
                    <div class="flex flex-col items-center justify-center h-full p-8 text-center space-y-5 max-w-lg mx-auto">
                        <div class="h-20 w-20 rounded-2xl bg-slate-800 border border-slate-700 flex items-center justify-center text-3xl shadow-xl">
                            <span v-if="isOfficeDoc">📊</span>
                            <span v-else>📁</span>
                        </div>

                        <div>
                            <span class="px-2.5 py-1 rounded-md text-[10px] font-black uppercase tracking-wider bg-slate-800 text-slate-300 font-mono">
                                Format: {{ fileExt.toUpperCase() || 'DOKUMEN' }}
                            </span>
                            <h4 class="text-base font-black text-white mt-2">
                                {{ document.title || document.file_name }}
                            </h4>
                            <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                Format berkas ini (<strong>{{ fileExt.toUpperCase() }}</strong>) membutuhkan aplikasi pembaca eksternal (seperti Microsoft Office / PDF Reader) pada perangkat Anda.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                            <a
                                v-if="document.file_url"
                                :href="document.file_url"
                                :download="document.file_name || true"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-red-700 hover:bg-red-800 text-white text-xs font-black uppercase tracking-wider transition shadow-lg"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                <span>Unduh Dokumen Sekarang</span>
                            </a>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Bottom Status Footer -->
            <div class="px-4 sm:px-6 py-2 bg-slate-900 border-t border-slate-800 flex items-center justify-between text-[11px] text-slate-400 shrink-0">
                <span>LMS UKRI In-App Document Viewer &bull; Resolusi Tinggi</span>
                <span>Tekan <kbd class="px-1.5 py-0.5 rounded bg-slate-800 border border-slate-700 text-slate-300 font-mono text-[10px]">ESC</kbd> untuk menutup</span>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: scale(0.98);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

.animate-fade-in {
    animation: fadeIn 0.15s ease-out forwards;
}
</style>
