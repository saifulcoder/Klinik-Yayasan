<script>
let logoCounter = 0
</script>

<script setup>
defineProps({
    title: {
        type: String,
        default: '',
    },
})

const uid = ++logoCounter
const bgId = `ky-bg-${uid}`
const sheenId = `ky-sheen-${uid}`
const clipId = `ky-seal-clip-${uid}`
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 160 160"
        :role="title ? 'img' : undefined"
        :aria-hidden="title ? undefined : 'true'"
        :aria-label="title || undefined"
    >
        <title v-if="title">{{ title }}</title>
        <defs>
            <linearGradient :id="bgId" x1="16" y1="10" x2="144" y2="150" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#155748" />
                <stop offset="52%" stop-color="#0F241F" />
                <stop offset="100%" stop-color="#0B1B17" />
            </linearGradient>
            <linearGradient :id="sheenId" x1="0" y1="0" x2="160" y2="120" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#F6F4EE" stop-opacity="0.14" />
                <stop offset="50%" stop-color="#F6F4EE" stop-opacity="0.02" />
                <stop offset="100%" stop-color="#0F241F" stop-opacity="0" />
            </linearGradient>
            <clipPath :id="clipId">
                <rect x="6" y="6" width="148" height="148" rx="34" />
            </clipPath>
        </defs>

        <!-- Apothecary seal base -->
        <rect x="6" y="6" width="148" height="148" rx="34" :fill="`url(#${bgId})`" />

        <!-- Subtle diagonal botanical sheen -->
        <g :clip-path="`url(#${clipId})`">
            <path d="M-10 86 L92 -16 L170 62 L68 164 Z" :fill="`url(#${sheenId})`" />
            <circle cx="132" cy="28" r="54" fill="#135D4D" fill-opacity="0.28" />
        </g>

        <!-- Delicate inner hairline frame -->
        <rect x="16" y="16" width="128" height="128" rx="25" fill="none" stroke="#4F8A79" stroke-opacity="0.45" stroke-width="1.5" />

        <!-- Outer seal border for dark-mode contrast -->
        <rect x="6.75" y="6.75" width="146.5" height="146.5" rx="33.25" fill="none" stroke="#2D6A5A" stroke-opacity="0.55" stroke-width="1.5" />

        <!-- Medical cross in Warm Alabaster -->
        <g fill="#F6F4EE">
            <rect x="63" y="34" width="34" height="92" rx="10" />
            <rect x="34" y="63" width="92" height="34" rx="10" />
        </g>

        <!-- Botanical leaf cut / emblem inside cross -->
        <g transform="translate(80 80)">
            <path d="M-17 15 C-17 -3 -4 -17 17 -17 C17 4 3 17 -15 17 C-16.1 17 -17 16.1 -17 15 Z" fill="#135D4D" />
            <path d="M-14 14 Q-1 0 11 -11" fill="none" stroke="#F6F4EE" stroke-width="2.4" stroke-linecap="round" />
            <path d="M-4 4 L4 4" fill="none" stroke="#F6F4EE" stroke-width="1.8" stroke-linecap="round" stroke-opacity="0.85" />
            <path d="M-4 4 L-4 -4" fill="none" stroke="#F6F4EE" stroke-width="1.8" stroke-linecap="round" stroke-opacity="0.85" />
        </g>

        <!-- Warm Terracotta pulse node -->
        <circle cx="116" cy="44" r="13.5" fill="#0F241F" />
        <circle cx="116" cy="44" r="9.5" fill="#C26D3A" />
        <circle cx="113.2" cy="41.2" r="2.2" fill="#F6F4EE" fill-opacity="0.6" />
    </svg>
</template>
