/**
 * Lakshan Kart - Administrator Dashboard JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    // Mobile sidebar toggle
    const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
    const adminSidebar = document.querySelector('.admin-sidebar');
    if (sidebarToggleBtn && adminSidebar) {
        sidebarToggleBtn.addEventListener('click', function() {
            adminSidebar.classList.toggle('show');
        });
    }

    // Select All Checkbox Handler for bulk actions
    const selectAllCheckbox = document.getElementById('selectAllRows');
    const rowCheckboxes = document.querySelectorAll('.row-checkbox');
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            rowCheckboxes.forEach(cb => cb.checked = selectAllCheckbox.checked);
            updateBulkActionButtonState();
        });
        rowCheckboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                updateBulkActionButtonState();
            });
        });
    }

    function updateBulkActionButtonState() {
        const anyChecked = Array.from(rowCheckboxes).some(cb => cb.checked);
        const bulkActionSelect = document.getElementById('bulkActionSelect');
        const bulkActionSubmit = document.getElementById('bulkActionSubmit');
        if (bulkActionSelect && bulkActionSubmit) {
            bulkActionSelect.disabled = !anyChecked;
            bulkActionSubmit.disabled = !anyChecked;
        }
    }

    // Image Upload Previews (Single & Gallery)
    const singleImageInputs = document.querySelectorAll('.custom-file-preview');
    singleImageInputs.forEach(input => {
        const previewTargetId = input.dataset.previewTarget;
        const previewImg = document.getElementById(previewTargetId);
        if (!previewImg) return;

        input.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    previewImg.style.display = 'block';
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    });

    // Gallery Multiple File Preview
    const galleryInput = document.getElementById('galleryImageInput');
    const galleryPreviewGrid = document.getElementById('galleryPreviewGrid');
    if (galleryInput && galleryPreviewGrid) {
        galleryInput.addEventListener('change', function() {
            galleryPreviewGrid.innerHTML = '';
            if (this.files) {
                Array.from(this.files).forEach(file => {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const thumb = document.createElement('div');
                        thumb.className = 'preview-thumb';
                        thumb.innerHTML = `
                            <img src="${e.target.result}" alt="Preview">
                        `;
                        galleryPreviewGrid.appendChild(thumb);
                    };
                    reader.readAsDataURL(file);
                });
            }
        });
    }

    // Dynamic Variant Row Builder
    const btnAddVariant = document.getElementById('btnAddVariantRow');
    const variantTableBody = document.getElementById('variantTableBody');

    if (btnAddVariant && variantTableBody) {
        btnAddVariant.addEventListener('click', function() {
            const rowIndex = variantTableBody.querySelectorAll('tr').length + 1;
            const newRow = document.createElement('tr');
            newRow.innerHTML = `
                <td>
                    <select name="variant_type[]" class="form-select form-select-sm">
                        <option value="size">Size</option>
                        <option value="color">Color</option>
                        <option value="volume">Volume</option>
                        <option value="weight">Weight / Flavor</option>
                    </select>
                </td>
                <td>
                    <input type="text" name="variant_name[]" class="form-control form-select-sm" placeholder="e.g. Size" value="Size" required>
                </td>
                <td>
                    <input type="text" name="variant_value[]" class="form-control form-select-sm" placeholder="e.g. XL, 1L, 1Kg" required>
                </td>
                <td>
                    <input type="text" name="variant_sku[]" class="form-control form-select-sm" placeholder="Optional SKU">
                </td>
                <td>
                    <input type="number" step="0.01" name="variant_price[]" class="form-control form-select-sm" placeholder="Sale Price">
                </td>
                <td>
                    <input type="number" name="variant_stock[]" class="form-control form-select-sm" value="10" min="0" required>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-outline-danger btn-sm btn-remove-variant"><i class="bi bi-trash"></i></button>
                </td>
            `;
            variantTableBody.appendChild(newRow);
        });

        // Delegate variant row deletion
        variantTableBody.addEventListener('click', function(e) {
            const deleteBtn = e.target.closest('.btn-remove-variant');
            if (deleteBtn) {
                const row = deleteBtn.closest('tr');
                if (row) row.remove();
            }
        });
    }
});
