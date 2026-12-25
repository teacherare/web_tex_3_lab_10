(() => {
    const form = document.getElementById('online-book-form');
    const url = form.elements.namedItem('book_url');
    const extract = document.getElementById('extract-book');
    const status = document.getElementById('book-status');
    const results = document.getElementById('book-results');
    const apply = document.getElementById('apply-book');
    const fields = [...results.querySelectorAll('[data-book-field]')];
    const suggested = document.getElementById('suggested-cover');
    const accept = document.getElementById('accept-cover');
    const upload = form.elements.namedItem('cover_image');
    const manual = document.getElementById('manual-cover');
    let previewFile = null;
    let pending = null;

    const resetPreview = () => {
        pending?.abort();
        pending = null;
        extract.disabled = false;
        results.hidden = true;
        suggested.hidden = true;
        suggested.querySelector('img').removeAttribute('src');
        previewFile = null;
        accept.checked = false;
        status.textContent = '';
    };

    url.addEventListener('input', resetPreview);
    url.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            extract.click();
        }
    });

    upload.addEventListener('change', () => {
        if (manual.src) URL.revokeObjectURL(manual.src);
        manual.removeAttribute('src');
        manual.hidden = true;
        accept.checked = false;
        const file = upload.files[0];
        if (file && (file.size > 2097152 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type))) {
            upload.value = '';
            upload.setCustomValidity(form.dataset.invalid);
            upload.reportValidity();
            upload.setCustomValidity('');
        } else if (file) {
            manual.src = URL.createObjectURL(file);
            manual.hidden = false;
        }
        accept.disabled = upload.files.length > 0;
    });

    form.addEventListener('formdata', event => {
        if (accept.checked && previewFile && !upload.files.length) {
            event.formData.set('cover_image', previewFile);
        }
    });

    extract.addEventListener('click', async () => {
        if (!url.reportValidity()) return;
        resetPreview();
        const request = new AbortController();
        pending = request;
        extract.disabled = true;
        status.textContent = form.dataset.loading;

        try {
            const response = await fetch(form.dataset.extractUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.elements.namedItem('_token').value,
                },
                signal: request.signal,
                body: JSON.stringify({book_url: url.value.trim()}),
            });
            const payload = await response.json();
            if (pending !== request) return;
            if (!response.ok) {
                status.textContent = payload.message || form.dataset.error;
                return;
            }

            const data = payload.data;
            fields.forEach(box => {
                const key = box.dataset.bookField;
                const value = typeof data[key] === 'string' ? data[key].trim() : '';
                const row = box.closest('label');
                row.hidden = !value;
                row.querySelector('span').textContent = value;
                box.checked = Boolean(value && !form.elements.namedItem(key).value.trim());
            });
            results.hidden = fields.every(box => box.closest('label').hidden);
            apply.disabled = !fields.some(box => box.checked);

            if (data.cover_preview) {
                const [header, content] = data.cover_preview.split(',');
                const mime = header.slice(5, -7);
                const bytes = Uint8Array.from(atob(content), char => char.charCodeAt(0));
                previewFile = new File([bytes], 'cover.' + mime.split('/')[1], {type: mime});
                suggested.querySelector('img').src = data.cover_preview;
                suggested.hidden = false;
                accept.disabled = upload.files.length > 0;
            }
            status.textContent = [
                data.ai_unavailable ? form.dataset.unavailable : '',
                results.hidden ? form.dataset.missing : '',
                previewFile ? '' : form.dataset.noCover,
            ].filter(Boolean).join(' ');
        } catch (error) {
            if (pending === request) status.textContent = form.dataset.error;
        } finally {
            if (pending === request) {
                pending = null;
                extract.disabled = false;
            }
        }
    });

    results.addEventListener('change', () => {
        apply.disabled = !fields.some(box => box.checked);
    });

    apply.addEventListener('click', () => {
        const selected = fields.filter(box => box.checked);
        const target = box => form.elements.namedItem(box.dataset.bookField);
        if (selected.some(box => target(box).value.trim()) && !window.confirm(form.dataset.confirm)) return;

        selected.forEach(box => {
            target(box).value = box.closest('label').querySelector('span').textContent;
        });
        results.hidden = true;
        status.textContent = form.dataset.review;
    });
})();
