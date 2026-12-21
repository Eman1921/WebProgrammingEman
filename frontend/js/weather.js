function renderWeatherForecast(container, forecast) {
    container.replaceChildren();

    forecast.days.forEach((day) => {
        const card = document.createElement("article");
        card.className = "weather-day";

        const date = document.createElement("p");
        date.textContent = new Date(`${day.date}T12:00:00`).toLocaleDateString("en-GB", {
            weekday: "short",
            day: "numeric",
            month: "short"
        });

        const description = document.createElement("span");
        description.textContent = day.description;

        const temperatures = document.createElement("strong");
        temperatures.textContent = `${Math.round(day.temperature_max_c)}° / ${Math.round(day.temperature_min_c)}°C`;

        card.append(date, description, temperatures);
        container.append(card);
    });
}

async function loadWeatherForecast(form) {
    const panel = form.closest(".matchday-panel");
    const message = panel.querySelector("[data-weather-message]");
    const results = panel.querySelector("[data-weather-results]");
    const city = form.elements.city.value.trim();
    message.textContent = "Loading the forecast…";
    results.replaceChildren();
    try {
        const data = await Shop.forecast(city);
        message.textContent = data.city + ", " + data.country + " · daily forecast";
        renderWeatherForecast(results, data);
    } catch (error) {
        message.textContent = error.message;
    }
}
