import { toPng } from 'html-to-image';

const button = document.querySelector('[data-save-proof]');
const card = document.querySelector('[data-proof-card]');

if (button && card) {
    const label = button.querySelector('[data-proof-label]') ?? button;

    button.addEventListener('click', async () => {
        if (button.disabled) {
            return;
        }

        const original = label.textContent;
        button.disabled = true;
        label.textContent = 'Menyiapkan…';

        try {
            // Pastikan font web sudah selesai dimuat sebelum dirender.
            if (document.fonts?.ready) {
                await document.fonts.ready;
            }

            const options = {
                pixelRatio: 2,
                backgroundColor: '#fff8e7',
                cacheBust: true,
                style: {
                    width: '430px',
                    maxWidth: 'none',
                    margin: '0',
                    boxShadow: 'none',
                },
            };

            let dataUrl;

            try {
                dataUrl = await toPng(card, options);
            } catch (firstError) {
                // Sebagian browser memblokir embed font lintas-origin.
                dataUrl = await toPng(card, { ...options, skipFonts: true });
            }

            const link = document.createElement('a');
            link.download = button.dataset.filename || 'bukti-booking.png';
            link.href = dataUrl;
            document.body.appendChild(link);
            link.click();
            link.remove();

            label.textContent = 'Tersimpan!';
            window.setTimeout(() => {
                label.textContent = original;
                button.disabled = false;
            }, 1500);
        } catch (error) {
            console.error('Gagal menyimpan bukti booking sebagai PNG', error);
            label.textContent = 'Gagal — coba lagi';
            window.setTimeout(() => {
                label.textContent = original;
                button.disabled = false;
            }, 2200);
        }
    });
}
