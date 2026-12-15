<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import EquipmentArt from '../components/EquipmentArt.vue';
import ExercisePicker from '../components/ExercisePicker.vue';
import Icon from '../components/Icon.vue';
import SheetDialog from '../components/SheetDialog.vue';
import TextField from '../components/TextField.vue';
import { sample } from '../equipment';
import { useText } from '../i18n';
import { to } from '../url';

defineProps({ routines: Array, library: Array });
const { t } = useText();

const editing = ref(null); // a routine, or {} for a new one
const view = ref('form'); // form, pick, delete
const list = ref([]);
const form = useForm({ name: '' });
const listError = computed(() => Object.entries(form.errors).find(([key]) => key.startsWith('exercises'))?.[1]);

function open(routine) {
    editing.value = routine ?? {};
    view.value = 'form';
    list.value = [...(routine?.exercises ?? [])];
    form.clearErrors();
    form.name = routine?.name ?? '';
}
const close = () => (editing.value = null);
function move(i, by) {
    const next = [...list.value];
    [next[i], next[i + by]] = [next[i + by], next[i]];
    list.value = next;
}
function add(exercise) {
    list.value.push(exercise);
    view.value = 'form';
}
function save() {
    form.transform((d) => ({ ...d, exercises: list.value.map((e) => e.id) }));
    const options = { preserveScroll: true, onSuccess: close };
    if (editing.value.id) form.put(to(`/routines/${editing.value.id}`), options);
    else form.post(to('/routines'), options);
}
const start = (routine) => router.post(to(`/routines/${routine.id}/start`));
const remove = () => router.delete(to(`/routines/${editing.value.id}`), { preserveScroll: true, onSuccess: close });
</script>
<template>
    <Head :title="t.nav.routines" />
    <div class="sheet">
        <div class="sheethead">
            <h1>{{ t.nav.routines }}</h1>
            <button type="button" class="plain" @click="open(null)"><Icon name="plus" />{{ t.newRoutine }}</button>
        </div>
        <p class="lead">{{ routines.length ? t.routinesIntro : t.noRoutines }}</p>
        <section v-for="r in routines" :key="r.id" class="routine" :aria-labelledby="`r${r.id}`">
            <h2 :id="`r${r.id}`">{{ r.name }}</h2>
            <ol>
                <li v-for="e in r.exercises" :key="e.id"><span class="pic"><EquipmentArt :kind="e.kind" :value="sample(e.kind)" /></span>{{ e.name }}</li>
            </ol>
            <div class="buttons">
                <button type="button" class="dark" :aria-label="`${t.startToday}: ${r.name}`" @click="start(r)">{{ t.startToday }}</button>
                <button type="button" class="plain" :aria-label="`${t.edit}: ${r.name}`" @click="open(r)"><Icon name="pen" />{{ t.edit }}</button>
            </div>
        </section>
    </div>

    <SheetDialog v-if="editing" :title="view === 'pick' ? t.pickExercise : editing.id ? t.editRoutine : t.newRoutine" @close="close">
        <form v-if="view === 'form'" class="stack" @submit.prevent="save">
            <TextField v-model="form.name" :label="t.routineName" :error="form.errors.name" maxlength="60" required autocomplete="off" />
            <fieldset>
                <legend>{{ t.routineExercises }}</legend>
                <ol class="order">
                    <li v-for="(e, i) in list" :key="e.id">
                        <span>{{ e.name }}</span>
                        <button type="button" :disabled="i === 0" :aria-label="`${t.moveUp}: ${e.name}`" @click="move(i, -1)"><Icon name="up" /></button>
                        <button type="button" :disabled="i === list.length - 1" :aria-label="`${t.moveDown}: ${e.name}`" @click="move(i, 1)"><Icon name="down" /></button>
                        <button type="button" :aria-label="`${t.takeOut}: ${e.name}`" @click="list.splice(i, 1)"><Icon name="x" /></button>
                    </li>
                </ol>
                <p v-if="listError" class="error">{{ listError }}</p>
                <p v-else-if="!list.length" class="hint">{{ t.routineEmpty }}</p>
                <button type="button" class="plain" @click="view = 'pick'"><Icon name="plus" />{{ t.add }}</button>
            </fieldset>
            <button class="save" :disabled="form.processing || !list.length">{{ t.save }}</button>
            <button v-if="editing.id" type="button" class="link" @click="view = 'delete'">{{ t.remove }}</button>
        </form>
        <ExercisePicker v-else-if="view === 'pick'" :library="library" :taken="list.map((e) => e.id)" @pick="add" />
        <template v-else>
            <p>{{ t.deleteRoutineSure }}</p>
            <div class="buttons"><button type="button" class="dark" @click="remove">{{ t.remove }}</button><button type="button" class="plain" @click="view = 'form'">{{ t.cancel }}</button></div>
        </template>
    </SheetDialog>
</template>
