const appView = document.getElementById("app-view");
const viewCache = new Map();
const viewNames = new Set([
    "home",
    "shop",
    "kit-details",
    "cart",
    "checkout",
    "matchday",
    "login",
    "register",
    "account",
    "admin"
]);
function updateNavigation(activeView) {
    document.querySelectorAll("[data-view]").forEach((link) => {
        if (link.matches(".nav-link")) {
            link.classList.toggle("active", link.dataset.view === activeView);
            if (link.dataset.view === activeView) {
                link.setAttribute("aria-current", "page");
            } else {
                link.removeAttribute("aria-current");
            }
        }
    });

    const menu = document.getElementById("primaryNavigation");
    if (menu?.classList.contains("show") && window.bootstrap) {
        window.bootstrap.Collapse.getOrCreateInstance(menu).hide();
    }
}

let viewNumber = 0;
let nextView = "";
let noticeTimer;

function escapeText(value) {
    return String(value ?? "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;").replace(/'/g, "&#39;");
}

function notify(message) {
    const notice = document.querySelector("#notice");
    clearTimeout(noticeTimer);
    notice.textContent = message;
    notice.hidden = false;
    noticeTimer = setTimeout(() => notice.hidden = true, 5000);
}

function submit(form, save) {
    form.onsubmit = async event => {
        event.preventDefault();
        const button = form.querySelector('button:not([type="button"])');
        if (button.disabled) return;
        button.disabled = true;
        try {
            const data = {};
            for (const input of form.elements) {
                if (input.name) data[input.name] = input.value;
            }
            await save(data);
        } catch (error) {
            notify(error.message);
        } finally {
            button.disabled = false;
        }
    };
}

function roleLinks(user) {
    document.querySelectorAll("[data-admin]").forEach(el => el.hidden = user?.role !== "admin");
    document.querySelectorAll("[data-guest]").forEach(el => el.hidden = !!user);
    const link = document.querySelector("#session-link");
    link.href = user ? "#logout" : "#login";
    link.textContent = user ? "Log out" : "Log in";
    updateCount();
}

async function loadView(scroll = true) {
    const current = ++viewNumber;
    const [name, param] = location.hash.slice(1).split("/");
    const view = viewNames.has(name) ? name : "home";
    if (name === "logout") {
        Auth.clear();
        nextView = "";
        saveBag({});
        location.hash = "home";
        return;
    }
    const hadToken = Auth.token();
    const user = Auth.user();
    roleLinks(user);
    if (!user && (hadToken || ["admin", "account", "checkout"].includes(view))) {
        nextView = view === "checkout" ? "checkout" : "account";
        location.hash = "login";
        if (hadToken) notify("Your session expired. Please log in again.");
        if (view !== "login") return;
    }
    if (view === "admin" && user?.role !== "admin") {
        notify("Only administrators can manage the store.");
        location.hash = "account";
        return;
    }
    if (user && ["login", "register"].includes(view)) {
        location.hash = "account";
        return;
    }
    updateNavigation(view);
    appView.setAttribute("aria-busy", "true");
    try {
        if (!viewCache.has(view)) {
            const response = await fetch("views/" + view + ".html");
            if (!response.ok) throw new Error("Could not load this page.");
            viewCache.set(view, await response.text());
        }
        if (current !== viewNumber) return;
        const page = document.createElement("div");
        page.innerHTML = viewCache.get(view);
        if (view === "login" || view === "register") {
            submit(page.querySelector("#auth-form"), async data => {
                Auth.save(await Shop.signIn(view, data));
                location.hash = nextView || "account";
                nextView = "";
            });
        }
        if (view === "home" || view === "shop") await showCatalogue(page, view === "home");
        if (view === "kit-details") await showDetails(page, param);
        if (view === "admin") await showAdmin(page, param);
        if (view === "cart" || view === "checkout") await showBag(page, view === "checkout");
        if (view === "account") await showAccount(page);
        if (view === "matchday") {
            const form = page.querySelector(".weather-form");
            submit(form, () => loadWeatherForecast(form));
        }
        if (current !== viewNumber) return;
        appView.replaceChildren(page);
        roleLinks(Auth.user());
        document.title = view.replaceAll("-", " ").replace(/\b\w/g, c => c.toUpperCase()) + " | GrbZem";
        if (scroll) window.scrollTo(0, 0);
    } catch (error) {
        if (current !== viewNumber) return;
        appView.innerHTML = `<section class="container-xl page-content load-error"><h2>${escapeText(error.message)}</h2>
            <a class="button button-dark" href="#shop">Return to shop</a></section>`;
    } finally {
        if (current === viewNumber) appView.setAttribute("aria-busy", "false");
    }
}

window.addEventListener("hashchange", () => loadView());
loadView();
