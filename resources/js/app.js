import Alpine from 'alpinejs';
import Swal from 'sweetalert2';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;
window.Swal = Swal;

const baseSwalConfig = {
    confirmButtonColor: '#1B4A3F',
    cancelButtonColor: '#B9B6A8',
    background: '#F7F4EC',
    color: '#22261F',
    customClass: {
        popup: 'rounded-2xl border border-[#F1EDE0] shadow-xl',
        title: 'font-serif text-[#1B4A3F]',
        confirmButton: 'rounded-xl px-5 py-2.5 font-semibold',
        cancelButton: 'rounded-xl px-5 py-2.5 font-semibold text-[#22261F]',
    },
};

window.SorgaAlert = {
    success(title, text = '') {
        return Swal.fire({
            ...baseSwalConfig,
            icon: 'success',
            iconColor: '#1B4A3F',
            title,
            text,
            confirmButtonText: 'OK',
        });
    },
    error(title, text = '') {
        return Swal.fire({
            ...baseSwalConfig,
            icon: 'error',
            iconColor: '#C1543A',
            title,
            text,
            confirmButtonText: 'Tutup',
        });
    },
    warning(title, text = '') {
        return Swal.fire({
            ...baseSwalConfig,
            icon: 'warning',
            iconColor: '#E8A33D',
            title,
            text,
            confirmButtonText: 'Mengerti',
        });
    },
    async confirm(title, text = '', confirmText = 'Ya, Lanjutkan', cancelText = 'Batal') {
        const result = await Swal.fire({
            ...baseSwalConfig,
            icon: 'question',
            iconColor: '#B98B4E',
            title,
            text,
            showCancelButton: true,
            confirmButtonText: confirmText,
            cancelButtonText: cancelText,
            reverseButtons: true,
        });
        return result.isConfirmed;
    },
};

window.initLucideIcons = () => {
    createIcons({ icons });
};

document.addEventListener('DOMContentLoaded', () => {
    window.initLucideIcons();
});

Alpine.start();
