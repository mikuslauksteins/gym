import { ref } from 'vue';

/** One short message at a time, read out by screen readers. */
export const message = ref(null);
let timer;

export function say(text, { quiet = false } = {}) {
    clearTimeout(timer);
    message.value = { text, quiet };
    timer = setTimeout(() => (message.value = null), quiet ? 1500 : 7000);
}
