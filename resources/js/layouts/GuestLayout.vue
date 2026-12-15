<script setup>
import BaseShell from '../components/BaseShell.vue';
import LanguageSwitch from '../components/LanguageSwitch.vue';
import { useText } from '../i18n';

const { t } = useText();
</script>
<template>
    <BaseShell>
        <div class="gate">
            <header class="gatehead"><span class="brand">{{ t.app }}</span><LanguageSwitch /></header>
            <div class="doors" aria-hidden="true"><i v-for="n in 40" :key="n" /></div>
            <main id="main" class="locker gatelocker">
                <i class="side" />
                <div class="inside"><slot /></div>
            </main>
        </div>
    </BaseShell>
</template>
