/**
 * Admin Panel Interactive Scripts
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. Mobile Sidebar Toggle
  const sidebarToggle = document.querySelector('.sidebar-toggle-btn');
  const adminSidebar = document.querySelector('.admin-sidebar');

  sidebarToggle?.addEventListener('click', () => {
    adminSidebar?.classList.toggle('open');
  });

  // 2. Auto-Slug Generator
  const titleInput = document.querySelector('#title');
  const slugInput = document.querySelector('#slug');

  if (titleInput && slugInput) {
    let slugManuallyEdited = slugInput.value.trim() !== '';

    slugInput.addEventListener('input', () => {
      slugManuallyEdited = slugInput.value.trim() !== '';
    });

    titleInput.addEventListener('input', () => {
      if (!slugManuallyEdited || slugInput.value.trim() === '') {
        const titleVal = titleInput.value;
        const generatedSlug = titleVal
          .toLowerCase()
          .trim()
          .replace(/[^\w\s-]/g, '')
          .replace(/[\s_-]+/g, '-')
          .replace(/^-+|-+$/g, '');
        slugInput.value = generatedSlug;
      }
    });
  }

  // 3. Image Upload Instant Preview
  const imageInputs = document.querySelectorAll('input[type="file"][data-preview]');
  imageInputs.forEach(input => {
    input.addEventListener('change', (e) => {
      const targetSelector = input.getAttribute('data-preview');
      const previewImg = document.querySelector(targetSelector);
      if (previewImg && input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = (event) => {
          previewImg.src = event.target.result;
          previewImg.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
      }
    });
  });

  // 3b. Video Upload Instant Preview
  const videoInput = document.querySelector('#video_file');
  const videoPreview = document.querySelector('#videoPreview');
  if (videoInput && videoPreview) {
    let activeVideoObjectUrl = null;
    videoInput.addEventListener('change', () => {
      if (activeVideoObjectUrl) {
        URL.revokeObjectURL(activeVideoObjectUrl);
        activeVideoObjectUrl = null;
      }
      if (videoInput.files && videoInput.files[0]) {
        activeVideoObjectUrl = URL.createObjectURL(videoInput.files[0]);
        videoPreview.src = activeVideoObjectUrl;
        videoPreview.style.display = 'block';
      } else {
        videoPreview.removeAttribute('src');
        videoPreview.style.display = 'none';
      }
    });
  }

  // 4. Delete Confirmation Helper
  const deleteForms = document.querySelectorAll('.delete-confirm-form');
  deleteForms.forEach(form => {
    form.addEventListener('submit', (e) => {
      const msg = form.getAttribute('data-confirm-msg') || 'Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.';
      if (!confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // 5. Multiple Gallery Image Preview
  const galleryInput = document.querySelector('#gallery');
  const galleryPreviewGrid = document.querySelector('#galleryPreviewGrid');

  if (galleryInput && galleryPreviewGrid) {
    let selectedFiles = new DataTransfer();

    galleryInput.addEventListener('change', (e) => {
      const newFiles = Array.from(e.target.files);
      newFiles.forEach(file => {
        // Cegah duplikat berdasarkan nama + ukuran
        const isDuplicate = Array.from(selectedFiles.files).some(
          f => f.name === file.name && f.size === file.size
        );
        if (!isDuplicate) {
          selectedFiles.items.add(file);
        }
      });

      // Update input files
      galleryInput.files = selectedFiles.files;
      renderGalleryPreviews();
    });

    function renderGalleryPreviews() {
      galleryPreviewGrid.innerHTML = '';
      const files = Array.from(selectedFiles.files);
      const countEl = document.querySelector('#galleryPreviewCount');

      if (files.length === 0) {
        galleryPreviewGrid.style.display = 'none';
        if (countEl) countEl.style.display = 'none';
        return;
      }

      galleryPreviewGrid.style.display = 'grid';
      if (countEl) {
        countEl.style.display = 'block';
        countEl.textContent = `${files.length} gambar dipilih — siap diupload`;
      }

      files.forEach((file, index) => {
        const reader = new FileReader();
        reader.onload = (ev) => {
          const card = document.createElement('div');
          card.className = 'gallery-preview-card';
          card.innerHTML = `
            <img src="${ev.target.result}" alt="${file.name}">
            <button type="button" class="gallery-preview-remove" data-index="${index}" title="Hapus gambar ini">
              <i class="fa-solid fa-xmark"></i>
            </button>
            <span class="gallery-preview-name">${file.name.length > 14 ? file.name.substring(0, 12) + '…' : file.name}</span>
          `;
          card.querySelector('.gallery-preview-remove').addEventListener('click', () => {
            removeFileFromSelection(index);
          });
          galleryPreviewGrid.appendChild(card);
        };
        reader.readAsDataURL(file);
      });
    }

    function removeFileFromSelection(removeIndex) {
      const newTransfer = new DataTransfer();
      Array.from(selectedFiles.files).forEach((file, idx) => {
        if (idx !== removeIndex) {
          newTransfer.items.add(file);
        }
      });
      selectedFiles = newTransfer;
      galleryInput.files = selectedFiles.files;
      renderGalleryPreviews();
    }
  }

  // 6. Delete Existing Gallery Image (separate form outside main form)
  const deleteGalleryBtns = document.querySelectorAll('.js-delete-gallery-item');
  const deleteGalleryForm = document.querySelector('#deleteGalleryImageForm');
  const deleteGalleryInput = document.querySelector('#deleteGalleryImageId');

  deleteGalleryBtns.forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const confirmed = confirm('Apakah Anda yakin ingin menghapus gambar ini dari galeri? Tindakan ini tidak dapat dibatalkan.');
      if (confirmed && deleteGalleryForm && deleteGalleryInput) {
        deleteGalleryInput.value = btn.getAttribute('data-id');
        deleteGalleryForm.submit();
      }
    });
  });
});
