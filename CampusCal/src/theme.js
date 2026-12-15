// Settings saved in this browser: the theme (system, light or dark) and reduced animations.
// index.html applies them before the page draws; this file applies changes from Settings.

const KEY = "jeffquant-settings";
export const DEFAULT_SETTINGS = { theme: "system", reduceMotion: false };
const systemDark = window.matchMedia("(prefers-color-scheme: dark)");

export function loadSettings() {
    try {
        return { ...DEFAULT_SETTINGS, ...JSON.parse(localStorage.getItem(KEY)) };
    } catch {
        return { ...DEFAULT_SETTINGS }; // storage blocked (e.g. some private windows)
    }
}

// Puts data-theme and data-motion on <html>; the CSS does the rest
export function applySettings(settings) {
    const dark = settings.theme === "dark" || (settings.theme === "system" && systemDark.matches);
    document.documentElement.dataset.theme = dark ? "dark" : "light";
    document.documentElement.dataset.motion = settings.reduceMotion ? "reduced" : "full";
}

export function saveSettings(settings) {
    try {
        localStorage.setItem(KEY, JSON.stringify(settings));
    } catch {
        // not saved, but still applied until the page is closed
    }
    applySettings(settings);
}

// While "System" is chosen, follow the computer when it switches between light and dark
systemDark.addEventListener("change", () => applySettings(loadSettings()));
