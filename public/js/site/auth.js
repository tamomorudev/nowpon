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
document.querySelector('.auth :is(input, select)[aria-invalid], .auth fieldset[aria-invalid] input')?.focus();
