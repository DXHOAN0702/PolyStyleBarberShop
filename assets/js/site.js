document.querySelectorAll('.menu-toggle').forEach(function (button) {
    button.addEventListener('click', function () {
        var isOpen = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', String(!isOpen));
        document.querySelector('.main-nav').classList.toggle('is-open', !isOpen);
    });
});

document.querySelectorAll('[data-filter-group]').forEach(function (group) {
    group.querySelectorAll('.filter-button').forEach(function (button) {
        button.addEventListener('click', function () {
            group.querySelectorAll('.filter-button').forEach(function (filter) {
                filter.classList.remove('selected');
            });
            button.classList.add('selected');
            var value = button.dataset.filter;
            var grid = group.parentElement.querySelector('.service-grid, .style-grid');
            if (!grid) return;
            grid.querySelectorAll('.filter-item').forEach(function (item) {
                item.hidden = value !== 'all' && item.dataset.category !== value;
            });
        });
    });
});

document.querySelectorAll('.branch-option').forEach(function (button) {
    button.addEventListener('click', function () {
        document.querySelectorAll('.branch-option').forEach(function (option) {
            option.classList.remove('selected');
        });
        document.querySelectorAll('.branch-panel').forEach(function (panel) {
            panel.classList.remove('is-active');
        });
        button.classList.add('selected');
        var panel = document.querySelector('[data-branch-panel="' + button.dataset.branch + '"]');
        if (panel) panel.classList.add('is-active');
    });
});

document.querySelectorAll('.booking-option').forEach(function (button) {
    button.addEventListener('click', function () {
        document.querySelectorAll('.booking-option').forEach(function (option) {
            option.classList.remove('selected');
        });
        button.classList.add('selected');
        var service = document.querySelector('[data-summary-service]');
        var price = document.querySelector('[data-summary-price]');
        if (service) service.textContent = button.dataset.name;
        if (price) price.textContent = button.dataset.price;
    });
});

document.querySelectorAll('.booking-barber-card').forEach(function (button) {
    button.addEventListener('click', function () {
        document.querySelectorAll('.booking-barber-card').forEach(function (card) {
            card.classList.remove('selected');
            var label = card.querySelector('.barber-card-label');
            if (label) label.textContent = 'Chọn barber';
        });
        button.classList.add('selected');
        var label = button.querySelector('.barber-card-label');
        if (label) label.textContent = 'Đã chọn';
        var barber = document.querySelector('[data-summary-barber]');
        if (barber) barber.textContent = button.dataset.barber;
    });
});

document.querySelectorAll('.date-choice').forEach(function (button) {
    button.addEventListener('click', function () {
        document.querySelectorAll('.date-choice').forEach(function (date) {
            date.classList.remove('selected');
        });
        button.classList.add('selected');
        var summaryDate = document.querySelector('[data-summary-date]');
        if (summaryDate) summaryDate.textContent = button.dataset.date;
    });
});

document.querySelectorAll('.time-choice:not(:disabled)').forEach(function (button) {
    button.addEventListener('click', function () {
        document.querySelectorAll('.time-choice').forEach(function (time) {
            time.classList.remove('selected');
        });
        button.classList.add('selected');
        var summaryTime = document.querySelector('[data-summary-time]');
        if (summaryTime) summaryTime.textContent = button.dataset.time + ' – ' + (button.dataset.time === '10:00' ? '10:30' : button.dataset.time);
    });
});

document.querySelectorAll('.appointment-tabs button').forEach(function (button) {
    button.addEventListener('click', function () {
        document.querySelectorAll('.appointment-tabs button').forEach(function (tab) {
            tab.classList.remove('selected');
        });
        button.classList.add('selected');
    });
});
