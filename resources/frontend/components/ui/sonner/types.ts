/**
 * define import
 */
import type { Component, Snippet } from 'svelte';

/**
 * define types
 *
 * sonner's public types, with React nodes translated: text content is a string or a Snippet, a custom
 * toast is a Svelte component, inline styles are style strings.
 */
export type ToastTypes = 'normal' | 'action' | 'success' | 'info' | 'warning' | 'error' | 'loading' | 'default';

export type Position = 'top-left' | 'top-right' | 'bottom-left' | 'bottom-right' | 'top-center' | 'bottom-center';

export type SwipeDirection = 'top' | 'right' | 'bottom' | 'left';

export type ToastContent = string | Snippet;

export type PromiseT<Data = unknown> = Promise<Data> | (() => Promise<Data>);

export interface PromiseIExtendedResult extends ExternalToast {
    message: ToastContent;
}

export type PromiseTExtendedResult<Data = unknown> =
    | PromiseIExtendedResult
    | ((data: Data) => PromiseIExtendedResult | Promise<PromiseIExtendedResult>);

export type PromiseTResult<Data = unknown> = string | ((data: Data) => string | Promise<string>);

export type PromiseExternalToast = Omit<ExternalToast, 'description'>;

export type PromiseData<ToastData = unknown> = PromiseExternalToast & {
    loading?: ToastContent;
    success?: PromiseTResult<ToastData> | PromiseTExtendedResult<ToastData>;
    error?: PromiseTResult | PromiseTExtendedResult;
    description?: PromiseTResult;
    finally?: () => void | Promise<void>;
};

export interface ToastClassnames {
    toast?: string;
    title?: string;
    description?: string;
    loader?: string;
    closeButton?: string;
    cancelButton?: string;
    actionButton?: string;
    success?: string;
    error?: string;
    info?: string;
    warning?: string;
    loading?: string;
    default?: string;
    content?: string;
    icon?: string;
}

export interface ToastIcons {
    success?: Snippet | null;
    info?: Snippet | null;
    warning?: Snippet | null;
    error?: Snippet | null;
    loading?: Snippet | null;
    close?: Snippet | null;
}

export interface Action {
    label: ToastContent;
    onClick: (event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) => void;
    actionButtonStyle?: string;
}

export interface ToastT {
    id: number | string;
    toasterId?: string;
    title?: ToastContent;
    type?: ToastTypes;
    icon?: Snippet | null;
    jsx?: Component<{ id: number | string }>;
    richColors?: boolean;
    invert?: boolean;
    closeButton?: boolean;
    dismissible?: boolean;
    description?: ToastContent;
    duration?: number;
    delete?: boolean;
    action?: Action | Snippet;
    cancel?: Action | Snippet;
    onDismiss?: (toast: ToastT) => void;
    onAutoClose?: (toast: ToastT) => void;
    promise?: PromiseT;
    cancelButtonStyle?: string;
    actionButtonStyle?: string;
    style?: string;
    unstyled?: boolean;
    className?: string;
    classNames?: ToastClassnames;
    descriptionClassName?: string;
    position?: Position;
    testId?: string;
}

export interface ToastToDismiss {
    id: number | string;
    dismiss: boolean;
}

export type ExternalToast = Omit<ToastT, 'id' | 'type' | 'title' | 'jsx' | 'delete' | 'promise'> & {
    id?: number | string;
    toasterId?: string;
};

export interface ToastOptions {
    className?: string;
    closeButton?: boolean;
    descriptionClassName?: string;
    style?: string;
    cancelButtonStyle?: string;
    actionButtonStyle?: string;
    duration?: number;
    unstyled?: boolean;
    classNames?: ToastClassnames;
    closeButtonAriaLabel?: string;
    toasterId?: string;
}

export type Offset =
    | {
          top?: string | number;
          right?: string | number;
          bottom?: string | number;
          left?: string | number;
      }
    | string
    | number;

export interface ToasterProps {
    id?: string;
    invert?: boolean;
    theme?: 'light' | 'dark' | 'system';
    position?: Position;
    hotkey?: string[];
    richColors?: boolean;
    expand?: boolean;
    duration?: number;
    gap?: number;
    visibleToasts?: number;
    closeButton?: boolean;
    toastOptions?: ToastOptions;
    class?: string;
    style?: string;
    offset?: Offset;
    mobileOffset?: Offset;
    dir?: 'rtl' | 'ltr' | 'auto';
    swipeDirections?: SwipeDirection[];
    icons?: ToastIcons;
    customAriaLabel?: string;
    containerAriaLabel?: string;
    ref?: HTMLElement | null;
}

export interface HeightT {
    height: number;
    toastId: number | string;
    position?: Position;
}
