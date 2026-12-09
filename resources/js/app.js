import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;
window.loadFaceGuard = (options) => import('./face-guard').then((m) => m.createFaceGuard(options));
window.loadStudentCardExporter = () => import('./student-card-exporter');
Alpine.start();

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
