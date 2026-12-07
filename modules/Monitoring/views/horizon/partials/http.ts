/**
 * define import
 */
import { xsrfHeaders } from '@/frontend/utils/echo';

/**
 * call one of the dashboard's JSON endpoints; any failure (network, session gone, server error) throws
 */
export async function requestJson<T>(url: string, method: 'get' | 'post' = 'get'): Promise<T> {
    const response = await fetch(url, {
        method: method.toUpperCase(),
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(method === 'post' ? xsrfHeaders() : {}),
        },
        credentials: 'same-origin',
    });
    if (!response.ok) throw new Error(response.statusText);
    return (await response.json()) as T;
}
