<div class="custom-pagination mt-4">
    @if ($paginator->hasPages())
    <nav aria-label="Pagination">
        <ul class="pagination d-flex flex-wrap justify-content-center">
            
            <!-- زر الصفحة السابقة -->
            <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                @php
                $previousUrl = $paginator->onFirstPage() ? '#' : request()->fullUrlWithQuery(['page' => $paginator->currentPage() - 1]);
                @endphp
                <a class="page-link" href="{{ $previousUrl }}" aria-label="Previous" @if($paginator->onFirstPage()) aria-disabled="true" tabindex="-1" @endif>
                    <span aria-hidden="true">«</span>
                </a>
            </li>
            
            <!-- أرقام الصفحات -->
            @foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
            @php
            $url = request()->fullUrlWithQuery(['page' => $page]);
            @endphp
            <li class="page-item {{ $page == $paginator->currentPage() ? 'active' : '' }}">
                <a class="page-link" href="{{ $url }}" @if($page == $paginator->currentPage()) aria-current="page" @endif>{{ $page }}</a>
            </li>
            @endforeach
            
            <!-- زر الصفحة التالية -->
            <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                @php
                $nextUrl = $paginator->hasMorePages() ? request()->fullUrlWithQuery(['page' => $paginator->currentPage() + 1]) : '#';
                @endphp    
                <a class="page-link" href="{{ $nextUrl }}" aria-label="Next" @if(!$paginator->hasMorePages()) aria-disabled="true" tabindex="-1" @endif>
                    <span aria-hidden="true">»</span>
                </a>
            </li>
            
        </ul>
    </nav>
    @endif
</div>

<style>
    .page-link {
        color: #00acee !important; 
    }
    .active > .page-link {
        color: white !important; 
        border-color: #00acee !important;    
        background: #00acee !important;
    }
    .pagination  > .disabled  {
        opacity: 0.5;
    }
</style>
