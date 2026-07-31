/**
 * Shared helpers for Move/Copy bulk file modals across pages.
 */
window.BulkFileActions = {
    getFileCard(fileId) {
        const safeId = typeof CSS !== 'undefined' && CSS.escape
            ? CSS.escape(String(fileId))
            : String(fileId).replace(/["\\]/g, '\\$&');
        return document.querySelector(`.file-card[data-file-id="${safeId}"]`)
            || document.querySelector(`.file-item[data-file-id="${safeId}"]`);
    },

    getFileName(card) {
        if (!card) return '';
        const nameEl = card.querySelector('.file-name')
            || card.querySelector('.file-link');
        if (nameEl) {
            return nameEl.textContent.replace(/📁/g, '').trim();
        }
        return card.dataset.fileName || card.dataset.fileId || '';
    },

    getThumbnailElement(card) {
        if (!card) return null;
        return card.querySelector('.file-thumbnail')
            || card.querySelector('img');
    },

    appendSelectedFilePreview(container, fileId) {
        const card = this.getFileCard(fileId);
        if (!card || !container) return;

        const fileName = this.getFileName(card);
        const fileDiv = document.createElement('div');
        fileDiv.className = 'file-item';

        const thumbnail = this.getThumbnailElement(card);
        if (thumbnail && thumbnail.src) {
            const img = document.createElement('img');
            img.className = 'file-thumb-preview';
            img.src = thumbnail.src;
            img.alt = fileName;
            fileDiv.appendChild(img);
        } else {
            const iconSpan = document.createElement('span');
            iconSpan.className = 'file-icon';
            const iconEl = card.querySelector('.file-icon');
            iconSpan.textContent = iconEl?.textContent.trim() || '📄';
            fileDiv.appendChild(iconSpan);
        }

        const nameSpan = document.createElement('span');
        nameSpan.className = 'file-name';
        nameSpan.textContent = fileName;
        fileDiv.appendChild(nameSpan);

        container.appendChild(fileDiv);
    },

    fillSelectedFilesLists(selectedFiles, listIds) {
        const ids = listIds || ['selectedFilesList', 'selectedCopyFilesList'];
        ids.forEach((listId) => {
            const container = document.getElementById(listId);
            if (!container) return;
            container.innerHTML = '';
            selectedFiles.forEach((fileId) => {
                this.appendSelectedFilePreview(container, fileId);
            });
        });
    },

    openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) modal.style.display = 'flex';
    },

    closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) modal.style.display = 'none';
    },

    prepareMoveCopyDialog(count, options) {
        const opts = options || {};
        if (opts.moveCountId) {
            const moveCount = document.getElementById(opts.moveCountId);
            if (moveCount) moveCount.textContent = count;
        }
        if (opts.copyCountId) {
            const copyCount = document.getElementById(opts.copyCountId);
            if (copyCount) copyCount.textContent = count;
        }
        if (opts.selectedFiles) {
            this.fillSelectedFilesLists(opts.selectedFiles, opts.listIds);
        }
        if (opts.moveSelectId) {
            const moveSelect = document.getElementById(opts.moveSelectId);
            if (moveSelect) moveSelect.value = '';
        }
        if (opts.copySelectId) {
            const copySelect = document.getElementById(opts.copySelectId);
            if (copySelect) copySelect.value = '';
        }
    }
};
