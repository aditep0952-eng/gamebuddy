<?php if ($current_admin_page !== 'login'): ?>
</main>
<?php endif; ?>

<!-- UI สวยๆ จาก SweetAlert2 ทั่วทั้งระบบ -->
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
    // แปลง alert เก่าๆ เป็น Toast สวยๆ แทรกขึ้นมุมขวา
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(al => {
        let type = al.classList.contains('alert-success') ? 'success' : 'error';
        let text = al.innerText.replace(/(✅|⚠️|❌)\s*/g, ''); // ลบ emoji หน้าข้อความ
        
        Toast.fire({ icon: type, title: text });
        al.style.display = 'none'; // ซ่อน alert เดิม
    });
});

// ดักจับ confirm() แบบเก่า ทั้งใน submit และ click
document.addEventListener('submit', function(e) {
    if (e.target.hasAttribute('onsubmit')) {
        let os = e.target.getAttribute('onsubmit');
        if (os.includes('return confirm(')) {
            e.preventDefault();
            let msgMatch = os.match(/confirm\(\s*['"](.*?)['"]\s*\)/);
            let msg = msgMatch ? msgMatch[1] : 'ยืนยันการทำรายการ?';
            
            Swal.fire({
                title: 'ยืนยัน?',
                text: msg,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#7c3aed',
                cancelButtonColor: '#475569',
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                background: '#151521',
                color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) {
                    e.target.removeAttribute('onsubmit'); // ป้องกันลูป
                    let btn = e.submitter;
                    if(btn) btn.click(); else e.target.submit();
                }
            });
        }
    }
});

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
                title: 'ยืนยัน?',
                text: msg,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#7c3aed',
                cancelButtonColor: '#475569',
                confirmButtonText: 'ใช่เลย',
                cancelButtonText: 'ยกเลิก',
                background: '#151521',
                color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) {
                    el.removeAttribute('onclick'); // ป้องกันลูป
                    el.click();
                }
            });
        }
    }
}, true); // ใช้ capture phase ดักก่อนวิ่งเข้า click ธรรมดา
</script>
<style>
/* แต่งกล่องแจ้งเตือนให้ลุคพรีเมียม / ตัดขอบมน */
div:where(.swal2-container) div:where(.swal2-popup) {
    border: 1px solid rgba(124, 58, 237, 0.2);
    border-radius: 16px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.5);
    font-family: inherit;
}
.swal2-actions button { border-radius: 8px !important; }
</style>
</body>
</html>
