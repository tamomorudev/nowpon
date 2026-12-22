// 確認用も含め、押したボタンに対応する欄だけを切り替える。
document.querySelectorAll('.password-toggle').forEach(button => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    button.hidden = false;
    const setVisible = visible => {
        input.type = visible ? 'text' : 'password';
        button.textContent = visible ? '隠す' : '表示';
    };
    button.addEventListener('click', () => setVisible(input.type === 'password'));

    // マイページで変更欄を閉じたときは、入力中のパスワードを送信・検証しない。
    const section = input.closest('.account-password');
    if (section) {
        input.disabled = !section.open;
        section.addEventListener('toggle', () => {
            input.disabled = !section.open;
            if (!section.open) {
                input.value = '';
                setVisible(false);
            }
        });
    }
});

// 送信後に入力エラーがあれば、最初の該当項目に戻す。
document.querySelector('.auth :is(input, select, textarea)[aria-invalid="true"], .auth fieldset[aria-invalid] input')?.focus();

// お問い合わせの二重送信を防ぎ、ブラウザの「戻る」で復元されたときは再入力できるようにする。
const contactForm = document.getElementById('contact-form');
if (contactForm) {
    const button = contactForm.querySelector('button[type="submit"]');
    const label = button.textContent;
    contactForm.addEventListener('submit', () => {
        contactForm.setAttribute('aria-busy', 'true');
        button.disabled = true;
        button.textContent = '送信中…';
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        contactForm.removeAttribute('aria-busy');
        button.disabled = false;
        button.textContent = label;
    });
}
