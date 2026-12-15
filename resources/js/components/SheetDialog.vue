<script setup>
import { onMounted, ref } from 'vue';
import { useText } from '../i18n';
import Icon from './Icon.vue';

defineProps({ title: String });
const emit = defineEmits(['close']);
const { t } = useText();
const dialog = ref();
onMounted(() => dialog.value.showModal());
</script>
<template>
    <dialog ref="dialog" aria-labelledby="sheet-title" @close="emit('close')" @mousedown.self="dialog.close()">
        <div class="dhead">
            <h2 id="sheet-title">{{ title }}</h2>
            <button type="button" :aria-label="t.close" @click="dialog.close()"><Icon name="x" /></button>
        </div>
        <slot />
    </dialog>
</template>
