const entities = {
    kits: { title: "Kits", singular: "kit", fields: {
        team_name: "text", name: "text", category_id: "categories", season: "text", kit_type: "text",
        size: "text", price: "money", stock_quantity: "stock", image_path: "text", description: "textarea"
    }},
    categories: { title: "Categories", singular: "category", fields: { name: "text", description: "textarea" }},
    users: { title: "Users", singular: "user", fields: {
        first_name: "text", last_name: "text", email: "email", role: ["customer", "admin"], password: "password"
    }},
    orders: { title: "Orders", singular: "order", fields: {
        user_id: "users", status: ["pending", "paid", "shipped", "delivered", "cancelled"], total_amount: "money"
    }},
    "order-items": { title: "Order items", singular: "order item", fields: {
        order_id: "orders", kit_id: "kits", quantity: "quantity", unit_price: "money"
    }},
    reviews: { title: "Reviews", singular: "review", fields: {
        user_id: "users", kit_id: "kits", rating: [1, 2, 3, 4, 5], comment: "textarea"
    }}
};

function actions(id) {
    return `<div class="actions"><button data-edit="${id}">Edit</button><button data-remove="${id}">Delete</button></div>`;
}

async function removeRecord(entity, id) {
    try {
        await Shop.remove(entity, id);
        await loadView(false);
        notify("Record deleted.");
    } catch (error) {
        notify(error.message);
    }
}

function recordName(entity, row) {
    if (entity === "users") return row.email;
    if (entity === "orders") return "Order #" + row.id + " · " + row.status + " · " + money(row.total_amount);
    if (entity === "kits") return row.team_name + " · " + row.name + " · " + row.size + " · " + row.season;
    return row.name;
}

async function showAdmin(page, selected) {
    const entity = Object.keys(entities).includes(selected) ? selected : "kits";
    const { title, singular, fields } = entities[entity];
    page.querySelector(".management-tabs").innerHTML = Object.keys(entities).map(key =>
        `<a href="#admin/${key}" class="${entity === key ? "current" : ""}">${entities[key].title}</a>`).join("");
    const rows = await Shop.list(entity);
    const options = {};
    for (const kind of Object.values(fields)) {
        if (typeof kind === "string" && entities[kind]) options[kind] = await Shop.list(kind);
    }
    page.querySelector(".management-heading h2").textContent = title + " (" + rows.length + ")";
    const editor = page.querySelector("#editor");
    const create = page.querySelector("#create-record");
    const records = page.querySelector("#records");
    create.textContent = "+ Add " + singular;
    create.onclick = () => edit(null);

    function label(key) {
        return key.replace("_id", "").replaceAll("_", " ");
    }

    function control(key, row) {
        const kind = fields[key];
        const value = row?.[key] ?? "";
        const input = `name="${key}" class="form-control"`;
        let html;
        if (Array.isArray(kind) || options[kind]) {
            const choices = options[kind] ? options[kind].map(item => [item.id, "#" + item.id + " " + recordName(kind, item)])
                : kind.map(option => [option, option]);
            html = `<select name="${key}" class="form-select" required><option value="">Select ${label(key)}</option>` +
                choices.map(([id, text]) => `<option value="${escapeText(id)}" ${id == value ? "selected" : ""}>${escapeText(text)}</option>`).join("") + "</select>";
        } else if (kind === "textarea") {
            html = `<textarea ${input} maxlength="5000">${escapeText(value)}</textarea>`;
        } else {
            const numeric = ["money", "quantity", "stock"].includes(kind);
            const attributes = numeric ? `min="${kind === "quantity" ? 1 : 0}" step="${kind === "money" ? "0.01" : "1"}"` : "";
            const password = kind === "password" ? 'minlength="8" maxlength="72" autocomplete="new-password"' : "";
            html = `<input ${input} type="${numeric ? "number" : kind}" ${attributes} ${password}
                value="${escapeText(value)}" ${row && password ? 'placeholder="Leave blank to keep password"' : "required"}>`;
        }
        return `<label>${label(key)}${html}${key === "image_path" ? "<small>Use frontend/assets/images/ followed by the filename.</small>" : ""}</label>`;
    }

    function edit(row) {
        editor.innerHTML = `<form class="record-form" method="post">
            <h3>${row ? "Edit " + singular + " #" + row.id : "Add " + singular}</h3>
            <div class="editor-fields">${Object.keys(fields).map(k => control(k, row)).join("")}</div>
            <div><button class="button button-dark">Save ${singular}</button>
            <button type="button" class="plain">Cancel</button></div></form>`;
        editor.querySelector(".plain").onclick = () => editor.replaceChildren();
        if (entity === "orders" && row) {
            editor.querySelector("h3").innerHTML += "<small class='d-block mt-2 fs-6'>For orders with items, edit the items to change the total.</small>";
        }
        editor.scrollIntoView();
        submit(editor.querySelector("form"), async data => {
            await Shop.save(entity, row?.id, data);
            await loadView(false);
            notify("Saved " + singular + ".");
        });
    }

    function display(row, key) {
        const kind = fields[key];
        const value = row[key];
        if (options[kind]) {
            const entry = options[kind].find(item => item.id == value);
            return entry ? "#" + value + " " + recordName(kind, entry) : "#" + value;
        }
        return kind === "money" ? money(value) : value;
    }

    records.innerHTML = rows.map(row => `<article class="record management-row">
        <strong>#${row.id}</strong>
        <div class="record-fields">${Object.keys(fields).filter(k => k !== "password" && row[k] != null && row[k] !== "").map(key =>
            `<div><small>${label(key)}</small>${escapeText(display(row, key))}</div>`).join("")}</div>
        ${actions(row.id)}</article>`).join("") || "<p>No records yet.</p>";
    records.onclick = async event => {
        const button = event.target.closest("button");
        if (!button) return;
        const { edit: id, remove } = button.dataset;
        if (id) {
            try {
                edit(await Shop.one(entity, id));
            } catch (error) {
                notify(error.message);
            }
        } else if (remove && confirm("Delete " + singular + " #" + remove + "?")) {
            await removeRecord(entity, remove);
        }
    };
}
