/**
 * define types
 *
 * The docs' message entrance presets (motion/react variants), as Web Animations keyframes. motion's springs
 * become a duration plus an easing with the same feel.
 */
export interface MessageAnimationPreset {
    id: MessageAnimationId;
    name: string;
    keyframes: Keyframe[];
    options: KeyframeAnimationOptions;
    transformOrigin?: string;
}

export type MessageAnimationId =
    | 'fade'
    | 'slide-up'
    | 'slide-side'
    | 'pop'
    | 'spring-bounce'
    | 'blur-fade'
    | 'scale-fade';

/**
 * define export
 */
const EASE_OUT_EXPO = 'cubic-bezier(0.16, 1, 0.3, 1)';

const presets: MessageAnimationPreset[] = [
    {
        id: 'fade',
        name: 'Fade',
        keyframes: [{ opacity: 0 }, { opacity: 1 }],
        options: { duration: 220, easing: 'ease-out' },
    },
    {
        id: 'slide-up',
        name: 'Slide Up',
        keyframes: [
            { opacity: 0, transform: 'translateY(10px)' },
            { opacity: 1, transform: 'translateY(0)' },
        ],
        options: { duration: 260, easing: EASE_OUT_EXPO },
    },
    {
        id: 'slide-side',
        name: 'Slide Side',
        keyframes: [
            { opacity: 0, transform: 'translateX(18px)' },
            { opacity: 1, transform: 'translateX(0)' },
        ],
        options: { duration: 280, easing: EASE_OUT_EXPO },
    },
    {
        id: 'pop',
        name: 'Pop',
        keyframes: [
            { opacity: 0, transform: 'translateY(6px) scale(0.94)' },
            { opacity: 1, transform: 'translateY(0) scale(1)' },
        ],
        options: { duration: 300, easing: 'cubic-bezier(0.25, 1.1, 0.5, 1)' },
        transformOrigin: '100% 100%',
    },
    {
        id: 'spring-bounce',
        name: 'Spring Bounce',
        keyframes: [
            { opacity: 0, transform: 'translateY(12px) scale(0.96)' },
            { opacity: 1, transform: 'translateY(0) scale(1)' },
        ],
        options: { duration: 350, easing: 'cubic-bezier(0.34, 1.3, 0.64, 1)' },
    },
    {
        id: 'blur-fade',
        name: 'Blur Fade',
        keyframes: [
            { opacity: 0, filter: 'blur(4px)', transform: 'translateY(6px)' },
            { opacity: 1, filter: 'blur(0px)', transform: 'translateY(0)' },
        ],
        options: { duration: 280, easing: 'ease-out' },
    },
    {
        id: 'scale-fade',
        name: 'Scale Fade',
        keyframes: [
            { opacity: 0, transform: 'scale(0.98)' },
            { opacity: 1, transform: 'scale(1)' },
        ],
        options: { duration: 240, easing: 'ease-out' },
    },
];

export const MESSAGE_ANIMATIONS = Object.fromEntries(presets.map((preset) => [preset.id, preset])) as Record<
    MessageAnimationId,
    MessageAnimationPreset
>;
