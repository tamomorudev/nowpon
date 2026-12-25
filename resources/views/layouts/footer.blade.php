<footer id="footer" class="customer-footer">
    <div class="customer-footer__inner">
        <nav aria-label="フッターメニュー">
            <a href="{{ route('terms') }}">利用規約</a>
            <a href="{{ route('privacypolicy') }}">プライバシーポリシー</a>
            <a href="{{ route('contact') }}">お問い合わせ</a>
        </nav>
        @empty($landing)
            <a href="{{ url('/about/for-customers') }}">ナウポンとは</a>
        @endempty
        <small>© {{ date('Y') }} ナウポン</small>
    </div>
</footer>
