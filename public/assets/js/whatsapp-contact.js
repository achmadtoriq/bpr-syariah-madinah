(function () {
    'use strict';

    const topicMessages = {
        'Informasi produk': 'Saya ingin mengetahui pilihan produk dan layanan BPRS Syariah Madinah. Mohon informasi produk yang sesuai dengan kebutuhan saya.',
        'Tabungan': 'Saya ingin mengetahui informasi tabungan syariah, termasuk persyaratan pembukaan rekening, akad, dan setoran awal. Mohon bantuannya.',
        'Deposito': 'Saya ingin mengetahui informasi deposito syariah, termasuk minimum penempatan, pilihan jangka waktu, dan estimasi bagi hasil. Mohon bantuannya.',
        'Pembiayaan': 'Saya ingin berkonsultasi mengenai pembiayaan syariah, termasuk pilihan pembiayaan, persyaratan pengajuan, dan simulasi angsuran. Mohon bantuannya.',
        'Layanan lainnya': 'Saya ingin berkonsultasi mengenai layanan perbankan lainnya di BPRS Syariah Madinah. Mohon bantuan petugas untuk informasi lebih lanjut.',
    };

    function buildMessage(name, topic, message) {
        return [
            'Assalamu’alaikum, BPRS Syariah Madinah.',
            '',
            'Nama: ' + name.trim(),
            'Topik: ' + topic.trim(),
            '',
            message.trim(),
        ].join('\n');
    }

    function init() {
        const trigger = document.getElementById('wa-contact-trigger');
        const dialog = document.getElementById('wa-contact-dialog');
        const form = document.getElementById('wa-contact-form');
        if (!trigger || !dialog || !form || typeof dialog.showModal !== 'function') return;

        const name = document.getElementById('wa-contact-name');
        const topic = document.getElementById('wa-contact-topic');
        const message = document.getElementById('wa-contact-message');
        const preview = document.getElementById('wa-contact-preview');
        const text = document.getElementById('wa-contact-text');
        const phone = document.getElementById('wa-contact-phone');
        const hint = document.getElementById('wa-contact-hint');
        let previousTemplate = topicMessages[topic.value] || '';

        // Desktop goes directly to the web client, avoiding the app-launch landing page.
        // Phones retain WhatsApp's supported click-to-chat link for app compatibility.
        if (/Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) {
            form.action = trigger.href;
            phone.disabled = true;
            hint.textContent = 'WhatsApp akan dibuka di perangkat Anda. Browser mungkin meminta izin untuk membuka aplikasi. Pesan tetap perlu Anda kirim sendiri.';
        }

        function updateMessage() {
            const content = buildMessage(name.value, topic.value, message.value);
            preview.textContent = content;
            text.value = content;
        }

        function applyTopicMessage() {
            const nextTemplate = topicMessages[topic.value] || '';
            // Only replace an empty message or an untouched generated template.
            if (message.value.trim() === '' || message.value === previousTemplate) {
                message.value = nextTemplate;
            }
            previousTemplate = nextTemplate;
            updateMessage();
        }

        topic.addEventListener('change', applyTopicMessage);
        applyTopicMessage();

        trigger.addEventListener('click', function (event) {
            event.preventDefault();
            updateMessage();
            dialog.showModal();
            dialog.scrollTop = 0;
            trigger.setAttribute('aria-expanded', 'true');
        });
        document.getElementById('wa-contact-close').addEventListener('click', function () { dialog.close(); });
        dialog.addEventListener('close', function () {
            trigger.setAttribute('aria-expanded', 'false');
            trigger.focus();
        });
        dialog.addEventListener('click', function (event) {
            if (event.target !== dialog) return;
            const bounds = dialog.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
        });
        form.addEventListener('input', updateMessage);
        form.addEventListener('change', updateMessage);
        form.addEventListener('submit', updateMessage);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
