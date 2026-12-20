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
            toggle.title = isDark ? "Switch to light mode" : "Switch to dark mode";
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

// A small box of our own where the browser supports <dialog>, the plain browser question otherwise
function askToConfirm(message, onYes) {
    const box = document.createElement("dialog");
    if (typeof box.showModal !== "function") {
        if (window.confirm(message)) {
            onYes();
        }
        return;
    }
    box.className = "confirm-box";

    const text = document.createElement("p");
    text.textContent = message;          // textContent, so names are never read as HTML

    const actions = document.createElement("div");
    actions.className = "form-actions";
    const no = document.createElement("button");
    no.type = "button";
    no.className = "btn btn-secondary";
    no.textContent = "Go back";
    const yes = document.createElement("button");
    yes.type = "button";
    yes.className = "btn btn-primary";
    yes.textContent = "Yes, continue";

    no.addEventListener("click", function () { box.close(); });
    yes.addEventListener("click", function () {
        box.close();
        onYes();
    });
    box.addEventListener("close", function () { box.remove(); });

    actions.append(no, yes);
    box.append(text, actions);
    document.body.append(box);
    box.showModal();
    no.focus();
}

function setupConfirmForms() {
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (form.dataset.confirmed === "yes") {
                return;
            }
            event.preventDefault();
            askToConfirm(form.getAttribute("data-confirm"), function () {
                form.dataset.confirmed = "yes";
                form.requestSubmit();
            });
        });
    });
}

// ---------------------------------------------------------------
// Part 3: small comforts. Every page still works without them.
// ---------------------------------------------------------------

// Drop-down menus close when you click elsewhere or press Escape
function setupMenus() {
    const menus = document.querySelectorAll("details.menu");
    document.addEventListener("click", function (event) {
        menus.forEach(function (menu) {
            if (!menu.contains(event.target)) {
                menu.open = false;
            }
        });
    });
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            menus.forEach(function (menu) {
                if (menu.open) {
                    menu.open = false;
                    menu.querySelector("summary").focus();
                }
            });
        }
    });
}

// Success messages can be closed
function setupAlerts() {
    document.querySelectorAll("[data-dismiss]").forEach(function (button) {
        button.hidden = false;
        button.addEventListener("click", function () {
            button.closest(".alert").remove();
        });
    });
}

// "120 / 2000" under long text boxes, and boxes that grow as you type
function setupTextAreas() {
    document.querySelectorAll("textarea[maxlength]").forEach(function (area) {
        const limit = area.getAttribute("maxlength");
        const counter = document.querySelector('[data-count-for="' + area.id + '"]');
        const update = function () {
            if (counter) {
                counter.textContent = area.value.length + " / " + limit;
            }
            if (area.hasAttribute("data-autogrow")) {
                area.style.height = "auto";
                area.style.height = Math.min(area.scrollHeight + 2, 320) + "px";
            }
        };
        area.addEventListener("input", update);
        if (area.value !== "") {
            update();
        }
    });
}

// Shows the chosen picture before it is posted
function setupImagePreview() {
    document.querySelectorAll("input[type=file][data-preview]").forEach(function (input) {
        const preview = document.getElementById(input.getAttribute("data-preview"));
        if (!preview) {
            return;
        }
        input.addEventListener("change", function () {
            const file = input.files && input.files[0];
            if (file && (file.type === "image/jpeg" || file.type === "image/png")) {
                const reader = new FileReader();
                reader.addEventListener("load", function () {
                    preview.src = reader.result;
                    preview.classList.add("is-shown");
                });
                reader.readAsDataURL(file);
            } else {
                preview.removeAttribute("src");
                preview.classList.remove("is-shown");
            }
        });
    });
}

// Buttons that open the browser's print window
function setupPrintButtons() {
    document.querySelectorAll("[data-print]").forEach(function (button) {
        button.hidden = false;
        button.addEventListener("click", function () { window.print(); });
    });
}

document.addEventListener("DOMContentLoaded", function () {
    setupConfirmForms();
    setupMenus();
    setupAlerts();
    setupTextAreas();
    setupImagePreview();
    setupPrintButtons();
});

})();
