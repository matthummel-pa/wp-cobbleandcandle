/* Front-end script of the theme. Every interactive block runs on the WordPress Interactivity API since 1.10.0: its
   stores ship with the Cobble & Candle Core plugin (plugins/cobbleandcandle-core/js and blocks/<name>/view.js) and load
   only on pages that use them. What is left here is site-wide and block-independent. */

/* Click tracking for Google Tag Manager and other tag tools: a click on an element with data-track="name" pushes
   { event: name, ...its data-track-* values } to window.dataLayer and fires a "cobble:track" event on document, so any script can
   listen. Nothing is sent anywhere by the theme itself, and nothing personal is in the values (only ids, names and places). */
document.addEventListener('click', (e) => {
  const el = e.target.closest('[data-track]')
  if (!el) return
  const data = { event: el.dataset.track }
  Object.entries(el.dataset).forEach(([key, value]) => {
    if (key.startsWith('track') && key !== 'track') {
      data[key.slice(5).replace(/([A-Z])/g, '_$1').replace(/^_/, '').toLowerCase()] = value
    }
  })
  window.dataLayer = window.dataLayer || []
  window.dataLayer.push(data)
  document.dispatchEvent(new CustomEvent('cobble:track', { detail: data }))
})
