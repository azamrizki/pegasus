/**
 * define types
 */

/** one country of PhoneElement: ISO 3166-1 alpha-2 `code`, `dial` code with its `+`, English `label` (fallback name) */
export interface PhoneCountry {
    code: string;
    dial: string;
    label: string;
}

/**
 * define variable
 *
 * The default country list of PhoneElement: Indonesia first, then the region, then the rest of the most common
 * countries. Names shown in the UI come from Intl.DisplayNames in the app locale; `label` is the fallback.
 */
export const PHONE_COUNTRIES: PhoneCountry[] = [
    { code: 'ID', dial: '+62', label: 'Indonesia' },
    { code: 'SG', dial: '+65', label: 'Singapore' },
    { code: 'MY', dial: '+60', label: 'Malaysia' },
    { code: 'BN', dial: '+673', label: 'Brunei' },
    { code: 'TL', dial: '+670', label: 'Timor-Leste' },
    { code: 'PH', dial: '+63', label: 'Philippines' },
    { code: 'TH', dial: '+66', label: 'Thailand' },
    { code: 'VN', dial: '+84', label: 'Vietnam' },
    { code: 'MM', dial: '+95', label: 'Myanmar' },
    { code: 'KH', dial: '+855', label: 'Cambodia' },
    { code: 'LA', dial: '+856', label: 'Laos' },
    { code: 'AU', dial: '+61', label: 'Australia' },
    { code: 'NZ', dial: '+64', label: 'New Zealand' },
    { code: 'US', dial: '+1', label: 'United States' },
    { code: 'CA', dial: '+1', label: 'Canada' },
    { code: 'GB', dial: '+44', label: 'United Kingdom' },
    { code: 'IE', dial: '+353', label: 'Ireland' },
    { code: 'JP', dial: '+81', label: 'Japan' },
    { code: 'KR', dial: '+82', label: 'South Korea' },
    { code: 'CN', dial: '+86', label: 'China' },
    { code: 'HK', dial: '+852', label: 'Hong Kong' },
    { code: 'TW', dial: '+886', label: 'Taiwan' },
    { code: 'IN', dial: '+91', label: 'India' },
    { code: 'PK', dial: '+92', label: 'Pakistan' },
    { code: 'BD', dial: '+880', label: 'Bangladesh' },
    { code: 'LK', dial: '+94', label: 'Sri Lanka' },
    { code: 'NP', dial: '+977', label: 'Nepal' },
    { code: 'SA', dial: '+966', label: 'Saudi Arabia' },
    { code: 'AE', dial: '+971', label: 'United Arab Emirates' },
    { code: 'QA', dial: '+974', label: 'Qatar' },
    { code: 'KW', dial: '+965', label: 'Kuwait' },
    { code: 'TR', dial: '+90', label: 'Türkiye' },
    { code: 'EG', dial: '+20', label: 'Egypt' },
    { code: 'NL', dial: '+31', label: 'Netherlands' },
    { code: 'DE', dial: '+49', label: 'Germany' },
    { code: 'FR', dial: '+33', label: 'France' },
    { code: 'IT', dial: '+39', label: 'Italy' },
    { code: 'ES', dial: '+34', label: 'Spain' },
    { code: 'PT', dial: '+351', label: 'Portugal' },
    { code: 'BE', dial: '+32', label: 'Belgium' },
    { code: 'CH', dial: '+41', label: 'Switzerland' },
    { code: 'AT', dial: '+43', label: 'Austria' },
    { code: 'SE', dial: '+46', label: 'Sweden' },
    { code: 'NO', dial: '+47', label: 'Norway' },
    { code: 'DK', dial: '+45', label: 'Denmark' },
    { code: 'FI', dial: '+358', label: 'Finland' },
    { code: 'PL', dial: '+48', label: 'Poland' },
    { code: 'RU', dial: '+7', label: 'Russia' },
    { code: 'MX', dial: '+52', label: 'Mexico' },
    { code: 'BR', dial: '+55', label: 'Brazil' },
    { code: 'AR', dial: '+54', label: 'Argentina' },
    { code: 'ZA', dial: '+27', label: 'South Africa' },
    { code: 'NG', dial: '+234', label: 'Nigeria' },
    { code: 'KE', dial: '+254', label: 'Kenya' },
];
