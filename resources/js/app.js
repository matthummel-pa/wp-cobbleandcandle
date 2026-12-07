import Alpine from 'alpinejs'

const root = document.documentElement
const FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]),select,textarea,[tabindex]:not([tabindex="-1"])'

/* Locations from the Core plugin (printed by the Site Header as JSON). */
function readJson(id, fallback) {
  try { return JSON.parse(document.getElementById(id)?.textContent || '') } catch { return fallback }
}
const LOCATIONS = readJson('cobble-locations', [])

/* The visitor's location: ?loc= (what the server rendered), then their saved choice, then the first.
   The saved cookie is applied here rather than on the server so cached pages stay shareable. */
function initialLocation() {
  let saved = ''
  // cc_loc: the cookie's name before the 1.0 prefix change, so returning guests keep their house. The new name wins.
  const cookie = (name) => document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`))?.[1] || ''
  try { saved = decodeURIComponent(cookie('cobble_loc') || cookie('cc_loc')) } catch {}
  const wanted = new URLSearchParams(location.search).get('loc') || saved || root.dataset.loc || ''
  return Math.max(0, LOCATIONS.findIndex((l) => l.slug === wanted))
}

/* Site-wide state: the current location (§8), for the blocks still on Alpine (mobile bar, locations explorer).
   The source of truth is the Core plugin's "cobbleandcandle/site" Interactivity API store, which owns
   the location switcher and the open-now clock. This store mirrors it through document events:
   - cobble:location { index } and cobble:status { statuses } come from the Interactivity store;
   - setLocation() asks it with cobble:choose-location { slug }. If nothing answers (an older Core plugin, or a page
     without the store), it sets the location itself so the page keeps working. */
Alpine.store('site', {
  locations: LOCATIONS,
  current: initialLocation(),
  get loc() {
    return this.locations[this.current] || { name: '', phone: '', tel: '', map_url: '', order_url: '', order_links: [], status: { state: 'off', text: '' } }
  },
  setLocation(index) {
    const loc = this.locations[index]
    if (!loc) return
    const asked = new CustomEvent('cobble:choose-location', { detail: { slug: loc.slug }, cancelable: true })
    if (!document.dispatchEvent(asked)) return // Handled: cobble:location follows.
    this.current = index
    root.dataset.loc = loc.slug
    document.cookie = `cobble_loc=${encodeURIComponent(loc.slug)};path=/;max-age=31536000;samesite=lax`
    document.cookie = 'cc_loc=;path=/;max-age=0;samesite=lax' // The pre-1.0 cookie, so it can no longer win.
  },
  init() {
    document.addEventListener('cobble:location', (e) => {
      if (this.locations[e.detail?.index]) this.current = e.detail.index
    })
    document.addEventListener('cobble:status', (e) => {
      ;(e.detail?.statuses || []).forEach((status, i) => { if (this.locations[i] && status) this.locations[i].status = status })
    })
  },
})

/* ARIA tabs (menu teaser, menu page): arrows / Home / End, roving tabindex (HANDOFF §8). */
Alpine.data('tabs', () => ({
  active: 0,
  tabs() {
    return [...this.$root.querySelectorAll('[role="tab"]')]
  },
  select(index, focus = false) {
    this.active = index
    if (focus) this.$nextTick(() => this.tabs()[index]?.focus())
  },
  keys(event) {
    const count = this.tabs().length
    const go = (i) => { event.preventDefault(); this.select((i + count) % count, true) }
    const step = getComputedStyle(this.$el).direction === 'rtl' ? -1 : 1 // Arrows follow the reading direction.
    if (event.key === 'ArrowRight') go(this.active + step)
    else if (event.key === 'ArrowLeft') go(this.active - step)
    else if (event.key === 'Home') go(0)
    else if (event.key === 'End') go(count - 1)
  },
}))

/* The table request form, the room stay picker and the gallery lightbox moved to the Interactivity API in the Core
   plugin (blocks/reservations/view.js, blocks/room-details/view.js, js/gallery.js). */

/* Newsletter form: our own forms send without leaving the page; the service's own forms post normally. */
Alpine.data('newsletter', () => ({
  async submit(e) {
    if (this.$root.dataset.own !== '1') return
    const form = e.target
    if (!form.reportValidity()) {
      e.preventDefault()
      return
    }
    e.preventDefault()
    const status = this.$refs.status
    const button = this.$refs.button
    const label = button.querySelector('span')
    const original = label.textContent
    button.disabled = true
    label.textContent = this.$root.dataset.sending
    try {
      // getAttribute: the form has a field named action, which hides the form.action property.
      const res = await fetch(form.getAttribute('action'), { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'fetch', Accept: 'application/json' } })
      const data = await res.json()
      status.textContent = data.message
      status.classList.toggle('is-ok', data.status === 'ok')
      status.classList.toggle('is-bad', data.status !== 'ok')
      status.hidden = false
      if (data.status === 'ok') {
        form.reset()
        // A conversion for tag tools: the page does not reload, so there is no address to watch for.
        const done = { event: 'newsletter_signup', placement: this.$root.className.match(/nl--(\w+)/)?.[1] || '' }
        window.dataLayer = window.dataLayer || []
        window.dataLayer.push(done)
        document.dispatchEvent(new CustomEvent('cobble:track', { detail: done }))
      }
    } catch (err) {
      form.submit() // Anything unexpected: let the browser post it the usual way.
      return
    } finally {
      button.disabled = false
      label.textContent = original
    }
  },
}))

/* Reading progress on a journal post: a thin bar that fills as the article scrolls past. */
Alpine.data('readProgress', () => ({
  p: 0,
  init() {
    const article = this.$root.parentElement.querySelector('.jpost-text') || this.$root.parentElement
    let frame = 0
    const update = () => {
      frame = 0
      const r = article.getBoundingClientRect()
      const total = r.height - window.innerHeight * 0.6
      // A short post fits on one screen: the bar is full once its end is in view.
      this.p = total > 0 ? Math.min(1, Math.max(0, -r.top / total)) : (r.bottom <= window.innerHeight ? 1 : 0)
    }
    window.addEventListener('scroll', () => { if (!frame) frame = requestAnimationFrame(update) }, { passive: true })
    update()
  },
}))

/* Journal: categories, sort, search and page numbers swap the posts in place with a short fade. Real links stay in the
   markup, so without JavaScript (or on any error) the browser simply follows them. */
Alpine.data('journalFilter', () => ({
  busy: false,
  cache: new Map(),
  init() {
    history.replaceState({ journal: true }, '', location.href)
    window.addEventListener('popstate', (e) => {
      if (e.state && e.state.journal) this.go(location.href, false)
    })
  },
  link(e) {
    const a = e.target.closest('a')
    if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return
    if (!a.closest('[data-j="chips"], [data-j="sort"], .jpages')) return
    const url = new URL(a.href, location.href)
    if (url.origin !== location.origin) return
    e.preventDefault()
    if (this.busy) {
      location.href = url.href // A click during a swap just opens the page.
      return
    }
    this.go(url.href, true, a)
  },
  search(e) {
    const form = e.target.closest('.jsearch')
    if (!form) return
    e.preventDefault()
    const url = new URL(form.action, location.href)
    url.search = ''
    new FormData(form).forEach((v, k) => url.searchParams.set(k, v))
    this.go(url.href, true)
  },
  async fetchDoc(href) {
    if (!this.cache.has(href)) {
      const res = await fetch(href, { headers: { 'X-Requested-With': 'fetch' } })
      if (!res.ok) throw new Error('bad response')
      this.cache.set(href, new DOMParser().parseFromString(await res.text(), 'text/html'))
    }
    return this.cache.get(href)
  },
  async go(href, push, from) {
    if (this.busy) return
    this.busy = true
    const root = this.$root
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    const fading = [...root.querySelectorAll('.jfade')]
    fading.forEach((el) => el.classList.add('is-fading'))
    try {
      const [doc] = await Promise.all([this.fetchDoc(href), new Promise((r) => setTimeout(r, reduce ? 0 : 200))])
      const next = doc.querySelector('[x-data="journalFilter"]')
      if (!next) throw new Error('not a journal page')
      for (const key of ['head', 'feature', 'grid', 'extras']) {
        const old = root.querySelector(`[data-j="${key}"]`)
        const fresh = next.querySelector(`[data-j="${key}"]`)
        if (old && fresh) old.replaceChildren(...[...fresh.childNodes].map((n) => document.importNode(n, true)))
      }
      // Chips keep their place (and focus); only which one is current changes.
      const chipLinks = [...next.querySelectorAll('[data-j="chips"] a')]
      root.querySelectorAll('[data-j="chips"] a').forEach((a) => {
        const match = chipLinks.find((c) => c.getAttribute('href') === a.getAttribute('href'))
        if (match && match.hasAttribute('aria-current')) a.setAttribute('aria-current', match.getAttribute('aria-current'))
        else a.removeAttribute('aria-current')
      })
      const sort = root.querySelector('[data-j="sort"]')
      const wasSort = from && from.closest('[data-j="sort"]')
      const index = wasSort ? [...from.parentNode.children].indexOf(from) : -1
      const freshSort = next.querySelector('[data-j="sort"]')
      if (sort && freshSort) sort.replaceChildren(...[...freshSort.childNodes].map((n) => document.importNode(n, true)))
      if (index > -1) sort.querySelectorAll('a')[index]?.focus()
      const box = root.querySelector('.jsearch input[type="search"]')
      const freshBox = next.querySelector('.jsearch input[type="search"]')
      if (box && freshBox) box.value = freshBox.value
      document.title = doc.title
      if (push) history.pushState({ journal: true }, '', href)
      const count = root.querySelectorAll('.jgrid .jcard, .jfeat').length
      const template = (count === 1 ? root.dataset.statusOne : root.dataset.statusOther) || '%d'
      root.querySelector('[data-j="status"]').textContent = (root.querySelector('[data-j="head"] h1')?.textContent || '') + ' · ' + template.replace('%d', count)
      if (from && from.closest('.jpages')) {
        // The page-number link was replaced: put focus back at the top of the posts, so keyboard users keep their place.
        const heading = root.querySelector('[data-j="posts-heading"]')
        root.querySelector('.jr-list').scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' })
        heading?.focus({ preventScroll: true })
      }
    } catch (err) {
      location.href = href
      return
    } finally {
      requestAnimationFrame(() => fading.forEach((el) => el.classList.remove('is-fading')))
      this.busy = false
    }
  },
}))

/* Site Header drawer: focus trap, inert page, scroll lock, Esc, focus return (HANDOFF §8). */
Alpine.data('siteHeader', () => ({
  open: false,
  openDrawer() {
    this.open = true
    this.lockPage(true)
    this.$nextTick(() => this.$refs.drawer.querySelector(FOCUSABLE)?.focus())
  },
  closeDrawer() {
    if (!this.open) return
    this.open = false
    this.lockPage(false)
    this.$nextTick(() => this.$refs.burger?.focus())
  },
  lockPage(locked) {
    document.body.style.overflow = locked ? 'hidden' : ''
    // Everything except the block that holds the drawer (the header template part), or the drawer itself goes inert.
    document.querySelectorAll('.wp-site-blocks > *').forEach((el) => { if (!el.contains(this.$el)) el.inert = locked })
  },
  trap(event) {
    if (event.key !== 'Tab') return
    const items = [...this.$refs.drawer.querySelectorAll(FOCUSABLE)].filter((el) => el.offsetParent)
    const first = items[0]
    const last = items[items.length - 1]
    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus() }
    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus() }
  },
}))

/* Share links (event pages): copy the link, and the device's own share sheet where the browser has one. The other share
   links are plain anchors that open the service's own share page, so they need no script. */
Alpine.data('share', () => ({
  canShare: typeof navigator.share === 'function',
  note: '',
  timer: 0,
  say(text) {
    this.note = text
    clearTimeout(this.timer)
    this.timer = setTimeout(() => { this.note = '' }, 4000)
  },
  async copy() {
    const { url, copied } = this.$root.dataset
    try {
      await navigator.clipboard.writeText(url)
      this.say(copied)
    } catch {
      this.say(url) // No clipboard access: show the link so it can be copied by hand.
    }
  },
  async native() {
    const { url, title, text } = this.$root.dataset
    try { await navigator.share({ title, text, url }) } catch {} // Cancelling the sheet is not an error.
  },
}))

window.Alpine = Alpine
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

Alpine.start()
