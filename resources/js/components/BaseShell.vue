<script setup>
import { onUnmounted, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { message, say } from '../toast';
import { useText } from '../i18n';

const { t, locale } = useText();
watch(locale, (l) => (document.documentElement.lang = l));

// A change that didn't reach the server must never look saved.
const off = [
    router.on('networkError', (event) => { event.preventDefault(); say(t.value.offline); }),
    router.on('httpException', (event) => {
        const status = event.detail.response?.status;
        if (import.meta.env.DEV && ![419, 429].includes(status)) return;
        event.preventDefault();
        say({ 419: t.value.expired, 429: t.value.tooMany }[status] ?? t.value.failed);
    }),
];
onUnmounted(() => off.forEach((stop) => stop()));
</script>
<template>
    <a class="skip" href="#main">{{ t.skip }}</a>
    <svg class="defs" aria-hidden="true"><defs>
        <pattern id="kn" width="7" height="7" patternUnits="userSpaceOnUse"><path d="M0 0L7 7M7 0L0 7" stroke="#231A4D" stroke-width=".8" opacity=".5" /></pattern>
        <pattern id="br" width="9" height="9" patternUnits="userSpaceOnUse"><path d="M-1 7L7 -1M2 10L10 2" stroke="#231A4D" stroke-width="1.6" opacity=".6" /></pattern>
    </defs></svg>
    <slot />
    <div role="status" class="toast-area"><p v-if="message" :class="message.quiet ? 'sr' : 'toast'">{{ message.text }}</p></div>
</template>
