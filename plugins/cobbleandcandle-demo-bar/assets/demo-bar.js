/* Cobble & Candle Demo Bar: style switcher buttons and the close button. Plain JavaScript, no build step.
   A picked style is remembered per business kind (restaurant / tavern / B&B); the plugin's head script re-applies it
   before the page paints. */
(function () {
  var root = document.documentElement
  var key = root.dataset.kind ? 'rm-theme:' + root.dataset.kind : 'rm-theme'
  var bar = document.getElementById('cbdb')
  if (!bar) return
  var buttons = bar.querySelectorAll('[data-set-theme]')

  Array.prototype.forEach.call(buttons, function (btn) {
    btn.addEventListener('click', function () {
      var theme = btn.getAttribute('data-set-theme')
      root.dataset.theme = theme
      try { localStorage.setItem(key, theme) } catch (e) {}
      Array.prototype.forEach.call(buttons, function (b) {
        b.setAttribute('aria-pressed', String(b === btn))
      })
    })
  })

  var close = bar.querySelector('[data-demobar-close]')
  if (close) {
    close.addEventListener('click', function () {
      bar.hidden = true
      try { sessionStorage.setItem('rm-demobar', 'hidden') } catch (e) {}
    })
  }
})()
