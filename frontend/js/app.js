document.addEventListener("DOMContentLoaded", function () {
    const app = document.getElementById("spapp");

    if (!app) {
        console.error("SPA container #spapp was not found.");
        return;
    }

    const views = {
        home: "home.html",
        venues: "venues.html",
        games: "games.html",
        "venue-details": "venue-details.html",
        "create-game": "create-game.html",
        reservations: "reservations.html",
        profile: "profile.html",
        login: "login.html",
        register: "register.html",
        about: "about.html"
    };

    const venues = {
        fis: {
            name: "FIS",
            rating: "⭐ 4.7",
            description: "Sportski teren u Sarajevu za rekreativne fudbalske utakmice."
        },
        goran: {
            name: "Goran Čengić",
            rating: "⭐ 4.6",
            description: "Sportski teren Goran Čengić za rekreativne fudbalske utakmice."
        },
        faris: {
            name: "TC Arena",
            rating: "⭐ 4.4",
            description: "Sportski teren TC Arena za rekreativne fudbalske utakmice."
        }
    };

    const venueImages = {
        fis: "static/fis-venue.jpg",
        goran: "static/goran-cengic-venue.webp",
        faris: "static/tc-arena-venue.jpg"
    };

    const loadedViews = new Set();
    let currentVenueId = null;

    async function loadView(viewName) {
        const selectedView = views[viewName] ? viewName : "home";
        const targetSection = document.getElementById(selectedView);

        if (!targetSection) {
            console.error(`View section "${selectedView}" was not found.`);
            return;
        }

        Object.keys(views).forEach(function (name) {
            const section = document.getElementById(name);

            if (section) {
                section.hidden = true;
            }
        });

        targetSection.hidden = false;

        if (loadedViews.has(selectedView)) {

            if (selectedView === "profile") {
                renderProfile();
            }

            if (selectedView === "games") {
                loadGames();
            }

            if (selectedView === "venues") {
                loadVenues();
            }

            if (selectedView === "create-game") {
                loadCreateGameForm();
            }

            if (selectedView === "reservations") {
                loadReservations();
            }

            if (selectedView === "venue-details") {
                renderVenueDetails(currentVenueId);
            }

            if (selectedView === "home") {
                loadWeather();
            }

            return;
        }

        try {
            const response = await fetch(`views/${views[selectedView]}`);

            if (!response.ok) {
                throw new Error(`HTTP error: ${response.status}`);
            }

            const html = await response.text();

            targetSection.innerHTML = html;
            loadedViews.add(selectedView);
            if (selectedView === "profile") {
                renderProfile();
            }


            if (selectedView === "games") {
                loadGames();
            }

            if (selectedView === "venues") {
                loadVenues();
            }

            if (selectedView === "create-game") {
                loadCreateGameForm();
            }

            if (selectedView === "reservations") {
                loadReservations();
            }            
            if (selectedView === "venue-details") {
                renderVenueDetails(currentVenueId);
            }

            if (selectedView === "home") {
                loadWeather();
            }

        } catch (error) {
            console.error("Error loading view:", error);

            targetSection.innerHTML = `
                <div class="container section">
                    <h2>Unable to load this page</h2>
                    <p>
                        Please check the HTML file in the views folder
                        and make sure Live Server is running.
                    </p>
                </div>
            `;
        }
    }

    // =========================================
    // WEATHER API
    // =========================================

    async function loadWeather() {
        const content = document.getElementById("weather-content");
        const updated = document.getElementById("weather-updated");

        if (!content) return;

        content.innerHTML = `
            <p class="weather-loading">
                Loading weather for Sarajevo...
            </p>
        `;

        if (updated) {
            updated.textContent = "";
        }

        try {
            const response = await fetch(
                `${API_BASE_URL}/weather?city=Sarajevo`,
                {
                    headers: {
                        "Accept": "application/json"
                    }
                }
            );

            const result = await response.json();

            if (!response.ok || result.status !== "success" || !result.data) {
                throw new Error(
                    result.message || `Weather request failed (${response.status})`
                );
            }

            const weather = result.data;

            const iconUrl =
                `https://openweathermap.org/img/wn/${encodeURIComponent(weather.icon)}@2x.png`;

            const temperature = Number(weather.temperature);
            const feelsLike = Number(weather.feels_like);
            const humidity = Number(weather.humidity);

            content.innerHTML = `
                <div class="weather-main">

                    <img
                        class="weather-icon"
                        src="${iconUrl}"
                        alt="${escapeHtml(weather.description || "Weather icon")}"
                    >

                    <div>
                        <p class="weather-city">
                            ${escapeHtml(weather.city)},
                            ${escapeHtml(weather.country || "")}
                        </p>

                        <p class="weather-temperature">
                            ${Number.isFinite(temperature) ? Math.round(temperature) : "--"}
                            <span>°C</span>
                        </p>

                        <p class="weather-description">
                            ${escapeHtml(weather.description || "Current conditions")}
                        </p>
                    </div>

                </div>

                <div class="weather-details">

                    <div>
                        <span>Feels like</span>
                        <strong>
                            ${Number.isFinite(feelsLike) ? Math.round(feelsLike) : "--"}°C
                        </strong>
                    </div>

                    <div>
                        <span>Humidity</span>
                        <strong>
                            ${Number.isFinite(humidity) ? humidity : "--"}%
                        </strong>
                    </div>

                </div>
            `;

            if (updated) {
                updated.textContent =
                    `Last updated: ${new Date().toLocaleTimeString()}`;
            }

        } catch (error) {
            console.error("Weather loading error:", error);

            content.innerHTML = `
                <div class="weather-error">
                    <p>
                        Weather information is temporarily unavailable.
                    </p>

                    <button
                        type="button"
                        class="btn btn-outline"
                        id="weather-retry"
                    >
                        Try again
                    </button>
                </div>
            `;

            const retryButton = document.getElementById("weather-retry");

            if (retryButton) {
                retryButton.addEventListener("click", loadWeather);
            }
        }
    }

    function escapeHtml(value) {
        return String(value ?? "").replace(/[&<>"']/g, function (character) {
            return {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            }[character];
        });
    }

    // =========================================
    // VENUE DETAILS
    // =========================================

    async function renderVenueDetails(venueId) {
        const heading = document.getElementById("venue-detail-heading");
        const name = document.getElementById("venue-detail-name");
        const location = document.getElementById("venue-detail-location");
        const sport = document.getElementById("venue-detail-sport");
        const description = document.getElementById("venue-detail-description");
        const rating = document.getElementById("venue-detail-rating");
        const image = document.getElementById("venue-detail-image");

        if (!venueId) {
            if (name) name.textContent = "Venue not found";
            return;
        }

        if (heading) heading.textContent = "Loading venue...";
        if (name) name.textContent = "Loading...";
        if (location) location.textContent = "";
        if (description) description.textContent = "";

        try {
            const response = await apiFetch(`${API_BASE_URL}/venues/${Number(venueId)}`);
            if (!response.ok) {
                throw new Error("Could not load venue details.");
            }

            const payload = await response.json();
            const venue = Array.isArray(payload)
                ? payload[0]
                : (payload.data && Array.isArray(payload.data)
                    ? payload.data[0]
                    : (payload.data || payload));

            if (!venue || !venue.id) {
                throw new Error("Venue not found.");
            }

            if (heading) heading.textContent = venue.name || "Venue details";
            if (name) name.textContent = venue.name || "Unnamed venue";
            if (location) location.textContent = venue.location || "Location not specified";
            if (sport) sport.textContent = venue.sport || "Football";
            if (rating) rating.textContent = "Reviews";
            if (description) {
                description.textContent = venue.description || "No description available.";
            }

            if (image) {
                image.src = "static/fis-venue.jpg";
                image.alt = `Sports venue ${venue.name || ""}`;
            }

            const price = document.getElementById("venue-detail-price");
            if (price) {
                price.textContent = `${Number(venue.price_per_hour || 0).toFixed(2)} KM / hour`;
            }

            await loadVenueReviews(Number(venueId));
        } catch (error) {
            console.error("Venue details loading error:", error);
            if (heading) heading.textContent = "Venue details";
            if (name) name.textContent = "Unable to load venue";
            if (description) description.textContent = error.message;
        }
    }

    async function loadVenueReviews(venueId) {
        const container = document.getElementById("venue-reviews-list");
        if (!container) return;

        container.innerHTML = "<p>Loading reviews...</p>";

        try {
            const response = await apiFetch(`${API_BASE_URL}/reviews/venue/${Number(venueId)}`);
            const payload = await response.json();

            if (!response.ok || payload.status === "error") {
                throw new Error(payload.message || "Could not load reviews.");
            }

            const reviews = Array.isArray(payload)
                ? payload
                : (Array.isArray(payload.data) ? payload.data : []);

            if (reviews.length === 0) {
                container.innerHTML = "<p>No reviews yet. Be the first to review this venue.</p>";
                return;
            }

            container.innerHTML = reviews.map(function (review) {
                const reviewer = review.user_name || review.full_name || review.name || "User";
                const ratingValue = Math.max(1, Math.min(5, Number(review.rating) || 0));
                const stars = "★".repeat(ratingValue) + "☆".repeat(5 - ratingValue);
                const dateValue = review.created_at || review.created_on || review.date || "";

                return `
                    <article class="review-item">
                        <h3>${escapeHtml(reviewer)} · ${stars}</h3>
                        <p>${escapeHtml(review.comment || "No comment provided.")}</p>
                        ${dateValue ? `<small>${escapeHtml(dateValue)}</small>` : ""}
                    </article>
                `;
            }).join("");
        } catch (error) {
            console.error("Venue reviews loading error:", error);
            container.innerHTML = `<p>${escapeHtml(error.message || "Could not load reviews.")}</p>`;
        }
    }

    function getCurrentUser() {
        try {
            return JSON.parse(localStorage.getItem("current_user") || "null");
        } catch (error) {
            console.error("Could not read saved user:", error);
            return null;
        }
    }

    function renderProfile() {
        const user = getCurrentUser();

        const name = document.getElementById("profile-name");
        const email = document.getElementById("profile-email");
        const role = document.getElementById("profile-role");
        const actions = document.getElementById("profile-actions");
        const games = document.getElementById("profile-games");
        const reservations = document.getElementById("profile-reservations");

        if (!name || !email || !role || !actions) return;

        if (!user) {
            name.textContent = "Player Profile";
            email.textContent = "Please log in to view your profile.";
            role.textContent = "";
            actions.innerHTML = `
                <a href="#login" class="btn btn-primary">Log In</a>
                <a href="#register" class="btn btn-outline">Create Account</a>
            `;
            if (games) games.textContent = "Log in to view your games.";
            if (reservations) reservations.textContent = "Log in to view your reservations.";
            return;
        }

        const displayName = user.full_name || user.name || user.email || "Player";

        name.textContent = displayName;
        email.textContent = user.email || "";
        role.textContent = "Role: " + (user.role || "user");

        actions.innerHTML = `
            <span class="btn btn-primary">Account Active</span>
        `;

        if (games) games.textContent = "Loading your games...";
        if (reservations) reservations.textContent = "Loading your reservations...";
        loadProfileActivities();
    }

    async function loadProfileActivities() {
        const gamesContainer = document.getElementById("profile-games");
        const reservationsContainer = document.getElementById("profile-reservations");
        const user = getCurrentUser();

        if (!gamesContainer || !reservationsContainer || !user || !localStorage.getItem("jwt_token")) {
            return;
        }

        try {
            const [gamesResponse, venuesResponse, reservationsResponse] = await Promise.all([
                apiFetch(`${API_BASE_URL}/games`),
                apiFetch(`${API_BASE_URL}/venues`),
                apiFetch(`${API_BASE_URL}/reservations/user/${Number(user.id)}`)
            ]);

            if (!gamesResponse.ok) throw new Error("Could not load your games.");
            if (!venuesResponse.ok) throw new Error("Could not load venues.");
            if (!reservationsResponse.ok) throw new Error("Could not load your reservations.");

            const allGames = unwrapList(await gamesResponse.json());
            const venues = unwrapList(await venuesResponse.json());
            const reservations = unwrapList(await reservationsResponse.json());
            const venueNames = new Map(
                venues.map(venue => [String(venue.id), venue.name || `Venue #${venue.id}`])
            );

            const membershipChecks = await Promise.all(allGames.map(async game => {
                if (Number(game.creator_id) === Number(user.id)) return true;
                try {
                    const response = await apiFetch(`${API_BASE_URL}/game-participants/game/${Number(game.id)}`);
                    if (!response.ok) return false;
                    const participants = unwrapList(await response.json());
                    return participants.some(participant => Number(participant.user_id) === Number(user.id));
                } catch (error) {
                    console.warn(`Could not check membership for game ${game.id}:`, error);
                    return false;
                }
            }));

            const myGames = allGames.filter((game, index) => membershipChecks[index]);

            if (myGames.length === 0) {
                gamesContainer.textContent = "You have not created or joined any games yet.";
            } else {
                gamesContainer.style.whiteSpace = "pre-line";
                gamesContainer.textContent = myGames.map(game =>
                    `${game.game_name || "Football game"}\n${formatGameDate(game.game_date)} · ${game.game_time || "Time not set"}\n${venueNames.get(String(game.venue_id)) || `Venue #${game.venue_id}`} · ${Number(game.max_players) || "—"} maximum players`
                ).join("\n\n");
            }

            if (reservations.length === 0) {
                reservationsContainer.textContent = "You have no reservations yet.";
            } else {
                reservationsContainer.style.whiteSpace = "pre-line";
                reservationsContainer.textContent = reservations.map(reservation =>
                    `${venueNames.get(String(reservation.venue_id)) || `Venue #${reservation.venue_id}`}\n${formatReservationDate(reservation.reservation_date)} · ${reservation.start_time || ""} – ${reservation.end_time || ""}\n${Number(reservation.number_of_players) || 1} players`
                ).join("\n\n");
            }
        } catch (error) {
            console.error("Profile activities loading error:", error);
            gamesContainer.textContent = error.message || "Could not load your games.";
            reservationsContainer.textContent = error.message || "Could not load your reservations.";
        }
    }



    // =========================================
    // AUTHENTICATION - LOGIN AND REGISTER
    // =========================================

    const API_BASE_URL = "http://localhost/termin.ba/backend";


    function saveUserSession(data) {
        localStorage.setItem("jwt_token", data.token);
        localStorage.setItem("current_user", JSON.stringify(data.user));
        renderNavigation();
    }

    function renderNavigation() {
        const navActions = document.querySelector(".nav-actions");

        if (!navActions) return;

        const user = getCurrentUser();

        if (!user) {
            navActions.innerHTML = `
                <a href="#login" class="btn btn-outline">Log In</a>
                <a href="#register" class="btn btn-primary">Register</a>
            `;
            return;
        }

        const displayName = user.full_name || user.name || user.email || "User";

        navActions.innerHTML = `
            <span>Welcome, ${escapeHtml(displayName)}</span>
            <button type="button" id="logout-button" class="btn btn-outline">
                Logout
            </button>
        `;
    }

    // Show the saved session when the application starts.
    renderNavigation();

    // Handle logout using event delegation.
    const navActions = document.querySelector(".nav-actions");
    if (navActions) {
        navActions.addEventListener("click", function (event) {
            if (event.target.closest("#logout-button")) {
                localStorage.removeItem("jwt_token");
                localStorage.removeItem("current_user");
                renderNavigation();
                window.location.hash = "#home";
            }
        });
    }


    // =========================================
    // AUTHENTICATED API REQUESTS
    // =========================================

    async function apiFetch(url, options = {}) {
        const token = localStorage.getItem("jwt_token");

        const headers = {
            "Accept": "application/json",
            ...options.headers
        };

        if (token) {
            headers.Authorization = `Bearer ${token}`;
        }

        const response = await fetch(url, {
            ...options,
            headers
        });

        if (response.status === 401) {
            localStorage.removeItem("jwt_token");
            localStorage.removeItem("current_user");

            alert("Your session has expired. Please log in again.");
            window.location.hash = "#login";

            throw new Error("Unauthorized. Please log in again.");
        }

        if (response.status === 403) {
            throw new Error("You do not have permission to perform this action.");
        }

        return response;
    }


    // =========================================
    // GAMES - LOAD FROM BACKEND AND JOIN
    // =========================================

    function unwrapList(payload) {
        if (Array.isArray(payload)) return payload;
        if (payload && Array.isArray(payload.data)) return payload.data;
        if (payload && Array.isArray(payload.results)) return payload.results;
        return [];
    }

    async function loadVenues() {
    const list = document.getElementById("venues-list");
    const message = document.getElementById("venues-message");

    if (!list) return;

    list.innerHTML = "<p>Loading venues...</p>";

    try {
        const response = await apiFetch(`${API_BASE_URL}/venues`);

        if (!response.ok) {
            throw new Error("Could not load venues.");
        }

        const venues = unwrapList(await response.json());

        const validVenues = venues.filter(venue =>
            Number(venue.id) !== 6 &&
            venue.id &&
            venue.name &&
            venue.name.toLowerCase() !== "string" &&
            venue.location &&
            venue.location.toLowerCase() !== "string" &&
            Number.isFinite(Number(venue.price_per_hour)) &&
            Number(venue.price_per_hour) >= 0
        );

        if (validVenues.length === 0) {
            list.innerHTML = "<p>No venues available.</p>";
            return;
        }

        list.innerHTML = validVenues.map(venue => `
            <article class="venue-card">
                <div class="venue-image">
                    <img
                        src="static/fis-venue.jpg"
                        alt="${escapeHtml(venue.name)}"
                    >
                </div>

                <div class="venue-info">
                    <h3>${escapeHtml(venue.name)}</h3>
                    <p>📍 ${escapeHtml(venue.location)}</p>

                    <div class="venue-meta">
                        <span>⚽ ${escapeHtml(venue.sport || "Football")}</span>
                        <span>${Number(venue.price_per_hour).toFixed(2)} KM / hour</span>
                    </div>

                    <a href="#venue-details-${Number(venue.id)}"
                       class="btn btn-primary">
                        View Venue
                    </a>
                </div>
            </article>
        `).join("");

    } catch (error) {
        console.error("Venue loading error:", error);
        list.innerHTML = "<p>Unable to load venues. Please try again.</p>";

        if (message) {
            message.textContent = error.message;
        }
    }
}

    function formatGameDate(dateValue) {
        if (!dateValue) return "Date not specified";
        const date = new Date(`${dateValue}T00:00:00`);
        if (Number.isNaN(date.getTime())) return dateValue;
        return date.toLocaleDateString();
    }

    async function loadGames() {
        const list = document.getElementById("games-list");
        const message = document.getElementById("games-message");
        if (!list) return;

        if (!localStorage.getItem("jwt_token")) {
            list.innerHTML = `<p class="api-message">Please log in to see available games.</p>`;
            if (message) message.textContent = "";
            return;
        }

        list.innerHTML = `<p class="api-message">Loading games...</p>`;
        if (message) message.textContent = "";

        try {
            const [gamesResponse, venuesResponse] = await Promise.all([
                apiFetch(`${API_BASE_URL}/games`),
                apiFetch(`${API_BASE_URL}/venues`)
            ]);

            if (!gamesResponse.ok) throw new Error("Could not load games.");
            if (!venuesResponse.ok) throw new Error("Could not load venues.");

            const games = unwrapList(await gamesResponse.json());
            const venues = unwrapList(await venuesResponse.json());
            const venueNames = new Map(
                venues.map(venue => [String(venue.id), venue.name || `Venue #${venue.id}`])
            );

            if (games.length === 0) {
                list.innerHTML = `<p class="api-message">There are no games available yet.</p>`;
                return;
            }

            const gamesWithCounts = await Promise.all(games.map(async game => {
                let participantCount = 0;
                try {
                    const participantsResponse = await apiFetch(
                        `${API_BASE_URL}/game-participants/game/${game.id}`
                    );
                    if (participantsResponse.ok) {
                        const participants = unwrapList(await participantsResponse.json());
                        participantCount = participants.length;
                    }
                } catch (error) {
                    console.warn(`Could not load participants for game ${game.id}:`, error);
                }
                return { ...game, participantCount };
            }));

            list.innerHTML = gamesWithCounts.map(game => {
                const venueName = venueNames.get(String(game.venue_id)) || `Venue #${game.venue_id}`;
                const maxPlayers = Number(game.max_players) || 0;
                const count = Number(game.participantCount) || 0;
                const isFull = maxPlayers > 0 && count >= maxPlayers;
                const user = getCurrentUser();
                const isCreator = user && Number(user.id) === Number(game.creator_id);

                return `
                    <article class="game-card">
                        <div>
                            <h3>⚽ ${escapeHtml(game.game_name || "Football game")}</h3>
                            <p>${escapeHtml(formatGameDate(game.game_date))} · ${escapeHtml(game.game_time || "Time not set")}</p>
                            <p>📍 ${escapeHtml(venueName)}</p>
                            ${game.skill_level ? `<p>Skill level: ${escapeHtml(game.skill_level)}</p>` : ""}
                            ${game.description ? `<p>${escapeHtml(game.description)}</p>` : ""}
                        </div>
                        <div>
                            <strong>${count} / ${maxPlayers || "—"}</strong>
                            <span>players</span>
                        </div>
                        <button
                            type="button"
                            class="btn btn-outline join-game-button"
                            data-game-id="${Number(game.id)}"
                            ${isFull || isCreator ? "disabled" : ""}
                        >
                            ${isCreator ? "Your Game" : isFull ? "Game Full" : "Join Game"}
                        </button>
                    </article>
                `;
            }).join("");
        } catch (error) {
            console.error("Games loading error:", error);
            list.innerHTML = `<p class="api-message">${escapeHtml(error.message || "Could not load games.")}</p>`;
        }
    }

    app.addEventListener("click", async function (event) {
        const button = event.target.closest(".join-game-button");
        if (!button) return;

        const user = getCurrentUser();
        const token = localStorage.getItem("jwt_token");

        if (!token || !user) {
            window.location.hash = "#login";
            return;
        }

        const gameId = Number(button.dataset.gameId);
        if (!gameId) return;

        button.disabled = true;
        button.textContent = "Joining...";

        try {
            const response = await apiFetch(`${API_BASE_URL}/game-participants`, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    game_id: gameId,
                    user_id: Number(user.id)
                })
            });

            const result = await response.json();
            if (!response.ok || result.status === "error") {
                throw new Error(result.message || "Could not join this game.");
            }

            const message = document.getElementById("games-message");
            if (message) message.textContent = "You successfully joined the game.";
            await loadGames();
        } catch (error) {
            const message = document.getElementById("games-message");
            if (message) message.textContent = error.message;
            button.disabled = false;
            button.textContent = "Join Game";
        }
    });


    // =========================================
    // CREATE GAME - LOAD VENUES AND SAVE GAME
    // =========================================

    async function loadCreateGameForm() {
        const venueSelect = document.getElementById("game-venue");
        if (!venueSelect) return;

        venueSelect.innerHTML = '<option value="">Loading venues...</option>';

        try {
            const response = await apiFetch(`${API_BASE_URL}/venues`);
            if (!response.ok) throw new Error("Could not load venues.");

            const venues = unwrapList(await response.json());
            if (venues.length === 0) {
                venueSelect.innerHTML = '<option value="">No venues available</option>';
                return;
            }

            venueSelect.innerHTML = '<option value="">Select a venue</option>' +
                venues.map(venue =>
                    `<option value="${Number(venue.id)}">${escapeHtml(venue.name || `Venue #${venue.id}`)}</option>`
                ).join("");
        } catch (error) {
            console.error("Create game venue loading error:", error);
            venueSelect.innerHTML = '<option value="">Could not load venues</option>';
        }
    }

    app.addEventListener("submit", async function (event) {
        const form = event.target;
        if (form.id !== "create-game-form") return;

        event.preventDefault();

        const message = document.getElementById("create-game-message");
        const button = form.querySelector('button[type="submit"]');
        const user = getCurrentUser();

        if (!user || !localStorage.getItem("jwt_token")) {
            if (message) message.textContent = "Please log in before creating a game.";
            window.location.hash = "#login";
            return;
        }

        const payload = {
            creator_id: Number(user.id),
            venue_id: Number(document.getElementById("game-venue").value),
            game_name: document.getElementById("game-name").value.trim(),
            game_date: document.getElementById("game-date").value,
            game_time: document.getElementById("game-time").value,
            max_players: Number(document.getElementById("game-players").value),
            skill_level: document.getElementById("game-skill").value,
            description: document.getElementById("game-description").value.trim()
        };

        if (!payload.creator_id || !payload.venue_id || !payload.game_name ||
            !payload.game_date || !payload.game_time || !payload.max_players) {
            if (message) message.textContent = "Please complete all required fields.";
            return;
        }

        try {
            if (button) {
                button.disabled = true;
                button.textContent = "Creating...";
            }

            const response = await apiFetch(`${API_BASE_URL}/games`, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(payload)
            });
            const result = await response.json();

            if (!response.ok || result.status === "error") {
                throw new Error(result.message || "Could not create game.");
            }

            form.reset();
            if (message) message.textContent = "Game created successfully!";
        } catch (error) {
            console.error("Create game error:", error);
            if (message) message.textContent = error.message || "Could not create game.";
        } finally {
            if (button) {
                button.disabled = false;
                button.textContent = "Create Game";
            }
        }
    });

    // =========================================
    // RESERVATIONS - LOAD, CREATE AND CANCEL
    // =========================================

    function formatReservationDate(value) {
        if (!value) return "Date not specified";
        const date = new Date(`${value}T00:00:00`);
        return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString();
    }

    async function loadReservations() {
        const list = document.getElementById("reservations-list");
        const message = document.getElementById("reservation-message");
        const user = getCurrentUser();

        if (!list) return;

        if (!user || !localStorage.getItem("jwt_token")) {
            list.innerHTML = '<p class="api-message">Please log in to view your reservations.</p>';
            if (message) message.textContent = "";
            return;
        }

        list.innerHTML = '<p class="api-message">Loading your reservations...</p>';

        try {
            const [reservationsResponse, venuesResponse] = await Promise.all([
                apiFetch(`${API_BASE_URL}/reservations/user/${Number(user.id)}`),
                apiFetch(`${API_BASE_URL}/venues`)
            ]);

            if (!reservationsResponse.ok) throw new Error("Could not load your reservations.");
            if (!venuesResponse.ok) throw new Error("Could not load venues.");

            const reservations = unwrapList(await reservationsResponse.json());
            const venues = unwrapList(await venuesResponse.json());
            const venueNames = new Map(
                venues.map(venue => [String(venue.id), venue.name || `Venue #${venue.id}`])
            );

            const venueSelect = document.getElementById("reservation-venue");
            if (venueSelect && venueSelect.options.length <= 1) {
                venueSelect.innerHTML = '<option value="">Choose a venue</option>' +
                    venues.map(venue =>
                        `<option value="${Number(venue.id)}">${escapeHtml(venue.name || `Venue #${venue.id}`)}</option>`
                    ).join("");
            }

            if (reservations.length === 0) {
                list.innerHTML = '<p class="api-message">You have no reservations yet.</p>';
                return;
            }

            list.innerHTML = reservations.map(reservation => {
                const venueName = venueNames.get(String(reservation.venue_id)) || `Venue #${reservation.venue_id}`;
                return `
                    <article class="game-card reservation-card">
                        <div>
                            <h3>📍 ${escapeHtml(venueName)}</h3>
                            <p>${escapeHtml(formatReservationDate(reservation.reservation_date))}</p>
                            <p>${escapeHtml(reservation.start_time || "")} – ${escapeHtml(reservation.end_time || "")}</p>
                            <p>${Number(reservation.number_of_players) || 1} players</p>
                        </div>
                        <button type="button" class="btn btn-outline cancel-reservation-button"
                            data-reservation-id="${Number(reservation.id)}">
                            Cancel Reservation
                        </button>
                    </article>
                `;
            }).join("");
        } catch (error) {
            console.error("Reservations loading error:", error);
            list.innerHTML = `<p class="api-message">${escapeHtml(error.message || "Could not load reservations.")}</p>`;
        }
    }

    app.addEventListener("click", async function (event) {
        const button = event.target.closest(".cancel-reservation-button");
        if (!button) return;

        const reservationId = Number(button.dataset.reservationId);
        if (!reservationId) return;
        if (!window.confirm("Are you sure you want to cancel this reservation?")) return;

        button.disabled = true;
        button.textContent = "Cancelling...";

        try {
            const response = await apiFetch(`${API_BASE_URL}/reservations/${reservationId}`, {
                method: "DELETE"
            });
            const result = await response.json();

            if (!response.ok || result.status === "error") {
                throw new Error(result.message || "Could not cancel reservation.");
            }

            const message = document.getElementById("reservation-message");
            if (message) message.textContent = "Reservation cancelled successfully.";
            await loadReservations();
        } catch (error) {
            const message = document.getElementById("reservation-message");
            if (message) message.textContent = error.message;
            button.disabled = false;
            button.textContent = "Cancel Reservation";
        }
    });

    app.addEventListener("submit", async function (event) {
        const form = event.target;

        if (form.id !== "login-form" && form.id !== "register-form") {
            return;
        }

        event.preventDefault();

        const isLogin = form.id === "login-form";
        const messageElement = document.getElementById(
            isLogin ? "login-message" : "register-message"
        );

        const submitButton = form.querySelector('button[type="submit"]');

        try {
            if (!isLogin) {
                const password = document.getElementById("register-password").value;
                const confirmPassword = document.getElementById("register-confirm-password").value;

                if (password !== confirmPassword) {
                    throw new Error("Passwords do not match.");
                }
            }

            const requestData = isLogin
                ? {
                    email: document.getElementById("login-email").value,
                    password: document.getElementById("login-password").value
                }
                : {
                    name: document.getElementById("register-name").value,
                    email: document.getElementById("register-email").value,
                    password: document.getElementById("register-password").value
                };

            submitButton.disabled = true;
            submitButton.textContent = "Please wait...";

            const response = await fetch(
                `${API_BASE_URL}/auth/${isLogin ? "login" : "register"}`,
                {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json"
                    },
                    body: JSON.stringify(requestData)
                }
            );

            const result = await response.json();

            if (!response.ok || result.status !== "success") {
                throw new Error(result.message || "Authentication failed.");
            }

            saveUserSession(result.data);

            messageElement.textContent = isLogin
                ? "Login successful!"
                : "Registration successful!";

            window.location.hash = "#home";

        } catch (error) {
            messageElement.textContent = error.message;
            console.error("Authentication error:", error);

        } finally {
            submitButton.disabled = false;
            submitButton.textContent = isLogin
                ? "Log In"
                : "Create Account";
        }
    });


    app.addEventListener("submit", async function (event) {
        const form = event.target;
        if (form.id !== "reservation-form") return;

        event.preventDefault();

        const message = document.getElementById("reservation-message");
        const button = form.querySelector('button[type="submit"]');
        const user = getCurrentUser();

        if (!user || !localStorage.getItem("jwt_token")) {
            if (message) message.textContent = "Please log in before making a reservation.";
            window.location.hash = "#login";
            return;
        }

        const startTime = document.getElementById("reservation-start-time").value;
        const endTime = document.getElementById("reservation-end-time").value;

        if (startTime >= endTime) {
            if (message) message.textContent = "End time must be later than start time.";
            return;
        }

        const payload = {
            user_id: Number(user.id),
            venue_id: Number(document.getElementById("reservation-venue").value),
            reservation_date: document.getElementById("reservation-date").value,
            start_time: startTime,
            end_time: endTime,
            number_of_players: Number(document.getElementById("reservation-players").value)
        };

        if (!payload.venue_id || !payload.reservation_date || !payload.number_of_players) {
            if (message) message.textContent = "Please complete all reservation fields.";
            return;
        }

        try {
            button.disabled = true;
            button.textContent = "Submitting...";

            const response = await apiFetch(`${API_BASE_URL}/reservations`, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(payload)
            });
            const result = await response.json();

            if (!response.ok || result.status === "error") {
                throw new Error(result.message || "Could not create reservation.");
            }

            form.reset();
            if (message) message.textContent = "Reservation created successfully.";
            await loadReservations();
        } catch (error) {
            if (message) message.textContent = error.message;
        } finally {
            button.disabled = false;
            button.textContent = "Request Reservation";
        }
    });

    // =========================================
    // REVIEW FORM
    // =========================================

    app.addEventListener("submit", async function (event) {
        if (event.target.id !== "review-form") return;

        event.preventDefault();

        const form = event.target;
        const message = document.getElementById("review-message");
        const button = form.querySelector('button[type="submit"]');
        const rating = Number(document.getElementById("review-rating").value);
        const comment = document.getElementById("review-comment").value.trim();

        if (!currentVenueId) {
            if (message) message.textContent = "Could not identify the venue.";
            return;
        }

        if (!rating || rating < 1 || rating > 5 || !comment) {
            if (message) message.textContent = "Please select a rating and enter a comment.";
            return;
        }

        try {
            if (button) {
                button.disabled = true;
                button.textContent = "Sending...";
            }

            const response = await apiFetch(`${API_BASE_URL}/reviews`, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    venue_id: Number(currentVenueId),
                    rating: rating,
                    comment: comment
                })
            });
            const result = await response.json();

            if (!response.ok || result.status === "error") {
                throw new Error(result.message || "Could not submit review.");
            }

            form.reset();
            if (message) message.textContent = "Review submitted successfully.";
            await loadVenueReviews(currentVenueId);
        } catch (error) {
            if (message) message.textContent = error.message || "Could not submit review.";
        } finally {
            if (button) {
                button.disabled = false;
                button.textContent = "Pošalji recenziju";
            }
        }
    });

    // =========================================
    // NAVIGATION
    // =========================================

    function navigate() {
        const hash = window.location.hash.substring(1);
        const venueMatch = hash.match(/^venue-details-(\d+)$/);

        if (venueMatch) {
            currentVenueId = Number(venueMatch[1]);
            loadView("venue-details");

        } else if (views[hash]) {
            loadView(hash);

        } else {
            loadView("home");
        }
    }

    window.addEventListener("hashchange", navigate);
    if (!window.location.hash) {
        window.location.hash = "#home";
    } else {
        navigate();
    }
});
