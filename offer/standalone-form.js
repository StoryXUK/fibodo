const form = document.getElementById('entry-form');
form.addEventListener('submit', async function(event) {
  event.preventDefault();
  const button = form.querySelector('button');
  if (button.disabled) return;
  const status = document.getElementById('status');
  const payload = new URLSearchParams(new FormData(form));
  payload.set('kind', 'standalone');
  payload.set('page', location.pathname.split('/').pop());
  payload.set('consent_statement', document.getElementById('consent').textContent.trim());
  if (payload.has('exercise')) payload.set('answer', payload.get('exercise'));
  button.disabled = true;
  status.textContent = 'Sending your details…';
  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), 50000);
  try {
    const response = await fetch('../partner-submission.php', {method:'POST', body:payload, signal:controller.signal});
    const result = await response.json();
    if (!response.ok || result.success !== true) {
      status.textContent = result.message || 'We could not confirm your submission. Please contact the organiser before retrying.';
      button.disabled = result.retryable !== true;
      return;
    }
    form.reset();
    status.textContent = payload.get('page') === 'offer.html'
      ? 'Thank you — your interest has been registered!'
      : 'Thank you — your entry has been received!';
    button.disabled = false;
  } catch (error) {
    status.textContent = 'We could not confirm your submission. Please contact the organiser before retrying.';
  } finally {
    clearTimeout(timeout);
  }
});
