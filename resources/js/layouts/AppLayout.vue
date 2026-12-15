<script setup>
import { computed, onMounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import BaseShell from '../components/BaseShell.vue';
import Icon from '../components/Icon.vue';
import LanguageSwitch from '../components/LanguageSwitch.vue';
import { useText } from '../i18n';
import { appPath, to } from '../url';

const page = usePage();
const { t } = useText();
const links = [['home', '/', 'door'], ['exercises', '/exercises', 'bell'], ['routines', '/routines', 'shelf'], ['profile', '/profile', 'tag']];
const path = computed(() => appPath(page.url));
const here = (href) => (href === '/' ? path.value === '/' : path.value.startsWith(href));

// "Today" is decided by the server, so it has to know where the user is.
onMounted(() => {
    const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    if (timezone && timezone !== page.props.user.timezone) {
        router.put(to('/profile/timezone'), { timezone }, { preserveScroll: true, preserveState: true });
    }
});
</script>
<template>
    <BaseShell>
        <header class="rail">
            <Link class="brand" :href="to('/')">{{ t.app }}</Link>
            <nav class="nav" :aria-label="t.nav.label">
                <Link v-for="[key, href, icon] in links" :key="key" :href="to(href)" :aria-current="here(href) ? 'page' : null"><Icon :name="icon" />{{ t.nav[key] }}</Link>
            </nav>
            <LanguageSwitch />
        </header>
        <main id="main"><slot /></main>
    </BaseShell>
</template>
