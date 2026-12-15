<script setup>
import { ref, watch } from 'vue';
import { useText } from '../i18n';
import Icon from './Icon.vue';

const props = defineProps({ id: String, label: String, field: Array, wide: Boolean, error: String });
const model = defineModel({ type: Number });
const { t, num } = useText();

const [, step, min, max] = props.field;
const PRECISION = { reps: 1, minutes: 1, weight: 0.5, level: 0.5, distance: 0.01 };
const typed = ref(num(model.value));
watch(() => num(model.value), (text) => (typed.value = text));

const clean = (n) => Math.round(n * 100) / 100;
const set = (n) => (model.value = clean(Math.min(max, Math.max(min, n))));

function commit() {
    const n = parseFloat(String(typed.value).replace(',', '.'));
    if (Number.isFinite(n)) set(Math.round(n / PRECISION[props.field[0]]) * PRECISION[props.field[0]]);
    typed.value = num(model.value);
}
/** Next or previous whole step, so 61 goes to 62.5 and not 63.5 */
function move(dir) {
    const at = model.value / step;
    set((dir > 0 ? Math.floor(at + 1e-6) + 1 : Math.ceil(at - 1e-6) - 1) * step);
}
defineExpose({ commit });
</script>
<template>
    <div class="field" :class="{ wide }">
        <label :for="id">{{ label }}</label>
        <div class="step">
            <button type="button" :disabled="model <= min" :aria-label="`${t.less}: ${label}`" @click="move(-1)"><Icon name="minus" /></button>
            <input :id="id" v-model="typed" inputmode="decimal" autocomplete="off" :aria-invalid="!!error" @focus="$event.target.select()" @change="commit">
            <button type="button" :disabled="model >= max" :aria-label="`${t.more}: ${label}`" @click="move(1)"><Icon name="plus" /></button>
        </div>
        <p v-if="error" class="error">{{ error }}</p>
    </div>
</template>
