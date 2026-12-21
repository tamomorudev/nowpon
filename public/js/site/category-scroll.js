'use strict';

// トップの写真と検索結果の絞り込みで、キーボード操作を共通にする。
function setupCategoryKeys(track, loop = false) {
  const items = [...track.children];

  function reveal(item) {
    const viewport = track.getBoundingClientRect();
    const bounds = item.getBoundingClientRect();
    if (bounds.left < viewport.left - 1) {
      track.scrollLeft += bounds.left - viewport.left;
    } else if (bounds.right > viewport.right + 1) {
      // 写真の一部だけが右にはみ出す場合も、スナップで元の位置に戻らないようにする。
      const overflow = bounds.right - viewport.right;
      const step = loop && items.length > 1 ? items[1].offsetLeft - items[0].offsetLeft : 0;
      track.scrollLeft += step ? Math.ceil(overflow / step) * step : overflow;
    }
  }

  // フォーカスしたカテゴリだけを見える位置へ移動し、ページの縦位置は保つ。
  track.addEventListener('focusin', event => reveal(event.target));
  track.addEventListener('keydown', event => {
    if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
    const item = event.target.closest('a');
    const index = items.indexOf(item);
    if (index < 0) return;
    const target = {
      ArrowLeft: items[index - 1] || (loop && items[items.length - 1]),
      ArrowRight: items[index + 1] || (loop && items[0]),
      Home: items[0],
      End: items[items.length - 1]
    }[event.key];
    if (target) {
      event.preventDefault();
      target.focus({preventScroll:true});
    }
  });
  return reveal;
}

// 検索結果の絞り込みは先頭・末尾で止め、選択中の項目を表示する。
function setupCategoryScroll(track) {
  const controls = track.closest('.categories').querySelector('.category-controls');
  const previous = controls.querySelector('[data-direction="-1"]');
  const next = controls.querySelector('[data-direction="1"]');
  const reveal = setupCategoryKeys(track);

  function updateArrows() {
    const limit = track.scrollWidth - track.clientWidth;
    previous.setAttribute('aria-disabled', String(track.scrollLeft <= 1));
    next.setAttribute('aria-disabled', String(track.scrollLeft >= limit - 1));
  }

  controls.addEventListener('click', event => {
    const button = event.target.closest('[data-direction]');
    if (!button || button.getAttribute('aria-disabled') === 'true') return;
    const direction = Number(button.dataset.direction);
    track.scrollBy({
      left: direction * track.clientWidth * .85,
      behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'
    });
  });
  track.addEventListener('scroll', updateArrows, {passive:true});
  controls.hidden = false;
  new ResizeObserver(() => {
    const selected = track.querySelector('[aria-current="true"]');
    if (selected) reveal(selected);
    updateArrows();
  }).observe(track);
  updateArrows();
}

const resultCategories = document.getElementById('coupon-result-categories');
if (resultCategories) setupCategoryScroll(resultCategories);
