document.querySelectorAll('[data-api-form]').forEach(function (form) {
    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            return;
        }

        var message = form.querySelector('[data-form-message]');
        var button = form.querySelector('button[type="submit"]');
        var fields = {};
        new FormData(form).forEach(function (value, key) {
            if (Object.prototype.hasOwnProperty.call(fields, key)) {
                if (!Array.isArray(fields[key])) fields[key] = [fields[key]];
                fields[key].push(value);
            } else {
                fields[key] = value;
            }
        });
        form.querySelectorAll('select[multiple]').forEach(function (select) {
            if (!Object.prototype.hasOwnProperty.call(fields, select.name)) fields[select.name] = [];
        });
        var method = form.dataset.method || 'POST';

        if (button) button.disabled = true;
        if (message) message.textContent = 'Đang lưu...';

        try {
            var response = await fetch(form.dataset.endpoint, {
                method: method,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(fields)
            });
            var result = await response.json();

            if (!response.ok || result.success !== true) {
                throw new Error(result.message || 'Không thể lưu dữ liệu.');
            }

            if (message) message.textContent = result.message || 'Đã lưu dữ liệu.';
            window.setTimeout(function () {
                window.location.reload();
            }, 350);
        } catch (error) {
            if (message) message.textContent = error.message || 'Không thể kết nối máy chủ.';
            if (button) button.disabled = false;
        }
    });
});
