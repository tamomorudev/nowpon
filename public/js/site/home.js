'use strict';

// 前後に1画面分だけ表示用のコピーを置き、端でも同じ方向にスクロールする。
function initCarousel(track, {delay, controls = track.nextElementSibling}) {
  const dots = controls.querySelector('.pages');
  const slides = [...track.children];
  if (slides.length < 2) return;

  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const title = track.getAttribute('aria-label');
  let offsets = [];
  let period = 0;
  let copies = [];
  let requestedPage = null;
  const schedule = delay ? setupRotation(track, controls, delay, motion, advance) : () => {};

  // コピーは読み上げ・Tab移動・リンク操作の対象に含めない。
  function copySlide(slide) {
    const copy = slide.cloneNode(true);
    copy.inert = true;
    copy.style.scrollSnapAlign = 'none';
    return copy;
  }

  // 画面幅で表示枚数が変わったときだけ両端を作り直す。
  function updateCopies(count) {
    if (copies.length === 2 * count) return;
    copies.forEach(copy => copy.remove());
    copies = [];
    if (count) {
      const before = slides.slice(-count).map(copySlide);
      const after = slides.slice(0, count).map(copySlide);
      before[count - 1].style.scrollSnapAlign = 'end';
      after[0].style.scrollSnapAlign = 'start';
      track.prepend(...before);
      track.append(...after);
      copies = [...before, ...after];
    }

    // 末尾は最後のカードの右端に揃え、コピーと本来の項目が混在した位置では止めない。
    slides.forEach((slide, i) => {
      if (!count) slide.style.removeProperty('scroll-snap-align');
      else if (i === slides.length - 1) slide.style.scrollSnapAlign = 'end';
      else slide.style.scrollSnapAlign = i <= slides.length - count ? 'start' : 'none';
    });
  }

  function layout() {
    const viewport = track.getBoundingClientRect();
    const first = slides[0].getBoundingClientRect();
    const step = slides[1].getBoundingClientRect().left - first.left;
    if (!viewport.width || step <= 0) return;
    const span = viewport.width + (parseFloat(getComputedStyle(track).columnGap) || 0);
    const size = Math.max(1, Math.floor((span + 1) / step));
    const pages = Math.ceil(slides.length / size);
    const count = pages > 1 ? Math.ceil((span - 1) / step) : 0;
    const index = Math.round((viewport.left - first.left) / step);
    period = slides.length * step;
    updateCopies(count);

    // 新着は表示枚数ごとに送り、端が少し見えるカテゴリは送り幅を均等に分ける。
    const start = count * step;
    const limit = Math.max(0, period - span);
    offsets = Array.from({length: pages}, (_, i) => {
      if (i === pages - 1) return start + limit;
      const position = dots ? i * size : Math.round(i * limit / (pages - 1) / step);
      return start + position * step;
    });
    controls.hidden = !count;
    requestedPage = null;
    track.scrollTo({left: start + Math.min(limit, Math.max(0, index * step)), behavior: 'instant'});
    if (dots && dots.childElementCount !== offsets.length) {
      dots.replaceChildren();
      offsets.forEach((_, i) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.setAttribute('aria-label', title + ' ' + (i + 1) + 'ページ目');
        button.setAttribute('aria-controls', track.id);
        button.addEventListener('click', () => goToPage(i));
        dots.append(button);
      });
    }
    markPage();
    schedule();
  }

  function currentPage() {
    return offsets.reduce((closest, offset, i) =>
      Math.abs(offset - track.scrollLeft) < Math.abs(offsets[closest] - track.scrollLeft) ? i : closest, 0);
  }

  function markPage() {
    if (!dots) return;
    const index = currentPage();
    Array.from(dots.children).forEach((button, i) => button.setAttribute('aria-current', String(i === index)));
  }

  function goToPage(index) {
    if (offsets.length < 2) return;
    const target = (index + offsets.length) % offsets.length;
    const shift = index < 0 ? -period : index >= offsets.length ? period : 0;
    requestedPage = target;
    track.scrollTo({left: offsets[target] + shift, behavior: motion.matches ? 'instant' : 'smooth'});
    schedule();
  }

  function advance(direction) {
    goToPage((requestedPage ?? currentPage()) + direction);
  }

  controls.querySelector('.previous, [data-direction="-1"]').addEventListener('click', () => advance(-1));
  controls.querySelector('.next, [data-direction="1"]').addEventListener('click', () => advance(1));
  track.addEventListener('scroll', () => {
    if (offsets.length < 2) return;
    // 同じ内容が重なる瞬間に実際の項目へ戻し、次のスワイプに備える。
    const first = offsets[0];
    const last = offsets[offsets.length - 1];
    if (track.scrollLeft >= first + period - 1) track.scrollLeft = first;
    else if (track.scrollLeft <= last - period + 1) track.scrollLeft = last;
    if (requestedPage !== null && Math.abs(track.scrollLeft - offsets[requestedPage]) < 2) requestedPage = null;
    markPage();
  }, {passive:true});
  track.addEventListener('wheel', event => {
    requestedPage = null;
    if (event.deltaX) schedule();
  }, {passive:true});
  track.addEventListener('touchstart', () => { requestedPage = null; }, {passive:true});
  new ResizeObserver(layout).observe(track);
}

// バナーと新着はそれぞれの間隔で送る。操作中はその枠だけ止め、再開時も1周期待つ。
function setupRotation(track, controls, delay, motion, advance) {
  let timer;
  let inView = false;
  let hovering = false;
  let touching = false;
  const interactive = [track, controls];

  function schedule() {
    window.clearTimeout(timer);
    if (!inView || document.hidden || controls.hidden || motion.matches || hovering || touching) return;
    if (interactive.some(part => part.contains(document.activeElement))) return;
    // 切り替え開始時に次を予約し、アニメーションの長さを送り間隔に含める。
    timer = window.setTimeout(() => advance(1), delay);
  }

  document.addEventListener('visibilitychange', schedule);
  motion.addEventListener('change', schedule);
  for (const part of interactive) {
    // 店舗募集のリンクはバナー全体にあるが、マウスでの一時停止は案内ボタン上に限る。
    const hoverTarget = part.querySelector('[data-pause-on-hover]') || part;
    hoverTarget.addEventListener('pointerenter', event => {
      if (event.pointerType === 'mouse') { hovering = true; schedule(); }
    });
    hoverTarget.addEventListener('pointerleave', event => {
      if (event.pointerType === 'mouse') { hovering = false; schedule(); }
    });
    part.addEventListener('focusin', schedule);
    part.addEventListener('focusout', () => queueMicrotask(schedule));
  }

  for (const type of ['touchstart', 'touchend', 'touchcancel']) {
    track.addEventListener(type, event => {
      touching = event.touches.length > 0;
      schedule();
    }, {passive:true});
  }

  new IntersectionObserver(([entry]) => {
    inView = entry.isIntersecting;
    schedule();
  }).observe(track);
  return schedule;
}

const recent = document.getElementById('new-coupons');
if (recent) initCarousel(recent, {delay:6000});
initCarousel(document.querySelector('#hero-photos'), {delay:8000});
const categories = document.getElementById('category-items');
setupCategoryKeys(categories, true);
initCarousel(categories, {controls: document.querySelector('.category-controls')});
