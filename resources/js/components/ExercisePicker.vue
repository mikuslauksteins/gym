<script setup>
import { computed, ref } from 'vue';
import { sample } from '../equipment';
import { useText } from '../i18n';
import { matches } from '../search';
import EquipmentArt from './EquipmentArt.vue';
import Icon from './Icon.vue';

const props = defineProps({ library: Array, taken: Array, canCreate: Boolean });
defineEmits(['pick', 'create']);
const { t } = useText();
const query = ref('');
const found = computed(() => props.library.filter((e) => !props.taken.includes(e.id) && matches(query.value, e.name, t.value.kinds[e.kind])));
</script>
<template>
    <div class="picker">
        <input v-model="query" type="search" class="search" :placeholder="t.search" :aria-label="t.search">
        <button v-if="canCreate" type="button" class="plain" @click="$emit('create', query.trim())"><Icon name="plus" />{{ t.createOwn }}</button>
        <ul class="opts">
            <li v-for="e in found" :key="e.id">
                <button type="button" @click="$emit('pick', e)">
                    <span class="pic"><EquipmentArt :kind="e.kind" :value="sample(e.kind)" /></span>
                    <span>{{ e.name }}</span>
                    <small v-if="e.own">{{ t.own }}</small>
                </button>
            </li>
        </ul>
        <p v-if="!found.length" class="none">{{ t.noMatch }}</p>
    </div>
</template>
