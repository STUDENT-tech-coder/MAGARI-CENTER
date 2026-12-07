const params = new URLSearchParams(window.location.search);
const carId = parseInt(params.get("car"));

if (!isNaN(carId)) {
    fetch('api/track-visit.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'page=car-detail&car_id=' + carId
    });
}
fetch('api/get-cars.php')
    .then(response => response.json())
    .then(allCars => {
        const car = allCars.find(c => c.id === carId);

        if (!car) {
            document.body.innerHTML = `
                <div style="padding:100px; text-align:center;">
                    <h2>Car not found.</h2>
                    <a href="inventory.html" style="color:#d90429;">← Back to Vehicles</a>
                </div>`;
            return;
        }

        document.title = car.year + " " + car.name + " - Magari Center";
        document.getElementById("breadcrumb-name").textContent = car.year + " " + car.name;
        document.getElementById("detail-name").textContent = car.year + " " + car.name;
        document.getElementById("detail-price").textContent = "Ksh " + car.price;
        document.getElementById("detail-meta-body").textContent = car.bodyType || '';
        document.getElementById("detail-meta-condition").textContent = car.condition || '';

        document.getElementById("dsi-year").textContent = car.year;
        document.getElementById("dsi-mileage").textContent = car.mileage || '—';
        document.getElementById("dsi-fuel").textContent = car.fuel || '—';
        document.getElementById("dsi-transmission").textContent = car.transmission || '—';
        document.getElementById("dsi-engine").textContent = car.engine || '—';
        document.getElementById("dsi-condition").textContent = car.condition || '—';
        document.getElementById("dsi-body").textContent = car.bodyType || '—';
        document.getElementById("dsi-drive").textContent = car.drive || '—';

        const descEl = document.getElementById("detail-description");
        if (descEl && car.description) {
            descEl.textContent = car.description;
        }

        const waLink = `https://wa.me/254793547661?text=Hello%20Magari%20Center%2C%20I%20am%20interested%20in%20the%20${encodeURIComponent(car.name)}%20(${car.year})%20priced%20at%20Ksh%20${car.price}`;
        document.getElementById("seller-whatsapp").href = waLink;

        let currentIndex = 0;

        function loadImages() {
            const mainImg = document.getElementById("detail-main-img");
            const counter = document.getElementById("detail-counter");
            const strip = document.getElementById("detail-thumb-strip");

            if (!car.images || car.images.length === 0) {
                mainImg.src = "images/magaricenter.jpeg";
                counter.textContent = "1 / 1";
                return;
            }

            mainImg.src = car.images[0];
            counter.textContent = `1 / ${car.images.length}`;
            strip.innerHTML = "";

            car.images.forEach((src, i) => {
                const img = document.createElement("img");
                img.src = src;
                img.className = "detail-thumb" + (i === 0 ? " active-thumb" : "");
                img.onclick = () => {
                    currentIndex = i;
                    updateImage();
                };
                strip.appendChild(img);
            });
        }

        function updateImage() {
            const mainImg = document.getElementById("detail-main-img");

            mainImg.classList.add("fading");

            setTimeout(() => {
                mainImg.src = car.images[currentIndex];
                document.getElementById("detail-counter").textContent =
                    `${currentIndex + 1} / ${car.images.length}`;
                document.querySelectorAll(".detail-thumb").forEach((t, i) => {
                    t.classList.toggle("active-thumb", i === currentIndex);
                });
                mainImg.classList.remove("fading");
            }, 200);
        }

        window.prevImage = function () {
            if (currentIndex > 0) {
                currentIndex--;
                updateImage();
            }
        };

        window.nextImage = function () {
            if (currentIndex < car.images.length - 1) {
                currentIndex++;
                updateImage();
            }
        };

        loadImages();
    })
    .catch(error => {
        console.error('Error loading car details:', error);
        document.body.innerHTML = `
            <div style="padding:100px; text-align:center;">
                <h2>Error loading car details.</h2>
                <a href="inventory.html" style="color:#d90429;">← Back to Vehicles</a>
            </div>`;
    });

window.sendCarInquiry = function () {
    const name = document.getElementById("cf-name").value.trim();
    const phone = document.getElementById("cf-phone").value.trim();
    const email = document.getElementById("cf-email") ?
        document.getElementById("cf-email").value.trim() : '';
    const message = document.getElementById("cf-message").value.trim();

    if (!name || !message) {
        alert("Please fill in your name and message.");
        return;
    }

    const carName = document.getElementById("detail-name").textContent;

    const formData = new FormData();
    formData.append('car_id', carId);
    formData.append('name', name);
    formData.append('phone', phone);
    formData.append('email', email);
    formData.append('message', message);

    fetch('api/save-inquiry.php', {
        method: 'POST',
        body: formData
    }).catch(err => console.log('Inquiry save error:', err));

    const text = `Hello Magari Center!%0A%0A` +
        `Name: ${encodeURIComponent(name)}%0A` +
        (phone ? `Phone: ${encodeURIComponent(phone)}%0A` : '') +
        `Vehicle: ${encodeURIComponent(carName)}%0A` +
        `Message: ${encodeURIComponent(message)}`;

    window.open(`https://wa.me/254793547661?text=${text}`, "_blank");
};

window.switchTab = function (tab, btn) {
    document.querySelectorAll(".tab-content").forEach(t => t.classList.remove("active"));
    document.querySelectorAll(".tab-btn").forEach(b => b.classList.remove("active"));
    document.getElementById("tab-" + tab).classList.add("active");
    btn.classList.add("active");
};
// ── Track view time for recommendations ──
(function () {
    const carId = new URLSearchParams(window.location.search).get('car');
    if (!carId) return;

    const startTime = Date.now();
    let sent = false;

    function sendView() {
        if (sent) return;
        sent = true;
        const seconds = Math.round((Date.now() - startTime) / 1000);
        const data = new FormData();
        data.append('car_id', carId);
        data.append('duration', seconds);
        navigator.sendBeacon('api/track-view.php', data);
    }

    window.addEventListener('pagehide', sendView);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') sendView();
    });
})();

document.addEventListener('click', function (e) {
    const link = e.target.closest('#seller-whatsapp, .seller-btn.call');
    if (!link) return;
    const carId = new URLSearchParams(window.location.search).get('car');
    const data = new FormData();
    data.append('car_id', carId);
    data.append('type', link.id === 'seller-whatsapp' ? 'whatsapp' : 'call');
    navigator.sendBeacon('api/track-contact.php', data);
});
(function () {
    const id = new URLSearchParams(location.search).get('car');
    const link = document.getElementById('book-drive-link');
    if (id && link) link.href = 'index.html?car=' + encodeURIComponent(id) + '#book-test-drive';
})();