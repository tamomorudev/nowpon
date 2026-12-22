// クーポン一覧の絞り込み。路線と駅はフォームを開いたときに取得する。
(() => {
    const form = document.getElementById('coupon-search');
    if (!form) return;

    const panel = form.closest('details');
    const { prefecture, station_line: line, station } = form.elements;
    const status = form.querySelector('[role="status"]');
    const retry = form.querySelector('[data-retry-stations]');
    const requests = new Map();
    const compact = window.matchMedia('(max-width: 680px)');
    const anchor = '#' + form.getAttribute('id');

    function updateStatus() {
        const failed = Array.from(requests.values()).some(request => request.failed);
        status.textContent = failed ? '路線・駅の候補を取得できませんでした。' : '';
        retry.hidden = !failed;
    }

    function resetSelect(select) {
        requests.delete(select);
        select.replaceChildren(new Option('指定しない', ''));
        select.removeAttribute('aria-busy');
    }

    async function loadOptions(select, params, collection, field) {
        const key = params.toString();
        const previous = requests.get(select);
        if (previous && previous.key === key && !previous.failed) return;

        const request = { key, failed: false };
        requests.set(select, request);
        select.setAttribute('aria-busy', 'true');
        updateStatus();
        try {
            const response = await fetch(form.dataset.stationsUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': form.dataset.csrf, 'Accept': 'application/json' },
                body: params
            });
            if (!response.ok) throw new Error('候補の取得に失敗しました');
            const data = await response.json();

            // 条件を選び直した間に届いた古い結果は、今の候補を上書きしない。
            if (requests.get(select) !== request) return;
            const selected = select.value;
            const options = data[collection].map(row => new Option(row[field], row[field]));
            if (selected && !options.some(option => option.value === selected)) {
                options.push(new Option(selected, selected));
            }
            select.replaceChildren(new Option('指定しない', ''), ...options);
            select.value = selected;
        } catch {
            if (requests.get(select) === request) request.failed = true;
        } finally {
            if (requests.get(select) === request) {
                select.removeAttribute('aria-busy');
                updateStatus();
            }
        }
    }

    function loadStations() {
        // 駅名だけで検索したURLから開いた場合も、選択済みの駅を維持する。
        station.disabled = !line.value && !station.value;
        if (!line.value) return;
        // 店舗登録と同じく、最寄り駅は店舗の所在県をまたいで選べる。
        const params = new URLSearchParams({ type: '2', line: line.value });
        loadOptions(station, params, 'stations', 'name');
    }

    function loadChoices() {
        const params = new URLSearchParams({ type: '3' });
        const selectedPrefecture = prefecture?.value ?? form.dataset.areaPrefecture;
        if (selectedPrefecture) {
            params.set('type', '1');
            params.set('prefecture', selectedPrefecture);
        }
        loadOptions(line, params, 'lines', 'line');
        loadStations();
    }

    prefecture?.addEventListener('change', () => {
        resetSelect(line);
        resetSelect(station);
        loadChoices();
    });
    line.addEventListener('change', () => {
        resetSelect(station);
        updateStatus();
        loadStations();
    });
    retry.addEventListener('click', loadChoices);
    panel.addEventListener('toggle', () => {
        if (panel.open) loadChoices();
    });

    // PCでは常に展開し、スマホへ切り替えたときは検索欄へのリンクを尊重する。
    compact.addEventListener('change', () => {
        panel.open = !compact.matches || location.hash === anchor;
    });

    // スマホで読み込み中に操作された開閉状態は上書きしない。
    if (!compact.matches) panel.open = true;
    if (panel.open) loadChoices();
})();
