<!-- Reusable Product SKU Camera Barcode Scanner Modal & Handler -->
<div class="modal fade" id="productBarcodeScannerModal" tabindex="-1" aria-labelledby="productBarcodeScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title fs-6 fw-bold mb-0" id="productBarcodeScannerModalLabel">
                    <i class="bi bi-camera me-2 text-warning"></i> Scan Product SKU Barcode (Camera)
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 text-center">
                <div class="alert alert-info py-2 small mb-3 text-start">
                    <i class="bi bi-info-circle me-1"></i> Point your mobile or webcam at the 7-digit SKU barcode tag on the product.
                </div>

                <!-- Video Viewport Container -->
                <div id="product-barcode-reader" style="width: 100%; min-height: 250px; background: #0f172a; border-radius: 8px; overflow: hidden;" class="mx-auto position-relative">
                    <div id="product-scanner-loading-spinner" class="position-absolute top-50 start-50 translate-middle text-white text-center">
                        <div class="spinner-border text-light mb-2" role="status"></div>
                        <div class="small fw-semibold">Accessing Camera...</div>
                    </div>
                </div>

                <!-- Scanner Status Message -->
                <div id="product-scanner-status" class="small text-muted mt-2 fw-semibold">
                    Align product barcode within frame
                </div>

                <!-- Manual SKU Fallback Input -->
                <div class="input-group input-group-sm mt-3">
                    <span class="input-group-text bg-light text-secondary"><i class="bi bi-upc-scan"></i></span>
                    <input type="text" id="modal-manual-product-sku-input" class="form-control font-monospace" placeholder="Or type SKU / Code (e.g. 1000001 or BC-01)..." autocomplete="off">
                    <button type="button" id="btn-modal-manual-product-apply" class="btn btn-primary fw-bold">Add Item</button>
                </div>
            </div>
            <div class="modal-footer py-2 bg-light d-flex justify-content-between align-items-center">
                <span class="small text-muted"><i class="bi bi-check2-circle text-success me-1"></i> Instant match &amp; auto-add to bill</span>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    (function() {
        let productQrScanner = null;
        let isProductScannerRunning = false;

        // Friendly Beep Audio Synthesizer
        function playProductScanBeep() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.type = "sine";
                osc.frequency.setValueAtTime(1150, ctx.currentTime); // High crisp beep
                gain.gain.setValueAtTime(0.25, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.18);
                osc.start();
                osc.stop(ctx.currentTime + 0.18);
            } catch (e) {
                // AudioContext restrictions fallback
            }
        }

        function handleProductBarcodeScanned(scannedCode) {
            if (!scannedCode) return;
            const clean = scannedCode.trim();

            const statusEl = document.getElementById('product-scanner-status');
            if (statusEl) {
                statusEl.innerHTML = '<span class="text-info fw-bold">Processing: ' + clean + '...</span>';
            }

            // Call parent page processScan
            if (typeof window.processScan === 'function') {
                playProductScanBeep();
                const success = window.processScan(clean, true); // true = called from modal

                if (success !== false) {
                    if (statusEl) {
                        statusEl.innerHTML = '<span class="text-success fw-bold"><i class="bi bi-check-circle-fill me-1"></i> Item Added: ' + clean + '</span>';
                    }

                    // Auto-close modal after small delay
                    setTimeout(function() {
                        const modalEl = document.getElementById('productBarcodeScannerModal');
                        const modalInstance = bootstrap.Modal.getInstance(modalEl);
                        if (modalInstance) {
                            modalInstance.hide();
                        }
                    }, 400);
                }
            } else {
                console.warn('processScan function not found on parent page.');
            }
        }

        function startProductCamera() {
            const statusEl = document.getElementById('product-scanner-status');
            const spinner = document.getElementById('product-scanner-loading-spinner');

            if (typeof Html5Qrcode === 'undefined') {
                if (statusEl) statusEl.innerHTML = '<span class="text-danger">Camera library not available. Use manual input below.</span>';
                if (spinner) spinner.style.display = 'none';
                return;
            }

            if (!productQrScanner) {
                productQrScanner = new Html5Qrcode("product-barcode-reader");
            }

            if (spinner) spinner.style.display = 'block';
            if (statusEl) statusEl.textContent = 'Starting camera...';

            const qrConfig = {
                fps: 15,
                qrbox: { width: 280, height: 160 },
                aspectRatio: 1.333334
            };

            productQrScanner.start(
                { facingMode: "environment" },
                qrConfig,
                function(decodedText) {
                    if (!isProductScannerRunning) return;
                    console.log("Product barcode scanned:", decodedText);
                    isProductScannerRunning = false; // Pause while processing
                    handleProductBarcodeScanned(decodedText);
                    setTimeout(function() {
                        isProductScannerRunning = true;
                    }, 1500);
                },
                function(err) {
                    // Frame scan noise, ignore
                }
            ).then(() => {
                isProductScannerRunning = true;
                if (spinner) spinner.style.display = 'none';
                if (statusEl) statusEl.textContent = 'Align product barcode within frame';
            }).catch(err => {
                console.error("Camera start error:", err);
                if (spinner) spinner.style.display = 'none';
                if (statusEl) {
                    statusEl.innerHTML = '<span class="text-danger small"><i class="bi bi-camera-video-off me-1"></i> Camera unavailable (' + (err.message || 'permission denied') + '). Enter SKU below.</span>';
                }
            });
        }

        function stopProductCamera() {
            isProductScannerRunning = false;
            if (productQrScanner) {
                productQrScanner.stop().catch(err => {}).finally(() => {
                    const spinner = document.getElementById('product-scanner-loading-spinner');
                    if (spinner) spinner.style.display = 'none';
                });
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const modalEl = document.getElementById('productBarcodeScannerModal');
            if (!modalEl) return;

            // Trigger buttons
            document.querySelectorAll('.btn-open-product-scanner').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const modal = new bootstrap.Modal(modalEl);
                    modal.show();
                });
            });

            modalEl.addEventListener('shown.bs.modal', function() {
                startProductCamera();
                const manualInput = document.getElementById('modal-manual-product-sku-input');
                if (manualInput) {
                    manualInput.value = '';
                    manualInput.focus();
                }
            });

            modalEl.addEventListener('hidden.bs.modal', function() {
                stopProductCamera();
            });

            // Manual Apply inside modal
            const applyBtn = document.getElementById('btn-modal-manual-product-apply');
            const manualInput = document.getElementById('modal-manual-product-sku-input');

            if (applyBtn && manualInput) {
                function applyManualModalInput() {
                    const val = manualInput.value.trim();
                    if (val) {
                        handleProductBarcodeScanned(val);
                    }
                }

                applyBtn.addEventListener('click', applyManualModalInput);
                manualInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        applyManualModalInput();
                    }
                });
            }
        });
    })();
</script>
