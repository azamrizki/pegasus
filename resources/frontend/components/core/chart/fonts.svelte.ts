/**
 * define import
 */
import { clearStringCache } from './util';

/**
 * define variable
 *
 * Text sizes measured while a web font is still loading are the fallback font's. recharts keeps them,
 * which is harmless when the page hydrates after its fonts (as ui.shadcn.com does); a chart that mounts
 * earlier would keep the wrong tick spacing. Browser-only global state: one font set per document.
 */
const fonts = $state({ version: 0 });
let watching = false;

/**
 * define export
 */
/**
 * a number that changes whenever the document's fonts finish loading; read it in a `$derived` that
 * measures text so the measurement runs again (and the size cache is cleared first)
 */
export function fontsVersion(): number {
    if (!watching && typeof document !== 'undefined' && document.fonts) {
        watching = true;
        document.fonts.addEventListener('loadingdone', () => {
            clearStringCache();
            fonts.version++;
        });
    }
    return fonts.version;
}
