/**
 * The phone layout of every DataTable: cards (the default) or the desktop table, chosen from the table's menus and
 * remembered in localStorage. The server render always starts with cards.
 */
const STORAGE_KEY = 'pegasus.table.layout';

class TableLayout {
    /** show the desktop table on phones too */
    desktop = $state(false);

    constructor() {
        if (typeof localStorage === 'undefined') return;
        try {
            this.desktop = localStorage.getItem(STORAGE_KEY) === 'desktop';
        } catch {
            this.desktop = false;
        }
    }

    /**
     * switch the phone layout and remember it
     */
    set(desktop: boolean) {
        this.desktop = desktop;
        try {
            if (desktop) localStorage.setItem(STORAGE_KEY, 'desktop');
            else localStorage.removeItem(STORAGE_KEY);
        } catch {
            // private mode: the choice lasts until the page reloads
        }
    }
}

export const tableLayout = new TableLayout();
