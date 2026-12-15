<script setup>
import { useForm } from '@inertiajs/vue3';
import { KINDS, sample } from '../equipment';
import { useText } from '../i18n';
import EquipmentArt from './EquipmentArt.vue';
import TextField from './TextField.vue';
import { to } from '../url';

/** Creates or changes the user's own exercise. With a date it also goes on that day's list. */
const props = defineProps({ exercise: Object, date: String, fixed: Boolean, name: { type: String, default: '' }, kind: { type: String, default: 'bar' } });
const emit = defineEmits(['saved']);
const { t } = useText();
const form = useForm({ name: props.exercise?.name ?? props.name, equipment: props.exercise?.kind ?? props.kind, date: props.date ?? null });

function save() {
    const options = { preserveScroll: true, preserveState: true, onSuccess: () => emit('saved') };
    if (props.exercise) form.put(to(`/exercises/${props.exercise.id}`), options);
    else form.post(to('/exercises'), options);
}
</script>
<template>
    <form class="stack" @submit.prevent="save">
        <TextField v-model="form.name" :label="t.exerciseName" :error="form.errors.name" maxlength="80" required autocomplete="off" />
        <fieldset>
            <legend>{{ t.equipment }}</legend>
            <p class="hint">{{ fixed ? t.equipmentFixed : t.equipmentHint }}</p>
            <div v-if="!fixed" class="kinds">
                <label v-for="kind in KINDS" :key="kind">
                    <input v-model="form.equipment" type="radio" name="equipment" :value="kind">
                    <span class="pic"><EquipmentArt :kind="kind" :value="sample(kind)" /></span>
                    <span>{{ t.kinds[kind] }}</span>
                </label>
            </div>
            <p v-if="form.errors.equipment" class="error">{{ form.errors.equipment }}</p>
        </fieldset>
        <button class="save" :disabled="form.processing">{{ t.save }}</button>
    </form>
</template>
