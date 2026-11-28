<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    href: {
        type: String,
        required: true,
    },
    as: {
        type: String,
        default: 'a',
    },
    method: {
        type: String,
        default: 'get',
    },
});
</script>

<template>
    <Link
        :href="href"
        :as="as"
        :method="method"
        class="block w-full px-4 py-2 text-start text-xs font-semibold leading-5 text-slate-700 transition duration-150 ease-in-out hover:bg-red-50 hover:text-red-700 focus:bg-red-50 focus:text-red-700 focus:outline-none"
    >
        <slot />
    </Link>
</template>
