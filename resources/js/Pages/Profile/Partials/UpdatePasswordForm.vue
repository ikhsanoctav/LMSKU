<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <header class="border-b border-slate-200 pb-4 mb-6">
            <h2 class="text-base font-black text-slate-900">
                Ubah Kata Sandi Akun
            </h2>

            <p class="mt-1 text-xs text-slate-500">
                Pastikan akun Anda menggunakan kata sandi yang kuat dan aman untuk melindungi integritas nilai akademik dan data perkuliahan.
            </p>
        </header>

        <form @submit.prevent="updatePassword" class="space-y-4 max-w-xl">
            <div>
                <InputLabel for="current_password" value="Kata Sandi Saat Ini" class="text-xs font-bold text-slate-700" />

                <TextInput
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    type="password"
                    class="mt-1 block w-full text-xs rounded-lg border-slate-300 focus:ring-red-600 focus:border-red-600"
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi lama Anda"
                />

                <InputError
                    :message="form.errors.current_password"
                    class="mt-1"
                />
            </div>

            <div>
                <InputLabel for="password" value="Kata Sandi Baru" class="text-xs font-bold text-slate-700" />

                <TextInput
                    id="password"
                    ref="passwordInput"
                    v-model="form.password"
                    type="password"
                    class="mt-1 block w-full text-xs rounded-lg border-slate-300 focus:ring-red-600 focus:border-red-600"
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter kombinasi huruf dan angka"
                />

                <InputError :message="form.errors.password" class="mt-1" />
            </div>

            <div>
                <InputLabel
                    for="password_confirmation"
                    value="Konfirmasi Kata Sandi Baru"
                    class="text-xs font-bold text-slate-700"
                />

                <TextInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    class="mt-1 block w-full text-xs rounded-lg border-slate-300 focus:ring-red-600 focus:border-red-600"
                    autocomplete="new-password"
                    placeholder="Ketik ulang kata sandi baru"
                />

                <InputError
                    :message="form.errors.password_confirmation"
                    class="mt-1"
                />
            </div>

            <div class="flex items-center gap-3 pt-3 border-t border-slate-200">
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-lg bg-slate-900 hover:bg-black text-white font-black text-xs uppercase tracking-wider transition shadow-sm disabled:opacity-50 flex items-center gap-2"
                    :disabled="form.processing"
                >
                    <svg v-if="form.processing" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>{{ form.processing ? 'Menyimpan...' : 'Perbarui Kata Sandi' }}</span>
                </button>

                <Transition
                    enter-active-class="transition ease-in-out duration-300"
                    enter-from-class="opacity-0 translate-y-1"
                    leave-active-class="transition ease-in-out duration-300"
                    leave-to-class="opacity-0"
                >
                    <span
                        v-if="form.recentlySuccessful"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold"
                    >
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Kata sandi berhasil diperbarui!</span>
                    </span>
                </Transition>
            </div>
        </form>
    </section>
</template>
