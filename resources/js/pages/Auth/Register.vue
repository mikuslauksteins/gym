<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import TextField from '../../components/TextField.vue';
import { useText } from '../../i18n';
import { to } from '../../url';

const { t } = useText();
const form = useForm({ name: '', email: '', password: '', password_confirmation: '', timezone: Intl.DateTimeFormat().resolvedOptions().timeZone });
function submit() {
    form.transform((d) => ({ ...d, email: d.email.trim().toLowerCase() }));
    form.post(to('/register'), { onError: () => form.reset('password', 'password_confirmation') });
}
</script>
<template>
    <Head :title="t.register" />
    <h1>{{ t.registerLead }}</h1>
    <p>{{ t.registerText }}</p>
    <form class="stack" @submit.prevent="submit">
        <TextField v-model="form.name" :label="t.name" :error="form.errors.name" autocomplete="name" maxlength="80" required autofocus />
        <TextField v-model="form.email" type="email" :label="t.email" :error="form.errors.email" autocomplete="email" required />
        <TextField v-model="form.password" type="password" :label="t.password" :hint="t.passwordHint" :error="form.errors.password" autocomplete="new-password" required />
        <TextField v-model="form.password_confirmation" type="password" :label="t.repeatPassword" autocomplete="new-password" required />
        <button class="save" :disabled="form.processing">{{ t.register }}</button>
    </form>
    <p class="gatelinks"><span>{{ t.haveAccount }} <Link class="link" :href="to('/login')">{{ t.login }}</Link></span></p>
</template>
