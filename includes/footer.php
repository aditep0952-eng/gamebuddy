</div><!-- /.page-wrapper -->

<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div>
                <div class="footer-brand"><?= e($s['site_logo_emoji'] ?? '🎮') ?> <?= e($s['site_name'] ?? 'GameShop') ?></div>
                <p><?= e($s['site_description'] ?? 'ร้านขายไอดีเกมออนไลน์ที่น่าเชื่อถือ ราคาถูก ส่งไว ปลอดภัย 100%') ?></p>
                <div style="display:flex;gap:12px;margin-top:16px;">
                    <?php if(!empty($s['site_contact_facebook'])): ?>
                        <a href="<?= e($s['site_contact_facebook']) ?>" target="_blank" title="Facebook"><img src="https://cdn-icons-png.flaticon.com/512/733/733547.png" width="24" height="24"></a>
                    <?php endif; ?>
                    <?php if(!empty($s['site_contact_line'])): ?>
                        <a href="https://line.me/ti/p/~<?= e(str_replace('@', '', $s['site_contact_line'])) ?>" target="_blank" title="Line"><img src="https://cdn-icons-png.flaticon.com/512/124/124027.png" width="24" height="24"></a>
                    <?php endif; ?>
                    <?php if(!empty($s['site_contact_discord'])): ?>
                        <a href="<?= e($s['site_contact_discord']) ?>" target="_blank" title="Discord"><img src="https://cdn-icons-png.flaticon.com/512/2111/2111370.png" width="24" height="24"></a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="footer-links">
                <h4>ลิงก์ด่วน</h4>
                <ul>
                    <li><a href="/">หน้าแรก</a></li>
                    <li><a href="/categories.php">หมวดหมู่</a></li>
                    <li><a href="/topup.php">เติมเงิน</a></li>
                </ul>
            </div>
            <div class="footer-links">
                <h4>ช่วยเหลือ</h4>
                <ul>
                    <li><a href="#">วิธีสั่งซื้อ</a></li>
                    <li><a href="#">เงื่อนไขการใช้งาน</a></li>
                    <li><a href="/contact.php">ติดต่อเรา</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p><?= e($s['site_footer_text'] ?? '© ' . date('Y') . ' ' . ($s['site_name'] ?? 'GameShop') . '. All rights reserved.') ?></p>
        </div>
    </div>
</footer>

<!-- UI สวยๆ จาก SweetAlert2 สำหรับลูกค้าหน้าเว็บ -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    background: '#1a1b26',
    color: '#fff',
    didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer)
        toast.addEventListener('mouseleave', Swal.resumeTimer)
    }
});

document.addEventListener('DOMContentLoaded', () => {
    // แปลง alert เก่าๆ เป็น Toast มุมขวา
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(al => {
        let type = al.classList.contains('alert-success') ? 'success' : 'error';
        let text = al.innerText.replace(/(✅|⚠️|❌)\s*/g, ''); 
        
        Toast.fire({ icon: type, title: text });
        al.style.display = 'none';
    });
});

// ดักจับ confirm() ใน submit ของหน้าเว็บ
document.addEventListener('submit', function(e) {
    if (e.target.hasAttribute('onsubmit')) {
        let os = e.target.getAttribute('onsubmit');
        if (os.includes('return confirm(')) {
            e.preventDefault();
            let msgMatch = os.match(/confirm\(\s*['"](.*?)['"]\s*\)/);
            let msg = msgMatch ? msgMatch[1] : 'ยืนยันการดำเนินการ?';
            
            Swal.fire({
                title: 'ยืนยัน',
                text: msg,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#7c3aed',
                cancelButtonColor: '#475569',
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                background: '#151521',
                color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) {
                    e.target.removeAttribute('onsubmit');
                    let btn = e.submitter;
                    if(btn) btn.click(); else e.target.submit();
                }
            });
        }
    }
});

// ดักจับ confirm() ในปุ่มต่างๆ เช่น ปุ่มกดซื้อสินค้า
document.addEventListener('click', function(e) {
    let el = e.target.closest('a, button');
    if (el && el.hasAttribute('onclick')) {
        let oc = el.getAttribute('onclick');
        if (oc.includes('return confirm(')) {
            e.preventDefault();
            e.stopPropagation();
            let msgMatch = oc.match(/confirm\(\s*['"](.*?)['"]\s*\)/);
            let msg = msgMatch ? msgMatch[1] : 'ยืนยันการทำรายการ?';
            
            Swal.fire({
                title: 'ยืนยัน',
                text: msg,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#7c3aed',
                cancelButtonColor: '#475569',
                confirmButtonText: 'ยืนยันการสั่งซื้อ',
                cancelButtonText: 'ยกเลิก',
                background: '#151521',
                color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) {
                    el.removeAttribute('onclick');
                    el.click();
                }
            });
        }
    }
}, true);
</script>
<style>
/* แต่ง Popup ให้เข้ากับธีมหน้าร้าน */
div:where(.swal2-container) div:where(.swal2-popup) {
    border: 1px solid rgba(124, 58, 237, 0.2);
    border-radius: 16px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.5);
    font-family: 'Inter', 'Kanit', sans-serif;
}
.swal2-actions button { border-radius: 8px !important; }
</style>
<!-- Floating Contact Button -->
<div class="contact-float-wrapper">
    <div class="contact-channels" id="contactChannels">
        <?php if(!empty($s['site_contact_facebook'])): ?>
            <a href="<?= e($s['site_contact_facebook']) ?>" target="_blank" class="contact-item fb" title="Facebook Page">
                <img src="https://cdn-icons-png.flaticon.com/512/733/733547.png" width="30" height="30">
            </a>
        <?php endif; ?>
        <?php if(!empty($s['site_contact_line'])): ?>
            <a href="https://line.me/ti/p/~<?= e(str_replace('@', '', $s['site_contact_line'])) ?>" target="_blank" class="contact-item ln" title="Line Support">
                <img src="https://cdn-icons-png.flaticon.com/512/124/124027.png" width="30" height="30">
            </a>
        <?php endif; ?>
        <?php if(!empty($s['site_contact_discord'])): ?>
            <a href="<?= e($s['site_contact_discord']) ?>" target="_blank" class="contact-item ds" title="Discord Community">
                <img src="https://cdn-icons-png.flaticon.com/512/2111/2111370.png" width="30" height="30">
            </a>
        <?php endif; ?>
    </div>
    <button class="contact-toggle" onclick="this.parentElement.classList.toggle('active')">
        <span class="icon-open">💬</span>
        <span class="icon-close">✖️</span>
    </button>
</div>

<style>
.contact-float-wrapper {
    position: fixed;
    bottom: 30px;
    right: 30px;
    z-index: 9999;
}
.contact-toggle {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: var(--gradient-main);
    border: 2px solid rgba(255,255,255,0.2);
    box-shadow: 0 8px 32px rgba(0,0,0,0.3);
    color: white;
    font-size: 24px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
}
.contact-toggle:hover {
    transform: scale(1.1);
    box-shadow: 0 12px 40px rgba(0,0,0,0.4);
}
.contact-toggle .icon-close { display: none; }
.contact-float-wrapper.active .contact-toggle .icon-open { display: none; }
.contact-float-wrapper.active .contact-toggle .icon-close { display: flex; }
.contact-float-wrapper.active .contact-toggle { transform: rotate(180deg); background: #333; }

.contact-channels {
    position: absolute;
    bottom: 75px;
    right: 5px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    opacity: 0;
    visibility: hidden;
    transform: translateY(20px);
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.contact-float-wrapper.active .contact-channels {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}
.contact-item {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: white;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    transition: all 0.3s;
    overflow: hidden;
}
.contact-item:hover {
    transform: scale(1.15) translateX(-5px);
}
.contact-item img {
    object-fit: contain;
}
.contact-item.fb { background: #1877F2; }
.contact-item.ln { background: #00B900; }
.contact-item.ds { background: #5865F2; }
</style>
</body>
</html>
