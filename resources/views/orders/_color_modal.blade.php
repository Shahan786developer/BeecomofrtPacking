<!-- MANAGE ARTICLE COLORS MODAL -->
<div class="modal fade" id="manageColorsModal" tabindex="-1" aria-labelledby="manageColorsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-palette2 text-primary fs-5"></i>
                    <h5 class="modal-title fw-bold text-dark mb-0" id="manageColorsModalLabel">Manage Article Colors</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Add New Color Form with Color Picker -->
                <div class="card border bg-light-subtle p-3 mb-4 rounded-3 shadow-sm">
                    <h6 class="fw-bold text-dark mb-3 d-flex align-items-center gap-2">
                        <i class="bi bi-plus-circle-fill text-success"></i> Add New Color with Color Picker
                    </h6>
                    <form method="POST" action="{{ route('orders.colors.store') }}" id="addNewColorForm">
                        @csrf
                        <div class="row g-3 align-items-end">
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-bold text-secondary mb-1">Color Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="newColorNameInput" class="form-control form-control-sm" placeholder="e.g. Sky Blue, Lavender" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-secondary mb-1">Pick Color <span class="text-danger">*</span></label>
                                <div class="d-flex align-items-center gap-2">
                                    <input type="color" name="color_code" id="newColorPickerInput" value="#0d9488" class="form-control form-control-color p-0 border" style="width: 48px; height: 32px; cursor: pointer;">
                                    <input type="text" id="newColorHexText" class="form-control form-control-sm font-monospace text-uppercase" value="#0D9488" style="width: 85px;" readonly>
                                </div>
                            </div>
                            <div class="col-6 col-md-3 text-center">
                                <label class="form-label small fw-bold text-secondary mb-1">Button Preview</label>
                                <div>
                                    <span id="newColorLiveBadge" class="badge px-3 py-1.5 fw-bold border shadow-sm" style="background-color: #0d9488; color: #ffffff; font-size: 0.85rem; border-color: rgba(0,0,0,0.15) !important;">
                                        Sample Color
                                    </span>
                                </div>
                            </div>
                            <div class="col-12 col-md-2">
                                <button type="submit" id="saveColorBtn" class="btn btn-success btn-sm w-100 fw-bold py-1.5 shadow-sm">
                                    <i class="bi bi-check-lg me-1"></i> Save Color
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Existing Colors Palette -->
                <h6 class="fw-bold text-dark mb-2 d-flex align-items-center justify-content-between">
                    <span><i class="bi bi-grid-fill text-primary me-1"></i> Active Color Buttons ({{ $colors->count() }})</span>
                    <span class="text-secondary small fw-normal">These colors appear as quick-add buttons in order bookings</span>
                </h6>
                <div class="d-flex flex-wrap gap-2 p-3 bg-white border rounded-3 modal-existing-colors-container" style="max-height: 280px; overflow-y: auto;">
                    @forelse($colors as $col)
                        <div class="d-inline-flex align-items-center gap-1.5 px-3 py-1.5 rounded-pill border shadow-xs" 
                             style="background-color: {{ $col->color_code }}; color: {{ $col->text_color }}; border-color: rgba(0,0,0,0.18) !important;">
                            <span class="fw-bold small">{{ $col->name }}</span>
                            <span class="font-monospace fs-8 opacity-75 ms-1">({{ $col->color_code }})</span>
                            @if(!$col->is_default)
                                <form method="POST" action="{{ route('orders.colors.destroy', $col) }}" class="d-inline ms-1" onsubmit="return confirm('Remove color {{ $col->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn p-0 text-reset lh-1 border-0 bg-transparent opacity-75 hover-opacity-100" title="Delete Color" style="font-size: 0.75rem;">
                                        <i class="bi bi-x-circle-fill"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <span class="text-secondary small">No colors defined yet.</span>
                    @endforelse
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const picker = document.getElementById('newColorPickerInput');
    const hexText = document.getElementById('newColorHexText');
    const nameInput = document.getElementById('newColorNameInput');
    const badge = document.getElementById('newColorLiveBadge');
    const addColorForm = document.getElementById('addNewColorForm');

    function calculateContrast(hex) {
        if (!hex) return '#ffffff';
        hex = hex.replace('#', '');
        if (hex.length === 3) hex = hex[0]+hex[0]+hex[1]+hex[1]+hex[2]+hex[2];
        const r = parseInt(hex.substring(0,2), 16) || 0;
        const g = parseInt(hex.substring(2,4), 16) || 0;
        const b = parseInt(hex.substring(4,6), 16) || 0;
        const yiq = ((r * 299) + ($g * 587) + ($b * 114)) / 1000;
        return (yiq >= 150) ? '#000000' : '#ffffff';
    }

    if (picker && badge) {
        function updatePreview() {
            const hex = picker.value;
            if (hexText) hexText.value = hex.toUpperCase();
            const textCol = calculateContrast(hex);
            badge.style.backgroundColor = hex;
            badge.style.color = textCol;
            const name = (nameInput && nameInput.value.trim()) ? nameInput.value.trim() : 'Sample Color';
            badge.textContent = name;
        }

        picker.addEventListener('input', updatePreview);
        if (nameInput) nameInput.addEventListener('input', updatePreview);
    }

    // AJAX Submission handler when inside Create or Edit order views
    if (addColorForm) {
        addColorForm.addEventListener('submit', function (e) {
            // Check if we are on order booking or edit page with dynamic palettes
            if (typeof colorPalette !== 'undefined' && Array.isArray(colorPalette)) {
                e.preventDefault();
                const saveBtn = document.getElementById('saveColorBtn');
                if (saveBtn) saveBtn.disabled = true;

                const formData = new FormData(addColorForm);

                fetch("{{ route('orders.colors.store') }}", {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (saveBtn) saveBtn.disabled = false;
                    if (data.success && data.color) {
                        const newCol = data.color;

                        // 1. Update in-memory colorPalette array
                        colorPalette.push({
                            id: newCol.id,
                            name: newCol.name,
                            color_code: newCol.color_code,
                            text_color: newCol.text_color
                        });

                        if (typeof defaultColors !== 'undefined' && !defaultColors.includes(newCol.name)) {
                            defaultColors.push(newCol.name);
                        }

                        // 2. Append new button to all .color-buttons-palette containers on page
                        document.querySelectorAll('.color-buttons-palette').forEach(palette => {
                            const newBtn = document.createElement('button');
                            newBtn.type = 'button';
                            newBtn.className = 'btn btn-sm fw-bold px-2.5 py-1 quick-add-color-btn shadow-xs';
                            newBtn.dataset.color = newCol.name;
                            newBtn.style.backgroundColor = newCol.color_code;
                            newBtn.style.color = newCol.text_color;
                            newBtn.style.border = '1px solid rgba(0,0,0,0.18)';
                            newBtn.style.borderRadius = '6px';
                            newBtn.style.fontSize = '0.8rem';
                            newBtn.textContent = newCol.name;
                            palette.appendChild(newBtn);
                        });

                        // 3. Append to all existing color-select dropdowns
                        document.querySelectorAll('.color-select').forEach(select => {
                            const opt = document.createElement('option');
                            opt.value = newCol.name;
                            opt.textContent = newCol.name;
                            select.appendChild(opt);
                        });

                        // 4. Append to modal list of colors
                        const modalList = document.querySelector('.modal-existing-colors-container');
                        if (modalList) {
                            const badgeEl = document.createElement('div');
                            badgeEl.className = 'd-inline-flex align-items-center gap-1.5 px-3 py-1.5 rounded-pill border shadow-xs';
                            badgeEl.style.backgroundColor = newCol.color_code;
                            badgeEl.style.color = newCol.text_color;
                            badgeEl.style.borderColor = 'rgba(0,0,0,0.18)';
                            badgeEl.innerHTML = `<span class="fw-bold small">${newCol.name}</span> <span class="font-monospace fs-8 opacity-75 ms-1">(${newCol.color_code})</span>`;
                            modalList.appendChild(badgeEl);
                        }

                        // Reset form & close modal
                        addColorForm.reset();
                        if (picker) picker.value = '#0d9488';
                        if (badge) {
                            badge.style.backgroundColor = '#0d9488';
                            badge.style.color = '#ffffff';
                            badge.textContent = 'Sample Color';
                        }
                        const modalEl = document.getElementById('manageColorsModal');
                        if (modalEl && typeof bootstrap !== 'undefined') {
                            const modalInstance = bootstrap.Modal.getInstance(modalEl);
                            if (modalInstance) modalInstance.hide();
                        }
                    } else {
                        alert(data.message || 'Error saving color.');
                    }
                })
                .catch(err => {
                    if (saveBtn) saveBtn.disabled = false;
                    console.error(err);
                    addColorForm.submit(); // Fallback to standard post
                });
            }
        });
    }
});
</script>
