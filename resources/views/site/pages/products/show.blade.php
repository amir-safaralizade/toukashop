@extends('layout.app')

@section('styles')
    <style>
        .breadcrumb {
            background-color: transparent;
            padding: 15px 0;
        }

        .breadcrumb-item {
            color: var(--dark-color);
            text-decoration: none;
        }

        .breadcrumb-item a {
            color: var(--primary-color);
            text-decoration: none;
        }

        .product-gallery {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .main-image {
            height: 500px;
            object-fit: cover;
            width: 100%;
        }

        .thumbnail-container {
            display: flex;
            margin-top: 15px;
        }

        .thumbnail {
            width: 80px;
            height: 80px;
            object-fit: cover;
            margin-left: 10px;
            border-radius: 10px;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }

        .thumbnail:hover,
        .thumbnail.active {
            border-color: var(--primary-color);
        }

        .product-info {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .single-pro-product-title {
            font-weight: 900;
            font-size: 2rem;
            margin-bottom: 15px;
        }

        .product-meta {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }

        .rating {
            color: var(--accent-color);
            margin-left: 15px;
        }

        .review-count {
            color: #777;
            font-size: 0.9rem;
        }

        .price-container {
            margin: 25px 0;
        }

        .single-pro-current-price {
            font-weight: 900;
            font-size: 2rem;
            color: var(--primary-color);
        }

        .old-price {
            text-decoration: line-through;
            color: #999;
            font-size: 1.2rem;
            margin-right: 15px;
        }

        .discount-badge {
            background-color: var(--accent-color);
            color: var(--dark-color);
            padding: 5px 15px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.9rem;
        }

        .product-description {
            margin: 30px 0;
            line-height: 1.8;
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            margin: 25px 0;
        }

        .quantity-btn {
            width: 40px;
            height: 40px;
            border: 1px solid #ddd;
            background: none;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .quantity-input {
            width: 60px;
            height: 40px;
            text-align: center;
            border: 1px solid #ddd;
            border-left: none;
            border-right: none;
        }

        .action-btns {
            display: flex;
            margin-top: 30px;
        }

        .s-p-add-to-cart {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 700;
            margin-left: 15px;
            transition: all 0.3s ease;
        }

        .s-p-add-to-cart:hover {
            background-color: #e05a5a;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .wishlist-btn {
            background: none;
            border: 2px solid #ddd;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #777;
            transition: all 0.3s ease;
        }

        .wishlist-btn:hover {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .product-meta-info {
            margin: 30px 0;
            padding: 20px 0;
            border-top: 1px solid #eee;
            border-bottom: 1px solid #eee;
        }

        .meta-item {
            display: flex;
            margin-bottom: 15px;
        }

        .meta-item:last-child {
            margin-bottom: 0;
        }

        .meta-icon {
            width: 40px;
            height: 40px;
            background-color: rgba(78, 205, 196, 0.1);
            color: var(--secondary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 15px;
            flex-shrink: 0;
        }

        .product-tabs {
            margin: 60px 0;
        }

        .nav-tabs {
            border-bottom: none;
            justify-content: center;
        }

        .nav-tabs .nav-link {
            border: none;
            color: #777;
            font-weight: 700;
            padding: 15px 25px;
            position: relative;
            margin: 0 5px;
        }

        .nav-tabs .nav-link:after {
            display: none;
        }

        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            background: none;
        }

        .nav-tabs .nav-link.active:before {
            content: '';
            position: absolute;
            width: 50%;
            height: 3px;
            bottom: 0;
            right: 25%;
            background-color: var(--primary-color);
            border-radius: 3px;
        }

        .tab-content {
            padding: 40px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-top: 20px;
        }

        /* Images and tables from the panel editor must not overflow the description tab. */
        .product-description-content img {
            max-width: 100%;
            height: auto;
        }

        .product-description-content table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
        }

        .product-description-content th,
        .product-description-content td {
            border: 1px solid #dee2e6;
            padding: .5rem;
        }

        .related-products {
            margin: 60px 0;
        }

        .section-title {
            font-weight: 900;
            color: var(--dark-color);
            position: relative;
            display: inline-block;
            margin-bottom: 50px;
        }

        .section-title:after {
            content: '';
            position: absolute;
            width: 50%;
            height: 4px;
            bottom: -15px;
            right: 0;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border-radius: 2px;
        }

        .product-card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            margin-bottom: 30px;
            background: white;
        }

        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }

        .product-img {
            height: 200px;
            object-fit: cover;
            transition: all 0.5s ease;
        }

        .product-card:hover .product-img {
            transform: scale(1.05);
        }

        .product-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background-color: var(--accent-color);
            color: var(--dark-color);
            padding: 5px 15px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.8rem;
        }

        .price {
            font-weight: 900;
            color: var(--primary-color);
            font-size: 1.3rem;
        }

        .old-price {
            text-decoration: line-through;
            color: #999;
            font-size: 0.9rem;
        }

        footer {
            background-color: var(--dark-color);
            color: white;
            padding: 80px 0 30px;
        }

        .footer-logo {
            font-weight: 900;
            font-size: 2rem;
            color: white;
            margin-bottom: 20px;
            display: inline-block;
        }

        .footer-links h5 {
            font-weight: 700;
            margin-bottom: 20px;
            position: relative;
            display: inline-block;
        }

        .footer-links h5:after {
            content: '';
            position: absolute;
            width: 50%;
            height: 2px;
            bottom: -8px;
            right: 0;
            background: var(--primary-color);
        }

        .footer-links ul {
            list-style: none;
            padding: 0;
        }

        .footer-links li {
            margin-bottom: 10px;
        }

        .footer-links a {
            color: #ddd;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .footer-links a:hover {
            color: var(--accent-color);
            padding-right: 5px;
        }

        .social-icons a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            color: white;
            margin-left: 10px;
            transition: all 0.3s ease;
        }

        .social-icons a:hover {
            background-color: var(--primary-color);
            transform: translateY(-3px);
        }

        /* Animation */
        @keyframes pulse {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.05);
            }

            100% {
                transform: scale(1);
            }
        }

        .pulse-animation {
            animation: pulse 2s infinite;
        }

        /* استایل‌های جدید برای بخش‌های رنگ، سایز و سایر ویژگی‌ها */
        .size-options,
        .product-color-options,
        .product-attribute-options {
            margin: 20px 0;
        }

        .size-options h5,
        .product-color-options h5,
        .product-attribute-options h5 {
            font-weight: 700;
            margin-bottom: 15px;
            color: var(--dark-color);
        }

        .size-options-container,
        .color-options-container,
        .attribute-options-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .size-option {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            border: 2px solid #ddd;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .size-option:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }

        .size-option.active {
            border-color: var(--primary-color);
            background-color: rgba(233, 69, 96, 0.1);
            color: var(--primary-color);
        }

        /* ============================================ */
        /* استایل‌های باکس‌های رنگی - بدون متن زیر باکس */
        /* ============================================ */
        
        .color-options-container {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .color-option-box {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 6px;
            border: 2px solid #e0e0e0;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
            width: auto;
            min-height: 48px;
            gap: 8px;
            border-radius: 12px;
            padding: 6px 12px;
        }

        .color-option-box:hover {
            border-color: var(--primary-color);
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .color-option-box.active {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(233, 69, 96, 0.25);
            transform: scale(1.05);
        }

        .variant-option-unavailable {
            display: none !important;
        }

        .attribute-select option:disabled {
            display: none;
        }

        .color-box {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 1px solid rgba(0, 0, 0, 0.1);
            display: block;
            transition: transform 0.3s ease;
        }

        .color-option-box:hover .color-box {
            transform: scale(1.05);
        }

        /* ============================================ */

        .attribute-select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 10px;
            background-color: white;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .attribute-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(233, 69, 96, 0.1);
            outline: none;
        }

        /* استایل برای نمایش انتخاب‌های رنگ و سایز */
        .selection-summary {
            margin-top: 15px;
            padding: 10px 15px;
            background-color: rgba(78, 205, 196, 0.1);
            border-radius: 10px;
            border-right: 3px solid var(--secondary-color);
        }

        .selection-item {
            display: flex;
            align-items: center;
            margin-bottom: 5px;
        }

        .selection-item:last-child {
            margin-bottom: 0;
        }

        .selection-label {
            font-weight: 600;
            margin-left: 10px;
            min-width: 60px;
        }

        .selection-value {
            color: var(--dark-color);
        }

        /* استایل‌های جدید برای برچسب‌ها */
        .product-tags {
            margin: 20px 0;
        }

        .product-tags h5 {
            font-weight: 700;
            margin-bottom: 15px;
            color: var(--dark-color);
        }

        .tags-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .tag {
            display: inline-block;
            background-color: rgba(78, 205, 196, 0.1);
            color: var(--secondary-color);
            padding: 8px 15px;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid rgba(78, 205, 196, 0.3);
        }

        .tag:hover {
            background-color: var(--secondary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(78, 205, 196, 0.3);
        }

        /* استایل برای وضعیت موجودی */
        .stock-info {
            margin: 15px 0;
            padding: 10px 15px;
            border-radius: 8px;
            font-weight: 600;
        }

        .stock-available {
            background-color: rgba(40, 167, 69, 0.1);
            color: #155724;
            border-right: 3px solid #28a745;
        }

        .stock-low {
            background-color: rgba(255, 193, 7, 0.1);
            color: #856404;
            border-right: 3px solid #ffc107;
        }

        .stock-unavailable {
            background-color: rgba(220, 53, 69, 0.1);
            color: #721c24;
            border-right: 3px solid #dc3545;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .main-image {
                height: 350px;
            }

            .action-btns {
                flex-direction: column;
            }

            .s-p-add-to-cart {
                margin-left: 0;
                margin-bottom: 15px;
                width: 100%;
            }

            .wishlist-btn {
                width: 100%;
                border-radius: 50px;
                height: auto;
                padding: 12px;
            }

            .tab-content {
                padding: 20px;
            }

            .color-option-box {
                width: auto;
                min-height: 42px;
                padding: 5px;
            }

            .color-box {
                width: 28px;
                height: 28px;
            }
        }
    </style>
@endsection

@section('seo')
    <x-seo::seo-meta-display :model="$product" />
@endsection

@section('content')
    <!-- Breadcrumb -->
    <div class="container mt-128">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item text-primary"><a href="{{ route('page.home') }}">خانه</a></li>
                <li class="breadcrumb-item text-primary"><a href="{{ route('products.index') }}">محصولات</a></li>
                <li class="breadcrumb-item text-primary"><a
                        href="{{ route('products.categories', $product->category->slug) }}">{{ $product->category->name }}</a>
                </li>
                <li class="breadcrumb-item">{{ $product->name }}</li>
            </ol>
        </nav>
    </div>

    <!-- Product Section -->
    <section class="product-section">
        <div class="container">
            <div class="row">
                <!-- Product Gallery -->
                <div class="col-lg-6">
                    <div class="product-gallery">
                        @php
                            $mainImage = $product->firstMedia('main_image');
                            $galleryImages = $product->mediaGroup('gallery')->get();
                        @endphp
                        <img src="{{ $mainImage?->full_url }}" alt="{{ $mainImage?->alt ?? $product->name }}"
                            class="main-image" id="mainImage" onclick="zoomImage(this)" />
                        <!-- Thumbnailها -->
                        <div class="thumbnail-container mt-3">
                            @if ($mainImage)
                                <img src="{{ $mainImage->full_url }}" alt="{{ $mainImage->alt ?? $product->name }}"
                                    class="thumbnail active"
                                    onclick="changeMainImage('{{ $mainImage->full_url }}', this)" />
                            @endif
                            @foreach ($galleryImages as $image)
                                <img src="{{ $image->full_url }}" alt="{{ $image->alt ?? $product->name }}"
                                    class="thumbnail" onclick="changeMainImage('{{ $image->full_url }}', this)" />
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Product Info -->
                <div class="col-lg-6">
                    <div class="product-info">
                        <h1 class="single-pro-product-title">{{ $product->name }}</h1>
                        <div class="product-meta">
                            <div class="rating">
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-half"></i>
                            </div>
                            @if ($product->stock > 0)
                                <span class="badge bg-success ms-3">موجود در انبار</span>
                            @else
                                <span class="badge bg-danger ms-3">ناموجود</span>
                            @endif
                        </div>

                        <div class="price-container">
                            <span class="old-price">{{ number_format(ceil($product->price * 1.12)) }} تومان</span>
                            <span class="single-pro-current-price">{{ number_format($product->price) }} تومان</span>
                            <span class="discount-badge">۱۲٪ تخفیف</span>
                        </div>

                        <div class="product-description">
                            <p>محصول با کیفیت در توکاپت شاپ</p>
                        </div>

                        <!-- نمایش خلاصه انتخاب‌ها -->
                        <div class="selection-summary" id="selectionSummary" style="display: none;">
                            <div class="selection-item" id="selectedSizeItem">
                                <span class="selection-label">سایز:</span>
                                <span class="selection-value" id="selectedSizeValue">-</span>
                            </div>
                            <div class="selection-item" id="selectedColorItem">
                                <span class="selection-label">رنگ:</span>
                                <span class="selection-value" id="selectedColorValue">-</span>
                            </div>
                            <div class="selection-item" id="selectedAttributeItem" style="display: none;">
                                <span class="selection-label" id="selectedAttributeLabel">ویژگی:</span>
                                <span class="selection-value" id="selectedAttributeValue">-</span>
                            </div>
                            <div id="selectedAttributesContainer"></div>
                        </div>

                        <!-- نمایش وضعیت موجودی -->
                        <div class="stock-info" id="stockInfo" style="display: none;">
                            <i class="bi bi-info-circle me-2"></i>
                            <span id="stockMessage"></span>
                        </div>

                        @php
                            $sizeValues = $product->attributeValues->filter(
                                fn ($value) => in_array(mb_strtolower($value->attribute->name), ['size', 'سایز'], true)
                            );
                            $colorValues = $product->attributeValues->filter(
                                fn ($value) => in_array(mb_strtolower($value->attribute->name), ['color', 'colour', 'رنگ'], true)
                            );
                        @endphp

                        @if ($sizeValues->count())
                            <div class="size-options">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h5>سایز:</h5>
                                </div>
                                <div class="size-options-container">
                                    @foreach ($sizeValues as $val)
                                        <input type="radio" id="size-{{ $val->id }}" name="product-size"
                                            value="{{ $val->id }}" data-attribute-id="{{ $val->attribute_id }}"
                                            hidden>
                                        <label for="size-{{ $val->id }}"
                                            class="size-option">
                                            {{ $val->value }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- ============================================ -->
                        <!-- بخش رنگ‌ها - باکس‌های رنگی بدون متن - شروع -->
                        <!-- ============================================ -->
                        @if ($colorValues->count())
                            <div class="product-color-options">
                                <h5>رنگ:</h5>
                                <div class="color-options-container">
                                    @php
                                        // مپ رنگ‌ها برای تبدیل نام رنگ به کد HEX
                                        $colorMap = [
                                            'قرمز' => '#FF0000',
                                            'قرمز تیره' => '#8B0000',
                                            'آبی' => '#0000FF',
                                            'آبی تیره' => '#00008B',
                                            'آبی آسمانی' => '#87CEEB',
                                            'سبز' => '#00FF00',
                                            'سبز تیره' => '#006400',
                                            'زیتونی' => '#808000',
                                            'مشکی' => '#000000',
                                            'سفید' => '#FFFFFF',
                                            'نارنجی' => '#FFA500',
                                            'بنفش' => '#800080',
                                            'بنفش روشن' => '#9370DB',
                                            'صورتی' => '#FF69B4',
                                            'صورتی تیره' => '#FF1493',
                                            'طلایی' => '#FFD700',
                                            'نقره‌ای' => '#C0C0C0',
                                            'قهوه‌ای' => '#A52A2A',
                                            'خاکستری' => '#808080',
                                            'زرد' => '#FFFF00',
                                            'لاجوردی' => '#2F4F4F',
                                            'فیروزه‌ای' => '#00CED1',
                                            'نیلی' => '#4B0082',
                                            'ارغوانی' => '#800080',
                                            'کرم' => '#FFFDD0',
                                            'مسی' => '#B87333',
                                            'برنزی' => '#CD7F32',
                                            'نخودی' => '#F5DEB3',
                                            'طوسی' => '#A9A9A9',
                                            'سبز روشن' => '#90EE90',
                                            'آبی روشن' => '#ADD8E6',
                                            'قرمز روشن' => '#FF6B6B',
                                            'شرابی' => '#800020',
                                            'سورمه‌ای' => '#1A1A4E',
                                            'بنفش تیره' => '#4B0082',
                                            'سبز زیتونی' => '#556B2F',
                                            'زرد کهربایی' => '#FFBF00',
                                            'مرواریدی' => '#EAE0C8',
                                        ];
                                        // برای کدهای HEX که مستقیماً ذخیره شده‌اند
                                        $isHex = function($value) {
                                            return preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $value);
                                        };
                                    @endphp
                                    @foreach ($colorValues as $val)
                                        @php
                                            // تعیین کد رنگ: اگر مقدار HEX باشد، مستقیماً استفاده می‌شود
                                            if ($isHex($val->value)) {
                                                $colorCode = $val->value;
                                                $colorName = $val->display_value;
                                            } else {
                                                $colorCode = $colorMap[$val->value] ?? '#CCCCCC';
                                                $colorName = $val->display_value;
                                            }
                                        @endphp
                                        <input type="radio" id="color-{{ $val->id }}" name="product-color"
                                            value="{{ $val->id }}" data-attribute-id="{{ $val->attribute_id }}"
                                            hidden>
                                        <label for="color-{{ $val->id }}"
                                            class="color-option-box"
                                            data-color-name="{{ $colorName }}"
                                            aria-label="{{ $colorName }}"
                                            title="{{ $colorName }}">
                                            <span class="color-box" style="background-color: {{ $colorCode }};"></span>
                                            <span class="color-name">{{ $colorName }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        <!-- ============================================ -->
                        <!-- بخش رنگ‌ها - باکس‌های رنگی بدون متن - پایان -->
                        <!-- ============================================ -->

                        @php
                            $specialAttributeIds = $sizeValues->pluck('attribute_id')
                                ->merge($colorValues->pluck('attribute_id'))->unique();
                            $otherAttributes = $product->attributeValues
                                ->reject(fn ($value) => $specialAttributeIds->contains($value->attribute_id))
                                ->groupBy(function ($value) {
                                    return $value->attribute->id;
                                });
                        @endphp

                        @if ($otherAttributes->count())
                            @foreach ($otherAttributes as $attributeId => $values)
                                @php
                                    $attribute = $values->first()->attribute;
                                @endphp

                                <div class="product-attribute-options">
                                    <h5>
                                        {{ $attribute->title ?? $attribute->name }}
                                    </h5>

                                    <div class="attribute-options-container">
                                        <select class="attribute-select" name="attributes[{{ $attribute->id }}]"
                                            data-attribute-id="{{ $attribute->id }}">
                                            <option value="">انتخاب کنید</option>
                                            @foreach ($values as $value)
                                                <option value="{{ $value->id }}"
                                                    data-attribute-id="{{ $attribute->id }}">{{ $value->value }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @endforeach
                        @endif


                        <!-- برچسب‌های محصول -->
                        @if ($product->tags && $product->tags->count())
                            <div class="product-tags">
                                <h5>برچسب‌ها:</h5>
                                <div class="tags-container">
                                    @foreach ($product->tags as $tag)
                                        <a href="{{ route('products.tag', $tag->slug) }}" class="tag">
                                            {{ $tag->name }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="quantity-selector mt-4">
                            <label for="quantity" class="me-3">تعداد:</label>
                            <button type="button" class="quantity-btn" aria-label="کاهش تعداد">−</button>
                            <input type="number" value="1" min="1" class="quantity-input"
                                id="quantity" />
                            <button type="button" class="quantity-btn" aria-label="افزایش تعداد">+</button>
                        </div>

                        <div class="action-btns">
                            @if ($product->stock > 0)
                                <button class="s-p-add-to-cart pulse-animation" data-product-id="{{ $product->id }}"
                                    id="addToCartBtn">
                                    <i class="bi bi-cart-plus me-2"></i>افزودن به سبد خرید
                                </button>
                            @else
                                <button class="btn btn-danger pulse-animation" disabled>
                                    <i class="bi bi-cart-x me-2"></i> ناموجود
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Product Tabs -->
            <div class="product-tabs mt-5">
                <ul class="nav nav-tabs" id="productTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="description-tab" data-bs-toggle="tab"
                            data-bs-target="#description" type="button" role="tab">توضیحات محصول</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="specs-tab" data-bs-toggle="tab" data-bs-target="#specs"
                            type="button" role="tab">مشخصات فنی</button>
                    </li>
                </ul>
                <div class="tab-content" id="productTabsContent">
                    <div class="tab-pane fade show active" id="description" role="tabpanel">
                        <h4>{{ $product->name }}</h4>
                        <div class="product-description-content">{!! $product->description !!}</div>
                    </div>
                    <div class="tab-pane fade" id="specs" role="tabpanel">
                        <h4>مشخصات فنی</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <tbody>
                                    @foreach ($product->technicalDetails as $t_item)
                                        <tr>
                                            <th>{{ $t_item->title }}</th>
                                            <td>{{ $t_item->value }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <section class="container my-5 py-5">
                <div class="text-center mb-5">
                    <h2 class="section-title animate__animated animate__fadeInUp">محصولات مرتبط</h2>
                    <p class="lead">محصولاتی که ممکن است آنها را نیز بپسندید</p>
                </div>
                <div class="products-container">
                    @foreach ($relatedProducts as $r_product)
                        <div class="product-card animate__animated animate__fadeInUp">
                            <a href="{{ route('products.show', $r_product->slug) }}" class="product-link"></a>
                            <div class="product-badge">پرفروش</div>
                            <div class="product-img-container">
                                <img src="{{ asset($r_product->firstMedia('main_image')->full_url) }}"
                                    class="product-img" alt="{{ $r_product->name }}">
                            </div>
                            <div class="product-content">
                                <span class="product-category">{{ $r_product->category->name }}</span>
                                <h3 class="product-title">{{ $r_product->name }}</h3>

                                <div class="product-rating">
                                    <div class="rating-stars">
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-fill"></i>
                                        <i class="bi bi-star-half"></i>
                                    </div>
                                    <span class="rating-count">(42)</span>
                                </div>

                                <div class="product-price-container">
                                    <div class="product-price">
                                        <span class="current-price">{{ number_format($r_product->price) }} تومان</span>
                                        <span class="old-price">{{ number_format($r_product->price * 1.12) }} تومان</span>
                                    </div>
                                    <div class="product-actions">
                                        <a href="{{ route('products.show', $r_product->slug) }}" class="s-p-add-to-cart">
                                            <i class="bi bi-cart-plus"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="text-center mt-5">
                    <a href="{{ route('products.index') }}" class="btn btn-primary btn-lg text-dark">مشاهده همه
                        محصولات</a>
                </div>
            </section>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // ========== GLOBAL VARIABLES ==========
            const variantStockData = @json($variantStockData);
            const availableVariants = variantStockData.filter(variant => variant.stock > 0);

            // ========== IMAGE GALLERY ==========
            function changeMainImage(src, thumb) {
                const mainImage = document.getElementById('mainImage');
                if (!mainImage) return;

                mainImage.src = src;
                document.querySelectorAll('.thumbnail').forEach(t => t.classList.remove('active'));
                thumb.classList.add('active');
            }

            function zoomImage(img) {
                if (img.classList.contains('zoomed')) {
                    img.classList.remove('zoomed');
                    document.body.style.overflow = 'auto';
                } else {
                    img.classList.add('zoomed');
                    document.body.style.overflow = 'hidden';
                }
            }
            window.changeMainImage = changeMainImage;

            // ========== QUANTITY SELECTOR ==========
            function increaseQuantity() {
                const qtyInput = document.getElementById('quantity');
                const maxQty = getMaxAvailableQuantity();
                let newVal = parseInt(qtyInput.value) + 1;
                qtyInput.value = newVal > maxQty ? maxQty : newVal;
            }

            function decreaseQuantity() {
                const qtyInput = document.getElementById('quantity');
                if (parseInt(qtyInput.value) > 1) {
                    qtyInput.value = parseInt(qtyInput.value) - 1;
                }
            }

            // ========== SELECTION SUMMARY ==========
            function updateSelectionSummary() {
                const sizeInput = document.querySelector('input[name="product-size"]:checked');
                const colorInput = document.querySelector('input[name="product-color"]:checked');
                const summary = document.getElementById('selectionSummary');
                const sizeValueEl = document.getElementById('selectedSizeValue');
                const colorValueEl = document.getElementById('selectedColorValue');

                let hasSelection = false;

                // Size
                if (sizeInput) {
                    const label = document.querySelector(`label[for="size-${sizeInput.value}"]`);
                    sizeValueEl.textContent = label ? label.textContent.trim() : '-';
                    hasSelection = true;
                } else {
                    sizeValueEl.textContent = '-';
                }
                document.getElementById('selectedSizeItem').style.display = sizeInput ? '' : 'none';

                // Color
                if (colorInput) {
                    const label = document.querySelector(`label[for="color-${colorInput.value}"]`);
                    if (label) {
                        const colorName = label.getAttribute('data-color-name') || label.textContent.trim();
                        colorValueEl.textContent = colorName;
                    } else {
                        colorValueEl.textContent = '-';
                    }
                    hasSelection = true;
                } else {
                    colorValueEl.textContent = '-';
                }
                document.getElementById('selectedColorItem').style.display = colorInput ? '' : 'none';

                // Other Attributes
                const attributeItemsContainer = document.getElementById('selectedAttributesContainer');
                if (!attributeItemsContainer) {
                    const container = document.createElement('div');
                    container.id = 'selectedAttributesContainer';
                    summary.appendChild(container);
                }

                let attributeHtml = '';
                document.querySelectorAll('.attribute-select').forEach(select => {
                    if (select.value && select.selectedIndex > 0) {
                        const attributeName = select.options[0].parentNode.closest(
                                '.product-attribute-options')?.querySelector('h5')?.textContent ||
                            select.getAttribute('data-attribute-name') ||
                            'ویژگی';
                        const selectedText = select.options[select.selectedIndex].textContent;
                        attributeHtml += `
                    <div class="selection-item">
                        <span class="selection-label">${attributeName}:</span>
                        <span class="selection-value">${selectedText}</span>
                    </div>`;
                        hasSelection = true;
                    }
                });

                document.getElementById('selectedAttributesContainer').innerHTML = attributeHtml;
                summary.style.display = hasSelection ? 'block' : 'none';

                updateAvailabilityStatus();
            }

            // ========== AVAILABILITY CHECK ==========
            function getCurrentAttributes() {
                const attributes = {};

                const sizeInput = document.querySelector('input[name="product-size"]:checked');
                if (sizeInput) attributes[`attribute_${sizeInput.dataset.attributeId}`] = sizeInput.value;

                const colorInput = document.querySelector('input[name="product-color"]:checked');
                if (colorInput) attributes[`attribute_${colorInput.dataset.attributeId}`] = colorInput.value;

                document.querySelectorAll('.attribute-select').forEach(select => {
                    if (select.value) {
                        const attributeId = select.getAttribute('data-attribute-id');
                        attributes[`attribute_${attributeId}`] = select.value;
                    }
                });

                return attributes;
            }

            function variantMatches(variant, attributes, exact = false) {
                const selectedKeys = Object.keys(attributes);
                if (exact && Object.keys(variant.attributes).length !== selectedKeys.length) {
                    return false;
                }

                return selectedKeys.every(key =>
                    variant.attributes[key] === parseInt(attributes[key], 10)
                );
            }

            function findMatchingVariant(attributes) {
                return availableVariants.find(variant => variantMatches(variant, attributes, true));
            }

            function setAttributeValue(attributeKey, valueId) {
                const attributeId = attributeKey.replace('attribute_', '');
                const radio = document.querySelector(
                    `input[type="radio"][data-attribute-id="${attributeId}"][value="${valueId}"]`
                );
                if (radio) {
                    radio.checked = true;
                }

                const select = document.querySelector(`.attribute-select[data-attribute-id="${attributeId}"]`);
                if (select) {
                    select.value = String(valueId);
                }
            }

            function applyVariant(variant) {
                if (!variant) return;
                Object.entries(variant.attributes).forEach(([key, valueId]) => {
                    setAttributeValue(key, valueId);
                });
                syncActiveOptionStyles();
            }

            function syncActiveOptionStyles() {
                document.querySelectorAll('.size-option, .color-option-box').forEach(label => {
                    const input = document.getElementById(label.getAttribute('for'));
                    label.classList.toggle('active', Boolean(input?.checked));
                });
            }

            function normalizeSelection(changedKey) {
                const current = getCurrentAttributes();
                if (findMatchingVariant(current)) return;

                const preferred = changedKey && current[changedKey]
                    ? availableVariants.find(variant =>
                        variant.attributes[changedKey] === parseInt(current[changedKey], 10))
                    : null;
                applyVariant(preferred || availableVariants[0]);
            }

            function refreshAvailableOptions() {
                const current = getCurrentAttributes();

                document.querySelectorAll('input[type="radio"][data-attribute-id]').forEach(input => {
                    const key = `attribute_${input.dataset.attributeId}`;
                    // Color is the primary selector: keep every color that has
                    // at least one in-stock variant visible. Choosing it will
                    // automatically move the remaining selectors to a valid variant.
                    const candidate = input.name === 'product-color'
                        ? {[key]: input.value}
                        : {...current, [key]: input.value};
                    const isAvailable = availableVariants.some(variant => variantMatches(variant, candidate));
                    const label = document.querySelector(`label[for="${input.id}"]`);
                    input.disabled = !isAvailable;
                    label?.classList.toggle('variant-option-unavailable', !isAvailable);
                });

                document.querySelectorAll('.attribute-select').forEach(select => {
                    const key = `attribute_${select.dataset.attributeId}`;
                    Array.from(select.options).forEach(option => {
                        if (!option.value) return;
                        const candidate = {...current, [key]: option.value};
                        const isAvailable = availableVariants.some(variant => variantMatches(variant, candidate));
                        option.disabled = !isAvailable;
                        option.hidden = !isAvailable;
                    });
                });

                syncActiveOptionStyles();
            }

            function getMaxAvailableQuantity() {
                const attributes = getCurrentAttributes();
                const variant = findMatchingVariant(attributes);
                return variant ? variant.stock : 0;
            }

            function updateAvailabilityStatus() {
                const attributes = getCurrentAttributes();
                const variant = findMatchingVariant(attributes);
                const displayedPrice = document.querySelector('.single-pro-current-price');
                if (displayedPrice) {
                    displayedPrice.textContent = Number(variant?.price ?? @json($product->price)).toLocaleString('fa-IR') + ' تومان';
                    const oldPrice = displayedPrice.parentElement.querySelector('.old-price');
                    const discountBadge = displayedPrice.parentElement.querySelector('.discount-badge');
                    if (oldPrice) oldPrice.hidden = true;
                    if (discountBadge) discountBadge.hidden = true;
                }
                const addToCartBtn = document.getElementById('addToCartBtn');
                const quantityInput = document.getElementById('quantity');
                const stockInfo = document.getElementById('stockInfo');
                const stockMessage = document.getElementById('stockMessage');

                if (!addToCartBtn || !quantityInput || !stockInfo || !stockMessage) return;

                if (variant && variant.stock > 0) {
                    addToCartBtn.innerHTML = `<i class="bi bi-cart-plus me-2"></i>افزودن به سبد خرید`;
                    addToCartBtn.className = 's-p-add-to-cart pulse-animation';
                    addToCartBtn.disabled = false;
                    quantityInput.max = variant.stock;
                    quantityInput.value = Math.max(1, Math.min(parseInt(quantityInput.value, 10) || 1, variant.stock));

                    if (variant.stock > 10) {
                        stockInfo.className = 'stock-info stock-available';
                        stockMessage.textContent = `موجودی: ${variant.stock} عدد`;
                    } else {
                        stockInfo.className = 'stock-info stock-low';
                        stockMessage.textContent = `موجودی محدود: ${variant.stock} عدد`;
                    }
                    stockInfo.style.display = 'block';

                } else {
                    let btnText = 'ترکیب ناموجود';
                    if (Object.keys(attributes).length === 0 && variantStockData.length === 0) {
                        btnText = 'ناموجود';
                    }

                    addToCartBtn.innerHTML = `<i class="bi bi-cart-x me-2"></i>${btnText}`;
                    addToCartBtn.className = 's-p-add-to-cart btn-danger';
                    addToCartBtn.disabled = true;
                    quantityInput.max = 0;
                    quantityInput.value = 1;

                    stockInfo.className = 'stock-info stock-unavailable';
                    stockMessage.textContent = 'این ترکیب در حال حاضر موجود نمی‌باشد';
                    stockInfo.style.display = 'block';
                }
            }

            // ========== ADD TO CART ==========
            document.addEventListener('click', function(e) {
                if (e.target.closest('#addToCartBtn') && !e.target.closest('#addToCartBtn').disabled) {
                    e.preventDefault();
                    const addToCartBtn = e.target.closest('#addToCartBtn');
                    handleAddToCart(addToCartBtn);
                }
            });

            function handleAddToCart(addToCartBtn) {
                const productId = addToCartBtn.getAttribute('data-product-id');
                const quantity = parseInt(document.getElementById('quantity').value);
                const attributes = getCurrentAttributes();

                const originalText = addToCartBtn.innerHTML;
                addToCartBtn.innerHTML = '<i class="bi bi-arrow-repeat spinner me-2"></i>در حال افزودن...';
                addToCartBtn.disabled = true;

                fetch('{{ route('cart.addToCartAjax') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            product_id: parseInt(productId),
                            quantity: quantity,
                            attributes: attributes
                        })
                    })
                    .then(response => {
                        if (response.status === 422) {
                            return response.json().then(data => {
                                throw {
                                    status: 422,
                                    data
                                };
                            });
                        }
                        if (!response.ok) {
                            throw {
                                status: response.status,
                                message: `خطای سرور: ${response.status}`
                            };
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'موفق!',
                                text: data.message,
                                showCancelButton: true,
                                confirmButtonText: 'ادامه خرید',
                                cancelButtonText: 'مشاهده سبد',
                                confirmButtonColor: '#28a745',
                                cancelButtonColor: '#007bff'
                            }).then((result) => {
                                if (result.isDismissed || result.dismiss === 'cancel') {
                                    window.location.href = '{{ route('cart.mycart') }}';
                                }
                            });
                            updateCartCount(data.cart_count);
                            playSuccessSound();
                        }
                    })
                    .catch(error => {
                        console.error('Add to cart error:', error);

                        let title = 'خطا',
                            errorMessage = 'خطای نامشخص',
                            icon = 'error';

                        if (error.status === 422 && error.data) {
                            switch (error.data.type) {
                                case 'combination_unavailable':
                                case 'variant_not_found':
                                    title = 'ترکیب ناموجود';
                                    errorMessage = 'ترکیب انتخابی موجود نمی‌باشد.';
                                    icon = 'warning';
                                    highlightInvalidSelection();
                                    break;
                                case 'insufficient_stock':
                                    title = 'موجودی کم';
                                    errorMessage = `تعداد موجود: ${error.data.available_stock}`;
                                    icon = 'warning';
                                    break;
                                case 'insufficient_stock_with_cart':
                                    title = 'موجودی کم';
                                    errorMessage =
                                        `موجودی: ${error.data.available_stock} - در سبد: ${error.data.current_in_cart}`;
                                    icon = 'warning';
                                    break;
                                default:
                                    errorMessage = error.data.message || 'خطا در افزودن';
                            }
                        } else if (error.status >= 500) {
                            title = 'خطای سرور';
                            errorMessage = 'لطفاً دوباره تلاش کنید.';
                        } else {
                            errorMessage = 'مشکل در اتصال به سرور';
                        }

                        Swal.fire({
                            icon: icon,
                            title: title,
                            html: errorMessage,
                            confirmButtonText: 'متوجه شدم',
                            confirmButtonColor: '#dc3545'
                        });
                    })
                    .finally(() => {
                        if (addToCartBtn) {
                            const hasStock = getMaxAvailableQuantity() > 0;
                            if (hasStock) {
                                addToCartBtn.innerHTML =
                                '<i class="bi bi-cart-plus me-2"></i>افزودن به سبد خرید';
                                addToCartBtn.className = 's-p-add-to-cart pulse-animation';
                                addToCartBtn.disabled = false;
                            }
                        }
                        updateAvailabilityStatus();
                    });
            }

            // ========== HIGHLIGHT INVALID ==========
            function highlightInvalidSelection() {
                ['size', 'color'].forEach(type => {
                    const input = document.querySelector(`input[name="product-${type}"]:checked`);
                    if (input) {
                        const label = document.querySelector(`label[for="${type}-${input.value}"]`);
                        if (label) {
                            label.style.borderColor = '#dc3545';
                            label.style.boxShadow = '0 0 0 2px #dc3545';
                            setTimeout(() => {
                                label.style.borderColor = '';
                                label.style.boxShadow = '';
                            }, 3000);
                        }
                    }
                });
            }

            // ========== EVENT LISTENERS ==========
            document.querySelectorAll('input[name="product-size"]').forEach(input => {
                input.addEventListener('change', () => {
                    const key = `attribute_${input.dataset.attributeId}`;
                    normalizeSelection(key);
                    refreshAvailableOptions();
                    updateSelectionSummary();
                });
            });

            document.querySelectorAll('input[name="product-color"]').forEach(input => {
                input.addEventListener('change', () => {
                    const key = `attribute_${input.dataset.attributeId}`;
                    normalizeSelection(key);
                    refreshAvailableOptions();
                    updateSelectionSummary();
                });
            });

            document.querySelectorAll('.attribute-select').forEach(select => {
                select.addEventListener('change', () => {
                    const key = `attribute_${select.dataset.attributeId}`;
                    normalizeSelection(key);
                    refreshAvailableOptions();
                    updateSelectionSummary();
                });
            });

            document.getElementById('quantity')?.addEventListener('change', function() {
                const max = getMaxAvailableQuantity();
                this.value = Math.max(1, Math.min(parseInt(this.value, 10) || 1, max || 1));
            });

            document.addEventListener('click', e => {
                if (e.target.classList.contains('quantity-btn')) {
                    e.preventDefault();
                    if (e.target.textContent === '+') increaseQuantity();
                    else decreaseQuantity();
                }
            });

            // ========== UTILITIES ==========
            function updateCartCount(count) {
                document.querySelectorAll('#touka_cart_items_count, .cart-count, .cart-badge')
                    .forEach(badge => {
                        badge.textContent = count;
                        badge.style.display = count > 0 ? 'inline' : 'none';
                    });
            }

            function playSuccessSound() {
                try {
                    new Audio('/sounds/success.mp3').play().catch(() => {});
                } catch (e) {}
            }

            // ========== STYLES ==========
            const style = document.createElement('style');
            style.textContent = `
                .spinner { animation: spin 1s linear infinite; }
                @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
                .btn-danger:disabled { opacity: 0.6; cursor: not-allowed; }
            `;
            document.head.appendChild(style);

            document.getElementById('mainImage')?.addEventListener('click', function() {
                zoomImage(this);
            });

            applyVariant(availableVariants[0]);
            refreshAvailableOptions();
            updateSelectionSummary();
        });
    </script>
@endsection
