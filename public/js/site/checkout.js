/*
 * 決済ページ用処理。
 * Bladeからdata属性で渡されたStripe設定を使い、カード入力と決済API呼び出しを行う。
 */
document.addEventListener("DOMContentLoaded", function () {
    const root = document.getElementById("checkoutPayment");
    const payButton = document.getElementById("pay-button");
    const loading = document.getElementById("pay-loading");
    const errors = document.getElementById("card-errors");
    const cardElementContainer = document.getElementById("card-element");

    if (!root || !payButton || !loading || !errors || !cardElementContainer) return;

    const paymentUnknown = "決済結果を確認できません。再操作せず運営にお問い合わせください。";
    let cardLoadFailed = false;
    let cardReady = false;
    let cardReadyTimer = null;

    const showCardLoadError = function () {
        if (cardLoadFailed) return;

        cardLoadFailed = true;
        if (cardReadyTimer) {
            window.clearTimeout(cardReadyTimer);
        }
        cardElementContainer.replaceChildren();
        cardElementContainer.hidden = true;
        errors.textContent = "カード情報を読み込めませんでした。時間をおいてお試しください。";
        payButton.disabled = true;
    };

    const stripeKey = root.dataset.stripeKey ? root.dataset.stripeKey.trim() : "";
    if (!stripeKey || typeof Stripe === "undefined") {
        showCardLoadError();
        return;
    }

    let stripe;
    let cardElement;
    try {
        stripe = Stripe(stripeKey);
        const elements = stripe.elements();
        cardElement = elements.create("card", {
            hidePostalCode: true,
            style: {
                base: {
                    fontSize: "16px",
                    color: "#333"
                }
            }
        });

        payButton.disabled = true;
        cardElement.on("ready", function () {
            if (cardLoadFailed) return;

            cardReady = true;
            if (cardReadyTimer) {
                window.clearTimeout(cardReadyTimer);
            }
            payButton.disabled = false;
        });
        cardElement.mount("#card-element");
        cardReadyTimer = window.setTimeout(function () {
            if (!cardReady) {
                showCardLoadError();
            }
        }, 5000);
    } catch (error) {
        showCardLoadError();
        return;
    }

    const showError = function (message, retryable = true) {
        errors.textContent = message;
        payButton.disabled = !retryable;
        loading.hidden = true;
    };

    payButton.addEventListener("click", async function () {
        if (!cardReady || payButton.disabled) return;
        payButton.disabled = true;
        loading.hidden = false;
        errors.textContent = "";

        let requested = false;
        try {
            const { paymentMethod, error } = await stripe.createPaymentMethod({ type: "card", card: cardElement });
            if (error) {
                showError(error.message);
                return;
            }

            requested = true;
            const response = await fetch(root.dataset.chargeUrl, {
                method: "POST",
                headers: {
                    "Accept": "application/json",
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": root.dataset.csrfToken
                },
                body: JSON.stringify({
                    payment_method_id: paymentMethod.id,
                    cid: root.dataset.couponCode,
                    slot: root.dataset.slot,
                    fee: root.dataset.fee,
                    total: root.dataset.total
                })
            });

            if (response.status === 401 || response.status === 419) {
                showError("セッションが切れました。ページを更新して再度ログインしてください。", false);
                return;
            }
            const result = await response.json();
            // 販売状況が変わった場合は再送しない。カード拒否など入力を直せる場合だけ再試行を許可する。
            if (response.status === 409 || response.status === 422) {
                showError(result.message || "決済を完了できませんでした。", response.status === 422);
                return;
            }
            // 入力中に決済が停止された場合は、入力済みのカード情報も画面に残さない。
            if (response.status === 503 && result.code === "payment_unavailable") {
                cardReady = false;
                cardElement.destroy();
                cardElementContainer.hidden = true;
                showError(result.message, false);
                return;
            }
            // 決済結果が不明なときは再送しない。
            if (!response.ok || (!result.success && !result.requires_action) || !result.redirect) {
                showError(paymentUnknown, false);
                return;
            }
            // 画面内で認証が完了した場合も、サーバーで同じ決済を確定する。
            if (result.requires_action) {
                const { error: confirmError } = await stripe.handleCardAction(result.client_secret);
                if (confirmError) {
                    // 失敗時もサーバーで決済状況を確認し、取消確定前の再決済を防ぐ。
                    const callback = new URL(result.redirect, window.location.href);
                    callback.searchParams.set("aborted", "1");
                    window.location.assign(callback.href);
                    return;
                }
            }
            window.location.assign(result.redirect);
        } catch (error) {
            // 決済依頼後に通信が切れた場合は、結果が分からないまま再決済させない。
            if (requested) {
                showError(paymentUnknown, false);
            } else {
                showError("カード情報を確認できませんでした。もう一度お試しください。");
            }
        }
    });
});
