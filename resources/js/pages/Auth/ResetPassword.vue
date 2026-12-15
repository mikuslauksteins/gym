<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import TextField from '../../components/TextField.vue';
import { useText } from '../../i18n';
import { to } from '../../url';

const props = defineProps({ token: String, email: String });
const { t } = useText();
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
</script>
<template>
    <Head :title="t.forgotLead" />
    <h1>{{ t.forgotLead }}</h1>
    <form class="stack" @submit.prevent="form.post(to('/reset-password'))">
        <TextField v-model="form.email" type="email" :label="t.email" :error="form.errors.email" autocomplete="email" required />
        <TextField v-model="form.password" type="password" :label="t.newPassword" :hint="t.passwordHint" :error="form.errors.password" autocomplete="new-password" required autofocus />
        <TextField v-model="form.password_confirmation" type="password" :label="t.repeatPassword" autocomplete="new-password" required />
        <button class="save" :disabled="form.processing">{{ t.setPassword }}</button>
    </form>
    <p class="gatelinks"><Link class="link" :href="to('/forgot-password')">{{ t.forgot }}</Link></p>
</template>
