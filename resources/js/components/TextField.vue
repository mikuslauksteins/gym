<script setup>
import { useId } from 'vue';

defineOptions({ inheritAttrs: false });
defineProps({ label: String, error: String, hint: String });
const model = defineModel();
const id = useId();
</script>
<template>
    <div class="text">
        <label :for="id">{{ label }}</label>
        <input :id="id" v-model="model" v-bind="$attrs" :aria-invalid="!!error" :aria-describedby="error || hint ? `${id}-note` : null">
        <p v-if="error" :id="`${id}-note`" class="error">{{ error }}</p>
        <p v-else-if="hint" :id="`${id}-note`" class="hint">{{ hint }}</p>
    </div>
</template>
