<div class="custom-pagination mt-4">
    @if ($paginator->hasPages())
    <nav>
        <ul class="pagination d-flex flex-wrap justify-content-center">
            
            <!-- زر الصفحة السابقة -->
            <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                <a class="page-link" href="{{ $paginator->previousPageUrl() }}" aria-label="Previous">
                    <span aria-hidden="true">«</span>
                </a>
            </li>
            
            <!-- أرقام الصفحات -->
            @foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
            <li class="page-item {{ $page == $paginator->currentPage() ? 'active' : '' }}">
                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
            </li>
            @endforeach
            
            <!-- زر الصفحة التالية -->
            <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                <a class="page-link" href="{{ $paginator->nextPageUrl() }}" aria-label="Next">
                    <span aria-hidden="true">»</span>
                </a>
            </li>
            
        </ul>
    </nav>
    @endif
</div>

<style>
    .filter-box{
        border: #c6c9cc 1px solid;
        border-radius: 4px;
    }
    .product-img img{
        border-radius: 8%;
    }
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
