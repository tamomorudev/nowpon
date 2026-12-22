// 利用予定と過去の購入履歴は、それぞれ最後に見ていたページを保持する。
const historyTabs = document.querySelectorAll('.history-tabs button');
historyTabs.forEach((tab, index) => {
    tab.addEventListener('click', () => {
        historyTabs.forEach(button => {
            const selected = button === tab;
            button.setAttribute('aria-selected', String(selected));
            button.tabIndex = selected ? 0 : -1;
            document.getElementById(button.getAttribute('aria-controls')).hidden = !selected;
        });
    });
    tab.addEventListener('keydown', event => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        const next = historyTabs[1 - index];
        next.focus();
        next.click();
    });
});

// ダイアログを開くたびに選択中の注文で全項目を更新し、前の注文の入力は残さない。
const detail = document.getElementById('purchaseDetail');
const cancel = detail.querySelector('.purchase-cancel');
const form = cancel.querySelector('form');
const reason = form.elements.cancel_reason;
const check = form.querySelector('.cancel-check');
const confirmation = form.querySelector('.cancel-confirm');
const submit = form.querySelector('[type="submit"]');
const map = detail.querySelector('.detail-map');
const amounts = ['storeprice', 'serviceprice', 'totalprice', 'balance'];

function setConfirmation(visible) {
    confirmation.hidden = !visible;
    submit.disabled = !visible;
    check.hidden = visible;
}

document.querySelectorAll('.purchase-card').forEach(card => {
    card.addEventListener('click', () => {
        const order = card.dataset;
        const cancelled = order.cancelled === '1';
        const refunded = order.refunded === '1';
        const summary = detail.querySelector('.detail-summary');
        summary.replaceChildren(card.querySelector('.purchase-photo').cloneNode(true),
            card.querySelector('.purchase-info').cloneNode(true));

        // 予約のキャンセルと返金の確定は別に扱う。返金が確認できたときだけ明細から差し引く。
        detail.querySelector('#detailTitle').textContent = cancelled ? '購入詳細（キャンセル済み）' : '購入内容の詳細';
        detail.querySelector('.date-label').textContent = cancelled ? '利用予定日' : '利用日';
        detail.querySelectorAll('[data-active-only]').forEach(row => { row.hidden = cancelled; });
        detail.querySelectorAll('[data-cancelled-only]').forEach(row => { row.hidden = !cancelled; });
        detail.querySelector('.refund-amount-label').textContent = card.querySelector('.fee-label')?.textContent || '';
        detail.querySelector('.receipt-refund').hidden = !refunded;
        detail.querySelector('.receipt-label').textContent = cancelled && !refunded ? '購入時の合計' : '合計';
        detail.querySelector('.detail-store').hidden = !order.access && !order.address && !order.tel && !order.map;
        detail.querySelector('[data-field="tel"]').parentElement.hidden = !order.tel;
        const values = { ...order, balance: refunded ? 0 : order.serviceprice };
        detail.querySelectorAll('[data-field]').forEach(element => {
            const key = element.dataset.field;
            element.textContent = amounts.includes(key) ? Number(values[key]).toLocaleString('ja-JP') : values[key];
        });

        map.hidden = !order.map;
        map.dataset.url = order.map;
        form.reset();
        form.elements.purchase_id.value = order.purchaseId;
        form.elements.purchase_code.value = order.code;
        cancel.hidden = order.canCancel !== '1';
        cancel.open = false;
        setConfirmation(false);

        detail.showModal();
        detail.scrollTop = 0;
    });
});

// 地図は実際に展開したときだけ読み込み、閉じたら前の店舗の地図を破棄する。
map.addEventListener('toggle', () => {
    if (!map.open || map.hidden) {
        map.querySelector('iframe')?.remove();
        return;
    }
    const frame = document.createElement('iframe');
    frame.title = '店舗の地図';
    frame.src = map.dataset.url;
    frame.referrerPolicy = 'strict-origin-when-cross-origin';
    map.append(frame);
});

detail.querySelector('.detail-close').addEventListener('click', () => detail.close());
detail.addEventListener('close', () => { map.open = false; });
detail.addEventListener('click', event => {
    if (event.target !== detail) return;
    const rect = detail.getBoundingClientRect();
    if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) {
        detail.close();
    }
});

// 理由を変更した場合はもう一度確認してから送信する。先頭の理由の値は「0」。
reason.addEventListener('change', () => setConfirmation(false));
cancel.addEventListener('toggle', () => {
    if (!cancel.open) setConfirmation(false);
});
check.addEventListener('click', () => {
    if (!reason.reportValidity()) return;
    setConfirmation(true);
    confirmation.querySelector('.cancel-back').focus();
});
form.querySelector('.cancel-back').addEventListener('click', () => {
    setConfirmation(false);
    reason.focus();
});
form.addEventListener('submit', event => {
    if (cancel.hidden || confirmation.hidden || submit.disabled) {
        event.preventDefault();
        return;
    }
    submit.disabled = true;
});
