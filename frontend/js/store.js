function money(value) {
    return "€" + Number(value).toFixed(2);
}

function kitImage(kit) {
    return "../" + kit.image_path.replace(/^\/+/, "");
}

function productCards(kits) {
    return kits.map((kit, i) => `
        <article class="product-card">
            <a href="#kit-details/${kit.id}" class="product-art has-product-image">
                <span class="product-tag">${escapeText(kit.kit_type)} · ${escapeText(kit.season)}</span>
                <img class="product-kit-image" src="${escapeText(kitImage(kit))}" alt="${escapeText(kit.team_name)} shirt">
                <span class="art-index">${String(i + 1).padStart(2, "0")}</span>
            </a>
            <div class="product-info">
                <div><p class="product-club">${escapeText(kit.team_name)}</p><h2>${escapeText(kit.name)}</h2></div>
                <span class="product-price">${money(kit.price)}</span>
            </div>
            <div class="product-card-bottom"><span>${kit.stock_quantity ? "Size " + escapeText(kit.size) : "Sold out"}</span>
            <a href="#kit-details/${kit.id}">View kit ↗</a></div>
        </article>`).join("") || "<p>No shirts found.</p>";
}

async function showCatalogue(page, home) {
    const kits = await Shop.list("kits");
    if (home) {
        page.querySelector(".product-grid").innerHTML = productCards(kits.slice(0, 3));
        page.querySelector(".hero-meta span").textContent = kits.length + " KITS";
        if (kits.length) {
            const kit = kits[0];
            const image = page.querySelector(".hero-product-image");
            image.src = kitImage(kit);
            image.alt = kit.team_name + " " + kit.name;
            image.hidden = false;
            page.querySelector(".hero-art-topline span").textContent = kit.team_name + " / " + kit.season;
        }
        return;
    }
    const categories = await Shop.list("categories");
    const select = page.querySelector("#category");
    select.innerHTML = '<option value="">All categories</option>' + categories.map(c =>
        `<option value="${c.id}">${escapeText(c.name)}</option>`).join("");
    const search = page.querySelector("#kit-search");
    const sort = page.querySelector("#kit-sort");
    function render() {
        const term = search.value.trim().toLowerCase();
        const rows = kits.filter(k => (!select.value || k.category_id == select.value) &&
            (k.team_name + " " + k.name).toLowerCase().includes(term));
        if (sort.selectedIndex === 1) rows.sort((a, b) => a.price - b.price);
        if (sort.selectedIndex === 2) rows.sort((a, b) => b.price - a.price);
        page.querySelector("[data-kit-count]").textContent = rows.length + (rows.length === 1 ? " KIT" : " KITS");
        page.querySelector("#kit-catalogue").innerHTML = productCards(rows);
    }
    search.oninput = select.onchange = sort.onchange = render;
    render();
}

async function showDetails(page, id) {
    const kit = await Shop.one("kits", id);
    const image = page.querySelector(".detail-product-image");
    image.src = kitImage(kit);
    image.alt = kit.team_name + " " + kit.name;
    page.querySelector(".product-tag").textContent = kit.kit_type;
    page.querySelector(".detail-copy").innerHTML = `
        <p class="eyebrow eyebrow-dark">${escapeText(kit.season)} · ${escapeText(kit.kit_type)}</p>
        <h1>${escapeText(kit.team_name)}<br><em>${escapeText(kit.name)}</em></h1>
        <p class="detail-price">${money(kit.price)} <span>EUR</span></p>
        <p class="detail-description">${escapeText(kit.description)}</p>
        <div class="detail-specs mb-4"><div><span>SIZE</span><strong>${escapeText(kit.size)}</strong></div>
        <div><span>IN STOCK</span><strong>${kit.stock_quantity}</strong></div></div>
        <button class="button button-dark button-full" id="add-kit" ${kit.stock_quantity ? "" : "disabled"}>
        ${kit.stock_quantity ? "Add to bag ↗" : "Sold out"}</button>`;
    page.querySelector("#add-kit").onclick = () => {
        const bag = readBag();
        const quantity = (bag[kit.id] || 0) + 1;
        if (quantity > kit.stock_quantity) return notify("All available units are in your bag.");
        bag[kit.id] = quantity;
        saveBag(bag);
        location.hash = "cart";
    };
    const user = Auth.user();
    const reviews = (await Shop.list("reviews")).filter(r => r.kit_id === kit.id);
    const editor = page.querySelector("#review-editor");
    const list = page.querySelector("#reviews");
    list.innerHTML = reviews.map(r => `<article class="record">
        <strong>${r.rating} / 5</strong><p>${escapeText(r.comment)}</p>
        ${user && r.user_id === user.id ? actions(r.id) : ""}</article>`).join("") || "<p>Be the first to review this shirt.</p>";
    if (!user) {
        editor.innerHTML = '<a href="#login">Log in to write a review</a>';
        return;
    }
    function edit(review) {
        editor.innerHTML = `<form class="record-form">
            <h3>${review ? "Edit your review" : "Write a review"}</h3>
            <label>Rating<select class="form-select" name="rating">${[5,4,3,2,1].map(n =>
                `<option ${review?.rating === n ? "selected" : ""}>${n}</option>`).join("")}</select></label>
            <label>Comment<textarea class="form-control" maxlength="5000" name="comment">${escapeText(review?.comment)}</textarea></label>
            <div><button class="button button-dark">Save review</button>
            ${review ? '<button type="button" class="plain" id="cancel-review">Cancel</button>' : ""}</div></form>`;
        if (review) editor.querySelector("#cancel-review").onclick = () => edit();
        submit(editor.querySelector("form"), async data => {
            await Shop.save("reviews", review?.id, { ...data, kit_id: kit.id, user_id: user.id });
            await loadView(false);
            notify("Review saved.");
        });
    }
    list.onclick = async event => {
        const button = event.target.closest("button");
        if (!button) return;
        if (button.dataset.edit) {
            edit(reviews.find(r => r.id == button.dataset.edit));
            editor.querySelector("textarea").focus();
        } else if (button.dataset.remove && confirm("Delete this review?")) {
            await removeRecord("reviews", button.dataset.remove);
        }
    };
    edit();
}

function readBag() {
    return JSON.parse(localStorage.getItem("grbzem_bag") || "{}");
}

function saveBag(bag) {
    localStorage.setItem("grbzem_bag", JSON.stringify(bag));
    updateCount();
}

function updateCount() {
    let count = 0;
    Object.values(readBag()).forEach(q => count += q);
    document.querySelector(".cart-count").textContent = count;
}

async function showBag(page, checkout) {
    const bag = readBag();
    const kits = await Shop.list("kits");
    const rows = kits.filter(k => bag[k.id]);
    const items = page.querySelector(".cart-items");
    const summary = page.querySelector(".order-summary");
    if (rows.length !== Object.keys(bag).length) {
        Object.keys(bag).forEach(id => {
            if (!rows.some(k => k.id == id)) delete bag[id];
        });
        saveBag(bag);
        notify("A shirt that left the catalogue was removed from your bag.");
    }
    if (!rows.length) {
        items.innerHTML = '<p>Your bag is empty.</p><a class="button button-dark" href="#shop">Explore the kits ↗</a>';
        summary.hidden = true;
        return;
    }
    let total = 0;
    items.innerHTML = rows.map(k => {
        total += k.price * bag[k.id];
        return `<article class="cart-row">
            <div class="cart-item-main"><a class="cart-thumb product-art has-product-image" href="#kit-details/${k.id}">
            <img class="product-kit-image" src="${escapeText(kitImage(k))}" alt=""></a>
            <div><p class="product-club">${escapeText(k.team_name)}</p><h2>${escapeText(k.name)}</h2>
            <p class="cart-item-size">Size ${escapeText(k.size)} · Qty ${bag[k.id]} · ${money(k.price)} each</p>
            ${checkout ? "" : `<div class="quantity"><button data-less="${k.id}" aria-label="Decrease quantity">−</button>
            <button data-more="${k.id}" aria-label="Increase quantity" ${bag[k.id] >= k.stock_quantity ? "disabled" : ""}>+</button>
            <button data-delete="${k.id}">Remove</button></div>`}
            ${k.stock_quantity < bag[k.id] ? `<strong>Only ${k.stock_quantity} available</strong>` : ""}</div></div>
            <span class="cart-item-price">${money(k.price * bag[k.id])}</span></article>`;
    }).join("");
    items.onclick = event => {
        const button = event.target.closest("button");
        if (!button) return;
        const { less, more, delete: remove } = button.dataset;
        if (more) bag[more]++;
        if (less && --bag[less] <= 0) delete bag[less];
        if (remove) delete bag[remove];
        saveBag(bag);
        loadView(false);
    };
    summary.innerHTML = `<p class="eyebrow eyebrow-dark">ORDER SUMMARY</p>
        <div class="summary-total"><span>Total</span><strong>${money(total)}</strong></div>`;
    if (rows.some(k => bag[k.id] > k.stock_quantity)) {
        summary.innerHTML += '<p>Adjust the quantities in your bag before ordering.</p>';
    } else if (!checkout) {
        summary.innerHTML += '<a class="button button-dark button-full" href="#checkout">Continue to checkout ↗</a>';
    } else {
        const user = await Shop.me();
        summary.innerHTML += `<p>Ordering as ${escapeText(user.email)}. Your order will be pending. No payment is collected.</p>
            <form><button class="button button-dark button-full">Place order ↗</button></form>`;
        submit(summary.querySelector("form"), async () => {
            const order = await Shop.checkout(rows.map(k => ({ kit_id: k.id, quantity: bag[k.id] })));
            saveBag({});
            location.hash = "account";
            notify("Order #" + order.id + " placed.");
        });
    }
}

async function showAccount(page) {
    const user = await Shop.me();
    page.querySelector("#welcome").textContent = "Welcome, " + user.first_name + " " + user.last_name + ".";
    page.querySelector("#account-email").textContent = user.email;
    page.querySelector("#account-role").textContent = user.role;
    page.querySelector(".account-avatar").textContent = user.first_name[0];
    const orders = (await Shop.list("orders")).filter(o => o.user_id === user.id);
    const lines = await Shop.list("order-items");
    const kits = await Shop.list("kits");
    const reviews = (await Shop.list("reviews")).filter(r => r.user_id === user.id);
    function link(id) {
        const kit = kits.find(k => k.id === id);
        return `<a href="#kit-details/${id}">${escapeText(kit?.team_name)} · ${escapeText(kit?.name)} · ${escapeText(kit?.size)}</a>`;
    }
    page.querySelector("#orders").innerHTML = orders.reverse().map(o => `
        <article class="record"><strong>Order #${o.id} · ${escapeText(o.status)} · ${money(o.total_amount)}</strong>
        <p>${escapeText(o.created_at)}</p>${lines.filter(i => i.order_id === o.id).map(i =>
            `<div>${i.quantity} × ${link(i.kit_id)} · ${money(i.unit_price)} each</div>`).join("")}</article>`).join("") || "<p>No orders yet.</p>";
    page.querySelector("#my-reviews").innerHTML = reviews.map(r => `<article class="record">${link(r.kit_id)}
        <p>${r.rating} / 5 · ${escapeText(r.comment)}</p></article>`).join("") || "<p>No reviews yet.</p>";
}
