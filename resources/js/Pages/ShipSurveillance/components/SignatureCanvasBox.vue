<script setup>
import { ref, onMounted, watch } from 'vue';
import { Eraser } from 'lucide-vue-next';

const props = defineProps({
  modelValue: {
    type: String,
    default: '',
  },
  label: {
    type: String,
    default: 'Tanda Tangan',
  },
  subtitle: {
    type: String,
    default: '',
  },
});

const emit = defineEmits(['update:modelValue']);

const canvasRef = ref(null);
const isDrawing = ref(false);
let ctx = null;
let lastPos = { x: 0, y: 0 };

const setupCanvas = () => {
  const canvas = canvasRef.value;
  if (!canvas) return;
  const ratio = Math.max(window.devicePixelRatio || 1, 1);
  const width = canvas.offsetWidth || 300;
  const height = canvas.offsetHeight || 110;
  canvas.width = width * ratio;
  canvas.height = height * ratio;
  ctx = canvas.getContext('2d');
  ctx.scale(ratio, ratio);
  ctx.fillStyle = '#ffffff';
  ctx.fillRect(0, 0, width, height);
  ctx.strokeStyle = '#0f172a';
  ctx.lineWidth = 2;
  ctx.lineCap = 'round';
  ctx.lineJoin = 'round';

  if (props.modelValue && props.modelValue.startsWith('data:image')) {
    const img = new Image();
    img.onload = () => {
      if (ctx) {
        ctx.drawImage(img, 0, 0, width, height);
      }
    };
    img.src = props.modelValue;
  }
};

onMounted(() => {
  setTimeout(setupCanvas, 60);
});

watch(
  () => props.modelValue,
  (val) => {
    if (!val && ctx && canvasRef.value) {
      const width = canvasRef.value.offsetWidth || 300;
      const height = canvasRef.value.offsetHeight || 110;
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, width, height);
    }
  }
);

const getPoint = (e) => {
  const canvas = canvasRef.value;
  const rect = canvas.getBoundingClientRect();
  const clientX = e.touches ? e.touches[0].clientX : e.clientX;
  const clientY = e.touches ? e.touches[0].clientY : e.clientY;
  return {
    x: clientX - rect.left,
    y: clientY - rect.top,
  };
};

const startDraw = (e) => {
  if (!ctx) setupCanvas();
  isDrawing.value = true;
  lastPos = getPoint(e);
};

const draw = (e) => {
  if (!isDrawing.value || !ctx) return;
  const current = getPoint(e);
  ctx.beginPath();
  ctx.moveTo(lastPos.x, lastPos.y);
  ctx.lineTo(current.x, current.y);
  ctx.stroke();
  lastPos = current;
};

const endDraw = () => {
  if (!isDrawing.value || !canvasRef.value) return;
  isDrawing.value = false;
  emit('update:modelValue', canvasRef.value.toDataURL('image/png'));
};

const clearPad = () => {
  if (!canvasRef.value || !ctx) return;
  const width = canvasRef.value.offsetWidth || 300;
  const height = canvasRef.value.offsetHeight || 110;
  ctx.fillStyle = '#ffffff';
  ctx.fillRect(0, 0, width, height);
  emit('update:modelValue', '');
};
</script>

<template>
  <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 p-3">
    <div class="flex items-center justify-between gap-2 mb-2">
      <div>
        <div class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ label }}</div>
        <div v-if="subtitle" class="text-[10.5px] text-slate-500">{{ subtitle }}</div>
      </div>
      <button
        type="button"
        @click="clearPad"
        class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[11px] font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-rose-50 hover:text-rose-600 cursor-pointer"
        :title="`Bersihkan ${label}`"
      >
        <Eraser class="w-3 h-3" />
        <span>Bersihkan</span>
      </button>
    </div>

    <canvas
      ref="canvasRef"
      class="w-full h-28 rounded-lg border border-dashed border-slate-300 dark:border-slate-600 bg-white touch-none cursor-crosshair block"
      @mousedown.prevent="startDraw"
      @mousemove.prevent="draw"
      @mouseup.prevent="endDraw"
      @mouseleave.prevent="endDraw"
      @touchstart.prevent="startDraw"
      @touchmove.prevent="draw"
      @touchend.prevent="endDraw"
    />
  </div>
</template>
