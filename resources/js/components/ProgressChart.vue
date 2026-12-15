<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { useText } from '../i18n';

/** One line over time. The list of all days under it is the same data as a table. */
const props = defineProps({ points: Array, title: String });
const { num, onDay } = useText();

const box = ref();
const width = ref(640);
const H = 240, M = { top: 30, right: 22, bottom: 30, left: 46 };
let watcher;
onMounted(() => { watcher = new ResizeObserver(([e]) => (width.value = Math.max(260, e.contentRect.width))); watcher.observe(box.value); });
onUnmounted(() => watcher.disconnect());

const time = (d) => Date.parse(`${d}T00:00:00Z`);
const scale = computed(() => {
    const v = props.points.map((p) => p.value), lo = Math.min(...v), hi = Math.max(...v);
    const raw = (hi - lo || Math.max(hi * 0.2, 1)) / 3, mag = 10 ** Math.floor(Math.log10(raw));
    const step = [1, 2, 2.5, 5, 10].map((n) => n * mag).find((n) => n >= raw - 1e-9);
    const from = Math.max(0, Math.floor(lo / step - 0.25) * step), to = Math.ceil(hi / step + 0.25) * step;
    const ticks = [];
    for (let n = from; n <= to + 1e-9; n += step) ticks.push(Math.round(n * 100) / 100);
    const [t0, t1] = [time(props.points[0].date), time(props.points.at(-1).date)];
    return {
        ticks,
        x: (d) => M.left + ((time(d) - t0) / (t1 - t0 || 1)) * (width.value - M.left - M.right),
        y: (n) => H - M.bottom - ((n - from) / (to - from)) * (H - M.top - M.bottom),
    };
});
const dots = computed(() => props.points.map((p) => ({ ...p, x: scale.value.x(p.date), y: scale.value.y(p.value) })));
const path = computed(() => 'M' + dots.value.map((p) => `${p.x.toFixed(1)} ${p.y.toFixed(1)}`).join('L'));

/* The latest point is labelled; pointing at another one labels that instead */
const at = ref(null);
const active = computed(() => dots.value[at.value ?? dots.value.length - 1]);
const anchor = computed(() => (active.value.x > width.value - 110 ? 'end' : active.value.x < 110 ? 'start' : 'middle'));
function hover(event) {
    const x = event.clientX - box.value.getBoundingClientRect().left;
    at.value = dots.value.reduce((best, p, i) => (Math.abs(p.x - x) < Math.abs(dots.value[best].x - x) ? i : best), 0);
}
function key(event) {
    const by = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
    if (!by) return;
    event.preventDefault();
    at.value = Math.min(dots.value.length - 1, Math.max(0, (at.value ?? dots.value.length - 1) + by));
}
</script>
<template>
    <figure class="chart">
        <figcaption>{{ title }}</figcaption>
        <div ref="box">
            <svg
                :viewBox="`0 0 ${width} ${H}`" :width="width" :height="H" role="img" tabindex="0"
                :aria-label="`${title}: ${onDay(active.date)}, ${num(active.value)}`"
                @pointermove="hover" @pointerdown="hover" @pointerleave="at = null" @keydown="key"
            >
                <g class="grid">
                    <template v-for="n in scale.ticks" :key="n">
                        <path :d="`M${M.left} ${scale.y(n)}H${width - M.right}`" /><text :x="M.left - 10" :y="scale.y(n) + 5" text-anchor="end">{{ num(n) }}</text>
                    </template>
                    <text :x="M.left" :y="H - 6">{{ onDay(points[0].date) }}</text>
                    <text :x="width - M.right" :y="H - 6" text-anchor="end">{{ onDay(points.at(-1).date) }}</text>
                </g>
                <path class="line" :d="path" />
                <circle v-for="p in dots.length <= 30 ? dots : []" :key="p.date" :cx="p.x" :cy="p.y" r="4" />
                <path v-if="at !== null" class="cross" :d="`M${active.x} ${M.top}V${H - M.bottom}`" />
                <circle class="active" :cx="active.x" :cy="active.y" r="6" />
                <text class="value" :x="active.x" :y="Math.max(18, active.y - 14)" :text-anchor="anchor">{{ num(active.value) }}<tspan v-if="at !== null" class="when" dx="8">{{ onDay(active.date) }}</tspan></text>
            </svg>
        </div>
    </figure>
</template>
