<script setup>
import { watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Toaster } from 'vue-sonner';
import 'vue-sonner/style.css';
import { useToast } from '@/composables/useToast';

const page = usePage();
const toast = useToast();

const emitFlash = (flash) => {
  if (!flash) return;
  if (flash.success) toast.success(flash.success);
  if (flash.error) toast.error(flash.error);
  if (flash.warning) toast.warning(flash.warning);
  if (flash.info) toast.info(flash.info);
};

watch(
  () => [page.props.flash?.success, page.props.flash?.error, page.props.flash?.warning, page.props.flash?.info],
  ([s, e, w, i]) => {
    if (s) toast.success(s);
    if (e) toast.error(e);
    if (w) toast.warning(w);
    if (i) toast.info(i);
  },
  { immediate: true }
);
</script>

<template>
  <Toaster
    position="top-right"
    :rich-colors="true"
    :close-button="true"
    :expand="false"
    :visible-toasts="4"
    :toast-options="{
      classes: {
        toast: 'font-sans rounded-2xl border border-slate-200/90 shadow-lg bg-white text-slate-800',
        title: 'text-xs font-semibold text-slate-900',
        description: 'text-xs text-slate-500 leading-snug',
        actionButton: 'bg-indigo-600 text-white text-xs font-semibold rounded-lg px-3 py-1.5',
        cancelButton: 'bg-slate-100 text-slate-700 text-xs font-medium rounded-lg px-2.5 py-1.5',
      },
    }"
  />
</template>
