<script setup>
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { sample } from '../equipment';
import { useText } from '../i18n';
import { matches } from '../search';
import EquipmentArt from './EquipmentArt.vue';
import Icon from './Icon.vue';
import MachineSnap from './MachineSnap.vue';

const props = defineProps({ library: Array, taken: Array, canCreate: Boolean });
const emit = defineEmits(['pick', 'create']);
const { t } = useText();
const page = usePage();
const query = ref('');
// Plain exercises first, then the makers' machines line by line.
const found = computed(() => props.library
    .filter((e) => !props.taken.includes(e.id) && matches(query.value, e.name, t.value.kinds[e.kind], e.line, e.machine))
    .sort((a, b) => (a.line ?? '').localeCompare(b.line ?? '')));
</script>
<template>
    <div class="picker">
        <MachineSnap v-if="page.props.canSnap && canCreate" :taken="taken" @pick="(e) => emit('pick', e)" @create="(name, kind) => emit('create', name, kind)" />
        <input v-model="query" type="search" class="search" :placeholder="t.search" :aria-label="t.search">
        <button v-if="canCreate" type="button" class="plain" @click="emit('create', query.trim())"><Icon name="plus" />{{ t.createOwn }}</button>
        <ul class="opts">
            <li v-for="e in found" :key="e.id">
                <button type="button" @click="emit('pick', e)">
                    <span class="pic"><EquipmentArt :kind="e.kind" :value="sample(e.kind)" /></span>
                    <span>{{ e.name }}<small v-if="e.line" class="line">{{ e.line }} · {{ e.machine }}</small></span>
                    <small v-if="e.own">{{ t.own }}</small>
                </button>
            </li>
        </ul>
        <p v-if="!found.length" class="none">{{ t.noMatch }}</p>
    </div>
</template>
