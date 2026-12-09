// The controller selects the mode; valid forms submit to Laravel.
(() => {
    const page = document.querySelector('[data-trip-page]');
    if (!page) return;
    const form = page.querySelector('[data-trip-form]');
    const mode = page.dataset.mode;
    const feedback = page.querySelector('[data-feedback]');
    const showFeedback = text => { feedback.textContent = text; feedback.hidden = false; };
    form.querySelectorAll('input, select, textarea').forEach(field => { field.disabled = mode === 'view'; });
    const locationSelect = form.elements.location_id;
    const newLocation = page.querySelector('[data-new-location]');
    if (newLocation) {
        const syncLocationFields = () => {
            const creatingLocation = locationSelect.value === 'new';
            newLocation.hidden = !creatingLocation;
            newLocation.disabled = !creatingLocation;
            newLocation.querySelectorAll('input').forEach(input => { input.required = creatingLocation; });
        };
        locationSelect.addEventListener('change', syncLocationFields);
        syncLocationFields();
    }
    if (mode !== 'view' && locationSelect) {
        const locationName = page.querySelector('#trip-location-name');
        const locationLabels = page.querySelectorAll('[data-display="location"]');

        const syncLocationPreview = () => {
            let name = '';

            if (locationSelect.value === 'new') {
                name = locationName?.value.trim() ?? '';
            } else if (locationSelect.value) {
                name = locationSelect.selectedOptions[0]?.textContent.trim() ?? '';
            }

            locationLabels.forEach(label => {
                label.textContent = name || 'Lieu à préciser';
            });
        };

        locationSelect.addEventListener('change', syncLocationPreview);
        locationName?.addEventListener('input', syncLocationPreview);
        syncLocationPreview();
    }
    if (mode !== 'view') {
        const picker = page.querySelector('[data-tag-picker]');
        const pickerToggle = picker.querySelector('summary');
        const selection = page.querySelector('[data-tag-summary]');
        const choices = [...page.querySelectorAll('[data-tag-choice]')];
        const search = page.querySelector('#trip-tag-search');
        const count = page.querySelector('[data-tag-count]');
        const newTags = page.querySelector('#trip-new-tags');
        const preview = page.querySelector('[data-new-tag-preview]');
        const status = page.querySelector('[data-new-tag-status]');
        const cleanName = name => name.trim().replace(/\s+/gu, ' ');
        const nameKey = name => cleanName(name).toLowerCase();
        const searchKey = name => nameKey(name).normalize('NFD').replace(/\p{M}/gu, '');
        const existingNames = new Map(choices.map(choice => {
            const name = cleanName(choice.querySelector('[data-tag-name]').textContent);
            return [nameKey(name), name];
        }));
        const draftNames = () => {
            const names = new Map();
            newTags.value.split(',').map(cleanName).filter(Boolean).forEach(name => {
                if (!names.has(nameKey(name))) names.set(nameKey(name), name);
            });
            return [...names.values()];
        };

        function updateTagSummary() {
            const names = new Map();
            choices.filter(choice => choice.querySelector('input').checked).forEach(choice => {
                const name = cleanName(choice.querySelector('[data-tag-name]').textContent);
                names.set(nameKey(name), name);
            });
            draftNames().forEach(name => {
                const key = nameKey(name);
                if (!names.has(key)) names.set(key, existingNames.get(key) || name);
            });
            const text = [...names.values()].join(', ');
            selection.textContent = text || 'Choisir des tags';
            selection.title = text;
        }

        function updateTagChoices() {
            const query = searchKey(search.value);
            let visible = 0;
            let selected = 0;
            choices.forEach(choice => {
                choice.hidden = !searchKey(choice.querySelector('[data-tag-name]').textContent).includes(query);
                if (!choice.hidden) visible++;
                if (choice.querySelector('input').checked) selected++;
            });
            page.querySelector('[data-tag-empty]').hidden = !choices.length || visible > 0;
            count.textContent = selected ? `${selected} tag${selected > 1 ? 's' : ''} sélectionné${selected > 1 ? 's' : ''}.` : 'Aucun tag sélectionné.';
            updateTagSummary();
        }

        function updateNewTags() {
            const names = draftNames();
            preview.replaceChildren();
            names.forEach((name, index) => {
                const chip = document.createElement('span');
                chip.className = 'trip-tag-draft';
                const label = document.createElement('span');
                label.textContent = name;
                chip.append(label);
                if (existingNames.has(nameKey(name))) {
                    const badge = document.createElement('small');
                    badge.textContent = 'Existant';
                    chip.append(badge);
                }
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'trip-tag-remove';
                remove.textContent = '×';
                remove.setAttribute('aria-label', `Retirer le tag ${name}`);
                remove.addEventListener('click', () => {
                    newTags.value = names.filter(item => nameKey(item) !== nameKey(name)).join(', ');
                    updateNewTags();
                    const buttons = preview.querySelectorAll('button');
                    (buttons[index] || buttons[buttons.length - 1] || newTags).focus();
                });
                chip.append(remove);
                preview.append(chip);
            });
            status.hidden = names.length === 0;
            status.textContent = `${names.length} tag${names.length > 1 ? 's' : ''} à associer à l’enregistrement. Les noms déjà présents seront réutilisés.`;
            updateTagSummary();
        }

        // Native checkboxes and comma-separated names also work without JavaScript.
        const closePicker = () => { picker.open = false; pickerToggle.focus(); };
        const done = page.querySelector('[data-tag-done]');
        done.hidden = false;
        done.addEventListener('click', closePicker);
        picker.addEventListener('keydown', event => {
            if (event.key === 'Escape' && picker.open) {
                event.preventDefault();
                closePicker();
            }
        });
        document.addEventListener('pointerdown', event => {
            if (!picker.contains(event.target)) picker.open = false;
        });
        picker.addEventListener('focusout', event => {
            if (event.relatedTarget && !picker.contains(event.relatedTarget)) picker.open = false;
        });
        page.querySelector('[data-tag-search-wrapper]').hidden = choices.length === 0;
        count.hidden = choices.length === 0;
        search.addEventListener('input', updateTagChoices);
        search.addEventListener('keydown', event => {
            if (event.key === 'Enter' && !event.isComposing) event.preventDefault();
        });
        choices.forEach(choice => choice.querySelector('input').addEventListener('change', updateTagChoices));
        newTags.addEventListener('input', updateNewTags);
        newTags.addEventListener('keydown', event => {
            if (event.key === 'Enter' && !event.isComposing) {
                event.preventDefault();
                if (newTags.value.trim() && !newTags.value.trim().endsWith(',')) newTags.value = newTags.value.trimEnd() + ', ';
                updateNewTags();
            }
        });
        updateTagChoices();
        updateNewTags();
    }
    const startsAt = form.elements.starts_at;
    const endsAt = form.elements.ends_at;
    const validateDates = () => {
        endsAt.setCustomValidity(endsAt.value && startsAt.value && endsAt.value <= startsAt.value ? 'La fin doit être prévue après le début.' : '');
    };
    startsAt.addEventListener('input', validateDates);
    endsAt.addEventListener('input', validateDates);
    validateDates();
    form.addEventListener('submit', event => {
        validateDates();

        if (mode === 'view' || !form.reportValidity()) {
            event.preventDefault();
        }
    });
    const imageContainer = page.querySelector('[data-gallery-image]');
    const illustration = imageContainer.innerHTML;
    // Saved photos remain in the gallery while new files await form submission.
    const serverPhotos = JSON.parse(page.dataset.photoUrls || '[]');
    const localPhotos = [];
    const selectedFiles = [];
    let photoIndex = 0;
    const previous = page.querySelector('[data-gallery-prev]');
    const next = page.querySelector('[data-gallery-next]');
    const galleryPhotos = () => mode === 'view' ? serverPhotos : [...serverPhotos, ...localPhotos];

    function syncGallery() {
        const photos = galleryPhotos();
        photoIndex = photos.length ? photoIndex % photos.length : 0;
        if (photos.length) {
            const image = document.createElement('img');
            image.src = photos[photoIndex];
            image.alt = `Photo ${photoIndex + 1} de l’événement`;
            imageContainer.replaceChildren(image);
        } else imageContainer.innerHTML = illustration;
        page.querySelector('[data-gallery-counter]').textContent = photos.length ? `${photoIndex + 1} / ${photos.length}` : 'Illustration';
        previous.disabled = next.disabled = photos.length < 2;
    }
    previous.addEventListener('click', () => {
        const length = galleryPhotos().length;
        if (length === 0) return;
        photoIndex = (photoIndex - 1 + length) % length;
        syncGallery();
    });
    next.addEventListener('click', () => { photoIndex++; syncGallery(); });
    const photoInput = page.querySelector('#trip-photos');

    photoInput.addEventListener('change', () => {
        const previousLocalCount = localPhotos.length;
        let rejectedCount = 0;

        for (const file of photoInput.files) {
            if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 2 * 1024 * 1024) {
                rejectedCount++;
                continue;
            }

            const alreadySelected = selectedFiles.some(existing =>
                existing.name === file.name &&
                existing.size === file.size &&
                existing.lastModified === file.lastModified &&
                existing.type === file.type
            );

            if (alreadySelected) {
                continue;
            }

            if (selectedFiles.length >= 10) {
                rejectedCount++;
                continue;
            }

            selectedFiles.push(file);
            localPhotos.push(URL.createObjectURL(file));
        }

        // Submit the whole pending selection, including earlier file-picker batches.
        const selection = new DataTransfer();
        selectedFiles.forEach(file => selection.items.add(file));
        photoInput.files = selection.files;

        const count = selectedFiles.length;
        const selectionMessage = count
            ? `${count} nouvelle${count > 1 ? 's' : ''} photo${count > 1 ? 's' : ''} à ajouter à l’enregistrement.`
            : 'Aucune nouvelle photo sélectionnée.';
        const rejectionMessage = rejectedCount
            ? ` ${rejectedCount} fichier${rejectedCount > 1 ? 's' : ''} ignoré${rejectedCount > 1 ? 's' : ''} : JPG ou PNG, 2 Mo par photo, 10 nouvelles photos maximum par envoi.`
            : '';
        page.querySelector('[data-photo-feedback]').textContent = selectionMessage + rejectionMessage;

        if (localPhotos.length > previousLocalCount) {
            photoIndex = serverPhotos.length + previousLocalCount;
        }
        syncGallery();
    });
    window.addEventListener('pagehide', event => {
        if (!event.persisted) {
            localPhotos.forEach(url => URL.revokeObjectURL(url));
        }
    });
    syncGallery();
})();
