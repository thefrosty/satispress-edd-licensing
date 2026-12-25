/**
 * Updates the release status in the "Composer (SatisPress)" box when the block editor has saved the meta boxes. A
 * problem is an editor notice too, because the box can be closed.
 */
(({ a11y, apiFetch, data }) => {
  const ID = 'satispress-edd-release-status'
  const EDITOR = 'core/edit-post'
  const { createWarningNotice, removeNotice } = data.dispatch('core/notices')
  let wasSaving = false

  const update = async () => {
    const element = document.getElementById(ID)

    if (!element) {
      return
    }

    const { message, problem } = await apiFetch({ path: element.dataset.path })
    const hasChanged = element.textContent !== message

    element.textContent = message
    element.hidden = !message
    element.classList.toggle('notice-warning', problem)
    element.classList.toggle('notice-info', !problem)

    if (problem) {
      // The editor also reads its notices to screen readers.
      createWarningNotice(message, { id: ID })
      return
    }

    removeNotice(ID)

    if (hasChanged && message) {
      a11y.speak(message)
    }
  }

  data.subscribe(() => {
    const isSaving = data.select(EDITOR).isSavingMetaBoxes()

    if (wasSaving && !isSaving) {
      // The box keeps its last message if the request fails.
      update().catch(() => {})
    }

    wasSaving = isSaving
  }, EDITOR)
})(window.wp)
