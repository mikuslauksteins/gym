<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import SheetDialog from '../components/SheetDialog.vue';
import TextField from '../components/TextField.vue';
import { useText } from '../i18n';
import { say } from '../toast';
import { to } from '../url';

const props = defineProps({ email: String, trainedDays: Number });
const { t } = useText();
const deleting = ref(false);

const account = useForm({ name: usePage().props.user.name, email: props.email, current_password: '' });
const newEmail = computed(() => account.email.trim().toLowerCase() !== props.email);
const password = useForm({ current_password: '', password: '', password_confirmation: '' });
const goodbye = useForm({ password: '' });

function saveAccount() {
    account.transform((d) => ({ ...d, email: d.email.trim().toLowerCase() }));
    account.put(to('/profile'), { preserveScroll: true, onSuccess: () => { account.current_password = ''; say(t.value.saved); } });
}
const savePassword = () => password.put(to('/profile/password'), { preserveScroll: true, onSuccess: () => { password.reset(); say(t.value.passwordChanged); } });
</script>
<template>
    <Head :title="t.nav.profile" />
    <div class="sheet narrow">
        <h1>{{ t.nav.profile }}</h1>
        <p class="lead">{{ t.trainedTotal(trainedDays) }} {{ t.privacy }}</p>
        <form class="stack" @submit.prevent="saveAccount">
            <h2>{{ t.account }}</h2>
            <TextField v-model="account.name" :label="t.name" :error="account.errors.name" autocomplete="name" maxlength="80" required />
            <TextField v-model="account.email" type="email" :label="t.email" :error="account.errors.email" autocomplete="email" required />
            <TextField v-if="newEmail" v-model="account.current_password" type="password" :label="t.currentPassword" :hint="t.needPassword" :error="account.errors.current_password" autocomplete="current-password" required />
            <button class="dark" :disabled="account.processing">{{ t.saveChanges }}</button>
        </form>
        <form class="stack" @submit.prevent="savePassword">
            <h2>{{ t.changePassword }}</h2>
            <TextField v-model="password.current_password" type="password" :label="t.currentPassword" :error="password.errors.current_password" autocomplete="current-password" required />
            <TextField v-model="password.password" type="password" :label="t.newPassword" :hint="t.passwordHint" :error="password.errors.password" autocomplete="new-password" required />
            <TextField v-model="password.password_confirmation" type="password" :label="t.repeatPassword" :hint="t.passwordNote" autocomplete="new-password" required />
            <button class="dark" :disabled="password.processing">{{ t.changePassword }}</button>
        </form>
        <div class="buttons end">
            <Link class="plain" :href="to('/logout')" method="post" as="button">{{ t.logout }}</Link>
            <button type="button" class="link" @click="deleting = true">{{ t.deleteAccount }}</button>
        </div>
    </div>
    <SheetDialog v-if="deleting" :title="t.deleteAccount" @close="deleting = false">
        <form class="stack" @submit.prevent="goodbye.delete(to('/profile'))">
            <p>{{ t.deleteAccountText }}</p>
            <TextField v-model="goodbye.password" type="password" :label="t.password" :error="goodbye.errors.password" autocomplete="current-password" required />
            <button class="dark" :disabled="goodbye.processing">{{ t.deleteAccountDo }}</button>
        </form>
    </SheetDialog>
</template>
