<script setup>
defineProps({ name: { type: String, required: true } });
const paths = {
    door: 'M5 3h14v18H5zM9 7h6M9 10h6M15.5 14v3',
    bell: 'M3 10v4M6 7v10M18 7v10M21 10v4M6 12h12',
    shelf: 'M4 3v18M20 3v18M4 8h16M4 14h16M4 20h16',
    tag: 'M8 3h8l3 4v14H5V7zM12 8v.1M9 13h6M9 17h6',
    minus: 'M5 12h14',
    plus: 'M5 12h14M12 5v14',
    left: 'M15 5l-7 7 7 7',
    right: 'M9 5l7 7-7 7',
    up: 'M5 15l7-7 7 7',
    down: 'M5 9l7 7 7-7',
    pen: 'M4 20l1-5L16 4l4 4L9 19z',
    ok: 'M5 12.5l4.5 4.5L19 7.5',
    x: 'M6 6l12 12M18 6L6 18',
    camera: 'M3 8h4l2-3h6l2 3h4v11H3zM12 16.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7z',
};
</script>
<template>
    <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path :d="paths[name]" /></svg>
</template>
