const Auth = {
    token() {
        return localStorage.getItem("grbzem_token");
    },
    save(session) {
        localStorage.setItem("grbzem_token", session.token);
    },
    clear() {
        localStorage.removeItem("grbzem_token");
    },
    user() {
        if (!this.token()) return null;
        try {
            const encoded = this.token().split(".")[1].replace(/-/g, "+").replace(/_/g, "/");
            const bytes = Uint8Array.from(atob(encoded), c => c.charCodeAt(0));
            const payload = JSON.parse(new TextDecoder().decode(bytes));
            if (payload.exp * 1000 > Date.now()) return payload.user;
        } catch {
            this.clear();
        }
        this.clear();
        return null;
    }
};

const RestClient = {
    async request(method, path, data) {
        const token = Auth.token();
        const headers = { "Content-Type": "application/json" };
        if (token) headers.Authorization = "Bearer " + token;
        let response;
        let body;
        try {
            response = await fetch("../backend/" + path, {
                method, headers, body: data ? JSON.stringify(data) : undefined
            });
            body = await response.json();
        } catch {
            throw new Error("The shop could not be reached. Please try again.");
        }
        if (response.status === 401 && path !== "auth/login" && token === Auth.token()) {
            Auth.clear();
            notify(body.error || "Please log in again.");
            location.hash = "login";
        }
        if (response.status === 403) throw new Error("You do not have permission to do this.");
        if (!response.ok) throw new Error(body.error || "The request could not be completed.");
        return body;
    },
    get(path) { return this.request("GET", path); },
    post(path, data) { return this.request("POST", path, data); },
    put(path, data) { return this.request("PUT", path, data); },
    remove(path) { return this.request("DELETE", path); }
};

const Shop = {
    signIn(view, data) { return RestClient.post("auth/" + view, data); },
    me() { return RestClient.get("auth/me"); },
    list(entity) { return RestClient.get(entity); },
    one(entity, id) { return RestClient.get(entity + "/" + Number(id)); },
    save(entity, id, data) {
        return id ? RestClient.put(entity + "/" + Number(id), data) : RestClient.post(entity, data);
    },
    remove(entity, id) { return RestClient.remove(entity + "/" + Number(id)); },
    checkout(items) { return RestClient.post("checkout", { items }); },
    forecast(city) { return RestClient.get("weather/forecast?city=" + encodeURIComponent(city) + "&days=5"); }
};
