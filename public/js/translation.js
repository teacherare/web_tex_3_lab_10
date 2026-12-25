document.querySelectorAll('[data-translation-url]').forEach(panel => {
    const form = panel.closest('form');
    if (!form) return;

    const fields = panel.dataset.translationFields.split(',').map(f => f.trim());
    const buttons = panel.querySelectorAll('[data-translate-source]');
    const status = panel.querySelector('[data-translation-status]');

    const category = form.elements.namedItem('category');
    const excluded = () => category && panel.dataset.translationExcludeCategory &&
        category.value === panel.dataset.translationExcludeCategory;
    let busy = false;
    const sync = () => {
        buttons.forEach(b => b.disabled = busy || Boolean(excluded()));
        if (excluded()) status.textContent = panel.dataset.msgExcluded;
        else if (status.textContent === panel.dataset.msgExcluded) status.textContent = '';
    };
    category?.addEventListener('change', sync);
    sync();

    const input = (field, lang) => form.elements.namedItem(
        lang === 'en' ? field : `translations[${lang}][${field}]`
    );

    buttons.forEach(button => button.addEventListener('click', async () => {
        if (busy || excluded()) return;
        const activeCategory = category?.value;
        const source = button.dataset.translateSource;
        const target = source === 'en' ? 'uz' : 'en';
        const pairs = fields.map(field => ({
            from: input(field, source),
            to: input(field, target),
        })).filter(pair => pair.from && pair.to && pair.from.value.trim());

        if (!pairs.length) {
            status.textContent = panel.dataset.msgEmpty;
            return;
        }

        if (pairs.some(pair => pair.to.value.trim()) &&
            !window.confirm(panel.dataset.msgConfirm)) return;

        const snapshot = pairs.map(pair => ({
            from: pair.from.value,
            to: pair.to.value,
        }));
        busy = true;
        sync();
        status.textContent = panel.dataset.msgLoading;

        try {
            const response = await fetch(panel.dataset.translationUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': form.elements.namedItem('_token').value,
                },
                body: JSON.stringify({
                    source, target, texts: snapshot.map(item => item.from),
                }),
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || panel.dataset.msgFailed);
            if (!Array.isArray(data.translations) || data.translations.length !== pairs.length ||
                !data.translations.every(value => typeof value === 'string')) {
                throw new Error(panel.dataset.msgInvalid);
            }
            if (excluded() || activeCategory !== category?.value || pairs.some((pair, i) => pair.from.value !== snapshot[i].from ||
                pair.to.value !== snapshot[i].to)) {
                throw new Error(panel.dataset.msgChanged);
            }
            pairs.forEach((pair, i) => pair.to.value = data.translations[i]);
            status.textContent = panel.dataset.msgReview;
        } catch (error) {
            status.textContent = panel.dataset.msgFailed + ' ' + error.message;
        } finally {
            busy = false;
            sync();
        }
    }));
});
