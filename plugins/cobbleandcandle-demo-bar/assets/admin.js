/* Demo bar settings: choose or remove the strip photo (WordPress media library). */
(function () {
  var choose = document.getElementById('cbdb-photo-choose')
  var clear = document.getElementById('cbdb-photo-clear')
  var field = document.getElementById('cbdb-photo')
  var preview = document.getElementById('cbdb-photo-preview')
  if (!choose || !field || !window.wp || !wp.media) return
  var frame
  choose.addEventListener('click', function () {
    if (!frame) {
      frame = wp.media({ title: choose.textContent, library: { type: 'image' }, multiple: false })
      frame.on('select', function () {
        var a = frame.state().get('selection').first().toJSON()
        field.value = a.id
        var url = (a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url)
        preview.textContent = ''
        var img = document.createElement('img')
        img.src = url
        img.alt = ''
        img.width = 48
        img.height = 48
        img.style.cssText = 'border-radius:50%;vertical-align:middle'
        preview.appendChild(img)
      })
    }
    frame.open()
  })
  if (clear) {
    clear.addEventListener('click', function () {
      field.value = '0'
      preview.textContent = ''
    })
  }
})()
