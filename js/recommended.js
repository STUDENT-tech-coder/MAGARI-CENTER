(function () {
    const section = document.getElementById('recommended-section');
    const track   = document.getElementById('recommended-track');
    if (!section || !track) return;

    const WHATSAPP = '254793547661';

    function buildCard(car) {
        const wa = encodeURIComponent(
            `Hello Magari Center, I am interested in the ${car.name} (${car.year}) priced at Ksh ${car.price}`
        );
        const card = document.createElement('div');
        card.className = 'car-card featured-card';
        card.style.cursor = 'pointer';
        card.innerHTML = `
            <div class="car-image">
                <span class="badge-stock">In Stock</span>
                <span class="badge-year">${car.year}</span>
                <span class="badge-featured">✨ For You</span>
                <img src="${car.images[0]}" alt="${car.name}" loading="lazy">
            </div>
            <div class="car-info">
                <h3>${car.name}</h3>
                <p class="rec-reason">✨ ${car.reason || 'Recommended for you'}</p>
                <p class="condition">${car.condition}</p>
                <div class="specs">
                    <div><span class="spec-label">Engine</span><span class="spec-value">${car.engine || '—'}</span></div>
                    <div><span class="spec-label">Fuel Type</span><span class="spec-value">${car.fuel || '—'}</span></div>
                </div>
                <div class="price-row">
                    <span class="price">Ksh ${car.price}</span>
                    <a href="https://wa.me/${WHATSAPP}?text=${wa}" target="_blank"
                       rel="noopener noreferrer" class="contact-btn">📲 Contact</a>
                </div>
            </div>`;
        card.addEventListener('click', e => {
            if (!e.target.closest('.contact-btn')) {
                window.location.href = `car-detail.html?car=${car.id}`;
            }
        });
        return card;
    }

    fetch('api/recommendations.php')
        .then(r => r.json())
        .then(data => {
            // Guests, or users with nothing to recommend: section stays hidden
            if (!data.loggedIn || !data.cars || data.cars.length === 0) return;

            data.cars.forEach(car => track.appendChild(buildCard(car)));
            section.style.display = 'block';

            const prev = document.getElementById('recommended-prev');
            const next = document.getElementById('recommended-next');
            const step = () => {
                const c = track.querySelector('.featured-card');
                return c ? c.offsetWidth + 24 : 320;
            };
            prev.addEventListener('click', () => track.scrollBy({ left: -step(), behavior: 'smooth' }));
            next.addEventListener('click', () => track.scrollBy({ left:  step(), behavior: 'smooth' }));
        })
        .catch(() => {});
})();