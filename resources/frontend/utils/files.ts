/**
 * Open the browser's file picker without an `<input type="file">` in the markup (an upload button, a drop area) and
 * resolve to the picked files; an empty list when the picker is closed without a choice or outside the browser.
 */
export function pickFiles(options: { accept?: string; multiple?: boolean } = {}): Promise<File[]> {
    if (typeof document === 'undefined') return Promise.resolve([]);
    return new Promise((resolve) => {
        const input = document.createElement('input');
        input.type = 'file';
        input.multiple = options.multiple ?? false;
        if (options.accept) input.accept = options.accept;
        input.addEventListener('change', () => resolve(Array.from(input.files ?? [])), { once: true });
        input.addEventListener('cancel', () => resolve([]), { once: true });
        input.click();
    });
}
