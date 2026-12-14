function getCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.content : '';
}

function csrfHeaders(headers) {
    var requestHeaders = Object.assign({}, headers || {});
    requestHeaders['X-CSRF-Token'] = getCsrfToken();
    return requestHeaders;
}

document.querySelectorAll('.menu-toggle').forEach(function (button) {
    button.addEventListener('click', function () {
        var isOpen = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', String(!isOpen));
        var nav = document.querySelector('.main-nav');
        if (nav) nav.classList.toggle('is-open', !isOpen);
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

document.querySelectorAll('[data-account-filters]').forEach(function (group) {
    group.querySelectorAll('[data-account-filter]').forEach(function (button) {
        button.addEventListener('click', function () {
            group.querySelectorAll('[data-account-filter]').forEach(function (filter) {
                filter.classList.toggle('selected', filter === button);
            });
            document.querySelectorAll('[data-account-appointment]').forEach(function (appointment) {
                appointment.hidden = appointment.dataset.appointmentGroup !== button.dataset.accountFilter;
            });
        });
    });

    var defaultFilter = group.querySelector('.selected');
    if (defaultFilter) {
        document.querySelectorAll('[data-account-appointment]').forEach(function (appointment) {
            appointment.hidden = appointment.dataset.appointmentGroup !== defaultFilter.dataset.accountFilter;
        });
    }
});

document.querySelectorAll('[data-cancel-appointment]').forEach(function (button) {
    button.addEventListener('click', async function () {
        if (!window.confirm('Bạn có chắc muốn hủy lịch hẹn này?')) return;

        var message = document.querySelector('[data-account-message]');
        button.disabled = true;
        if (message) message.textContent = 'Đang gửi yêu cầu hủy lịch...';
        try {
            var response = await fetch('?act=cancelAppointment', {
                method: 'POST',
                headers: csrfHeaders({ 'Accept': 'application/json', 'Content-Type': 'application/json' }),
                body: JSON.stringify({
                    appointment_id: button.dataset.cancelAppointment,
                    _csrf_token: getCsrfToken()
                })
            });
            var result = await response.json();
            if (!response.ok || result.success !== true) {
                throw new Error(result.message || 'Không thể hủy lịch.');
            }
            if (message) message.textContent = result.message || 'Đã hủy lịch.';
            window.setTimeout(function () { window.location.reload(); }, 350);
        } catch (error) {
            if (message) message.textContent = error.message || 'Không thể kết nối máy chủ.';
            button.disabled = false;
        }
    });
});

(function initializeBookingFlow() {
    var flow = document.querySelector('[data-booking-flow]');
    if (!flow) return;

    var message = flow.querySelector('[data-booking-message]');
    var stateKey = 'polyStyleBooking';
    var state = {};
    var catalog = { locations: [], services: [], staff: [] };

    function showMessage(text) {
        if (message) message.textContent = text || '';
    }

    function loadState() {
        var raw = window.sessionStorage.getItem(stateKey);
        if (!raw) return {};
        try {
            var parsed = JSON.parse(raw);
            return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
        } catch (error) {
            if (!(error instanceof SyntaxError)) throw error;
            window.sessionStorage.removeItem(stateKey);
            return {};
        }
    }

    function saveState() {
        window.sessionStorage.setItem(stateKey, JSON.stringify(state));
    }

    function money(value) {
        return new Intl.NumberFormat('vi-VN').format(Math.round(Number(value) || 0)) + 'đ';
    }

    function setText(selector, value) {
        var element = flow.querySelector(selector);
        if (element) element.textContent = value;
    }

    function selectedServices() {
        var byId = new Map(catalog.services.map(function (service) {
            return [Number(service.id), service];
        }));
        return (Array.isArray(state.service_ids) ? state.service_ids : [])
            .map(function (id) { return byId.get(Number(id)); })
            .filter(Boolean);
    }

    function updateSummary() {
        var location = catalog.locations.find(function (item) {
            return Number(item.id) === Number(state.location_id);
        });
        var services = selectedServices();
        var staff = state.staff || {};

        setText('[data-summary-location]', location ? location.name : 'Chọn chi nhánh');
        setText('[data-summary-address]', location ? location.address : '');
        setText('[data-summary-service]', services.length
            ? services.map(function (service) { return service.name; }).join(', ')
            : 'Chưa chọn dịch vụ');
        setText('[data-summary-barber]', staff.full_name || 'Chưa chọn thợ');
        setText('[data-summary-date]', state.appointment_date
            ? new Date(state.appointment_date + 'T12:00:00').toLocaleDateString('vi-VN')
            : 'Chưa chọn ngày');
        setText('[data-summary-time]', state.start_time
            ? state.start_time + (state.end_time ? ' – ' + state.end_time : '')
            : 'Chưa chọn giờ');
        setText('[data-summary-price]', money(services.reduce(function (sum, service) {
            return sum + Number(service.price || 0);
        }, 0)));
    }

    async function fetchJson(url, options) {
        var request = Object.assign({ headers: { 'Accept': 'application/json' } }, options || {});
        var method = String(request.method || 'GET').toUpperCase();
        if (['POST', 'PUT', 'PATCH', 'DELETE'].indexOf(method) !== -1) {
            request.headers = csrfHeaders(request.headers);
            if (typeof request.body === 'string') {
                var payload = JSON.parse(request.body);
                if (payload && typeof payload === 'object' && !Array.isArray(payload)) {
                    payload._csrf_token = getCsrfToken();
                    request.body = JSON.stringify(payload);
                }
            }
        }
        var response = await fetch(url, request);
        var result = await response.json();
        if (!response.ok || result.success !== true) {
            throw new Error(result.message || 'Không thể tải dữ liệu.');
        }
        return result.data;
    }

    function syncCatalogState() {
        var activeLocationIds = new Set(catalog.locations.map(function (item) { return Number(item.id); }));
        var serviceMap = new Map(catalog.services.map(function (item) { return [Number(item.id), item]; }));
        if (!activeLocationIds.has(Number(state.location_id))) state.location_id = null;
        state.service_ids = (Array.isArray(state.service_ids) ? state.service_ids : [])
            .map(Number)
            .filter(function (id, index, list) {
                return serviceMap.has(id) && list.indexOf(id) === index;
            });
        state.services = state.service_ids.map(function (id) {
            var service = serviceMap.get(id);
            return { id: Number(service.id), name: service.name, price: Number(service.price), duration_minutes: Number(service.duration_minutes) };
        });
        if (!catalog.staff.some(function (item) {
            return Number(item.staff_id) === Number(state.staff_id) && Number(item.location_id) === Number(state.location_id);
        })) {
            state.staff_id = null;
            state.staff = null;
        }
    }

    function setSelectedServiceButtons() {
        flow.querySelectorAll('[data-service-id]').forEach(function (button) {
            var selected = state.service_ids.indexOf(Number(button.dataset.serviceId)) !== -1;
            button.classList.toggle('selected', selected);
            button.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
    }

    function initializeServiceStep() {
        var locationSelect = flow.querySelector('[data-booking-location]');
        if (locationSelect) locationSelect.value = state.location_id ? String(state.location_id) : '';
        setSelectedServiceButtons();

        flow.querySelectorAll('[data-service-id]').forEach(function (button) {
            button.addEventListener('click', function () {
                var serviceId = Number(button.dataset.serviceId);
                var selected = state.service_ids.indexOf(serviceId);
                if (selected === -1) state.service_ids.push(serviceId);
                else state.service_ids.splice(selected, 1);
                state.staff_id = null;
                state.staff = null;
                state.appointment_date = null;
                state.start_time = null;
                state.end_time = null;
                saveState();
                setSelectedServiceButtons();
                updateSummary();
            });
        });

        if (locationSelect) {
            locationSelect.addEventListener('change', function () {
                state.location_id = locationSelect.value ? Number(locationSelect.value) : null;
                state.staff_id = null;
                state.staff = null;
                state.appointment_date = null;
                state.start_time = null;
                state.end_time = null;
                saveState();
                updateSummary();
            });
        }
    }

    async function renderStaffChoices() {
        var grid = flow.querySelector('[data-booking-staff]');
        if (!grid) return;
        grid.replaceChildren();

        if (!state.location_id || state.service_ids.length === 0) {
            var selectLocationMessage = document.createElement('p');
            selectLocationMessage.className = 'empty-state';
            selectLocationMessage.textContent = 'Quay lại bước trước để chọn chi nhánh và dịch vụ.';
            grid.appendChild(selectLocationMessage);
            return;
        }

        var staffUrl = flow.dataset.staffUrl;
        var eligibleByService;
        try {
            eligibleByService = await Promise.all(state.service_ids.map(function (serviceId) {
                var url = new URL(staffUrl, window.location.href);
                url.searchParams.set('location_id', String(state.location_id));
                url.searchParams.set('service_id', String(serviceId));
                return fetchJson(url.toString());
            }));
        } catch (error) {
            state.staff_id = null;
            state.staff = null;
            saveState();
            var failure = document.createElement('p');
            failure.className = 'empty-state';
            failure.textContent = error.message || 'Không thể tải danh sách nhân viên phù hợp.';
            grid.appendChild(failure);
            return;
        }

        var eligibleIds = new Set(eligibleByService[0].map(function (staff) { return Number(staff.staff_id); }));
        eligibleByService.slice(1).forEach(function (serviceStaff) {
            var serviceIds = new Set(serviceStaff.map(function (staff) { return Number(staff.staff_id); }));
            eligibleIds.forEach(function (staffId) {
                if (!serviceIds.has(staffId)) eligibleIds.delete(staffId);
            });
        });
        if (!eligibleIds.has(Number(state.staff_id))) {
            state.staff_id = null;
            state.staff = null;
        }
        var staffMap = new Map(catalog.staff.map(function (staff) { return [Number(staff.staff_id), staff]; }));
        var staffMembers = Array.from(eligibleIds)
            .map(function (staffId) { return staffMap.get(staffId); })
            .filter(function (staff) {
                return staff && Number(staff.location_id) === Number(state.location_id);
            });
        if (staffMembers.length === 0) {
            state.staff_id = null;
            state.staff = null;
            saveState();
            var empty = document.createElement('p');
            empty.className = 'empty-state';
            empty.textContent = 'Chi nhánh này hiện chưa có nhân viên đang hoạt động.';
            grid.appendChild(empty);
            return;
        }

        staffMembers.forEach(function (staff) {
            var card = document.createElement('button');
            card.type = 'button';
            card.className = 'booking-barber-card';
            card.dataset.staffId = String(staff.staff_id);
            card.setAttribute('aria-pressed', 'false');

            var radio = document.createElement('span');
            radio.className = 'barber-choice-radio';
            card.appendChild(radio);

            if (staff.avatar_url) {
                var image = document.createElement('img');
                image.src = staff.avatar_url;
                image.alt = staff.full_name;
                image.loading = 'lazy';
                card.appendChild(image);
            } else {
                var placeholder = document.createElement('span');
                placeholder.className = 'barber-avatar-placeholder';
                placeholder.textContent = 'POLY STYLE';
                card.appendChild(placeholder);
            }

            var name = document.createElement('strong');
            name.textContent = staff.full_name;
            card.appendChild(name);
            var title = document.createElement('small');
            title.textContent = staff.title + ' · ' + Number(staff.experience_years) + ' năm kinh nghiệm';
            card.appendChild(title);
            var choice = document.createElement('span');
            choice.className = 'barber-card-label';
            choice.textContent = 'Chọn thợ';
            card.appendChild(choice);
            card.classList.toggle('selected', Number(staff.staff_id) === Number(state.staff_id));
            choice.textContent = Number(staff.staff_id) === Number(state.staff_id) ? 'Đã chọn' : 'Chọn thợ';

            card.addEventListener('click', function () {
                state.staff_id = Number(staff.staff_id);
                state.staff = {
                    staff_id: Number(staff.staff_id),
                    full_name: staff.full_name,
                    location_id: Number(staff.location_id)
                };
                state.appointment_date = null;
                state.start_time = null;
                state.end_time = null;
                grid.querySelectorAll('.booking-barber-card').forEach(function (other) {
                    var selected = Number(other.dataset.staffId) === Number(staff.staff_id);
                    other.classList.toggle('selected', selected);
                    other.setAttribute('aria-pressed', selected ? 'true' : 'false');
                    var label = other.querySelector('.barber-card-label');
                    if (label) label.textContent = selected ? 'Đã chọn' : 'Chọn thợ';
                });
                saveState();
                updateSummary();
            });
            grid.appendChild(card);
        });
    }

    async function loadAvailability() {
        var grid = flow.querySelector('[data-time-grid]');
        if (!grid) return;
        grid.replaceChildren();
        if (!state.location_id || !state.staff_id || state.service_ids.length === 0 || !state.appointment_date) {
            var prompt = document.createElement('p');
            prompt.className = 'empty-state';
            prompt.textContent = 'Chọn chi nhánh, dịch vụ, nhân viên và ngày để xem lịch trống.';
            grid.appendChild(prompt);
            return;
        }

        var loading = document.createElement('p');
        loading.className = 'empty-state';
        loading.textContent = 'Đang tải khung giờ...';
        grid.appendChild(loading);
        var query = new URLSearchParams({
            location_id: String(state.location_id),
            staff_id: String(state.staff_id),
            appointment_date: state.appointment_date,
            service_ids: state.service_ids.join(',')
        });

        try {
            var result = await fetchJson(flow.dataset.availabilityUrl + '&' + query.toString());
            grid.replaceChildren();
            setText('[data-booking-duration]', 'Thời lượng: ' + result.total_duration + ' phút · ' + new Date(state.appointment_date + 'T12:00:00').toLocaleDateString('vi-VN'));
            setText('[data-time-reason]', result.reason || '');
            if (result.slots.length === 0) {
                var noSlots = document.createElement('p');
                noSlots.className = 'empty-state';
                noSlots.textContent = result.reason || 'Ngày này không còn khung giờ phù hợp.';
                grid.appendChild(noSlots);
                return;
            }

            result.slots.forEach(function (slot) {
                var choice = document.createElement('button');
                choice.type = 'button';
                choice.className = 'time-choice';
                choice.dataset.time = slot.start_time;
                choice.textContent = slot.label;
                var selected = state.start_time === slot.start_time;
                choice.classList.toggle('selected', selected);
                choice.setAttribute('aria-pressed', selected ? 'true' : 'false');
                choice.addEventListener('click', function () {
                    state.start_time = slot.start_time;
                    state.end_time = slot.end_time;
                    grid.querySelectorAll('.time-choice').forEach(function (other) {
                        var isSelected = other === choice;
                        other.classList.toggle('selected', isSelected);
                        other.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
                    });
                    saveState();
                    updateSummary();
                });
                grid.appendChild(choice);
            });
        } catch (error) {
            grid.replaceChildren();
            var failure = document.createElement('p');
            failure.className = 'empty-state';
            failure.textContent = error.message || 'Không thể tải khung giờ.';
            grid.appendChild(failure);
        }
    }

    function initializeTimeStep() {
        var dateChoices = Array.from(flow.querySelectorAll('.date-choice'));
        if (dateChoices.length === 0) return;
        var activeDate = dateChoices.some(function (button) { return button.dataset.date === state.appointment_date; })
            ? state.appointment_date
            : dateChoices[0].dataset.date;
        state.appointment_date = activeDate;
        dateChoices.forEach(function (button) {
            var selected = button.dataset.date === activeDate;
            button.classList.toggle('selected', selected);
            button.setAttribute('aria-pressed', selected ? 'true' : 'false');
            button.addEventListener('click', function () {
                state.appointment_date = button.dataset.date;
                state.start_time = null;
                state.end_time = null;
                dateChoices.forEach(function (other) {
                    var isSelected = other === button;
                    other.classList.toggle('selected', isSelected);
                    other.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
                });
                saveState();
                updateSummary();
                loadAvailability();
            });
        });
        saveState();
        loadAvailability();
    }

    function initializeConfirmation() {
        var form = flow.querySelector('[data-booking-submit]');
        if (!form) return;
        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (!state.location_id || !state.staff_id || state.service_ids.length === 0 || !state.appointment_date || !state.start_time) {
                showMessage('Vui lòng hoàn tất các bước chọn chi nhánh, dịch vụ, thợ, ngày và giờ.');
                return;
            }

            var payload = {
                location_id: Number(state.location_id),
                staff_id: Number(state.staff_id),
                service_ids: state.service_ids.map(Number),
                appointment_date: state.appointment_date,
                start_time: state.start_time
            };
            new FormData(form).forEach(function (value, key) {
                payload[key] = value;
            });
            var submit = form.querySelector('[type="submit"]');
            var status = form.querySelector('[data-booking-message]');
            if (submit) submit.disabled = true;
            if (status) status.textContent = 'Đang gửi yêu cầu...';

            try {
                var result = await fetchJson(flow.dataset.createBookingUrl, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                if (status) status.textContent = 'Đặt lịch thành công. Mã lịch hẹn: #' + result.appointment_id + '. Salon sẽ xác nhận lịch của bạn.';
                setText('[data-summary-price]', money(result.total_price));
                setText('[data-summary-total-label]', 'Tổng sau ưu đãi');
                form.classList.add('booking-complete');
                if (submit) submit.textContent = 'Đã gửi yêu cầu';
                window.sessionStorage.removeItem(stateKey);
            } catch (error) {
                if (status) status.textContent = error.message || 'Không thể gửi yêu cầu đặt lịch.';
                if (submit) submit.disabled = false;
            }
        });
    }

    async function initialize() {
        state = loadState();
        var query = new URLSearchParams(window.location.search);
        if (query.has('service_id') && flow.dataset.bookingStep === 'service') {
            var queryService = Number(query.get('service_id'));
            if (Number.isInteger(queryService) && queryService > 0) state.service_ids = [queryService];
        }
        if (query.has('location_id') && flow.dataset.bookingStep === 'service') {
            var queryLocation = Number(query.get('location_id'));
            if (Number.isInteger(queryLocation) && queryLocation > 0) state.location_id = queryLocation;
        }

        try {
            catalog = await fetchJson(flow.dataset.catalogUrl);
            syncCatalogState();
            if (flow.dataset.bookingStep === 'service') initializeServiceStep();
            if (flow.dataset.bookingStep === 'staff') await renderStaffChoices();
            if (flow.dataset.bookingStep === 'time') initializeTimeStep();
            if (flow.dataset.bookingStep === 'confirm') initializeConfirmation();
            saveState();
            updateSummary();
        } catch (error) {
            showMessage(error.message || 'Không thể tải danh mục hiện tại. Vui lòng thử lại.');
        }

        flow.querySelectorAll('[data-booking-next]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                var step = flow.dataset.bookingStep;
                var valid = step === 'service'
                    ? Boolean(state.location_id && state.service_ids.length)
                    : step === 'staff'
                        ? Boolean(state.staff_id)
                        : step === 'time'
                            ? Boolean(state.appointment_date && state.start_time)
                            : true;
                if (!valid) {
                    event.preventDefault();
                    showMessage(step === 'service'
                        ? 'Hãy chọn chi nhánh và ít nhất một dịch vụ.'
                        : step === 'staff'
                            ? 'Hãy chọn nhân viên trước khi tiếp tục.'
                            : 'Hãy chọn ngày và khung giờ còn trống.');
                    return;
                }
                saveState();
            });
        });
    }

    initialize();
})();
