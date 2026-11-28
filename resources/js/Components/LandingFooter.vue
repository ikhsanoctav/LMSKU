<script setup>
</script>

<template>
    <footer class="bg-white border-t border-slate-200 py-14 text-slate-600">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid gap-10 lg:grid-cols-12">
                <!-- Brand info -->
                <div class="lg:col-span-5">
                    <div class="flex items-center gap-3">
                        <img
                            src="/images/logo-ukri.png"
                            alt="Logo UKRI"
                            class="h-10 w-10 object-contain"
                        />
                        <div>
                            <span class="text-lg font-black text-slate-900 block leading-tight">
                                LMS <span class="text-red-600">UKRI</span>
                            </span>
                            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">
                                Universitas Kebangsaan Republik Indonesia
                            </span>
                        </div>
                    </div>
                    <p class="mt-4 text-xs leading-relaxed text-slate-500 max-w-sm">
                        Platform pembelajaran digital resmi yang mengedepankan kualitas, transparansi akademik, dan kemudahan bagi seluruh mahasiswa dan tenaga pengajar UKRI.
                    </p>
                </div>

                <!-- Campus address -->
                <div class="lg:col-span-4">
                    <h4 class="text-xs font-black uppercase tracking-wider text-slate-900">Kampus UKRI</h4>
                    <p class="mt-3 text-xs leading-relaxed text-slate-500">
                        Jl. Terusan Halimun No. 37, Lingkar Selatan, Kec. Lengkong, Kota Bandung, Jawa Barat 40263
                    </p>
                    <div class="mt-3 text-xs text-slate-600">
                        <div>Helpdesk IT: <strong class="text-red-600">helpdesk@ukri.ac.id</strong></div>
                        <div class="mt-0.5">Website Resmi: <a href="https://ukri.ac.id" target="_blank" class="text-red-600 hover:underline font-bold">www.ukri.ac.id</a></div>
                    </div>
                </div>

                <!-- Quick links -->
                <div class="lg:col-span-3">
                    <h4 class="text-xs font-black uppercase tracking-wider text-slate-900">Navigasi Cepat</h4>
                    <ul class="mt-3 space-y-2 text-xs font-bold">
                        <li><a href="#beranda" class="hover:text-red-600 transition">Beranda</a></li>
                        <li><a href="#peran" class="hover:text-red-600 transition">Panduan Sivitas</a></li>
                        <li><a href="#fitur" class="hover:text-red-600 transition">Fitur Kuliah</a></li>
                        <li><a href="#fakultas" class="hover:text-red-600 transition">Fakultas & Prodi</a></li>
                        <li><a href="https://wa.me/6287779723709?text=Halo%20Helpdesk%20LMS%20UKRI%2C%20saya%20butuh%20bantuan" target="_blank" rel="noopener noreferrer" class="hover:text-red-600 transition">Pusat Bantuan (WhatsApp)</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-12 pt-6 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-3">
                <p>© 2026 Universitas Kebangsaan Republik Indonesia (UKRI). All rights reserved.</p>
                <p class="font-bold text-red-600">LMS UKRI v1.0 • Pembelajaran Digital Merah Putih</p>
            </div>
        </div>
    </footer>
</template>
