(() => {
    const links = document.querySelectorAll('a[data-christmas-offer]');
    if (!links.length || typeof HTMLDialogElement === 'undefined' ||
        typeof HTMLDialogElement.prototype.showModal !== 'function') return;

    const dialog = document.createElement('dialog');
    dialog.className = 'christmas-lead-dialog';
    dialog.setAttribute('aria-labelledby', 'christmas-lead-title');
    dialog.innerHTML = `
        <h2 id="christmas-lead-title">Claim your Christmas offer</h2>
        <form class="christmas-lead-form" action="../christmas-offer-lead.php" method="post">
            <input type="hidden" name="offer">
            <label for="christmas-lead-name">Name</label>
            <input id="christmas-lead-name" name="name" autocomplete="name" maxlength="120" required>
            <label for="christmas-lead-business">Business</label>
            <input id="christmas-lead-business" name="business" autocomplete="organization" maxlength="120" required>
            <label for="christmas-lead-email">Email</label>
            <input id="christmas-lead-email" name="email" type="email" autocomplete="email" maxlength="254" required>
            <label for="christmas-lead-phone">Phone number</label>
            <input id="christmas-lead-phone" name="phone" type="tel" autocomplete="tel" maxlength="40" required>
            <p>We’ll use your details to respond to your offer enquiry. See our <a href="../privacy-policy.html">privacy policy</a>.</p>
            <div class="christmas-lead-actions">
                <button type="submit">Claim Christmas offer</button>
                <button class="christmas-lead-cancel" type="button">Cancel</button>
            </div>
        </form>`;
    document.body.append(dialog);
    const offer = dialog.querySelector('[name="offer"]');
    let opener;
    links.forEach(link => link.addEventListener('click', event => {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        opener = link;
        offer.value = link.dataset.christmasOffer;
        dialog.showModal();
        dialog.querySelector('[name="name"]').focus();
    }));
    dialog.querySelector('.christmas-lead-cancel').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => { if (opener) opener.focus(); });
})();
