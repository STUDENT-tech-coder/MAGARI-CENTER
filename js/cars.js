function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
    ));
}
let cars = [];
let filteredCars = [];

const CARDS_PER_PAGE = 12;
let currentPage = 1;

const grid = document.getElementById("car-grid");
const pagination = document.getElementById("pagination");

fetch('api/get-cars.php')
    .then(response => response.json())
    .then(data => {
        cars = data;
        filteredCars = cars;
        if (grid) renderCars();
    })
    .catch(error => {
        console.error('Error loading cars:', error);
        if (grid) {
            grid.innerHTML = '<p style="text-align:center;padding:40px;color:#999;grid-column:1/-1;">Unable to load vehicles. Please refresh the page.</p>';
        }
    });

function renderCars() {
    if (!grid) return;
    grid.innerHTML = "";

    const start = (currentPage - 1) * CARDS_PER_PAGE;
    const pageCars = filteredCars.slice(start, start + CARDS_PER_PAGE);

    if (pageCars.length === 0) {
        grid.innerHTML = '<p style="text-align:center;padding:40px;color:#999;grid-column:1/-1;">No vehicles match your search.</p>';
        if (pagination) pagination.innerHTML = "";
        return;
    }

    pageCars.forEach(car => {
        const card = document.createElement("div");
        card.className = "car-card";
        card.style.cursor = "pointer";

        card.innerHTML = `
            <div class="car-image">
                <span class="badge-stock">In Stock</span>
                <span class="badge-year">${car.year}</span>
                <img src="${car.images[0]}" alt="${car.name}" loading="lazy">
            </div>
            <div class="car-info">
                <h3>${car.name}</h3>
                <p class="condition">${car.condition}</p>
                <div class="specs">
                    <div>
                        <span class="spec-label">Engine</span>
                        <span class="spec-value">${car.engine}</span>
                    </div>
                    <div>
                        <span class="spec-label">Fuel Type</span>
                        <span class="spec-value">${car.fuel}</span>
                    </div>
                </div>
                <div class="price-row">
                    <span class="price">Ksh ${car.price}</span>
                    <a href="https://wa.me/254793547661?text=Hello%20Magari%20Center%2C%20I%20am%20interested%20in%20the%20${encodeURIComponent(car.name)}%20(${car.year})%20priced%20at%20Ksh%20${car.price}"
                       target="_blank" rel="noopener noreferrer" class="contact-btn">📲 Contact</a>
                </div>
            </div>
        `;

        card.addEventListener("click", (e) => {
            if (!e.target.closest(".contact-btn")) {
                window.location.href = `car-detail.html?car=${car.id}`;
            }
        });

        grid.appendChild(card);
    });

    renderPagination();
}

function renderPagination() {
    if (!pagination) return;
    const totalPages = Math.ceil(filteredCars.length / CARDS_PER_PAGE);
    pagination.innerHTML = "";
    if (totalPages <= 1) return;

    const go = (page) => {
        currentPage = page;
        renderCars();
        grid.scrollIntoView();
    };

    const prev = document.createElement("button");
    prev.textContent = "← Prev";
    prev.className = "page-btn" + (currentPage === 1 ? " disabled" : "");
    prev.disabled = currentPage === 1;
    prev.onclick = () => go(currentPage - 1);
    pagination.appendChild(prev);

    for (let i = 1; i <= totalPages; i++) {
        const btn = document.createElement("button");
        btn.textContent = i;
        btn.className = "page-btn" + (i === currentPage ? " active" : "");
        btn.onclick = () => go(i);
        pagination.appendChild(btn);
    }

    const next = document.createElement("button");
    next.textContent = "Next →";
    next.className = "page-btn" + (currentPage === totalPages ? " disabled" : "");
    next.disabled = currentPage === totalPages;
    next.onclick = () => go(currentPage + 1);
    pagination.appendChild(next);
}

// ── SEARCH & FILTERS ──
(function () {
    const btn = document.getElementById('search-btn');
    if (!btn) return;

    function applyFilters() {
        const text  = document.getElementById('search-text').value.trim().toLowerCase();
        const body  = document.getElementById('filter-body').value;
        const fuel  = document.getElementById('filter-fuel').value;
        const price = parseFloat(document.getElementById('filter-price').value) || 0;

        filteredCars = cars.filter(c => {
            const p = parseFloat(String(c.price).replace(/,/g, ''));
            return (!text  || c.name.toLowerCase().includes(text))
                && (!body  || c.bodyType === body)
                && (!fuel  || c.fuel === fuel)
                && (!price || p <= price);
        });

        currentPage = 1;
        renderCars();

        // Save search (server only stores it for logged-in users)
        const data = new FormData();
        data.append('query', text);
        data.append('filters', JSON.stringify({ body, fuel, price }));
        data.append('results', filteredCars.length);
        navigator.sendBeacon('api/track-search.php', data);
    }

    btn.addEventListener('click', applyFilters);
    document.getElementById('search-text').addEventListener('keydown', e => {
        if (e.key === 'Enter') applyFilters();
    });
    document.getElementById('search-clear').addEventListener('click', () => {
        document.getElementById('search-form').reset();
        filteredCars = cars;
        currentPage = 1;
        renderCars();
    });
})();