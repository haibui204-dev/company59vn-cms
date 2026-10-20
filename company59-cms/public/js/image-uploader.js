/**
 * CMS Client-Side Image Optimizer, Uploader & Media Library Picker
 * Compresses images to WebP via Canvas before sending to server
 * Provides interactive Media Picker to select existing assets from Media Controller
 */

document.addEventListener('DOMContentLoaded', function () {
    initImageUploaders();
    if (window.AdminMediaPicker) {
        window.AdminMediaPicker.init();
    }
});

function initImageUploaders() {
    const containers = document.querySelectorAll('.cms-image-uploader-wrapper');
    containers.forEach(container => {
        setupSingleUploader(container);
    });

    const galleryContainers = document.querySelectorAll('.cms-gallery-uploader-wrapper');
    galleryContainers.forEach(container => {
        setupGalleryUploader(container);
    });
}

/**
 * Optimizes an image File using HTML5 Canvas and returns a Blob (WebP format).
 * Applies both maxWidth and maxHeight constraints to prevent oversized outputs.
 */
function optimizeImage(file, maxWidth = 1920, quality = 0.82) {
    return new Promise((resolve, reject) => {
        // SVG files or tiny icons don't need raster compression
        if (file.type === 'image/svg+xml' || file.type === 'image/gif') {
            return resolve(file);
        }

        const reader = new FileReader();
        reader.onerror = (err) => reject(err);
        reader.onload = (e) => {
            const img = new Image();
            img.onerror = (err) => reject(err);
            img.onload = () => {
                let width  = img.width;
                let height = img.height;

                const maxHeight = maxWidth * 2;

                if (width > maxWidth) {
                    height = Math.round((height * maxWidth) / width);
                    width  = maxWidth;
                }

                if (height > maxHeight) {
                    width  = Math.round((width * maxHeight) / height);
                    height = maxHeight;
                }

                const canvas = document.createElement('canvas');
                canvas.width  = width;
                canvas.height = height;

                const ctx = canvas.getContext('2d');
                ctx.imageSmoothingEnabled  = true;
                ctx.imageSmoothingQuality  = 'high';
                ctx.drawImage(img, 0, 0, width, height);

                // Export to WebP
                canvas.toBlob(
                    (blob) => {
                        if (blob) {
                            const webpFile = new File([blob], file.name.replace(/\.[^/.]+$/, "") + ".webp", {
                                type: 'image/webp',
                                lastModified: Date.now()
                            });
                            resolve(webpFile);
                        } else {
                            resolve(file);
                        }
                    },
                    'image/webp',
                    quality
                );
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    });
}

/**
 * Perform AJAX Upload to server
 */
async function uploadFileToServer(file, uploadUrl, csrfToken, moduleName = 'general') {
    const formData = new FormData();
    formData.append('image', file);
    formData.append('_token', csrfToken);
    formData.append('module', moduleName);

    const response = await fetch(uploadUrl, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    });

    if (!response.ok) {
        const errText = await response.text();
        throw new Error('Upload failed with status ' + response.status);
    }

    return await response.json();
}

/**
 * Setup Single Image Uploader Component
 */
function setupSingleUploader(wrapper) {
    if (wrapper.dataset.initialized) return;
    wrapper.dataset.initialized = "true";

    const dropzone = wrapper.querySelector('.dropzone');
    const fileInput = wrapper.querySelector('.file-input');
    const hiddenInput = wrapper.querySelector('.target-path-input');
    const previewImg = wrapper.querySelector('.preview-image');
    const previewContainer = wrapper.querySelector('.preview-container');
    const dropzoneContent = wrapper.querySelector('.dropzone-content');
    const statusText = wrapper.querySelector('.upload-status');
    const removeBtn = wrapper.querySelector('.btn-remove-image');
    const manualInputToggle = wrapper.querySelector('.btn-toggle-manual');
    const manualGroup = wrapper.querySelector('.manual-url-group');

    const uploadUrl = wrapper.dataset.uploadUrl;
    const csrfToken = wrapper.dataset.csrfToken;
    const moduleName = wrapper.dataset.module || 'general';
    const maxWidth = parseInt(wrapper.dataset.maxWidth || '1920', 10);
    const quality = parseFloat(wrapper.dataset.quality || '0.82');

    function openMediaPicker() {
        if (!window.AdminMediaPicker) return;
        window.AdminMediaPicker.open({
            mode: 'single',
            filter: moduleName,
            currentValue: hiddenInput.value,
            onSelect: function(item) {
                hiddenInput.value = item.file_path;
                previewImg.src = item.url || ('/' + item.file_path);
                dropzoneContent.style.display = 'none';
                previewContainer.style.display = 'flex';
                statusText.innerHTML = `<i class="fa-solid fa-circle-check"></i> Đã chọn từ Thư Viện: <strong>${item.file_name}</strong>`;
                statusText.style.color = '#0284c7';
                hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    }

    // Buttons to open media library
    wrapper.querySelectorAll('.btn-open-media-library, .btn-trigger-media-library, .btn-change-via-media').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            openMediaPicker();
        });
    });

    // Computer select button
    const btnSelectComp = wrapper.querySelector('.btn-select-computer');
    if (btnSelectComp) {
        btnSelectComp.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            fileInput.click();
        });
    }

    // Drag & Drop
    ['dragenter', 'dragover'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.add('dragover');
        }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.remove('dragover');
        }, false);
    });

    dropzone.addEventListener('drop', (e) => {
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            handleFileSelect(files[0]);
        }
    });

    dropzone.addEventListener('click', (e) => {
        if (e.target.closest('.btn-remove-image') || 
            e.target.closest('.btn-change-via-media') || 
            e.target.closest('.btn-open-media-library') || 
            e.target.closest('.btn-trigger-media-library') || 
            e.target.closest('.btn-toggle-manual') || 
            e.target.closest('.manual-url-group')) {
            return;
        }
        fileInput.click();
    });

    fileInput.addEventListener('change', () => {
        if (fileInput.files.length > 0) {
            handleFileSelect(fileInput.files[0]);
        }
    });

    if (removeBtn) {
        removeBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            hiddenInput.value = '';
            previewImg.src = '';
            previewContainer.style.display = 'none';
            dropzoneContent.style.display = 'flex';
            statusText.textContent = '';
            fileInput.value = '';
            hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    if (manualInputToggle) {
        manualInputToggle.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (manualGroup.style.display === 'none' || !manualGroup.style.display) {
                manualGroup.style.display = 'block';
            } else {
                manualGroup.style.display = 'none';
            }
        });
    }

    async function handleFileSelect(file) {
        if (!file.type.startsWith('image/')) {
            alert('Vui lòng chọn tệp hình ảnh hợp lệ (PNG, JPG, WebP, ...).');
            return;
        }

        try {
            statusText.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang tối ưu dung lượng WebP...';
            statusText.style.color = '#1e3a8a';

            const optimizedFile = await optimizeImage(file, maxWidth, quality);
            const oldSize = (file.size / 1024).toFixed(1);
            const newSize = (optimizedFile.size / 1024).toFixed(1);

            statusText.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Tối ưu: ${oldSize}KB ➔ <strong>${newSize}KB (WebP)</strong>. Đang tải lên...`;

            const result = await uploadFileToServer(optimizedFile, uploadUrl, csrfToken, moduleName);

            if (result.success) {
                hiddenInput.value = result.path;
                previewImg.src = result.url || ('/' + result.path);
                dropzoneContent.style.display = 'none';
                previewContainer.style.display = 'flex';
                statusText.innerHTML = `<i class="fa-solid fa-circle-check"></i> Tải lên thành công! Format WebP (${newSize}KB)`;
                statusText.style.color = '#15803d';
                hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
            } else {
                throw new Error(result.message || 'Tải lên thất bại.');
            }
        } catch (err) {
            console.error('Image Upload Error:', err);
            statusText.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i> Lỗi: ${err.message}`;
            statusText.style.color = '#b91c1c';
        }
    }
}

/**
 * Setup Multi-Image Gallery Uploader Component
 */
function setupGalleryUploader(wrapper) {
    if (wrapper.dataset.initialized) return;
    wrapper.dataset.initialized = "true";

    const dropzone = wrapper.querySelector('.dropzone');
    const fileInput = wrapper.querySelector('.gallery-file-input');
    const galleryItemsContainer = wrapper.querySelector('.gallery-items-container');
    const hiddenInputsContainer = wrapper.querySelector('.gallery-hidden-inputs');
    const statusText = wrapper.querySelector('.upload-status');

    const uploadUrl = wrapper.dataset.uploadUrl;
    const csrfToken = wrapper.dataset.csrfToken;
    const moduleName = wrapper.dataset.module || 'gallery';
    const fieldName = wrapper.dataset.fieldName || 'gallery_images';
    const maxWidth = parseInt(wrapper.dataset.maxWidth || '900', 10);
    const quality = parseFloat(wrapper.dataset.quality || '0.82');

    function addHiddenInput(path) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = fieldName + '[]';
        input.value = path;
        input.dataset.path = path;
        hiddenInputsContainer.appendChild(input);
    }

    function removeHiddenInput(path) {
        const inputs = hiddenInputsContainer.querySelectorAll(`input[data-path="${CSS.escape(path)}"]`);
        inputs.forEach(i => i.remove());
    }

    function renderGalleryItem(path) {
        const itemDiv = document.createElement('div');
        itemDiv.className = 'gallery-item';
        itemDiv.dataset.path = path;

        const src = path.startsWith('http') || path.startsWith('/') ? path : '/' + path;

        itemDiv.innerHTML = `
            <img src="${src}" alt="Gallery Image">
            <button type="button" class="btn-remove-gallery-item" title="Xóa ảnh này">&times;</button>
        `;

        itemDiv.querySelector('.btn-remove-gallery-item').addEventListener('click', () => {
            removeHiddenInput(path);
            itemDiv.remove();
        });

        galleryItemsContainer.appendChild(itemDiv);
    }

    function openMediaPickerForGallery() {
        if (!window.AdminMediaPicker) return;
        window.AdminMediaPicker.open({
            mode: 'gallery',
            filter: moduleName,
            onSelect: function(items) {
                if (Array.isArray(items)) {
                    items.forEach(item => {
                        addHiddenInput(item.file_path);
                        renderGalleryItem(item.file_path);
                    });
                    statusText.innerHTML = `<i class="fa-solid fa-circle-check"></i> Đã chèn ${items.length} ảnh từ Thư Viện Media!`;
                } else if (items && items.file_path) {
                    addHiddenInput(items.file_path);
                    renderGalleryItem(items.file_path);
                    statusText.innerHTML = `<i class="fa-solid fa-circle-check"></i> Đã chèn ảnh từ Thư Viện Media!`;
                }
                statusText.style.color = '#0284c7';
            }
        });
    }

    wrapper.querySelectorAll('.btn-open-media-library-gallery, .btn-trigger-media-library-gallery').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            openMediaPickerForGallery();
        });
    });

    const btnSelectComp = wrapper.querySelector('.btn-select-computer-gallery');
    if (btnSelectComp) {
        btnSelectComp.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            fileInput.click();
        });
    }

    // Render existing initial paths
    const initialPaths = wrapper.dataset.initialPaths;
    if (initialPaths) {
        initialPaths.split(',').map(s => s.trim()).filter(Boolean).forEach(p => {
            addHiddenInput(p);
            renderGalleryItem(p);
        });
    }

    // Drag & Drop events
    ['dragenter', 'dragover'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.add('dragover');
        }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.remove('dragover');
        }, false);
    });

    dropzone.addEventListener('drop', (e) => {
        const files = Array.from(e.dataTransfer.files);
        if (files.length > 0) {
            handleBatchFiles(files);
        }
    });

    dropzone.addEventListener('click', (e) => {
        if (e.target.closest('.btn-open-media-library-gallery') || e.target.closest('.btn-trigger-media-library-gallery')) {
            return;
        }
        fileInput.click();
    });

    fileInput.addEventListener('change', () => {
        const files = Array.from(fileInput.files);
        if (files.length > 0) {
            handleBatchFiles(files);
        }
    });

    async function handleBatchFiles(files) {
        const imageFiles = files.filter(f => f.type.startsWith('image/'));
        if (imageFiles.length === 0) return;

        statusText.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Đang tối ưu & tải lên ${imageFiles.length} hình ảnh...`;
        statusText.style.color = '#1e3a8a';

        for (let i = 0; i < imageFiles.length; i++) {
            const file = imageFiles[i];
            try {
                statusText.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Xử lý (${i + 1}/${imageFiles.length}): ${file.name}...`;
                const optimized = await optimizeImage(file, maxWidth, quality);
                const result = await uploadFileToServer(optimized, uploadUrl, csrfToken, moduleName);

                if (result.success) {
                    addHiddenInput(result.path);
                    renderGalleryItem(result.path);
                }
            } catch (err) {
                console.error('Gallery file upload error:', err);
            }
        }

        statusText.innerHTML = `<i class="fa-solid fa-circle-check"></i> Đã tải lên tất cả hình ảnh bộ sưu tập!`;
        statusText.style.color = '#15803d';
        fileInput.value = '';
    }
}

