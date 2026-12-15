<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import TextField from '../../components/TextField.vue';
import { useText } from '../../i18n';
import { to } from '../../url';

defineProps({ sent: Boolean });
const { t } = useText();
const form = useForm({ email: '' });
</script>
<template>
    <Head :title="t.forgotLead" />
    <h1>{{ t.forgotLead }}</h1>
    <p v-if="sent" class="notice" role="status">{{ t.linkSent }}</p>
    <template v-else>
        <p>{{ t.forgotText }}</p>
        <form class="stack" @submit.prevent="form.post(to('/forgot-password'))">
            <TextField v-model="form.email" type="email" :label="t.email" :error="form.errors.email" autocomplete="email" required autofocus />
            <button class="save" :disabled="form.processing">{{ t.sendLink }}</button>
        </form>
    </template>
    <p class="gatelinks"><Link class="link" :href="to('/login')">{{ t.backLogin }}</Link></p>
</template>
