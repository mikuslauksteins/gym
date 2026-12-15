<script setup>
import { computed, ref } from 'vue';
import { capital, parts, useText, weekday } from '../i18n';
import Icon from './Icon.vue';

const props = defineProps({ month: Object, today: String, selected: String });
const emit = defineEmits(['open', 'month']);
const { t, weekdayName } = useText();

const whole = ref(false);
const hinted = ref(localStorage.getItem('opened-locker') === '1');

const year = computed(() => parts(props.month.key)[0]);
const index = computed(() => parts(props.month.key)[1] - 1);
const pad = (n) => String(n).padStart(2, '0');
const shifted = (by) => {
    const d = new Date(Date.UTC(year.value, index.value + by, 1));
    return `${d.getUTCFullYear()}-${pad(d.getUTCMonth() + 1)}`;
};
const monthName = (by) => capital(t.value.months[(index.value + by + 12) % 12]);
const isCurrent = computed(() => props.month.key === props.today.slice(0, 7));
const title = computed(() => capital(t.value.months[index.value]) + (year.value === parts(props.today)[0] ? '' : ` ${year.value}`));
const count = computed(() => Object.keys(props.month.trained).length);

const lead = computed(() => weekday(`${props.month.key}-01`));
const days = computed(() => {
    const total = new Date(Date.UTC(year.value, index.value + 1, 0)).getUTCDate();
    return Array.from({ length: total }, (_, i) => {
        const date = `${props.month.key}-${pad(i + 1)}`;
        return {
            n: i + 1, date, row: Math.floor((i + lead.value) / 7),
            trained: date in props.month.trained, name: props.month.trained[date],
            isToday: date === props.today, later: date > props.today,
        };
    });
});
const rows = computed(() => days.value.at(-1).row + 1);
const tail = computed(() => rows.value * 7 - lead.value - days.value.length);

// On a phone the wall starts as two weeks: this one and the one before.
const short = computed(() => isCurrent.value && !whole.value);
const firstRow = computed(() => Math.max(0, days.value.find((d) => d.isToday)?.row - 1 || 0));
const hiddenRow = (row) => short.value && (row < firstRow.value || row > firstRow.value + 1);

const describe = (d) => `${weekdayName(d.date)}, ${d.isToday ? t.value.todayIs + ', ' : ''}${d.trained ? d.name ?? t.value.freeWorkout : t.value.nothingLogged}`;

function open(d) {
    if (d.trained && !d.isToday && !hinted.value) {
        hinted.value = true;
        localStorage.setItem('opened-locker', '1');
    }
    emit('open', d.date);
}
</script>
<template>
    <section class="wallside" aria-labelledby="month-title"><div class="fix">
        <div class="month">
            <h1 id="month-title">{{ title }}</h1>
            <p>{{ isCurrent ? t.trainedNow(count) : t.trainedThen(count) }}</p>
            <button v-if="isCurrent" type="button" class="all" :aria-expanded="whole" aria-controls="wall" @click="whole = !whole">{{ whole ? t.twoWeeks : t.wholeMonth }}</button>
            <button v-else type="button" class="all always" @click="emit('month', today.slice(0, 7))">{{ t.thisMonth }}</button>
            <div class="turn" :class="{ folded: short }">
                <button type="button" @click="emit('month', shifted(-1))"><Icon name="left" /><span class="sr">{{ t.prevMonth }}: </span>{{ monthName(-1) }}</button>
                <button v-if="!isCurrent" type="button" @click="emit('month', shifted(1))"><span class="sr">{{ t.nextMonth }}: </span>{{ monthName(1) }}<Icon name="right" /></button>
            </div>
        </div>
        <div class="days" aria-hidden="true"><span v-for="(d, i) in t.weekdayLetters" :key="i">{{ d }}</span></div>
        <ol id="wall" class="wall" :class="{ full: !short }" :style="{ '--rows': rows }">
            <li v-if="lead" class="bay" :class="{ away: hiddenRow(0) }" :style="{ gridColumn: `span ${lead}` }" aria-hidden="true" />
            <li v-for="d in days" :key="d.date" :class="{ away: hiddenRow(d.row) }">
                <span v-if="d.later" class="d shut"><span class="n">{{ d.n }}</span></span>
                <button
                    v-else type="button" class="d" :class="d.isToday ? ['now', { went: d.trained }] : d.trained ? 'lit' : 'shut'"
                    :aria-pressed="selected === d.date" :aria-current="d.isToday ? 'date' : null" @click="open(d)"
                >
                    <template v-if="d.isToday"><i class="leaf" /><span class="in"><span class="n">{{ d.n }}</span> <span class="word" aria-hidden="true">{{ t.today }}</span></span></template>
                    <template v-else-if="d.trained"><span class="in" /><i class="leaf" /><span class="n">{{ d.n }}</span></template>
                    <span v-else class="n">{{ d.n }}</span>
                    <span class="sr"> {{ describe(d) }}</span>
                </button>
            </li>
            <li v-if="tail" class="bay" :class="{ away: hiddenRow(rows - 1) }" :style="{ gridColumn: `span ${tail}` }" aria-hidden="true" />
        </ol>
        <p v-if="!hinted && days.some((d) => d.trained && !d.isToday)" class="wallhint">{{ t.openHint }}</p>
    </div></section>
</template>
