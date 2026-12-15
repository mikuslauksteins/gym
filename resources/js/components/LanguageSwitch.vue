<script setup>
import { router } from '@inertiajs/vue3';
import { useText } from '../i18n';
import { to } from '../url';

const { locale } = useText();
const choose = (code) => code !== locale.value && router.put(to('/locale'), { locale: code }, { preserveScroll: true, preserveState: true });
</script>
<template>
    <div class="lang" role="group" aria-label="Valoda / Language">
        <button type="button" aria-label="LV, latviešu" :aria-pressed="locale === 'lv'" @click="choose('lv')"><span>LV</span></button>
        <button type="button" aria-label="EN, English" :aria-pressed="locale === 'en'" @click="choose('en')"><span>EN</span></button>
    </div>
</template>
