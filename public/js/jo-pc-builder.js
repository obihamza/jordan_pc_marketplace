function joPcBuilder(opts) {
    var $ = function (id) { return document.getElementById(id); };
    var form = $('pcForm'), submit = $('pcSubmit');
    var token = document.querySelector('meta[name="csrf-token"]').content;

    function show(which) {
        ['pcEmpty', 'pcLoading', 'pcResult'].forEach(function (id) {
            $(id).classList.toggle('d-none', id !== which);
        });
        $('pcError').classList.add('d-none');
    }

    function fail(message) {
        show('pcEmpty');
        var box = $('pcError');
        box.textContent = message;
        box.classList.remove('d-none');
    }

    function money(n) { return Number(n).toFixed(2) + ' JOD'; }

    function el(tag, cls, text) {
        var e = document.createElement(tag);
        if (cls) e.className = cls;
        if (text !== undefined) e.textContent = text;
        return e;
    }

    function notice(list, cls, icon) {
        if (!list || !list.length) return;
        var box = el('div', 'alert ' + cls + ' py-2 small');
        list.forEach(function (t) {
            var row = el('div');
            row.appendChild(el('i', 'bi ' + icon + ' me-1'));
            row.appendChild(document.createTextNode(t));
            box.appendChild(row);
        });
        $('pcNotices').appendChild(box);
    }

    function render(data) {
        $('pcSummary').textContent = data.summary || '';
        $('pcBudgetOut').textContent = money(data.budget);
        $('pcTotal').textContent = money(data.total);
        $('pcLeft').textContent = data.remaining >= 0 ? money(data.remaining) : '-' + money(Math.abs(data.remaining));

        var pct = Math.min(100, Math.round(data.total / data.budget * 100));
        var bar = $('pcBar');
        bar.style.width = pct + '%';
        bar.className = 'progress-bar' + (data.total > data.budget ? ' bg-danger' : '');

        $('pcNotices').textContent = '';
        notice(data.warnings, 'alert-warning', 'bi-exclamation-triangle');
        notice(data.missing.map(function (m) { return 'Not in stock: ' + m; }), 'alert-secondary', 'bi-info-circle');

        var list = $('pcParts');
        list.textContent = '';

        data.parts.forEach(function (part) {
            var p = part.product;
            var card = el('div', 'card jo-pcb-part');
            var body = el('div', 'card-body d-flex gap-3 align-items-center');

            var pic = el('div', 'jo-pcb-pic');
            if (p.image) {
                var img = document.createElement('img');
                img.src = p.image;
                img.alt = '';
                img.loading = 'lazy';
                pic.appendChild(img);
            } else {
                pic.appendChild(el('i', 'bi bi-cpu text-muted'));
            }

            var info = el('div', 'flex-grow-1');
            info.appendChild(el('div', 'small text-muted text-uppercase fw-semibold', part.label));

            var title = el('a', 'fw-semibold text-decoration-none', p.name);
            title.href = p.url;
            info.appendChild(title);

            var meta = el('div', 'small text-muted', (p.brand ? p.brand + ' · ' : '') + p.condition.charAt(0).toUpperCase() + p.condition.slice(1));
            info.appendChild(meta);
            if (part.reason) info.appendChild(el('div', 'small mt-1', part.reason));

            var price = el('div', 'fw-bold text-nowrap', money(p.price));

            body.appendChild(pic);
            body.appendChild(info);
            body.appendChild(price);
            card.appendChild(body);
            list.appendChild(card);
        });

        var cartForm = $('pcCartForm');
        if (cartForm) {
            cartForm.querySelectorAll('input[name="product_ids[]"]').forEach(function (i) { i.remove(); });
            data.parts.forEach(function (part) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'product_ids[]';
                input.value = part.product.id;
                cartForm.appendChild(input);
            });
        }

        show('pcResult');
        $('pcResult').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        var fd = new FormData(form);
        var body = {
            budget: fd.get('budget'),
            use: fd.get('use'),
            condition: fd.get('condition'),
            cpu_brand: fd.get('cpu_brand'),
            gpu_brand: fd.get('gpu_brand'),
            priorities: fd.getAll('priorities[]'),
            notes: fd.get('notes')
        };

        submit.disabled = true;
        show('pcLoading');

        fetch(opts.endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify(body)
        }).then(function (res) {
            return res.json().then(function (data) { return { status: res.status, data: data }; });
        }).then(function (r) {
            if (r.status === 429) return fail('Too many requests. Please wait a minute and try again.');
            if (r.status === 422 && r.data.errors) return fail(Object.values(r.data.errors)[0][0]);
            if (!r.data.ok) return fail(r.data.message || 'Something went wrong. Please try again.');
            render(r.data);
        }).catch(function () {
            fail('Could not reach the server. Please check your connection and try again.');
        }).finally(function () {
            submit.disabled = false;
        });
    });

    $('pcAgain').addEventListener('click', function () {
        form.requestSubmit();
    });
}
