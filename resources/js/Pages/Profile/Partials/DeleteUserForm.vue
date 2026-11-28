<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => passwordInput.value.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="space-y-4">
        <header>
            <h2 class="text-base font-black text-red-700 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>Hapus Akun Pengguna</span>
            </h2>

            <p class="mt-1 text-xs text-slate-500 max-w-xl">
                Setelah akun Anda dihapus, seluruh sumber daya dan data perkuliahan terkait akun ini akan dihapus secara permanen. Pastikan Anda telah mengunduh data penting sebelum melanjutkan.
            </p>
        </header>

        <DangerButton @click="confirmUserDeletion" class="text-xs uppercase font-bold tracking-wider">
            Hapus Akun Saya
        </DangerButton>

        <Modal :show="confirmingUserDeletion" @close="closeModal">
            <div class="p-6">
                <h2 class="text-base font-black text-slate-900">
                    Konfirmasi Penghapusan Akun
                </h2>

                <p class="mt-2 text-xs text-slate-600">
                    Apakah Anda yakin ingin menghapus akun ini secara permanen? Masukkan kata sandi Anda untuk memverifikasi tindakan ini.
                </p>

                <div class="mt-4">
                    <InputLabel
                        for="password"
                        value="Kata Sandi Konfirmasi"
                        class="text-xs font-bold text-slate-700"
                    />

                    <TextInput
                        id="password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        class="mt-1 block w-full text-xs rounded-lg border-slate-300 focus:ring-red-600 focus:border-red-600"
                        placeholder="Masukkan kata sandi Anda..."
                        @keyup.enter="deleteUser"
                    />

                    <InputError :message="form.errors.password" class="mt-1" />
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <SecondaryButton @click="closeModal" class="text-xs font-bold">
                        Batal
                    </SecondaryButton>

                    <DangerButton
                        class="text-xs font-bold uppercase tracking-wider"
                        :class="{ 'opacity-50': form.processing }"
                        :disabled="form.processing"
                        @click="deleteUser"
                    >
                        {{ form.processing ? 'Menghapus...' : 'Ya, Hapus Akun' }}
                    </DangerButton>
                </div>
            </div>
        </Modal>
    </section>
</template>
