const form = document.getElementById('entry-form');
const PRIZE_DRAW_PAGE = form.dataset.prizeDrawPage;
let submissionId = '';
function newSubmissionId() {
  if (globalThis.crypto && typeof globalThis.crypto.randomUUID === 'function') return globalThis.crypto.randomUUID();
  return Date.now().toString(36) + '-' + Math.random().toString(36).slice(2) + '-' + Math.random().toString(36).slice(2);
}
form.addEventListener('submit', async function(event) {
  event.preventDefault();
  const status = document.getElementById('status');
  const button = this.querySelector('button');
  if (button.disabled) return;
  submissionId = submissionId || newSubmissionId();
  const payload = new URLSearchParams(new FormData(this));
  payload.set('kind', 'prize');
  payload.set('page', PRIZE_DRAW_PAGE);
  if (payload.has('exercise')) payload.set('answer', payload.get('exercise'));
  payload.set('submission_id', submissionId);
  payload.set('consent_statement', document.getElementById('consent').textContent.trim());
  button.disabled = true;
  status.textContent = 'Sending your entry…';
  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), 95000);
  try {
    const response = await fetch('../partner-submission.php', {
      method: 'POST', body: payload, redirect: 'follow', signal: controller.signal
    });
    const result = await response.json();
    if (!response.ok || result.success !== true) {
      status.textContent = result.message || 'We could not confirm your entry. Please contact the organiser before retrying.';
      button.disabled = result.retryable !== true;
      return;
    }
    this.reset();
    submissionId = '';
    status.textContent = 'Thank you — your entry has been received!';
    button.disabled = false;
  } catch (error) {
    status.textContent = 'We could not confirm your entry. Please contact the organiser before retrying.';
  } finally {
    clearTimeout(timeout);
  }
});
