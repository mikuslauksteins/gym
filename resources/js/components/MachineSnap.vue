<script setup>
import { ref } from 'vue';
import { sample } from '../equipment';
import { useText } from '../i18n';
import { identify } from '../snap';
import EquipmentArt from './EquipmentArt.vue';
import Icon from './Icon.vue';

/** Photograph a machine: picks its exercise, or offers to create one with the name and equipment filled in. */
const props = defineProps({ taken: { type: Array, default: () => [] } });
const emit = defineEmits(['pick', 'create']);
const { t } = useText();
const input = ref(null);
const state = ref('idle'); // idle, working, or the answer's status
const answer = ref(null);

async function chosen(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;
    state.value = 'working';
    answer.value = await identify(file);
    state.value = answer.value.status;
}
const again = () => { state.value = 'idle'; input.value.click(); };
</script>
<template>
    <div class="snap" aria-live="polite">
        <input ref="input" type="file" accept="image/*" capture="environment" hidden @change="chosen">
        <button v-if="state === 'idle'" type="button" class="plain" @click="input.click()"><Icon name="camera" />{{ t.snap }}</button>
        <p v-else-if="state === 'working'" class="snapnote working">{{ t.snapWorking }}</p>
        <div v-else-if="state === 'match'" class="snapcard">
            <p class="snapnote">{{ t.snapLooksLike }} <i>{{ answer.seen }}</i></p>
            <div class="snaprow">
                <span class="pic"><EquipmentArt :kind="answer.exercise.kind" :value="sample(answer.exercise.kind)" /></span>
                <span><b>{{ answer.exercise.name }}</b><small v-if="answer.exercise.line">{{ answer.exercise.line }} · {{ answer.exercise.machine }}</small></span>
            </div>
            <p v-if="props.taken.includes(answer.exercise.id)" class="snapnote">{{ t.snapTaken }}</p>
            <div class="snapbtns">
                <button v-if="!props.taken.includes(answer.exercise.id)" type="button" class="save" @click="emit('pick', answer.exercise)">{{ t.snapUse }}</button>
                <button type="button" class="plain" @click="emit('create', answer.seen, answer.exercise.kind)">{{ t.snapOther }}</button>
                <button type="button" class="plain" @click="again"><Icon name="camera" />{{ t.snapAgain }}</button>
            </div>
        </div>
        <div v-else-if="state === 'new'" class="snapcard">
            <p class="snapnote">{{ t.snapLooksLike }} <i>{{ answer.seen }}</i>. {{ t.snapNotListed }}</p>
            <div class="snaprow">
                <span class="pic"><EquipmentArt :kind="answer.kind" :value="sample(answer.kind)" /></span>
                <span><b>{{ answer.name }}</b><small>{{ t.kinds[answer.kind] }}</small></span>
            </div>
            <div class="snapbtns">
                <button type="button" class="save" @click="emit('create', answer.name, answer.kind)">{{ t.snapCreate }}</button>
                <button type="button" class="plain" @click="again"><Icon name="camera" />{{ t.snapAgain }}</button>
            </div>
        </div>
        <div v-else class="snapcard">
            <p class="snapnote">{{ { none: t.snapNone, busy: t.snapBusy }[state] ?? t.snapError }}</p>
            <div class="snapbtns">
                <button v-if="state !== 'busy'" type="button" class="plain" @click="again"><Icon name="camera" />{{ t.snapAgain }}</button>
                <button type="button" class="plain" @click="state = 'idle'">{{ t.snapToList }}</button>
            </div>
        </div>
        <p v-if="state === 'idle' || state === 'working'" class="hint">{{ t.snapPrivacy }}</p>
    </div>
</template>
