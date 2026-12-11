(function (global) {
    'use strict';

    function formatBytes(bytes) {
        if (bytes < 1024) {
            return bytes + ' B';
        }
        if (bytes < 1024 * 1024) {
            return Math.round(bytes / 1024) + ' KB';
        }
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function loadImage(file) {
        return new Promise(function (resolve, reject) {
            var objectUrl = URL.createObjectURL(file);
            var img = new Image();

            img.onload = function () {
                URL.revokeObjectURL(objectUrl);
                resolve(img);
            };

            img.onerror = function (err) {
                URL.revokeObjectURL(objectUrl);
                reject(err);
            };

            img.src = objectUrl;
        });
    }

    function canvasToBlob(canvas, mimeType, quality) {
        return new Promise(function (resolve) {
            if (!canvas.toBlob) {
                resolve(null);
                return;
            }
            canvas.toBlob(function (blob) {
                resolve(blob);
            }, mimeType, quality);
        });
    }

    async function compressImage(file, options) {
        var opts = options || {};
        var maxWidth = Number(opts.maxWidth || 1280);
        var quality = Number(opts.quality || 0.75);

        if (!file || !file.type || file.type.indexOf('image/') !== 0) {
            return file;
        }

        var img = await loadImage(file);
        var width = img.naturalWidth || img.width;
        var height = img.naturalHeight || img.height;

        if (width > maxWidth) {
            height = Math.round(height * (maxWidth / width));
            width = maxWidth;
        }

        var canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;

        var ctx = canvas.getContext('2d');
        ctx.drawImage(img, 0, 0, width, height);

        // Gunakan image/webp terlebih dahulu, fallback ke image/jpeg jika tidak didukung
        var mimeType = 'image/webp';
        var ext = 'webp';
        var blob = await canvasToBlob(canvas, mimeType, quality);

        if (!blob || blob.type !== 'image/webp') {
            mimeType = 'image/jpeg';
            ext = 'jpg';
            blob = await canvasToBlob(canvas, mimeType, quality);
        }

        if (!blob) {
            return file;
        }

        var baseName = (file.name || 'foto').replace(/\.[^.]+$/, '');
        return new File([blob], baseName + '.' + ext, {
            type: mimeType,
            lastModified: Date.now()
        });
    }

    function updatePreview(input, file, originalSize) {
        var previewSelector = input.getAttribute('data-preview-target');
        var infoSelector = input.getAttribute('data-info-target');
        var previewEl = previewSelector ? document.querySelector(previewSelector) : null;
        var infoEl = infoSelector ? document.querySelector(infoSelector) : null;

        if (input._previewUrl) {
            URL.revokeObjectURL(input._previewUrl);
            input._previewUrl = null;
        }

        if (!file) {
            if (previewEl) {
                previewEl.classList.add('hidden', 'd-none');
                var imgHide = previewEl.tagName === 'IMG' ? previewEl : previewEl.querySelector('img');
                if (imgHide) {
                    imgHide.removeAttribute('src');
                }
            }
            if (infoEl) {
                infoEl.textContent = '';
            }
            return;
        }

        if (previewEl) {
            var imgEl = previewEl.tagName === 'IMG' ? previewEl : previewEl.querySelector('img');
            var url = URL.createObjectURL(file);
            input._previewUrl = url;
            if (imgEl) {
                imgEl.src = url;
            }
            previewEl.classList.remove('hidden', 'd-none');
        }

        if (infoEl) {
            var label = formatBytes(file.size);
            if (originalSize && originalSize !== file.size) {
                label = formatBytes(originalSize) + ' \u2192 ' + formatBytes(file.size);
            }
            infoEl.textContent = label + ' (' + (file.type === 'image/webp' ? 'WebP' : 'JPEG') + ')';
        }
    }

    function attachImageCompressor(input) {
        if (!input || input.dataset.compressorBound === '1') {
            return;
        }
        input.dataset.compressorBound = '1';

        var maxWidth = Number(input.getAttribute('data-max-width') || 1280);
        var quality = Number(input.getAttribute('data-quality') || 0.75);
        var form = input.form;

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (!file) {
                updatePreview(input, null);
                return;
            }

            if (!file.type || file.type.indexOf('image/') !== 0) {
                updatePreview(input, null);
                return;
            }

            var originalSize = file.size;
            var infoSelector = input.getAttribute('data-info-target');
            var infoEl = infoSelector ? document.querySelector(infoSelector) : null;
            if (infoEl) {
                infoEl.textContent = 'Mengompresi gambar...';
            }

            input._compressionPromise = compressImage(file, { maxWidth: maxWidth, quality: quality })
                .then(function (compressedFile) {
                    if (typeof DataTransfer !== 'undefined') {
                        var dt = new DataTransfer();
                        dt.items.add(compressedFile);
                        input.files = dt.files;
                    }
                    updatePreview(input, compressedFile, originalSize);
                    return compressedFile;
                })
                .catch(function () {
                    updatePreview(input, file, originalSize);
                    return file;
                })
                .finally(function () {
                    input._compressionPromise = null;
                });
        });

        if (form && form.dataset.compressorSubmitBound !== '1') {
            form.dataset.compressorSubmitBound = '1';
            form.addEventListener('submit', function (event) {
                var pending = Array.prototype.slice
                    .call(form.querySelectorAll('input[type="file"][data-image-compress]'))
                    .map(function (el) { return el._compressionPromise; })
                    .filter(Boolean);

                if (pending.length > 0) {
                    event.preventDefault();
                    Promise.all(pending).then(function () {
                        form.submit();
                    });
                }
            });
        }
    }

    function initAll() {
        var inputs = document.querySelectorAll('input[type="file"][data-image-compress]');
        for (var i = 0; i < inputs.length; i++) {
            attachImageCompressor(inputs[i]);
        }
    }

    global.ImageCompressor = {
        compressImage: compressImage,
        attachImageCompressor: attachImageCompressor,
        initAll: initAll
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})(window);
