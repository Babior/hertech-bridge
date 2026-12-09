// assets/js/app.js
// Shared JavaScript for HerTech Bridge (Ronald owns this file).
// Load it in the <head> WITHOUT "defer", so the saved theme is applied before the page is drawn.
// Part 1: remembers the visitor's colour theme, font and text size.
// Part 2: asks "Are you sure?" before forms that have a data-confirm message.

// Everything is wrapped in one function so our names never clash with other modules' scripts.
(function () {

const themeKey = "hertechTheme";     // saved value: "light" or "dark"
const fontKey = "hertechFont";       // saved value: default, serif, rounded or mono
const sizeKey = "hertechSize";       // saved value: small, normal or large

const allowedThemes = ["light", "dark"];
const allowedFonts = ["default", "serif", "rounded", "mono"];
const allowedSizes = ["small", "normal", "large"];

// Reading and saving can fail (private windows, blocked storage), so we always use try/catch
function readSetting(key) {
    try {
        return localStorage.getItem(key);
    } catch (error) {
        return null;
    }
}

function saveSetting(key, value) {
    try {
        localStorage.setItem(key, value);
    } catch (error) {
        // not saved, but the page still works for this visit
    }
}

// A saved value is only used if it is one of the allowed words
function cleanSetting(key, allowed, fallback) {
    const saved = readSetting(key);
    return allowed.includes(saved) ? saved : fallback;
}

// First visit: follow the computer's own light or dark setting
function systemTheme() {
    if (window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches) {
        return "dark";
    }
    return "light";
}

// The CSS reads these three attributes on the <html> element
function applyTheme(theme) {
    document.documentElement.setAttribute("data-theme", theme);
}

function applyFont(font) {
    document.documentElement.setAttribute("data-font", font);
}

function applySize(size) {
    document.documentElement.setAttribute("data-size", size);
}

// Runs straight away, while the page is still loading
applyTheme(cleanSetting(themeKey, allowedThemes, systemTheme()));
applyFont(cleanSetting(fontKey, allowedFonts, "default"));
applySize(cleanSetting(sizeKey, allowedSizes, "normal"));

// Connects the buttons once the page has been read
function setupThemeControls() {
    const toggle = document.getElementById("theme-toggle");
    const fontSelect = document.getElementById("font-select");
    const sizeSelect = document.getElementById("size-select");

    if (toggle) {
        // aria-pressed tells screen readers whether dark mode is on
        const showPressed = function () {
            const isDark = document.documentElement.getAttribute("data-theme") === "dark";
            toggle.setAttribute("aria-pressed", isDark ? "true" : "false");
        };

        showPressed();
        toggle.addEventListener("click", function () {
            const isDark = document.documentElement.getAttribute("data-theme") === "dark";
            const next = isDark ? "light" : "dark";
            applyTheme(next);
            saveSetting(themeKey, next);
            showPressed();
        });
    }

    if (fontSelect) {
        fontSelect.value = document.documentElement.getAttribute("data-font");
        fontSelect.addEventListener("change", function () {
            if (allowedFonts.includes(fontSelect.value)) {
                applyFont(fontSelect.value);
                saveSetting(fontKey, fontSelect.value);
            }
        });
    }

    if (sizeSelect) {
        sizeSelect.value = document.documentElement.getAttribute("data-size");
        sizeSelect.addEventListener("change", function () {
            if (allowedSizes.includes(sizeSelect.value)) {
                applySize(sizeSelect.value);
                saveSetting(sizeKey, sizeSelect.value);
            }
        });
    }
}

document.addEventListener("DOMContentLoaded", setupThemeControls);

// ---------------------------------------------------------------
// Part 2: confirmation before risky buttons (for example Block)
// Usage in HTML: <form data-confirm="Block this person?"> ... </form>
// ---------------------------------------------------------------
function setupConfirmForms() {
    const forms = document.querySelectorAll("form[data-confirm]");
    forms.forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!window.confirm(form.getAttribute("data-confirm"))) {
                event.preventDefault();
            }
        });
    });
}

document.addEventListener("DOMContentLoaded", setupConfirmForms);

})();
