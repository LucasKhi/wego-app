<script setup>
import WeGoTabBar from '@/Components/DesignSystem/WeGoTabBar.vue';
import { getNavigationItems } from '@/constants/routes';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const navItems = computed(() => getNavigationItems(page.props.auth?.user ?? null));
</script>

<template>
    <WeGoTabBar :fixed="true" :items="navItems" />
</template>
