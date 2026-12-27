<script setup>
import { computed } from 'vue'
import { Line } from 'vue-chartjs'
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Filler,
    Tooltip,
} from 'chart.js'

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Filler, Tooltip)

const props = defineProps({
    points: {
        type: Array,
        default: () => [],
    },
    unit: {
        type: String,
        default: 'kunjungan',
    },
    color: {
        type: String,
        default: '#135D4D',
    },
})

const hexToRgba = (hex, alpha) => {
    const clean = hex.replace('#', '')
    const num = parseInt(clean.length === 3 ? clean.split('').map((c) => c + c).join('') : clean, 16)
    const r = (num >> 16) & 255
    const g = (num >> 8) & 255
    const b = num & 255
    return `rgba(${r}, ${g}, ${b}, ${alpha})`
}

const chartData = computed(() => ({
    labels: props.points.map((p) => p.label),
    datasets: [
        {
            label: props.unit,
            data: props.points.map((p) => p.count),
            borderColor: props.color,
            backgroundColor: (context) => {
                const chart = context.chart
                const { ctx, chartArea } = chart
                if (!chartArea) {
                    return hexToRgba(props.color, 0.14)
                }
                const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom)
                gradient.addColorStop(0, hexToRgba(props.color, 0.22))
                gradient.addColorStop(1, hexToRgba(props.color, 0.01))
                return gradient
            },
            fill: true,
            tension: 0.32,
            borderWidth: 2.25,
            pointRadius: 3,
            pointBackgroundColor: '#FFFEFA',
            pointBorderColor: props.color,
            pointBorderWidth: 2,
            pointHoverRadius: 5.5,
            pointHoverBackgroundColor: '#C26D3A',
            pointHoverBorderColor: '#FFFEFA',
            pointHoverBorderWidth: 2,
        },
    ],
}))

const maxVal = computed(() => {
    const vals = props.points.map((p) => p.count)
    return Math.max(4, ...vals)
})

const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    interaction: {
        mode: 'index',
        intersect: false,
    },
    plugins: {
        legend: { display: false },
        tooltip: {
            backgroundColor: '#0F241F',
            titleColor: '#A6B8B1',
            bodyColor: '#F6F4EE',
            borderColor: '#1E3F36',
            borderWidth: 1,
            padding: 10,
            cornerRadius: 8,
            displayColors: false,
            titleFont: { family: 'JetBrains Mono, monospace', size: 11 },
            bodyFont: { family: 'DM Sans, sans-serif', size: 13, weight: '600' },
            callbacks: {
                label: (ctx) => `${ctx.parsed.y} ${props.unit}`,
            },
        },
    },
    scales: {
        x: {
            grid: { display: false },
            border: { color: '#E5E0D5' },
            ticks: {
                color: '#7C847F',
                font: { family: 'JetBrains Mono, monospace', size: 10 },
                maxRotation: 0,
                autoSkipPadding: 14,
            },
        },
        y: {
            beginAtZero: true,
            suggestedMax: maxVal.value + 1,
            border: { display: false },
            grid: {
                color: '#ECE7DC',
                drawTicks: false,
            },
            ticks: {
                precision: 0,
                color: '#7C847F',
                padding: 8,
                font: { family: 'JetBrains Mono, monospace', size: 10 },
            },
        },
    },
}))
</script>

<template>
    <div class="h-[230px] w-full relative">
        <Line :data="chartData" :options="chartOptions" />
    </div>
</template>
