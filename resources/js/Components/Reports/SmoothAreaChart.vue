<script setup>
import { computed } from 'vue';

const props = defineProps({
  series: { type: Array, default: () => [] },
  activeIndex: { type: Number, default: null },
  secondaryKey: { type: String, default: 'cash_in' }, // 'cash_in' | 'expenses'
  secondaryColor: { type: String, default: '#10b981' },
});

const emit = defineEmits(['update:activeIndex']);

const W = 820;
const H = 230;
const PAD = { left: 66, right: 20, top: 16, bottom: 28 };
const PLOT_W = W - PAD.left - PAD.right;
const PLOT_H = H - PAD.top - PAD.bottom;
const BASE_Y = PAD.top + PLOT_H;

const maxVal = computed(() => {
  const max = Math.max(
    ...props.series.map((d) => Math.max(Number(d.omset || 0), Number(d[props.secondaryKey] || 0))),
    0
  );
  if (max <= 0) return 1000000;
  const magnitude = Math.pow(10, Math.floor(Math.log10(max)));
  const nice = Math.ceil((max * 1.12) / (magnitude / 2)) * (magnitude / 2);
  return nice > 0 ? nice : 1000000;
});

const yTicks = computed(() => {
  const steps = 4;
  return Array.from({ length: steps + 1 }, (_, i) => {
    const ratio = i / steps;
    const val = Math.round(maxVal.value * ratio);
    const y = BASE_Y - ratio * PLOT_H;
    return { val, y, label: formatShortRp(val) };
  });
});

function formatShortRp(val) {
  if (!val || val <= 0) return 'Rp 0';
  if (val >= 1_000_000) return `Rp ${(val / 1_000_000).toFixed(1)} Jt`;
  if (val >= 1_000) return `Rp ${Math.round(val / 1_000)} rb`;
  return `Rp ${val}`;
}

function buildSmoothPath(pts) {
  if (!pts.length) return '';
  if (pts.length === 1) return `M ${pts[0].x} ${pts[0].y}`;

  let d = `M ${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)}`;
  for (let i = 0; i < pts.length - 1; i++) {
    const p0 = pts[Math.max(i - 1, 0)];
    const p1 = pts[i];
    const p2 = pts[i + 1];
    const p3 = pts[Math.min(i + 2, pts.length - 1)];

    const cp1x = p1.x + (p2.x - p0.x) / 6;
    const cp1y = Math.min(BASE_Y, Math.max(PAD.top, p1.y + (p2.y - p0.y) / 6));
    const cp2x = p2.x - (p3.x - p1.x) / 6;
    const cp2y = Math.min(BASE_Y, Math.max(PAD.top, p2.y - (p3.y - p1.y) / 6));

    d += ` C ${cp1x.toFixed(1)} ${cp1y.toFixed(1)}, ${cp2x.toFixed(1)} ${cp2y.toFixed(1)}, ${p2.x.toFixed(1)} ${p2.y.toFixed(1)}`;
  }
  return d;
}

const points = computed(() => {
  const len = props.series.length;
  if (!len) return [];
  return props.series.map((item, idx) => {
    const val = Number(item.omset || 0);
    const secVal = Number(item[props.secondaryKey] || 0);
    const x = len === 1 ? PAD.left + PLOT_W / 2 : PAD.left + (idx / (len - 1)) * PLOT_W;
    const y = BASE_Y - (val / maxVal.value) * PLOT_H;
    const secY = BASE_Y - (secVal / maxVal.value) * PLOT_H;
    const prevVal = idx > 0 ? Number(props.series[idx - 1].omset || 0) : val;

    let dotColor = '#059669';
    if (val <= 0) dotColor = '#64748b';
    else if (idx > 0 && val < prevVal) dotColor = '#e11d48';

    return { x, y, secY, val, secVal, label: item.label, dotColor };
  });
});

const linePath = computed(() => buildSmoothPath(points.value));
const secondaryLinePath = computed(() => buildSmoothPath(points.value.map((p) => ({ x: p.x, y: p.secY }))));

const areaPath = computed(() => {
  const pts = points.value;
  if (!pts.length || !linePath.value) return '';
  return `${linePath.value} L ${pts[pts.length - 1].x.toFixed(1)} ${BASE_Y} L ${pts[0].x.toFixed(1)} ${BASE_Y} Z`;
});

const colWidth = computed(() => (points.value.length > 1 ? PLOT_W / (points.value.length - 1) : PLOT_W));
</script>

<template>
  <div class="w-full overflow-x-auto">
    <svg
      :viewBox="`0 0 ${W} ${H}`"
      class="w-full min-w-[560px] h-52 sm:h-56 select-none overflow-visible"
      @mouseleave="emit('update:activeIndex', null)"
    >
      <defs>
        <linearGradient id="omsetAreaGrad" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#4f46e5" stop-opacity="0.16" />
          <stop offset="100%" stop-color="#4f46e5" stop-opacity="0.01" />
        </linearGradient>
      </defs>

      <!-- Horizontal Gridlines & Y-Axis Labels -->
      <g v-for="tick in yTicks" :key="tick.val">
        <line
          :x1="PAD.left"
          :y1="tick.y"
          :x2="W - PAD.right"
          :y2="tick.y"
          stroke="#f1f5f9"
          stroke-width="1"
        />
        <text
          :x="PAD.left - 10"
          :y="tick.y + 3.5"
          text-anchor="end"
          class="fill-slate-400 text-[10px] tabular-nums"
        >
          {{ tick.label }}
        </text>
      </g>

      <!-- Vertical Hover Guide -->
      <line
        v-if="activeIndex !== null && points[activeIndex]"
        :x1="points[activeIndex].x"
        :y1="PAD.top"
        :x2="points[activeIndex].x"
        :y2="BASE_Y"
        stroke="#cbd5e1"
        stroke-width="1"
        stroke-dasharray="3 3"
      />

      <!-- Gradient Area Fill -->
      <path v-if="areaPath" :d="areaPath" fill="url(#omsetAreaGrad)" />

      <!-- Secondary Dashed Line (Kas Masuk / Pengeluaran) -->
      <path
        v-if="secondaryLinePath"
        :d="secondaryLinePath"
        fill="none"
        :stroke="secondaryColor"
        stroke-width="2"
        stroke-dasharray="5 4"
        stroke-linecap="round"
        opacity="0.9"
      />

      <!-- Primary Smooth Curve Line -->
      <path
        v-if="linePath"
        :d="linePath"
        fill="none"
        stroke="#4f46e5"
        stroke-width="2.5"
        stroke-linecap="round"
        stroke-linejoin="round"
      />

      <!-- Data Points & X-Axis Labels -->
      <g v-for="(pt, idx) in points" :key="idx">
        <text
          v-if="points.length <= 14 || idx % Math.ceil(points.length / 8) === 0 || idx === points.length - 1"
          :x="pt.x"
          :y="H - 6"
          text-anchor="middle"
          class="text-[10px] tabular-nums transition-colors"
          :class="activeIndex === idx ? 'fill-indigo-600 font-semibold' : 'fill-slate-400'"
        >
          {{ pt.label }}
        </text>

        <!-- Secondary point indicator on hover or non-zero -->
        <circle
          v-if="activeIndex === idx || pt.secVal > 0"
          :cx="pt.x"
          :cy="pt.secY"
          :r="activeIndex === idx ? 4.5 : 3"
          :fill="secondaryColor"
          stroke="#ffffff"
          stroke-width="1.5"
          class="pointer-events-none transition-all duration-150"
        />

        <!-- Primary point indicator -->
        <circle
          :cx="pt.x"
          :cy="pt.y"
          :r="activeIndex === idx ? 6 : 4.5"
          :fill="pt.dotColor"
          stroke="#ffffff"
          stroke-width="2"
          class="transition-all duration-150 pointer-events-none"
        />

        <!-- Interactive Hit Area -->
        <rect
          :x="pt.x - colWidth / 2"
          :y="PAD.top"
          :width="colWidth"
          :height="PLOT_H + PAD.bottom"
          fill="transparent"
          class="cursor-pointer"
          @mouseenter="emit('update:activeIndex', idx)"
          @click="emit('update:activeIndex', idx)"
        />
      </g>
    </svg>
  </div>
</template>
