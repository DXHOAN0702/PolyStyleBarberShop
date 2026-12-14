function getCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.content : '';
}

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
            if (value instanceof File) return;

            if (Object.prototype.hasOwnProperty.call(fields, key)) {
                if (!Array.isArray(fields[key])) fields[key] = [fields[key]];
                fields[key].push(value);
            } else {
                fields[key] = value;
            }
        });
        fields._csrf_token = getCsrfToken();
        form.querySelectorAll('select[multiple]').forEach(function (select) {
            fields[select.name] = Array.from(select.selectedOptions).map(function (option) {
                return option.value;
            });
        });
        var method = form.dataset.method || 'POST';
        var selectedFiles = Array.from(form.querySelectorAll('input[type="file"]'))
            .filter(function (input) { return input.files && input.files.length > 0; });

        if (button) button.disabled = true;
        if (message) message.textContent = 'Đang lưu...';

        try {
            var request = {
                method: method,
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-Token': getCsrfToken()
                }
            };
            if (selectedFiles.length > 0) {
                var body = new FormData();
                Object.keys(fields).forEach(function (key) {
                    var value = fields[key];
                    if (Array.isArray(value)) {
                        value.forEach(function (item) { body.append(key + '[]', String(item)); });
                    } else {
                        body.append(key, String(value));
                    }
                });
                selectedFiles.forEach(function (input) {
                    body.append(input.name, input.files[0]);
                });
                if (method !== 'POST') body.append('_method', method);
                request.method = 'POST';
                request.body = body;
            } else {
                request.headers['Content-Type'] = 'application/json';
                request.body = JSON.stringify(fields);
            }

            var response = await fetch(form.dataset.endpoint, request);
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

document.querySelectorAll('[data-image-upload]').forEach(function (input) {
    var control = input.closest('[data-image-control]');
    var preview = control ? control.querySelector('[data-image-preview]') : null;
    if (!preview) return;

    var originalSource = preview.dataset.originalSrc || '';
    var objectUrl = null;
    input.addEventListener('change', function () {
        if (objectUrl !== null) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }

        var file = input.files && input.files[0];
        if (!file) {
            preview.hidden = originalSource === '';
            if (originalSource === '') preview.removeAttribute('src');
            else preview.src = originalSource;
            return;
        }

        objectUrl = URL.createObjectURL(file);
        preview.src = objectUrl;
        preview.hidden = false;
    });
});
