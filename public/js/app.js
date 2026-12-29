// Aucun script dans les pages : la politique de sécurité (CSP) n'autorise que les fichiers du site.
document.querySelectorAll('[data-confirmer]').forEach((form) => {
    form.addEventListener('submit', (e) => {
        if (!window.confirm(form.dataset.confirmer)) e.preventDefault();
    });
});

// Envoie le formulaire dès qu'une valeur change ; son bouton ne sert que sans JavaScript.
document.querySelectorAll('[data-auto-envoi]').forEach((form) => {
    form.querySelectorAll('[data-sans-js]').forEach((b) => { b.hidden = true; });
    form.addEventListener('change', () => form.requestSubmit());
});

// L'adresse n'est utile que pour une livraison.
document.querySelectorAll('[data-mode-commande]').forEach((form) => {
    const bloc = form.querySelector('[data-si-livraison]');
    const ajuster = () => { bloc.hidden = form.querySelector('input[type=radio]:checked')?.value !== 'livraison'; };
    form.addEventListener('change', ajuster);
    ajuster();
});
