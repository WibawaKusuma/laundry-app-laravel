import { ref } from 'vue';

const STORAGE_KEY = 'smart_laundry_sidebar_collapsed';

/**
 * Safely retrieve initial sidebar collapse state from localStorage.
 * Defaults to compact rail (true) on tablet/laptop screens (<1280px),
 * and expanded (false) on large desktop monitors (>=1280px).
 */
const getInitialCollapsed = () => {
    if (typeof window === 'undefined') return false;
    try {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved !== null) {
            return JSON.parse(saved);
        }
        // Responsive initial default
        return window.innerWidth < 1280;
    } catch {
        return false;
    }
};

// Singleton reactive state across Inertia page navigation
const isCollapsed = ref(getInitialCollapsed());
const mobileOpen = ref(false);

export function useSidebar() {
    const toggleCollapsed = () => {
        isCollapsed.value = !isCollapsed.value;
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(isCollapsed.value));
        } catch (e) {
            console.warn('Failed to save sidebar state to localStorage', e);
        }
    };

    const setCollapsed = (val) => {
        isCollapsed.value = Boolean(val);
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(isCollapsed.value));
        } catch (e) {
            console.warn('Failed to save sidebar state to localStorage', e);
        }
    };

    const openMobile = () => {
        mobileOpen.value = true;
    };

    const closeMobile = () => {
        mobileOpen.value = false;
    };

    const toggleMobile = () => {
        mobileOpen.value = !mobileOpen.value;
    };

    return {
        isCollapsed,
        mobileOpen,
        toggleCollapsed,
        setCollapsed,
        openMobile,
        closeMobile,
        toggleMobile,
    };
}

