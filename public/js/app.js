// Interaksi ringan: elemen muncul perlahan (600ms) saat masuk viewport,
// dan baris ledger yang bisa dibuka untuk menampilkan rincian.
document.addEventListener('DOMContentLoaded', () => {
    const pengamat = new IntersectionObserver((entri) => {
        entri.forEach((e) => {
            if (e.isIntersecting) {
                e.target.classList.add('tampak');
                pengamat.unobserve(e.target);
            }
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach((el) => pengamat.observe(el));

    document.querySelectorAll('tr.baris[data-buka]').forEach((baris) => {
        baris.addEventListener('click', () => {
            const rinci = document.getElementById(baris.dataset.buka);
            if (! rinci) return;
            const terbuka = rinci.classList.toggle('terbuka');
            baris.classList.toggle('terbuka', terbuka);
            baris.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
        });
    });
});
