/**
 * Patch testing component for the Joomla! CMS
 *
 * @copyright   (C) 2023 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

if (typeof Joomla === 'undefined') {
    throw new Error('PatchTester JavaScript requires the Joomla core JavaScript API')
}

/**
 * EventListener which listens on submitPatch Button,
 * checks if it is an apply or revert method and
 * processes the patch action
 *
 * @param {Event} event
 */
document.querySelectorAll(".submitPatch").forEach((element) => element.addEventListener("click", (event) => {
  const element = document.getElementById('pull_id');
  const target = event.currentTarget;
  
  if (element) {
    element.value = parseInt(target.dataset.id);
  }

  Joomla.submitform(`${target.dataset.task}.${target.dataset.task}`);
}));

/**
 * Reload the list when the Fetch Data dialog is closed, to show the fetched pull requests
 *
 * @param {CustomEvent} event
 */
document.addEventListener('joomla-dialog:close', (event) => {
  if (event.target.src && event.target.src.includes('view=fetch')) {
    window.location.reload();
  }
});
