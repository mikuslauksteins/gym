<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import EquipmentArt from '../../components/EquipmentArt.vue';
import ExerciseForm from '../../components/ExerciseForm.vue';
import Icon from '../../components/Icon.vue';
import MachineSnap from '../../components/MachineSnap.vue';
import SheetDialog from '../../components/SheetDialog.vue';
import { sample } from '../../equipment';
import { useText } from '../../i18n';
import { matches } from '../../search';
import { to } from '../../url';

const props = defineProps({ exercises: Array });
const { t, onDay } = useText();
const query = ref('');
const creating = ref(false);
const draft = ref({ name: '', kind: 'bar' });
const page = usePage();
const create = (name = query.value.trim(), kind = 'bar') => { draft.value = { name, kind }; creating.value = true; };

// Yours first, then the plain exercises, then each maker's line (Technogym Selection 700, ...) on its own.
const groups = computed(() => {
    const found = props.exercises.filter((e) => matches(query.value, e.name, t.value.kinds[e.kind], e.line, e.machine));
    const yours = found.filter((e) => e.lastDate || e.own).sort((a, b) => (b.lastDate ?? '').localeCompare(a.lastDate ?? ''));
    const rest = found.filter((e) => !e.lastDate && !e.own);
    const lines = [...new Set(rest.map((e) => e.line).filter(Boolean))].sort();
    return [
        [t.value.doneByYou, yours],
        [yours.length ? t.value.otherExercises : t.value.allExercises, rest.filter((e) => !e.line)],
        ...lines.map((line) => [line, rest.filter((e) => e.line === line)]),
    ].filter(([, list]) => list.length);
});
</script>
<template>
    <Head :title="t.nav.exercises" />
    <div class="sheet">
        <div class="sheethead">
            <h1>{{ t.nav.exercises }}</h1>
            <button type="button" class="plain" @click="create()"><Icon name="plus" />{{ t.createOwn }}</button>
        </div>
        <MachineSnap v-if="page.props.canSnap" @pick="(e) => router.visit(to(`/exercises/${e.id}`))" @create="create" />
        <input v-model="query" type="search" class="search" :placeholder="t.search" :aria-label="t.search">
        <section v-for="[title, list] in groups" :key="title">
            <h2>{{ title }}</h2>
            <ul class="ex">
                <li v-for="e in list" :key="e.id">
                    <Link :href="to(`/exercises/${e.id}`)">
                        <span class="pic"><EquipmentArt :kind="e.kind" :value="sample(e.kind)" /></span>
                        <span class="txt"><b>{{ e.name }}</b><small>{{ e.lastDate ? t.lastOn(onDay(e.lastDate)) : e.line ? `${e.machine} · ${t.kinds[e.kind]}` : t.kinds[e.kind] }}</small></span>
                        <span v-if="e.own" class="state">{{ t.own }}</span>
                    </Link>
                </li>
            </ul>
        </section>
        <p v-if="!groups.length" class="none">{{ t.noMatch }}</p>
    </div>
    <SheetDialog v-if="creating" :title="t.ownExercise" @close="creating = false"><ExerciseForm :name="draft.name" :kind="draft.kind" @saved="creating = false" /></SheetDialog>
</template>
