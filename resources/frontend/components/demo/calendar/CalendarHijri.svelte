<script lang="ts">
    /**
     * define import
     */
    import type { Modifiers } from '@/frontend/components/ui/calendar';

    import { Calendar, DateLib } from '@/frontend/components/ui/calendar';

    /**
     * define variable
     *
     * shadcn renders this example with react-day-picker/persian: the Solar Hijri (Jalali) calendar in Persian, right
     * to left, with Persian digits and the Vazirmatn font. Intl's `persian` calendar gives the same months; the
     * narrow weekday names and the day labels follow date-fns-jalali's fa-IR locale, which Intl words differently.
     */
    let date = $state<Date | undefined>(new Date(2025, 5, 12));
    const lib = new DateLib({ locale: 'fa-IR', calendar: 'persian', numerals: 'arabext' });
    const weekdayNames = ['۱ش', '۲ش', '۳ش', '۴ش', '۵ش', 'ج', 'ش'];

    /**
     * "شنبه ۲۷-ام اردیبهشت ۱۴۰۴" (date-fns-jalali's PPPP)
     */
    function fullDate(day: Date): string {
        return `${lib.format(day, 'EEEE')} ${lib.format(day, 'd')}-ام ${lib.format(day, 'MMMM')} ${lib.format(day, 'y')}`;
    }

    /**
     * the day button's label with react-day-picker's today and selected markers
     */
    function labelDayButton(day: Date, modifiers: Modifiers): string {
        return `${modifiers.today ? 'Today, ' : ''}${fullDate(day)}${modifiers.selected ? ', selected' : ''}`;
    }
</script>

<svelte:head>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@100..900&display=swap" />
</svelte:head>

<div class="font-[Vazirmatn]">
    <Calendar
        mode="single"
        defaultMonth={date}
        bind:selected={date}
        class="rounded-lg border shadow-sm"
        locale="fa-IR"
        calendar="persian"
        numerals="arabext"
        dir="rtl"
        formatters={{ formatWeekdayName: (day) => weekdayNames[day.getDay()] }}
        labels={{ labelDayButton }}
    />
</div>
