<script setup>
import { Link } from '@inertiajs/vue3';
import { shown } from '../equipment';
import { topSet, useDescribe } from '../describe';
import { capital, parts, useText } from '../i18n';
import EquipmentArt from './EquipmentArt.vue';
import Icon from './Icon.vue';
import { to } from '../url';

defineProps({ day: Object });
defineEmits(['back', 'edit']);
const { t, day: dayName, weekdayName } = useText();
const { line } = useDescribe();
</script>
<template>
    <!-- Keyed by date, so each day's door swings open once -->
    <section :key="day.date" class="locker opening" aria-labelledby="day-title">
        <i class="side" />
        <div class="inside">
            <div class="top">
                <span class="num" aria-hidden="true">{{ parts(day.date)[2] }}</span>
                <div>
                    <h2 id="day-title" tabindex="-1">{{ day.items.length ? day.name ?? t.freeWorkout : capital(dayName(day.date)) }}</h2>
                    <p>{{ weekdayName(day.date) }}<template v-if="day.items.length">, {{ dayName(day.date) }}</template></p>
                </div>
                <button type="button" class="back" @click="$emit('back')"><Icon name="left" />{{ t.backToday }}</button>
            </div>
            <ul v-if="day.items.length" class="shelves" :class="{ odd: day.items.length % 2 }">
                <li v-for="item in day.items" :key="item.id">
                    <div class="niche"><EquipmentArt :kind="item.kind" :value="shown(item.kind, topSet(item.sets, item.kind))" mode="shelf" /></div>
                    <div class="edge">
                        <h3><Link :href="to(`/exercises/${item.id}`)">{{ item.name }}</Link></h3>
                        <p>{{ line(item.sets, item.kind) }}</p>
                    </div>
                </li>
            </ul>
            <p v-else class="empty">{{ t.nothingThatDay }}</p>
            <div class="dayfoot"><button type="button" class="plain" @click="$emit('edit')"><Icon :name="day.items.length ? 'pen' : 'plus'" />{{ day.items.length ? t.editThatDay : t.logThatDay }}</button></div>
            <div class="bigdoor" aria-hidden="true"><i /><b>{{ parts(day.date)[2] }}</b></div>
        </div>
    </section>
</template>
