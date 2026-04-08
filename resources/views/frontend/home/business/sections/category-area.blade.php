<section class="categories-area-three fix section-pt-140 section-pb-110 categories__bg"
    data-background="{{ asset('frontend/img/bg/categories_bg.jpg') }}">
    <style>
        .top-categories-grid {
            margin-top: 2rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.25rem;
        }

        .top-category-card {
            position: relative;
            overflow: hidden;
            border-radius: 26px;
            padding: 1.6rem;
            min-height: 250px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            background: linear-gradient(135deg, rgba(46, 47, 131, 0.95), rgba(114, 150, 255, 0.95));
            box-shadow: 0 25px 45px rgba(4, 15, 68, 0.35);
            color: #fff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .top-category-card::after {
            content: '';
            position: absolute;
            width: 180px;
            height: 180px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.35) 0%, transparent 70%);
            top: -30px;
            right: -20px;
            opacity: 0.7;
            pointer-events: none;
        }

        .top-category-card .icon-wrap {
            width: 58px;
            height: 58px;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.2);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.15);
        }

        .top-category-card .icon-wrap img {
            max-width: 40px;
            max-height: 40px;
        }

        .top-category-card h3 {
            font-size: 1.4rem;
            margin-bottom: 0.8rem;
            letter-spacing: 0.01em;
        }

        .top-category-card .desc {
            color: rgba(255, 255, 255, 0.85);
            font-size: 0.95rem;
            line-height: 1.5;
            margin-bottom: 1.25rem;
        }

        .top-category-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.25rem 0.85rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.15);
            font-size: 0.7rem;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            margin-bottom: 0.6rem;
        }

        .top-category-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }

        .top-category-meta .course-count {
            font-size: 0.95rem;
            letter-spacing: 0.03em;
        }

        .top-category-link {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.4rem 1rem;
            font-weight: 600;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.18);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.3);
            text-decoration: none;
            transition: background 0.2s ease, transform 0.2s ease;
        }

        .top-category-link:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-1px);
        }

        @media (max-width: 576px) {
            .top-category-card {
                padding: 1.25rem;
            }
        }
    </style>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-6 col-lg-8">
                <div class="section__title text-center mb-50">
                    <span class="sub-title">{{ __('Our Top Categories') }}</span>
                    <h2 class="title bold">{{ __('Your Creative and Passionate Business Coach') }}</h2>
                </div>
            </div>
        </div>
        <div class="top-categories-grid">
            @foreach ($trendingCategories as $category)
                @php
                    $courseCount = $category->subCategories->sum('courses_count');
                @endphp
                <article class="top-category-card">
                    <div>
                        <div class="icon-wrap">
                            <img src="{{ asset($category->icon) }}" alt="{{ $category?->name }}">
                        </div>
                        <span class="top-category-badge">{{ __('Top Category') }}</span>
                        <h3>{{ $category?->name }}</h3>
                        <p class="desc">{{ __('Dive into curated courses that make mastering :name effortless.', ['name' => $category?->name]) }}</p>
                    </div>
                    <div class="top-category-meta">
                        <span class="course-count">{{ $courseCount }} {{ __('Courses') }}</span>
                        <a href="{{ route('courses', ['main_category' => $category->slug]) }}" class="top-category-link">
                            {{ __('Explore') }}
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
    <div class="categories__shape-wrap">
        <img src="{{ asset('frontend/img/others/h7_categories_shape01.svg') }}" alt="shape" class="rotateme">
        <img src="{{ asset('frontend/img/others/h7_categories_shape02.svg') }}" alt="shape" data-aos="fade-down-left"
            data-aos-delay="400">
        <img src="{{ asset('frontend/img/others/h7_categories_shape03.svg') }}" alt="shape" class="alltuchtopdown">
        <img src="{{ asset('frontend/img/others/h7_categories_shape04.svg') }}" alt="shape" data-aos="fade-up-right"
            data-aos-delay="400">
    </div>
</section>
