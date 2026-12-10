@if($pages->hasPages())
<nav class="pages" aria-label="Phân trang">
@if($pages->previousPageUrl())<a href="{{ $pages->previousPageUrl() }}">Trang trước</a>@endif
<span>Trang {{ $pages->currentPage() }} / {{ $pages->lastPage() }}</span>
@if($pages->nextPageUrl())<a href="{{ $pages->nextPageUrl() }}">Trang sau</a>@endif
</nav>
@endif
