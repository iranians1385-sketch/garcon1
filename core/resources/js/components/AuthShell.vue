<template>
    <div
        class="auth-page"
        :class="{ 'auth-page--minimal': variant === 'minimal' }"
        :dir="direction"
    >
        <div class="auth-layout">
            <div class="auth-card">
                <div
                    class="auth-card__surface"
                    :class="{ 'auth-card__surface--minimal': variant === 'minimal' }"
                >
                    <template v-if="variant === 'minimal'">
                        <div class="auth-topbar">
                            <div
                                class="auth-topbar__head"
                                :class="{ 'auth-topbar__head--solo': !showBack || (!backHref && !hasBackListener) }"
                            >
                                <button
                                    v-if="showBack && hasBackListener && !backHref"
                                    type="button"
                                    class="auth-topbar__back"
                                    @click="emit('back')"
                                >
                                    <i class="fa fa-arrow-left" aria-hidden="true"></i>
                                    <span>{{ labels.back }}</span>
                                </button>
                                <a
                                    v-else-if="showBack && backHref"
                                    :href="backHref"
                                    class="auth-topbar__back"
                                >
                                    <i class="fa fa-arrow-left" aria-hidden="true"></i>
                                    <span>{{ labels.back }}</span>
                                </a>

                                <h1 v-if="$slots.title" class="auth-topbar__title">
                                    <slot name="title" />
                                </h1>
                            </div>
                        </div>
                    </template>

                    <template v-else>
                        <a :href="routes.home" class="auth-logo">
                            <img :src="logoUrl" :alt="logoAlt" />
                        </a>
                    </template>

                    <div
                        v-if="showProgress && totalSteps > 1"
                        class="auth-progress"
                        :class="{ 'auth-progress--minimal': variant === 'minimal' }"
                        role="progressbar"
                        :aria-valuenow="currentStep"
                        :aria-valuemin="1"
                        :aria-valuemax="totalSteps"
                        :aria-label="stepLabel"
                    >
                        <div class="auth-progress__track">
                            <div class="auth-progress__bar" :style="{ width: progressPercent + '%' }"></div>
                        </div>
                        <span v-if="variant !== 'minimal'" class="auth-progress__label">{{ stepLabel }}</span>
                    </div>

                    <div v-if="variant !== 'minimal' && $slots.header" class="auth-card__head">
                        <slot name="header" />
                    </div>

                    <div class="auth-card__body">
                        <slot />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, useAttrs } from 'vue';

const props = defineProps({
    routes: { type: Object, required: true },
    labels: { type: Object, required: true },
    logoUrl: { type: String, required: true },
    logoAlt: { type: String, default: 'Garcon' },
    direction: { type: String, default: 'ltr' },
    currentStep: { type: Number, default: 1 },
    totalSteps: { type: Number, default: 1 },
    showProgress: { type: Boolean, default: true },
    variant: { type: String, default: 'default' },
    backHref: { type: String, default: '' },
    showBack: { type: Boolean, default: true },
});

const emit = defineEmits(['back']);
const attrs = useAttrs();

const hasBackListener = computed(() => Boolean(attrs.onBack));

const progressPercent = computed(() =>
    Math.min(100, Math.max(0, (props.currentStep / props.totalSteps) * 100))
);

const stepLabel = computed(() =>
    props.labels.stepOf
        ? props.labels.stepOf
              .replace(':current', props.currentStep)
              .replace(':total', props.totalSteps)
        : ''
);
</script>
