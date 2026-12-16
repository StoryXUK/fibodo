(() => {
  const selector = document.querySelector('[data-billing-selector]');
  if (!selector) return;

  const prices = document.querySelectorAll('[data-monthly-price]');
  const copy = document.querySelectorAll('[data-billing-monthly][data-billing-annual]');
  const status = document.querySelector('[data-billing-status]');
  const currency = new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
    maximumFractionDigits: 0
  });

  selector.addEventListener('change', event => {
    if (event.target.name !== 'billing-period') return;
    const annual = event.target.value === 'annual';
    prices.forEach(price => {
      price.textContent = currency.format(Number(price.dataset.monthlyPrice) * (annual ? 10 : 1));
    });
    copy.forEach(element => {
      element.textContent = annual ? element.dataset.billingAnnual : element.dataset.billingMonthly;
    });
    status.textContent = annual ? 'Annual prices shown for 12 months.' : 'Monthly prices shown.';
  });
  selector.hidden = false;
})();
