<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import TextField from '../../components/TextField.vue';
import { useText } from '../../i18n';
import { to } from '../../url';

const { t } = useText();
const page = usePage();
const form = useForm({ email: '', password: '' });
const submit = () => form.post(to('/login'), { onError: () => form.reset('password') });
</script>
<template>
    <Head :title="t.login" />
    <h1>{{ t.loginLead }}</h1>
    <p v-if="page.props.reset" class="notice">{{ t.resetDone }}</p>
    <form class="stack" @submit.prevent="submit">
        <TextField v-model="form.email" type="email" :label="t.email" :error="form.errors.email" autocomplete="email" required autofocus />
        <TextField v-model="form.password" type="password" :label="t.password" :error="form.errors.password" autocomplete="current-password" required />
        <button class="save" :disabled="form.processing">{{ t.login }}</button>
    </form>
    <p class="gatelinks"><span>{{ t.noAccount }} <Link class="link" :href="to('/register')">{{ t.register }}</Link></span><Link class="link" :href="to('/forgot-password')">{{ t.forgot }}</Link></p>
</template>
