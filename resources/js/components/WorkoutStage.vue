<script setup>
import { computed, nextTick, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { fieldsOf, forgetPlates, shown, startOf, typeOf } from '../equipment';
import { beats, useDescribe } from '../describe';
import { useText } from '../i18n';
import { say } from '../toast';
import EquipmentArt from './EquipmentArt.vue';
import Icon from './Icon.vue';
import StepField from './StepField.vue';
import { to } from '../url';

/** The open exercise: its equipment, last time, and the next set ready to save. */
const props = defineProps({ item: Object, date: String, today: String });
const emit = defineEmits(['finished']);
const { t, onDay } = useText();
const { pieces, one, line, words, label } = useDescribe();

const kind = computed(() => props.item.kind);
const cardio = computed(() => typeOf(kind.value) === 'cardio');
const editing = ref(null);
const asking = ref(false); // "delete this exercise from this day?"
const fresh = ref(null);
const busy = ref(false);
const errors = ref({});
const values = reactive({});
const inputs = ref([]);

/** The next set starts as the last one: today's, else the first one from last time */
function fill(from) {
    const source = from ?? props.item.sets.at(-1) ?? props.item.last?.sets[0] ?? startOf(kind.value);
    for (const [field, , min] of fieldsOf(kind.value)) values[field] = source[field] ?? min;
    errors.value = {};
}
fill();
forgetPlates();

const value = computed(() => shown(kind.value, values));
const caption = computed(() => words(kind.value, value.value));

const recordId = computed(() => {
    let best = props.item.best?.set, id = null;
    if (!best) return null;
    for (const set of props.item.sets) if (beats(set, best, kind.value)) { best = set; id = set.id; }
    return id;
});

/* On wide screens the barbell caption sits under the sleeve, right of the plates */
const stage = ref(), art = ref();
const heavy = ref(false);
function place() {
    const svg = stage.value?.querySelector('.art svg'), m = svg?.getScreenCTM();
    if (!m) return;
    const x = art.value.art.x, box = stage.value.getBoundingClientRect();
    heavy.value = x > 170;
    stage.value.style.setProperty('--capx', `${m.a * x + m.e - box.left + 20}px`);
    stage.value.style.setProperty('--bary', `${m.f - box.top}px`);
}
let watcher;
onMounted(() => { place(); watcher = new ResizeObserver(place); watcher.observe(stage.value); });
onUnmounted(() => watcher.disconnect());
watch(value, () => nextTick(place));

const sending = (done) => ({
    preserveScroll: true, preserveState: true, only: ['workout', 'month'],
    onStart: () => (busy.value = true),
    onFinish: () => (busy.value = false),
    onError: (e) => (errors.value = e),
    onSuccess: done,
});

async function save() {
    if (busy.value) return;
    inputs.value.forEach((input) => input.commit());
    await nextTick();
    const set = { ...values }, id = editing.value;
    const done = () => {
        fresh.value = id ?? props.item.sets.at(-1)?.id;
        editing.value = null;
        fill();
        say(`${t.value.saved}: ${one(set, kind.value)}`, { quiet: true });
    };
    if (id) router.put(to(`/sets/${id}`), set, sending(done));
    else router.post(to(`/days/${props.date}/exercises/${props.item.id}/sets`), set, sending(done));
}
function stop() { editing.value = null; fill(); }
function edit(set) {
    if (editing.value === set.id) return stop();
    editing.value = set.id;
    fill(set);
}
const remove = () => router.delete(to(`/sets/${editing.value}`), sending(() => { stop(); say(t.value.setDeleted, { quiet: true }); }));
const finish = () => router.put(to(`/days/${props.date}/exercises/${props.item.id}`), { finished: true }, sending(() => emit('finished')));
const takeOff = () => router.delete(to(`/days/${props.date}/exercises/${props.item.id}`), sending());
const wipe = () => router.delete(to(`/days/${props.date}/exercises/${props.item.id}`), { data: { with_sets: true }, ...sending(() => { asking.value = false; say(t.value.dayDeleted, { quiet: true }); }) });
</script>
<template>
    <section ref="stage" class="stage" :class="{ heavy }" :data-kind="kind" aria-labelledby="exercise-name">
        <h2 id="exercise-name" class="name" tabindex="-1">{{ item.name }}</h2>
        <div class="scene">
            <div class="art"><EquipmentArt ref="art" :kind="kind" :value="value" mode="big" /></div>
            <div class="last">
                <template v-if="item.last">
                    <h3>{{ t.last }}, {{ onDay(item.last.date, today) }}</h3>
                    <ul>
                        <template v-if="cardio"><li v-for="p in pieces(item.last.sets[0], kind)" :key="p">{{ p }}</li></template>
                        <li v-else-if="typeOf(kind) === 'body'">{{ line(item.last.sets, kind) }}</li>
                        <template v-else><li v-for="s in item.last.sets.slice(0, 4)" :key="s.id">{{ one(s, kind) }}</li></template>
                    </ul>
                </template>
                <h3 v-else>{{ t.first }}</h3>
            </div>
            <div class="cap" aria-live="polite"><p>{{ caption[0] }}<strong>{{ caption[1] }}</strong>{{ caption[2] }}</p></div>
        </div>
        <form class="act" @submit.prevent="save">
            <div class="fields">
                <StepField
                    v-for="(field, i) in fieldsOf(kind)" :id="`f-${field[0]}`" :key="field[0]" ref="inputs" v-model="values[field[0]]"
                    :field="field" :label="label(field[0], kind)" :wide="i === 2" :error="errors[field[0]]"
                />
            </div>
            <button class="save" :aria-disabled="busy">{{ editing ? t.saveChanges : cardio ? t.save : t.saveSet }}</button>
        </form>
    </section>
    <section class="band" aria-labelledby="logged-title">
        <h3 id="logged-title">{{ date === today ? t.today : t.thatDay }}</h3>
        <ul class="sets">
            <li v-for="s in item.sets" :key="s.id">
                <button type="button" :aria-pressed="editing === s.id" :class="{ new: fresh === s.id }" @click="edit(s)">
                    <span class="sr">{{ t.edit }}: </span>{{ one(s, kind) }}<small v-if="recordId === s.id">{{ t.record }}</small><Icon name="pen" />
                </button>
            </li>
            <li v-if="!item.sets.length" class="none">{{ t.noSets }}</li>
        </ul>
        <div class="more">
            <template v-if="editing">
                <button type="button" class="link" @click="remove">{{ t.deleteSet }}</button>
                <button type="button" class="link" @click="stop">{{ t.cancel }}</button>
            </template>
            <template v-else-if="asking">
                <span class="ask">{{ t.deleteDaySure }}</span>
                <button type="button" class="link" @click="wipe">{{ t.deleteDayYes }}</button>
                <button type="button" class="link" @click="asking = false">{{ t.cancel }}</button>
            </template>
            <template v-else>
                <button v-if="item.sets.length && !item.finished" type="button" class="link" @click="finish">{{ t.finish }}</button>
                <button v-if="!item.sets.length" type="button" class="link" @click="takeOff">{{ t.takeOff }}</button>
                <Link class="link" :href="to(`/exercises/${item.id}`)">{{ t.progress }}</Link>
                <button v-if="item.sets.length" type="button" class="link" @click="asking = true">{{ t.deleteDay }}</button>
            </template>
        </div>
    </section>
</template>
