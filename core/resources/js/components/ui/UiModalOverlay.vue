<template>
  <Teleport to="body">
    <Transition name="panel-modal-fade">
      <div
        v-if="modelValue"
        class="panel-modal-overlay"
        :class="layoutClass"
        :data-theme="theme"
        dir="rtl"
        @click.self="onBackdropClick"
      >
        <slot />
      </div>
    </Transition>
  </Teleport>
</template>

<script>
import { computed, toRef } from 'vue';
import { useAppTheme } from '../../composables/useAppTheme';
import { useScrollLock } from '../../composables/useScrollLock';

const LAYOUT_CLASS = {
  scroll: 'panel-modal-overlay--scroll',
  center: 'panel-modal-overlay--center',
  sheet: 'panel-modal-overlay--sheet',
  'drawer-end': 'panel-modal-overlay--drawer-end',
  'drawer-start': 'panel-modal-overlay--drawer-start',
};

export default {
  name: 'UiModalOverlay',
  props: {
    modelValue: {
      type: Boolean,
      default: false,
    },
    layout: {
      type: String,
      default: 'center',
      validator: (value) => Object.keys(LAYOUT_CLASS).includes(value),
    },
    dismissible: {
      type: Boolean,
      default: true,
    },
  },
  emits: ['update:modelValue', 'backdrop'],
  setup(props, { emit }) {
    const openRef = toRef(props, 'modelValue');
    useScrollLock(openRef);
    const { theme } = useAppTheme(openRef);

    const layoutClass = computed(() => LAYOUT_CLASS[props.layout] || LAYOUT_CLASS.center);

    const onBackdropClick = () => {
      emit('backdrop');
      if (props.dismissible) {
        emit('update:modelValue', false);
      }
    };

    return { theme, layoutClass, onBackdropClick };
  },
};
</script>
