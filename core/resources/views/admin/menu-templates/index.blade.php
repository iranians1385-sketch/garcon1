@extends('admin.layouts.main')
@section('title', 'قالب‌های منوی دیجیتال')
@section('content')
    <div class="row g-4">
        @forelse($templates as $temp)
            <div class="col-md-4 col-lg-3">
                <div class="card h-100">
                    <div class="card-header d-flex align-items-center justify-content-between gap-2">
                        <h5 class="mb-0 text-truncate">{{ $temp['name'] }}</h5>
                        @if($temp['is_private'])
                            <span class="badge bg-label-warning flex-shrink-0">خصوصی</span>
                        @else
                            <span class="badge bg-label-success flex-shrink-0">عمومی</span>
                        @endif
                    </div>
                    <div class="card-body">
                        <div class="menu-template-preview mb-3">
                            @if($temp['has_preview'])
                                <img src="{{ $temp['image'] }}" alt="{{ $temp['name'] }}" class="menu-template-preview__img">
                            @else
                                <div class="menu-template-preview__empty">
                                    <i class="icon-feather-image"></i>
                                    <span>بدون تصویر پیش‌نمایش</span>
                                </div>
                            @endif
                        </div>

                        <div class="text-muted small mb-3" dir="ltr">{{ $temp['folder'] }}</div>
                        @if(!empty($temp['description']))
                            <p class="small text-muted mb-3">{{ $temp['description'] }}</p>
                        @endif

                        <form action="{{ route('admin.menu-templates.preview') }}" method="post" enctype="multipart/form-data" class="d-grid gap-2">
                            @csrf
                            <input type="hidden" name="folder" value="{{ $temp['folder'] }}">
                            <input type="file" name="preview" accept="image/png,image/jpeg,image/jpg,image/webp" class="form-control form-control-sm" required>
                            <button type="submit" class="btn btn-primary btn-sm">
                                {{ $temp['has_preview'] ? 'به‌روزرسانی تصویر' : 'آپلود تصویر' }}
                            </button>
                        </form>

                        @if($temp['has_preview'])
                            <form action="{{ route('admin.menu-templates.preview.delete') }}" method="post" class="mt-2"
                                  onsubmit="return confirm('تصویر پیش‌نمایش حذف شود؟');">
                                @csrf
                                <input type="hidden" name="folder" value="{{ $temp['folder'] }}">
                                <button type="submit" class="btn btn-label-danger btn-sm w-100">حذف تصویر</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-warning mb-0">قالب منوی دیجیتالی یافت نشد.</div>
            </div>
        @endforelse
    </div>

    @push('styles_vendor')
        <style>
            .menu-template-preview {
                aspect-ratio: 3 / 4;
                border-radius: 0.5rem;
                overflow: hidden;
                background: #f1f5f9;
                border: 1px solid #e5e7eb;
            }
            .menu-template-preview__img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
            }
            .menu-template-preview__empty {
                width: 100%;
                height: 100%;
                display: grid;
                place-content: center;
                gap: 0.4rem;
                color: #94a3b8;
                text-align: center;
                font-size: 0.85rem;
            }
            .menu-template-preview__empty i {
                font-size: 1.75rem;
            }
        </style>
    @endpush

    @push('scripts_at_top')
        <script id="quick-sidebar-menu-js-extra">
            "use strict";
            var QuickMenu = {"page": "menu-templates"};
        </script>
    @endpush
@endsection
