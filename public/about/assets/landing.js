/* お客様向け・店舗向けページの画面例と機能紹介タブの操作。 */
(() => {
  'use strict';

  const year = document.getElementById('year');
  if (year) year.textContent = new Date().getFullYear();

  // スクリプトが使える時だけタブを表示し、それ以外は全機能の説明を読めるようにする。
  document.querySelectorAll('[data-demo-tabs]').forEach((group) => {
    const tabList = group.querySelector('[role="tablist"]');
    const tabs = [...tabList.querySelectorAll('[role="tab"]')];
    const selectTab = (selected, moveFocus = false) => {
      tabs.forEach((tab) => {
        const active = tab === selected;
        const panel = document.getElementById(tab.getAttribute('aria-controls'));
        tab.setAttribute('aria-selected', String(active));
        tab.tabIndex = active ? 0 : -1;
        if (panel) panel.hidden = !active;
      });
      if (moveFocus) selected.focus({ preventScroll: true });
    };
    tabs.forEach((tab, index) => {
      tab.addEventListener('click', () => selectTab(tab));
      tab.addEventListener('keydown', (event) => {
        let next;
        if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
        if (event.key === 'ArrowLeft') next = (index + tabs.length - 1) % tabs.length;
        if (event.key === 'Home') next = 0;
        if (event.key === 'End') next = tabs.length - 1;
        if (next !== undefined) {
          event.preventDefault();
          selectTab(tabs[next], true);
        }
      });
    });
    selectTab(tabs[0]);
    tabList.hidden = false;
  });

  // 実画面は静的な撮影素材。スマホでも読めるよう拡大表示し、実操作とは区別する。
  const screenLinks = document.querySelectorAll('a[data-screen-title]');
  const dialog = document.createElement('dialog');
  if (!screenLinks.length || typeof dialog.showModal !== 'function') return;
  dialog.className = 'lp-screen-dialog';
  dialog.setAttribute('aria-labelledby', 'lp-screen-title');
  dialog.innerHTML = `
    <div class="lp-screen-toolbar">
      <h2 id="lp-screen-title"></h2>
      <div class="lp-screen-actions">
        <button type="button" class="lp-screen-zoom">拡大する</button>
        <button type="button" class="lp-screen-close" aria-label="画面プレビューを閉じる">閉じる <span aria-hidden="true">×</span></button>
      </div>
    </div>
    <div class="lp-screen-scroll" role="region" tabindex="0" aria-label="画面画像。拡大後は上下左右にスクロールできます"><img alt=""></div>
  `;
  document.body.append(dialog);
  const title = dialog.querySelector('h2');
  const picture = dialog.querySelector('img');
  const viewport = dialog.querySelector('.lp-screen-scroll');
  const zoom = dialog.querySelector('.lp-screen-zoom');
  const close = dialog.querySelector('.lp-screen-close');
  let opener;

  const setZoom = (enlarged) => {
    dialog.classList.toggle('is-zoomed', enlarged);
    zoom.textContent = enlarged ? '全体を表示' : '拡大する';
  };
  screenLinks.forEach((link) => {
    link.setAttribute('aria-haspopup', 'dialog');
    link.addEventListener('click', (event) => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      opener = link;
      title.textContent = link.dataset.screenTitle || '実際の画面';
      picture.alt = link.closest('figure')?.querySelector('img')?.alt || title.textContent;
      picture.src = link.href;
      setZoom(false);
      document.documentElement.classList.add('lp-preview-open');
      dialog.showModal();
      viewport.scrollTo(0, 0);
      close.focus();
    });
  });
  zoom.addEventListener('click', () => {
    setZoom(!dialog.classList.contains('is-zoomed'));
  });
  close.addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', (event) => {
    if (event.target !== dialog) return;
    const bounds = dialog.getBoundingClientRect();
    if (event.clientX < bounds.left || event.clientX > bounds.right ||
        event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
  });
  dialog.addEventListener('close', () => {
    // 続けて開いた場合は、前の閉じる通知で新しい表示のスクロール固定を解除しない。
    if (dialog.open) return;
    document.documentElement.classList.remove('lp-preview-open');
    opener?.focus({ preventScroll: true });
  });
})();
