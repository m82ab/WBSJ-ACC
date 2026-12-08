(function () {
    'use strict';

    var lines = document.getElementById('wbsj-invoice-lines');
    var addButton = document.getElementById('wbsj-add-line');
    var optionsTemplate = document.getElementById('wbsj-invoice-product-options');
    var typeSelect = document.getElementById('wbsj-invoice-type');

    function normalizeSearchText(value) {
        return String(value || '').toLowerCase()
            .replace(/[يى]/g, 'ی').replace(/ك/g, 'ک')
            .replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
            .replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); })
            .replace(/[\u064B-\u065F\u0670]/g, '')
            .trim();
    }

    function enhanceSearchableSelect(select) {
        if (!select || select.getAttribute('data-wbsj-search-ready') === '1') return;
        select.setAttribute('data-wbsj-search-ready', '1');
        var wrapper = document.createElement('div');
        wrapper.className = 'wbsj-live-select';
        var input = document.createElement('input');
        input.type = 'search';
        input.className = 'wbsj-live-select-input';
        input.autocomplete = 'off';
        input.setAttribute('aria-label', select.getAttribute('data-search-placeholder') || 'جستجو');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.placeholder = select.getAttribute('data-search-placeholder') || 'برای جستجو تایپ کنید...';
        var panel = document.createElement('div');
        panel.className = 'wbsj-live-select-options';
        panel.setAttribute('role', 'listbox');
        panel.hidden = true;
        var parent = select.parentNode;
        parent.insertBefore(wrapper, select);
        wrapper.appendChild(input);
        wrapper.appendChild(select);
        document.body.appendChild(panel);
        select.classList.add('wbsj-native-select-hidden');

        function positionPanel() {
            var rect = input.getBoundingClientRect();
            panel.style.position = 'fixed';
            var top = rect.bottom + 5;
            if (top + 275 > window.innerHeight) top = Math.max(8, rect.top - 275);
            panel.style.top = top + 'px';
            panel.style.left = rect.left + 'px';
            panel.style.width = rect.width + 'px';
            panel.style.zIndex = '100200';
        }
        function selectedOption() {
            return select.selectedIndex >= 0 ? select.options[select.selectedIndex] : null;
        }
        function closePanel() {
            panel.hidden = true;
            input.setAttribute('aria-expanded', 'false');
        }
        function choose(option) {
            if (!option || option.disabled) return;
            select.value = option.value;
            input.value = option.value ? option.textContent : '';
            closePanel();
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
        function render(query) {
            var needle = normalizeSearchText(query);
            var matches = [];
            Array.prototype.forEach.call(select.options, function (option) {
                if (!option.value || option.disabled) return;
                if (!needle || normalizeSearchText(option.getAttribute('data-search') || option.textContent).indexOf(needle) !== -1) matches.push(option);
            });
            panel.innerHTML = '';
            positionPanel();
            if (!matches.length) {
                var empty = document.createElement('div');
                empty.className = 'wbsj-live-select-empty';
                empty.textContent = 'موردی با این عبارت پیدا نشد';
                panel.appendChild(empty);
            } else {
                matches.slice(0, 60).forEach(function (option) {
                    var button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'wbsj-live-select-option';
                    button.setAttribute('role', 'option');
                    button.textContent = option.textContent;
                    button.setAttribute('aria-selected', option.value === select.value ? 'true' : 'false');
                    button.addEventListener('click', function () { choose(option); });
                    panel.appendChild(button);
                });
                if (matches.length > 60) {
                    var more = document.createElement('div');
                    more.className = 'wbsj-live-select-empty';
                    more.textContent = 'برای دیدن نتایج دقیق‌تر، جستجو را محدودتر کنید.';
                    panel.appendChild(more);
                }
            }
            panel.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }
        var current = selectedOption();
        if (current && current.value) input.value = current.textContent;
        input.addEventListener('focus', function () { input.select(); render(''); });
        input.addEventListener('input', function () { render(input.value); });
        input.addEventListener('keydown', function (event) {
            var options = panel.querySelectorAll('.wbsj-live-select-option');
            if (event.key === 'Escape') { closePanel(); return; }
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (panel.hidden) render(input.value);
                var first = panel.querySelector('.wbsj-live-select-option');
                if (first) first.focus();
            } else if (event.key === 'Enter' && !panel.hidden) {
                event.preventDefault();
                if (options.length === 1) options[0].click();
                else if (document.activeElement && document.activeElement.classList.contains('wbsj-live-select-option')) document.activeElement.click();
            }
        });
        select.addEventListener('change', function () {
            var option = selectedOption();
            input.value = option && option.value ? option.textContent : '';
            if (!panel.hidden) render(input.value);
        });
        panel.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') { closePanel(); input.focus(); return; }
            if (event.target.classList.contains('wbsj-live-select-option') && event.key === 'ArrowDown') {
                event.preventDefault();
                var next = event.target.nextElementSibling;
                if (next && next.classList.contains('wbsj-live-select-option')) next.focus();
            } else if (event.target.classList.contains('wbsj-live-select-option') && event.key === 'ArrowUp') {
                event.preventDefault();
                var previous = event.target.previousElementSibling;
                if (previous && previous.classList.contains('wbsj-live-select-option')) previous.focus();
                else input.focus();
            } else if (event.target.classList.contains('wbsj-live-select-option') && event.key === 'Enter') {
                event.preventDefault();
                event.target.click();
            }
        });
        document.addEventListener('click', function (event) {
            if (!wrapper.contains(event.target) && !panel.contains(event.target)) closePanel();
        });
        window.addEventListener('scroll', function () { if (!panel.hidden) positionPanel(); }, true);
        window.addEventListener('resize', function () { if (!panel.hidden) positionPanel(); });
        select._wbsjSearchInput = input;
    }

    function enhanceAllSearchableSelects(scope) {
        var container = scope || document;
        Array.prototype.forEach.call(container.querySelectorAll('select.wbsj-live-search-select, select.wbsj-product-select'), enhanceSearchableSelect);
    }
    enhanceAllSearchableSelects(document);

    function renumberRows() {
        if (!lines) return;
        Array.prototype.forEach.call(lines.querySelectorAll('tr'), function (row, index) {
            Array.prototype.forEach.call(row.querySelectorAll('[name]'), function (field) {
                field.name = field.name.replace(/items\[\d+\]/, 'items[' + index + ']');
            });
        });
    }

    function addRow() {
        if (!lines || !optionsTemplate) return;
        var index = lines.querySelectorAll('tr').length;
        var row = document.createElement('tr');
        row.innerHTML = '<td><select name="items[' + index + '][product_id]" class="wbsj-product-select" data-search-placeholder="' + (typeSelect && typeSelect.value === 'service' ? 'جستجوی خدمت...' : 'جستجوی کالا...') + '">' + optionsTemplate.innerHTML + '</select><input type="text" name="items[' + index + '][manual_name]" placeholder="' + (typeSelect && typeSelect.value === 'service' ? 'شرح خدمت را وارد کنید' : 'یا نام کالا را دستی وارد کنید') + '" class="wbsj-manual-item-name"></td>' +
            '<td><select name="items[' + index + '][unit_id]" class="wbsj-unit-select"><option value="0">واحد پایه</option></select><input type="text" name="items[' + index + '][manual_unit]" placeholder="واحد دلخواه" class="wbsj-manual-item-unit"></td>' +
            '<td><input type="number" min="0.001" step="0.001" name="items[' + index + '][quantity]" value="1"></td>' +
            '<td><input type="number" min="0" step="any" name="items[' + index + '][unit_price]" value="0"></td>' +
            '<td><input type="number" min="0" step="any" name="items[' + index + '][discount]" value="0"></td>' +
            '<td><textarea name="items[' + index + '][serial_numbers]" rows="1" placeholder="اختیاری"></textarea></td>' +
            '<td><button type="button" class="button-link-delete wbsj-remove-line">حذف</button></td>';
        lines.appendChild(row);
        var select = row.querySelector('.wbsj-product-select');
        if (select) {
            enhanceSearchableSelect(select);
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    if (addButton) {
        addButton.addEventListener('click', addRow);
    }

    function populateUnitOptions(row, productOption) {
        var unitSelect = row ? row.querySelector('.wbsj-unit-select') : null;
        if (!unitSelect || !productOption) return;
        var preferred = unitSelect.getAttribute('data-selected-unit') || unitSelect.value || '0';
        var units = [];
        try { units = JSON.parse(productOption.getAttribute('data-units') || '[]'); } catch (e) { units = []; }
        unitSelect.innerHTML = '';
        units.forEach(function (unit) {
            var opt = document.createElement('option');
            opt.value = String(unit.id);
            opt.setAttribute('data-factor', String(unit.factor));
            opt.textContent = unit.name + (Number(unit.factor) !== 1 ? ' (هر واحد = ' + unit.factor + ' واحد پایه)' : '');
            unitSelect.appendChild(opt);
        });
        if (Array.prototype.some.call(unitSelect.options, function (o) { return o.value === preferred; })) {
            unitSelect.value = preferred;
        } else {
            unitSelect.value = '0';
        }
        unitSelect.removeAttribute('data-selected-unit');
    }

    if (lines) {
        Array.prototype.forEach.call(lines.querySelectorAll('.wbsj-product-select'), function (select) {
            if (!select.value) return;
            var row = select.closest('tr');
            populateUnitOptions(row, select.options[select.selectedIndex]);
        });
    }

    if (typeSelect && !typeSelect.disabled) {
        typeSelect.addEventListener('change', function () {
            if (window.WBSJACC && WBSJACC.invoiceFormUrl) {
                window.location.href = WBSJACC.invoiceFormUrl + '&type=' + encodeURIComponent(typeSelect.value);
            }
        });
    }

    if (lines) {
        lines.addEventListener('click', function (event) {
            if (event.target && event.target.classList.contains('wbsj-remove-line')) {
                var row = event.target.closest('tr');
                if (row && lines.querySelectorAll('tr').length > 1) {
                    row.remove();
                    renumberRows();
                }
            }
        });

        lines.addEventListener('change', function (event) {
            if (!event.target || !event.target.classList.contains('wbsj-product-select')) return;
            var option = event.target.options[event.target.selectedIndex];
            var row = event.target.closest('tr');
            var price = row ? row.querySelector('input[name$="[unit_price]"]') : null;
            if (!option || !price) return;
            var mode = typeSelect && (typeSelect.value === 'purchase' || typeSelect.value === 'service') ? 'purchase' : 'sale';
            var suggested = option.getAttribute('data-' + mode);
            populateUnitOptions(row, option);
            if (suggested !== null && suggested !== '0') {
                var unitSelect = row.querySelector('.wbsj-unit-select');
                var unitOption = unitSelect && unitSelect.options[unitSelect.selectedIndex];
                var factor = unitOption ? Number(unitOption.getAttribute('data-factor') || 1) : 1;
                var scaledPrice = Math.round(Number(suggested) * factor * 10) / 10;
                price.value = String(scaledPrice);
                price.setAttribute('data-auto-base-price', String(suggested));
                price.setAttribute('data-auto-price', String(scaledPrice));
            }
        });

        lines.addEventListener('input', function (event) {
            if (!event.target || !event.target.classList.contains('wbsj-manual-item-name')) return;
            if (String(event.target.value || '').trim() !== '') {
                var row = event.target.closest('tr');
                var productSelect = row ? row.querySelector('.wbsj-product-select') : null;
                if (productSelect && productSelect.value) {
                    productSelect.value = '';
                    productSelect.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        });

        lines.addEventListener('change', function (event) {
            if (!event.target || !event.target.classList.contains('wbsj-unit-select')) return;
            var row = event.target.closest('tr');
            var price = row ? row.querySelector('input[name$="[unit_price]"]') : null;
            if (!price) return;
            var autoBase = price.getAttribute('data-auto-base-price');
            var previousAuto = price.getAttribute('data-auto-price');
            if (autoBase === null || previousAuto === null || String(price.value) !== previousAuto) return;
            var unitOption = event.target.options[event.target.selectedIndex];
            var factor = unitOption ? Number(unitOption.getAttribute('data-factor') || 1) : 1;
            var nextPrice = String(Math.round(Number(autoBase) * factor * 10) / 10);
            price.value = nextPrice;
            price.setAttribute('data-auto-price', nextPrice);
        });
    }


    var barcodeInput = document.getElementById('wbsj-barcode-scan');
    if (barcodeInput && lines && optionsTemplate) {
        barcodeInput.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter') return;
            event.preventDefault();
            var code = barcodeInput.value.trim();
            if (!code) return;
            var productOption = null;
            var optionHolder = document.createElement('select');
            optionHolder.innerHTML = optionsTemplate.innerHTML;
            Array.prototype.some.call(optionHolder.querySelectorAll('option'), function (option) {
                var codes = [];
                try { codes = JSON.parse(option.getAttribute('data-barcodes') || '[]'); } catch (e) { codes = []; }
                if (codes.indexOf(code) !== -1) { productOption = option; return true; }
                return false;
            });
            if (!productOption) {
                barcodeInput.setCustomValidity('بارکد در کالاهای فعال پیدا نشد.');
                barcodeInput.reportValidity();
                return;
            }
            barcodeInput.setCustomValidity('');
            var targetRow = null;
            Array.prototype.some.call(lines.querySelectorAll('tr'), function (row) {
                var select = row.querySelector('.wbsj-product-select');
                if (select && !select.value) { targetRow = row; return true; }
                return false;
            });
            if (!targetRow) {
                if (addButton) addButton.click();
                targetRow = lines.querySelector('tr:last-child');
            }
            var targetSelect = targetRow.querySelector('.wbsj-product-select');
            targetSelect.value = productOption.value;
            targetSelect.dispatchEvent(new Event('change', { bubbles: true }));
            var quantity = targetRow.querySelector('input[name$="[quantity]"]');
            if (quantity && (!quantity.value || Number(quantity.value) === 0)) quantity.value = '1';
            barcodeInput.value = '';
        });
    }

    var stockLines = document.querySelector('[data-wbsj-stock-lines]');
    var addStockLine = document.querySelector('[data-wbsj-add-stock-line]');
    var stockType = document.getElementById('wbsj-stock-document-type');
    var destinationWrap = document.getElementById('wbsj-stock-destination-wrap');

    function renumberStockRows() {
        if (!stockLines) return;
        Array.prototype.forEach.call(stockLines.querySelectorAll('[data-stock-line]'), function (row, index) {
            Array.prototype.forEach.call(row.querySelectorAll('[name]'), function (field) {
                field.name = field.name.replace(/items\[\d+\]/, 'items[' + index + ']');
            });
        });
    }

    if (addStockLine && stockLines) {
        addStockLine.addEventListener('click', function () {
            var first = stockLines.querySelector('[data-stock-line]');
            if (!first) return;
            var clone = first.cloneNode(true);
            Array.prototype.forEach.call(clone.querySelectorAll('input'), function (field) { field.value = ''; });
            Array.prototype.forEach.call(clone.querySelectorAll('select'), function (field) { field.selectedIndex = 0; });
            stockLines.appendChild(clone);
            renumberStockRows();
        });
        stockLines.addEventListener('click', function (event) {
            var remove = event.target.closest('.wbsj-acc-remove-line');
            if (!remove) return;
            var rows = stockLines.querySelectorAll('[data-stock-line]');
            if (rows.length > 1) {
                remove.closest('[data-stock-line]').remove();
                renumberStockRows();
            }
        });
    }

    function updateDestinationVisibility() {
        if (!destinationWrap || !stockType) return;
        destinationWrap.style.display = stockType.value === 'transfer' ? '' : 'none';
    }
    if (stockType) {
        stockType.addEventListener('change', updateDestinationVisibility);
        updateDestinationVisibility();
    }


    // Company logo picker. The native file input is a reliable fallback if wp.media is unavailable.
    var logoSelect = document.getElementById('wbsj-acc-select-invoice-logo');
    var logoRemove = document.getElementById('wbsj-acc-remove-invoice-logo');
    var logoIdInput = document.getElementById('wbsj-acc-invoice-logo-id');
    var logoPreview = document.getElementById('wbsj-acc-invoice-logo-preview');
    var logoUploadInput = document.getElementById('wbsj-acc-invoice-logo-upload');
    var logoStatus = document.getElementById('wbsj-acc-logo-status');
    var logoFrame = null;

    function setLogoStatus(message, isError) {
        if (!logoStatus) return;
        logoStatus.textContent = message;
        logoStatus.classList.toggle('is-error', !!isError);
    }

    function showLogoPreview(url, alt) {
        if (!logoPreview) return;
        logoPreview.innerHTML = '';
        var image = document.createElement('img');
        image.src = url;
        image.alt = alt || 'پیش‌نمایش لوگوی شرکت';
        logoPreview.appendChild(image);
    }

    if (logoSelect && logoIdInput && logoPreview) {
        logoSelect.addEventListener('click', function (event) {
            event.preventDefault();
            if (!window.wp || !wp.media || typeof wp.media !== 'function') {
                setLogoStatus((window.WBSJACC && WBSJACC.mediaUnavailable) || 'پنجره رسانه در دسترس نیست؛ فایل را مستقیم بارگذاری کنید.', true);
                if (logoUploadInput) logoUploadInput.click();
                return;
            }
            try {
                if (!logoFrame) {
                    logoFrame = wp.media({
                        title: 'انتخاب لوگوی شرکت',
                        button: { text: 'استفاده از این لوگو' },
                        library: { type: 'image' },
                        frame: 'select',
                        multiple: false
                    });
                    logoFrame.on('select', function () {
                        var selected = logoFrame.state().get('selection').first();
                        var attachment = selected ? selected.toJSON() : null;
                        if (!attachment || !attachment.id || !attachment.url || !/^image\//.test(attachment.mime || '')) {
                            setLogoStatus('فایل انتخاب‌شده تصویر معتبر نیست.', true);
                            return;
                        }
                        logoIdInput.value = String(attachment.id);
                        if (logoUploadInput) logoUploadInput.value = '';
                        showLogoPreview(attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url);
                        setLogoStatus('لوگو انتخاب شد. برای ثبت نهایی، دکمه «ذخیره تنظیمات» را بزنید.', false);
                    });
                }
                logoFrame.open();
            } catch (error) {
                setLogoStatus('باز کردن کتابخانه رسانه ممکن نشد؛ از بارگذاری مستقیم فایل استفاده کنید.', true);
                if (logoUploadInput) logoUploadInput.click();
            }
        });
    }

    if (logoUploadInput) {
        logoUploadInput.addEventListener('change', function () {
            var file = logoUploadInput.files && logoUploadInput.files[0];
            if (!file) return;
            if (!/^image\/(png|jpeg|gif|webp)$/.test(file.type || '')) {
                logoUploadInput.value = '';
                setLogoStatus('فرمت فایل مجاز نیست؛ PNG، JPG، GIF یا WebP انتخاب کنید.', true);
                return;
            }
            if (logoIdInput) logoIdInput.value = '0';
            if (window.URL && window.URL.createObjectURL) {
                showLogoPreview(window.URL.createObjectURL(file));
            }
            setLogoStatus('فایل انتخاب شد. برای بارگذاری و ذخیره لوگو، دکمه «ذخیره تنظیمات» را بزنید.', false);
        });
    }

    if (logoRemove && logoIdInput && logoPreview) {
        logoRemove.addEventListener('click', function (event) {
            event.preventDefault();
            logoIdInput.value = '0';
            if (logoUploadInput) logoUploadInput.value = '';
            logoPreview.innerHTML = '<span>لوگویی انتخاب نشده است</span>';
            setLogoStatus('لوگو حذف شد. برای ثبت تغییر، دکمه «ذخیره تنظیمات» را بزنید.', false);
        });
    }

    // Visual template gallery; the select remains the canonical form control.
    var templateSelect = document.getElementById('wbsj-acc-invoice-template');
    var templateGallery = document.getElementById('wbsj-acc-template-gallery');
    var templateSearch = document.getElementById('wbsj-acc-template-search');

    function syncTemplateCards() {
        if (!templateGallery || !templateSelect) return;
        Array.prototype.forEach.call(templateGallery.querySelectorAll('.wbsj-acc-template-card'), function (card) {
            var active = card.getAttribute('data-template') === templateSelect.value;
            card.classList.toggle('is-selected', active);
            card.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    if (templateGallery && templateSelect) {
        templateGallery.addEventListener('click', function (event) {
            var card = event.target.closest('.wbsj-acc-template-card');
            if (!card) return;
            templateSelect.value = card.getAttribute('data-template') || 'classic';
            templateSelect.dispatchEvent(new Event('change', { bubbles: true }));
            syncTemplateCards();
        });
        templateSelect.addEventListener('change', syncTemplateCards);
        syncTemplateCards();
    }

    if (templateSearch && templateGallery) {
        templateSearch.addEventListener('input', function () {
            var query = (templateSearch.value || '').toLowerCase().trim();
            Array.prototype.forEach.call(templateGallery.querySelectorAll('.wbsj-acc-template-card'), function (card) {
                var haystack = (card.getAttribute('data-search') || '').toLowerCase();
                card.hidden = query !== '' && haystack.indexOf(query) === -1;
            });
        });
    }

    document.addEventListener('submit', function (event) {
        var form = event.target.closest('form[data-wbsj-issue-form][data-wbsj-manual-items="1"]');
        if (!form || form.getAttribute('data-wbsj-confirmed') === '1') return;
        event.preventDefault();
        var modal = form.querySelector('[data-wbsj-manual-modal]');
        if (modal) {
            modal.hidden = false;
            document.body.classList.add('wbsj-modal-open');
            var firstRadio = modal.querySelector('input[type="radio"]');
            if (firstRadio) firstRadio.focus();
        }
    });

    document.addEventListener('click', function (event) {
        var closeButton = event.target.closest('[data-wbsj-modal-close]');
        if (closeButton) {
            var modalToClose = closeButton.closest('[data-wbsj-manual-modal]');
            if (!modalToClose && closeButton.classList.contains('wbsj-acc-modal-backdrop')) modalToClose = closeButton.parentNode.querySelector('[data-wbsj-manual-modal]');
            if (!modalToClose) modalToClose = document.querySelector('[data-wbsj-manual-modal]:not([hidden])');
            if (modalToClose) modalToClose.hidden = true;
            document.body.classList.remove('wbsj-modal-open');
            return;
        }

        var confirmManual = event.target.closest('[data-wbsj-manual-confirm]');
        if (confirmManual) {
            var form = confirmManual.closest('form[data-wbsj-issue-form]');
            var modal = form ? form.querySelector('[data-wbsj-manual-modal]') : null;
            if (!form || !modal) return;
            var items = modal.querySelectorAll('.wbsj-acc-modal-item');
            var allAnswered = true;
            Array.prototype.forEach.call(items, function (item) {
                if (!item.querySelector('input[type="radio"]:checked')) allAnswered = false;
            });
            var error = modal.querySelector('[data-wbsj-modal-error]');
            if (!allAnswered) {
                if (error) error.hidden = false;
                return;
            }
            if (error) error.hidden = true;
            form.setAttribute('data-wbsj-confirmed', '1');
            modal.hidden = true;
            document.body.classList.remove('wbsj-modal-open');
            form.submit();
            return;
        }

        var button = event.target.closest('[data-wbsj-confirm]');
        if (!button) return;
        if (!window.confirm((window.WBSJACC && WBSJACC.confirmIssue) || 'آیا از انجام این عملیات مطمئن هستید؟')) {
            event.preventDefault();
        }
    });
}());
