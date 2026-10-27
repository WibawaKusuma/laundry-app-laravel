<script setup>
defineProps({
  className: {
    type: String,
    default: 'w-10 h-10',
  },
});
</script>

<template>
  <div 
    class="rounded-xl bg-gradient-to-br from-indigo-600 via-indigo-700 to-purple-700 flex items-center justify-center shrink-0 shadow-md shadow-indigo-200/80 relative overflow-hidden border border-white/20 select-none"
    :class="className"
  >
    <!-- Background ripple / wash effect -->
    <svg viewBox="0 0 40 40" class="w-full h-full p-1" fill="none" xmlns="http://www.w3.org/2000/svg">
      <!-- Water Droplet & Bubble Swirl Motif -->
      <circle cx="20" cy="20" r="16" stroke="rgba(255,255,255,0.15)" stroke-width="1.5" stroke-dasharray="3 3" />
      <path 
        d="M20 7C14 14 11 18 11 23C11 28 15 32 20 32C25 32 29 28 29 23C29 18 26 14 20 7Z" 
        fill="rgba(255,255,255,0.18)" 
      />
      <!-- Modern "IS" Monogram -->
      <!-- Letter I -->
      <rect x="14" y="15" width="3" height="11" rx="1.5" fill="#FFFFFF" />
      <!-- Letter S -->
      <path 
        d="M25.5 16.2C24.8 15.5 23.8 15 22.5 15C20.5 15 19.5 16.2 19.5 17.5C19.5 19.8 25.5 19.2 25.5 22.2C25.5 24.2 23.8 25.5 21.8 25.5C20.2 25.5 19 24.8 18.5 23.8" 
        stroke="#FFFFFF" 
        stroke-width="2.6" 
        stroke-linecap="round" 
      />
      <!-- Sparkle on top-right -->
      <path 
        d="M28 10L28.8 12.2L31 13L28.8 13.8L28 16L27.2 13.8L25 13L27.2 12.2L28 10Z" 
        fill="#38BDF8" 
      />
    </svg>
  </div>
</template>
