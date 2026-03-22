/* =============================================
   GAME BUDDY — Toast & Confirm System
   ============================================= */

// ── Toast Container ──
(function() {
    if (!document.querySelector('.toast-container')) {
        const container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
})();

// ── Toast Function ──
function showToast(type, title, message, duration = 4000) {
    const container = document.querySelector('.toast-container');
    const icons = {
        success: '✅',
        error: '❌',
        warning: '⚠️',
        info: 'ℹ️'
    };

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <span class="toast-icon">${icons[type] || '📢'}</span>
        <div class="toast-content">
            <strong>${title}</strong>
            ${message ? `<span>${message}</span>` : ''}
        </div>
        <button class="toast-close" onclick="dismissToast(this.parentElement)">✕</button>
        <div class="toast-progress"></div>
    `;

    container.appendChild(toast);

    // Auto dismiss
    setTimeout(() => dismissToast(toast), duration);
}

function dismissToast(toast) {
    if (!toast || toast.classList.contains('toast-out')) return;
    toast.classList.add('toast-out');
    setTimeout(() => toast.remove(), 300);
}

// ── Custom Confirm Modal ──
let confirmOverlay = null;

function showConfirm(options) {
    return new Promise((resolve) => {
        // Remove existing overlay
        if (confirmOverlay) confirmOverlay.remove();

        const {
            icon = '⚠️',
            title = 'ยืนยันการดำเนินการ',
            message = 'คุณแน่ใจหรือไม่?',
            confirmText = 'ยืนยัน',
            cancelText = 'ยกเลิก',
            type = 'danger' // danger, warning, primary
        } = options;

        const btnClass = type === 'danger' ? 'btn-danger' : type === 'warning' ? 'btn-warning' : 'btn-primary';

        confirmOverlay = document.createElement('div');
        confirmOverlay.className = 'confirm-overlay';
        confirmOverlay.innerHTML = `
            <div class="confirm-box">
                <span class="confirm-icon">${icon}</span>
                <h3>${title}</h3>
                <p>${message}</p>
                <div class="confirm-actions">
                    <button class="btn btn-secondary" id="cfm-cancel">${cancelText}</button>
                    <button class="btn ${btnClass}" id="cfm-ok">${confirmText}</button>
                </div>
            </div>
        `;

        document.body.appendChild(confirmOverlay);
        
        // Trigger animation
        requestAnimationFrame(() => {
            confirmOverlay.classList.add('active');
        });

        const cleanup = (result) => {
            confirmOverlay.classList.remove('active');
            setTimeout(() => {
                if (confirmOverlay) confirmOverlay.remove();
                confirmOverlay = null;
            }, 250);
            resolve(result);
        };

        confirmOverlay.querySelector('#cfm-ok').addEventListener('click', () => cleanup(true));
        confirmOverlay.querySelector('#cfm-cancel').addEventListener('click', () => cleanup(false));
        confirmOverlay.addEventListener('click', (e) => {
            if (e.target === confirmOverlay) cleanup(false);
        });
        
        // ESC key
        const escHandler = (e) => {
            if (e.key === 'Escape') {
                cleanup(false);
                document.removeEventListener('keydown', escHandler);
            }
        };
        document.addEventListener('keydown', escHandler);

        // Focus confirm button
        confirmOverlay.querySelector('#cfm-ok').focus();
    });
}

// ── Helper: Attach confirm to forms ──
function confirmForm(form, options) {
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const confirmed = await showConfirm(options);
        if (confirmed) {
            // Temporarily remove the event listener to allow real submit
            form.removeEventListener('submit', arguments.callee);
            form.submit();
        }
    });
}

// ── Auto-init: Convert old confirm() forms ──
document.addEventListener('DOMContentLoaded', function() {
    // Convert PHP flash alerts to toasts
    document.querySelectorAll('.alert').forEach(alert => {
        let type = 'info';
        let title = 'แจ้งเตือน';
        if (alert.classList.contains('alert-success')) { type = 'success'; title = 'สำเร็จ'; }
        else if (alert.classList.contains('alert-error')) { type = 'error'; title = 'ข้อผิดพลาด'; }
        else if (alert.classList.contains('alert-warning')) { type = 'warning'; title = 'คำเตือน'; }
        
        const text = alert.textContent.trim().replace(/^[✅⚠️❌ℹ️\s]+/, '');
        showToast(type, title, text, 5000);
        alert.remove();
    });

    // Convert onsubmit confirm() to custom confirm
    document.querySelectorAll('form[onsubmit]').forEach(form => {
        const onsubmit = form.getAttribute('onsubmit');
        const match = onsubmit.match(/confirm\(['"](.+?)['"]\)/);
        if (match) {
            form.removeAttribute('onsubmit');
            const msg = match[1].replace(/\\n/g, '\n');
            
            // Detect type from message
            let icon = '⚠️';
            let title = 'ยืนยันการดำเนินการ';
            let type = 'danger';
            
            if (msg.includes('ลบ')) {
                icon = '🗑️';
                title = 'ยืนยันการลบ';
                type = 'danger';
            } else if (msg.includes('Admin') || msg.includes('สิทธิ์')) {
                icon = '👑';
                title = 'เปลี่ยนสิทธิ์';
                type = 'warning';
            }

            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                const confirmed = await showConfirm({
                    icon: icon,
                    title: title,
                    message: msg,
                    confirmText: 'ยืนยัน',
                    cancelText: 'ยกเลิก',
                    type: type
                });
                if (confirmed) {
                    form.submit();
                }
            });
        }
    });
});
