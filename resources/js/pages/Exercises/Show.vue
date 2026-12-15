<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import EquipmentArt from '../../components/EquipmentArt.vue';
import ExerciseForm from '../../components/ExerciseForm.vue';
import Icon from '../../components/Icon.vue';
import ProgressChart from '../../components/ProgressChart.vue';
import SheetDialog from '../../components/SheetDialog.vue';
import { useDescribe } from '../../describe';
import { sample, shown, typeOf } from '../../equipment';
import { useText } from '../../i18n';
import { to } from '../../url';

const props = defineProps({ exercise: Object, best: Object, days: Array });
const { t, onDay } = useText();
const { one, line } = useDescribe();
const dialog = ref(null); // edit, delete, or a day's date to delete from the history

const kind = computed(() => props.exercise.kind);
const value = computed(() => (props.best ? shown(kind.value, props.best.set) : sample(kind.value)));

/* What "better" means here: weight, distance (or time when distance isn't logged), or reps */
const measure = computed(() => {
    const sets = props.days.flatMap((d) => d.sets);
    if (typeOf(kind.value) === 'cardio') return sets.some((s) => s.distance) ? 'distance' : 'minutes';
    return typeOf(kind.value) === 'body' && !sets.some((s) => s.weight) ? 'body' : 'weight';
});
const points = computed(() => {
    const field = measure.value === 'body' ? 'reps' : measure.value;
    return props.days.map((d) => ({ date: d.date, value: Math.max(...d.sets.map((s) => s[field] ?? 0)) }))
        .filter((p) => p.value > 0).reverse();
});
const remove = () => router.delete(to(`/exercises/${props.exercise.id}`));
const wipeDay = (date) => router.delete(to(`/days/${date}/exercises/${props.exercise.id}`), { data: { with_sets: true }, preserveScroll: true, onSuccess: () => { dialog.value = null; } });
</script>
<template>
    <Head :title="exercise.name" />
    <div class="sheet">
        <Link class="link" :href="to('/exercises')"><Icon name="left" />{{ t.allExercisesBack }}</Link>
        <div class="hero">
            <div>
                <h1>{{ exercise.name }}</h1>
                <p class="hint">{{ t.kinds[kind] }}</p>
                <p v-if="best" class="bestline">{{ t.best }} <strong>{{ one(best.set, kind) }}</strong> <Link :href="to(`/?day=${best.date}`)">{{ onDay(best.date) }}</Link></p>
                <p v-else>{{ t.noHistory }}</p>
                <p v-if="exercise.deleted" class="hint">{{ t.deletedExercise }}</p>
                <div v-else-if="exercise.own" class="buttons">
                    <button type="button" class="plain" @click="dialog = 'edit'"><Icon name="pen" />{{ t.edit }}</button>
                    <button type="button" class="plain" @click="dialog = 'delete'">{{ t.remove }}</button>
                </div>
            </div>
            <EquipmentArt :kind="kind" :value="value" :mode="kind === 'bar' ? 'big' : 'shelf'" />
        </div>
        <template v-if="days.length">
            <ProgressChart v-if="points.length > 1" :points="points" :title="t.chart[measure]" />
            <p v-else class="hint">{{ t.chartOne }}</p>
            <h2>{{ t.history }}</h2>
            <dl class="history">
                <div v-for="d in days" :key="d.date">
                    <dt><Link :href="to(`/?day=${d.date}`)">{{ onDay(d.date) }}</Link></dt>
                    <dd>{{ line(d.sets, kind) }}</dd>
                    <dd class="del"><button type="button" class="link" @click="dialog = d.date">{{ t.remove }}<span class="sr">: {{ onDay(d.date) }}</span></button></dd>
                </div>
            </dl>
        </template>
    </div>
    <SheetDialog v-if="dialog === 'edit'" :title="t.ownExercise" @close="dialog = null"><ExerciseForm :exercise="exercise" :fixed="days.length > 0" @saved="dialog = null" /></SheetDialog>
    <SheetDialog v-if="dialog && !['edit', 'delete'].includes(dialog)" :title="`${exercise.name}, ${onDay(dialog)}`" @close="dialog = null">
        <p>{{ t.deleteDaySure }}</p>
        <div class="buttons"><button type="button" class="dark" @click="wipeDay(dialog)">{{ t.deleteDayYes }}</button><button type="button" class="plain" @click="dialog = null">{{ t.cancel }}</button></div>
    </SheetDialog>
    <SheetDialog v-if="dialog === 'delete'" :title="exercise.name" @close="dialog = null">
        <p>{{ t.deleteExerciseSure }}</p>
        <div class="buttons"><button type="button" class="dark" @click="remove">{{ t.remove }}</button><button type="button" class="plain" @click="dialog = null">{{ t.cancel }}</button></div>
    </SheetDialog>
</template>
