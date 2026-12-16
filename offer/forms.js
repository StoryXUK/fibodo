const form = document.querySelector('[data-offer-form]');
const status = document.getElementById('status');
form.addEventListener('submit', async (event) => {
  event.preventDefault();
  const button = form.querySelector('button');
  if (button.disabled) return;
  const payload = new URLSearchParams(new FormData(form));
  payload.set('kind', 'offer');
  payload.set('page', location.pathname.split('/').pop());
  payload.set('consent_statement', form.querySelector('.note').textContent.trim());
  button.disabled = true;
  status.textContent = 'Sending your enquiry…';
  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), 95000);
  try {
    const response = await fetch('../partner-submission.php', {method: 'POST', body: payload, signal: controller.signal});
    const result = await response.json();
    if (!response.ok || result.success !== true) {
      status.textContent = result.message || 'We could not confirm your enquiry. Please contact the business before retrying.';
      button.disabled = result.retryable !== true;
      return;
    }
    status.textContent = 'Thank you. Your enquiry has been sent.';
    form.reset();
    button.disabled = false;
  } catch (error) {
    status.textContent = 'We could not confirm your enquiry was sent. Please contact the business before retrying.';
  } finally {
    clearTimeout(timeout);
  }
});
