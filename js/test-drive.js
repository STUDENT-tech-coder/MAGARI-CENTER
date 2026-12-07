(function () {
    const form = document.getElementById('td-form');
    if (!form) return;

    const carSel  = document.getElementById('td-car');
    const dateEl  = document.getElementById('td-date');
    const timeSel = document.getElementById('td-time');
    const msg     = document.getElementById('td-msg');
    const btn     = document.getElementById('td-submit');
    const WHATSAPP = '254793547661';

    function pad(n) { return String(n).padStart(2, '0'); }
    function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }

    // Date limits: today up to 60 days ahead
    const today = new Date();
    const max = new Date(); max.setDate(max.getDate() + 60);
    dateEl.min = ymd(today);
    dateEl.max = ymd(max);

    function showMsg(text, ok) {
        msg.textContent = text;
        msg.className = 'td-msg show ' + (ok ? 'ok' : 'err');
    }

    // Load cars (and preselect from ?car=ID)
    const wanted = new URLSearchParams(location.search).get('car');
    fetch('api/get-cars.php')
        .then(r => r.json())
        .then(cars => {
            carSel.innerHTML = '<option value="">Select a vehicle</option>';
            cars.forEach(c => {
                const o = document.createElement('option');
                o.value = c.id;
                o.textContent = c.year + ' ' + c.name + ' – Ksh ' + c.price;
                if (wanted && String(c.id) === wanted) o.selected = true;
                carSel.appendChild(o);
            });
        })
        .catch(() => { carSel.innerHTML = '<option value="">Could not load vehicles</option>'; });

    if (wanted) {
        setTimeout(() => document.getElementById('book-test-drive').scrollIntoView(), 400);
    }

    // Build time slots when a date is chosen
    dateEl.addEventListener('change', () => {
        timeSel.innerHTML = '';
        const parts = dateEl.value.split('-');
        if (parts.length !== 3) { timeSel.disabled = true; return; }
        const d = new Date(parts[0], parts[1] - 1, parts[2]);
        const dow = d.getDay(); // 0 = Sunday

        if (dow === 0) {
            timeSel.disabled = true;
            timeSel.innerHTML = '<option value="">Closed on Sundays</option>';
            showMsg('We are closed on Sundays. Please pick another day.', false);
            return;
        }
        msg.className = 'td-msg';

        const last = dow === 6 ? 15 : 17;
        const isToday = ymd(d) === ymd(new Date());
        const nowHour = new Date().getHours();
        timeSel.innerHTML = '<option value="">Choose a time</option>';
        let count = 0;
        for (let h = 8; h <= last; h++) {
            if (isToday && h <= nowHour) continue;
            const label = (h > 12 ? h - 12 : h) + ':00 ' + (h >= 12 ? 'PM' : 'AM');
            const o = document.createElement('option');
            o.value = pad(h) + ':00';
            o.textContent = label;
            timeSel.appendChild(o);
            count++;
        }
        if (count === 0) {
            timeSel.innerHTML = '<option value="">No slots left today</option>';
            timeSel.disabled = true;
        } else {
            timeSel.disabled = false;
        }
    });

    form.addEventListener('submit', e => {
        e.preventDefault();

        if (!form.name.value.trim() || !form.phone.value.trim() || !carSel.value || !dateEl.value || !timeSel.value) {
            showMsg('Please fill in your name, phone, vehicle, date and time.', false);
            return;
        }

        btn.disabled = true;
        btn.textContent = 'Booking...';

        const data = new FormData(form);
        fetch('api/book-test-drive.php', { method: 'POST', body: data })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    const car = carSel.options[carSel.selectedIndex].text;
                    const text = 'Hello Magari Center, I have booked a test drive (Ref #' + res.ref + ') for the ' +
                        car + ' on ' + dateEl.value + ' at ' + timeSel.value + '. My name is ' + form.name.value.trim() + '.';
                    showMsg('Booked! Your reference is #' + res.ref + '. We will confirm shortly.', true);
                    msg.insertAdjacentHTML('beforeend',
                        ' <a href="https://wa.me/' + WHATSAPP + '?text=' + encodeURIComponent(text) +
                        '" target="_blank" rel="noopener noreferrer">Confirm on WhatsApp</a>');
                    form.reset();
                    timeSel.innerHTML = '<option value="">Choose a date first</option>';
                    timeSel.disabled = true;
                } else {
                    showMsg(res.error || 'Could not complete your booking.', false);
                }
            })
            .catch(() => showMsg('Network error. Please try again.', false))
            .finally(() => { btn.disabled = false; btn.textContent = 'Book My Test Drive'; });
    });
})();