<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

const props = defineProps<{
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 32 32"
        fill="none"
        aria-hidden="true"
        :class="props.class"
        v-bind="$attrs"
    >
        <rect
            x="2.5"
            y="2.5"
            width="27"
            height="27"
            rx="6"
            stroke="currentColor"
            stroke-width="2"
        />
        <circle
            cx="14.5"
            cy="14.5"
            r="6"
            stroke="currentColor"
            stroke-width="2"
        />
        <path
            d="M19 19L24.5 24.5"
            stroke="currentColor"
            stroke-width="2.2"
            stroke-linecap="round"
        />
        <path
            d="M14.5 11.5V17.5M11.5 14.5H17.5"
            stroke="currentColor"
            stroke-width="1.6"
            stroke-linecap="round"
        />
    </svg>
</template>
