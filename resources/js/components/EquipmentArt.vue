<script setup>
import { computed } from 'vue';
import { drawing } from '../equipment';
import { useDescribe } from '../describe';
import { useText } from '../i18n';

const props = defineProps({ kind: String, value: Number, mode: { type: String, default: 'row' } });
const { num } = useText();
const { words } = useDescribe();

const art = computed(() => drawing(props.kind, props.value, props.mode, num));
const label = computed(() => words(props.kind, props.value).filter(Boolean).join(' '));
defineExpose({ art });
</script>
<template>
    <!-- v-html is safe here: the markup is built in equipment.js from numbers only -->
    <svg
        class="draw" :class="mode" :viewBox="art.viewBox"
        :preserveAspectRatio="`${mode === 'big' ? 'xMaxYMax' : 'xMidYMax'} meet`"
        :role="mode === 'big' ? 'img' : null" :aria-label="mode === 'big' ? label : null" :aria-hidden="mode === 'big' ? null : true"
        v-html="art.markup"
    />
</template>
