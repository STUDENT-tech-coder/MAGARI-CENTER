(function () {
    const WHATSAPP = '254793547661';

    function buildCard(car) {
        const img = car.images && car.images.length ? car.images[0] : 'images/magaricenter.jpeg';
        const waText = encodeURIComponent(
            `Hello Magari Center, I am interested in the ${car.name} (${car.year}) priced at Ksh ${car.price}`
        );

        const card = document.createElement('div');
        card.className = 'car-card featured-card';
        card.style.cursor = 'pointer';

        card.innerHTML = `
            <div class="car-image">
                <span class="badge-stock">In Stock</span>
                <span class="badge-year">${car.year}</span>
                <span class="badge-featured">⭐ Featured</span>
                <img src="${img}" alt="${car.name}" loading="lazy">
            </div>
            <div class="car-info">
                <h3>${car.name}</h3>
                <p class="condition">${car.condition}</p>
                <div class="specs">
                    <div>
                        <span class="spec-label">Engine</span>
                        <span class="spec-value">${car.engine || '—'}</span>
                    </div>
                    <div>
                        <span class="spec-label">Fuel Type</span>
                        <span class="spec-value">${car.fuel || '—'}</span>
                    </div>
                </div>
                <div class="price-row">
                    <span class="price">Ksh ${car.price}</span>
                    <a href="https://wa.me/${WHATSAPP}?text=${waText}"
                       target="_blank"
                       class="contact-btn"
                       onclick="event.stopPropagation()">📲 Contact</a>
                </div>
            </div>
        `;

        card.addEventListener('click', function (e) {
            if (!e.target.closest('.contact-btn')) {
                window.location.href = `car-detail.html?car=${car.id}`;
            }
        });

        return card;
    }

    function initFeatured(cars) {
        const featured = cars.filter(c => c.is_featured);
        const section  = document.getElementById('featured-section');

        if (!section) return;

        // Hide section if fewer than 3 featured cars
        if (featured.length < 3) {
            section.style.display = 'none';
            return;
        }

        const track = document.getElementById('featured-track');
        track.innerHTML = '';

        featured.forEach(car => track.appendChild(buildCard(car)));

        // Arrow scroll
        const btnPrev = document.getElementById('featured-prev');
        const btnNext = document.getElementById('featured-next');

        function getScrollAmount() {
            const card = track.querySelector('.featured-card');
            return card ? card.offsetWidth + 24 : 320;
        }

        btnPrev.addEventListener('click', function () {
            track.scrollBy({ left: -getScrollAmount(), behavior: 'smooth' });
        });

        btnNext.addEventListener('click', function () {
            track.scrollBy({ left: getScrollAmount(), behavior: 'smooth' });
        });

        // Show/hide arrows based on scroll position
        function updateArrows() {
            btnPrev.style.opacity = track.scrollLeft <= 10 ? '0.3' : '1';
            btnNext.style.opacity =
                track.scrollLeft + track.offsetWidth >= track.scrollWidth - 10
                    ? '0.3' : '1';
        }

        track.addEventListener('scroll', updateArrows, { passive: true });
        updateArrows();
    }

    // Re-use data already fetched by cars.js if available,
    // otherwise fetch independently
    function waitForCars() {
        if (typeof cars !== 'undefined' && cars.length > 0) {
            initFeatured(cars);
        } else {
            fetch('/PRACTICE/api/get-cars.php')
                .then(r => r.json())
                .then(initFeatured)
                .catch(function (err) {
                    console.error('Featured cars fetch error:', err);
                    const section = document.getElementById('featured-section');
                    if (section) section.style.display = 'none';
                });
        }
    }

    // Wait a tick so cars.js fetch has time to populate the global
    setTimeout(waitForCars, 300);
})();