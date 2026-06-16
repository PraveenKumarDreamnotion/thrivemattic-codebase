(function () {
    if (!window.pumrFrontend) {
        return;
    }

    console.log('PUMR: Script loaded', window.pumrFrontend);

    var settings = window.pumrFrontend;
    var container = document.querySelector('.pumr-report-card');

    if (!container) {
        return;
    }

    var searchInput = container.querySelector('.pumr-search-input');
    var resultsList = container.querySelector('.pumr-search-results');
    var statusEl = container.querySelector('.pumr-search-status');
    var topUniversitiesTbody = container.querySelector('.pumr-top-universities-tbody');
    var previewSection = container.querySelector('.pumr-preview');
    var previewEl = container.querySelector('.pumr-preview-content');
    var gatedSection = container.querySelector('.pumr-gated');
    var unlockButton = container.querySelector('.pumr-unlock-button');
    var formWrapper = container.querySelector('.pumr-cf7-wrapper');
    var validationMessage = container.querySelector('.pumr-validation-message');
    var samplePreview = container.querySelector('.pumr-sample-preview');
    var fullSection = container.querySelector('.pumr-full-report');
    var fullContent = container.querySelector('.pumr-full-content');
    var downloadButton = container.querySelector('.pumr-download');

    var state = {
        selectedSlug: '',
        selectedName: '',
        selectedId: '',
        ui: 'idle'
    };

    function buildReportCardUrl(slug) {
        return (settings.baseUrl || '/') + slug + (settings.reportSuffix || '-digital-marketing-report-card');
    }

    function ajaxRequest(action, data) {
        var payload = new URLSearchParams();
        payload.append('action', action);
        payload.append('nonce', settings.nonce);

        if (data) {
            Object.keys(data).forEach(function (key) {
                payload.append(key, data[key]);
            });
        }

        return fetch(settings.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            body: payload.toString()
        }).then(function (response) {
            return response.json();
        });
    }

    function setHidden(el, hide) {
        if (!el) {
            return;
        }
        if (hide) {
            el.classList.add('is-hidden');
            el.setAttribute('aria-hidden', 'true');
        } else {
            el.classList.remove('is-hidden');
            el.setAttribute('aria-hidden', 'false');
        }
    }

    function setLoading(el, isLoading) {
        if (!el) {
            return;
        }
        if (isLoading) {
            el.classList.add('is-loading');
        } else {
            el.classList.remove('is-loading');
        }
    }

    function clearResults() {
        if (resultsList) {
            resultsList.innerHTML = '';
        }
    }

    function setStatus(text) {
        if (statusEl) {
            statusEl.textContent = text || '';
        }
    }

    function resetFullReport() {
        setHidden(fullSection, true);
        if (fullContent) {
            fullContent.innerHTML = '';
        }
        if (downloadButton) {
            downloadButton.setAttribute('href', '#');
        }
    }

    function renderFullUniversityReport(universityId) {
        if (!universityId) {
            return;
        }

        setHidden(fullSection, false);
        setLoading(fullSection, true);

        console.log('PUMR: Requesting full report via ID', universityId);
        ajaxRequest('pumr_get_full_university_report', {
            university_id: universityId
        }).then(function (response) {
            console.log('PUMR: Full report response received', response);
            setLoading(fullSection, false);

            if (!response || !response.success) {
                showValidationMessage('Unable to load full report.');
                return;
            }

            fullContent.innerHTML = response.data.html || '';
            setState('unlocked');
            if (response.data.pdfUrl) {
                downloadButton.setAttribute('href', response.data.pdfUrl);
            }
            showValidationMessage('');
            if (fullSection.scrollIntoView) {
                fullSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }).catch(function () {
            setLoading(fullSection, false);
            showValidationMessage('Unable to load full report.');
        });
    }

    function updateHiddenField() {
        if (!state.selectedName) {
            return;
        }

        var form = container.querySelector(settings.cf7FormSelector);
        if (!form) {
            return;
        }

        var input = form.querySelector('input[name="university_name"]');
        if (input) {
            input.value = state.selectedName;
        }
    }

    function showValidationMessage(message) {
        if (!validationMessage) {
            return;
        }
        validationMessage.textContent = message || '';
        if (message) {
            validationMessage.classList.add('is-visible');
        } else {
            validationMessage.classList.remove('is-visible');
        }
    }

    function safeFocus(el) {
        if (!el) {
            return;
        }
        if (!el.hasAttribute('tabindex')) {
            el.setAttribute('tabindex', '-1');
        }
        try {
            el.focus({ preventScroll: true });
        } catch (e) {
            try {
                el.focus();
            } catch (err) {}
        }
    }

    function sameForm(event) {
        var cf7Id = parseInt(settings.cf7FormId, 10);
        var eventId = event && event.detail ? parseInt(event.detail.contactFormId, 10) : 0;
        if (!cf7Id || !eventId) {
            return true;
        }
        return cf7Id === eventId;
    }

    function setState(next) {
        state.ui = next;

        if (next === 'idle') {
            setHidden(previewSection, true);
            setHidden(gatedSection, true);
            setHidden(formWrapper, true);
            setHidden(samplePreview, false);
            gatedSection && gatedSection.removeAttribute('inert');
            resetFullReport();
            return;
        }

        if (next === 'preview') {
            setHidden(previewSection, false);
            setHidden(gatedSection, false);
            setHidden(unlockButton, false);
            setHidden(formWrapper, true);
            setHidden(samplePreview, true);
            gatedSection && gatedSection.removeAttribute('inert');
            resetFullReport();
            return;
        }

        if (next === 'form') {
            setHidden(previewSection, false);
            setHidden(gatedSection, false);
            setHidden(unlockButton, true);
            setHidden(formWrapper, false);
            setHidden(samplePreview, true);
            gatedSection && gatedSection.removeAttribute('inert');
            resetFullReport();
            return;
        }

        if (next === 'unlocked') {
            setHidden(previewSection, true);
            setHidden(gatedSection, true);
            setHidden(unlockButton, true);
            setHidden(formWrapper, true);
            setHidden(samplePreview, true);
            setHidden(fullSection, false);
            gatedSection && gatedSection.setAttribute('inert', '');
            safeFocus(fullSection);
            return;
        }

        if (next === 'error') {
            setHidden(previewSection, false);
            setHidden(gatedSection, false);
            setHidden(unlockButton, true);
            setHidden(formWrapper, false);
            setHidden(samplePreview, true);
            gatedSection && gatedSection.removeAttribute('inert');
            resetFullReport();
        }
    }

    function clearSelection() {
        state.selectedSlug = '';
        state.selectedName = '';
        state.selectedId = '';

        // On dedicated report pages, don't reset to idle (no sample preview exists)
        if (settings.isReportPage) {
            return;
        }

        setState('idle');
        showValidationMessage('');
        if (previewEl) {
            previewEl.innerHTML = '<p>Select a university to see a preview.</p>';
        }
    }

    function persistSelection() {
        if (!state.selectedSlug) {
            return;
        }

        ajaxRequest('pumr_set_selected', {
            slug: state.selectedSlug,
            name: state.selectedName
        });
    }

    function applySelection(item) {
        state.selectedSlug = item.slug || '';
        state.selectedName = item.university_name || item.name || '';
        state.selectedId = item.id || item.university_id || '';

        container.setAttribute('data-selected-slug', state.selectedSlug);
        container.setAttribute('data-selected-name', state.selectedName);
        persistSelection();
        updateHiddenField();
    }

    function loadPreview(slug) {
        setHidden(previewSection, false);
        setHidden(gatedSection, true);
        setHidden(formWrapper, true);
        // Detach gated section before replacing preview content to prevent destruction
        if (gatedSection && gatedSection.parentNode) {
            gatedSection.parentNode.removeChild(gatedSection);
        }
        previewEl.innerHTML = '<p class="pumr-muted">Loading preview...</p>';
        resetFullReport();
        showValidationMessage('');
        setLoading(unlockButton, true);

        ajaxRequest('pumr_get_preview', { slug: slug }).then(function (response) {
            setLoading(unlockButton, false);

            if (!response || !response.success) {
                previewEl.innerHTML = '<p class="pumr-muted">Unable to load preview.</p>';
                // Re-attach gated section to its original position
                if (gatedSection && !gatedSection.parentNode && formWrapper && formWrapper.parentNode) {
                    formWrapper.parentNode.insertBefore(gatedSection, formWrapper);
                }
                return;
            }

            previewEl.innerHTML = response.data.html;
            // Move gated section inside pumr-sample-grades_outer at the bottom
            var gradesOuter = previewEl.querySelector('.pumr-sample-grades_outer .pumr-sample-grades_right');
            if (gradesOuter && gatedSection) {
                gradesOuter.appendChild(gatedSection);
            }
            applySelection({
                slug: response.data.slug,
                university_name: response.data.name,
                university_id: response.data.university_id
            });
            setState('preview');
            checkUnlock();

            // Scroll to preview section (only on search page, not report page on initial load)
            if (!settings.isReportPage && previewSection && previewSection.scrollIntoView) {
                previewSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }).catch(function () {
            setLoading(unlockButton, false);
            previewEl.innerHTML = '<p class="pumr-muted">Unable to load preview.</p>';
            // Re-attach gated section to its original position
            if (gatedSection && !gatedSection.parentNode && formWrapper && formWrapper.parentNode) {
                formWrapper.parentNode.insertBefore(gatedSection, formWrapper);
            }
        });
    }

    function renderResults(results) {
        clearResults();

        if (!results || !results.length) {
            setStatus(settings.messages.noResults);
            return;
        }

        setStatus('');
        results.forEach(function (item) {
            var li = document.createElement('li');
            li.className = 'pumr-result-item';

            var nameSpan = document.createElement('span');
            nameSpan.className = 'pumr-result-name';
            nameSpan.textContent = item.university_name;
            // nameSpan.setAttribute('data-slug', item.slug);
            // nameSpan.setAttribute('data-name', item.university_name);
            // nameSpan.addEventListener('click', function () {
            //     applySelection({
            //         slug: item.slug,
            //         university_name: item.university_name
            //     });
            //     searchInput.value = item.university_name;
            //     clearResults();
            //     setStatus('');
            //     loadPreview(item.slug);
            // });
            li.appendChild(nameSpan);

            var reportLink = document.createElement('a');
            reportLink.className = 'pumr-view-report-btn';
            reportLink.href = buildReportCardUrl(item.slug);
            reportLink.textContent = 'View Report Card \u2192';
            reportLink.addEventListener('click', function (e) {
                e.stopPropagation();
            });
            li.appendChild(reportLink);

            resultsList.appendChild(li);
        });
    }

    function renderTopUniversities(results) {
        if (!topUniversitiesTbody) {
            return;
        }

        topUniversitiesTbody.innerHTML = '';

        if (!results || !results.length) {
            var tr = document.createElement('tr');
            tr.innerHTML = '<td colspan="4" style="text-align: center; padding: 20px;">No universities found.</td>';
            topUniversitiesTbody.appendChild(tr);
            return;
        }

        results.forEach(function (item) {
            var tr = document.createElement('tr');
            tr.className = 'pumr-top-university-row';

            var nameCell = document.createElement('td');
            nameCell.setAttribute('data-label', 'University Name');
            var nameLink = document.createElement('a');
            nameLink.href = buildReportCardUrl(item.slug);
            nameLink.className = 'pumr-university-link';
            nameLink.textContent = item.university_name;
            nameLink.setAttribute('data-slug', item.slug);
            nameCell.appendChild(nameLink);
            tr.appendChild(nameCell);

            var locationCell = document.createElement('td');
            locationCell.setAttribute('data-label', 'Location');
            locationCell.textContent = (item.city || '') + (item.state ? ', ' + item.state : '');
            tr.appendChild(locationCell);

            var rankCell = document.createElement('td');
            rankCell.setAttribute('data-label', 'Rank');
            rankCell.textContent = item.rank || 'N/A';
            tr.appendChild(rankCell);

            var reportCell = document.createElement('td');
            reportCell.setAttribute('data-label', 'Report Card');
            var reportLink = document.createElement('a');
            reportLink.href = buildReportCardUrl(item.slug);
            reportLink.className = 'pumr-view-report-btn';
            reportLink.textContent = 'View Report Card \u2192';
            reportCell.appendChild(reportLink);
            tr.appendChild(reportCell);

            topUniversitiesTbody.appendChild(tr);
        });
    }

    function loadTopUniversities() {
        if (!topUniversitiesTbody) {
            return;
        }

        ajaxRequest('pumr_get_top_universities', {}).then(function (response) {
            if (!response || !response.success) {
                var tr = document.createElement('tr');
                tr.innerHTML = '<td colspan="4" style="text-align: center; padding: 20px;">Unable to load universities.</td>';
                topUniversitiesTbody.innerHTML = '';
                topUniversitiesTbody.appendChild(tr);
                return;
            }

            renderTopUniversities(response.data.results || []);
        }).catch(function () {
            var tr = document.createElement('tr');
            tr.innerHTML = '<td colspan="4" style="text-align: center; padding: 20px;">Unable to load universities.</td>';
            topUniversitiesTbody.innerHTML = '';
            topUniversitiesTbody.appendChild(tr);
        });
    }

    function checkUnlock() {
        if (!state.selectedSlug) {
            return;
        }

        ajaxRequest('pumr_check_unlock', { slug: state.selectedSlug }).then(function (response) {
            if (!response || !response.success) {
                return;
            }

            if (response.data.status === 'unlocked') {
                fullContent.innerHTML = response.data.html;
                setState('unlocked');
                if (response.data.pdfUrl) {
                    downloadButton.setAttribute('href', response.data.pdfUrl);
                }
                showValidationMessage('');
                return;
            }

            if (response.data.message) {
                showValidationMessage(response.data.message);
            }
        });
    }

    function setFormLoading(form, isLoading) {
        if (!form) {
            return;
        }
        var submit = form.querySelector('input[type="submit"], button[type="submit"]');
        if (submit) {
            submit.disabled = isLoading;
            setLoading(submit, isLoading);
        }
        setLoading(form, isLoading);
    }

    function getFieldValueFromEvent(event, name) {
        if (event && event.detail && event.detail.inputs) {
            for (var i = 0; i < event.detail.inputs.length; i++) {
                if (event.detail.inputs[i].name === name) {
                    return event.detail.inputs[i].value;
                }
            }
        }

        if (event && event.target) {
            var input = event.target.querySelector('[name="' + name + '"]');
            if (input) {
                return input.value;
            }
        }

        return '';
    }

    function handleValidation(email, form) {
        console.log('PUMR: Handling validation for', state.selectedSlug);
        if (!state.selectedSlug) {
            console.warn('PUMR: No selected slug found');
            showValidationMessage(settings.messages.selectUniversity);
            setFormLoading(form, false);
            return;
        }

        showValidationMessage('Validating domain...');
        setHidden(formWrapper, true);

        var requestData = {
            slug: state.selectedSlug,
            email: email,
            university_name: state.selectedName
        };
        console.log('PUMR: Sending validation request', requestData);

        ajaxRequest('pumr_validate_domain', requestData).then(function (response) {
            console.log('PUMR: Validation response received', response);
            setFormLoading(form, false);

            if (!response || !response.success) {
                showValidationMessage('Unable to validate at this time.');
                return;
            }

            if (response.data.status === 'success') {
                if (response.data.html) {
                    fullContent.innerHTML = response.data.html;
                    setState('unlocked');
                    if (response.data.pdfUrl) {
                        downloadButton.setAttribute('href', response.data.pdfUrl);
                    }
                    showValidationMessage('');
                    if (fullSection.scrollIntoView) {
                        fullSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                } else {
                    renderFullUniversityReport(response.data.university_id);
                }
                return;
            }

            // OTP flow: server responded that an OTP was sent
            if (response.data.status === 'otp_sent') {
                showValidationMessage(response.data.message || 'An OTP has been sent to your email.');
                setState('form');
                showOtpInput(email, requestData.slug || requestData.university_name || '');
                return;
            }

            if (response.data.status === 'otp_failed') {
                setState('form');
                showValidationMessage(response.data.message || 'Failed to send OTP. Please try again.');
                return;
            }

            setState('error');
            showValidationMessage(response.data.message || 'Please submit the form using an email ID associated with your university domain.');
        }).catch(function () {
            setFormLoading(form, false);
            setHidden(formWrapper, false);
            showValidationMessage('Unable to validate at this time.');
        });
    }

    function showOtpInput(email, slug) {
        if (!formWrapper) return;
        var existing = formWrapper.querySelector('#pumr-otp-container');
        if (existing) {
            existing.querySelector('input[name="pumr-otp-code"]').value = '';
            // Update the sent-to message in case email changed
            var sentMsg = formWrapper.querySelector('.pumr-otp-sent-info');
            if (sentMsg) {
                sentMsg.textContent = 'OTP has been sent to ' + email;
            }
            return;
        }

        // Add info line showing where the OTP was sent
        var sentInfo = document.createElement('p');
        sentInfo.className = 'pumr-otp-sent-info';
        sentInfo.textContent = 'OTP has been sent to ' + email;
        formWrapper.insertBefore(sentInfo, formWrapper.firstChild);

        var otpContainer = document.createElement('div');
        otpContainer.id = 'pumr-otp-container';
        otpContainer.style.marginTop = '10px';

        var label = document.createElement('label');
        label.textContent = 'Verification code (OTP)';
        label.setAttribute('for', 'pumr-otp-code');
        otpContainer.appendChild(label);

        var input = document.createElement('input');
        input.type = 'text';
        input.name = 'pumr-otp-code';
        input.id = 'pumr-otp-code';
        input.placeholder = 'Enter OTP';
        input.style.margin = '8px 8px 0px 0px';
        otpContainer.appendChild(input);

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = 'Verify OTP';
        btn.className = 'button';
        btn.style.marginLeft = '6px';
        btn.addEventListener('click', function () {
            var code = input.value.trim();
            if (!code) {
                showValidationMessage('Enter the code sent to your email.');
                return;
            }
            setLoading(btn, true);
            ajaxRequest('pumr_verify_otp', { otp: code, email: email, slug: slug }).then(function (resp) {
                setLoading(btn, false);
                if (!resp || !resp.success) {
                    showValidationMessage(resp && resp.data && resp.data.message ? resp.data.message : 'Unable to verify OTP.');
                    return;
                }
                if (resp.data.status === 'success') {
                    fullContent.innerHTML = resp.data.html || '';
                    setState('unlocked');
                    if (resp.data.pdfUrl) {
                        downloadButton.setAttribute('href', resp.data.pdfUrl);
                    }
                    showValidationMessage('');
                    if (fullSection.scrollIntoView) {
                        fullSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }
            }).catch(function () {
                setLoading(btn, false);
                showValidationMessage('Unable to verify OTP.');
            });
        });

        otpContainer.appendChild(btn);
        formWrapper.appendChild(otpContainer);
    }

    var debounceTimer = null;

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            var term = searchInput.value.trim();

            if (term !== state.selectedName) {
                clearSelection();
            }

            if (term.length < 2) {
                clearResults();
                setStatus('');
                return;
            }

            setStatus(settings.messages.searching);
            setLoading(searchInput, true);

            if (debounceTimer) {
                window.clearTimeout(debounceTimer);
            }

            debounceTimer = window.setTimeout(function () {
                ajaxRequest('pumr_search_universities', { term: term }).then(function (response) {
                    setLoading(searchInput, false);
                    if (!response || !response.success) {
                        setStatus(settings.messages.noResults);
                        clearResults();
                        return;
                    }
                    renderResults(response.data.results || []);
                }).catch(function () {
                    setLoading(searchInput, false);
                    setStatus(settings.messages.noResults);
                    clearResults();
                });
            }, 300);
        });
    }

    if (unlockButton) {
        unlockButton.addEventListener('click', function () {
            if (!state.selectedSlug) {
                showValidationMessage(settings.messages.selectUniversity);
                return;
            }

            setState('form');
            updateHiddenField();
            // Scroll to the CF7 form section
            if (formWrapper && formWrapper.scrollIntoView) {
                formWrapper.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }

    document.addEventListener('wpcf7beforesubmit', function (event) {
        console.log('PUMR: Before submit event', event.detail);
        if (!sameForm(event)) {
            return;
        }
        updateHiddenField();
        setFormLoading(event.target, true);
        showValidationMessage('Submitting form...');
    });

    document.addEventListener('wpcf7mailsent', function (event) {
        console.log('PUMR: Mail sent event triggered', event.detail);
        if (!sameForm(event)) {
            return;
        }

        var email = getFieldValueFromEvent(event, 'your-email');
        console.log('PUMR: Email captured', email);
        handleValidation(email, event.target);
    });

    document.addEventListener('wpcf7invalid', function (event) {
        if (!sameForm(event)) {
            return;
        }
        setFormLoading(event.target, false);
    });

    document.addEventListener('wpcf7mailfailed', function (event) {
        if (!sameForm(event)) {
            return;
        }
        setFormLoading(event.target, false);
        showValidationMessage('Unable to submit the form. Please try again.');
    });

    // Initialize state from DOM attributes if available
    var initialSlug = container.getAttribute('data-selected-slug');
    if (initialSlug) {
        state.selectedSlug = initialSlug;
        var initialName = container.getAttribute('data-selected-name');
        if (initialName) {
            state.selectedName = initialName;
        }
    } else if (!settings.isReportPage) {
        clearSelection();
    }

    // Dedicated report card page: auto-load the university preview
    if (settings.isReportPage && settings.universitySlug) {
        console.log('PUMR: Report card page detected, auto-loading preview for', settings.universitySlug);
        loadPreview(settings.universitySlug);
    }

    // Search/listing page: load top universities
    if (!settings.isReportPage) {
        loadTopUniversities();
    }
})();
