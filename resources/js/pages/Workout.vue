<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import EquipmentArt from '../components/EquipmentArt.vue';
import ExerciseForm from '../components/ExerciseForm.vue';
import ExercisePicker from '../components/ExercisePicker.vue';
import Icon from '../components/Icon.vue';
import LockerWall from '../components/LockerWall.vue';
import OpenLocker from '../components/OpenLocker.vue';
import SheetDialog from '../components/SheetDialog.vue';
import WorkoutStage from '../components/WorkoutStage.vue';
import { useDescribe } from '../describe';
import { sample, shown } from '../equipment';
import { useText } from '../i18n';
import { to } from '../url';

const props = defineProps({ today: String, month: Object, workout: Object, opened: Object, routines: Array, library: Array });
const { t, day, weekdayName } = useText();
const { line } = useDescribe();

const items = computed(() => props.workout.items);
const dialog = ref(null); // routine, add, create
const draftName = ref('');
const draftKind = ref('bar');
const room = ref();

/* Pick up where the user left off: the exercise in progress, else the next one */
const resume = () => (items.value.findLast((i) => i.sets.length && !i.finished) ?? items.value.find((i) => !i.finished) ?? items.value[0])?.id ?? null;
const openId = ref(resume());
const item = computed(() => items.value.find((i) => i.id === openId.value));
watch(() => props.workout.date, () => (openId.value = resume()));
watch(items, () => { if (!item.value) openId.value = resume(); });

const behavior = () => (matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth');
const wide = () => matchMedia('(min-width: 1280px)').matches;
async function toStage() {
    await nextTick();
    if (wide()) scrollTo({ top: 0, behavior: behavior() });
    else room.value.scrollIntoView({ behavior: behavior() });
    document.querySelector('#exercise-name')?.focus({ preventScroll: true });
}
function show(id) { openId.value = id; toStage(); }
function next() {
    const follow = items.value.find((i) => !i.finished);
    if (follow) show(follow.id);
}

/* The wall and the lockers live in the address, so Back closes a locker */
const visit = (query, after) => router.get(to('/'), query, { preserveState: true, preserveScroll: true, only: ['month', 'opened', 'workout', 'today'], onSuccess: after });
const openDay = (date) => visit(date === props.today ? { month: props.month.key } : { day: date, month: props.month.key }, () => {
    if (!wide() && room.value.getBoundingClientRect().top > innerHeight - 420) room.value.scrollIntoView({ behavior: behavior() });
});
const turn = (key) => visit({ ...(props.opened ? { day: props.opened.date } : {}), month: key });
const back = () => visit({}, () => document.querySelector('#exercise-name')?.focus({ preventScroll: true }));
const editDay = (date) => visit({ day: date, month: date.slice(0, 7), edit: 1 }, toStage);

const changing = (after) => ({
    preserveScroll: true, preserveState: true, only: ['workout', 'month'],
    onSuccess: () => { dialog.value = null; after?.(); },
});
const choose = (id) => router.put(to(`/days/${props.workout.date}/routine`), { routine_id: id }, changing(() => (openId.value = resume())));
const pick = (e) => router.post(to(`/days/${props.workout.date}/exercises`), { exercise_id: e.id }, changing(() => show(e.id)));
const create = (name, kind = 'bar') => { draftName.value = name; draftKind.value = kind; dialog.value = 'create'; };
const created = () => { dialog.value = null; show(items.value.at(-1).id); };

const info = (i) => {
    if (i.sets.length) return `${props.workout.date === props.today ? t.value.today : t.value.thatDay} ${line(i.sets, i.kind)}`;
    return i.last ? `${t.value.last} ${line(i.last.sets, i.kind)}` : t.value.first;
};
const picture = (i) => { const set = i.sets.at(-1) ?? i.last?.sets[0]; return set ? shown(i.kind, set) : sample(i.kind); };
</script>
<template>
    <Head :title="opened ? day(opened.date) : workout.name ?? t.freeWorkout" />
    <div class="page">
        <LockerWall :month="month" :today="today" :selected="opened?.date ?? workout.date" @open="openDay" @month="turn" />
        <div ref="room" class="room">
            <OpenLocker v-if="opened" :day="opened" @back="back" @edit="editDay(opened.date)" />
            <template v-else>
                <div v-if="workout.date !== today" class="pastbar">
                    <p>{{ weekdayName(workout.date) }}, {{ day(workout.date) }}</p>
                    <button type="button" class="plain" @click="openDay(workout.date)">{{ t.readyThatDay }}</button>
                </div>
                <WorkoutStage v-if="item" :key="`${workout.date}-${item.id}`" :item="item" :date="workout.date" :today="today" @finished="next" />
                <section class="plan" aria-labelledby="routine-name">
                    <div class="phead">
                        <div><h2 id="routine-name">{{ workout.name ?? t.freeWorkout }}</h2><p>{{ weekdayName(workout.date) }}, {{ day(workout.date) }}</p></div>
                        <button type="button" class="plain" @click="dialog = 'routine'">{{ t.change }}</button>
                    </div>
                    <ul class="ex">
                        <li v-for="i in items" :key="i.id">
                            <button type="button" :class="{ fin: i.finished }" :aria-current="i.id === openId ? 'true' : null" @click="show(i.id)">
                                <span class="pic"><EquipmentArt :kind="i.kind" :value="picture(i)" /></span>
                                <span class="txt"><b>{{ i.name }}</b><small>{{ info(i) }}</small></span>
                                <span v-if="i.finished" class="state"><Icon name="ok" />{{ t.done }}</span>
                                <span v-else-if="i.id === openId" class="state">{{ t.open }}</span>
                            </button>
                        </li>
                        <li v-if="!items.length" class="none">{{ t.emptyList }}</li>
                    </ul>
                    <button type="button" class="plain add" @click="dialog = 'add'"><Icon name="plus" />{{ t.add }}</button>
                </section>
            </template>
            <footer class="foot"><p>{{ t.privacy }}</p><Link class="link" :href="to('/logout')" method="post" as="button">{{ t.logout }}</Link></footer>
        </div>
    </div>

    <SheetDialog v-if="dialog === 'routine'" :title="t.chooseRoutine" @close="dialog = null">
        <ul class="opts">
            <li v-for="r in routines" :key="r.id"><button type="button" @click="choose(r.id)"><span>{{ r.name }}</span><small v-if="r.id === workout.routineId">{{ t.chosen }}</small></button></li>
            <li><button type="button" @click="choose(null)"><span>{{ t.startEmpty }}</span></button></li>
        </ul>
    </SheetDialog>
    <SheetDialog v-if="dialog === 'add'" :title="t.pickExercise" @close="dialog = null">
        <ExercisePicker :library="library" :taken="items.map((i) => i.id)" can-create @pick="pick" @create="create" />
    </SheetDialog>
    <SheetDialog v-if="dialog === 'create'" :title="t.ownExercise" @close="dialog = null">
        <ExerciseForm :date="workout.date" :name="draftName" :kind="draftKind" @saved="created" />
    </SheetDialog>
</template>
